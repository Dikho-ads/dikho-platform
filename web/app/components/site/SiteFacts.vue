<script setup lang="ts">
// What makes a visitor trust a business in one look: the rating, whether it is open, the years. Only what is true for it.
const { s, t } = useSitePage();
const on = computed(() => s.value.custom?.hero?.facts !== false);
</script>

<template>
    <ul v-if="on && (s.open_now || s.rating || s.years)" class="sxf">
        <li v-if="s.rating"><svg width="15" height="15" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 2.600l2.900 5.900 6.500.9-4.700 4.600 1.100 6.500L12 17.400l-5.800 3.100 1.100-6.500L2.600 9.400l6.500-.9z" /></svg><b>{{ s.rating.value }}</b> {{ t('ratingBy', { count: s.rating.count, source: s.rating.source }) }}</li>
        <li v-if="s.open_now" class="sxf__open" :class="{ shut: !s.open_now.open }">{{ s.open_now.label }}</li>
        <li v-if="s.years && s.years > 1">{{ t('sinceShort', { year: s.since_year }) }}</li>
    </ul>
</template>

<style>
.sxf {
    display: flex;
    flex-wrap: wrap;
    gap: 6px 26px;
    font-size: 15px;
    line-height: 1.4;
}
.sxf li {
    display: inline-flex;
    align-items: center;
    gap: 6px;
}
.sxf b {
    font-weight: 700;
    color: var(--ink);
}
.sxf svg {
    color: var(--ink);
}
.sxf__open::before {
    content: '';
    width: 7px;
    height: 7px;
    margin-right: 2px;
    border-radius: 50%;
    background: #22a35a;
}
.sxf__open.shut::before {
    background: #c9554a;
}
</style>
