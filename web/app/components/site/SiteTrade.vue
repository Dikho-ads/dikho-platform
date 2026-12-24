<script setup lang="ts">
// What some trades must show, on every design: a clinic's doctors and rates, a builder's RERA numbers.
defineProps<{ tone?: 'soft' | 'night' }>();
</script>

<template>
    <SitePeople :tone="tone" />
    <SiteRates :tone="tone" />
    <SiteRera :tone="tone ?? 'soft'" />
</template>
