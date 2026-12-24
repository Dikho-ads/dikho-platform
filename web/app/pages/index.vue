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
    <div class="dk-page" :class="{ deva }">
        <LandingHomeNav />
        <main>
            <LandingHomeHero :cta-to="ctaTo" :cta-label="ctaLabel" />
            <!-- Each section below comes alive only when it is near the screen, so the page starts fast on
                 a budget phone (not the two that wait for data, so nothing jumps). The key redraws sections
                 that are still asleep when the language changes. -->
            <LazyLandingHomeCompare :key="`compare-${locale}`" :hydrate-on-visible="NEAR" />
            <LazyLandingHomeStudio :key="`studio-${locale}`" :hydrate-on-visible="NEAR" :cta-to="ctaTo" :cta-label="ctaLabel" />
            <LazyLandingHomeSite :key="`site-${locale}`" :hydrate-on-visible="NEAR" />
            <LazyLandingHomeFeatures :key="`features-${locale}`" :hydrate-on-visible="NEAR" />
            <LazyLandingHomeSteps :key="`steps-${locale}`" :hydrate-on-visible="NEAR" />
            <LandingHomeKinds />
            <LazyLandingHomeWhy :key="`why-${locale}`" :hydrate-on-visible="NEAR" />
            <LandingHomePlans :plans="plans" :cta-to="ctaTo" />
            <LazyLandingHomeQuestions :key="`faq-${locale}`" :hydrate-on-visible="NEAR" :price="firstPaid ? inr(firstPaid.price_paise) : null" />
            <LazyLandingHomeFinal :key="`final-${locale}`" :hydrate-on-visible="NEAR" :cta-to="ctaTo" :cta-label="ctaLabel" :free-note="freeNote" />
        </main>
        <LandingHomeFoot />
    </div>
</template>

<style src="~/assets/css/landing.css"></style>
<style>
/* Tokens, type scale and buttons are in assets/css/landing.css, shared with the other public pages. */
.dk-page {
    min-height: 100vh;
    background: var(--night);
    color: var(--ink);
    font: 400 16px/1.6 var(--f);
    overflow-x: clip;
    -webkit-font-smoothing: antialiased;
}
.dk-page ::selection {
    background: var(--mari);
    color: var(--night);
}
.dk-page [id] {
    scroll-margin-top: 80px;
}
@media (prefers-reduced-motion: no-preference) {
    html:has(.dk-page) {
        scroll-behavior: smooth;
    }
}
</style>
