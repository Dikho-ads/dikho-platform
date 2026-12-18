<script setup lang="ts">
// Landing tile: one ready post shown in English, हिन्दी and मराठी in turn, then shared.
//  0 English · 1 हिन्दी · 2 मराठी · 3 tap share · 4 shared · 5 builds again
const props = withDefaults(defineProps<{ width?: number }>(), { width: 220 });
const { t } = useI18n();
const root = ref<HTMLElement | null>(null);
const { beat } = useBeats([1900, 1900, 1900, 800, 1800, 700], { el: root, loop: true, still: 1 });

const LANGS = [
    { code: 'en', label: 'English' },
    { code: 'hi', label: 'हिन्दी' },
    { code: 'mr', label: 'मराठी' },
] as const;
const lang = computed(() => (beat.value === 1 ? 'hi' : beat.value === 2 ? 'mr' : 'en'));
const SHARE = 'M18 8a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM6 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM18 22a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM8.6 13.5l6.8 4M15.4 6.5l-6.8 4';
const CHECK = 'M5 12.5l4.5 4.5L19 7.5';
</script>

<template>
    <div ref="root" class="pl" aria-hidden="true">
        <div class="pl__langs">
            <span v-for="l in LANGS" :key="l.code" :class="{ on: lang === l.code }" :lang="l.code">{{ l.label }}</span>
        </div>
        <div class="pl__poster">
            <LandingDemoPoster :lang="lang" :reveal="beat === 5 ? 1 : 2" :width="props.width" />
        </div>
        <span v-if="beat !== 4" class="pl__btn" :class="{ tap: beat === 3 }"><svg viewBox="0 0 24 24"><path :d="SHARE" /></svg>{{ t('public.landing.demo.share') }}</span>
        <span v-else class="pl__ok"><svg viewBox="0 0 24 24"><path :d="CHECK" /></svg>{{ t('public.landing.demo.shared') }}</span>
    </div>
</template>

<style scoped>
.pl {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 14px;
}
svg {
    fill: none;
    stroke: currentColor;
    stroke-width: 1.9;
    stroke-linecap: round;
    stroke-linejoin: round;
}
.pl__langs {
    display: flex;
    gap: 4px;
    padding: 4px;
    border-radius: 12px;
    background: #fff;
    box-shadow: 0 0 0 1px #e2e8f0;
}
.pl__langs span {
    padding: 7px 12px;
    border-radius: 9px;
    font: 600 13px/1 var(--f);
    color: #64748b;
    transition:
        background 0.3s,
        color 0.3s;
}
.pl__langs span.on {
    background: #1d3a8a;
    color: #ffd23f;
}
.pl__poster {
    transform: rotate(-1.5deg);
}
.pl__btn,
.pl__ok {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    height: 40px;
    padding: 0 16px;
    border-radius: 12px;
    font: 600 13.5px/1 var(--f);
}
.pl__btn {
    background: #0f172a;
    color: #fff;
    transition: transform 0.15s;
}
.pl__btn.tap {
    transform: scale(0.95);
    box-shadow: 0 0 0 5px rgba(15, 23, 42, 0.15);
}
.pl__ok {
    background: #dcfce7;
    color: #15803d;
}
.pl__btn svg,
.pl__ok svg {
    width: 16px;
    height: 16px;
}
</style>
