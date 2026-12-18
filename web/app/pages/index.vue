<script setup lang="ts">
// Public landing page. Every product picture on it is the real app at work with a sample shop,
// drawn live in code (components/landing/Demo*), and the website samples are live /preview pages.
// No made-up customer counts, testimonials or posters. Plans come from GET packages.
type Pkg = { id: string; name: string; price_paise: number; credits: number; blurb?: string; features?: string[] };

const { t, locale } = useI18n();
useHead(() => ({ title: t('public.tagline'), titleTemplate: 'Dikho · %s' }));

const auth = useAuth();
const { data: packages } = useApiData<Pkg[]>('packages', 'packages', { lazy: true });

const ctaTo = computed(() => (auth.signedIn ? (auth.setupDone ? '/app' : '/setup') : '/signup'));
const ctaLabel = computed(() => (auth.signedIn ? (auth.setupDone ? t('public.cta.dashboard') : t('public.cta.finishSetup')) : t('public.landing.hero.start')));

const plans = computed(() => [...(packages.value ?? [])].sort((a, b) => a.price_paise - b.price_paise).slice(0, 3));
const free = computed(() => plans.value.find((p) => p.price_paise === 0) ?? null);
const firstPaid = computed(() => plans.value.find((p) => p.price_paise > 0) ?? null);
const planCta = (p: Pkg) => (auth.signedIn ? ctaLabel.value : p.price_paise ? t('public.cta.getStarted') : t('public.cta.startFree'));

const deva = computed(() => locale.value === 'hi' || locale.value === 'mr');
// The headline is three short sentences in English; each gets its own line.
const titleLines = computed(() => t('public.landing.hero.title').split(/(?<=[.।!?])\s+/));
const sampleLang = computed(() => (deva.value ? locale.value : null));

const facts = computed(() => [
    { n: '14', t: t('public.landing.facts.designs') },
    { n: '3', t: t('public.landing.facts.langs') },
    { n: '₹0', t: t('public.landing.facts.free') },
    { n: '24×7', t: t('public.landing.facts.open') },
]);

const TEMPLATES = ['circuit', 'kirana', 'rasoi', 'glow', 'care', 'dukaan', 'vidya', 'garage', 'fit', 'stay', 'build', 'counsel', 'krishi', 'forge'];
const rail = ref<HTMLElement | null>(null);
function slide(dir: 1 | -1) {
    rail.value?.scrollBy({ left: dir * Math.min(rail.value.clientWidth * 0.8, 760), behavior: 'smooth' });
}

const faqs = ['guarantee', 'busy', 'languages'];
const I = {
    check: 'M5 12.5l4.5 4.5L19 7.5',
    arrowL: 'M15 5l-7 7 7 7',
    arrowR: 'M9 5l7 7-7 7',
    chat: 'M4 20l1.3-3.9A8 8 0 1 1 8 19z',
    image: 'M4 5h16v14H4zM4 15l4.5-4.5L13 15l2.5-2.5L20 17M15 9h.01',
    star: 'M12 3.5l2.6 5.4 5.9.8-4.3 4.1 1 5.8L12 16.9 6.8 19.6l1-5.8L3.5 9.7l5.9-.8z',
    gift: 'M4 11h16v10H4zM3 7h18v4H3zM12 7v14M12 7c-1.5-3-5-3.5-5-1.2C7 7 9 7 12 7zM12 7c1.5-3 5-3.5 5-1.2C17 7 15 7 12 7z',
    globe: 'M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18z',
};
</script>

<template>
    <div class="lp" :class="{ deva }">
        <LandingHeader sections />

        <!-- Hero -->
        <section class="lp-hero">
            <div class="lp-in lp-hero__copy">
                <span class="lp-badge"><i aria-hidden="true"></i>{{ t('public.hero.eyebrow') }}</span>
                <h1 class="lp-h1"><span v-for="(line, i) in titleLines" :key="i">{{ line }}</span></h1>
                <p class="lp-lead">{{ t('public.landing.hero.sub') }}</p>
                <div class="lp-cta">
                    <NuxtLink class="lp-btn primary" :to="ctaTo">{{ ctaLabel }}</NuxtLink>
                    <a class="lp-btn ghost" href="#websites">{{ t('public.landing.hero.samples') }}</a>
                </div>
                <ul class="lp-checks">
                    <li v-for="k in ['lang', 'wa', 'time']" :key="k"><svg viewBox="0 0 24 24" aria-hidden="true"><path :d="I.check" /></svg>{{ t(`public.landing.hero.facts.${k}`) }}</li>
                </ul>
            </div>
            <div class="lp-in lp-in--wide">
                <LandingHeroShowcase />
            </div>
        </section>

        <!-- Facts -->
        <section class="lp-facts" :aria-label="t('public.tagline')">
            <div class="lp-in lp-facts__row">
                <div v-for="f in facts" :key="f.n" class="lp-fact">
                    <b>{{ f.n }}</b>
                    <span>{{ f.t }}</span>
                </div>
            </div>
        </section>

        <!-- What it does -->
        <section id="features" class="lp-sec">
            <div class="lp-in">
                <header class="lp-head">
                    <h2 class="lp-h2">{{ t('public.landing.features.title') }}</h2>
                    <p class="lp-sub">{{ t('public.landing.features.sub') }}</p>
                </header>
                <div class="lp-bento">
                    <article class="bt bt--enq">
                        <div class="bt__txt">
                            <span class="bt__ico wa"><svg viewBox="0 0 24 24" aria-hidden="true"><path :d="I.chat" /></svg></span>
                            <h3 class="lp-h3">{{ t('public.landing.story.enq.t') }}</h3>
                            <p class="lp-p">{{ t('public.landing.story.enq.d') }}</p>
                        </div>
                        <div class="bt__demo"><LandingDemoInbox /></div>
                    </article>
                    <article class="bt bt--posts">
                        <div class="bt__txt">
                            <span class="bt__ico acc"><svg viewBox="0 0 24 24" aria-hidden="true"><path :d="I.image" /></svg></span>
                            <h3 class="lp-h3">{{ t('public.landing.story.posts.t') }}</h3>
                            <p class="lp-p">{{ t('public.landing.story.posts.d') }}</p>
                        </div>
                        <div class="bt__demo center"><LandingDemoPostLangs :width="236" /></div>
                    </article>
                    <article class="bt bt--rev">
                        <div class="bt__txt">
                            <span class="bt__ico amber"><svg viewBox="0 0 24 24" aria-hidden="true"><path :d="I.star" /></svg></span>
                            <h3 class="lp-h3">{{ t('public.landing.story.reviews.t') }}</h3>
                            <p class="lp-p">{{ t('public.landing.story.reviews.d') }}</p>
                        </div>
                        <div class="bt__demo"><LandingDemoReviews /></div>
                    </article>
                    <article class="bt bt--wish">
                        <div class="bt__txt">
                            <span class="bt__ico rose"><svg viewBox="0 0 24 24" aria-hidden="true"><path :d="I.gift" /></svg></span>
                            <h3 class="lp-h3">{{ t('public.landing.story.wishes.t') }}</h3>
                            <p class="lp-p">{{ t('public.landing.story.wishes.d') }}</p>
                        </div>
                        <div class="bt__demo"><LandingDemoWishes /></div>
                    </article>
                    <article class="bt bt--site">
                        <div class="bt__txt">
                            <span class="bt__ico violet"><svg viewBox="0 0 24 24" aria-hidden="true"><path :d="I.globe" /></svg></span>
                            <h3 class="lp-h3">{{ t('public.landing.story.site.t') }}</h3>
                            <p class="lp-p">{{ t('public.landing.story.site.d') }}</p>
                            <a class="lp-link" href="#websites">{{ t('public.landing.hero.samples') }}</a>
                        </div>
                        <div class="bt__phones" aria-hidden="true">
                            <LandingSitePreview template="kirana" :width="178" :lang="sampleLang" tour />
                            <LandingSitePreview template="circuit" :width="198" :lang="sampleLang" tour class="mid" />
                            <LandingSitePreview template="glow" :width="178" :lang="sampleLang" tour />
                        </div>
                    </article>
                </div>
            </div>
        </section>

        <!-- How it works -->
        <section id="how" class="lp-sec tint">
            <div class="lp-in">
                <header class="lp-head">
                    <h2 class="lp-h2">{{ t('public.landing.steps.title') }}</h2>
                    <p class="lp-sub">{{ t('public.landing.steps.sub') }}</p>
                </header>
                <ol class="lp-steps">
                    <li class="lp-step">
                        <div class="lp-step__demo"><LandingDemoSetup /></div>
                        <span class="lp-step__n">1</span>
                        <h3 class="lp-h3">{{ t('public.landing.story.setup.t') }}</h3>
                        <p class="lp-p">{{ t('public.landing.story.setup.d') }}</p>
                    </li>
                    <li class="lp-step">
                        <div class="lp-step__demo lp-step__demo--site" aria-hidden="true">
                            <LandingSitePreview template="circuit" :width="150" :height="720" :lang="sampleLang" tour />
                            <span class="lp-step__live"><i></i>{{ t('public.landing.screen.site.live') }}</span>
                        </div>
                        <span class="lp-step__n">2</span>
                        <h3 class="lp-h3">{{ t('public.landing.story.site.t') }}</h3>
                        <p class="lp-p">{{ t('public.landing.story.site.d') }}</p>
                    </li>
                    <li class="lp-step">
                        <div class="lp-step__demo"><LandingDemoShare /></div>
                        <span class="lp-step__n">3</span>
                        <h3 class="lp-h3">{{ t('public.landing.steps.share.t') }}</h3>
                        <p class="lp-p">{{ t('public.landing.steps.share.d') }}</p>
                    </li>
                </ol>
            </div>
        </section>

        <!-- Website designs -->
        <section id="websites" class="lp-sec">
            <div class="lp-in">
                <header class="lp-head lp-head--row">
                    <div>
                        <h2 class="lp-h2">{{ t('public.landing.examples.title') }}</h2>
                        <p class="lp-sub">{{ t('public.landing.examples.sub') }}</p>
                    </div>
                    <div class="lp-arrows">
                        <button type="button" :aria-label="t('public.landing.examples.prev')" @click="slide(-1)"><svg viewBox="0 0 24 24" aria-hidden="true"><path :d="I.arrowL" /></svg></button>
                        <button type="button" :aria-label="t('public.landing.examples.next')" @click="slide(1)"><svg viewBox="0 0 24 24" aria-hidden="true"><path :d="I.arrowR" /></svg></button>
                    </div>
                </header>
            </div>
            <div ref="rail" class="lp-rail">
                <NuxtLink v-for="k in TEMPLATES" :key="k" :to="`/preview/${k}${sampleLang ? '?lang=' + sampleLang : ''}`" class="lp-tpl" :aria-label="`${t('public.landing.examples.open')}: ${t(`public.landing.examples.${k}`)}`">
                    <LandingSitePreview :template="k" :width="214" :lang="sampleLang" />
                    <span class="lp-tpl__name">{{ t(`public.landing.examples.${k}`) }}</span>
                    <span class="lp-tpl__open">{{ t('public.landing.examples.open') }}</span>
                </NuxtLink>
            </div>
            <div class="lp-in"><p class="lp-small">{{ t('public.landing.examples.note') }}</p></div>
        </section>

        <!-- Pricing -->
        <section class="lp-sec tint">
            <div class="lp-in">
                <header class="lp-head">
                    <h2 class="lp-h2">{{ t('public.landing.price.title') }}</h2>
                    <p class="lp-sub">{{ firstPaid ? t('public.perDay', { n: Math.ceil(firstPaid.price_paise / 100 / 30) }) + '. ' : '' }}{{ t('public.landing.price.sub') }}</p>
                </header>
                <div class="lp-plans">
                    <article v-for="p in plans" :key="p.id" class="pl-card" :class="{ paid: p.price_paise > 0 }">
                        <h3 class="pl-card__name">{{ p.name }}</h3>
                        <p class="pl-card__price"><b>{{ p.price_paise ? inr(p.price_paise) : '₹0' }}</b><span>/ {{ t('public.landing.price.month') }}</span></p>
                        <p class="pl-card__cr">{{ t('public.landing.price.credits', { n: p.credits }) }}</p>
                        <p v-if="p.blurb" class="lp-p pl-card__blurb">{{ p.blurb }}</p>
                        <ul v-if="p.features?.length" class="pl-card__list">
                            <li v-for="(f, i) in p.features.slice(0, 4)" :key="i"><svg viewBox="0 0 24 24" aria-hidden="true"><path :d="I.check" /></svg>{{ f }}</li>
                        </ul>
                        <NuxtLink class="lp-btn" :class="p.price_paise ? 'primary' : 'ghost'" :to="ctaTo">{{ planCta(p) }}</NuxtLink>
                    </article>
                </div>
                <p class="lp-center"><NuxtLink class="lp-link" to="/pricing">{{ t('public.landing.price.plans') }}</NuxtLink></p>
            </div>
        </section>

        <!-- FAQ -->
        <section class="lp-sec">
            <div class="lp-in lp-faq">
                <h2 class="lp-h2">{{ t('public.landing.faq.title') }}</h2>
                <div>
                    <details v-for="id in faqs" :key="id" class="lp-q">
                        <summary>{{ t(`public.landing.faq.${id}.q`) }}</summary>
                        <p class="lp-p">{{ t(`public.landing.faq.${id}.a`) }}</p>
                    </details>
                </div>
            </div>
        </section>

        <!-- Final call -->
        <section class="lp-final">
            <div class="lp-in">
                <div class="lp-final__box">
                    <h2 class="lp-h2 inv">{{ t('public.landing.final.title') }}</h2>
                    <p class="lp-sub inv">{{ t('public.landing.final.sub') }}</p>
                    <div class="lp-cta center">
                        <NuxtLink class="lp-btn acc" :to="ctaTo">{{ ctaLabel }}</NuxtLink>
                        <NuxtLink class="lp-btn onblue" to="/pricing">{{ t('public.nav.pricing') }}</NuxtLink>
                    </div>
                    <p v-if="free && firstPaid" class="lp-small inv">{{ t('public.hero.freeAndPaid', { price: inr(firstPaid.price_paise) }) }}</p>
                </div>
            </div>
        </section>

        <LandingFooter />
    </div>
</template>

<style scoped>
.lp {
    --blue: #1d3a8a;
    --yellow: #ffd23f;
    --tint: #f6f8fc;
    min-height: 100vh;
    background: #fff;
    color: var(--ink);
    font: 400 16px/1.6 var(--f);
    overflow-x: clip;
    -webkit-font-smoothing: antialiased;
}
.lp-in {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 24px;
}
.lp-in--wide {
    max-width: 1280px;
}
.lp-sec {
    padding: 104px 0;
    scroll-margin-top: 64px;
}
.lp-sec.tint {
    background: var(--tint);
}

/* type */
.lp-h1 {
    margin: 0;
    display: flex;
    flex-direction: column;
    font: 700 clamp(40px, 6.2vw, 76px)/1.04 var(--fp);
    font-stretch: 98%;
    letter-spacing: -0.022em;
    text-wrap: balance;
}
.lp-h2 {
    margin: 0;
    font: 700 clamp(30px, 4vw, 48px)/1.1 var(--fp);
    font-stretch: 98%;
    letter-spacing: -0.018em;
    text-wrap: balance;
}
.lp-h3 {
    margin: 0;
    font: 650 19px/1.3 var(--f);
    letter-spacing: -0.01em;
}
.lp-p {
    margin: 0;
    color: #475569;
    font-size: 15.5px;
    line-height: 1.6;
}
.lp-lead {
    margin: 0;
    max-width: 620px;
    font-size: 19px;
    line-height: 1.6;
    color: #475569;
    text-wrap: pretty;
}
.lp-sub {
    margin: 14px 0 0;
    max-width: 620px;
    font-size: 17.5px;
    line-height: 1.6;
    color: #475569;
}
.lp-small {
    margin: 22px 0 0;
    font-size: 13.5px;
    color: #64748b;
}
.deva .lp-h1 {
    line-height: 1.18;
    font-stretch: 100%;
    letter-spacing: -0.01em;
}
.deva .lp-h2 {
    line-height: 1.25;
    font-stretch: 100%;
    letter-spacing: -0.01em;
}
.inv {
    color: #fff;
}
.lp-sub.inv {
    color: #cbd5e1;
}

/* buttons */
.lp-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    height: 52px;
    padding: 0 26px;
    border-radius: 14px;
    font: 600 16px/1 var(--f);
    text-decoration: none;
    transition:
        background 0.2s,
        box-shadow 0.2s,
        transform 0.2s;
}
.lp-btn:active {
    transform: translateY(1px);
}
.lp-btn.primary {
    background: var(--ink);
    color: #fff;
    box-shadow: 0 10px 24px -12px rgba(15, 23, 42, 0.6);
}
.lp-btn.primary:hover {
    background: var(--blue);
}
.lp-btn.ghost {
    background: #fff;
    color: var(--ink);
    box-shadow: inset 0 0 0 1px #cbd5e1;
}
.lp-btn.ghost:hover {
    box-shadow: inset 0 0 0 1px var(--ink);
}
.lp-btn.acc {
    background: var(--acc);
    color: var(--ink);
}
.lp-btn.acc:hover {
    background: #ffb41f;
}
.lp-btn.onblue {
    background: rgba(255, 255, 255, 0.08);
    color: #fff;
    box-shadow: inset 0 0 0 1px rgba(255, 255, 255, 0.25);
}
.lp-btn.onblue:hover {
    background: rgba(255, 255, 255, 0.14);
}
.lp-btn:focus-visible,
.lp-link:focus-visible,
.lp-tpl:focus-visible,
.lp-arrows button:focus-visible {
    outline: 2px solid var(--blue);
    outline-offset: 3px;
}
.lp-link {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font: 600 15px/1.3 var(--f);
    color: var(--blue);
    text-decoration: underline;
    text-decoration-thickness: 1.5px;
    text-underline-offset: 4px;
}
.lp-link:hover {
    color: var(--ink);
}

/* hero */
.lp-hero {
    padding: 56px 0 24px;
    background:
        radial-gradient(800px 360px at 50% -80px, rgba(242, 160, 7, 0.14), transparent 70%),
        radial-gradient(700px 400px at 10% 0%, rgba(29, 58, 138, 0.08), transparent 70%);
}
.lp-hero__copy {
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
    gap: 22px;
    margin-bottom: 52px;
}
.lp-badge {
    display: inline-flex;
    align-items: center;
    gap: 9px;
    padding: 7px 14px 7px 10px;
    border-radius: 99px;
    background: #fff;
    box-shadow:
        0 0 0 1px #e2e8f0,
        0 6px 14px -10px rgba(15, 23, 42, 0.3);
    font: 550 14px/1.3 var(--f);
    color: #334155;
}
.lp-badge i {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: var(--acc);
    box-shadow: 0 0 0 4px rgba(242, 160, 7, 0.2);
}
.lp-cta {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 12px;
    margin-top: 6px;
}
.lp-checks {
    list-style: none;
    margin: 0;
    padding: 0;
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 8px 22px;
    font-size: 14.5px;
    color: #475569;
}
.lp-checks li {
    display: inline-flex;
    align-items: center;
    gap: 7px;
}
.lp-checks svg,
.pl-card__list svg {
    flex: 0 0 18px;
    width: 18px;
    height: 18px;
    padding: 3px;
    border-radius: 50%;
    background: #dcfce7;
    color: #15803d;
    fill: none;
    stroke: currentColor;
    stroke-width: 3;
    stroke-linecap: round;
    stroke-linejoin: round;
}

/* facts */
.lp-facts {
    padding: 56px 0 8px;
}
.lp-facts__row {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
}
.lp-fact {
    display: flex;
    flex-direction: column;
    gap: 6px;
    padding: 8px 28px;
    border-left: 1px solid #e2e8f0;
}
.lp-fact:first-child {
    border-left: 0;
    padding-left: 0;
}
.lp-fact b {
    font: 700 52px/1 var(--fp);
    letter-spacing: -0.03em;
    color: var(--blue);
}
.lp-fact span {
    font-size: 15px;
    line-height: 1.45;
    color: #475569;
    max-width: 24ch;
}

/* section heads */
.lp-head {
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
    margin-bottom: 52px;
}
.lp-head .lp-sub {
    margin-left: auto;
    margin-right: auto;
}
.lp-head--row {
    flex-direction: row;
    align-items: flex-end;
    justify-content: space-between;
    text-align: left;
    gap: 24px;
    margin-bottom: 36px;
}
.lp-head--row .lp-sub {
    margin-left: 0;
}

/* bento */
.lp-bento {
    display: grid;
    grid-template-columns: repeat(6, minmax(0, 1fr));
    gap: 20px;
}
.bt {
    position: relative;
    display: flex;
    flex-direction: column;
    gap: 22px;
    padding: 28px;
    border-radius: 26px;
    background: var(--tint);
    box-shadow: inset 0 0 0 1px #e8edf5;
    overflow: hidden;
}
.bt__txt {
    display: flex;
    flex-direction: column;
    gap: 10px;
    align-items: flex-start;
}
.bt__ico {
    width: 40px;
    height: 40px;
    border-radius: 12px;
    display: grid;
    place-items: center;
    margin-bottom: 4px;
}
.bt__ico svg {
    width: 21px;
    height: 21px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.8;
    stroke-linecap: round;
    stroke-linejoin: round;
}
.bt__ico.wa {
    background: #dcfce7;
    color: #15803d;
}
.bt__ico.acc {
    background: #fef3dc;
    color: #8a5300;
}
.bt__ico.amber {
    background: #fdf0d2;
    color: #b45309;
}
.bt__ico.rose {
    background: #ffe4e6;
    color: #be123c;
}
.bt__ico.violet {
    background: #efeafe;
    color: #6d3fd6;
}
.bt__demo {
    margin-top: auto;
}
.bt__demo.center {
    flex: 1;
    display: flex;
    align-items: center;
    justify-content: center;
}
.bt--enq {
    grid-column: span 4;
    flex-direction: row;
    align-items: center;
    gap: 32px;
}
.bt--enq .bt__txt {
    flex: 0 0 34%;
}
.bt--enq .bt__demo {
    flex: 1;
    margin: 0;
}
.bt--posts {
    grid-column: span 2;
    grid-row: span 2;
    background:
        radial-gradient(80% 50% at 50% 100%, rgba(29, 58, 138, 0.1), transparent 70%),
        var(--tint);
}
.bt--rev,
.bt--wish {
    grid-column: span 2;
}
.bt--site {
    grid-column: span 6;
    flex-direction: row;
    align-items: center;
    gap: 40px;
    min-height: 420px;
    background:
        radial-gradient(60% 80% at 80% 50%, rgba(242, 160, 7, 0.12), transparent 70%),
        var(--tint);
}
.bt--site .bt__txt {
    flex: 0 0 32%;
}
.bt--site .lp-link {
    margin-top: 6px;
}
.bt__phones {
    flex: 1;
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 26px;
    margin-bottom: -150px;
    margin-top: 10px;
}
.bt__phones .mid {
    transform: translateY(-34px);
}

/* steps */
.lp-steps {
    list-style: none;
    margin: 0;
    padding: 0;
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 24px;
}
.lp-step {
    display: flex;
    flex-direction: column;
    gap: 10px;
    padding: 18px 18px 28px;
    border-radius: 26px;
    background: #fff;
    box-shadow:
        0 0 0 1px #e8edf5,
        0 24px 40px -36px rgba(15, 23, 42, 0.35);
}
.lp-step__demo {
    height: 330px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 14px;
    padding: 16px;
    border-radius: 18px;
    background: var(--tint);
}
.lp-step__demo--site {
    position: relative;
    align-items: flex-start;
    overflow: hidden;
    padding-top: 22px;
}
.lp-step__live {
    position: absolute;
    left: 16px;
    bottom: 16px;
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 8px 12px;
    border-radius: 12px;
    background: #fff;
    box-shadow:
        0 0 0 1px #e2e8f0,
        0 12px 24px -14px rgba(15, 23, 42, 0.4);
    font: 600 13px/1.2 var(--f);
}
.lp-step__live i {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #16a34a;
    box-shadow: 0 0 0 4px rgba(22, 163, 74, 0.18);
}
.lp-step__n {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    display: grid;
    place-items: center;
    background: var(--blue);
    color: var(--yellow);
    font: 700 15px/1 var(--fp);
    margin-left: 10px;
}
.lp-step .lp-h3,
.lp-step .lp-p {
    padding: 0 10px;
}

/* website rail */
.lp-arrows {
    display: flex;
    gap: 8px;
    flex-shrink: 0;
}
.lp-arrows button {
    width: 48px;
    height: 48px;
    border: 0;
    border-radius: 50%;
    display: grid;
    place-items: center;
    background: #fff;
    box-shadow: inset 0 0 0 1px #cbd5e1;
    color: var(--ink);
    cursor: pointer;
}
.lp-arrows button:hover {
    box-shadow: inset 0 0 0 1px var(--ink);
}
.lp-arrows svg {
    width: 20px;
    height: 20px;
    fill: none;
    stroke: currentColor;
    stroke-width: 2;
    stroke-linecap: round;
    stroke-linejoin: round;
}
.lp-rail {
    display: flex;
    gap: 28px;
    overflow-x: auto;
    scroll-snap-type: x mandatory;
    padding: 12px max(24px, calc((100vw - 1152px) / 2)) 24px;
    scroll-padding: 0 max(24px, calc((100vw - 1152px) / 2));
    scrollbar-width: none;
}
.lp-rail::-webkit-scrollbar {
    display: none;
}
.lp-tpl {
    flex: 0 0 auto;
    scroll-snap-align: start;
    display: flex;
    flex-direction: column;
    gap: 6px;
    padding: 8px;
    text-decoration: none;
    color: inherit;
}
.lp-tpl__name {
    margin-top: 14px;
    font: 600 16px/1.3 var(--f);
}
.lp-tpl__open {
    font: 600 14px/1.3 var(--f);
    color: var(--blue);
}
.lp-tpl:hover .lp-tpl__open {
    text-decoration: underline;
    text-underline-offset: 3px;
}

/* plans */
.lp-plans {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 20px;
    max-width: 1100px;
    margin: 0 auto;
}
/* The landing shows the three cheapest plans: three across, or one column; never 2 + 1. */
@media (max-width: 899px) {
    .lp-plans {
        grid-template-columns: 1fr;
        max-width: 480px;
    }
}
.pl-card {
    display: flex;
    flex-direction: column;
    gap: 10px;
    padding: 28px;
    border-radius: 24px;
    background: #fff;
    box-shadow: 0 0 0 1px #e2e8f0;
}
.pl-card__name {
    margin: 0;
    font: 650 18px/1.3 var(--f);
}
.pl-card__price {
    margin: 0;
    display: flex;
    align-items: baseline;
    gap: 6px;
}
.pl-card__price b {
    font: 700 44px/1 var(--fp);
    letter-spacing: -0.03em;
}
.pl-card__price span {
    color: #64748b;
    font-size: 15px;
}
.pl-card__cr {
    margin: 0;
    font: 600 14px/1.3 var(--f);
    color: #8a5300;
}
.pl-card__blurb {
    font-size: 14.5px;
}
.pl-card__list {
    list-style: none;
    margin: 6px 0 10px;
    padding: 0;
    display: flex;
    flex-direction: column;
    gap: 10px;
    font-size: 14.5px;
    color: #334155;
}
.pl-card__list li {
    display: flex;
    gap: 9px;
    align-items: flex-start;
}
.pl-card .lp-btn {
    margin-top: auto;
    height: 48px;
}
.lp-center {
    margin: 30px 0 0;
    text-align: center;
}

/* faq */
.lp-faq {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1.6fr);
    gap: 48px;
    align-items: start;
}
.lp-q {
    border-bottom: 1px solid #e2e8f0;
}
.lp-q:first-child {
    border-top: 1px solid #e2e8f0;
}
.lp-q summary {
    cursor: pointer;
    list-style: none;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 16px;
    min-height: 64px;
    padding: 14px 0;
    font: 600 17.5px/1.4 var(--f);
}
.lp-q summary::-webkit-details-marker {
    display: none;
}
.lp-q summary::after {
    content: '';
    flex: 0 0 28px;
    height: 28px;
    border-radius: 50%;
    background:
        linear-gradient(var(--ink), var(--ink)) center / 12px 2px no-repeat,
        linear-gradient(var(--ink), var(--ink)) center / 2px 12px no-repeat,
        #eef2f7;
    transition: transform 0.25s var(--ease);
}
.lp-q[open] summary::after {
    background:
        linear-gradient(var(--ink), var(--ink)) center / 12px 2px no-repeat,
        #eef2f7;
}
.lp-q summary:focus-visible {
    outline: 2px solid var(--blue);
    outline-offset: 2px;
}
.lp-q .lp-p {
    padding: 0 40px 22px 0;
}

/* final */
.lp-final {
    padding: 24px 0 96px;
}
.lp-final__box {
    position: relative;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
    padding: 84px 32px;
    border-radius: 32px;
    background:
        radial-gradient(60% 80% at 50% 120%, rgba(242, 160, 7, 0.35), transparent 70%),
        radial-gradient(50% 60% at 0% 0%, rgba(59, 130, 246, 0.3), transparent 70%),
        linear-gradient(160deg, #1d3a8a, #0f172a 70%);
}
.lp-final__box .lp-h2 {
    color: var(--yellow);
    font-size: clamp(34px, 5vw, 60px);
}
.lp-cta.center {
    margin-top: 30px;
}
.lp-final .lp-small {
    color: #94a3b8;
}

@media (max-width: 1199px) {
    .bt__phones > :last-child {
        display: none;
    }
}
/* tablet */
@media (max-width: 1023px) {
    .lp-sec {
        padding: 80px 0;
    }
    .lp-facts__row {
        grid-template-columns: repeat(2, 1fr);
        row-gap: 28px;
    }
    .lp-fact:nth-child(3) {
        border-left: 0;
        padding-left: 0;
    }
    .lp-bento {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .bt--enq,
    .bt--site {
        grid-column: span 2;
    }
    .bt--posts {
        grid-column: span 1;
        grid-row: span 2;
    }
    .bt--rev,
    .bt--wish {
        grid-column: span 1;
    }
    .bt--enq {
        flex-direction: column;
        align-items: stretch;
    }
    .bt--site {
        flex-direction: column;
        align-items: stretch;
    }
    .bt__phones {
        margin-bottom: -170px;
    }
    .lp-steps {
        grid-template-columns: minmax(0, 1fr);
        max-width: 560px;
        margin: 0 auto;
    }
    .lp-faq {
        grid-template-columns: minmax(0, 1fr);
        gap: 24px;
    }
}
/* phones */
@media (max-width: 767px) {
    .lp-in {
        padding: 0 18px;
    }
    .lp-sec {
        padding: 64px 0;
    }
    .lp-hero {
        padding: 32px 0 12px;
    }
    .lp-hero__copy {
        gap: 18px;
        margin-bottom: 32px;
    }
    .lp-lead {
        font-size: 17px;
    }
    .lp-cta {
        width: 100%;
    }
    .lp-cta .lp-btn {
        flex: 1 1 100%;
    }
    .lp-checks {
        flex-direction: column;
        align-items: flex-start;
        align-self: stretch;
        padding-left: 4px;
    }
    .lp-facts {
        padding-top: 40px;
    }
    .lp-fact {
        padding: 4px 14px;
    }
    .lp-fact:nth-child(odd) {
        border-left: 0;
        padding-left: 0;
    }
    .lp-fact b {
        font-size: 40px;
    }
    .lp-fact span {
        font-size: 14px;
    }
    .lp-head {
        margin-bottom: 32px;
        align-items: flex-start;
        text-align: left;
    }
    .lp-head .lp-sub {
        margin-left: 0;
    }
    .lp-head--row {
        flex-direction: column;
        align-items: flex-start;
    }
    .lp-bento {
        grid-template-columns: minmax(0, 1fr);
        gap: 16px;
    }
    .bt,
    .bt--enq,
    .bt--site,
    .bt--posts,
    .bt--rev,
    .bt--wish {
        grid-column: auto;
        grid-row: auto;
        padding: 22px 18px;
        border-radius: 22px;
    }
    .bt__phones {
        gap: 14px;
        margin-bottom: -190px;
    }
    .bt__phones > :first-child,
    .bt__phones > :last-child {
        display: none;
    }
    .bt__phones .mid {
        transform: none;
    }
    .lp-step__demo {
        height: auto;
        min-height: 300px;
    }
    .lp-rail {
        gap: 16px;
        padding: 8px 18px 20px;
        scroll-padding: 0 18px;
    }
    .lp-final {
        padding: 8px 0 64px;
    }
    .lp-final__box {
        padding: 56px 22px;
        border-radius: 26px;
    }
}
</style>
