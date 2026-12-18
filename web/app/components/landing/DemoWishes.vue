<script setup lang="ts">
// Landing tile: birthday wishes go only to customers who said yes; the one who said no is skipped.
//  0 list · 1 message ready · 2 tap send · 3 sent to the first · 4 sent to the second · 5 done
const { t } = useI18n();
const root = ref<HTMLElement | null>(null);
const { beat } = useBeats([1200, 1500, 800, 600, 600, 2200], { el: root, loop: true, still: 5 });

const people = computed(() => [
    { id: 'vikas', name: t('public.landing.screen.wish.vikas'), yes: true, at: 3 },
    { id: 'pooja', name: t('public.landing.screen.wish.pooja'), yes: true, at: 4 },
    { id: 'imran', name: t('public.landing.screen.wish.imran'), yes: false, at: 99 },
]);
const GIFT = 'M4 11h16v10H4zM3 7h18v4H3zM12 7v14M12 7c-1.5-3-5-3.5-5-1.2C7 7 9 7 12 7zM12 7c1.5-3 5-3.5 5-1.2C17 7 15 7 12 7z';
const CHECK = 'M5 12.5l4.5 4.5L19 7.5';
const SEND = 'M4 12l16-8-6 16-2.5-6.5z';
</script>

<template>
    <div ref="root" class="ws" aria-hidden="true">
        <div class="ws__head"><span class="ws__ico"><svg viewBox="0 0 24 24"><path :d="GIFT" /></svg></span><b>{{ t('public.landing.screen.wish.head') }}</b></div>
        <div class="ws__people">
            <div v-for="p in people" :key="p.id" class="ws__p" :class="{ no: !p.yes, sent: beat >= p.at }">
                <span class="ws__av">{{ p.name.charAt(0) }}</span>
                <span class="ws__name">{{ p.name }}</span>
                <span v-if="!p.yes" class="ws__tag">{{ t('public.landing.screen.wish.no') }}</span>
                <span v-else-if="beat >= p.at" class="ws__tick"><svg viewBox="0 0 24 24"><path :d="CHECK" /></svg>{{ t('public.landing.screen.wish.sent') }}</span>
            </div>
        </div>
        <div class="ws__bubble" :class="{ 'is-in': beat >= 1 }">{{ t('public.landing.screen.wish.msg', { name: people[0]!.name }) }}</div>
        <span class="ws__btn" :class="{ tap: beat === 2, done: beat >= 5 }">
            <svg viewBox="0 0 24 24"><path :d="beat >= 5 ? CHECK : SEND" /></svg>{{ beat >= 5 ? t('public.landing.screen.wish.sent') : t('public.landing.screen.wish.send') }}
        </span>
    </div>
</template>

<style scoped>
.ws {
    width: 100%;
    display: flex;
    flex-direction: column;
    gap: 10px;
    padding: 14px;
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
.ws__head {
    display: flex;
    align-items: center;
    gap: 8px;
}
.ws__head b {
    font-weight: 650;
}
.ws__ico {
    width: 28px;
    height: 28px;
    border-radius: 8px;
    display: grid;
    place-items: center;
    background: #ffe4e6;
    color: #be123c;
}
.ws__ico svg {
    width: 16px;
    height: 16px;
}
.ws__people {
    display: flex;
    flex-direction: column;
    gap: 6px;
}
.ws__p {
    display: flex;
    align-items: center;
    gap: 9px;
    min-height: 32px;
}
.ws__p.no {
    opacity: 0.55;
}
.ws__av {
    width: 26px;
    height: 26px;
    border-radius: 50%;
    display: grid;
    place-items: center;
    background: #f1f5f9;
    font: 700 11.5px/1 var(--f);
    color: #334155;
}
.ws__name {
    flex: 1;
    font-weight: 550;
}
.ws__tag {
    font-size: 11.5px;
    color: #64748b;
    text-decoration: none;
}
.ws__tick {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    font: 600 12px/1 var(--f);
    color: #15803d;
    animation: ws-in 0.35s var(--ease) both;
}
.ws__tick svg {
    width: 14px;
    height: 14px;
    stroke-width: 2.4;
}
.ws__bubble {
    align-self: flex-end;
    max-width: 92%;
    padding: 9px 11px;
    border-radius: 12px 12px 3px 12px;
    background: #dcfce7;
    color: #14532d;
    font-size: 12.5px;
    opacity: 0;
    transform: translateY(6px);
    transition:
        opacity 0.35s,
        transform 0.45s var(--ease);
}
.ws__bubble.is-in {
    opacity: 1;
    transform: none;
}
.ws__btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    height: 38px;
    border-radius: 11px;
    background: #16a34a;
    color: #fff;
    font: 600 13px/1 var(--f);
    transition:
        transform 0.15s,
        background 0.3s;
}
.ws__btn svg {
    width: 16px;
    height: 16px;
}
.ws__btn.tap {
    transform: scale(0.97);
    box-shadow: 0 0 0 5px rgba(22, 163, 74, 0.22);
}
.ws__btn.done {
    background: #dcfce7;
    color: #15803d;
}
@keyframes ws-in {
    from {
        opacity: 0;
        transform: translateX(-4px);
    }
}
@media (prefers-reduced-motion: reduce) {
    .ws__bubble,
    .ws__tick {
        transition: none;
        animation: none;
    }
}
</style>
