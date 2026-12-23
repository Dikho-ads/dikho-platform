<script setup lang="ts">
// Dikho's Home on a phone, as the owner of each sample shop sees it: today's post with where it can
// go, a customer's question, the week so far. Laid out for LandingArtPhone's 300px screen.
import type { PostKind } from './Post.vue';
const props = defineProps<{ shop: 'mobile' | 'kirana' | 'beauty' | 'food'; shared?: boolean; asked?: boolean }>();
const { t, locale } = useI18n();
const POST: Record<string, PostKind> = { mobile: 'mobile', kirana: 'diwali', beauty: 'wedding', food: 'thali' };
const k = computed(() => `public.home.press.shops.${props.shop}`);
const lang = computed(() => (locale.value === 'hi' || locale.value === 'mr' ? locale.value : 'en') as 'en' | 'hi' | 'mr');
const WEEK = [34, 52, 40, 66, 58, 88, 72];
const TABS = [
    { id: 'home', d: 'M4 11l8-7 8 7v9h-5.500v-6h-5v6H4z' },
    { id: 'customers', d: 'M9 11.500a3.700 3.700 0 1 0 0-7.400 3.700 3.700 0 0 0 0 7.400zM2.500 20a6.500 6.500 0 0 1 13 0M16.500 4.600a3.700 3.700 0 0 1 0 6.600M18.500 14.500a6.500 6.500 0 0 1 3 5.500' },
    { id: 'posts', d: 'M4 5h16v14H4zM4 15.500l4.500-4.500 4.500 4.500 2.500-2.500L20 17' },
    { id: 'website', d: 'M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18z' },
    { id: 'reviews', d: 'M12 3.500l2.600 5.400 5.900.8-4.300 4.100 1 5.800L12 16.900l-5.200 2.700 1-5.800L3.500 9.700l5.900-.8z' },
];
</script>

<template>
    <div class="ah" aria-hidden="true">
        <header class="ah__bar">
            <Logo variant="square" :width="30" :height="30" radius="28%" />
            <span><b>{{ t(`${k}.name`) }}</b><small>{{ t(`${k}.area`) }}</small></span>
            <i class="ah__bell"><svg viewBox="0 0 24 24"><path d="M6 16V11a6 6 0 0 1 12 0v5l1.500 2h-15zM10 20.500a2 2 0 0 0 4 0" /></svg><em v-if="asked"></em></i>
        </header>

        <section class="ah__post">
            <p><span class="ah__spark"><svg viewBox="0 0 24 24"><path d="M12 2.500l2.300 6.200 6.200 2.300-6.200 2.300L12 19.500l-2.300-6.200L3.500 11l6.200-2.300z" /></svg></span>{{ t('public.landing.demo.postTitle') }}</p>
            <div class="ah__row">
                <LandingArtPost class="ah__pic" :key="shop" :kind="POST[shop]!" :lang="lang" />
                <div class="ah__to">
                    <span class="wa"><svg viewBox="0 0 24 24"><path d="M4 20l1.300-3.900A8 8 0 1 1 8 19z" /></svg>{{ t('public.home.app.status') }}<i :class="{ on: shared }"><svg viewBox="0 0 24 24"><path d="M5 12.500l4.500 4.500L19 7.500" /></svg></i></span>
                    <span class="ig"><svg viewBox="0 0 24 24"><rect x="4" y="4" width="16" height="16" rx="5" /><circle cx="12" cy="12" r="3.700" /><path d="M16.700 7.300h.01" /></svg>Instagram<i :class="{ on: shared }"><svg viewBox="0 0 24 24"><path d="M5 12.500l4.500 4.500L19 7.500" /></svg></i></span>
                    <span class="fb"><svg viewBox="0 0 24 24"><path d="M14.500 8H17V4.500h-2.500C12 4.500 10.500 6.200 10.500 8.500V11H8v3.500h2.500V21H14v-6.500h2.600L17 11h-3V9c0-.6.200-1 .5-1z" /></svg>Facebook<i :class="{ on: shared }"><svg viewBox="0 0 24 24"><path d="M5 12.500l4.500 4.500L19 7.500" /></svg></i></span>
                    <span class="ah__go">{{ shared ? t('public.home.app.shared') : t('public.home.press.out.share') }}</span>
                </div>
            </div>
        </section>

        <section class="ah__ask">
            <i class="ah__av">{{ t(`${k}.who`).slice(0, 1) }}</i>
            <span><b>{{ t(`${k}.who`) }}</b><small>{{ t(`${k}.ask`) }}</small></span>
            <i class="ah__wa"><svg viewBox="0 0 24 24"><path d="M4 20l1.300-3.900A8 8 0 1 1 8 19z" /></svg></i>
        </section>

        <section class="ah__week">
            <span><b>412</b><small>{{ t('public.landing.demo.visits') }}</small></span>
            <svg viewBox="0 0 126 44"><rect v-for="(h, i) in WEEK" :key="i" :x="i * 18.500" :y="44 - h * 0.46" width="12" :height="h * 0.46" rx="3.500" :class="{ top: i === 5 }" /></svg>
        </section>

        <section class="ah__next">
            <i class="ah__leaf"><em></em><b>14</b><small>{{ t('public.home.app.jan') }}</small></i>
            <span><b>{{ t('public.home.app.sankranti') }}</b><small>{{ t('public.home.app.idea') }}</small></span>
            <svg viewBox="0 0 24 24"><path d="M9 5.500l6.500 6.500L9 18.500" /></svg>
        </section>

        <nav class="ah__tabs">
            <span v-for="(x, i) in TABS" :key="x.id" :class="{ on: i === 0 }"><svg viewBox="0 0 24 24"><path :d="x.d" /></svg>{{ t(`common.nav.${x.id}`) }}</span>
        </nav>
    </div>
</template>

<style scoped>
.ah {
    flex: 1;
    min-height: 0;
    display: flex;
    flex-direction: column;
    gap: 9px;
    padding: 6px 13px 0;
    font: 400 12px/1.35 var(--f);
}
.ah svg {
    fill: none;
    stroke: currentColor;
    stroke-width: 1.8;
    stroke-linecap: round;
    stroke-linejoin: round;
}
.ah__bar {
    display: flex;
    align-items: center;
    gap: 10px;
}
.ah__bar > span:nth-child(2) {
    flex: 1;
    min-width: 0;
}
.ah b {
    display: block;
    font-weight: 650;
    font-size: 14.5px;
    line-height: 1.2;
    letter-spacing: -0.01em;
}
.ah small {
    display: block;
    font-size: 11.5px;
    line-height: 1.35;
    color: #5d6585;
}
.ah__bell {
    position: relative;
    display: grid;
    place-items: center;
    width: 34px;
    height: 34px;
    border-radius: 50%;
    background: #fff;
    box-shadow: 0 0 0 1px #e3e7f2;
}
.ah__bell svg {
    width: 17px;
}
.ah__bell em {
    position: absolute;
    right: 8px;
    top: 7px;
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #e5383b;
    box-shadow: 0 0 0 2px #fff;
}
.ah section {
    border-radius: 18px;
    background: #fff;
    box-shadow:
        0 0 0 1px #e6eaf4,
        0 10px 22px -18px rgba(13, 19, 51, 0.5);
}
.ah__post {
    padding: 11px;
}
.ah__post p {
    display: flex;
    align-items: center;
    gap: 7px;
    margin: 0 0 9px;
    font: 600 13.5px/1.2 var(--f);
}
.ah__spark {
    display: grid;
    place-items: center;
    width: 22px;
    height: 22px;
    border-radius: 7px;
    background: #f7b32b;
}
.ah__spark svg {
    width: 14px;
    fill: #0d1333;
    stroke: none;
}
.ah__row {
    display: flex;
    gap: 10px;
}
.ah__pic {
    flex: none;
    width: 142px;
    animation: ah-in 0.5s ease;
}
@keyframes ah-in {
    from {
        opacity: 0;
        scale: 0.96;
    }
}
.ah__to {
    flex: 1;
    min-width: 0;
    display: flex;
    flex-direction: column;
    gap: 7px;
}
.ah__to > span {
    display: flex;
    align-items: center;
    gap: 6px;
    font: 500 11.2px/1 var(--f);
    letter-spacing: -0.01em;
    white-space: nowrap;
}
.ah__to > span > svg {
    flex: none;
    width: 24px;
    height: 24px;
    padding: 5px;
    border-radius: 8px;
    color: #fff;
}
.wa > svg {
    background: #1fa855;
}
.ig > svg {
    background: linear-gradient(45deg, #f9a13a, #e4316f 55%, #7b3fd1);
}
.fb > svg {
    background: #1f6fe5;
    fill: #fff;
    stroke: none !important;
}
.ah__to > span > i {
    display: grid;
    place-items: center;
    flex: none;
    width: 15px;
    height: 15px;
    margin-left: auto;
    border-radius: 50%;
    background: #e8ecf5;
    transition: background 0.3s;
}
.ah__to > span > i svg {
    width: 9px;
    stroke-width: 3.4;
    color: transparent;
}
.ah__to > span > i.on {
    background: #1fa855;
}
.ah__to > span > i.on svg {
    color: #fff;
}
.ah__to .ah__go {
    justify-content: center;
    height: 34px;
    margin-top: auto;
    border-radius: 10px;
    background: #0d1333;
    color: #fff;
    font: 600 12.5px/1 var(--f);
}
.ah__ask {
    display: flex;
    align-items: center;
    gap: 9px;
    padding: 9px 10px;
}
.ah__ask > span {
    flex: 1;
    min-width: 0;
}
.ah__ask b {
    font-size: 13px;
}
.ah__av {
    flex: none;
    display: grid;
    place-items: center;
    width: 34px;
    height: 34px;
    border-radius: 50%;
    background: #ffe3b0;
    color: #7a4300;
    font: 700 14px/1 var(--f);
}
.ah__wa {
    flex: none;
    display: grid;
    place-items: center;
    width: 32px;
    height: 32px;
    border-radius: 50%;
    background: #1fa855;
    color: #fff;
}
.ah__wa svg {
    width: 17px;
}
.ah__week {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    gap: 10px;
    padding: 10px 12px 11px;
}
.ah__week b {
    font: 700 27px/1 var(--fp);
    font-stretch: 84%;
}
.ah__week svg {
    width: 118px;
    stroke: none;
    fill: #d9dff0;
}
.ah__week .top {
    fill: #f7b32b;
}
.ah__next {
    display: flex;
    align-items: center;
    gap: 11px;
    padding: 9px 10px;
}
.ah__next > span {
    flex: 1;
    min-width: 0;
}
.ah__next > span b {
    font-size: 13px;
}
.ah__next > svg {
    width: 17px;
    color: #9aa2bd;
}
.ah__leaf {
    position: relative;
    flex: none;
    width: 36px;
    padding: 10px 0 5px;
    border-radius: 8px;
    background: #fff5de;
    box-shadow: inset 0 0 0 1px #f1dcae;
    text-align: center;
    font-style: normal;
    overflow: hidden;
}
.ah__leaf em {
    position: absolute;
    inset: 0 0 auto;
    height: 7px;
    background: #d6342c;
}
.ah__leaf b {
    font: 700 16px/1 var(--fp);
}
.ah__leaf small {
    margin-top: 1px;
    font: 500 8.5px/1 var(--f);
    color: #8a5a12;
}
.ah__tabs {
    display: flex;
    justify-content: space-between;
    margin: auto -13px 0;
    padding: 9px 10px 14px;
    background: #fff;
    box-shadow: 0 -1px 0 #e6eaf4;
}
.ah__tabs span {
    flex: 1;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 4px;
    font: 500 9.5px/1 var(--f);
    color: #7c84a2;
    white-space: nowrap;
}
.ah__tabs svg {
    width: 19px;
    height: 19px;
}
.ah__tabs .on {
    color: #0d1333;
    font-weight: 650;
}
.ah__tabs .on svg {
    fill: #f7b32b;
}
</style>
