<script setup lang="ts">
// A real map of the business location (OpenStreetMap, no key needed), loaded only when scrolled to.
// Shown only when the business has coordinates; the parent sets size and corner radius.
const props = defineProps<{ lat: number; lng: number; label: string }>();
const d = 0.006;
const src = computed(
    () =>
        `https://www.openstreetmap.org/export/embed.html?bbox=${props.lng - d},${props.lat - d * 0.6},${props.lng + d},${props.lat + d * 0.6}&layer=mapnik&marker=${props.lat},${props.lng}`,
);
</script>

<template>
    <iframe class="site-map" :src="src" :title="label" loading="lazy" referrerpolicy="no-referrer"></iframe>
</template>

<style scoped>
.site-map {
    display: block;
    width: 100%;
    height: 100%;
    border: 0;
    filter: saturate(0.85);
}
</style>
