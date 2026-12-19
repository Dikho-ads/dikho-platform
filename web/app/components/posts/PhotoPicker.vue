<script setup lang="ts">
// Pick up to four of the shop's own photos for a design. Empty when the shop has none yet.
const model = defineModel<number[]>({ default: () => [] });
const props = defineProps<{ disabled?: boolean }>();
const MAX = 4;
const { t } = useI18n();
const { data } = useApiData<any>('design-photos', 'media', { lazy: true });
const photos = computed<any[]>(() => (data.value?.data || []).filter((m: any) => ['gallery', 'product', 'cover'].includes(m.kind)));

function toggle(id: number) {
    if (props.disabled) return;
    if (model.value.includes(id)) model.value = model.value.filter((x) => x !== id);
    else if (model.value.length < MAX) model.value = [...model.value, id];
}
</script>

<template>
    <div v-if="photos.length" class="pp">
        <span class="lab">{{ t('studio.editor.design.photosLabel') }}</span>
        <div class="pp-grid" role="group" :aria-label="t('studio.editor.design.photosLabel')">
            <button v-for="p in photos" :key="p.id" type="button" class="pp-item" :class="{ on: model.includes(p.id) }" :aria-pressed="model.includes(p.id)" :disabled="disabled || (!model.includes(p.id) && model.length >= MAX)" @click="toggle(p.id)">
                <img :src="p.url" :alt="p.caption || t('studio.editor.design.photoAlt')" loading="lazy" />
            </button>
        </div>
        <span class="tx muted">{{ t('studio.editor.design.photosHint', { n: model.length, max: MAX }) }}</span>
    </div>
    <NuxtLink v-else class="tx muted lnk" to="/app/settings?tab=shop">{{ t('studio.editor.design.addPhotos') }}</NuxtLink>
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
.pp-item {
    padding: 0;
    border: 2px solid transparent;
    border-radius: var(--o-r-sm);
    overflow: hidden;
    background: var(--o-slate-bg);
    cursor: pointer;
    aspect-ratio: 1;
}
.pp-item.on {
    border-color: var(--o-ink, #0f172a);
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
</style>
