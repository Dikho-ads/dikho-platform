<script setup lang="ts">
// Landing tile: the Customers inbox at work. A new question arrives at the top, gets a one-tap
// WhatsApp reply and moves to "Replied"; then it starts over. Loops while on screen.
//  0 list · 1 Anil's question arrives · 2 tap reply · 3 replied · 4 hold
const { t } = useI18n();
const root = ref<HTMLElement | null>(null);
const { beat } = useBeats([1300, 1500, 900, 2400, 900], { el: root, loop: true, still: 3 });

const rows = computed(() => [
    { id: 'anil', name: t('public.landing.screen.enq.anil'), msg: t('public.landing.screen.enq.anilMsg'), src: t('public.landing.screen.enq.website'), when: t('public.landing.demo.now'), tone: 'amber' },
    { id: 'priya', name: t('public.landing.screen.enq.priya'), msg: t('public.landing.demo.enqMsg'), src: t('public.landing.screen.enq.website'), when: t('public.landing.screen.enq.today'), tone: 'rose' },
    { id: 'rahul', name: t('public.landing.screen.enq.rahul'), msg: t('public.landing.screen.enq.rahulMsg'), src: t('public.landing.screen.enq.offer'), when: t('public.landing.screen.enq.today'), tone: 'blue' },
    { id: 'sneha', name: t('public.landing.screen.enq.sneha'), msg: t('public.landing.screen.enq.snehaMsg'), src: t('public.landing.screen.enq.website'), when: t('public.landing.screen.enq.yesterday'), tone: 'green' },
]);
const count = computed(() => (beat.value >= 1 && beat.value < 3 ? 4 : 3));
const CHAT = 'M4 20l1.3-3.9A8 8 0 1 1 8 19z';
const CHECK = 'M5 12.5l4.5 4.5L19 7.5';
</script>

<template>
    <div ref="root" class="dib" aria-hidden="true">
        <div class="dib__tabs">
            <span class="on">{{ t('public.landing.screen.enq.tabNew') }} <b>{{ count }}</b></span>
            <span>{{ t('public.landing.screen.enq.tabFollow') }}</span>
            <span>{{ t('public.landing.screen.enq.tabAll') }}</span>
        </div>
        <div class="dib__list">
            <div v-for="r in rows" :key="r.id" class="dib__row" :class="[r.id === 'anil' ? 'first' : '', { shown: r.id !== 'anil' || beat >= 1, done: r.id === 'anil' && beat >= 3 }]">
                <span class="dib__av" :class="r.tone">{{ r.name.charAt(0) }}</span>
                <span class="dib__main">
                    <span class="dib__name">{{ r.name }} <i>{{ r.src }} · {{ r.when }}</i></span>
                    <span class="dib__msg">{{ r.msg }}</span>
                </span>
                <span v-if="r.id === 'anil' && beat >= 3" class="dib__ok"><svg viewBox="0 0 24 24"><path :d="CHECK" /></svg>{{ t('public.landing.screen.enq.replied') }}</span>
                <span v-else class="dib__wa" :class="{ tap: r.id === 'anil' && beat === 2 }"><svg viewBox="0 0 24 24"><path :d="CHAT" /></svg></span>
            </div>
        </div>
    </div>
</template>

<style scoped>
.dib {
    width: 100%;
    border-radius: 16px;
    background: #fff;
    box-shadow:
        0 0 0 1px #e2e8f0,
        0 20px 40px -30px rgba(15, 23, 42, 0.4);
    overflow: hidden;
    font: 400 13.5px/1.35 var(--f);
    color: #0f172a;
}
svg {
    fill: none;
    stroke: currentColor;
    stroke-width: 1.9;
    stroke-linecap: round;
    stroke-linejoin: round;
}
.dib__tabs {
    display: flex;
    gap: 4px;
    padding: 10px 12px;
    border-bottom: 1px solid #eef2f7;
}
.dib__tabs span {
    padding: 7px 11px;
    border-radius: 9px;
    font: 550 12.5px/1 var(--f);
    color: #64748b;
}
.dib__tabs span.on {
    background: #0f172a;
    color: #fff;
}
.dib__tabs b {
    display: inline-grid;
    place-items: center;
    min-width: 18px;
    height: 18px;
    margin-left: 4px;
    padding: 0 5px;
    border-radius: 99px;
    background: #f2a007;
    color: #0f172a;
    font: 700 11px/1 var(--f);
}
.dib__list {
    display: flex;
    flex-direction: column;
}
.dib__row {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 11px 14px;
    border-bottom: 1px solid #f1f5f9;
    transition:
        background 0.4s,
        opacity 0.4s;
}
.dib__row:last-child {
    border-bottom: 0;
}
.dib__row.first {
    max-height: 0;
    padding-top: 0;
    padding-bottom: 0;
    opacity: 0;
    overflow: hidden;
    background: #fffbeb;
    transition:
        max-height 0.5s var(--ease),
        padding 0.5s var(--ease),
        opacity 0.4s,
        background 0.6s;
}
.dib__row.first.shown {
    max-height: 80px;
    padding-top: 11px;
    padding-bottom: 11px;
    opacity: 1;
}
.dib__row.first.done {
    background: #f0fdf4;
}
.dib__av {
    flex: 0 0 34px;
    height: 34px;
    border-radius: 50%;
    display: grid;
    place-items: center;
    font: 700 13px/1 var(--f);
}
.dib__av.amber {
    background: #fde68a;
    color: #92400e;
}
.dib__av.rose {
    background: #fecdd3;
    color: #9f1239;
}
.dib__av.blue {
    background: #c7d7fe;
    color: #1e3a8a;
}
.dib__av.green {
    background: #bbf7d0;
    color: #166534;
}
.dib__main {
    flex: 1;
    min-width: 0;
    display: flex;
    flex-direction: column;
    gap: 2px;
}
.dib__name {
    font-weight: 650;
}
.dib__name i {
    font-style: normal;
    font-weight: 400;
    font-size: 11.5px;
    color: #94a3b8;
    margin-left: 4px;
}
.dib__msg {
    color: #475569;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.dib__wa {
    position: relative;
    flex: 0 0 36px;
    height: 36px;
    border-radius: 10px;
    display: grid;
    place-items: center;
    background: #dcfce7;
    color: #15803d;
    transition: transform 0.15s;
}
.dib__wa svg {
    width: 17px;
    height: 17px;
}
.dib__wa.tap {
    transform: scale(0.92);
    box-shadow: 0 0 0 5px rgba(22, 163, 74, 0.22);
}
.dib__ok {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    font: 600 12px/1 var(--f);
    color: #15803d;
    white-space: nowrap;
}
.dib__ok svg {
    width: 15px;
    height: 15px;
    stroke-width: 2.4;
}
@media (prefers-reduced-motion: reduce) {
    .dib__row,
    .dib__row.first {
        transition: none;
    }
}
</style>
