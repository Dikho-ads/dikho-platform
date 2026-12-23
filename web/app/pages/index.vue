<script setup lang="ts">
// Public landing page. Its story: what Dikho makes for a shop (hero), the second job owners carry
// (compare), the app at work (studio, site, features), how to start (steps), designs for every kind of
// business, why Dikho, plans and questions. The product is the picture: app screens and posts drawn in
// code (components/landing/art), website pictures captured from the real designs. The marigold dot of
// the logo is the one accent. No made-up customer counts or testimonials. Plans come from GET packages, kinds of business from GET business-types.
type Pkg = { id: string; name: string; price_paise: number; credits: number; blurb?: string; features?: string[] };

const { t, locale } = useI18n();
useHead(() => ({
    title: t('public.tagline'),
    // Rozha One is the headline face of the sample posts, used only on this page.
    link: [{ rel: 'stylesheet', href: 'https://fonts.googleapis.com/css2?family=Rozha+One&display=swap' }],
    titleTemplate: 'Dikho · %s',
    meta: [
        { name: 'description', content: t('public.home.hero.sub') },
        { property: 'og:title', content: `Dikho · ${t('public.home.hero.title')}` },
        { property: 'og:description', content: t('public.home.hero.sub') },
        { name: 'theme-color', content: '#0D1333' },
    ],
}));

const auth = useAuth();
const { data: packages } = useApiData<Pkg[]>('packages', 'packages', { lazy: true });

const ctaTo = computed(() => (auth.signedIn ? (auth.setupDone ? '/app' : '/setup') : '/signup'));
const ctaLabel = computed(() => (auth.signedIn ? (auth.setupDone ? t('public.cta.dashboard') : t('public.cta.finishSetup')) : t('public.landing.hero.start')));
const plans = computed(() => [...(packages.value ?? [])].sort((a, b) => a.price_paise - b.price_paise));
const firstPaid = computed(() => plans.value.find((p) => p.price_paise > 0) ?? null);
const freeNote = computed(() => (plans.value.some((p) => !p.price_paise) && firstPaid.value ? t('public.hero.freeAndPaid', { price: inr(firstPaid.value.price_paise) }) : null));
const NEAR = { rootMargin: '700px' };
const deva = computed(() => locale.value === 'hi' || locale.value === 'mr');
</script>

<template>
    <div class="dk" :class="{ deva }">
        <LandingHomeNav :cta-to="ctaTo" :cta-label="ctaLabel" />
        <main>
            <LandingHomeHero :cta-to="ctaTo" :cta-label="ctaLabel" />
            <LandingHomeFacts />
            <!-- Each section below comes alive only when it is near the screen, so the page starts fast on
                 a budget phone (not the two that wait for data, so nothing jumps). The key redraws sections
                 that are still asleep when the language changes. -->
            <LazyLandingHomeCompare :key="`compare-${locale}`" :hydrate-on-visible="NEAR" />
            <LazyLandingHomeStudio :key="`studio-${locale}`" :hydrate-on-visible="NEAR" />
            <LazyLandingHomeSite :key="`site-${locale}`" :hydrate-on-visible="NEAR" />
            <LazyLandingHomeFeatures :key="`features-${locale}`" :hydrate-on-visible="NEAR" />
            <LazyLandingHomeSteps :key="`steps-${locale}`" :hydrate-on-visible="NEAR" />
            <LandingHomeKinds />
            <LazyLandingHomeWhy :key="`why-${locale}`" :hydrate-on-visible="NEAR" :first-paid="firstPaid?.price_paise ?? null" />
            <LandingHomePlans :plans="plans" :cta-to="ctaTo" />
            <LazyLandingHomeFinal :key="`final-${locale}`" :hydrate-on-visible="NEAR" :cta-to="ctaTo" :cta-label="ctaLabel" :free-note="freeNote" />
        </main>
        <LandingHomeFoot />
    </div>
</template>

<style>
/* Landing page tokens. Night and marigold come from the Dikho logo. */
.dk {
    --night: #0d1333;
    --night-2: #131a42;
    --night-3: #1b2452;
    --n-text: #e9ecf7;
    --n-mute: #a3abcb;
    --n-line: rgba(163, 171, 203, 0.16);
    --n-line-2: rgba(163, 171, 203, 0.32);
    --mari: #f7b32b;
    --mari-hi: #ffc54d;
    --paper: #f3f5fb;
    --ink: #0d1333;
    --ink-2: #3b4466;
    --ink-3: #5d6585;
    --p-line: #dde2ef;
    --wrap: 1240px;
    --gut: 40px;
    --ease: cubic-bezier(0.2, 0.7, 0.2, 1);
    min-height: 100vh;
    background: var(--night);
    color: var(--ink);
    font: 400 16px/1.6 var(--f);
    overflow-x: clip;
    -webkit-font-smoothing: antialiased;
}
.dk ::selection {
    background: var(--mari);
    color: var(--night);
}
/* one type scale for every section */
.dk-h1,
.dk-h2,
.dk-h3 {
    margin: 0;
    font-family: var(--fp);
    font-weight: 650;
    font-stretch: 88%;
    text-wrap: balance;
}
.dk-h1 {
    font-size: clamp(44px, 5.5vw, 78px);
    line-height: 0.98;
    letter-spacing: -0.022em;
}
.dk-h2 {
    font-size: clamp(34px, 3.9vw, 54px);
    line-height: 1.02;
    letter-spacing: -0.018em;
}
.dk-h3 {
    font-size: clamp(23px, 2vw, 28px);
    line-height: 1.12;
    letter-spacing: -0.01em;
}
.dk-lead {
    margin: 0;
    font: 400 18px/1.6 var(--f);
    text-wrap: pretty;
}
.dk-in {
    max-width: var(--wrap);
    margin: 0 auto;
    padding: 0 var(--gut);
}
.dk.deva .dk-h1 {
    font-size: clamp(38px, 4.5vw, 62px);
    line-height: 1.16;
    letter-spacing: 0;
    font-stretch: 94%;
}
.dk.deva .dk-h2 {
    font-size: clamp(30px, 3.3vw, 46px);
    line-height: 1.2;
    letter-spacing: 0;
    font-stretch: 94%;
}
.dk.deva .dk-h3 {
    line-height: 1.28;
    letter-spacing: 0;
    font-stretch: 94%;
}
@media (max-width: 699px) {
    .dk-lead {
        font-size: 16.5px;
    }
}
.dk-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    height: 54px;
    padding: 0 26px;
    border-radius: 14px;
    font: 600 16.5px/1 var(--f);
    text-decoration: none;
    white-space: nowrap;
    cursor: pointer;
    transition:
        background 0.2s,
        box-shadow 0.2s,
        color 0.2s,
        transform 0.2s var(--ease);
}
.dk-btn:active {
    transform: translateY(1px);
}
.dk-btn:focus-visible {
    outline: 2px solid var(--mari);
    outline-offset: 3px;
}
.dk-btn.mari {
    background: var(--mari);
    color: var(--night);
}
/* the logo's dot, which turns into an arrow when the button is about to be pressed */
.dk-btn.go {
    padding-right: 10px;
    gap: 14px;
}
.dk-btn.go i {
    display: grid;
    place-items: center;
    width: 34px;
    height: 34px;
    border-radius: 50%;
    background: var(--night);
    color: var(--mari);
    transform: scale(0.3);
    transition: transform 0.3s var(--ease);
}
.dk-btn.go svg {
    width: 18px;
    fill: none;
    stroke: currentColor;
    stroke-width: 2.4;
    stroke-linecap: round;
    stroke-linejoin: round;
    opacity: 0;
    transition: opacity 0.2s;
}
.dk-btn.go:hover i,
.dk-btn.go:focus-visible i {
    transform: none;
}
.dk-btn.go:hover svg,
.dk-btn.go:focus-visible svg {
    opacity: 1;
}
.dk-btn.mari:hover {
    background: var(--mari-hi);
    transform: translateY(-1px);
}
.dk-btn.line {
    color: #fff;
    box-shadow: inset 0 0 0 1px var(--n-line-2);
}
.dk-btn.line:hover {
    background: rgba(255, 255, 255, 0.06);
    box-shadow: inset 0 0 0 1px rgba(255, 255, 255, 0.6);
}
.dk-btn.ink {
    background: var(--night);
    color: #fff;
}
.dk-btn.ink:hover {
    background: var(--night-3);
}
.dk-btn.paper {
    color: var(--ink);
    box-shadow: inset 0 0 0 1px #c5cbe0;
}
.dk-btn.paper:hover {
    box-shadow: inset 0 0 0 1px var(--ink);
}
.dk [id] {
    scroll-margin-top: 80px;
}
@media (max-width: 699px) {
    .dk {
        --gut: 20px;
    }
    .dk-btn {
        height: 52px;
    }
}
@media (min-width: 700px) and (max-width: 1099px) {
    .dk {
        --gut: 32px;
    }
}
@media (prefers-reduced-motion: no-preference) {
    html:has(.dk) {
        scroll-behavior: smooth;
    }
}
</style>
