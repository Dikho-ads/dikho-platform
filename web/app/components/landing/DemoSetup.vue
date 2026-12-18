<script setup lang="ts">
// Landing step 1: setup. The owner types what the shop sells; Dikho picks the kind of business
// (pre-selected, as in the real setup) and the website button is pressed.
//  0 finished · 1 cleared · 2 typing · 3 thinking · 4 suggestions · 5 tap the button
const { t, locale } = useI18n();
const root = ref<HTMLElement | null>(null);
const { beat, reduced } = useBeats([1900, 500, 2100, 800, 1500, 800], { el: root, loop: true, still: 0 });

const full = computed(() => t('public.landing.screen.setup.typed'));
// Split into what a reader sees as letters, so Devanagari types cleanly.
const letters = computed(() => {
    const Seg = (Intl as any).Segmenter;
    return Seg ? [...new Seg(locale.value, { granularity: 'grapheme' }).segment(full.value)].map((x: any) => x.segment) : Array.from(full.value);
});
const shown = ref(0);
let timer: ReturnType<typeof setInterval> | null = null;
watch(
    [beat, reduced],
    ([now]) => {
        if (timer) clearInterval(timer);
        if (now === 1) shown.value = 0;
        else if (now === 2 && !reduced.value) {
            shown.value = 0;
            const step = Math.max(1, Math.ceil(letters.value.length / 34));
            timer = setInterval(() => {
                shown.value = Math.min(letters.value.length, shown.value + step);
                if (shown.value >= letters.value.length && timer) clearInterval(timer);
            }, 55);
        } else shown.value = letters.value.length;
    },
    { immediate: true },
);
onBeforeUnmount(() => timer && clearInterval(timer));
const typed = computed(() => letters.value.slice(0, shown.value).join(''));
const picks = computed(() => [t('public.landing.screen.setup.pick1'), t('public.landing.screen.setup.pick2'), t('public.landing.screen.setup.pick3')]);
const CHECK = 'M5 12.5l4.5 4.5L19 7.5';
const SPARK = 'M12 3l1.8 4.9L19 9.7l-4.9 1.8L12 16.4l-1.8-4.9L5.3 9.7l4.9-1.8zM18.5 15l.8 2.2 2.2.8-2.2.8-.8 2.2-.8-2.2-2.2-.8 2.2-.8z';
</script>

<template>
    <div ref="root" class="su" aria-hidden="true">
        <label class="su__lbl">{{ t('public.landing.screen.setup.name') }}</label>
        <span class="su__field">{{ t('public.landing.demo.signName') }}</span>
        <label class="su__lbl">{{ t('public.landing.screen.setup.q') }}</label>
        <span class="su__field" :class="{ focus: beat === 1 || beat === 2 }">{{ typed }}<i v-if="beat === 1 || beat === 2" class="su__caret"></i></span>
        <div class="su__found" :class="{ think: beat === 3, 'is-in': beat === 0 || beat >= 4 }">
            <span class="su__ai"><svg viewBox="0 0 24 24"><path :d="SPARK" /></svg>{{ t('public.landing.screen.setup.found') }}</span>
            <div class="su__chips">
                <span v-for="(p, i) in picks" :key="i" :class="{ pick: i === 0 }" :style="{ transitionDelay: i * 90 + 'ms' }"><svg v-if="i === 0" viewBox="0 0 24 24"><path :d="CHECK" /></svg>{{ p }}</span>
            </div>
        </div>
        <span class="su__btn" :class="{ ready: beat === 0 || beat >= 4, tap: beat === 5 }">{{ t('public.landing.screen.setup.next') }}</span>
    </div>
</template>

<style scoped>
.su {
    width: 100%;
    display: flex;
    flex-direction: column;
    gap: 6px;
    padding: 16px;
    border-radius: 16px;
    background: #fff;
    box-shadow: 0 0 0 1px #e2e8f0;
    font: 400 13.5px/1.4 var(--f);
    color: #0f172a;
}
svg {
    fill: none;
    stroke: currentColor;
    stroke-width: 1.9;
    stroke-linecap: round;
    stroke-linejoin: round;
}
.su__lbl {
    font: 600 12px/1.3 var(--f);
    color: #475569;
}
.su__field {
    display: flex;
    align-items: center;
    min-height: 40px;
    padding: 0 12px;
    margin-bottom: 6px;
    border-radius: 10px;
    background: #f8fafc;
    box-shadow: inset 0 0 0 1px #e2e8f0;
    transition: box-shadow 0.2s;
}
.su__field.focus {
    box-shadow:
        inset 0 0 0 1.5px #1d3a8a,
        0 0 0 3px rgba(29, 58, 138, 0.12);
}
.su__caret {
    width: 1.5px;
    height: 18px;
    margin-left: 1px;
    background: #1d3a8a;
    animation: su-blink 1s steps(1) infinite;
}
.su__found {
    min-height: 86px;
    display: flex;
    flex-direction: column;
    gap: 8px;
}
.su__ai {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font: 600 12px/1.3 var(--f);
    color: #8a5300;
    opacity: 0;
    transition: opacity 0.3s;
}
.su__ai svg {
    width: 15px;
    height: 15px;
    color: #f2a007;
}
.su__found.think .su__ai,
.su__found.is-in .su__ai {
    opacity: 1;
}
.su__found.think .su__ai svg {
    animation: su-spin 0.8s linear infinite;
}
.su__chips {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
}
.su__chips span {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 7px 11px;
    border-radius: 99px;
    background: #f1f5f9;
    font: 550 12.5px/1 var(--f);
    color: #334155;
    opacity: 0;
    transform: translateY(5px);
    transition:
        opacity 0.3s,
        transform 0.4s var(--ease);
}
.su__chips span.pick {
    background: #1d3a8a;
    color: #fff;
}
.su__chips span svg {
    width: 14px;
    height: 14px;
    stroke-width: 2.4;
}
.su__found.is-in .su__chips span {
    opacity: 1;
    transform: none;
}
.su__btn {
    display: flex;
    align-items: center;
    justify-content: center;
    height: 42px;
    border-radius: 11px;
    background: #e2e8f0;
    color: #94a3b8;
    font: 600 13.5px/1 var(--f);
    transition:
        background 0.3s,
        color 0.3s,
        transform 0.15s;
}
.su__btn.ready {
    background: #0f172a;
    color: #fff;
}
.su__btn.tap {
    transform: scale(0.97);
    box-shadow: 0 0 0 5px rgba(15, 23, 42, 0.15);
}
@keyframes su-blink {
    50% {
        opacity: 0;
    }
}
@keyframes su-spin {
    to {
        transform: rotate(360deg);
    }
}
@media (prefers-reduced-motion: reduce) {
    .su * {
        animation: none !important;
        transition: none !important;
    }
}
</style>
