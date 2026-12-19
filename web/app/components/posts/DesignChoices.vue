<script setup lang="ts">
// The designs made for one post, side by side: tap the one you like. Shown only when more than one was made.
const props = defineProps<{ choices: any[]; busy?: boolean }>();
const emit = defineEmits<{ pick: [id: string] }>();
const { t } = useI18n();
const selected = computed(() => props.choices.find((c) => c.selected)?.id);
</script>

<template>
    <div v-if="choices.length > 1" class="dc" role="radiogroup" :aria-label="t('studio.editor.design.choose')">
        <button
            v-for="(c, i) in choices"
            :key="c.id"
            type="button"
            role="radio"
            class="dc-opt"
            :class="{ on: c.id === selected }"
            :aria-checked="c.id === selected"
            :disabled="busy"
            @click="c.id !== selected && emit('pick', c.id)"
        >
            <img :src="c.url" :alt="t('studio.editor.design.optionAlt', { n: i + 1 })" loading="lazy" />
            <span class="dc-name">{{ c.id === selected ? t('studio.editor.design.chosen') : t('studio.editor.design.option', { n: i + 1 }) }}</span>
        </button>
    </div>
</template>

<style scoped>
.dc {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 8px;
}
.dc-opt {
    display: grid;
    gap: 4px;
    padding: 4px;
    border: 2px solid var(--o-line, #e2e8f0);
    border-radius: var(--o-r-sm);
    background: #fff;
    text-align: center;
    cursor: pointer;
}
.dc-opt.on {
    border-color: var(--o-ink, #0f172a);
}
.dc-opt:disabled {
    opacity: 0.6;
    cursor: progress;
}
.dc-opt img {
    width: 100%;
    aspect-ratio: 4 / 5;
    object-fit: cover;
    border-radius: calc(var(--o-r-sm) - 2px);
    background: var(--o-slate-bg);
}
.dc-name {
    font-size: 12px;
    font-weight: 600;
}
</style>
