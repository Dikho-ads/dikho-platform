<script setup lang="ts">
// One contact, opened from the list: WhatsApp / Call, where things stand (status), what they want, when to
// call back, birthday, tags, offers consent (opt-out shown plainly) and what they asked before.
// Status, call-back date and consent save on tap; the text fields save with one button.
// API: GET/PATCH customers/{id}, POST customers/{id}/contacted.
const props = defineProps<{
    id: number;
    waHref: (c: any) => string | null;
    telHref: (c: any) => string | null;
    /** Enquiries from the inbox that belong to this person (the contact API only gives the latest). */
    enquiries?: any[];
}>();
const emit = defineEmits<{ close: []; updated: [c: any]; contacted: [c: any, via: 'whatsapp' | 'call'] }>();

const api = useApi();
const toast = useToast();
const { t, te } = useI18n();

const c = ref<any | null>(null);
const failed = ref('');
const loading = ref(true);
const form = reactive({ interest: '', birthday: '', notes: '', tags: [] as string[] });
const tagDraft = ref('');
const saving = ref(false);
const busy = ref('');

const STATUSES = ['new', 'contacted', 'interested', 'won', 'lost'] as const;
const TONE: Record<string, string> = { new: 'blue', contacted: 'violet', interested: 'amber', won: 'green', lost: 'slate' };

function fill(x: any) {
    c.value = x;
    form.interest = x.interest ?? '';
    form.birthday = x.birthday ?? '';
    form.notes = x.notes ?? '';
    form.tags = [...(x.tags ?? [])];
}

async function load() {
    loading.value = true;
    failed.value = '';
    try {
        const res = await api<{ data: any }>(`customers/${props.id}`);
        fill(res.data ?? res);
    } catch (e: any) {
        failed.value = e.message || t('customers.sheet.loadFailed');
    } finally {
        loading.value = false;
    }
}
watch(() => props.id, load, { immediate: true });

const dirty = computed(() => {
    const x = c.value;
    if (!x) return false;
    return form.interest.trim() !== (x.interest ?? '') || form.birthday !== (x.birthday ?? '') || form.notes.trim() !== (x.notes ?? '') || JSON.stringify(form.tags) !== JSON.stringify(x.tags ?? []);
});

async function patch(body: Record<string, any>, key: string) {
    if (!c.value) return;
    busy.value = key;
    try {
        const res = await api<{ data: any }>(`customers/${c.value.id}`, { method: 'PATCH', body });
        const next = res.data ?? res;
        // keep unsaved text edits while a quick field saves
        const keep = dirty.value ? { ...form, tags: [...form.tags] } : null;
        fill(next);
        if (keep) Object.assign(form, keep);
        emit('updated', next);
        return true;
    } catch (e: any) {
        toast.error(e.message);
        return false;
    } finally {
        busy.value = '';
    }
}

const setStatus = (s: string) => c.value && c.value.status !== s && patch({ status: s }, 'status:' + s);
const setFollow = (d: string | null) => patch({ follow_up_on: d || null }, 'follow');
const setConsent = (v: boolean) => patch({ whatsapp_consent: v }, 'consent');

async function save() {
    saving.value = true;
    const ok = await patch({ interest: form.interest.trim() || null, birthday: form.birthday || null, notes: form.notes.trim() || null, tags: form.tags }, 'save');
    saving.value = false;
    if (ok) toast.ok(t('customers.sheet.saved'));
}

function addTag() {
    const v = tagDraft.value.replace(/,/g, ' ').trim().slice(0, 30);
    if (v && !form.tags.includes(v) && form.tags.length < 10) form.tags.push(v);
    tagDraft.value = '';
}
function tagKey(e: KeyboardEvent) {
    if (e.key === 'Enter' || e.key === ',') {
        e.preventDefault();
        addTag();
    } else if (e.key === 'Backspace' && !tagDraft.value && form.tags.length) form.tags.pop();
}

const plusDays = (n: number) => {
    const d = new Date();
    d.setDate(d.getDate() + n);
    return isoDate(d);
};
const quickDates = computed(() => [
    { label: t('customers.sheet.tomorrow'), v: plusDays(1) },
    { label: t('customers.sheet.in3'), v: plusDays(3) },
    { label: t('customers.sheet.nextWeek'), v: plusDays(7) },
]);
const today = isoDate();
const maxBirthday = plusDays(-1);

const history = computed(() => {
    const seen = new Set<number>();
    const list: { id: number; message: string | null; source: string | null; created_at: string; product?: string | null }[] = [];
    const push = (e: any) => {
        if (!e || seen.has(e.id)) return;
        seen.add(e.id);
        list.push({ id: e.id, message: e.message, source: e.source, created_at: e.created_at, product: e.product?.name ?? null });
    };
    (c.value?.enquiries ?? []).forEach(push);
    (props.enquiries ?? []).forEach(push);
    push(c.value?.latest_enquiry);
    return list.sort((a, b) => (a.created_at < b.created_at ? 1 : -1));
});

const sourceName = (s: string | null | undefined, fallback?: string | null) => (s ? (te(`customers.source.${s}`) ? t(`customers.source.${s}`) : fallback || s) : '');
const when = (iso: string) => (iso.slice(0, 10) === today ? time(iso) : day(iso));
const phoneText = (p?: string | null) => (p && p.length === 10 ? `${p.slice(0, 5)} ${p.slice(5)}` : p || '');

const wa = computed(() => (c.value ? props.waHref(c.value) : null));
const tel = computed(() => (c.value ? props.telHref(c.value) : null));

function contacted(via: 'whatsapp' | 'call') {
    if (!c.value) return;
    emit('contacted', c.value, via);
    if (c.value.status === 'new') c.value = { ...c.value, status: 'contacted', last_contacted_at: new Date().toISOString() };
}

function onKey(e: KeyboardEvent) {
    if (e.key === 'Escape') emit('close');
}
onMounted(() => window.addEventListener('keydown', onKey));
onBeforeUnmount(() => window.removeEventListener('keydown', onKey));
</script>

<template>
    <div class="o-sheet-bg" @click.self="emit('close')">
        <div class="o-sheet cs" role="dialog" aria-modal="true" :aria-label="c?.name || t('customers.title')">
            <div class="o-sheet__head">
                <div class="cs__who">
                    <b class="o-h2 cs__name">{{ c?.name || '…' }}</b>
                    <span v-if="c" class="o-small">{{ phoneText(c.phone) }}<template v-if="c.source"> · {{ sourceName(c.source, c.source_label) }}</template></span>
                </div>
                <button type="button" class="cs__x" :aria-label="t('customers.sheet.close')" @click="emit('close')">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" /></svg>
                </button>
            </div>

            <div v-if="loading" class="o-sheet__body">
                <div class="o-skel" style="height: 48px"></div>
                <div class="o-skel" style="height: 90px"></div>
                <div class="o-skel" style="height: 140px"></div>
            </div>
            <div v-else-if="failed || !c" class="o-sheet__body">
                <div class="o-empty">
                    <p class="o-h3">{{ t('customers.sheet.loadFailed') }}</p>
                    <p class="o-small">{{ failed }}</p>
                    <button type="button" class="btn bs md" @click="load">{{ t('customers.retry') }}</button>
                </div>
            </div>
            <div v-else class="o-sheet__body">
                <div class="cs__acts">
                    <a v-if="wa" :href="wa" target="_blank" rel="noopener" class="btn xl wa" @click="contacted('whatsapp')">
                        <svg viewBox="0 0 24 24" class="cs__ic" aria-hidden="true"><path d="M4 20l1.3-3.9A8 8 0 1 1 8 19z" /></svg>
                        {{ t('customers.row.whatsapp') }}
                    </a>
                    <a v-if="tel" :href="tel" class="btn xl call-soft" @click="contacted('call')">
                        <svg viewBox="0 0 24 24" class="cs__ic" aria-hidden="true"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2" /></svg>
                        {{ t('customers.row.call') }}
                    </a>
                </div>
                <p v-if="c.last_contacted_at" class="o-small cs__last">{{ t('customers.sheet.lastTalked', { when: relative(c.last_contacted_at) }) }}</p>

                <div v-if="c.opted_out" class="o-banner cs__opt" role="note">
                    <svg viewBox="0 0 24 24" class="cs__ic" aria-hidden="true"><path d="M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18zM5.6 5.6l12.8 12.8" /></svg>
                    <div class="grow">
                        <b>{{ t('customers.sheet.optedOut') }}</b>
                        <div class="o-small cs__optt">{{ t('customers.sheet.optedOutText') }}</div>
                    </div>
                </div>
                <div v-else class="cs__consent" :class="{ yes: c.whatsapp_consent }">
                    <span class="grow">{{ c.whatsapp_consent ? t('customers.sheet.consentYes') : t('customers.sheet.consentNo') }}</span>
                    <button v-if="c.whatsapp_consent" type="button" class="btn bg md" :disabled="busy === 'consent'" @click="setConsent(false)">{{ t('customers.sheet.consentStop') }}</button>
                    <button v-else type="button" class="btn bs md" :disabled="busy === 'consent'" @click="setConsent(true)">{{ t('customers.sheet.consentGive') }}</button>
                </div>

                <section class="cs__sec">
                    <span class="o-label cs__lbl">{{ t('customers.sheet.status') }}</span>
                    <div class="cs__chips" role="radiogroup">
                        <button
                            v-for="s in STATUSES"
                            :key="s"
                            type="button"
                            role="radio"
                            class="cs__chip"
                            :class="[TONE[s], { on: c.status === s }]"
                            :aria-checked="c.status === s"
                            :disabled="busy.startsWith('status')"
                            @click="setStatus(s)"
                        >
                            {{ t(`customers.status.${s}`) }}
                        </button>
                    </div>
                </section>

                <section class="cs__sec">
                    <span class="o-label cs__lbl">{{ t('customers.sheet.followUp') }}</span>
                    <div class="cs__chips">
                        <button v-for="q in quickDates" :key="q.v" type="button" class="cs__chip" :class="{ on: c.follow_up_on === q.v }" :disabled="busy === 'follow'" @click="setFollow(q.v)">{{ q.label }}</button>
                        <input class="o-input cs__date" type="date" :min="today" :value="c.follow_up_on || ''" :aria-label="t('customers.sheet.followUp')" @change="setFollow(($event.target as HTMLInputElement).value)" />
                        <button v-if="c.follow_up_on" type="button" class="btn bg md" :disabled="busy === 'follow'" @click="setFollow(null)">{{ t('customers.sheet.clearDate') }}</button>
                    </div>
                </section>

                <label class="o-field">
                    <span>{{ t('customers.sheet.interest') }}</span>
                    <input v-model="form.interest" class="o-input" maxlength="200" :placeholder="t('customers.sheet.interestPh')" />
                </label>

                <div class="cs__two">
                    <label class="o-field">
                        <span>{{ t('customers.sheet.birthday') }}</span>
                        <input v-model="form.birthday" class="o-input" type="date" :max="maxBirthday" />
                    </label>
                    <div class="o-field">
                        <span>{{ t('customers.sheet.tags') }}</span>
                        <div class="cs__tags o-input">
                            <span v-for="tag in form.tags" :key="tag" class="cs__tag">
                                {{ tag }}
                                <button type="button" :aria-label="t('customers.sheet.removeTag', { tag })" @click="form.tags = form.tags.filter((x) => x !== tag)">×</button>
                            </span>
                            <input v-model="tagDraft" :placeholder="form.tags.length ? '' : t('customers.sheet.tagsPh')" maxlength="30" @keydown="tagKey" @blur="addTag" />
                        </div>
                    </div>
                </div>

                <label class="o-field">
                    <span>{{ t('customers.sheet.notes') }}</span>
                    <textarea v-model="form.notes" class="o-input" rows="2" maxlength="1000"></textarea>
                </label>

                <section class="cs__sec">
                    <span class="o-label cs__lbl">{{ t('customers.sheet.history') }}</span>
                    <p v-if="!history.length" class="o-small">{{ t('customers.sheet.noHistory') }}</p>
                    <ul v-else class="cs__hist">
                        <li v-for="h in history" :key="h.id">
                            <span class="cs__hwhen">{{ when(h.created_at) }}<template v-if="h.source"> · {{ sourceName(h.source) }}</template></span>
                            <span class="cs__hmsg">{{ h.message || (h.product ? t('customers.enquiry.about', { product: h.product }) : t('customers.enquiry.noMessage')) }}</span>
                        </li>
                    </ul>
                </section>
            </div>

            <div v-if="c && dirty" class="o-sheet__foot">
                <button type="button" class="btn xl bp cs__save" :disabled="saving" @click="save">{{ saving ? t('customers.sheet.saving') : t('customers.sheet.save') }}</button>
            </div>
        </div>
    </div>
</template>

<style scoped>
.cs { max-width: 600px; }
.cs__who { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 3px; }
.cs__name { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.cs__x { width: 44px; height: 44px; border-radius: 12px; border: 0; background: var(--sunk); color: var(--ink-2); display: grid; place-items: center; cursor: pointer; flex-shrink: 0; }
.cs__x svg { width: 20px; height: 20px; fill: none; stroke: currentColor; stroke-width: 2; stroke-linecap: round; }
.cs__ic { width: 20px; height: 20px; fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; flex-shrink: 0; }
.cs__acts { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
.cs__acts .btn { width: 100%; }
.cs__last { margin-top: -6px; }
.cs__opt { background: var(--o-rose-bg); color: #881337; align-items: flex-start; }
.cs__optt { color: #9f1239; margin-top: 3px; }
.cs__consent { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; padding: 12px 14px; border-radius: var(--o-r-sm); background: var(--o-slate-bg); font: 500 14px/1.45 var(--f); color: var(--ink-2); }
.cs__consent.yes { background: var(--o-wa-bg); color: #14532d; }
.cs__consent .grow { flex: 1 1 220px; }
.cs__sec { display: flex; flex-direction: column; gap: 10px; }
.cs__lbl { font-size: 14px; color: var(--ink); }
.cs__chips { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
.cs__chip { height: 44px; padding: 0 16px; border-radius: 99px; border: 1.5px solid var(--line-2); background: var(--card); color: var(--ink-2); font: 600 14px/1 var(--f); cursor: pointer; transition: all .15s; }
.cs__chip:hover { border-color: var(--ink-4); }
.cs__chip.on { background: var(--ink); border-color: var(--ink); color: #fff; }
.cs__chip.on.blue { background: var(--o-blue); border-color: var(--o-blue); }
.cs__chip.on.violet { background: var(--o-violet); border-color: var(--o-violet); }
.cs__chip.on.amber { background: var(--o-amber); border-color: var(--o-amber); }
.cs__chip.on.green { background: var(--o-green); border-color: var(--o-green); }
.cs__chip.on.slate { background: #475569; border-color: #475569; }
.cs__date { width: auto; height: 44px; flex: 0 1 170px; }
.cs__two { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1.4fr); gap: 14px; }
.cs__tags { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; height: auto; min-height: 48px; padding: 6px 10px; cursor: text; }
.cs__tags input { flex: 1; min-width: 90px; border: 0; outline: 0; font: 400 15px/1 var(--f); background: none; height: 32px; color: var(--ink); }
.cs__tag { display: inline-flex; align-items: center; gap: 4px; height: 30px; padding: 0 4px 0 10px; border-radius: 99px; background: var(--acc-soft); color: var(--acc-ink); font: 600 13px/1 var(--f); }
.cs__tag button { width: 24px; height: 24px; border: 0; background: none; color: inherit; font-size: 17px; line-height: 1; cursor: pointer; border-radius: 50%; }
.cs__hist { list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; gap: 8px; }
.cs__hist li { display: flex; flex-direction: column; gap: 4px; padding: 12px 14px; border-radius: 12px; background: var(--o-wa-bg); border-top-left-radius: 4px; }
.cs__hwhen { font: 500 12.5px/1.2 var(--f); color: var(--ink-3); }
.cs__hmsg { font: 400 14.5px/1.45 var(--f); color: var(--ink); white-space: pre-line; }
.cs__save { flex: 1; }
@media (max-width: 560px) {
    .cs__two { grid-template-columns: 1fr; }
}
</style>
