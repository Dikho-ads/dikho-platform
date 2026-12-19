<script setup lang="ts">
// A sample post in the business's brand: logo, name, tagline, colours and look (feel). Used as the
// live preview in Settings › Brand and, small, inside each "look" option.
const props = withDefaults(
    defineProps<{ colors: string[]; feel: string; name: string; tagline?: string | null; logo?: string | null; initials?: string; small?: boolean }>(),
    { tagline: null, logo: null, initials: '', small: false },
);
const { t } = useI18n();

const main = computed(() => props.colors[0] || '#1D3A8A');
const second = computed(() => props.colors[1] || '#FFD23F');
const vars = computed(() => ({ '--bm': main.value, '--bs': second.value, '--bm-ink': readableOn(main.value), '--bs-ink': readableOn(second.value) }));

/** Black or white text, whichever reads better on the colour. */
function readableOn(hex: string): string {
    const m = /^#?([0-9a-f]{6})$/i.exec(hex);
    if (!m) return '#fff';
    const n = parseInt(m[1]!, 16);
    const [r, g, b] = [(n >> 16) & 255, (n >> 8) & 255, n & 255].map((c) => {
        const s = c / 255;
        return s <= 0.03928 ? s / 12.92 : ((s + 0.055) / 1.055) ** 2.4;
    }) as [number, number, number];
    return 0.2126 * r + 0.7152 * g + 0.0722 * b > 0.4 ? '#0f172a' : '#ffffff';
}
</script>

<template>
    <div class="bsm" :class="[`bsm--${feel || 'modern'}`, { 'bsm--small': small }]" :style="vars" aria-hidden="true">
        <div class="bsm__top">
            <img v-if="logo" class="bsm__logo" :src="logo" alt="" />
            <span v-else class="bsm__mono">{{ initials }}</span>
            <span class="bsm__name">{{ name }}</span>
        </div>
        <div class="bsm__body">
            <span class="bsm__kicker">{{ t('settings.brand.sample.kicker') }}</span>
            <b class="bsm__head">{{ t('settings.brand.sample.offer') }}</b>
            <span class="bsm__sub">{{ t('settings.brand.sample.sub') }}</span>
        </div>
        <div class="bsm__foot">
            <span class="bsm__cta">{{ t('settings.brand.sample.cta') }}</span>
            <span v-if="tagline && !small" class="bsm__tag">{{ tagline }}</span>
        </div>
    </div>
</template>

<style scoped>
.bsm {
    --r: 14px;
    position: relative;
    aspect-ratio: 4 / 5;
    display: flex;
    flex-direction: column;
    gap: 6%;
    padding: 7%;
    border-radius: var(--r);
    overflow: hidden;
    font-size: 14px;
    container-type: inline-size;
}
.bsm--small {
    font-size: 6px;
    --r: 8px;
}
.bsm__top {
    display: flex;
    align-items: center;
    gap: 0.6em;
    min-width: 0;
}
.bsm__logo {
    width: 2.4em;
    height: 2.4em;
    border-radius: 0.5em;
    object-fit: contain;
    background: #fff;
}
.bsm__mono {
    width: 2.4em;
    height: 2.4em;
    border-radius: 0.5em;
    display: grid;
    place-items: center;
    background: var(--bs);
    color: var(--bs-ink);
    font: 700 0.9em/1 var(--f);
}
.bsm__name {
    font: 600 1em/1.2 var(--f);
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.bsm__body {
    flex: 1;
    display: flex;
    flex-direction: column;
    justify-content: center;
    gap: 0.5em;
}
.bsm__kicker {
    font: 600 0.8em/1.2 var(--f);
    opacity: 0.85;
}
.bsm__head {
    font: 800 2.6em/1.02 var(--fp);
    letter-spacing: -0.02em;
}
.bsm__sub {
    font: 500 1.05em/1.35 var(--f);
}
.bsm__foot {
    display: flex;
    flex-direction: column;
    gap: 0.6em;
}
.bsm__cta {
    align-self: flex-start;
    padding: 0.7em 1em;
    border-radius: 999px;
    font: 600 0.9em/1 var(--f);
    background: var(--bs);
    color: var(--bs-ink);
}
.bsm__tag {
    font: italic 500 0.85em/1.3 var(--f);
    opacity: 0.8;
}

/* classic: cream paper, serif heading, framed */
.bsm--classic {
    background: #fbf6ea;
    color: #2b1d0e;
    box-shadow: inset 0 0 0 0.5em #fbf6ea, inset 0 0 0 0.6em var(--bm);
}
.bsm--classic .bsm__head {
    font-family: Georgia, 'Times New Roman', serif;
    font-weight: 700;
    color: var(--bm);
    letter-spacing: 0;
}
.bsm--classic .bsm__cta {
    border-radius: 0.3em;
    background: var(--bm);
    color: var(--bm-ink);
}

/* modern: white, a colour block on top */
.bsm--modern {
    background: #fff;
    color: #0f172a;
    box-shadow: inset 0 0 0 1px #e2e8f0;
}
.bsm--modern .bsm__top {
    margin: -7.5% -7.5% 0;
    padding: 6% 7.5%;
    background: var(--bm);
    color: var(--bm-ink);
}
.bsm--modern .bsm__head {
    color: var(--bm);
}

/* bold: full colour, huge type */
.bsm--bold {
    background: var(--bm);
    color: var(--bm-ink);
}
.bsm--bold .bsm__head {
    font-size: 3.2em;
    text-transform: uppercase;
    line-height: 0.95;
}
.bsm--bold::after {
    content: '';
    position: absolute;
    right: -12%;
    bottom: 18%;
    width: 46%;
    aspect-ratio: 1;
    border-radius: 50%;
    background: var(--bs);
    opacity: 0.9;
    z-index: 0;
}
.bsm--bold > * {
    position: relative;
    z-index: 1;
}

/* friendly: soft tint, round shapes */
.bsm--friendly {
    --r: 22px;
    background: color-mix(in srgb, var(--bs) 28%, #fff);
    color: #1f2937;
}
.bsm--small.bsm--friendly {
    --r: 12px;
}
.bsm--friendly .bsm__head {
    color: var(--bm);
}
.bsm--friendly .bsm__mono,
.bsm--friendly .bsm__logo {
    border-radius: 50%;
}
.bsm--friendly .bsm__cta {
    background: var(--bm);
    color: var(--bm-ink);
}

/* premium: deep and quiet, second colour as the highlight */
.bsm--premium {
    background: #111418;
    color: #e5e7eb;
}
.bsm--premium .bsm__head {
    font-family: Georgia, 'Times New Roman', serif;
    font-weight: 400;
    color: var(--bs);
    letter-spacing: 0.01em;
}
.bsm--premium .bsm__kicker {
    letter-spacing: 0.12em;
}
.bsm--premium .bsm__cta {
    background: transparent;
    color: var(--bs);
    box-shadow: inset 0 0 0 1px var(--bs);
}
</style>
