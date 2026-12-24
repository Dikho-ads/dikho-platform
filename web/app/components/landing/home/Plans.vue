<script setup lang="ts">
// Plans straight from GET packages (cheapest first): four shops on one ground line, each bigger than the last. On a phone the
// shops stand in one street; tap one, or swipe the plan, and it is written underneath, starting with the first paid plan.
// Below them two sliders work out which plan is enough.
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

/* which plan is enough: a post costs 2 credits and a message 1, as on the pricing page */
const POST = 2;
const MESSAGE = 1;
const posts = ref(4);
const people = ref(100);
const need = computed(() => Math.round((posts.value * 52) / 12) * POST + people.value * MESSAGE);
const fits = computed(() => {
    const paid = list.value.map((p, n) => ({ p, n })).filter((x) => x.p.price_paise > 0);
    return paid.find((x) => x.p.credits >= need.value) ?? paid[paid.length - 1] ?? null;
});
const short = computed(() => !!fits.value && fits.value.p.credits < need.value);
const fill = (v: number, min: number, max: number) => ({ '--v': `${((v - min) / (max - min)) * 100}%` });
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
                        <NuxtLink class="dk-btn dkpl__btn" :class="i === best && p.price_paise ? 'mari' : 'paper'" :to="props.ctaTo">{{ label(p) }}</NuxtLink>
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

                <div v-if="fits" class="dkpl__fit">
                    <div class="dkpl__ask">
                        <h3 class="dk-h3">{{ t('public.home.plans.fit') }}</h3>
                        <label>
                            <span>{{ t('public.home.plans.fitPosts') }}<output>{{ posts }}</output></span>
                            <input v-model.number="posts" type="range" min="1" max="14" step="1" :style="fill(posts, 1, 14)" />
                        </label>
                        <label>
                            <span>{{ t('public.home.plans.fitPeople') }}<output>{{ people }}</output></span>
                            <input v-model.number="people" type="range" min="0" max="800" step="25" :style="fill(people, 0, 800)" />
                        </label>
                        <p>{{ t('public.home.plans.fitNote') }}</p>
                    </div>
                    <div class="dkpl__ans" aria-live="polite">
                        <LandingArtShop :key="fits.n" :n="fits.n" />
                        <div>
                            <p class="dkpl__is">{{ t('public.home.plans.fits', { name: fits.p.name }) }}</p>
                            <p class="dkpl__pay"><b>{{ inr(fits.p.price_paise) }}</b> {{ t('public.landing.price.month') }}</p>
                            <span class="dkpl__bar" aria-hidden="true"><i :style="{ width: `${Math.min(100, (need / fits.p.credits) * 100)}%` }"></i></span>
                            <p class="dkpl__use">{{ t(short ? 'public.home.plans.fitMore' : 'public.home.plans.fitUse', { n: num(need), all: num(fits.p.credits) }) }}</p>
                        </div>
                    </div>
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
    background: linear-gradient(180deg, #ffe9b3, #fff3d3 190px, #fffaf0 190px, #fffdf8);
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
    background: var(--ink);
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
.dkpl__get {
    margin-top: 24px;
    padding-top: 20px;
    border-top: 1px solid var(--p-line);
}
.best .dkpl__get {
    border-color: #efdcae;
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

/* which plan is enough */
.dkpl__fit {
    display: grid;
    grid-template-columns: minmax(0, 1.15fr) minmax(0, 1fr);
    margin-top: 40px;
    border-radius: 24px;
    background: var(--night);
    color: #fff;
    overflow: hidden;
}
.dkpl__ask {
    display: grid;
    gap: 24px;
    padding: 42px 48px 38px;
}
.dkpl__ask label {
    display: grid;
    gap: 8px;
}
.dkpl__ask label > span {
    display: flex;
    align-items: baseline;
    justify-content: space-between;
    gap: 16px;
    font: 500 16px/1.4 var(--f);
}
.dkpl__ask output {
    font: 650 24px/1 var(--fp);
    font-stretch: 88%;
    color: var(--mari);
}
.dkpl__ask p {
    margin: 0;
    font: 400 14.5px/1.5 var(--f);
    color: var(--n-mute);
}
.dkpl__ask input {
    appearance: none;
    width: 100%;
    height: 30px;
    margin: 0;
    background: linear-gradient(90deg, var(--mari) var(--v), rgba(255, 255, 255, 0.2) var(--v)) 0 50% / 100% 6px no-repeat;
    border-radius: 6px;
    cursor: pointer;
}
.dkpl__ask input::-webkit-slider-thumb {
    appearance: none;
    width: 28px;
    height: 28px;
    border: 0;
    border-radius: 50%;
    background: #fff;
    box-shadow: 0 0 0 5px var(--night);
}
.dkpl__ask input::-moz-range-thumb {
    width: 28px;
    height: 28px;
    border: 0;
    border-radius: 50%;
    background: #fff;
    box-shadow: 0 0 0 5px var(--night);
}
.dkpl__ask input:focus-visible {
    outline: 2px solid var(--mari);
    outline-offset: 6px;
}
.dkpl__ans {
    display: grid;
    grid-template-columns: 210px minmax(0, 1fr);
    align-items: end;
    gap: 30px;
    padding: 34px 48px 0 34px;
    background: linear-gradient(180deg, #ffcb62, var(--mari));
    color: var(--ink);
}
.dkpl__ans > .lsh {
    align-self: end;
    height: 158px;
    animation: dkpl-up 0.45s var(--ease);
}
@keyframes dkpl-up {
    from {
        transform: translateY(26px);
        opacity: 0;
    }
}
.dkpl__ans > div {
    align-self: center;
    padding-bottom: 34px;
}
.dkpl__is {
    margin: 0;
    font: 650 clamp(26px, 2.5vw, 34px) / 1.1 var(--fp);
    font-stretch: 88%;
    text-wrap: balance;
}
.dkpl__pay {
    margin: 8px 0 0;
    font: 400 16px/1.4 var(--f);
}
.dkpl__pay b {
    font-weight: 650;
}
.dkpl__bar {
    display: block;
    height: 8px;
    margin: 20px 0 10px;
    border-radius: 8px;
    background: rgba(13, 19, 51, 0.18);
    overflow: hidden;
}
.dkpl__bar i {
    display: block;
    height: 100%;
    border-radius: 8px;
    background: var(--ink);
    transition: width 0.35s var(--ease);
}
.dkpl__use {
    margin: 0;
    font: 500 14.5px/1.45 var(--f);
}

@media (max-width: 1239px) {
    .dkpl__ans {
        grid-template-columns: 150px minmax(0, 1fr);
        gap: 22px;
        padding-right: 30px;
    }
    .dkpl__ans > .lsh {
        height: 120px;
    }
    .dkpl__ask {
        padding: 36px;
    }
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
    .dkpl__head,
    .dkpl__fit {
        grid-template-columns: minmax(0, 1fr);
    }
    .dkpl__ans {
        padding: 26px 36px 0;
    }
    .dkpl__ans > div {
        padding-bottom: 26px;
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
        background: #fff5da;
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
        border-color: #efdcae;
    }
    .dkpl__cr {
        margin-bottom: 14px;
    }
    .dkpl__fit {
        margin: 20px 0 0;
        border-radius: 20px;
    }
    .dkpl__ask {
        gap: 20px;
        padding: 26px 20px 24px;
    }
    .dkpl__ans {
        grid-template-columns: 104px minmax(0, 1fr);
        gap: 18px;
        padding: 20px 20px 0;
    }
    .dkpl__ans > .lsh {
        height: 92px;
    }
    .dkpl__ans > div {
        padding-bottom: 20px;
    }
    .dkpl__bar {
        margin: 14px 0 8px;
    }
    .dkpl__more {
        margin-top: 16px;
        text-align: center;
    }
}
@media (prefers-reduced-motion: reduce) {
    .dkpl__plan,
    .dkpl__ans > .lsh {
        animation: none !important;
    }
}
</style>
