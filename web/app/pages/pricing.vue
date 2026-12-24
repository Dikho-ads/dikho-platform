<script setup lang="ts">
// Public pricing. Plans from GET packages; the signed-in owner's current plan is highlighted and
// changes go through Settings → Billing (POST billing/package lives there).
type Pkg = { id: string; name: string; price_paise: number; credits: number; blurb: string; features: string[] };

const { t, locale } = useI18n();
useHead(() => ({ title: t('public.nav.pricing'), titleTemplate: 'Dikho · %s' }));
const deva = computed(() => locale.value === 'hi' || locale.value === 'mr');

const auth = useAuth();
const { data: packages, pending, error, refresh } = useApiData<Pkg[]>('packages', 'packages');
const list = computed(() => packages.value ?? []);

const currentId = computed(() => auth.account?.package?.id ?? auth.shop?.package_id ?? null);
const isCurrent = (p: Pkg) => auth.signedIn && p.id === currentId.value;
const ctaTo = computed(() => (auth.signedIn ? (auth.setupDone ? '/app/settings?tab=billing' : '/setup') : '/signup'));
const ctaLabel = (p: Pkg) => {
    if (!auth.signedIn) return p.price_paise ? t('public.cta.getStarted') : t('public.cta.startFree');
    if (!auth.setupDone) return t('public.pricing.pickInSetup');
    return isCurrent(p) ? t('public.pricing.yourPlan') : t('public.pricing.chooseInSettings');
};

const firstPaid = computed(() => list.value.filter((p) => p.price_paise > 0).sort((a, b) => a.price_paise - b.price_paise)[0] ?? null);
const perDay = computed(() => (firstPaid.value ? Math.ceil(firstPaid.value.price_paise / 100 / 30) : null));

// What credits buy (App\\Services\\Playbooks::FORMATS and CreditService::MESSAGE_CREDITS).
const credits = computed(() => [
    { t: t('public.format.carousel'), n: 5 },
    { t: t('public.format.print'), n: 4 },
    { t: t('public.format.offer'), n: 3 },
    { t: t('public.format.postStatus'), n: 2 },
    { t: t('public.format.waMessage'), n: 1 },
    { t: t('public.format.sms'), n: 1 },
]);
const maxCost = 5;
// 10 posts, plus one WhatsApp offer sent to 50 customers.
const example = 10 * 2 + 50 * 1;
</script>

<template>
    <div class="pr" :class="{ deva }">
        <LandingHomeNav />

        <main>
            <section class="pr-in pr-top">
                <h1 class="pr-h1">{{ perDay ? t('public.perDay', { n: perDay }) : t('public.simplePlans') }}</h1>
                <p class="pr-lead">{{ t('public.pricing.sub') }}</p>
            </section>

            <section class="pr-in pr-plans">
                <LoadState :pending="pending" :error="error" :empty="!list.length" :rows="4" :empty-text="t('public.plansEmpty')" :empty-hint="t('public.plansEmptyHint')" @retry="refresh">
                    <div class="pr-grid">
                        <article v-for="p in list" :key="p.id" class="pl-card" :class="{ 'is-current': isCurrent(p) }">
                            <div class="pl-card__top">
                                <h2 class="pl-card__name">{{ p.name }}</h2>
                                <span v-if="isCurrent(p)" class="pl-card__now">{{ t('public.pricing.current') }}</span>
                            </div>
                            <p class="pl-card__price"><b>{{ p.price_paise ? inr(p.price_paise) : '₹0' }}</b><span>/ {{ t('public.landing.price.month') }}</span></p>
                            <p class="pl-card__cr">{{ t('public.landing.price.credits', { n: num(p.credits) }) }}</p>
                            <p v-if="p.blurb" class="pl-card__blurb">{{ p.blurb }}</p>
                            <ul v-if="p.features?.length" class="pl-card__list">
                                <li v-for="(f, i) in p.features" :key="i">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5" /></svg>{{ f }}
                                </li>
                            </ul>
                            <NuxtLink class="pr-btn" :class="isCurrent(p) ? 'ghost' : p.price_paise ? 'primary' : 'ghost'" :to="ctaTo">{{ ctaLabel(p) }}</NuxtLink>
                        </article>
                    </div>
                </LoadState>
            </section>

            <section class="pr-credits">
                <div class="pr-in pr-credits__in">
                    <div class="pr-credits__copy">
                        <h2 class="pr-h2">{{ t('public.pricing.costTitle') }}</h2>
                        <p class="pr-p">{{ t('public.pricing.costBody') }}</p>
                    </div>
                    <div class="pr-costs">
                        <h3 class="pr-costs__title">{{ t('public.pricing.creditCosts') }}</h3>
                        <ul class="pr-costs__list">
                            <li v-for="c in credits" :key="c.t" class="pr-cost">
                                <span class="pr-cost__name">{{ c.t }}</span>
                                <span class="pr-cost__bar" aria-hidden="true"><i :style="{ width: (c.n / maxCost) * 100 + '%' }"></i></span>
                                <span class="pr-cost__n">{{ t('public.cr', { n: c.n }) }}</span>
                            </li>
                        </ul>
                        <p class="pr-costs__sum">
                            <span>{{ t('public.pricing.example') }}</span><b>{{ t('public.cr', { n: example }) }}</b>
                        </p>
                    </div>
                </div>
            </section>

            <LandingCtaBand class="pr-cta" :title="t('public.landing.final.title')" :sub="t('public.landing.final.sub')" secondary-to="/" :secondary-label="t('public.pricing.backHome')" />
        </main>

        <LandingHomeFoot />
    </div>
</template>

<style scoped>
.pr {
    min-height: 100vh;
    background: #fff;
    color: var(--ink);
    font: 400 16px/1.6 var(--f);
    overflow-x: clip;
    -webkit-font-smoothing: antialiased;
}
.pr-in {
    max-width: 1200px;
    margin-inline: auto;
    padding-inline: 24px;
}
.pr-top {
    padding-top: 80px;
    padding-bottom: 48px;
    text-align: center;
    display: flex;
    flex-direction: column;
    align-items: center;
}
.pr-h1 {
    margin: 0;
    font: 700 clamp(40px, 6vw, 72px)/1.04 var(--fp);
    font-stretch: 98%;
    letter-spacing: -0.022em;
    text-wrap: balance;
}
.pr-lead {
    margin: 20px 0 0;
    max-width: 640px;
    font-size: 18.5px;
    line-height: 1.6;
    color: #475569;
    text-wrap: pretty;
}
.deva .pr-h1 {
    line-height: 1.2;
    font-stretch: 100%;
    letter-spacing: -0.01em;
}

/* plans */
.pr-plans {
    padding-bottom: 96px;
}
/* Four plans: four across on wide screens, two on tablets, one on phones, never 3 + 1. */
.pr-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 20px;
    max-width: 1100px;
    margin: 0 auto;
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
.pl-card.is-current {
    box-shadow:
        0 0 0 2px #f2a007,
        0 18px 40px -24px rgba(242, 160, 7, 0.6);
}
.pl-card__top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
}
.pl-card__name {
    margin: 0;
    font: 650 18px/1.3 var(--f);
}
.pl-card__now {
    padding: 4px 10px;
    border-radius: 999px;
    background: #fef3dc;
    color: #8a5300;
    font: 600 12.5px/1 var(--f);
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
    margin: 0;
    color: #475569;
    font-size: 14.5px;
    line-height: 1.6;
}
.pl-card__list {
    list-style: none;
    margin: 6px 0 12px;
    padding: 0;
    display: flex;
    flex-direction: column;
    gap: 10px;
    font-size: 14.5px;
    line-height: 1.45;
    color: #334155;
}
.pl-card__list li {
    display: flex;
    gap: 9px;
    align-items: flex-start;
}
.pl-card__list svg {
    flex: 0 0 18px;
    width: 18px;
    height: 18px;
    margin-top: 1px;
    padding: 3px;
    border-radius: 50%;
    background: #dcfce7;
    stroke: #15803d;
    stroke-width: 3;
    fill: none;
    stroke-linecap: round;
    stroke-linejoin: round;
}
.pr-btn {
    margin-top: auto;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    height: 48px;
    padding: 0 22px;
    border-radius: 14px;
    font: 600 15.5px/1 var(--f);
    text-decoration: none;
    transition:
        background 0.2s,
        box-shadow 0.2s;
}
.pr-btn.primary {
    background: var(--ink);
    color: #fff;
    box-shadow: 0 10px 24px -12px rgba(15, 23, 42, 0.6);
}
.pr-btn.primary:hover {
    background: #1d3a8a;
}
.pr-btn.ghost {
    background: #fff;
    color: var(--ink);
    box-shadow: inset 0 0 0 1px #cbd5e1;
}
.pr-btn.ghost:hover {
    box-shadow: inset 0 0 0 1px var(--ink);
}
.pr-btn:focus-visible {
    outline: 3px solid #1d3a8a;
    outline-offset: 3px;
}

/* what credits buy */
.pr-credits {
    padding: 96px 0;
    background: #f6f8fc;
}
.pr-credits__in {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1.1fr);
    gap: 64px;
    align-items: center;
}
.pr-h2 {
    margin: 0;
    font: 700 clamp(30px, 3.6vw, 44px)/1.1 var(--fp);
    font-stretch: 98%;
    letter-spacing: -0.018em;
    text-wrap: balance;
}
.deva .pr-h2 {
    line-height: 1.25;
    font-stretch: 100%;
}
.pr-p {
    margin: 18px 0 0;
    max-width: 480px;
    color: #475569;
    font-size: 17px;
    line-height: 1.65;
}
.pr-costs {
    padding: 28px;
    border-radius: 24px;
    background: #fff;
    box-shadow:
        0 0 0 1px #e2e8f0,
        0 24px 48px -32px rgba(15, 23, 42, 0.35);
}
.pr-costs__title {
    margin: 0 0 14px;
    font: 650 16px/1.3 var(--f);
}
.pr-costs__list {
    list-style: none;
    margin: 0;
    padding: 0;
}
.pr-cost {
    display: grid;
    grid-template-columns: minmax(0, 1.2fr) minmax(0, 1fr) auto;
    align-items: center;
    gap: 16px;
    padding: 11px 0;
    border-top: 1px solid #f1f5f9;
    font-size: 15px;
}
.pr-cost:first-child {
    border-top: 0;
}
.pr-cost__bar {
    height: 8px;
    border-radius: 999px;
    background: #f1f5f9;
    overflow: hidden;
}
.pr-cost__bar i {
    display: block;
    height: 100%;
    min-width: 8px;
    border-radius: 999px;
    background: #f2a007;
}
.pr-cost__n {
    min-width: 52px;
    text-align: right;
    white-space: nowrap;
    font-weight: 600;
    font-variant-numeric: tabular-nums;
}
.pr-costs__sum {
    margin: 14px 0 0;
    padding: 14px 16px;
    display: flex;
    justify-content: space-between;
    gap: 12px;
    border-radius: 14px;
    background: #fef3dc;
    color: #5c3800;
    font-size: 15px;
}
.pr-costs__sum b {
    font-variant-numeric: tabular-nums;
    white-space: nowrap;
}

.pr-cta {
    margin-block: 96px;
}

@media (max-width: 1099px) {
    .pr-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        max-width: 760px;
    }
}
@media (max-width: 899px) {
    .pr-credits__in {
        grid-template-columns: 1fr;
        gap: 36px;
    }
}
@media (max-width: 599px) {
    .pr-in {
        padding-inline: 14px;
    }
    .pr-grid {
        grid-template-columns: 1fr;
    }
    .pr-top {
        padding-top: 48px;
        padding-bottom: 32px;
    }
    .pr-lead {
        font-size: 17px;
    }
    .pr-plans {
        padding-bottom: 64px;
    }
    .pr-credits {
        padding: 64px 0;
    }
    .pr-costs {
        padding: 20px;
    }
    .pr-cost {
        grid-template-columns: minmax(0, 1fr) 56px auto;
        gap: 12px;
    }
    .pr-cta {
        margin-block: 64px;
    }
}
</style>
