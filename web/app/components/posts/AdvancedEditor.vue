<script setup lang="ts">
// Advanced: the post's design in Creative Studio's own editor, live. Everything on the post can be changed:
// click an element to select it, drag to move, use the handles to resize or turn, double-click text to type.
// The panel changes the selected element (text, size, weight, colour, alignment, photo, colours, see-through,
// layer order). Every change shows at once; Save makes the finished post from it.
const props = defineProps<{ item: any; locked?: boolean }>();
const emit = defineEmits<{ design: [design: any] }>();
const { t } = useI18n();
const api = useApi();
const toast = useToast();
const { confirm } = useConfirm();

const canvas = ref<any>(null);
const el = ref<any>(null);
const dirty = ref(false);
const saving = ref(false);
const history = reactive({ canUndo: false, canRedo: false });
const replacing = ref<number[]>([]);
const showPhotos = ref(false);
const size = computed(() => ({ width: props.item?.design?.meta?.width || 1080, height: props.item?.design?.meta?.height || 1350 }));

function send(msg: Record<string, any>) {
    canvas.value?.send(msg);
}
function onSelect(element: any) {
    el.value = element;
    showPhotos.value = false;
    replacing.value = [];
}
function onChange(element: any) {
    dirty.value = true;
    if (element) el.value = element;
}
function update(changes: Record<string, any>, merge = false) {
    if (changes.text !== undefined) changes.text = String(changes.text).slice(0, 500);
    send({ type: 'update', props: changes, merge });
}
function action(type: string, extra: Record<string, any> = {}) {
    send({ type, ...extra });
}

// Text controls
const text = computed(() => el.value?.text || null);
const fontSize = computed(() => Math.round(text.value?.fontSize || 0));
function setSize(px: number) {
    if (px >= 6 && px <= 600) update({ fontSize: px }, true);
}
const bold = computed(() => (text.value?.fontWeight || 400) >= 600);
const ALIGN = ['left', 'center', 'right'] as const;

// Colours of shapes and pictures
const colors = computed<string[]>(() => (el.value?.colors || []).slice(0, 8));
function setColor(from: string, to: string) {
    update({ colors: { [from]: to } });
}

// Photos: one of the shop's photos goes in as a picture the editor keeps with the design.
watch(replacing, async (ids) => {
    if (!ids.length) return;
    const { data } = await api<any>('media');
    const photo = (data || []).find((m: any) => m.id === ids[0]);
    if (!photo) return;
    try {
        const blob = await fetch(photo.url).then((r) => r.blob());
        const dataUrl = await new Promise<string>((resolve, reject) => {
            const reader = new FileReader();
            reader.onload = () => resolve(String(reader.result));
            reader.onerror = reject;
            reader.readAsDataURL(blob);
        });
        send({ type: 'photo', dataUrl });
        showPhotos.value = false;
    } catch {
        toast.error(t('studio.editor.adv.photoFailed'));
    } finally {
        replacing.value = [];
    }
});

const opacity = computed(() => Math.round((el.value?.opacity ?? 1) * 100));

// Save → Creative Studio keeps the edited design → the platform takes it over (finished post).
async function save() {
    if (!dirty.value || saving.value) return;
    saving.value = true;
    send({ type: 'save' });
}
async function onSaved() {
    try {
        const res = await api<any>(`content/${props.item.id}/design/sync`, { method: 'POST' });
        dirty.value = false;
        emit('design', res.item.design);
        toast.ok(t('studio.editor.adv.saved'));
    } catch (e: any) {
        toast.error(e.message);
    } finally {
        saving.value = false;
    }
}
function onError(e: { action: string; message: string }) {
    if (e.action === 'save') {
        saving.value = false;
        toast.error(t('studio.editor.adv.saveFailed'));
    }
}
async function discard() {
    if (!dirty.value) return;
    if (!(await confirm({ title: t('studio.editor.adv.discardTitle'), body: t('studio.editor.adv.discardBody'), ok: t('studio.editor.discard') }))) return;
    dirty.value = false;
    el.value = null;
    canvas.value?.reload();
}

const typeLabel = computed(() => (el.value ? t(`studio.editor.adv.type.${['text', 'image', 'shape', 'group', 'background'].includes(el.value.type) ? el.value.type : 'element'}`) : ''));

onBeforeRouteLeave(async () => {
    if (dirty.value && !(await confirm({ title: t('studio.editor.adv.leaveTitle'), body: t('studio.editor.adv.leaveBody'), ok: t('studio.editor.adv.leave') }))) return false;
});
defineExpose({ dirty });
</script>

<template>
    <div class="adv">
        <div class="adv-canvas">
            <div class="adv-bar" role="toolbar" :aria-label="t('studio.editor.adv.tools')">
                <button type="button" class="btn bg sm" :disabled="!history.canUndo || locked" :title="t('studio.editor.adv.undo')" @click="action('undo')">↶ {{ t('studio.editor.adv.undo') }}</button>
                <button type="button" class="btn bg sm" :disabled="!history.canRedo || locked" :title="t('studio.editor.adv.redo')" @click="action('redo')">↷ {{ t('studio.editor.adv.redo') }}</button>
                <span class="sp"></span>
                <button v-if="dirty" type="button" class="btn bg sm" :disabled="saving" @click="discard">{{ t('studio.editor.discard') }}</button>
                <button type="button" class="btn bp sm" :disabled="!dirty || saving || locked" @click="save">{{ saving ? t('studio.editor.adv.saving') : t('studio.editor.adv.save') }}</button>
            </div>
            <PostsLiveCanvas
                ref="canvas"
                :item-id="item.id"
                mode="edit"
                :width="size.width"
                :height="size.height"
                @select="onSelect"
                @change="onChange"
                @history="Object.assign(history, $event)"
                @saved="onSaved"
                @error="onError"
            />
            <p class="hint">{{ t('studio.editor.adv.hint') }}</p>
        </div>

        <aside class="panel adv-side" :aria-label="t('studio.editor.adv.panel')">
            <div class="ph">
                <span class="eyb"><span>{{ el ? typeLabel : t('studio.editor.adv.panel') }}</span></span><span class="sp"></span>
                <span v-if="el?.tag" class="tag">{{ el.tag }}</span>
            </div>
            <div v-if="!el" class="pb col">
                <p class="tx muted">{{ t('studio.editor.adv.nothing') }}</p>
            </div>
            <div v-else class="pb col">
                <template v-if="text">
                    <label class="fld">
                        <span class="lab">{{ t('studio.editor.adv.text') }}</span>
                        <textarea class="in ta" rows="3" :value="text.text" :lang="item.language" :disabled="locked" @change="update({ text: ($event.target as HTMLTextAreaElement).value })"></textarea>
                        <span class="hint">{{ t('studio.editor.adv.textHint') }}</span>
                    </label>
                    <div class="grid2">
                        <label class="fld">
                            <span class="lab">{{ t('studio.editor.adv.size') }}</span>
                            <div class="stepper">
                                <button type="button" class="btn bs sm" :aria-label="t('studio.editor.adv.smaller')" :disabled="locked" @click="setSize(fontSize - 2)">−</button>
                                <input class="in" type="number" min="6" max="600" :value="fontSize" :disabled="locked" @change="setSize(Number(($event.target as HTMLInputElement).value))" />
                                <button type="button" class="btn bs sm" :aria-label="t('studio.editor.adv.bigger')" :disabled="locked" @click="setSize(fontSize + 2)">+</button>
                            </div>
                        </label>
                        <label class="fld">
                            <span class="lab">{{ t('studio.editor.adv.color') }}</span>
                            <input class="in color" type="color" :value="text.color" :disabled="locked" @input="update({ color: ($event.target as HTMLInputElement).value }, true)" />
                        </label>
                    </div>
                    <div class="row-wrap">
                        <div class="seg" role="group" :aria-label="t('studio.editor.adv.style')">
                            <button type="button" :class="bold ? 'on' : ''" :aria-pressed="bold" :disabled="locked" @click="update({ fontWeight: bold ? 400 : 700 })"><b>B</b></button>
                            <button type="button" :class="text.fontStyle === 'italic' ? 'on' : ''" :aria-pressed="text.fontStyle === 'italic'" :disabled="locked" @click="update({ fontStyle: text.fontStyle === 'italic' ? 'normal' : 'italic' })"><i>I</i></button>
                            <button type="button" :class="text.uppercase ? 'on' : ''" :aria-pressed="text.uppercase" :disabled="locked" @click="update({ uppercase: !text.uppercase })">AA</button>
                        </div>
                        <div class="seg" role="group" :aria-label="t('studio.editor.adv.align')">
                            <button v-for="a in ALIGN" :key="a" type="button" :class="text.align === a ? 'on' : ''" :aria-pressed="text.align === a" :disabled="locked" @click="update({ align: a })">{{ t(`studio.editor.adv.alignTo.${a}`) }}</button>
                        </div>
                    </div>
                </template>

                <template v-if="el.type === 'image' || el.type === 'background'">
                    <button type="button" class="btn bs sm start" :aria-expanded="showPhotos" :disabled="locked" @click="showPhotos = !showPhotos">{{ t('studio.editor.design.changePhoto') }}</button>
                    <PostsPhotoPicker v-if="showPhotos" v-model="replacing" :max="1" :label="t('studio.editor.design.pickPhoto')" :disabled="locked" />
                    <span class="hint">{{ t('studio.editor.adv.cropHint') }}</span>
                </template>

                <div v-if="colors.length && el.type !== 'text'" class="fld">
                    <span class="lab">{{ t('studio.editor.adv.colors') }}</span>
                    <div class="swatches">
                        <label v-for="c in colors" :key="c" class="swatch" :style="{ background: c }" :title="c">
                            <input type="color" :value="c" :aria-label="t('studio.editor.adv.colorOf', { c })" :disabled="locked" @change="setColor(c, ($event.target as HTMLInputElement).value)" />
                        </label>
                    </div>
                </div>

                <label v-if="el.type !== 'background'" class="fld">
                    <span class="lab">{{ t('studio.editor.adv.opacity', { n: opacity }) }}</span>
                    <input type="range" min="10" max="100" step="5" :value="opacity" :disabled="locked" @input="update({ opacity: Number(($event.target as HTMLInputElement).value) / 100 }, true)" />
                </label>

                <div v-if="el.type !== 'background'" class="row-wrap">
                    <button type="button" class="btn bg sm" :disabled="locked" @click="action('arrange', { where: 'forward' })">{{ t('studio.editor.adv.forward') }}</button>
                    <button type="button" class="btn bg sm" :disabled="locked" @click="action('arrange', { where: 'backward' })">{{ t('studio.editor.adv.backward') }}</button>
                    <button type="button" class="btn bg sm" :disabled="locked" @click="action('duplicate')">{{ t('studio.editor.adv.duplicate') }}</button>
                    <button type="button" class="btn bg sm danger" :disabled="locked" @click="action('remove')">{{ t('studio.editor.adv.remove') }}</button>
                </div>
            </div>
        </aside>
    </div>
</template>

<style scoped>
.adv {
    display: flex;
    gap: 16px;
    align-items: flex-start;
    flex-wrap: wrap;
}
.adv-canvas {
    flex: 2 1 420px;
    min-width: 0;
    display: grid;
    gap: 10px;
}
.adv-bar {
    display: flex;
    gap: 6px;
    align-items: center;
    flex-wrap: wrap;
}
.adv-side {
    flex: 1 1 280px;
    min-width: 0;
    position: sticky;
    top: 76px;
}
.col {
    display: flex;
    flex-direction: column;
    gap: 12px;
}
.start {
    align-self: flex-start;
}
.row-wrap {
    display: flex;
    gap: 8px;
    align-items: center;
    flex-wrap: wrap;
}
.grid2 {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 10px;
}
.ta {
    height: auto;
    min-height: 70px;
    padding: 9px 11px;
    line-height: 1.45;
    resize: vertical;
}
.stepper {
    display: flex;
    gap: 4px;
}
.stepper .in {
    text-align: center;
    padding: 0 4px;
}
.color {
    padding: 3px;
    cursor: pointer;
}
.swatches {
    display: flex;
    gap: 6px;
    flex-wrap: wrap;
}
.swatch {
    position: relative;
    width: 30px;
    height: 30px;
    border-radius: 8px;
    border: 1px solid var(--line-2, #cbd5e1);
    cursor: pointer;
    overflow: hidden;
}
.swatch input {
    position: absolute;
    inset: 0;
    opacity: 0;
    cursor: pointer;
}
.danger {
    color: #b91c1c;
}
@media (max-width: 899px) {
    .adv-side {
        position: static;
    }
}
</style>
