<script setup lang="ts">
// The picture of a product or service: the owner's photo, or a drawing of that kind of thing (site-art).
defineProps<{ photo?: string | null; art: string; name: string; eager?: boolean }>();
</script>

<template>
    <img v-if="photo" :src="photo" :alt="name" class="sa" :loading="eager ? undefined : 'lazy'" decoding="async" />
    <img v-else :src="art" alt="" class="sa sa--draw" width="240" height="240" :loading="eager ? undefined : 'lazy'" decoding="async" />
</template>

<!-- Three classes, to stand above the templates' own img rules. -->
<style>
img.sa.sa.sa--draw {
    width: 100%;
    height: 100%;
    object-fit: contain;
    padding: 15%;
    box-sizing: border-box;
    display: block;
}
</style>
