<script setup lang="ts">
// The few small line icons a business website needs for its actions. Nothing decorative.
const PATHS: Record<string, string> = {
    whatsapp: 'M12 3.500a8.500 8.500 0 0 0-7.300 12.800L3.500 20.500l4.300-1.100A8.500 8.500 0 1 0 12 3.500zM9 8.500c-.5.900-.2 2.300 1.300 3.900s3.100 2.200 4.200 1.800l.8-1.400-2-1.100-.9.800c-.8-.4-1.400-1-1.700-1.700l.8-.9-1-2z',
    phone: 'M5.500 4h3l1.700 4.300-2 1.400a11.500 11.500 0 0 0 6.100 6.100l1.400-2L20 15.500v3a1.700 1.700 0 0 1-1.800 1.700A15.500 15.500 0 0 1 3.800 5.800 1.700 1.700 0 0 1 5.500 4z',
    pin: 'M12 21s7-6.200 7-11.500A7 7 0 0 0 5 9.500C5 14.800 12 21 12 21zM12 12a2.500 2.500 0 1 0 0-5 2.500 2.500 0 0 0 0 5z',
    clock: 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18zM12 7v5.200l3.400 2',
    menu: 'M4 7.500h16M4 16.500h16',
    close: 'M6 6l12 12M18 6L6 18',
    plus: 'M12 5v14M5 12h14',
    arrow: 'M5 12h14M13 6l6 6-6 6',
    mail: 'M4 6h16v12H4zM4 7l8 6 8-6',
};
defineProps<{ name: string; size?: number }>();
</script>

<template>
    <svg class="sx-i" :width="size ?? 19" :height="size ?? 19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.700" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path :d="PATHS[name]" /></svg>
</template>

<style>
.sx-i {
    flex: none;
}
</style>
