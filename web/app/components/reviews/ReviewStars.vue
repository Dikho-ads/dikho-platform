<script setup lang="ts">
// Five stars for a rating (read only). The rating is also read out in words for screen readers.
const props = withDefaults(defineProps<{ rating: number; size?: number }>(), { size: 18 });
const { t } = useI18n();
const label = computed(() => t('reviews.stars', { n: Math.round(props.rating * 10) / 10 }));
</script>

<template>
    <span class="rs" role="img" :aria-label="label" :style="{ '--s': size + 'px' }">
        <svg v-for="i in 5" :key="i" viewBox="0 0 24 24" :class="{ on: i <= Math.round(rating) }" aria-hidden="true">
            <path d="M12 3.2l2.7 5.6 6.1.8-4.5 4.2 1.1 6.1L12 17l-5.4 2.9 1.1-6.1L3.2 9.6l6.1-.8z" />
        </svg>
    </span>
</template>

<style scoped>
.rs { display: inline-flex; gap: 2px; }
.rs svg { width: var(--s); height: var(--s); fill: #e2e8f0; stroke: none; }
.rs svg.on { fill: #f5a524; }
</style>
