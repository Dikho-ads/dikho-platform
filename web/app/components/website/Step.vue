<script setup lang="ts">
// One step of the Website module: gives the step inside it its key, so WebsiteSection can report to the menu.
const props = defineProps<{ name: string }>();
provideWebsiteStep(props.name);
</script>

<template>
    <slot />
</template>
