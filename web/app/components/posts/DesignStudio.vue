<script setup lang="ts">
// The finished picture of a post, made on Creative Studio. The owner can:
// - pick between the designs Dikho made,
// - edit it themselves: each text, each photo, what shows (free, no AI, as often as they like),
// - put the post's words on it after changing them,
// - go back to an earlier version,
// - try another look (another template) or ask Dikho to change it in words (AI: a few per post).
// The page polls while a design is "making" and hands every new design back through `design`.
const props = defineProps<{ item: any; locked?: boolean; prepare?: () => Promise<boolean> }>();
const emit = defineEmits<{ design: [design: any]; caption: [text: string]; live: [data: Record<string, any> | null] }>();
const show = defineModel<boolean>('show', { default: true });

const { t, te, locale } = useI18n();
const api = useApi();
const toast = useToast();
const { confirm } = useConfirm();

const design = computed<any>(() => props.item?.design || {});
const meta = computed<any>(() => design.value.meta || {});
const status = computed<string>(() => design.value.status || '');
const busy = ref('');
const lc = computed(() => props.item?.language || 'en');
const aiLeft = computed<number | null>(() => (typeof meta.value.ai_left === 'number' ? meta.value.ai_left : null));
const aiOut = computed(() => aiLeft.value !== null && aiLeft.value < 1);
const STATUS_CLS: Record<string, string> = { making: 'st acc', ready: 'st ok', failed: 'st warn' };

async function post(kind: string, path: string, body?: Record<string, any>) {
    if (busy.value || !props.item) return null;
    busy.value = kind;
    try {
        const res = await api<any>(`content/${props.item.id}/design${path}`, { method: 'POST', body });
        emit('design', res.item.design);
        return res;
    } catch (e: any) {
        if (e.code === 'design_limit') toast.error(e.message);
        else toast.error(e.field?.('instruction') || e.message);
        return null;
    } finally {
        busy.value = '';
    }
}

// ---------- Make ----------
const photoIds = ref<number[]>([]);
watch(
    () => props.item?.id,
    () => (photoIds.value = [...(props.item?.design?.meta?.photo_ids || [])]),
    { immediate: true },
);
async function make() {
    if (props.prepare && !(await props.prepare())) return;
    if (status.value === 'ready' && !(await confirm({ title: t('studio.editor.design.remakeTitle'), body: t('studio.editor.design.remakeBody'), ok: t('studio.editor.design.again') }))) return;
    const res = await post('make', '', { photo_ids: photoIds.value });
    if (res) show.value = true;
}

// ---------- Choose between the designs made ----------
const choices = computed<any[]>(() => meta.value.choices || []);
async function choose(designId: string) {
    await post('select', '/select', { design_id: designId });
}

// ---------- Edit it yourself ----------
const tab = ref<'edit' | 'ask' | 'looks' | 'versions'>('edit');
const fields = ref<any[]>([]);
const fieldsError = ref(false);
const loadingFields = ref(false);
const texts = reactive<Record<string, string>>({});
const shown = reactive<Record<string, boolean>>({});
const photoFor = reactive<Record<string, number[]>>({});
const openPhoto = ref('');

function resetEdits() {
    for (const k of Object.keys(texts)) delete texts[k];
    for (const k of Object.keys(shown)) delete shown[k];
    for (const k of Object.keys(photoFor)) delete photoFor[k];
    for (const f of fields.value) {
        if (f.type === 'text') texts[f.slot] = f.text || '';
        shown[f.slot] = f.visible !== false;
        if (f.type === 'image') photoFor[f.slot] = [];
    }
    openPhoto.value = '';
}
async function loadFields() {
    if (!props.item || status.value !== 'ready') return;
    loadingFields.value = true;
    fieldsError.value = false;
    try {
        const res = await api<any>(`content/${props.item.id}/design/fields`);
        fields.value = res.data.fields || [];
        resetEdits();
    } catch {
        fieldsError.value = true;
    } finally {
        loadingFields.value = false;
    }
}
watch(
    () => [props.item?.id, meta.value.revision, meta.value.edited_at, meta.value.design_id ?? meta.value.template?.id, status.value],
    () => {
        if (status.value === 'ready') loadFields();
    },
    { immediate: true },
);

const textFields = computed(() => fields.value.filter((f) => f.type === 'text'));
const imageFields = computed(() => fields.value.filter((f) => f.type === 'image'));
const edits = computed(() => {
    const out: { texts: Record<string, string>; visible: Record<string, boolean>; photo_ids: Record<string, number> } = { texts: {}, visible: {}, photo_ids: {} };
    for (const f of fields.value) {
        if (f.type === 'text' && (texts[f.slot] ?? '').trim() !== (f.text || '').trim()) out.texts[f.slot] = (texts[f.slot] ?? '').trim();
        if ((shown[f.slot] ?? true) !== (f.visible !== false) && !(f.type === 'text' && out.texts[f.slot] !== undefined && shown[f.slot])) out.visible[f.slot] = !!shown[f.slot];
        if (f.type === 'image' && photoFor[f.slot]?.length) out.photo_ids[f.slot] = photoFor[f.slot][0];
    }
    return out;
});
const editCount = computed(() => Object.keys(edits.value.texts).length + Object.keys(edits.value.visible).length + Object.keys(edits.value.photo_ids).length);
// What the owner types shows on the real design at once (the page shows it live; nothing is saved yet).
const liveData = computed<Record<string, any> | null>(() => {
    const e = edits.value;
    const out: Record<string, any> = {};
    for (const [slot, text] of Object.entries(e.texts)) out[slot] = text ? { text, visible: true } : { visible: false };
    for (const [slot, on] of Object.entries(e.visible)) out[slot] = { ...(out[slot] || {}), visible: on };
    return Object.keys(out).length ? out : null;
});
let liveTimer: ReturnType<typeof setTimeout> | null = null;
watch(
    liveData,
    (d) => {
        if (liveTimer) clearTimeout(liveTimer);
        liveTimer = setTimeout(() => emit('live', d), d ? 150 : 0);
    },
    { deep: true },
);
onBeforeUnmount(() => {
    if (liveTimer) clearTimeout(liveTimer);
    emit('live', null);
});
async function saveEdits() {
    if (!editCount.value) return;
    const e = edits.value;
    const body: Record<string, any> = {};
    if (Object.keys(e.texts).length) body.texts = e.texts;
    if (Object.keys(e.visible).length) body.visible = e.visible;
    if (Object.keys(e.photo_ids).length) body.photo_ids = e.photo_ids;
    const res = await post('edit', '/change', body);
    if (res) {
        show.value = true;
        // saved on the design at once; the picture is made when the post is posted, scheduled or shared
        if (res.item?.design?.status === 'ready') toast.ok(t('studio.editor.design.savedLive'));
    }
}
function roleLabel(f: any) {
    if (f.role && te(`studio.editor.design.role.${f.role}`)) return t(`studio.editor.design.role.${f.role}`);
    return String(f.slot).replace(/[_-]+/g, ' ').replace(/^\w/, (c: string) => c.toUpperCase());
}
function tooLong(f: any) {
    const v = texts[f.slot] ?? '';
    return (f.maxChars && v.length > f.maxChars) || (f.too_long && v.trim() === (f.text || '').trim());
}
function setShown(f: any, on: boolean) {
    shown[f.slot] = on;
    if (on && f.type === 'text' && !(texts[f.slot] || '').trim()) texts[f.slot] = f.text || '';
}
function photoState(f: any) {
    if (photoFor[f.slot]?.length) return t('studio.editor.design.photo.new');
    return t(`studio.editor.design.photo.${f.photo || 'template'}`);
}

// ---------- The post's words on the design ----------
const WORD_ROLES: Record<string, string[]> = { hook: ['headline'], subline: ['subheadline', 'offer_details'], cta: ['cta'], terms: ['disclaimer'] };
const wordsDiffer = computed(() => {
    if (!fields.value.length || !props.item) return false;
    const used = new Set<string>();
    return Object.entries(WORD_ROLES).some(([word, roles]) => {
        const value = (props.item[word] || '').trim();
        if (!value) return false;
        const f = textFields.value.find((x) => roles.includes(x.role) && !used.has(x.slot));
        if (!f) return false;
        used.add(f.slot);
        return (f.text || '').trim() !== value || f.visible === false;
    });
});
async function putWords() {
    if (props.prepare && !(await props.prepare())) return;
    const res = await post('words', '/words');
    if (res && res.changed === false) toast.ok(t('studio.editor.design.wordsSame'));
}

// ---------- Earlier versions ----------
const history = computed<any[]>(() => meta.value.history || []);
const KIND_KEYS = ['make', 'look', 'ai', 'own', 'restore'];
const kindLabel = (k: string) => t(`studio.editor.design.kind.${KIND_KEYS.includes(k) ? k : 'make'}`);
function when(at: string | null) {
    if (!at) return '';
    return new Date(at).toLocaleString(locale.value === 'en' ? 'en-IN' : locale.value + '-IN', { day: 'numeric', month: 'short', hour: 'numeric', minute: '2-digit' });
}
async function goBack(h: any) {
    if (await post('restore', '/restore', { revision: h.revision })) show.value = true;
}

// ---------- Other looks ----------
const looks = ref<any[] | null>(null);
const loadingLooks = ref(false);
async function loadLooks() {
    if (!props.item || loadingLooks.value) return;
    loadingLooks.value = true;
    try {
        looks.value = (await api<any>(`content/${props.item.id}/design/looks`)).data || [];
    } catch (e: any) {
        toast.error(e.message);
    } finally {
        loadingLooks.value = false;
    }
}
watch(tab, (v) => {
    if (v === 'looks' && looks.value === null) loadLooks();
});
watch(
    () => props.item?.id,
    () => (looks.value = null),
);
async function useLook(look: any) {
    if (props.prepare && !(await props.prepare())) return;
    if (!(await confirm({ title: t('studio.editor.design.lookTitle'), body: t('studio.editor.design.lookBody'), ok: t('studio.editor.design.lookOk') }))) return;
    if (await post('look', '/look', { template_id: look.id })) {
        show.value = true;
        looks.value = null;
    }
}

// ---------- Ask Dikho (AI) ----------
const instruction = ref('');
async function ask() {
    const text = instruction.value.trim();
    if (text.length < 2) return;
    if (await post('ask', '/edit', { instruction: text })) instruction.value = '';
}

// ---------- Caption ----------
const caption = computed(() => {
    const copy = meta.value.post_copy;
    if (!copy?.caption) return '';
    const tags = (copy.hashtags || []).filter((h: string) => !copy.caption.includes(h)).join(' ');
    return tags ? `${copy.caption}\n\n${tags}` : copy.caption;
});

const TABS = computed(() => [
    { id: 'edit', label: t('studio.editor.design.tab.edit') },
    { id: 'ask', label: t('studio.editor.design.tab.ask') },
    { id: 'looks', label: t('studio.editor.design.tab.looks') },
    { id: 'versions', label: t('studio.editor.design.tab.versions'), n: history.value.length || null },
]);
</script>

<template>
    <section class="panel ds" aria-live="polite">
        <div class="ph">
            <span class="eyb"><b>AI</b>·<span>{{ t('studio.editor.design.head') }}</span></span><span class="sp"></span>
            <span v-if="status === 'ready' && meta.qa?.score != null && meta.version_kind !== 'own'" class="mono muted">{{ t('studio.editor.design.score', { n: meta.qa.score }) }}</span>
            <span v-else-if="status" :class="STATUS_CLS[status] || 'st'">{{ t(`studio.editor.design.status.${status}`) }}</span>
        </div>

        <!-- Not made yet -->
        <div v-if="!status" class="pb col">
            <p class="tx muted">{{ t('studio.editor.design.intro') }}</p>
            <PostsPhotoPicker v-model="photoIds" :disabled="!!busy || locked" />
            <button type="button" class="btn bp sm start" :disabled="!!busy || locked || aiOut" @click="make">{{ busy === 'make' ? t('studio.editor.design.starting') : t('studio.editor.design.make') }}</button>
        </div>

        <!-- Being made or changed: the steps show live on the post -->
        <div v-else-if="status === 'making'" class="pb col">
            <span class="st acc live">{{ t(`studio.editor.design.pending.${meta.pending || 'make'}`) }}</span>
            <p class="tx muted">{{ t('studio.editor.design.makingHint') }}</p>
        </div>

        <!-- Made (or the last try failed) -->
        <template v-else>
            <div class="pb col">
                <p v-if="status === 'failed'" class="note bad" role="alert">{{ t('studio.editor.design.failed') }}</p>
                <p v-if="meta.change_failed" class="note bad" role="alert">{{ t('studio.editor.design.changeFailed') }}</p>
                <p v-if="meta.version_kind === 'ai' && meta.reply" class="note" :lang="lc">{{ meta.reply }}</p>
                <p v-if="meta.version_kind !== 'ai' && meta.too_long?.length" class="note warn">{{ t('studio.editor.design.tooLongNote') }}</p>

                <div v-if="design.url" class="row-wrap">
                    <div class="seg" role="group" :aria-label="t('studio.editor.design.head')">
                        <button type="button" :class="show ? 'on' : ''" :aria-pressed="show" @click="show = true">{{ t('studio.editor.design.show') }}</button>
                        <button type="button" :class="!show ? 'on' : ''" :aria-pressed="!show" @click="show = false">{{ t('studio.editor.design.sketch') }}</button>
                    </div>
                    <span v-if="meta.template?.title" class="tx muted">{{ t('studio.editor.design.template', { title: meta.template.title }) }}</span>
                </div>

                <div v-if="choices.length > 1" class="fld">
                    <span class="lab">{{ t('studio.editor.design.choose') }}</span>
                    <PostsDesignChoices :choices="choices" :busy="!!busy || locked" @pick="choose" />
                </div>

                <div v-if="wordsDiffer && !locked" class="note words">
                    <span class="grow">{{ t('studio.editor.design.wordsDiffer') }}</span>
                    <button type="button" class="btn bs sm" :disabled="!!busy" @click="putWords">{{ busy === 'words' ? t('studio.editor.design.wordsPutting') : t('studio.editor.design.wordsPut') }}</button>
                </div>
            </div>

            <div class="tabs ds-tabs" role="tablist" :aria-label="t('studio.editor.design.head')">
                <button v-for="x in TABS" :id="`ds-tab-${x.id}`" :key="x.id" type="button" role="tab" :aria-selected="tab === x.id" :aria-controls="`ds-panel-${x.id}`" :class="tab === x.id ? 'on' : ''" @click="tab = x.id as any">
                    {{ x.label }}<span v-if="x.n" class="n">{{ x.n }}</span>
                </button>
            </div>

            <!-- Edit it yourself -->
            <div v-show="tab === 'edit'" id="ds-panel-edit" class="pb col" role="tabpanel" aria-labelledby="ds-tab-edit">
                <p class="tx muted">{{ t('studio.editor.design.editIntro') }}</p>
                <p v-if="loadingFields && !fields.length" class="tx muted">{{ t('studio.editor.design.loadingFields') }}</p>
                <p v-else-if="fieldsError" class="tx" role="alert">
                    {{ t('studio.editor.design.fieldsFailed') }} <button type="button" class="lnk" @click="loadFields">{{ t('studio.editor.design.tryAgain') }}</button>
                </p>
                <template v-else>
                    <div v-for="f in textFields" :key="f.slot" class="fld ef" :class="{ off: !shown[f.slot] }">
                        <div class="ef-head">
                            <label class="lab" :for="`ds-${f.slot}`">{{ roleLabel(f) }}</label>
                            <button v-if="!f.required" type="button" :class="'sw' + (shown[f.slot] ? ' on' : '')" role="switch" :aria-checked="!!shown[f.slot]" :aria-label="t('studio.editor.design.showPart', { part: roleLabel(f) })" :disabled="!!busy || locked" @click="setShown(f, !shown[f.slot])"></button>
                        </div>
                        <textarea
                            v-if="(f.maxLines && f.maxLines > 1) || (f.text || '').length > 40"
                            :id="`ds-${f.slot}`"
                            v-model="texts[f.slot]"
                            class="in ta"
                            rows="2"
                            :maxlength="500"
                            :lang="lc"
                            :disabled="!!busy || locked || !shown[f.slot]"
                        ></textarea>
                        <input v-else :id="`ds-${f.slot}`" v-model="texts[f.slot]" class="in" :maxlength="500" :lang="lc" :disabled="!!busy || locked || !shown[f.slot]" />
                        <span v-if="tooLong(f)" class="hint warn-t">{{ t('studio.editor.design.tooLong') }}</span>
                        <span v-else-if="f.required && !(texts[f.slot] || '').trim()" class="hint warn-t">{{ t('studio.editor.design.needed') }}</span>
                        <span v-else-if="f.maxChars" class="hint">{{ t('studio.editor.design.chars', { n: (texts[f.slot] || '').length, max: f.maxChars }) }}</span>
                    </div>

                    <div v-for="f in imageFields" :key="f.slot" class="fld ef" :class="{ off: !shown[f.slot] }">
                        <div class="ef-head">
                            <span class="lab">{{ roleLabel(f) }}</span>
                            <span class="tx muted">{{ photoState(f) }}</span>
                            <span class="sp"></span>
                            <button v-if="f.editable" type="button" class="btn bg sm" :aria-expanded="openPhoto === f.slot" :disabled="!!busy || locked" @click="openPhoto = openPhoto === f.slot ? '' : f.slot">{{ t('studio.editor.design.changePhoto') }}</button>
                            <button v-if="!f.required" type="button" :class="'sw' + (shown[f.slot] ? ' on' : '')" role="switch" :aria-checked="!!shown[f.slot]" :aria-label="t('studio.editor.design.showPart', { part: roleLabel(f) })" :disabled="!!busy || locked" @click="setShown(f, !shown[f.slot])"></button>
                        </div>
                        <PostsPhotoPicker v-if="openPhoto === f.slot" v-model="photoFor[f.slot]" :max="1" :label="t('studio.editor.design.pickPhoto')" :disabled="!!busy || locked" />
                    </div>

                    <div class="row-wrap">
                        <button type="button" class="btn bp sm" :disabled="!editCount || !!busy || locked" @click="saveEdits">{{ busy === 'edit' ? t('studio.editor.design.saving') : t('studio.editor.design.saveEdits', { n: editCount }) }}</button>
                        <button v-if="editCount" type="button" class="btn bg sm" :disabled="!!busy" @click="resetEdits">{{ t('studio.editor.discard') }}</button>
                    </div>
                    <span class="hint">{{ t('studio.editor.design.editFree') }}</span>
                </template>
            </div>

            <!-- Ask Dikho -->
            <div v-show="tab === 'ask'" id="ds-panel-ask" class="pb col" role="tabpanel" aria-labelledby="ds-tab-ask">
                <form class="fld" @submit.prevent="ask">
                    <label class="lab" for="ds-ask">{{ t('studio.editor.design.changeLabel') }}</label>
                    <div class="row">
                        <input id="ds-ask" v-model="instruction" class="in" maxlength="500" :placeholder="t('studio.editor.design.changePlaceholder')" :disabled="locked || !!busy || aiOut" />
                        <button type="submit" class="btn bs sm" :disabled="locked || !!busy || aiOut || instruction.trim().length < 2">{{ busy === 'ask' ? t('studio.editor.design.changing') : t('studio.editor.design.change') }}</button>
                    </div>
                </form>
                <PostsPhotoPicker v-model="photoIds" :disabled="!!busy || locked" />
                <button type="button" class="btn bg sm start" :disabled="locked || !!busy || aiOut" @click="make">{{ busy === 'make' ? t('studio.editor.design.starting') : t('studio.editor.design.again') }}</button>
                <span v-if="aiLeft !== null" class="hint" :class="{ 'warn-t': aiOut }">{{ aiOut ? t('studio.editor.design.aiOut') : t('studio.editor.design.aiLeft', { n: aiLeft }) }}</span>
            </div>

            <!-- Other looks -->
            <div v-show="tab === 'looks'" id="ds-panel-looks" class="pb col" role="tabpanel" aria-labelledby="ds-tab-looks">
                <p class="tx muted">{{ t('studio.editor.design.looksIntro') }}</p>
                <p v-if="loadingLooks" class="tx muted">{{ t('studio.editor.design.looksLoading') }}</p>
                <p v-else-if="looks && !looks.length" class="tx muted">{{ t('studio.editor.design.looksNone') }}</p>
                <div v-else-if="looks" class="looks">
                    <button v-for="l in looks" :key="l.id" type="button" class="look" :disabled="!!busy || locked || aiOut" @click="useLook(l)">
                        <img :src="l.url" :alt="l.title" loading="lazy" />
                        <span>{{ l.title }}</span>
                    </button>
                </div>
                <span v-if="aiLeft !== null" class="hint" :class="{ 'warn-t': aiOut }">{{ aiOut ? t('studio.editor.design.aiOut') : t('studio.editor.design.aiLeft', { n: aiLeft }) }}</span>
            </div>

            <!-- Earlier versions -->
            <div v-show="tab === 'versions'" id="ds-panel-versions" class="pb col" role="tabpanel" aria-labelledby="ds-tab-versions">
                <p v-if="!history.length" class="tx muted">{{ t('studio.editor.design.versionsNone') }}</p>
                <template v-else>
                    <p class="tx muted">{{ t('studio.editor.design.versionsIntro') }}</p>
                    <div class="versions">
                        <div v-for="h in history" :key="h.revision" class="version">
                            <img :src="h.url" :alt="t('studio.editor.design.versionAlt', { kind: kindLabel(h.kind) })" loading="lazy" />
                            <span class="v-kind">{{ kindLabel(h.kind) }}</span>
                            <span v-if="h.at" class="tx muted">{{ when(h.at) }}</span>
                            <button type="button" class="btn bs sm" :disabled="!!busy || locked" @click="goBack(h)">{{ busy === 'restore' ? t('studio.editor.design.goingBack') : t('studio.editor.design.goBack') }}</button>
                        </div>
                    </div>
                </template>
            </div>

            <div v-if="caption" class="pb col cap">
                <span class="lab">{{ t('studio.editor.design.caption') }}</span>
                <p class="ts" style="white-space: pre-line" :lang="lc">{{ caption }}</p>
                <button type="button" class="btn bs sm start" :disabled="locked" @click="emit('caption', caption)">{{ t('studio.editor.design.useCaption') }}</button>
            </div>
            <div v-if="meta.credits?.length" class="pb credits">
                <i18n-t v-for="(c, i) in meta.credits" :key="i" keypath="studio.editor.design.credit" tag="p" class="tx muted" scope="global">
                    <template #name><a v-if="c.profile_url" class="lnk" :href="c.profile_url" target="_blank" rel="noopener noreferrer">{{ c.photographer || c.text }}</a><span v-else>{{ c.photographer || c.text }}</span></template>
                    <template #unsplash><a class="lnk" :href="c.photo_url || 'https://unsplash.com/'" target="_blank" rel="noopener noreferrer">Unsplash</a></template>
                </i18n-t>
            </div>
        </template>
    </section>
</template>

<style scoped>
.col {
    display: flex;
    flex-direction: column;
    gap: 12px;
}
.start {
    align-self: flex-start;
}
.row {
    display: flex;
    gap: 8px;
}
.row-wrap {
    display: flex;
    gap: 10px;
    align-items: center;
    flex-wrap: wrap;
}
.grow {
    flex: 1 1 auto;
    min-width: 0;
}
.note {
    margin: 0;
    padding: 9px 12px;
    border-radius: 8px;
    background: var(--sunk, #f1f5f9);
    font-size: 13px;
    line-height: 1.45;
    color: var(--ink-2, #334155);
}
.note.bad {
    background: #fef2f2;
    color: #991b1b;
}
.note.warn {
    background: #fffbeb;
    color: #92400e;
}
.note.words {
    display: flex;
    gap: 10px;
    align-items: center;
    flex-wrap: wrap;
    background: #eff6ff;
    color: #1e3a8a;
}
.ds-tabs {
    padding: 0 10px;
    overflow-x: auto;
    scrollbar-width: none;
}
.ef {
    gap: 6px;
}
.ef-head {
    display: flex;
    align-items: center;
    gap: 8px;
}
.ef-head .lab {
    flex: 1 1 auto;
}
.ef-head .lab + .tx {
    flex: 0 0 auto;
}
.ef.off .in {
    opacity: 0.55;
}
.ta {
    height: auto;
    min-height: 64px;
    padding: 9px 11px;
    line-height: 1.45;
    resize: vertical;
}
.warn-t {
    color: #b45309;
}
.looks,
.versions {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(118px, 1fr));
    gap: 10px;
}
.look,
.version {
    display: grid;
    gap: 6px;
    align-content: start;
    padding: 6px;
    border: 1px solid var(--line, #e2e8f0);
    border-radius: 10px;
    background: var(--card, #fff);
    text-align: left;
    font-size: 12.5px;
    font-weight: 500;
    color: var(--ink, #0f172a);
}
.look {
    cursor: pointer;
}
.look:hover:not(:disabled) {
    border-color: var(--ink, #0f172a);
}
.look:disabled {
    opacity: 0.55;
    cursor: not-allowed;
}
.look img,
.version img {
    width: 100%;
    aspect-ratio: 4 / 5;
    object-fit: contain;
    border-radius: 6px;
    background: var(--sunk, #f1f5f9);
}
.v-kind {
    font-weight: 600;
}
.cap {
    border-top: 1px solid var(--line, #e2e8f0);
}
.credits {
    padding-top: 0;
}
</style>
