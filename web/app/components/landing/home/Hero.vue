<script setup lang="ts">
// Landing hero: the promise, two ways in, and the product at work for a sample shop, over a night
// view of towns lit to the horizon (public/images/landing/night*.webp). When today's post is shared
// it goes out to its three places, the light spreads over the towns, and a customer writes in.
// Three kinds of shop, played in turn or picked below. The headline ends on the logo's dot.
const props = defineProps<{ ctaTo: string; ctaLabel: string }>();
const { t, locale } = useI18n();

const title = computed(() => {
    const full = t('public.home.hero.title');
    const m = full.match(/^(.*?)([.।!])$/s);
    return m ? { text: m[1]!, stop: m[2]! } : { text: full, stop: '' };
});
const SHOPS = [
    { id: 'food', post: 'thali', img: 'restaurant', h: 2916, slug: 'kesar-kitchen' },
    { id: 'beauty', post: 'wedding', img: 'beauty_parlour', h: 3044, slug: 'aarohi-beauty-parlour' },
    { id: 'kirana', post: 'diwali', img: 'kirana_store', h: 3000, slug: 'annapurna-kirana' },
] as const;

const root = ref<HTMLElement | null>(null);
//  0 the post is ready · 1 shared, rings go out · 2 a customer writes in
const STEPS = [2300, 1700, 3800];
const { beat, playing, reduced, toggle, goTo } = useBeats([...STEPS, ...STEPS, ...STEPS], { el: root, loop: true, still: 2 });
const at = computed(() => Math.floor(beat.value / 3));
const step = computed(() => beat.value % 3);
const shop = computed(() => SHOPS[at.value]!);
const k = computed(() => `public.home.press.shops.${shop.value.id}`);
const lang = computed(() => (locale.value === 'hi' || locale.value === 'mr' ? locale.value : 'en') as 'en' | 'hi' | 'mr');
const CHECK = 'M5 12.500l4.500 4.500L19 7.500';
// Where the post goes: lines drawn from the phone (viewBox 0 0 680 660).
const OUT = [
    { id: 'wa', d: 'M300 92C250 20 176 14 116 62' },
    { id: 'ig', d: 'M392 66C430 6 500 0 560 34' },
    { id: 'fb', d: 'M196 470C140 520 96 560 66 566' },
] as const;
</script>

<template>
    <section ref="root" class="dkh" :class="`s${step}`">
        <div class="dk-in dkh__in">
            <div class="dkh__copy">
                <p class="dkh__speaks"><span aria-hidden="true"><i>A</i><i>अ</i><i>म</i></span>{{ t('public.home.hero.speaks') }}</p>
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
                <!-- the night view: behind the whole section on a wide screen, behind the phones on a small one -->
                <div class="dkh__bg">
                    <picture>
                        <source media="(max-width: 699px)" srcset="/images/landing/night-m.webp" width="900" height="1350" />
                        <img src="/images/landing/night.webp" width="2200" height="1238" alt="" fetchpriority="high" decoding="async" />
                    </picture>
                    <picture class="lit">
                        <source media="(max-width: 699px)" srcset="/images/landing/night-m.webp" width="900" height="1350" />
                        <img src="/images/landing/night.webp" width="2200" height="1238" alt="" decoding="async" />
                    </picture>
                </div>

                <div class="dkh__set">
                    <i class="dkh__sun"></i>
                    <svg class="dkh__out" viewBox="0 0 680 660"><path v-for="o in OUT" :key="o.id" :d="o.d" pathLength="100" /></svg>
                    <span class="dkh__to wa"><i><svg viewBox="0 0 24 24"><path d="M4 20l1.300-3.900A8 8 0 1 1 8 19z" /></svg></i>{{ t('public.home.studio.status') }}</span>
                    <span class="dkh__to ig"><i><svg viewBox="0 0 24 24"><rect x="4" y="4" width="16" height="16" rx="5" /><circle cx="12" cy="12" r="3.700" /><path d="M16.700 7.300h.01" /></svg></i>Instagram</span>
                    <span class="dkh__to fb"><i><svg viewBox="0 0 24 24"><path d="M14.500 8H17V4.500h-2.500C12 4.500 10.500 6.200 10.500 8.500V11H8v3.500h2.500V21H14v-6.500h2.600L17 11h-3V9c0-.6.200-1 .5-1z" /></svg></i>Facebook</span>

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
        </div>

        <div class="dk-in dkh__base">
            <div class="dkh__bar">
                <p id="dkh-pick">{{ t('public.home.press.pick') }}</p>
                <div class="dkh__tabs" role="group" aria-labelledby="dkh-pick">
                    <button v-for="(s, i) in SHOPS" :key="s.id" type="button" :class="{ on: at === i }" :aria-pressed="at === i" @click="goTo(i * 3)">{{ t(`public.home.press.cats.${s.id}`) }}</button>
                </div>
                <button v-if="!reduced" type="button" class="dkh__play" :aria-label="playing ? t('public.home.press.pause') : t('public.home.press.play')" @click="toggle">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path :d="playing ? 'M9 6.500v11M15 6.500v11' : 'M9 6l9 6-9 6z'" /></svg>
                </button>
            </div>
            <LandingHomeFacts />
        </div>
    </section>
</template>

<style scoped>
@property --spread {
    syntax: '<percentage>';
    inherits: false;
    initial-value: 0%;
}
.dkh {
    position: relative;
    isolation: isolate;
    background: #0a0e2c;
    color: var(--n-text);
    overflow: clip;
}
/* the picture: dim until the post goes out, then its light spreads from the phone */
.dkh__bg {
    position: absolute;
    z-index: -1;
    inset: 0;
    pointer-events: none;
}
.dkh__bg picture,
.dkh__bg img {
    position: absolute;
    inset: 0;
    display: block;
    width: 100%;
    height: 100%;
}
.dkh__bg img {
    object-fit: cover;
    object-position: 70% 0;
}
.dkh__bg picture:first-child {
    opacity: 0.58;
}
.dkh__bg .lit {
    opacity: 0;
    -webkit-mask-image: radial-gradient(circle at 70% 46%, #000 calc(var(--spread) - 14%), transparent var(--spread));
    mask-image: radial-gradient(circle at 70% 46%, #000 calc(var(--spread) - 14%), transparent var(--spread));
    transition: opacity 0.9s ease;
}
.s1 .lit,
.s2 .lit {
    --spread: 114%;
    opacity: 1;
    transition:
        --spread 2.6s cubic-bezier(0.2, 0.5, 0.3, 1),
        opacity 0.3s ease;
}
/* room for the words on the left, and night again at the foot */
.dkh__bg::after {
    content: '';
    position: absolute;
    inset: 0;
    background:
        linear-gradient(180deg, rgba(10, 14, 44, 0.55), transparent 16%),
        linear-gradient(0deg, #0a0e2c 3%, rgba(10, 14, 44, 0.82) 17%, transparent 44%),
        linear-gradient(90deg, rgba(10, 14, 44, 0.93) 6%, rgba(10, 14, 44, 0.74) 32%, transparent 56%);
}

.dkh__in {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 680px;
    align-items: center;
    gap: 16px;
    min-height: clamp(680px, calc(100svh - 84px), 820px);
    padding-top: 92px;
}
.dkh__speaks {
    display: inline-flex;
    align-items: center;
    gap: 11px;
    margin: 0 0 26px;
    padding: 5px 16px 5px 6px;
    border-radius: 99px;
    background: rgba(16, 22, 62, 0.8);
    box-shadow: inset 0 0 0 1px rgba(255, 255, 255, 0.16);
    font: 500 14px/1.3 var(--f);
    color: #dfe3f5;
}
.dkh__speaks span {
    display: flex;
}
.dkh__speaks i {
    display: grid;
    place-items: center;
    width: 28px;
    height: 28px;
    margin-left: -5px;
    border-radius: 50%;
    background: #2a3476;
    box-shadow: 0 0 0 2px #141a48;
    font: 700 14px/1 var(--fp);
    color: #fff;
}
.dkh__speaks i:first-child {
    margin: 0;
    background: var(--mari);
    color: var(--night);
}
.dkh__speaks i:last-child {
    background: #6b56c9;
}
.dkh__copy .dk-h1 {
    max-width: 8.6ch;
    font-size: clamp(56px, 6.5vw, 98px);
    line-height: 0.95;
    color: #fff;
}
.dkh__stop {
    color: var(--mari);
}
.dkh__lead {
    margin-top: 26px;
    max-width: 43ch;
    color: #d3d8ee;
}
.dkh__cta {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    margin-top: 32px;
}
.dkh__cta .line {
    background: rgba(13, 19, 51, 0.6);
}
.dkh__notes {
    display: flex;
    flex-wrap: wrap;
    gap: 8px 20px;
    margin: 24px 0 0;
    padding: 0;
    list-style: none;
    font: 400 14px/1.4 var(--f);
    color: #bcc4e2;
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

.dkh__set {
    position: relative;
    width: 680px;
    height: 660px;
}
/* first light behind the phones */
.dkh__sun {
    position: absolute;
    left: 78px;
    top: 44px;
    width: 520px;
    height: 520px;
    border-radius: 50%;
    background: linear-gradient(180deg, #ffd884, #f7b32b 34%, rgba(247, 150, 62, 0.55) 62%, rgba(240, 120, 90, 0) 88%);
}
.dkh__sun::before {
    content: '';
    position: absolute;
    z-index: -1;
    inset: -46%;
    background: radial-gradient(closest-side, rgba(255, 178, 72, 0.5), rgba(236, 120, 100, 0.16) 52%, transparent);
}
.dkh__app {
    --w: 280;
    position: absolute;
    z-index: 3;
    left: 200px;
    top: 34px;
}
.dkh__site {
    --w: 234;
    position: absolute;
    z-index: 1;
    left: 440px;
    top: 94px;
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
    top: 180px;
    width: 238px;
    display: grid;
    border-radius: 14px;
    box-shadow: 0 34px 50px -22px rgba(3, 6, 28, 0.9);
}
.dkh__post > * {
    grid-area: 1 / 1;
}

/* the three places a post goes to */
.dkh__out {
    position: absolute;
    z-index: 2;
    inset: 0;
    width: 100%;
    height: 100%;
    overflow: visible;
    fill: none;
    stroke: #ffe3a6;
    stroke-width: 2;
    stroke-linecap: round;
}
.dkh__out path {
    stroke-dasharray: 100;
    stroke-dashoffset: 100;
    opacity: 0;
    transition: opacity 0.4s ease;
}
.s1 .dkh__out path,
.s2 .dkh__out path {
    stroke-dashoffset: 0;
    opacity: 1;
    transition: stroke-dashoffset 0.8s cubic-bezier(0.3, 0.2, 0.2, 1);
}
.dkh__to {
    position: absolute;
    z-index: 4;
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 6px 14px 6px 6px;
    border-radius: 99px;
    background: #131a48;
    box-shadow:
        inset 0 0 0 1px rgba(255, 255, 255, 0.18),
        0 16px 28px -14px rgba(3, 6, 28, 0.9);
    font: 600 13.5px/1 var(--f);
    color: #fff;
    opacity: 0;
    transform: scale(0.8);
    transition:
        opacity 0.3s ease,
        transform 0.3s ease;
}
.s1 .dkh__to,
.s2 .dkh__to {
    opacity: 1;
    transform: none;
    transition:
        opacity 0.25s ease 0.55s,
        transform 0.45s cubic-bezier(0.3, 0, 0.3, 1.5) 0.55s;
}
.dkh__to i {
    display: grid;
    place-items: center;
    width: 30px;
    height: 30px;
    border-radius: 50%;
}
.dkh__to svg {
    width: 17px;
    fill: none;
    stroke: #fff;
    stroke-width: 2;
    stroke-linecap: round;
    stroke-linejoin: round;
}
.dkh__to.wa {
    left: 6px;
    top: 62px;
}
.dkh__to.ig {
    left: 548px;
    top: 26px;
}
.dkh__to.fb {
    left: 2px;
    top: 556px;
}
.wa i {
    background: #1fa855;
}
.ig i {
    background: linear-gradient(45deg, #f9a13a, #e4316f 55%, #7b3fd1);
}
.fb i {
    background: #1f6fe5;
}
.dkh__to.fb svg {
    fill: #fff;
    stroke: none;
}
.dkh__ask {
    position: absolute;
    z-index: 4;
    left: 384px;
    top: 516px;
    width: 292px;
    display: flex;
    gap: 12px;
    padding: 14px 16px;
    border-radius: 16px;
    background: #fff;
    color: var(--ink);
    box-shadow: 0 30px 50px -20px rgba(3, 6, 28, 0.9);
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
    height: 76px;
}
.dkh__bar p {
    margin: 0;
    font: 400 14.5px/1.3 var(--f);
    color: #bcc4e2;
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
    color: #bcc4e2;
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
    background: #fff;
    color: var(--night);
}
.dkh__bar button:focus-visible {
    outline: 2px solid var(--mari);
    outline-offset: 2px;
}
.dkh__bar .dkh__play {
    display: grid;
    place-items: center;
    width: 40px;
    box-shadow: inset 0 0 0 1px rgba(255, 255, 255, 0.28);
}
.dkh__play svg {
    display: block;
    width: 18px;
    fill: none;
    stroke: currentColor;
    stroke-width: 2.4;
    stroke-linecap: round;
    stroke-linejoin: round;
}
.dk-page.deva .dkh__copy .dk-h1 {
    max-width: 10ch;
    font-size: clamp(44px, 5vw, 74px);
    line-height: 1.12;
}

@media (min-width: 1100px) and (max-width: 1339px) {
    .dkh__in {
        grid-template-columns: minmax(0, 1fr) 580px;
    }
    .dkh__stage {
        height: 566px;
    }
    .dkh__set {
        transform: scale(0.855);
        transform-origin: 0 0;
    }
}
@media (max-width: 1099px) {
    .dkh__in {
        grid-template-columns: minmax(0, 1fr);
        min-height: 0;
        padding-top: 128px;
        gap: 20px;
    }
    .dkh__copy .dk-h1 {
        max-width: 12ch;
    }
    .dkh__set {
        margin: 0 auto;
    }
    .dkh__bg::after {
        background:
            linear-gradient(180deg, rgba(10, 14, 44, 0.86) 24%, transparent 58%),
            linear-gradient(0deg, #0a0e2c 3%, rgba(10, 14, 44, 0.8) 16%, transparent 40%);
    }
    .dkh__bg img {
        object-position: 70% 100%;
    }
}
@media (max-width: 759px) {
    .dkh__set {
        left: 50%;
        margin-left: -340px;
    }
}
/* phone: the words, then both phones standing whole inside the screen, the light of the towns behind. The
   customer's message is a small bubble over the website it comes from; the owner's app stays free */
@media (max-width: 699px) {
    .dkh__in {
        padding-top: 100px;
        gap: 0;
    }
    .dkh__speaks {
        margin-bottom: 20px;
        font-size: 13.5px;
    }
    .dkh__copy .dk-h1 {
        max-width: 9ch;
        font-size: clamp(50px, 14.6vw, 72px);
    }
    .dk-page.deva .dkh__copy .dk-h1 {
        font-size: clamp(40px, 11.4vw, 56px);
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
        font-size: 13.5px;
    }
    .dkh__stage {
        position: relative;
    }
    .dkh__bg {
        left: 50%;
        right: auto;
        top: -330px;
        width: 100vw;
        height: 1010px;
        margin-left: -50vw;
        -webkit-mask-image: linear-gradient(180deg, transparent, #000 34%, #000 78%, transparent);
        mask-image: linear-gradient(180deg, transparent, #000 34%, #000 78%, transparent);
    }
    .dkh__bg img {
        object-position: 50% 0;
    }
    .dkh__bg .lit {
        -webkit-mask-image: radial-gradient(circle at 50% 52%, #000 calc(var(--spread) - 14%), transparent var(--spread));
        mask-image: radial-gradient(circle at 50% 52%, #000 calc(var(--spread) - 14%), transparent var(--spread));
    }
    .dkh__bg::after {
        background: linear-gradient(180deg, rgba(10, 14, 44, 0.6) 20%, transparent 40%);
    }
    .dkh__set {
        left: auto;
        width: 340px;
        height: 436px;
        margin: 34px auto 0;
    }
    .dkh__sun {
        left: 24px;
        top: 26px;
        width: 292px;
        height: 292px;
    }
    .dkh__app {
        --w: 192;
        left: 4px;
        top: 8px;
    }
    .dkh__site {
        --w: 152;
        left: 176px;
        top: 74px;
    }
    .dkh__post,
    .dkh__out {
        display: none;
    }
    /* the three places stand in a row over the second phone */
    .dkh__to {
        top: 20px;
        padding: 0;
        background: none;
        box-shadow: none;
        font-size: 0;
        gap: 0;
    }
    .dkh__to i {
        width: 36px;
        height: 36px;
        box-shadow: 0 10px 18px -8px rgba(3, 6, 28, 0.9);
    }
    .dkh__to.wa {
        left: 212px;
        top: 20px;
    }
    .dkh__to.ig {
        left: 254px;
        top: 20px;
    }
    .dkh__to.fb {
        left: 296px;
        top: 20px;
    }
    .dkh__ask {
        left: auto;
        right: 0;
        top: 292px;
        width: 158px;
        flex-direction: column;
        gap: 7px;
        padding: 11px 13px 12px;
        border-radius: 16px 16px 4px 16px;
        box-shadow: 0 20px 30px -14px rgba(3, 6, 28, 0.95);
        transform: translateY(10px) scale(0.92);
        transform-origin: 100% 100%;
    }
    .dkh__ask i {
        position: absolute;
        left: -9px;
        top: -9px;
        width: 28px;
        height: 28px;
        box-shadow: 0 0 0 2.5px #fff;
    }
    .dkh__ask svg {
        width: 15px;
    }
    .dkh__ask span {
        font-size: 13.5px;
        line-height: 1.38;
    }
    .dkh__ask b {
        padding-left: 12px;
        gap: 6px;
        margin-bottom: 3px;
        font-size: 13.5px;
    }
    .dkh__bar {
        height: auto;
        padding: 6px 0 18px;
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
    .dkh__tabs button {
        background: rgba(255, 255, 255, 0.08);
    }
    .dkh__bar .dkh__play {
        width: 44px;
    }
}
/* the narrowest phones: the set is wider than the words, so the bubble keeps off the screen's edge */
@media (max-width: 379px) {
    .dkh__ask {
        right: 18px;
    }
}
@media (min-width: 420px) and (max-width: 699px) {
    .dkh__set {
        width: 376px;
        height: 476px;
    }
    .dkh__app {
        --w: 212;
    }
    .dkh__site {
        --w: 168;
        left: 196px;
    }
    .dkh__sun {
        width: 330px;
        height: 330px;
    }
    .dkh__ask {
        top: 330px;
        width: 172px;
    }
    .dkh__to.wa {
        left: 238px;
    }
    .dkh__to.ig {
        left: 282px;
    }
    .dkh__to.fb {
        left: 326px;
    }
}
@media (prefers-reduced-motion: reduce) {
    .dkh .lit,
    .dkh__out path,
    .dkh__to,
    .dkh__ask {
        transition: none !important;
    }
}
</style>
