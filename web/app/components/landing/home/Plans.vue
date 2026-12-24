<script setup lang="ts">
// Plans straight from GET packages (cheapest first), then the questions owners ask most. On a phone the
// four shops stand in one street, side by side; tap one and its plan is written underneath.
type Pkg = { id: string; name: string; price_paise: number; credits: number; blurb?: string; features?: string[] };
const props = defineProps<{ plans: Pkg[]; ctaTo: string }>();
const { t } = useI18n();
const auth = useAuth();

const firstPaid = computed(() => props.plans.find((p) => p.price_paise > 0) ?? null);
const label = (p: Pkg) => (auth.signedIn ? t('public.cta.dashboard') : p.price_paise ? t('public.cta.getStarted') : t('public.cta.startFree'));
const FAQS = [
    { q: 'public.landing.faq.guarantee.q', a: 'public.landing.faq.guarantee.a' },
    { q: 'public.landing.faq.busy.q', a: 'public.landing.faq.busy.a' },
    { q: 'public.landing.faq.languages.q', a: 'public.landing.faq.languages.a' },
    { q: 'public.home.faq.whatsapp.q', a: 'public.home.faq.whatsapp.a' },
    { q: 'public.home.faq.website.q', a: 'public.home.faq.website.a' },
];
const pick = ref(0);
const CHECK = 'M5 12.5l4.5 4.5L19 7.5';
</script>

<template>
    <section id="pricing" class="dkpl">
        <div class="dk-in">
            <header class="dkpl__head">
                <h2 class="dk-h2">{{ t('public.landing.price.title') }}</h2>
                <p class="dk-lead">
                    {{ firstPaid ? t('public.perDay', { n: Math.ceil(firstPaid.price_paise / 100 / 30) }) + '. ' : '' }}{{ t('public.landing.price.sub') }}
                </p>
            </header>

            <div v-if="props.plans.length" class="dkpl__street" role="group" :aria-label="t('public.landing.price.title')">
                <button v-for="(p, i) in props.plans.slice(0, 4)" :key="p.id" type="button" :class="{ on: pick === i }" :aria-pressed="pick === i" @click="pick = i">
                    <LandingArtShop :n="i" /><b>{{ p.name }}</b><span>{{ p.price_paise ? inr(p.price_paise) : '₹0' }}</span>
                </button>
            </div>
            <div v-if="props.plans.length" class="dkpl__grid" :style="{ '--n': Math.min(props.plans.length, 4) }">
                <article v-for="(p, i) in props.plans.slice(0, 4)" :key="p.id" class="dkpl__plan" :class="{ sel: pick === i }">
                    <LandingArtShop class="dkpl__art" :n="i" />
                    <h3 class="dkpl__name">{{ p.name }}<span v-if="!p.price_paise">{{ t('public.home.plans.here') }}</span></h3>
                    <p class="dkpl__price">
                        <b>{{ p.price_paise ? inr(p.price_paise) : '₹0' }}</b>
                        <span>/ {{ t('public.landing.price.month') }}</span>
                    </p>
                    <p v-if="p.blurb" class="dkpl__blurb">{{ p.blurb }}</p>
                    <ul v-if="p.features?.length" class="dkpl__list">
                        <li v-for="(f, j) in p.features.slice(0, 5)" :key="j">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path :d="CHECK" /></svg>{{ f }}
                        </li>
                    </ul>
                    <NuxtLink class="dk-btn dkpl__btn" :class="p.price_paise ? 'paper' : 'mari'" :to="props.ctaTo">{{ label(p) }}</NuxtLink>
                </article>
            </div>
            <p v-else class="dkpl__empty">{{ t('public.plansEmptyHint') }}</p>
            <p class="dkpl__more"><NuxtLink to="/pricing">{{ t('public.landing.price.plans') }}</NuxtLink></p>

            <div id="faq" class="dkpl__faq">
                <div class="dkpl__ask">
                    <h2 class="dk-h2">{{ t('public.landing.faq.title') }}</h2>
                    <p>{{ t('public.home.footer.learn') }}: <NuxtLink to="/blog">{{ t('public.home.footer.guides') }}</NuxtLink></p>
                </div>
                <div>
                    <details v-for="(f, i) in FAQS" :key="f.q" class="dkpl__q" name="dkpl-faq" :open="i === 0">
                        <summary>{{ t(f.q) }}<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9.500l6 6 6-6" /></svg></summary>
                        <p>{{ t(f.a) }}</p>
                    </details>
                </div>
            </div>
        </div>
    </section>
</template>

<style scoped>
.dkpl {
    background: #fff;
    color: var(--ink);
    padding: 120px 0;
}
.dkpl__head {
    display: grid;
    grid-template-columns: minmax(0, 1.25fr) minmax(0, 1fr);
    align-items: end;
    gap: 20px 72px;
}
.dkpl__head .dk-h2 {
    max-width: 14ch;
}
.dkpl__head .dk-lead {
    max-width: 42ch;
    color: var(--ink-2);
}
.dkpl__street {
    display: none;
}
/* the four drawings stand on one ground line that runs through all the plans */
.dkpl__grid {
    display: grid;
    grid-template-columns: repeat(var(--n), minmax(0, 1fr));
    margin-top: 48px;
}
.dkpl__plan {
    display: flex;
    flex-direction: column;
    padding: 0 26px 0;
    border-right: 1px solid var(--p-line);
}
.dkpl__plan:first-child {
    padding-left: 0;
}
.dkpl__plan:last-child {
    padding-right: 0;
    border-right: 0;
}
.dkpl__art {
    display: block;
    width: calc(100% + 52px);
    height: 196px;
    margin: 0 -26px;
    border-bottom: 2px solid var(--ink);
}
.dkpl__plan:first-child .dkpl__art {
    width: calc(100% + 26px);
    margin-left: 0;
}
.dkpl__plan:last-child .dkpl__art {
    width: calc(100% + 26px);
    margin-right: 0;
}
.dkpl__name {
    display: flex;
    align-items: center;
    gap: 10px;
    margin: 28px 0 0;
    font: 600 18px/1.3 var(--f);
}
.dkpl__name span {
    padding: 5px 9px;
    border-radius: 7px;
    background: #fff0cc;
    color: #6b4300;
    font: 600 12.5px/1.1 var(--f);
}
.dkpl__price {
    margin: 12px 0 0;
    display: flex;
    align-items: baseline;
    gap: 6px;
}
.dkpl__price b {
    font: 650 52px/1 var(--fp);
    font-stretch: 88%;
    letter-spacing: -0.025em;
}
.dkpl__price span {
    font: 400 14.5px/1 var(--f);
    color: var(--ink-3);
}
.dkpl__blurb {
    margin: 12px 0 0;
    font: 400 15.5px/1.5 var(--f);
    color: var(--ink-2);
}
.dkpl__list {
    margin: 22px 0 28px;
    padding: 0;
    list-style: none;
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.dkpl__list li {
    display: flex;
    gap: 10px;
    font: 400 15px/1.45 var(--f);
    color: var(--ink-2);
}
.dkpl__list svg {
    flex: none;
    width: 17px;
    height: 17px;
    margin-top: 2.5px;
    fill: none;
    stroke: var(--ink);
    stroke-width: 2.4;
    stroke-linecap: round;
    stroke-linejoin: round;
}
.dkpl__btn {
    margin-top: auto;
    height: 50px;
    font-size: 15.5px;
}
.dkpl__empty {
    margin: 40px 0 0;
    color: var(--ink-3);
}
.dkpl__more {
    margin: 28px 0 0;
}
.dkpl__more a,
.dkpl__ask a {
    display: inline-block;
    padding: 6px 0;
    font: 600 15.5px/1.3 var(--f);
    color: var(--ink);
    text-decoration: underline;
    text-decoration-thickness: 1.5px;
    text-underline-offset: 4px;
}
.dkpl__more a:focus-visible,
.dkpl__ask a:focus-visible,
.dkpl__q summary:focus-visible {
    outline: 2px solid var(--ink);
    outline-offset: 3px;
    border-radius: 6px;
}

/* questions */
.dkpl__faq {
    display: grid;
    grid-template-columns: minmax(0, 0.8fr) minmax(0, 1.2fr);
    gap: 32px 72px;
    margin-top: 112px;
}
.dkpl__ask p {
    margin: 16px 0 0;
    font: 400 15.5px/1.5 var(--f);
    color: var(--ink-3);
}
.dkpl__faq > div:last-child {
    display: grid;
    gap: 10px;
    align-content: start;
}
.dkpl__q {
    border-radius: 14px;
    background: var(--paper);
    transition:
        background 0.2s,
        box-shadow 0.2s;
}
.dkpl__q[open] {
    background: #fff;
    box-shadow:
        0 0 0 1px var(--p-line),
        0 26px 36px -30px rgba(13, 19, 51, 0.45);
}
.dkpl__q summary {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    padding: 20px 20px 20px 24px;
    font: 600 17px/1.4 var(--f);
    list-style: none;
    cursor: pointer;
}
.dkpl__q summary::-webkit-details-marker {
    display: none;
}
.dkpl__q summary svg {
    flex: none;
    width: 22px;
    fill: none;
    stroke: var(--ink);
    stroke-width: 2.2;
    stroke-linecap: round;
    stroke-linejoin: round;
    transition: transform 0.3s var(--ease);
}
.dkpl__q[open] summary svg {
    transform: rotate(180deg);
}
.dkpl__q p {
    margin: -4px 0 0;
    padding: 0 64px 24px 24px;
    font: 400 16px/1.6 var(--f);
    color: var(--ink-2);
}

@media (min-width: 600px) and (max-width: 1099px) {
    .dkpl__grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        row-gap: 48px;
    }
    .dkpl__plan:nth-child(odd) {
        padding-left: 0;
        padding-right: 26px;
        border-right: 1px solid var(--p-line);
    }
    .dkpl__plan:nth-child(even) {
        padding-left: 26px;
        padding-right: 0;
        border-right: 0;
    }
    .dkpl__plan:nth-child(odd) .dkpl__art {
        width: calc(100% + 26px);
        margin: 0 -26px 0 0;
    }
    .dkpl__plan:nth-child(even) .dkpl__art {
        width: calc(100% + 26px);
        margin: 0 0 0 -26px;
    }
}
@media (max-width: 899px) {
    .dkpl {
        padding: 76px 0;
    }
    .dkpl__head,
    .dkpl__faq {
        grid-template-columns: minmax(0, 1fr);
    }
    .dkpl__faq {
        margin-top: 80px;
    }
}
@media (max-width: 599px) {
    /* the whole street in one look: four shops on one ground line, the picked plan below it */
    .dkpl__street {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        margin: 30px calc(var(--gut) * -1) 0;
        padding: 0 8px;
        background: linear-gradient(var(--ink), var(--ink)) 0 86px / 100% 2px no-repeat;
    }
    .dkpl__street button {
        position: relative;
        display: grid;
        justify-items: center;
        gap: 3px;
        padding: 0 2px 13px;
        border: 0;
        background: none;
        color: var(--ink-3);
        cursor: pointer;
    }
    .dkpl__street :deep(.lsh) {
        width: 100%;
        height: 87px;
        margin-bottom: 11px;
        opacity: 0.38;
        transform: scale(0.86);
        transform-origin: 50% 100%;
        stroke-width: 3;
        transition:
            opacity 0.25s,
            transform 0.35s var(--ease);
    }
    .dkpl__street b {
        font: 600 14px/1.2 var(--f);
    }
    .dkpl__street span {
        font: 400 14px/1.2 var(--f);
    }
    .dkpl__street .on {
        color: var(--ink);
    }
    .dkpl__street .on :deep(.lsh) {
        opacity: 1;
        transform: none;
    }
    /* the marigold mark that points from the shop to its plan */
    .dkpl__street .on::after {
        content: '';
        position: absolute;
        left: 18%;
        right: 18%;
        bottom: 0;
        height: 4px;
        border-radius: 4px 4px 0 0;
        background: var(--mari);
    }
    .dkpl__street button:focus-visible {
        outline: 2px solid var(--ink);
        outline-offset: -2px;
        border-radius: 8px;
    }
    .dkpl__grid {
        display: block;
        margin: 0;
        padding-top: 24px;
        border-top: 1px solid var(--p-line);
    }
    .dkpl__plan.dkpl__plan {
        display: none;
        padding: 0;
        border: 0;
    }
    .dkpl__plan.dkpl__plan.sel {
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto;
        align-items: baseline;
        animation: dkpl-in 0.35s var(--ease);
    }
    @keyframes dkpl-in {
        from {
            opacity: 0;
            transform: translateY(8px);
        }
    }
    .dkpl__plan .dkpl__art {
        display: none;
    }
    .dkpl__name {
        margin: 0;
        font-size: 20px;
    }
    .dkpl__price {
        margin: 0;
    }
    .dkpl__price b {
        font-size: 40px;
    }
    .dkpl__blurb,
    .dkpl__list,
    .dkpl__btn {
        grid-column: 1 / -1;
    }
    .dkpl__blurb {
        margin: 2px 0 0;
    }
    .dkpl__list {
        margin: 16px 0 20px;
        gap: 9px;
    }
    .dkpl__btn {
        width: 100%;
        height: 52px;
    }
    .dkpl__more {
        margin-top: 14px;
        text-align: center;
    }
    .dkpl__q summary {
        padding: 17px 16px 17px 18px;
        font-size: 16px;
    }
    .dkpl__q p {
        padding: 0 22px 20px 18px;
    }
}
</style>
