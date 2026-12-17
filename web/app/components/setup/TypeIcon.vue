<script setup lang="ts">
// Icon bubble for a business group (the `icon` key from GET business-types). Used by the
// BusinessTypePicker, setup and Settings → Shop so a business type always looks the same.
const props = withDefaults(defineProps<{ icon?: string | null; size?: 'sm' | 'md' | 'lg' }>(), { icon: null, size: 'md' });

const PATHS: Record<string, string> = {
    food: 'M3.5 11h17a8.5 8.5 0 0 1-17 0zM9 7.5c0-1.2 1.2-1.6 1.2-2.8M14 7.5c0-1.2 1.2-1.6 1.2-2.8',
    basket: 'M4 9h16l-1.5 10.5a1 1 0 0 1-1 .5h-11a1 1 0 0 1-1-.5zM8 9l4-5 4 5M9.5 13v3.5M14.5 13v3.5',
    phone: 'M8.5 2.5h7A2.5 2.5 0 0 1 18 5v14a2.5 2.5 0 0 1-2.5 2.5h-7A2.5 2.5 0 0 1 6 19V5a2.5 2.5 0 0 1 2.5-2.5zM11 18.5h2',
    bag: 'M5 8h14l-1 13H6zM9 10V6a3 3 0 0 1 6 0v4',
    scissors: 'M8.5 6a2.5 2.5 0 1 1-5 0 2.5 2.5 0 0 1 5 0zM8.5 18a2.5 2.5 0 1 1-5 0 2.5 2.5 0 0 1 5 0zM8 7.5L20 18M8 16.5L20 6',
    health: 'M6.5 3.5h11a3 3 0 0 1 3 3v11a3 3 0 0 1-3 3h-11a3 3 0 0 1-3-3v-11a3 3 0 0 1 3-3zM12 8v8M8 12h8',
    book: 'M4 5a2 2 0 0 1 2-2h13v15H6a2 2 0 0 0-2 2zM4 20a2 2 0 0 0 2 1h13',
    dumbbell: 'M6.5 7v10M3.5 9.5v5M17.5 7v10M20.5 9.5v5M6.5 12h11',
    car: 'M4 16.5l1.6-5.6A2 2 0 0 1 7.5 9.5h9a2 2 0 0 1 1.9 1.4l1.6 5.6M3.5 16.5h17v3h-17zM7.5 13.5h.01M16.5 13.5h.01',
    bed: 'M3 19V6M3 15h18v4M21 15v-2.5A3.5 3.5 0 0 0 17.5 9H10v6M6.5 12.5a1.5 1.5 0 1 0 0-.01',
    home: 'M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6h-6v6H4a1 1 0 0 1-1-1z',
    briefcase: 'M4 8h16v11H4zM9 8V5.5A1.5 1.5 0 0 1 10.5 4h3A1.5 1.5 0 0 1 15 5.5V8M4 13h16',
    leaf: 'M5 20c0-9 5.5-15 15-15 0 10-6 15-14 15M5 20l7.5-7.5',
    factory: 'M3 21V10.5l5 3v-3l5 3v-3l5 3V4h3v17zM3 21h18',
    store: 'M4 10h16M5 10v10h14V10M3 10l2-6h14l2 6M10 20v-5h4v5',
};
const TONE: Record<string, string> = {
    food: 'amber',
    basket: 'green',
    phone: 'blue',
    bag: 'violet',
    scissors: 'rose',
    health: 'green',
    book: 'blue',
    dumbbell: 'rose',
    car: '',
    bed: 'violet',
    home: 'amber',
    briefcase: 'acc',
    leaf: 'green',
    factory: 'blue',
};
const path = computed(() => PATHS[props.icon ?? ''] ?? PATHS.store);
const cls = computed(() => ['o-bub', TONE[props.icon ?? ''] ?? '', props.size === 'md' ? '' : props.size]);
</script>

<template>
    <span :class="cls" aria-hidden="true"><svg viewBox="0 0 24 24"><path :d="path"></path></svg></span>
</template>
