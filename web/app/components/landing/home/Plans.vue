<script setup lang="ts">
// Plans straight from GET packages (cheapest first): four shops on one ground line, each bigger than the last. On a phone the
// shops stand in one street; tap one, or swipe the plan, and it is written underneath, starting with the first paid plan.
type Pkg = { id: string; name: string; price_paise: number; credits: number; blurb?: string; features?: string[] };
const props = defineProps<{ plans: Pkg[]; ctaTo: string }>();
const { t } = useI18n();
const auth = useAuth();

const list = computed(() => props.plans.slice(0, 4));
const best = computed(() => Math.max(0, list.value.findIndex((p) => p.price_paise > 0)));
const firstPaid = computed(() => list.value[best.value] ?? null);
const perDay = (p: Pkg) => Math.ceil(p.price_paise / 100 / 30);
const label = (p: Pkg) => (auth.signedIn ? t('public.cta.dashboard') : p.price_paise ? t('public.cta.getStarted') : t('public.cta.startFree'));
/** The credits have a line of their own, so the feature that repeats their number is left out. */
const features = (p: Pkg) => (p.features ?? []).filter((f) => !p.credits || !f.includes(num(p.credits))).slice(0, 5);

const picked = ref<number | null>(null);
const pick = computed(() => picked.value ?? best.value);
let startX = 0;
let startY = 0;
function touchStart(e: TouchEvent) {
    startX = e.touches[0]!.clientX;
    startY = e.touches[0]!.clientY;
}
function touchEnd(e: TouchEvent) {
    const x = e.changedTouches[0]!.clientX - startX;
    const y = e.changedTouches[0]!.clientY - startY;
    if (Math.abs(x) < 48 || Math.abs(x) < Math.abs(y) * 1.4) return;
    picked.value = Math.min(list.value.length - 1, Math.max(0, pick.value + (x < 0 ? 1 : -1)));
}

/** Credits for one post, as on the pricing page. */
const POST = 2;
const CHECK = 'M5 12.5l4.5 4.5L19 7.5';
</script>

<template>
    <section id="pricing" class="dkpl">
        <div class="dk-in">
            <header class="dkpl__head">
                <h2 class="dk-h2">{{ t('public.landing.price.title') }}</h2>
                <p class="dk-lead">
                    {{ firstPaid?.price_paise ? t('public.perDay', { n: perDay(firstPaid) }) + '. ' : '' }}{{ t('public.landing.price.sub') }}
                </p>
            </header>

            <template v-if="list.length">
                <div class="dkpl__street" role="group" :aria-label="t('public.landing.price.title')">
                    <button v-for="(p, i) in list" :key="p.id" type="button" :class="{ on: pick === i }" :aria-pressed="pick === i" @click="picked = i">
                        <LandingArtShop :n="i" /><b>{{ p.name }}</b><span>{{ p.price_paise ? inr(p.price_paise) : '₹0' }}</span>
                    </button>
                </div>
                <div class="dkpl__grid" :style="{ '--n': list.length, '--at': pick }" @touchstart.passive="touchStart" @touchend.passive="touchEnd">
                    <article v-for="(p, i) in list" :key="p.id" class="dkpl__plan" :class="{ sel: pick === i, best: i === best && p.price_paise }">
                        <LandingArtShop class="dkpl__art" :n="i" />
                        <h3 class="dkpl__name">{{ p.name }}<span v-if="i === best && p.price_paise">{{ t('public.home.plans.pick') }}</span></h3>
                        <p class="dkpl__price">
                            <b>{{ p.price_paise ? inr(p.price_paise) : '₹0' }}</b>
                            <span>/ {{ t('public.landing.price.month') }}<small v-if="p.price_paise">{{ t('public.home.plans.day', { n: num(perDay(p)) }) }}</small></span>
                        </p>
                        <p v-if="p.blurb" class="dkpl__blurb">{{ p.blurb }}</p>
                        <NuxtLink class="dk-btn dkpl__btn" :class="{ paper: !(i === best && p.price_paise) }" :to="props.ctaTo">{{ label(p) }}</NuxtLink>
                        <div class="dkpl__get">
                            <p v-if="p.credits" class="dkpl__cr"><b>{{ t('public.landing.price.credits', { n: num(p.credits) }) }}</b>{{ t('public.home.plans.posts', { n: num(Math.floor(p.credits / POST)) }) }}</p>
                            <ul v-if="features(p).length">
                                <li v-for="(f, j) in features(p)" :key="j">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path :d="CHECK" /></svg>{{ f }}
                                </li>
                            </ul>
                        </div>
                    </article>
                </div>

                <p class="dkpl__more"><NuxtLink to="/pricing">{{ t('public.landing.price.plans') }}</NuxtLink></p>
            </template>
            <p v-else class="dkpl__empty">{{ t('public.plansEmptyHint') }}</p>
        </div>
    </section>
</template>

<style scoped>
.dkpl {
    background: #fff;
    color: var(--ink);
    padding: 120px 0 64px;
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
/* the four drawings stand on one ground line that runs through all the plans; name, price, button and list line up
   across them (subgrid) */
.dkpl__grid {
    display: grid;
    grid-template-columns: repeat(var(--n), minmax(0, 1fr));
    grid-template-rows: repeat(6, auto);
    margin-top: 48px;
}
.dkpl__plan {
    position: relative;
    display: grid;
    grid-row: span 6;
    grid-template-rows: subgrid;
    align-content: start;
    padding: 0 26px 34px;
}
.dkpl__plan:first-child {
    padding-left: 0;
}
.dkpl__plan:last-child {
    padding-right: 0;
}
/* the line between two plans starts under the ground line, which stays whole */
.dkpl__plan:not(:last-child, .best, :has(+ .best))::after {
    content: '';
    position: absolute;
    right: 0;
    top: 216px;
    bottom: 34px;
    width: 1px;
    background: var(--p-line);
}
/* the plan we would pick: its shop has the lights on */
.dkpl__plan.best {
    background: linear-gradient(180deg, #d3defd, #e6ecfe 190px, #f1f4ff 190px, #f8faff);
    border-radius: 22px 22px 18px 18px;
}
.dkpl__art {
    display: block;
    width: calc(100% + 52px);
    height: 190px;
    margin: 0 -26px;
    border-bottom: 2px solid var(--ink);
    transition: transform 0.5s var(--ease);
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
    flex-wrap: wrap;
    align-items: center;
    gap: 8px 10px;
    margin: 26px 0 0;
    font: 600 19px/1.3 var(--f);
}
.dkpl__name span {
    padding: 5px 9px;
    border-radius: 7px;
    background: #2342cb;
    color: #fff;
    font: 600 12.5px/1.1 var(--f);
}
.dkpl__price {
    margin: 12px 0 0;
    display: flex;
    align-items: flex-end;
    gap: 9px;
}
.dkpl__price b {
    font: 650 54px/0.95 var(--fp);
    font-stretch: 88%;
    letter-spacing: -0.025em;
}
.dkpl__price span {
    font: 400 14.5px/1.3 var(--f);
    color: var(--ink-3);
}
.dkpl__price small {
    display: block;
    font: 600 14.5px/1.3 var(--f);
    color: var(--ink);
}
.dkpl__blurb {
    margin: 14px 0 0;
    font: 400 16px/1.5 var(--f);
    color: var(--ink-2);
    text-wrap: pretty;
}
.dkpl__btn {
    align-self: end;
    height: 50px;
    margin-top: 20px;
    font-size: 15.5px;
}
.best .dkpl__btn {
    background: #2342cb;
    color: #fff;
}
.best .dkpl__btn:hover {
    background: #1a34a8;
}
.dkpl__get {
    margin-top: 24px;
    padding-top: 20px;
    border-top: 1px solid var(--p-line);
}
.best .dkpl__get {
    border-color: #cdd8f8;
}
.dkpl__cr {
    margin: 0 0 16px;
    font: 400 15px/1.5 var(--f);
    color: var(--ink-3);
}
.dkpl__cr b {
    display: block;
    font-weight: 600;
    color: var(--ink);
}
.dkpl__get ul {
    margin: 0;
    padding: 0;
    list-style: none;
    display: grid;
    gap: 11px;
}
.dkpl__get li {
    display: flex;
    gap: 10px;
    font: 400 15.5px/1.45 var(--f);
    color: var(--ink-2);
}
.dkpl__get svg {
    flex: none;
    width: 17px;
    height: 17px;
    margin-top: 3px;
    fill: none;
    stroke: var(--ink);
    stroke-width: 2.4;
    stroke-linecap: round;
    stroke-linejoin: round;
}
.dkpl__empty {
    margin: 40px 0 0;
    color: var(--ink-3);
}
.dkpl__more {
    margin: 26px 0 0;
}
.dkpl__more a {
    display: inline-block;
    padding: 6px 0;
    font: 600 15.5px/1.3 var(--f);
    color: var(--ink);
    text-decoration: underline;
    text-decoration-thickness: 1.5px;
    text-underline-offset: 4px;
}
.dkpl__more a:focus-visible {
    outline: 2px solid var(--ink);
    outline-offset: 3px;
    border-radius: 6px;
}

@media (min-width: 600px) and (max-width: 1099px) {
    .dkpl__grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        grid-template-rows: none;
    }
    .dkpl__plan:nth-child(n + 3) {
        margin-top: 40px;
    }
    .dkpl__plan:nth-child(odd) {
        padding-left: 0;
        padding-right: 26px;
    }
    .dkpl__plan:nth-child(even) {
        padding-left: 26px;
        padding-right: 0;
    }
    .dkpl__plan:nth-child(even)::after {
        display: none;
    }
    .dkpl__plan.best {
        padding-right: 26px;
    }
    .dkpl__plan:nth-child(odd) .dkpl__art {
        width: calc(100% + 26px);
        margin: 0 -26px 0 0;
    }
    .dkpl__plan:nth-child(even) .dkpl__art {
        width: calc(100% + 26px);
        margin: 0 0 0 -26px;
    }
    .dkpl__plan.best .dkpl__art {
        width: calc(100% + 52px);
        margin: 0 -26px;
    }
}
@media (max-width: 899px) {
    .dkpl {
        padding: 76px 0 24px;
    }
    .dkpl__head {
        grid-template-columns: minmax(0, 1fr);
    }
}
@media (max-width: 599px) {
    /* the whole street in one look: four shops on one ground line, the picked plan on a card below it */
    .dkpl__street {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        margin: 26px calc(var(--gut) * -1) 0;
        padding: 0 8px;
        background: linear-gradient(var(--ink), var(--ink)) 0 86px / 100% 2px no-repeat;
    }
    .dkpl__street button {
        display: grid;
        justify-items: center;
        gap: 3px;
        padding: 0 2px 16px;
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
    .dkpl__street button:focus-visible {
        outline: 2px solid var(--ink);
        outline-offset: -2px;
        border-radius: 8px;
    }
    /* the card, with a corner that points up to its shop */
    .dkpl__grid {
        position: relative;
        display: block;
        margin: 0;
        padding: 22px 20px 24px;
        border-radius: 20px;
        background: #e9eefe;
    }
    .dkpl__grid::before {
        content: '';
        position: absolute;
        left: calc((100% + var(--gut) * 2 - 16px) / var(--n) * (var(--at) + 0.5) - var(--gut) + 8px);
        top: -7px;
        width: 18px;
        height: 18px;
        margin-left: -9px;
        border-radius: 4px 0 0;
        background: inherit;
        transform: rotate(45deg);
        transition: left 0.35s var(--ease);
    }
    .dkpl__plan.dkpl__plan {
        display: none;
        padding: 0;
        background: none;
    }
    .dkpl__plan.dkpl__plan::after {
        display: none;
    }
    .dkpl__plan.dkpl__plan.sel {
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        grid-template-rows: none;
        animation: dkpl-in 0.3s var(--ease);
    }
    @keyframes dkpl-in {
        from {
            opacity: 0;
            transform: translateY(6px);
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
        margin-top: 10px;
    }
    .dkpl__blurb {
        margin-top: 10px;
    }
    .dkpl__btn {
        width: 100%;
        height: 52px;
        margin-top: 18px;
    }
    .dkpl__btn.paper {
        background: #fff;
    }
    .dkpl__get {
        margin-top: 20px;
        padding-top: 18px;
        border-color: #cdd8f8;
    }
    .dkpl__cr {
        margin-bottom: 14px;
    }
    .dkpl__more {
        margin-top: 16px;
        text-align: center;
    }
}
@media (prefers-reduced-motion: reduce) {
    .dkpl__plan {
        animation: none !important;
    }
}
</style>
