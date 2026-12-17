<script setup lang="ts">
// Public landing page for Dikho: promise, three steps, the five things it does, live sample websites,
// a pricing teaser and a few honest answers. Prices come from GET packages; samples are live /preview pages.
type Pkg = { id: string; name: string; price_paise: number; credits: number };

const { t } = useI18n();
useHead(() => ({ title: t('public.tagline'), titleTemplate: 'Dikho · %s' }));

const auth = useAuth();
const { data: packages } = useApiData<Pkg[]>('packages', 'packages', { lazy: true });

const ctaTo = computed(() => (auth.signedIn ? (auth.setupDone ? '/app' : '/setup') : '/signup'));
const ctaLabel = computed(() => (auth.signedIn ? (auth.setupDone ? t('public.cta.dashboard') : t('public.cta.finishSetup')) : t('public.landing.hero.start')));

const list = computed(() => packages.value ?? []);
const free = computed(() => list.value.find((p) => p.price_paise === 0) ?? null);
const firstPaid = computed(() => list.value.filter((p) => p.price_paise > 0).sort((a, b) => a.price_paise - b.price_paise)[0] ?? null);

const promise = [
    { id: 'find', icon: 'M11 4a7 7 0 1 0 0 14 7 7 0 0 0 0-14zM21 21l-5-5' },
    { id: 'message', icon: 'M4 20l1.3-3.9A8 8 0 1 1 8 19z' },
    { id: 'back', icon: 'M20 12a8 8 0 1 1-2.5-5.8M20 4v5h-5' },
];
const features = [
    { id: 'website', icon: 'M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18z', tone: 'violet' },
    { id: 'customers', icon: 'M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM2 21a7 7 0 0 1 14 0M17 4a4 4 0 0 1 0 7M22 21a7 7 0 0 0-4.5-6.5', tone: 'wa' },
    { id: 'posts', icon: 'M4 5h16v14H4zM4 15l4.5-4.5L13 15l2.5-2.5L20 17M15 9h.01', tone: 'acc' },
    { id: 'messages', icon: 'M4 6h16v12H4zM4 7l8 6 8-6', tone: 'rose' },
    { id: 'reviews', icon: 'M12 3.5l2.6 5.4 5.9.8-4.3 4.1 1 5.8L12 16.9 6.8 19.6l1-5.8L3.5 9.7l5.9-.8z', tone: 'amber' },
];
const samples = ['rasoi', 'circuit', 'care', 'glow', 'garage', 'kirana'];
const { locale } = useI18n();
const sampleLang = computed(() => (locale.value === 'hi' || locale.value === 'mr' ? locale.value : null));
const faqs = ['guarantee', 'busy', 'languages'];
</script>

<template>
    <div class="lp">
        <LandingHeader sections />

        <!-- Hero -->
        <section class="lp-hero">
            <div class="lp-in lp-hero__grid">
                <div class="lp-hero__copy rise">
                    <span class="lp-pill">{{ t('public.landing.hero.pill') }}</span>
                    <h1 class="lp-h1">{{ t('public.landing.hero.title') }}</h1>
                    <p class="lp-lead">{{ t('public.landing.hero.sub') }}</p>
                    <div class="lp-cta">
                        <NuxtLink class="btn xl bp" :to="ctaTo">{{ ctaLabel }}<svg class="i s arr" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"></path></svg></NuxtLink>
                        <a class="btn xl bs" href="#examples">{{ t('public.landing.hero.samples') }}</a>
                    </div>
                    <p v-if="free && firstPaid" class="lp-note">{{ t('public.hero.freeAndPaid', { price: inr(firstPaid.price_paise) }) }}</p>
                </div>
                <div class="lp-hero__vis rise d2" aria-hidden="true">
                    <div class="lp-hero__phone back"><LandingSitePreview template="rasoi" :width="210" eager :lang="sampleLang" /></div>
                    <div class="lp-hero__phone front"><LandingSitePreview template="circuit" :width="250" eager :lang="sampleLang" /></div>
                </div>
            </div>
        </section>

        <!-- Promise -->
        <section class="lp-sec tint">
            <div class="lp-in lp-promise">
                <div v-for="(p, i) in promise" :key="p.id" class="lp-promise__item rise" :class="'d' + (i + 1)">
                    <span class="lp-ico"><svg viewBox="0 0 24 24" aria-hidden="true"><path :d="p.icon"></path></svg></span>
                    <h2 class="lp-h3">{{ t(`public.landing.promise.${p.id}.t`) }}</h2>
                    <p class="lp-p">{{ t(`public.landing.promise.${p.id}.d`) }}</p>
                </div>
            </div>
        </section>

        <!-- How it works -->
        <section id="how" class="lp-sec">
            <div class="lp-in">
                <h2 class="lp-h2">{{ t('public.landing.how.title') }}</h2>
                <ol class="lp-steps">
                    <li v-for="n in 3" :key="n" class="lp-step">
                        <span class="lp-step__n">{{ n }}</span>
                        <h3 class="lp-h3">{{ t(`public.landing.how.s${n}.t`) }}</h3>
                        <p class="lp-p">{{ t(`public.landing.how.s${n}.d`) }}</p>
                    </li>
                </ol>
            </div>
        </section>

        <!-- Five things -->
        <section id="features" class="lp-sec tint">
            <div class="lp-in">
                <h2 class="lp-h2">{{ t('public.landing.features.title') }}</h2>
                <p class="lp-lead2">{{ t('public.landing.features.sub') }}</p>
                <div class="lp-feat">
                    <article v-for="f in features" :key="f.id" class="lp-card">
                        <span class="lp-ico" :class="f.tone"><svg viewBox="0 0 24 24" aria-hidden="true"><path :d="f.icon"></path></svg></span>
                        <h3 class="lp-h3">{{ t(`public.landing.features.${f.id}.t`) }}</h3>
                        <p class="lp-p">{{ t(`public.landing.features.${f.id}.d`) }}</p>
                    </article>
                </div>
            </div>
        </section>

        <!-- Live samples -->
        <section id="examples" class="lp-sec">
            <div class="lp-in">
                <h2 class="lp-h2">{{ t('public.landing.examples.title') }}</h2>
                <p class="lp-lead2">{{ t('public.landing.examples.sub') }}</p>
                <div class="lp-samples">
                    <NuxtLink v-for="k in samples" :key="k" :to="`/preview/${k}`" class="lp-sample" :aria-label="`${t('public.landing.examples.open')}: ${t(`public.landing.examples.${k}`)}`">
                        <span class="lp-sample__ph"><LandingSitePreview :template="k" :width="228" :frame="false" :lang="sampleLang" /></span>
                        <span class="lp-sample__name">{{ t(`public.landing.examples.${k}`) }}</span>
                        <span class="lp-sample__open">{{ t('public.landing.examples.open') }}<svg class="i s arr" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"></path></svg></span>
                    </NuxtLink>
                </div>
                <p class="lp-small">{{ t('public.landing.examples.note') }}</p>
            </div>
        </section>

        <!-- Pricing teaser -->
        <section class="lp-sec tint">
            <div class="lp-in lp-price">
                <div>
                    <h2 class="lp-h2">{{ t('public.perDay', { n: firstPaid ? Math.ceil(firstPaid.price_paise / 100 / 30) : 7 }) }}</h2>
                    <p class="lp-lead2" style="margin-bottom: 0">{{ t('public.landing.price.sub') }}</p>
                </div>
                <div class="lp-price__box">
                    <div v-if="free" class="lp-price__row"><b>{{ t('public.landing.price.free') }}</b><span>₹0</span></div>
                    <div v-if="firstPaid" class="lp-price__row"><b>{{ firstPaid.name }}</b><span>{{ t('public.landing.price.from', { price: inr(firstPaid.price_paise) }) }}</span></div>
                    <NuxtLink class="btn xl bp" to="/pricing">{{ t('public.landing.price.plans') }}<svg class="i s arr" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"></path></svg></NuxtLink>
                </div>
            </div>
        </section>

        <!-- FAQ -->
        <section class="lp-sec">
            <div class="lp-in lp-faq">
                <h2 class="lp-h2">{{ t('public.landing.faq.title') }}</h2>
                <details v-for="id in faqs" :key="id" class="lp-q">
                    <summary>{{ t(`public.landing.faq.${id}.q`) }}</summary>
                    <p class="lp-p">{{ t(`public.landing.faq.${id}.a`) }}</p>
                </details>
            </div>
        </section>

        <!-- Final call -->
        <section class="lp-final">
            <div class="lp-in lp-final__in">
                <h2 class="lp-h2 inv">{{ t('public.landing.final.title') }}</h2>
                <p class="lp-lead2 inv">{{ t('public.landing.final.sub') }}</p>
                <NuxtLink class="btn xl acc" :to="ctaTo">{{ ctaLabel }}<svg class="i s arr" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"></path></svg></NuxtLink>
            </div>
        </section>

        <LandingFooter />
    </div>
</template>

<style scoped>
.lp {
    min-height: 100vh;
    background: #fffdf8;
    color: var(--ink);
    font: 400 16px/1.6 var(--f);
    overflow-x: hidden;
    -webkit-font-smoothing: antialiased;
}
.lp-in { max-width: 1180px; margin: 0 auto; padding: 0 24px; }
.lp-sec { padding: 72px 0; scroll-margin-top: 64px; }
.lp-sec.tint { background: #fbf6ea; }
.lp-h1 { font: 600 clamp(36px, 5.4vw, 60px)/1.06 var(--f); letter-spacing: -0.04em; text-wrap: balance; }
.lp-h2 { font: 600 clamp(26px, 3.6vw, 38px)/1.15 var(--f); letter-spacing: -0.03em; text-wrap: balance; }
.lp-h3 { font: 600 19px/1.3 var(--f); letter-spacing: -0.015em; }
.lp-p { color: var(--ink-2); font-size: 15.5px; line-height: 1.65; }
.lp-lead { font-size: 18px; line-height: 1.6; color: var(--ink-2); max-width: 520px; }
.lp-lead2 { font-size: 17px; color: var(--ink-2); margin: 10px 0 36px; max-width: 620px; }
.lp-small { margin-top: 22px; font-size: 13.5px; color: var(--ink-3); }

.lp-hero { padding: 48px 0 64px; background: radial-gradient(900px 420px at 85% 0%, #fdeec6 0%, rgba(255, 253, 248, 0) 70%); }
.lp-hero__grid { display: grid; grid-template-columns: 1.05fr 1fr; gap: 40px; align-items: center; }
.lp-hero__copy { display: flex; flex-direction: column; gap: 22px; align-items: flex-start; }
.lp-pill { padding: 7px 14px; border-radius: 99px; background: var(--acc-soft); color: var(--acc-ink); font: 600 13.5px/1.3 var(--f); }
.lp-cta { display: flex; flex-wrap: wrap; gap: 12px; }
.lp-note { font-size: 14px; color: var(--ink-3); }
.lp-hero__vis { position: relative; height: 560px; }
.lp-hero__phone { position: absolute; }
.lp-hero__phone.front { right: 36px; top: 10px; z-index: 2; }
.lp-hero__phone.back { right: 300px; top: 70px; opacity: 0.96; }

.lp-ico { width: 48px; height: 48px; border-radius: 14px; display: grid; place-items: center; background: #fff; box-shadow: 0 0 0 1px var(--line); color: var(--ink); }
.lp-ico svg { width: 24px; height: 24px; fill: none; stroke: currentColor; stroke-width: 1.7; stroke-linecap: round; stroke-linejoin: round; }
.lp-ico.violet { background: #efeafe; color: #6d3fd6; box-shadow: none; }
.lp-ico.wa { background: #e2f6e9; color: #15803d; box-shadow: none; }
.lp-ico.acc { background: var(--acc-soft); color: var(--acc-ink); box-shadow: none; }
.lp-ico.rose { background: #fde8ec; color: #be123c; box-shadow: none; }
.lp-ico.amber { background: #fdf0d2; color: #b45309; box-shadow: none; }

.lp-promise { display: grid; grid-template-columns: repeat(3, 1fr); gap: 36px; }
.lp-promise__item { display: flex; flex-direction: column; gap: 10px; }
.lp-promise__item .lp-ico { background: var(--ink); color: #fff; box-shadow: none; margin-bottom: 4px; }

.lp-steps { list-style: none; margin: 36px 0 0; padding: 0; display: grid; grid-template-columns: repeat(3, 1fr); gap: 24px; counter-reset: s; }
.lp-step { position: relative; display: flex; flex-direction: column; gap: 8px; padding: 26px 24px; border-radius: 18px; background: #fff; box-shadow: 0 0 0 1px var(--line); }
.lp-step__n { width: 38px; height: 38px; border-radius: 50%; background: var(--acc); color: var(--ink); display: grid; place-items: center; font: 700 17px/1 var(--f); margin-bottom: 6px; }

.lp-feat { display: grid; grid-template-columns: repeat(6, 1fr); gap: 18px; }
.lp-card { grid-column: span 2; display: flex; flex-direction: column; gap: 10px; padding: 26px 24px; border-radius: 18px; background: #fff; box-shadow: 0 0 0 1px var(--line); }
.lp-card:nth-child(n + 4) { grid-column: span 3; }
.lp-card .lp-ico { margin-bottom: 4px; }

.lp-samples { display: grid; grid-template-columns: repeat(3, 1fr); gap: 28px 20px; justify-items: center; }
.lp-sample { display: flex; flex-direction: column; align-items: center; gap: 6px; text-decoration: none; color: inherit; }
.lp-sample__ph { display: block; border-radius: 18px; overflow: hidden; box-shadow: 0 0 0 1px var(--line), 0 18px 40px -22px rgba(15, 23, 42, 0.4); height: 320px; position: relative; transition: transform 0.25s var(--ease), box-shadow 0.25s; }
.lp-sample__ph::after { content: ''; position: absolute; inset: 0; background: linear-gradient(180deg, rgba(255,255,255,0) 82%, #fffdf8 100%); pointer-events: none; }
.lp-sample:hover .lp-sample__ph { transform: translateY(-4px); }
.lp-sample__name { margin-top: 10px; font: 600 17px/1.3 var(--f); }
.lp-sample__open { display: inline-flex; align-items: center; gap: 6px; font: 600 14px/1 var(--f); color: var(--acc-ink); }
.lp-sample:hover .arr { transform: translateX(3px); }

.lp-price { display: grid; grid-template-columns: 1.2fr 1fr; gap: 40px; align-items: center; }
.lp-price__box { display: flex; flex-direction: column; gap: 12px; padding: 24px; border-radius: 18px; background: #fff; box-shadow: 0 0 0 1px var(--line); }
.lp-price__row { display: flex; justify-content: space-between; gap: 12px; padding: 4px 0 12px; border-bottom: 1px solid var(--line); font-size: 16px; }
.lp-price__row span { color: var(--ink-2); }

.lp-faq { max-width: 780px; }
.lp-q { border-bottom: 1px solid var(--line); padding: 4px 0; }
.lp-q:first-of-type { margin-top: 24px; border-top: 1px solid var(--line); }
.lp-q summary { cursor: pointer; padding: 16px 0; font: 600 17px/1.4 var(--f); list-style: none; display: flex; justify-content: space-between; gap: 16px; min-height: 48px; align-items: center; }
.lp-q summary::-webkit-details-marker { display: none; }
.lp-q summary::after { content: '+'; font: 400 24px/1 var(--f); color: var(--ink-3); }
.lp-q[open] summary::after { content: '–'; }
.lp-q .lp-p { padding: 0 0 18px; max-width: 680px; }

.lp-final { background: var(--ink); color: #fff; padding: 72px 0; }
.lp-final__in { display: flex; flex-direction: column; align-items: center; text-align: center; }
.lp-final .lp-lead2 { color: #cbd5e1; margin-bottom: 28px; }
.inv { color: #fff; }
.btn.acc { background: var(--acc); color: var(--ink); font-weight: 600; }
.btn.acc:hover { background: #ffb41f; }

@media (max-width: 1023px) {
    .lp-hero__grid { grid-template-columns: 1fr; }
    .lp-hero__vis { height: 480px; max-width: 520px; width: 100%; margin: 0 auto; }
    .lp-hero__phone.front { right: auto; left: 50%; margin-left: -20px; }
    .lp-hero__phone.back { right: auto; left: 0; }
    .lp-samples { grid-template-columns: repeat(2, 1fr); }
    .lp-price { grid-template-columns: 1fr; gap: 24px; }
}
@media (max-width: 767px) {
    .lp-sec { padding: 52px 0; }
    .lp-in { padding: 0 18px; }
    .lp-hero { padding: 28px 0 44px; }
    .lp-lead { font-size: 16.5px; }
    .lp-cta .btn { flex: 1 1 100%; }
    .lp-hero__vis { height: 400px; }
    .lp-hero__phone.front { margin-left: -10px; }
    .lp-hero__phone.back { display: none; }
    .lp-promise, .lp-steps { grid-template-columns: 1fr; gap: 20px; }
    .lp-feat { grid-template-columns: 1fr; }
    .lp-card, .lp-card:nth-child(n + 4) { grid-column: auto; }
    .lp-samples { grid-template-columns: 1fr; }
    .lp-sample__ph { width: 228px; }
}
</style>
