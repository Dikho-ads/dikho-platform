<script setup lang="ts">
// Landing hero: the promise, two ways in, and the product at work for a sample shop. When today's
// post is shared, rings go out from the marigold dot (the logo's dot) and a customer writes in.
// Four kinds of shop, played in turn or picked below. The headline ends on the same dot.
const props = defineProps<{ ctaTo: string; ctaLabel: string }>();
const { t, locale } = useI18n();

const title = computed(() => {
    const full = t('public.home.hero.title');
    const m = full.match(/^(.*?)([.।!])$/s);
    return m ? { text: m[1]!, stop: m[2]! } : { text: full, stop: '' };
});
const SHOPS = [
    { id: 'mobile', post: 'mobile', img: 'mobile_shop', h: 3456, slug: 'sai-mobile-point' },
    { id: 'food', post: 'thali', img: 'restaurant', h: 2916, slug: 'kesar-kitchen' },
    { id: 'beauty', post: 'wedding', img: 'beauty_parlour', h: 3044, slug: 'aarohi-beauty-parlour' },
    { id: 'kirana', post: 'diwali', img: 'kirana_store', h: 3000, slug: 'annapurna-kirana' },
] as const;

const root = ref<HTMLElement | null>(null);
//  0 the post is ready · 1 shared, rings go out · 2 a customer writes in
const STEPS = [2300, 1700, 3800];
const { beat, playing, reduced, toggle, goTo } = useBeats([...STEPS, ...STEPS, ...STEPS, ...STEPS], { el: root, loop: true, still: 2 });
const at = computed(() => Math.floor(beat.value / 3));
const step = computed(() => beat.value % 3);
const shop = computed(() => SHOPS[at.value]!);
const k = computed(() => `public.home.press.shops.${shop.value.id}`);
const lang = computed(() => (locale.value === 'hi' || locale.value === 'mr' ? locale.value : 'en') as 'en' | 'hi' | 'mr');
const CHECK = 'M5 12.500l4.500 4.500L19 7.500';
</script>

<template>
    <section ref="root" class="dkh">
        <div class="dk-in dkh__in">
            <div class="dkh__copy">
                <h1 class="dk-h1">{{ title.text }}<span v-if="title.stop" class="dkh__stop">{{ title.stop }}</span></h1>
                <p class="dk-lead dkh__lead">{{ t('public.home.hero.sub') }}</p>
                <div class="dkh__cta">
                    <NuxtLink class="dk-btn mari" :to="props.ctaTo">{{ props.ctaLabel }}</NuxtLink>
                    <a class="dk-btn line" href="#how">{{ t('public.home.hero.how') }}</a>
                </div>
                <ul class="dkh__notes">
                    <li v-for="n in ['free', 'skill', 'time']" :key="n"><svg viewBox="0 0 24 24" aria-hidden="true"><path :d="CHECK" /></svg>{{ t(`public.home.hero.notes.${n}`) }}</li>
                </ul>
            </div>

            <div class="dkh__stage" aria-hidden="true">
                <div class="dkh__dot" :class="{ out: step > 0 }"><i v-for="n in 3" :key="n"></i></div>

                <LandingArtPhone class="dkh__site" :turn="[4, -26, 4]">
                    <p class="dkh__url">/business/{{ shop.slug }}</p>
                    <div class="dkh__view"><Transition name="dkh"><img :key="shop.img" :src="`/images/landing/site-${shop.img}.webp`" width="527" :height="shop.h" alt="" decoding="async" /></Transition></div>
                </LandingArtPhone>

                <div class="dkh__post"><Transition name="dkh"><LandingArtPost :key="shop.post" :kind="shop.post" :lang="lang" /></Transition></div>

                <LandingArtPhone class="dkh__app" :turn="[5, 16, -2]" tone="ink"><LandingArtAppHome :shop="shop.id" :shared="step > 0" :asked="step > 1" /></LandingArtPhone>

                <div class="dkh__ask" :class="{ on: step === 2 }">
                    <i><svg viewBox="0 0 24 24"><path d="M4 20l1.300-3.900A8 8 0 1 1 8 19z" /></svg></i>
                    <span><b>{{ t(`${k}.who`) }}<small>{{ t('public.home.app.new') }}</small></b>{{ t(`${k}.ask`) }}</span>
                </div>
            </div>
        </div>

        <div class="dk-in">
            <div class="dkh__bar">
                <p id="dkh-pick">{{ t('public.home.press.pick') }}</p>
                <div class="dkh__tabs" role="group" aria-labelledby="dkh-pick">
                    <button v-for="(s, i) in SHOPS" :key="s.id" type="button" :class="{ on: at === i }" :aria-pressed="at === i" @click="goTo(i * 3)">{{ t(`public.home.press.cats.${s.id}`) }}</button>
                </div>
                <button v-if="!reduced" type="button" class="dkh__play" :aria-label="playing ? t('public.home.press.pause') : t('public.home.press.play')" @click="toggle">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path :d="playing ? 'M9 6.500v11M15 6.500v11' : 'M9 6l9 6-9 6z'" /></svg>
                </button>
            </div>
        </div>
    </section>
</template>

<style scoped>
.dkh {
    position: relative;
    background: linear-gradient(180deg, #0d1333, #10173f 70%, #0d1333);
    color: var(--n-text);
    overflow: clip;
}
.dkh__in {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 640px;
    align-items: center;
    gap: 24px;
    min-height: clamp(640px, calc(100svh - 84px), 800px);
    padding-top: 84px;
}
.dkh__copy .dk-h1 {
    max-width: 9.5ch;
    color: #fff;
}
.dkh__stop {
    color: var(--mari);
}
.dkh__lead {
    margin-top: 24px;
    max-width: 45ch;
    color: #c5cbe4;
}
.dkh__cta {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    margin-top: 32px;
}
.dkh__notes {
    display: flex;
    flex-wrap: wrap;
    gap: 8px 20px;
    margin: 24px 0 0;
    padding: 0;
    list-style: none;
    font: 400 14px/1.4 var(--f);
    color: var(--n-mute);
}
.dkh__notes li {
    display: flex;
    align-items: center;
    gap: 7px;
}
.dkh__notes svg {
    width: 16px;
    height: 16px;
    fill: none;
    stroke: var(--mari);
    stroke-width: 2.4;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.dkh__stage {
    position: relative;
    height: 632px;
}
.dkh__dot {
    position: absolute;
    left: 74px;
    top: 62px;
    width: 508px;
    height: 508px;
    border-radius: 50%;
    background: var(--mari);
}
.dkh__dot i {
    position: absolute;
    inset: 0;
    border: 1.5px solid var(--mari);
    border-radius: 50%;
    opacity: 0;
}
.dkh__dot.out i {
    animation: dkh-ring 2.6s cubic-bezier(0.2, 0.6, 0.3, 1);
}
.dkh__dot.out i:nth-child(2) {
    animation-delay: 0.35s;
}
.dkh__dot.out i:nth-child(3) {
    animation-delay: 0.7s;
}
@keyframes dkh-ring {
    from {
        opacity: 0.75;
        transform: scale(1);
    }
    to {
        opacity: 0;
        transform: scale(1.6);
    }
}
.dkh__app {
    --w: 266;
    position: absolute;
    z-index: 3;
    left: 190px;
    top: 34px;
}
.dkh__site {
    --w: 222;
    position: absolute;
    z-index: 1;
    left: 418px;
    top: 92px;
}
.dkh__url {
    flex: none;
    margin: 2px 14px 9px;
    padding: 8px 12px;
    border-radius: 99px;
    background: #e8ecf6;
    font: 500 12px/1 var(--f);
    color: var(--ink-2);
    text-align: center;
}
.dkh__view {
    position: relative;
    flex: 1;
    min-height: 0;
    overflow: hidden;
}
.dkh__view img {
    position: absolute;
    left: 0;
    top: 0;
    width: 100%;
    height: auto;
}
.dkh__post {
    position: absolute;
    z-index: 2;
    left: 0;
    top: 176px;
    width: 226px;
    display: grid;
    border-radius: 14px;
    box-shadow: 0 34px 50px -22px rgba(3, 6, 28, 0.85);
}
.dkh__post > * {
    grid-area: 1 / 1;
}
.dkh__ask {
    position: absolute;
    z-index: 4;
    right: 18px;
    bottom: 46px;
    width: 282px;
    display: flex;
    gap: 12px;
    padding: 14px 16px;
    border-radius: 16px;
    background: #fff;
    color: var(--ink);
    box-shadow: 0 30px 50px -20px rgba(3, 6, 28, 0.85);
    opacity: 0;
    transform: translateY(16px);
    transition:
        opacity 0.25s ease,
        transform 0.5s var(--ease);
}
.dkh__ask.on {
    opacity: 1;
    transform: none;
}
.dkh__ask i {
    flex: none;
    display: grid;
    place-items: center;
    width: 36px;
    height: 36px;
    border-radius: 50%;
    background: #1fa855;
}
.dkh__ask svg {
    width: 19px;
    fill: none;
    stroke: #fff;
    stroke-width: 2;
    stroke-linejoin: round;
}
.dkh__ask span {
    font: 400 14.5px/1.42 var(--f);
}
.dkh__ask b {
    display: flex;
    align-items: baseline;
    gap: 8px;
    font-weight: 650;
}
.dkh__ask small {
    font: 500 12.5px/1 var(--f);
    color: #157a40;
}
.dkh-enter-active,
.dkh-leave-active {
    transition: opacity 0.5s ease;
}
.dkh-enter-from,
.dkh-leave-to {
    opacity: 0;
}

.dkh__bar {
    display: flex;
    align-items: center;
    gap: 20px;
    height: 84px;
    border-top: 1px solid var(--n-line);
}
.dkh__bar p {
    margin: 0;
    font: 400 14.5px/1.3 var(--f);
    color: var(--n-mute);
}
.dkh__tabs {
    display: flex;
    gap: 4px;
    margin-right: auto;
}
.dkh__bar button {
    height: 40px;
    border: 0;
    border-radius: 10px;
    background: transparent;
    color: var(--n-mute);
    font: 500 14.5px/1 var(--f);
    white-space: nowrap;
    cursor: pointer;
    transition:
        background 0.2s,
        color 0.2s;
}
.dkh__tabs button {
    padding: 0 14px;
}
.dkh__bar button:hover {
    color: #fff;
}
.dkh__tabs button.on {
    background: rgba(255, 255, 255, 0.1);
    color: #fff;
}
.dkh__bar button:focus-visible {
    outline: 2px solid var(--mari);
    outline-offset: 2px;
}
.dkh__bar .dkh__play {
    display: grid;
    place-items: center;
    width: 40px;
    box-shadow: inset 0 0 0 1px var(--n-line-2);
}
.dkh__play svg {
    width: 18px;
    fill: none;
    stroke: currentColor;
    stroke-width: 2.4;
    stroke-linecap: round;
    stroke-linejoin: round;
}
.dkh__play svg {
    display: block;
}

@media (min-width: 1100px) and (max-width: 1279px) {
    .dkh__in {
        grid-template-columns: minmax(0, 1fr) 560px;
    }
    .dkh__stage {
        transform: scale(0.88);
        transform-origin: 0 50%;
        width: 640px;
    }
}
@media (max-width: 1099px) {
    .dkh__in {
        grid-template-columns: minmax(0, 1fr);
        min-height: 0;
        padding-top: 128px;
        gap: 8px;
    }
    .dkh__copy .dk-h1 {
        max-width: 12ch;
        font-size: clamp(44px, 8vw, 72px);
    }
    .dkh__stage {
        width: 640px;
        margin: 0 auto;
    }
}
@media (max-width: 699px) {
    .dkh__in {
        padding-top: 104px;
    }
    .dkh__copy .dk-h1 {
        font-size: clamp(42px, 12.6vw, 62px);
        max-width: 10ch;
    }
    .dkh__lead {
        margin-top: 18px;
    }
    .dkh__cta {
        margin-top: 24px;
    }
    .dkh__cta > * {
        flex: 1 1 100%;
    }
    .dkh__notes {
        margin-top: 18px;
        gap: 6px 16px;
    }
    .dkh__stage {
        width: auto;
        height: 500px;
        margin: 18px calc(var(--gut) * -1) 0;
        overflow: hidden;
    }
    .dkh__dot {
        left: 50%;
        top: 98px;
        width: 320px;
        height: 320px;
        margin-left: -160px;
    }
    .dkh__app {
        --w: 212;
        left: 50%;
        top: 16px;
        margin-left: -128px;
    }
    .dkh__site {
        --w: 172;
        left: 50%;
        top: 66px;
        margin-left: 50px;
    }
    .dkh__post {
        display: none;
    }
    .dkh__ask {
        right: 50%;
        bottom: 22px;
        margin-right: -136px;
        width: 272px;
    }
    .dkh__bar {
        height: auto;
        padding: 14px 0;
        gap: 10px;
    }
    .dkh__bar p {
        position: absolute;
        width: 1px;
        height: 1px;
        overflow: hidden;
        clip: rect(0 0 0 0);
    }
    .dkh__tabs {
        margin: 0 0 0 calc(var(--gut) * -1);
        padding-left: var(--gut);
        overflow-x: auto;
        scrollbar-width: none;
    }
    .dkh__tabs::-webkit-scrollbar {
        display: none;
    }
    .dkh__bar button {
        flex: none;
        height: 44px;
    }
    .dkh__bar .dkh__play {
        width: 44px;
    }
}
@media (prefers-reduced-motion: reduce) {
    .dkh__dot i {
        animation: none !important;
    }
    .dkh__ask {
        transition: none;
    }
}
</style>
