<script setup>
import { computed } from 'vue';

const LOGOS = {
    square: { src: '/images/App_logo.png', width: 2000, height: 2000 },
    square_transparent: { src: '/images/logo_without_Background.png', width: 2000, height: 2000 },
    rectangle: { src: '/images/logo_horizontal.png', width: 2172, height: 724 },
    rectangle_transparent: { src: '/images/logo_white_horizontal.png', width: 2048, height: 682 },
    svg: { src: '/images/logo_with_background.svg', width: 2000, height: 2000 },
};

const DEFAULT_HEIGHT = 32;

const props = defineProps({
    variant: {
        type: String,
        default: 'square',
        validator: (value) => ['square', 'square_transparent', 'rectangle', 'rectangle_transparent', 'svg'].includes(value),
    },
    width: { type: [Number, String], default: 200 },
    height: { type: [Number, String], default: 200 },
    ratio: { type: [Number, String], default: null },
    fit: { type: String, default: 'contain' },
    radius: { type: [Number, String], default: 0 },
    background: { type: String, default: null },
    show: { type: Boolean, default: true },
    showLabel: { type: Boolean, default: false },
    label: { type: String, default: 'Dikho' },
    labelPosition: {
        type: String,
        default: 'after',
        validator: (value) => ['after', 'before', 'top', 'bottom'].includes(value),
    },
});

const logo = computed(() => LOGOS[props.variant] ?? LOGOS.square);

const cssLength = (value) => (typeof value === 'number' ? `${value}px` : value);

const imageStyle = computed(() => ({
    width: props.width === null ? 'auto' : cssLength(props.width),
    height: props.height === null ? (props.width === null ? `${DEFAULT_HEIGHT}px` : 'auto') : cssLength(props.height),
    aspectRatio: props.ratio ?? `${logo.value.width} / ${logo.value.height}`,
    objectFit: props.fit,
    borderRadius: cssLength(props.radius),
    background: props.background ?? 'none',
}));

const imageHeightPx = computed(() => {
    if (typeof props.height === 'number') {
        return props.height;
    }
    if (typeof props.width === 'number') {
        return (props.width * logo.value.height) / logo.value.width;
    }
    return DEFAULT_HEIGHT;
});

const labelStyle = computed(() => ({ fontSize: `${Math.max(14, Math.round(imageHeightPx.value * 0.6))}px` }));
</script>

<template>
    <span v-if="show" class="dk-logo" :class="`dk-logo--${labelPosition}`">
        <img class="dk-logo__img" :src="logo.src" :width="logo.width" :height="logo.height" :style="imageStyle"
            alt="Dikho logo" />
        <span v-if="showLabel" class="dk-logo__label" :style="labelStyle">{{ label }}</span>
    </span>
</template>

<style scoped>
.dk-logo {
    display: inline-flex;
    flex-shrink: 0;
    align-items: center;
    gap: 10px;
    max-width: 100%;
}

.dk-logo--before {
    flex-direction: row-reverse;
}

.dk-logo--top {
    flex-direction: column-reverse;
}

.dk-logo--bottom {
    flex-direction: column;
}

.dk-logo__img {
    display: block;
    max-width: 100%;
}

.dk-logo__label {
    font: 700 1em / 1 var(--f);
    letter-spacing: -0.03em;
}
</style>
