<script setup lang="ts">
// Plans straight from GET packages (cheapest first), then the questions owners ask most.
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

            <div v-if="props.plans.length" class="dkpl__grid" :style="{ '--n': Math.min(props.plans.length, 4) }">
                <article v-for="(p, i) in props.plans.slice(0, 4)" :key="p.id" class="dkpl__plan" :class="[`p${i}`, { free: !p.price_paise }]">
                    <!-- one street, drawn as an elevation: a cart, a kiosk, a shop, a shop with an upstairs -->
                    <svg class="dkpl__art" viewBox="0 0 240 172" preserveAspectRatio="xMidYMax meet" aria-hidden="true">
                        <g v-if="i === 0">
                            <path d="M120 106V40" /><path class="m" d="M60 46c6-24 32-36 60-36s54 12 60 36z" /><path class="t" d="M120 10v36M90 46c2-18 12-30 30-36M150 46c-2-18-12-30-30-36" />
                            <path class="w" d="M54 106h132l-5 24H59z" /><path d="M186 111l26-8" /><path class="p" d="M66 90h30v16H66zM105 90h30v16h-30zM144 90h30v16h-30z" />
                            <circle class="w" cx="84" cy="150" r="20" /><circle class="w" cx="156" cy="150" r="20" /><path class="t" d="M84 130v40M64 150h40M69.900 135.900l28.200 28.200M98.100 135.900l-28.200 28.200M156 130v40M136 150h40M141.900 135.900l28.200 28.200M170.100 135.900l-28.200 28.200" /><circle class="k" cx="84" cy="150" r="3" /><circle class="k" cx="156" cy="150" r="3" />
                        </g>
                        <g v-else-if="i === 1">
                            <path class="w" d="M66 58h108v113H66z" /><path class="p" d="M76 74h88v38H76z" /><path class="t" d="M76 93h88M90 93V80h9v13M104 93V84h9v9M118 93V78h9v15M132 93V84h9v9M84 112v-10h12v10M108 112v-12h12v12M132 112v-9h12v9" />
                            <path class="w" d="M58 112h124v9H58z" /><path class="t" d="M76 131h40v30H76zM124 131h40v30h-40z" />
                            <path class="m" d="M54 62l12-28h108l12 28z" /><path class="t" d="M80.400 62l6-28M106.800 62l2-28M133.200 62l-2-28M159.600 62l-6-28" /><path class="w" d="M54 62h132v8H54z" />
                        </g>
                        <g v-else-if="i === 2">
                            <path class="w" d="M38 32h164v139H38z" /><path class="w" d="M31 23h178v9H31z" /><path class="k" d="M50 43h140v26H50z" /><path class="n" d="M88 56h64" />
                            <path class="p" d="M52 100h84v56H52z" /><path class="t" d="M80 100v56M108 100v56M52 134h84M58 134v-13h9v13M86 134v-17h9v17M114 134v-13h9v13" />
                            <path class="w" d="M150 100h38v71h-38z" /><path class="p" d="M156 107h26v40h-26z" /><circle class="k" cx="181" cy="154" r="2" />
                            <path class="m" d="M42 94l8-17h140l8 17z" /><path class="t" d="M74 94l3-17M106 94l1-17M138 94l-2-17M170 94l-4-17" />
                        </g>
                        <g v-else>
                            <path class="w" d="M26 11h188v160H26z" /><path class="w" d="M19 3h202v8H19z" /><g v-for="wx in [40, 100, 160]" :key="wx"><path class="p" :d="`M${wx} 22h40v32H${wx}z`" /><path class="t" :d="`M${wx + 20} 22v32M${wx} 38h40`" /></g>
                            <path class="w" d="M19 64h202v8H19z" /><path class="k" d="M38 80h164v22H38z" /><path class="n" d="M84 91h72" />
                            <path class="p" d="M38 112h52v46H38zM150 112h52v46h-52z" /><path class="t" d="M64 112v46M176 112v46M38 142h52M150 142h52" />
                            <path class="w" d="M102 116h36v55h-36z" /><path class="p" d="M106 121h12v42h-12zM122 121h12v42h-12z" /><path class="t" d="M120 116v55" /><path class="m" d="M96 108h48v8H96z" />
                        </g>
                    </svg>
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

            <div class="dkpl__faq">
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
    fill: none;
    stroke: var(--ink);
    stroke-width: 2;
    stroke-linecap: round;
    stroke-linejoin: round;
}
.dkpl__plan:first-child .dkpl__art {
    width: calc(100% + 26px);
    margin-left: 0;
}
.dkpl__plan:last-child .dkpl__art {
    width: calc(100% + 26px);
    margin-right: 0;
}
.dkpl__art .w {
    fill: #fff;
}
.dkpl__art .p {
    fill: #e8edf9;
}
.dkpl__art .m {
    fill: var(--mari);
}
.dkpl__art .k {
    fill: var(--ink);
}
.dkpl__art .t {
    stroke-width: 1.2;
}
.dkpl__art .n {
    stroke: var(--mari);
    stroke-width: 5;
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

@media (max-width: 1099px) {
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
    /* a swipe row along the same ground line, the next plan peeking in */
    .dkpl__grid {
        display: flex;
        margin: 26px calc(var(--gut) * -1) 0;
        padding: 0 0 6px;
        overflow-x: auto;
        scroll-snap-type: x mandatory;
        scrollbar-width: none;
    }
    .dkpl__grid::-webkit-scrollbar {
        display: none;
    }
    .dkpl__plan.dkpl__plan {
        flex: 0 0 min(306px, 82vw);
        padding: 0 20px;
        border-right: 1px solid var(--p-line);
        scroll-snap-align: start;
    }
    .dkpl__plan.dkpl__plan .dkpl__art {
        width: calc(100% + 41px);
        height: 178px;
        margin: 0 -21px 0 -20px;
    }
    .dkpl__plan:last-child {
        border-right: 0;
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
