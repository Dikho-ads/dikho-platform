<script setup lang="ts">
// Pick the shop's own photos for a design (up to `max`), or upload a new one into the shop's photos.
const model = defineModel<number[]>({ default: () => [] });
const props = withDefaults(defineProps<{ disabled?: boolean; max?: number; label?: string }>(), { max: 4, label: '' });
const { t } = useI18n();
const api = useApi();
const toast = useToast();
const { data, refresh } = useApiData<any>('design-photos', 'media', { lazy: true });
const KINDS = ['photo', 'product', 'cover'];
const photos = computed<any[]>(() => (data.value?.data || []).filter((m: any) => KINDS.includes(m.kind)));
const single = computed(() => props.max === 1);

function toggle(id: number) {
    if (props.disabled) return;
    if (model.value.includes(id)) model.value = model.value.filter((x) => x !== id);
    else if (single.value) model.value = [id];
    else if (model.value.length < props.max) model.value = [...model.value, id];
}

const uploading = ref(false);
const fileInput = ref<HTMLInputElement | null>(null);
async function upload(e: Event) {
    const file = (e.target as HTMLInputElement).files?.[0];
    (e.target as HTMLInputElement).value = '';
    if (!file || uploading.value) return;
    uploading.value = true;
    try {
        const body = new FormData();
        body.append('file', file);
        body.append('kind', 'photo');
        const res = await api<{ data: { id: number } }>('media', { method: 'POST', body });
        await refresh();
        toggle(res.data.id);
    } catch (err: any) {
        toast.error(err.field?.('file') || err.message);
    } finally {
        uploading.value = false;
    }
}
</script>

<template>
    <div class="pp">
        <span class="lab">{{ label || t('studio.editor.design.photosLabel') }}</span>
        <div class="pp-grid" role="group" :aria-label="label || t('studio.editor.design.photosLabel')">
            <button
                v-for="p in photos"
                :key="p.id"
                type="button"
                class="pp-item"
                :class="{ on: model.includes(p.id) }"
                :aria-pressed="model.includes(p.id)"
                :disabled="disabled || (!single && !model.includes(p.id) && model.length >= max)"
                @click="toggle(p.id)"
            >
                <img :src="p.url" :alt="p.caption || t('studio.editor.design.photoAlt')" loading="lazy" />
            </button>
            <button type="button" class="pp-add" :disabled="disabled || uploading" @click="fileInput?.click()">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14" /></svg>
                <span>{{ uploading ? t('studio.editor.design.uploading') : t('studio.editor.design.upload') }}</span>
            </button>
            <input ref="fileInput" type="file" accept="image/jpeg,image/png,image/webp" hidden @change="upload" />
        </div>
        <span v-if="!single" class="hint">{{ t('studio.editor.design.photosHint', { n: model.length, max }) }}</span>
    </div>
</template>

<style scoped>
.pp {
    display: grid;
    gap: 6px;
}
.pp-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(64px, 1fr));
    gap: 6px;
}
.pp-item,
.pp-add {
    padding: 0;
    border: 2px solid transparent;
    border-radius: 8px;
    overflow: hidden;
    background: var(--sunk, #f1f5f9);
    cursor: pointer;
    aspect-ratio: 1;
}
.pp-item.on {
    border-color: var(--ink, #0f172a);
}
.pp-item:disabled:not(.on) {
    opacity: 0.45;
    cursor: not-allowed;
}
.pp-item img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.pp-add {
    display: grid;
    place-content: center;
    justify-items: center;
    gap: 2px;
    border: 1px dashed var(--line-2, #cbd5e1);
    color: var(--ink-2, #334155);
    font-size: 11.5px;
    font-weight: 500;
}
.pp-add svg {
    width: 18px;
    height: 18px;
    fill: none;
    stroke: currentColor;
    stroke-width: 2;
    stroke-linecap: round;
}
.pp-add:disabled {
    opacity: 0.6;
    cursor: progress;
}
</style>
