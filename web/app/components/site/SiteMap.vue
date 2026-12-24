<script setup lang="ts">
// The business on Google Maps, loaded when the visitor scrolls near it. With a Maps key (NUXT_PUBLIC_GOOGLE_MAPS_KEY, the
// free Maps Embed API) it is Google's place map; without one, the map Google Maps gives for "share, embed".
const props = defineProps<{ query: string; label: string; lang: string }>();
const key = useRuntimeConfig().public.googleMapsKey;
const src = computed(() =>
    key
        ? `https://www.google.com/maps/embed/v1/place?key=${encodeURIComponent(key)}&q=${encodeURIComponent(props.query)}&zoom=16&language=${props.lang}&region=IN`
        : `https://maps.google.com/maps?q=${encodeURIComponent(props.query)}&z=16&hl=${props.lang}&output=embed`,
);
</script>

<template>
    <iframe class="sx-map" :src="src" :title="label" loading="lazy" allowfullscreen referrerpolicy="no-referrer-when-downgrade"></iframe>
</template>

<style>
.sx-map {
    display: block;
    width: 100%;
    height: 100%;
    border: 0;
    background: var(--soft, #eef0f2);
}
</style>
