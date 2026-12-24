<script setup lang="ts">
// The switch above the preview: phone or laptop.
const model = defineModel<'phone' | 'laptop'>({ required: true });
const { t } = useI18n();
const ICON = { phone: 'M8 3h8a1.500 1.500 0 0 1 1.500 1.500v15A1.500 1.500 0 0 1 16 21H8a1.500 1.500 0 0 1-1.500-1.500v-15A1.500 1.500 0 0 1 8 3zM11 18h2', laptop: 'M5 5h14a1 1 0 0 1 1 1v10H4V6a1 1 0 0 1 1-1zM2 19h20' };
</script>

<template>
    <div class="ds" role="group" :aria-label="t('website.preview.title')">
        <button v-for="d in ['phone', 'laptop'] as const" :key="d" type="button" :class="{ on: model === d }" :aria-pressed="model === d" @click="model = d">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path :d="ICON[d]" /></svg>{{ t(`website.preview.${d}`) }}
        </button>
    </div>
</template>

<style scoped>
.ds { display: inline-flex; padding: 4px; border-radius: 12px; background: #e6eaf0; }
.ds button { display: inline-flex; align-items: center; justify-content: center; gap: 7px; height: 36px; padding: 0 14px; border: 0; border-radius: 9px; background: none; color: var(--ink-2); font: 600 14px/1 var(--f); cursor: pointer; transition: background .15s; }
.ds button.on { background: #fff; color: var(--ink); box-shadow: 0 1px 3px rgba(15, 23, 42, .16); }
.ds svg { width: 18px; fill: none; stroke: currentColor; stroke-width: 1.9; stroke-linecap: round; stroke-linejoin: round; }
.ds button:focus-visible { outline: 2px solid var(--ink); outline-offset: 1px; }
@media (max-width: 899px) { .ds button { height: 40px; } }
</style>
