<script setup lang="ts">
// A photo slot. Shows the photo when there is one (`src`, or /images/<name>.jpg when that file exists);
// otherwise a clean tinted tile with an icon (and, with `label`, a short name such as "Shop front"),
// never a hatched "demo" placeholder. Usage: <Photo name="mobile-owner" ratio="4:5" /> or <Photo :src="url" />.
import { PHOTO_SLOTS, describeSlot } from '~/utils/photoSlots';

const props = withDefaults(
    defineProps<{ name?: string | null; ratio?: string; label?: boolean; rounded?: boolean; src?: string | null; text?: string | null }>(),
    {
        name: null,
        ratio: '',
        label: true,
        rounded: true,
        src: null,
        text: null,
    },
);

const failed = ref(false);
const loaded = ref(false);
const info = computed(() => (props.name ? (PHOTO_SLOTS[props.name] ?? describeSlot(props.name)) : null));
const url = computed(() => props.src || (props.name ? `/images/${props.name}.jpg` : null));
watch(url, () => {
    failed.value = false;
    loaded.value = false;
});

// A calm tint per kind of photo, so a page of empty slots still looks designed rather than broken.
const TINTS = {
    slate: ['#eef2f7', '#e2e8f0', '#64748b'],
    amber: ['#fff7e6', '#fdecc8', '#b7791f'],
    rose: ['#fff1f2', '#fde2e4', '#be5a6b'],
    blue: ['#eef4ff', '#dde8fd', '#4a6fb5'],
    green: ['#ecfbf2', '#d6f3e2', '#3f8a5f'],
    violet: ['#f4f0ff', '#e7e0fd', '#7259b8'],
} as const;
const kind = computed(() => {
    const n = props.name || '';
    if (/owner|team|staff/.test(n)) return { tint: TINTS.rose, icon: 'person' };
    if (/product|best|menu|item/.test(n)) return { tint: TINTS.amber, icon: 'bag' };
    if (/front|inside|shop|hero|billboard/.test(n)) return { tint: TINTS.blue, icon: 'shop' };
    if (n.startsWith('occasion-')) return { tint: TINTS.violet, icon: 'spark' };
    if (/customer|review/.test(n)) return { tint: TINTS.green, icon: 'person' };
    return { tint: TINTS.slate, icon: 'image' };
});
const ICONS: Record<string, string> = {
    image: 'M4 5h16v14H4zM4 15l4.5-4.5L13 15l2.5-2.5L20 17M15 9h.01',
    shop: 'M4 10h16l-1.5-5h-13zM5 10v9h14v-9M10 19v-5h4v5',
    bag: 'M6 8h12l-1 12H7zM9 8V6a3 3 0 0 1 6 0v2',
    person: 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM5 20c1-3.5 3.6-5.5 7-5.5s6 2 7 5.5',
    spark: 'M12 3v4M12 17v4M3 12h4M17 12h4M6 6l2.5 2.5M15.5 15.5 18 18M6 18l2.5-2.5M15.5 8.5 18 6',
};
const tileStyle = computed(() => ({ '--ph-a': kind.value.tint[0], '--ph-b': kind.value.tint[1], '--ph-i': kind.value.tint[2] }));
const caption = computed(() => props.text || info.value?.title || '');
</script>

<template>
    <div class="photo" :class="{ rounded }" :style="ratio ? { aspectRatio: ratio.replace(':', ' / ') } : {}">
        <ClientOnly>
            <img v-if="url && !failed" v-show="loaded" :src="url" :alt="caption" loading="lazy" @load="loaded = true" @error="failed = true" />
        </ClientOnly>
        <div v-if="!loaded" class="photo__tile" :style="tileStyle" :title="caption" role="img" :aria-label="caption || undefined">
            <span class="photo__icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path :d="ICONS[kind.icon]"></path></svg></span>
            <span v-if="label && caption" class="photo__cap">{{ caption }}</span>
        </div>
    </div>
</template>

<style scoped>
.photo {
    position: relative;
    overflow: hidden;
    background: #eef2f7;
    width: 100%;
    height: 100%;
    min-height: 0;
    container-type: size;
}
.photo.rounded {
    border-radius: inherit;
}
.photo img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.photo__tile {
    position: absolute;
    inset: 0;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 6px;
    padding: 8px;
    text-align: center;
    color: var(--ph-i);
    background:
        radial-gradient(120% 90% at 0% 0%, rgba(255, 255, 255, 0.7), transparent 60%),
        linear-gradient(150deg, var(--ph-a), var(--ph-b));
}
.photo__icon {
    display: grid;
    place-items: center;
    width: clamp(18px, 28cqmin, 44px);
    height: clamp(18px, 28cqmin, 44px);
    border-radius: 30%;
    background: rgba(255, 255, 255, 0.65);
}
.photo__icon svg {
    width: 58%;
    height: 58%;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.7;
    stroke-linecap: round;
    stroke-linejoin: round;
}
.photo__cap {
    font: 600 12px/1.25 var(--f);
    color: var(--ph-i);
    max-width: 20ch;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
@container (max-height: 70px) {
    .photo__cap {
        display: none;
    }
}
</style>
