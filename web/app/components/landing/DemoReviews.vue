<script setup lang="ts">
// Landing tile: Reviews at work. A new 5★ review arrives, the average updates, and the owner turns
// on "Show on website".  0 new review · 1 tap the switch · 2 on the website · 3 before it came · 4 it arrives
const { t } = useI18n();
const root = ref<HTMLElement | null>(null);
const { beat } = useBeats([1500, 900, 2300, 1100, 1300], { el: root, loop: true, still: 2 });
const after = computed(() => beat.value !== 3);
const STAR = 'M12 3.5l2.6 5.4 5.9.8-4.3 4.1 1 5.8L12 16.9 6.8 19.6l1-5.8L3.5 9.7l5.9-.8z';
const CHECK = 'M5 12.5l4.5 4.5L19 7.5';
const dist = computed(() => [after.value ? 8 : 7, 2, 0, 1, 0]);
</script>

<template>
    <div ref="root" class="rv" aria-hidden="true">
        <div class="rv__sum">
            <b>{{ after ? '4.6' : '4.5' }}</b>
            <span class="rv__meta">
                <span class="rv__stars"><svg v-for="i in 5" :key="i" viewBox="0 0 24 24" class="lit"><path :d="STAR" /></svg></span>
                <span>{{ t('public.landing.screen.rev.avg', { n: after ? 11 : 10 }) }}</span>
            </span>
            <span class="rv__bars"><i v-for="(n, i) in dist" :key="i" :style="{ width: (n / 8) * 100 + '%' }"></i></span>
        </div>
        <div class="rv__card" :class="{ 'is-in': after }">
            <div class="rv__who">
                <span class="rv__av">{{ t('public.landing.demo.revName').charAt(0) }}</span>
                <b>{{ t('public.landing.demo.revName') }}</b>
                <span class="rv__stars small"><svg v-for="i in 5" :key="i" viewBox="0 0 24 24" :class="{ lit: after }" :style="{ transitionDelay: 200 + i * 90 + 'ms' }"><path :d="STAR" /></svg></span>
            </div>
            <p>“{{ t('public.landing.demo.revText') }}”</p>
            <span class="rv__switch" :class="{ on: beat === 2, tap: beat === 1 }">
                <span v-if="beat === 2" class="rv__on"><svg viewBox="0 0 24 24"><path :d="CHECK" /></svg>{{ t('public.landing.screen.rev.onSite') }}</span>
                <span v-else>{{ t('public.landing.demo.showOnSite') }}</span>
                <i></i>
            </span>
        </div>
    </div>
</template>

<style scoped>
.rv {
    width: 100%;
    display: flex;
    flex-direction: column;
    gap: 12px;
    font: 400 13.5px/1.4 var(--f);
    color: #0f172a;
}
svg {
    fill: none;
    stroke: currentColor;
    stroke-width: 2.2;
    stroke-linecap: round;
    stroke-linejoin: round;
}
.rv__sum {
    display: grid;
    grid-template-columns: auto 1fr;
    grid-template-rows: auto auto;
    column-gap: 12px;
    row-gap: 10px;
    align-items: center;
    padding: 14px;
    border-radius: 16px;
    background: #fff;
    box-shadow: 0 0 0 1px #e2e8f0;
}
.rv__sum > b {
    font: 700 38px/1 var(--fp);
    letter-spacing: -0.02em;
}
.rv__meta {
    display: flex;
    flex-direction: column;
    gap: 4px;
    font-size: 12.5px;
    color: #64748b;
}
.rv__bars {
    grid-column: 1 / -1;
    display: grid;
    gap: 4px;
}
.rv__bars i {
    display: block;
    height: 5px;
    min-width: 3px;
    border-radius: 3px;
    background: #f2a007;
    transition: width 0.5s var(--ease);
}
.rv__bars i:nth-child(n + 2) {
    background: #fcd98a;
}
.rv__stars {
    display: inline-flex;
    gap: 2px;
}
.rv__stars svg {
    width: 15px;
    height: 15px;
    stroke: none;
    fill: #e2e8f0;
    transition: fill 0.25s;
}
.rv__stars svg.lit {
    fill: #f2a007;
}
.rv__stars.small svg {
    width: 13px;
    height: 13px;
}
.rv__card {
    padding: 14px;
    border-radius: 16px;
    background: #fff;
    box-shadow:
        0 0 0 1.5px #fcd98a,
        0 18px 30px -22px rgba(15, 23, 42, 0.4);
    opacity: 0;
    transform: translateY(10px) scale(0.98);
    transition:
        opacity 0.4s,
        transform 0.5s var(--ease);
}
.rv__card.is-in {
    opacity: 1;
    transform: none;
}
.rv__who {
    display: flex;
    align-items: center;
    gap: 8px;
}
.rv__who b {
    flex: 1;
    font-weight: 650;
}
.rv__av {
    width: 28px;
    height: 28px;
    border-radius: 50%;
    display: grid;
    place-items: center;
    background: #e0e7ff;
    color: #3730a3;
    font: 700 12px/1 var(--f);
}
.rv__card p {
    margin: 10px 0 12px;
    color: #334155;
}
.rv__switch {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    height: 36px;
    padding: 0 5px 0 12px;
    border-radius: 10px;
    background: #f1f5f9;
    font: 600 12.5px/1 var(--f);
    transition: box-shadow 0.2s;
}
.rv__switch.tap {
    box-shadow: 0 0 0 4px rgba(22, 163, 74, 0.2);
}
.rv__on {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    color: #15803d;
}
.rv__on svg {
    width: 15px;
    height: 15px;
}
.rv__switch i {
    position: relative;
    flex: 0 0 38px;
    height: 22px;
    border-radius: 99px;
    background: #cbd5e1;
    transition: background 0.25s;
}
.rv__switch i::before {
    content: '';
    position: absolute;
    left: 3px;
    top: 3px;
    width: 16px;
    height: 16px;
    border-radius: 50%;
    background: #fff;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.3);
    transition: transform 0.25s var(--ease);
}
.rv__switch.on i {
    background: #16a34a;
}
.rv__switch.on i::before {
    transform: translateX(16px);
}
@media (prefers-reduced-motion: reduce) {
    .rv__card,
    .rv__bars i,
    .rv__stars svg {
        transition: none;
    }
}
</style>
