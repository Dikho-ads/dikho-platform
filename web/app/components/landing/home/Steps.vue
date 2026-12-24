<script setup lang="ts">
// How to start: a road with three kilometre stones. At each one stands a phone with the real screen of
// that step (setup, the website going live, sharing the link). The centre line of the road turns
// marigold up to the last stone as the section comes on screen, and the words of each step are written on
// the road at its stone, so picture and words are one scene. On a phone the same road is travelled by
// swiping: one stone at a time, the line filling as you go, with the three stones below to jump to.
const { t } = useI18n();
const road = ref<HTMLElement | null>(null);
const seen = useInView(road, { margin: '0px 0px -20% 0px' });
const STEPS = [
    { id: 'setup', title: 'public.landing.story.setup.t', text: 'public.landing.story.setup.d', turn: [4, 14, -2] },
    { id: 'site', title: 'public.landing.story.site.t', text: 'public.landing.story.site.d', turn: [4, 0, 0] },
    { id: 'share', title: 'public.landing.steps.share.t', text: 'public.landing.steps.share.d', turn: [4, -14, 2] },
] as const;
const way = ref<HTMLElement | null>(null);
const at = ref(0);
const gone = ref(0);
function onWay() {
    const el = way.value;
    if (!el) return;
    const room = el.scrollWidth - el.clientWidth;
    gone.value = room > 0 ? Math.min(1, Math.max(0, el.scrollLeft / room)) : 0;
    at.value = Math.round(gone.value * (STEPS.length - 1));
}
function go(i: number) {
    const el = way.value;
    if (!el) return;
    const calm = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;
    el.scrollTo({ left: ((el.scrollWidth - el.clientWidth) * i) / (STEPS.length - 1), behavior: calm ? 'auto' : 'smooth' });
}
const KEYS = ['qwertyuiop', 'asdfghjkl', 'zxcvbnm'].map((r) => Array.from(r));
</script>

<template>
    <section id="how" class="dkst" :class="{ seen }">
        <div class="dk-in dkst__in">
            <header class="dkst__head">
                <h2 class="dk-h2">{{ t('public.landing.steps.title') }}</h2>
                <p class="dk-lead">{{ t('public.landing.steps.sub') }}</p>
            </header>

            <div ref="way" class="dkst__way" @scroll.passive="onWay">
                <div class="dkst__strip" :style="{ '--gone': gone }">
        <svg class="dkst__land" viewBox="0 0 1600 420" preserveAspectRatio="none" aria-hidden="true">
            <path d="M0 420V250Q220 150 470 214t470-16 660 6v216z" fill="#d3e0f4" /><path d="M0 420V318q250-70 520-20t560-14 520 10v126z" fill="#c0d2ec" />
        </svg>

        <div ref="road" class="dkst__road" aria-hidden="true"><i></i></div>
            <ol class="dkst__list">
                <li v-for="(s, i) in STEPS" :key="s.id" class="dkst__step" :class="{ here: at === i }">
                    <div class="dkst__scene" aria-hidden="true">
                        <LandingArtPhone class="dkst__phone" :turn="[...s.turn]" :tone="i === 1 ? 'ink' : 'steel'" :class="s.id">
                            <div v-if="s.id === 'setup'" class="dkst__app"><LandingDemoSetup /><div class="dkst__keys"><span v-for="(row, ri) in KEYS" :key="ri"><b v-for="k in row" :key="k">{{ k }}</b></span></div></div>
                            <div v-else-if="s.id === 'site'" class="dkst__site">
                                <img src="/images/landing/site-mobile_shop.webp" width="527" height="3456" alt="" loading="lazy" decoding="async" />
                                <span class="dkst__live"><i></i>{{ t('public.landing.screen.site.live') }}</span>
                            </div>
                            <div v-else class="dkst__app wa"><LandingDemoShare /></div>
                        </LandingArtPhone>
                        <!-- the kilometre stone -->
                        <svg class="dkst__stone" viewBox="0 0 96 132"><ellipse cx="48" cy="124" rx="46" ry="7" fill="#1b2430" opacity=".3" /><path d="M10 122V48a38 38 0 0 1 76 0v74z" fill="#cfc9bb" /><path d="M10 122V48a38 38 0 0 1 72-17 40 40 0 0 0-62 34v57z" fill="#fff" /><path d="M14 122V48a34 34 0 0 1 68 0v74z" fill="#fdfbf4" /><path d="M14 58V48a34 34 0 0 1 68 0v10z" fill="#f7b32b" /><text x="48" y="101" text-anchor="middle" fill="#0d1333" font-family="'Anek Latin', sans-serif" font-weight="700" font-size="46">{{ i + 1 }}</text></svg>
                    </div>
                    <div class="dkst__txt">
                        <p class="dkst__n">{{ t('public.home.steps.n', { n: i + 1 }) }}</p>
                        <h3 class="dk-h3">{{ t(s.title) }}</h3>
                        <p>{{ t(s.text) }}</p>
                    </div>
                </li>
            </ol>
                </div>
            </div>

            <div class="dkst__nav">
                <button v-for="(s, i) in STEPS" :key="s.id" type="button" :class="{ on: at === i, done: i < at }" :aria-current="at === i ? 'step' : undefined" :aria-label="`${t('public.home.steps.n', { n: i + 1 })}: ${t(s.title)}`" @click="go(i)"><span>{{ i + 1 }}</span></button>
            </div>
        </div>
    </section>
</template>

<style scoped>
.dkst {
    --scene: 366px;
    --road: 84px;
    position: relative;
    background: #e8eff9;
    color: var(--ink);
    overflow: clip;
}
.dkst__in {
    position: relative;
    padding-top: 80px;
}
.dkst__head {
    display: grid;
    grid-template-columns: auto minmax(0, 1fr);
    gap: 14px 56px;
    align-items: end;
}
.dkst__head .dk-lead {
    max-width: 38ch;
    margin-left: auto;
    color: var(--ink-2);
}
.dkst__way {
    position: relative;
    margin-top: 44px;
    padding-bottom: 50px;
}
/* the rest of the road, down to its lower edge line: the ground the words stand on */
.dkst__way::before {
    content: '';
    position: absolute;
    left: 50%;
    top: calc(var(--scene) + var(--road) - 1px);
    bottom: 0;
    width: 100vw;
    margin-left: -50vw;
    background: linear-gradient(0deg, #262d44 0 12px, #fff 12px 15px, #323a52 15px);
}
.dkst__land {
    position: absolute;
    left: 50%;
    top: calc(var(--scene) - 338px);
    width: 100vw;
    margin-left: -50vw;
    height: 340px;
}
.dkst__road {
    position: absolute;
    z-index: 1;
    left: 50%;
    top: var(--scene);
    width: 100vw;
    margin-left: -50vw;
    height: var(--road);
    background:
        repeating-linear-gradient(90deg, #8c95ad 0 44px, transparent 44px 88px) 0 40px / 100% 4px no-repeat,
        linear-gradient(180deg, #fff 0 3px, #323a52 3px);
}
.dkst__road i {
    position: absolute;
    left: 0;
    top: 40px;
    width: calc(50% + min(50vw - var(--gut), 580px) * 0.72);
    height: 4px;
    background: repeating-linear-gradient(90deg, var(--mari) 0 44px, transparent 44px 88px);
    clip-path: inset(0 100% 0 0);
}
.seen .dkst__road i {
    clip-path: inset(0);
    transition: clip-path 2.6s cubic-bezier(0.4, 0, 0.2, 1) 0.3s;
}
.dkst__nav {
    display: none;
}
.dkst__list {
    position: relative;
    z-index: 2;
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 0 40px;
    margin: 0;
    padding: 0;
    list-style: none;
}
.dkst__step {
    display: grid;
    grid-template-rows: var(--scene) auto;
}
.dkst__scene {
    position: relative;
    clip-path: inset(-80px -60px 0);
}
.dkst__phone {
    --w: 250;
    position: absolute;
    left: 50%;
    top: 0;
    margin-left: -125px;
}
.dkst__stone {
    position: absolute;
    left: 0;
    bottom: 0;
    width: 84px;
}
.dkst__app {
    flex: 1;
    padding: 12px 12px 0;
}
.dkst__keys {
    display: grid;
    gap: 7px;
    margin: 14px -12px 0;
    padding: 9px 6px 40px;
    background: #d6dbe8;
}
.dkst__keys span {
    display: flex;
    justify-content: center;
    gap: 5px;
}
.dkst__keys b {
    width: 23px;
    height: 32px;
    border-radius: 5px;
    background: #fff;
    box-shadow: 0 1.5px 0 #9aa3bb;
    font: 400 15px/31px var(--f);
    text-align: center;
}
.dkst__app.wa {
    padding: 0;
    background: #efeae2;
}
.dkst__app.wa :deep(.sh) {
    border-radius: 0;
    box-shadow: none;
}
.dkst__app :deep(.su) {
    box-shadow: none;
    border-radius: 18px;
}
.dkst__site {
    position: relative;
    flex: 1;
    min-height: 0;
    overflow: hidden;
}
.dkst__site img {
    display: block;
    width: 100%;
    height: auto;
}
.dkst__live {
    position: absolute;
    left: 50%;
    top: 14px;
    display: flex;
    align-items: center;
    gap: 9px;
    padding: 11px 17px 11px 14px;
    border-radius: 99px;
    background: #fff;
    box-shadow: 0 14px 26px -8px rgba(0, 0, 0, 0.7);
    font: 600 14.5px/1 var(--f);
    white-space: nowrap;
    transform: translate(-50%, -80px);
}
.seen .dkst__live {
    transform: translateX(-50%);
    transition: transform 0.6s cubic-bezier(0.3, 0, 0.2, 1.3) 0.9s;
}
.dkst__live i {
    width: 10px;
    height: 10px;
    border-radius: 50%;
    background: #1fa855;
    box-shadow: 0 0 0 4px rgba(31, 168, 85, 0.2);
}
.dkst__txt {
    position: relative;
    padding: calc(var(--road) + 2px) 0 0;
    color: #fff;
}
.dkst__n {
    margin: 0 0 6px;
    font: 500 14.5px/1.3 var(--f);
    color: #ffcf70;
}
.dkst__txt .dk-h3 + p {
    margin: 10px 0 0;
    max-width: 40ch;
    font: 400 16px/1.58 var(--f);
    color: #d3d9ea;
}

@media (max-width: 1239px) {
    .dkst__head {
        grid-template-columns: minmax(0, 1fr);
    }
    .dkst__head .dk-lead {
        max-width: 60ch;
        margin-left: 0;
    }
}
@media (max-width: 1099px) {
    .dkst {
        --scene: 340px;
    }
    .dkst__list {
        gap: 0 24px;
    }
    .dkst__phone {
        --w: 210;
        margin-left: -100px;
    }
    .dkst__stone {
        width: 68px;
        left: -12px;
    }
}
@media (min-width: 700px) and (max-width: 899px) {
    .dkst {
        --scene: 300px;
        --road: 72px;
    }
    .dkst__road,
    .dkst__road i {
        background-position-y: 34px, 0;
    }
    .dkst__road i {
        top: 34px;
        background-position: 0 0;
    }
    .dkst__phone {
        --w: 176;
        margin-left: -76px;
    }
    .dkst__stone {
        width: 56px;
        left: -10px;
    }
    .dkst__txt .dk-h3 + p {
        font-size: 15px;
    }
}
/* phone: the same road, travelled by swiping */
@media (max-width: 699px) {
    .dkst {
        --scene: 372px;
        --road: 58px;
        --slide: min(312px, 82vw);
        --side: calc((100vw - var(--slide)) / 2);
        background: linear-gradient(180deg, #dfe9f8, #eef3fb 60%, #fff 60%);
    }
    .dkst__in {
        padding-top: 72px;
        padding-bottom: 72px;
    }
    .dkst__head {
        grid-template-columns: minmax(0, 1fr);
    }
    .dkst__way {
        margin: 30px calc(var(--gut) * -1) 0;
        padding-bottom: 0;
        overflow-x: auto;
        overflow-y: hidden;
        scroll-snap-type: x mandatory;
        scrollbar-width: none;
    }
    .dkst__way::-webkit-scrollbar,
    .dkst__way::before {
        display: none;
    }
    .dkst__strip {
        position: relative;
        width: max-content;
        background: linear-gradient(180deg, transparent calc(var(--scene) + var(--road) - 1px), #fff 0);
    }
    .dkst__land {
        left: 0;
        top: calc(var(--scene) - 210px);
        width: 100%;
        height: 212px;
        margin: 0;
    }
    .dkst__road {
        left: 0;
        width: 100%;
        margin: 0;
        background:
            repeating-linear-gradient(90deg, #8c95ad 0 30px, transparent 30px 60px) 0 27px / 100% 4px no-repeat,
            linear-gradient(180deg, #fff 0 3px, #323a52 3px calc(100% - 3px), #fff calc(100% - 3px));
    }
    /* filled up to the stone you are at */
    .dkst__road i,
    .seen .dkst__road i {
        top: 27px;
        width: 100%;
        background: repeating-linear-gradient(90deg, var(--mari) 0 30px, transparent 30px 60px);
        clip-path: inset(0 calc(100% - var(--side) - 46px - var(--gone) * 2 * var(--slide)) 0 0);
        transition: none;
    }
    .dkst__list {
        grid-template-columns: repeat(3, var(--slide));
        gap: 0;
        padding: 0 var(--side);
    }
    .dkst__step {
        scroll-snap-align: center;
    }
    .dkst__scene {
        clip-path: inset(-80px 0 0);
    }
    .dkst__phone {
        --w: 206;
        margin-left: -76px;
        top: 14px;
    }
    .dkst__stone {
        left: 2px;
        width: 66px;
    }
    .dkst__n {
        color: var(--ink-3);
    }
    .dkst__txt .dk-h3 + p {
        color: var(--ink-2);
    }
    .dkst__txt {
        padding: calc(var(--road) + 24px) 14px 0;
        color: var(--ink);
        opacity: 0.16;
        transition: opacity 0.3s;
    }
    .here .dkst__txt {
        opacity: 1;
    }
    /* the three stones to jump to */
    .dkst__nav {
        position: relative;
        display: flex;
        justify-content: center;
        gap: 40px;
        margin-top: 24px;
    }
    .dkst__nav::before {
        content: '';
        position: absolute;
        left: calc(50% - 84px);
        width: 168px;
        bottom: 7px;
        height: 3px;
        border-radius: 2px;
        background: #cfd7e8;
    }
    .dkst__nav button {
        position: relative;
        width: 44px;
        height: 50px;
        padding: 0;
        border: 0;
        background: none;
        cursor: pointer;
    }
    .dkst__nav span {
        display: grid;
        place-items: end center;
        width: 34px;
        height: 42px;
        margin: 0 auto;
        padding-bottom: 4px;
        border-radius: 17px 17px 3px 3px;
        background: linear-gradient(180deg, #c3cde2 0 15px, #fff 15px);
        box-shadow: inset 0 0 0 1.5px #c3cde2;
        font: 700 18px/1 var(--fp);
        color: var(--ink-3);
        transform-origin: 50% 100%;
        transition:
            transform 0.3s var(--ease),
            color 0.2s;
    }
    .dkst__nav .on span,
    .dkst__nav .done span {
        background: linear-gradient(180deg, var(--mari) 0 15px, #fff 15px);
        box-shadow: inset 0 0 0 1.5px var(--mari);
        color: var(--ink);
    }
    .dkst__nav .on span {
        transform: scale(1.22);
    }
    .dkst__nav button:focus-visible {
        outline: 2px solid var(--ink);
        outline-offset: 2px;
        border-radius: 8px;
    }
}
@media (prefers-reduced-motion: reduce) {
    .dkst__road i,
    .dkst__live {
        transition: none !important;
    }
}
</style>
