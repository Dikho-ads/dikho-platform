<script setup lang="ts">
// Why Dikho: not a list of promises but one customer's week. Priya sees a post, opens the website,
// asks, buys, reviews and hears from the shop again, and each step is made by the one before it. On a
// wide screen the six moments sit on one loop of light and she travels round it; on a phone the same
// story plays like a WhatsApp status, one moment at a time with bars on top. Tap any moment to go there.
const props = defineProps<{ firstPaid: number | null }>();
const { t, locale } = useI18n();
const lang = computed(() => (locale.value === 'hi' || locale.value === 'mr' ? locale.value : 'en') as 'en' | 'hi' | 'mr');
const root = ref<HTMLElement | null>(null);
const STAY = 4600;
const { beat, playing, reduced, toggle, goTo } = useBeats([STAY, STAY, STAY, STAY, STAY, STAY], { el: root, loop: true, still: 0 });

// The loop, in the drawing's own 1280×700: along the top, round the right end, back along the bottom.
const LOOP = 'M250 112H1030A238 238 0 0 1 1030 588H250A238 238 0 0 1 250 112Z';
const FAR = [0, 12.76, 25.52, 50, 62.76, 75.52]; // how far along it each moment is, in %
const MOMENTS = ['s1', 's2', 's3', 's4', 's5', 's6'] as const;
const STAR = 'M12 3.500l2.600 5.400 5.900.8-4.300 4.100 1 5.800L12 16.900l-5.200 2.700 1-5.800L3.500 9.700l5.900-.8z';

// Priya always goes forward round the loop (the short way back only when an earlier moment is picked).
const way = ref(0);
watch(beat, (now, before) => {
    let step = FAR[now]! - FAR[before]!;
    if (now === 0 && before === 5) step += 100;
    if (now === 5 && before === 0) step -= 100;
    way.value += step;
});
const move = (by: number) => goTo((beat.value + by + 6) % 6);
const price = computed(() => (props.firstPaid ? t('public.hero.freeAndPaid', { price: inr(props.firstPaid) }) : t('public.home.hero.notes.free')));
</script>

<template>
    <section class="dkw">
        <div class="dk-in">
            <header class="dkw__head">
                <h2 class="dk-h2">{{ t('public.home.story.title') }}</h2>
                <p class="dk-lead">{{ t('public.home.story.sub') }}</p>
            </header>

            <div ref="root" class="dkw__loop" :class="{ still: !playing }">
                <div class="dkw__bars" aria-hidden="true"><i v-for="n in 6" :key="n" :class="{ done: n - 1 < beat, now: n - 1 === beat }"><b></b></i></div>
                <p class="dkw__who" aria-hidden="true"><i>P</i><b>{{ t('public.home.story.who') }}</b></p>

                <svg class="dkw__path" viewBox="0 0 1280 700" aria-hidden="true">
                    <path :d="LOOP" />
                    <path class="glow" :d="LOOP" pathLength="100" :style="{ strokeDashoffset: 16 - way }" />
                    <path class="tail" :d="LOOP" pathLength="100" :style="{ strokeDashoffset: 16 - way }" />
                    <g class="dkw__priya" :style="{ offsetPath: `path('${LOOP}')`, offsetDistance: `${way}%` }"><circle r="19" /><text y="6.500" text-anchor="middle">P</text></g>
                </svg>

                <button v-for="(m, i) in MOMENTS" :key="m" type="button" class="dkw__at" :class="[m, { on: beat === i }]" :aria-label="t(`public.home.story.${m}.t`)" :aria-current="beat === i ? 'step' : undefined" @click="goTo(i)">
                    <LandingArtPost v-if="m === 's1'" kind="mobile" :lang="lang" />
                    <span v-else-if="m === 's2'" class="dkw__web"><small>/business/sai-mobile-point</small><img src="/images/site-designs/mobile_shop.jpg" width="312" height="416" alt="" loading="lazy" decoding="async" /></span>
                    <span v-else-if="m === 's3'" class="dkw__chat"><i><svg viewBox="0 0 24 24"><path d="M4 20l1.300-3.900A8 8 0 1 1 8 19z" /></svg></i><span>{{ t('public.home.press.shops.mobile.ask') }}<time>9:14</time></span></span>
                    <span v-else-if="m === 's4'" class="dkw__kept"><svg viewBox="0 0 44 62" aria-hidden="true"><rect x="2" y="2" width="40" height="58" rx="8" fill="#0b1030" /><rect x="5" y="5" width="34" height="52" rx="5" fill="#ff9a5a" /><path d="M5 38c10-10 22-4 34-16v30a5 5 0 0 1-5 5H10a5 5 0 0 1-5-5z" fill="#7a2f9a" /></svg><span><b>Galaxy A15 5G</b><small>{{ t('public.home.story.kept') }}</small></span></span>
                    <span v-else-if="m === 's5'" class="dkw__rev"><span><svg v-for="n in 5" :key="n" viewBox="0 0 24 24"><path :d="STAR" /></svg></span><b>{{ t('public.home.press.shops.mobile.who') }}</b><small>{{ t('public.landing.screen.rev.onSite') }}</small></span>
                    <span v-else class="dkw__bday"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20.500h16M5 20.500V14a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v6.500M5 16.500c1.800 1.400 3.200 1.400 4.700 0 1.500 1.400 3.100 1.400 4.600 0 1.500 1.400 2.900 1.400 4.700 0M12 12V8.500M12 6.200c-1-1-.9-2 0-3.200.9 1.200 1 2.200 0 3.200z" /></svg><b>{{ t('public.home.story.wish') }}</b><small>{{ t('public.home.press.shops.mobile.name') }}</small></span>
                </button>

                <div class="dkw__say">
                    <Transition name="dkw" mode="out-in">
                        <div :key="beat" aria-live="off">
                            <p>{{ t(`public.home.story.${MOMENTS[beat]}.at`) }}</p>
                            <h3>{{ t(`public.home.story.${MOMENTS[beat]}.t`) }}</h3>
                            <p>{{ t(`public.home.story.${MOMENTS[beat]}.d`) }}</p>
                        </div>
                    </Transition>
                </div>
                <div class="dkw__nav">
                    <button type="button" :aria-label="t('public.home.story.prev')" @click="move(-1)"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H6M11.500 6l-6 6 6 6" /></svg></button>
                    <button v-if="!reduced" type="button" :aria-label="playing ? t('public.home.press.pause') : t('public.home.press.play')" @click="toggle"><svg viewBox="0 0 24 24" aria-hidden="true"><path :d="playing ? 'M9 6.500v11M15 6.500v11' : 'M9 6l9 6-9 6z'" /></svg></button>
                    <button type="button" :aria-label="t('public.home.story.next')" @click="move(1)"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h13M12.500 6l6 6-6 6" /></svg></button>
                </div>
            </div>

            <div class="dkw__sum">
                <div>
                    <h3>{{ t('public.home.story.usual') }}</h3>
                    <ul><li v-for="n in 5" :key="n">{{ t(`public.home.story.u${n}`) }}</li></ul>
                </div>
                <div>
                    <h3>{{ t('public.home.story.one') }}</h3>
                    <p class="dkw__one">{{ t('public.home.story.oneT') }}</p>
                    <p>{{ price }}</p>
                </div>
            </div>
        </div>
    </section>
</template>

<style scoped>
.dkw {
    position: relative;
    background:
        radial-gradient(60% 46% at 50% 47%, rgba(84, 66, 190, 0.34), transparent 72%),
        radial-gradient(38% 30% at 86% 78%, rgba(247, 150, 62, 0.13), transparent 70%),
        #0a0e2c;
    color: #fff;
    padding: 104px 0 108px;
    overflow: clip;
}
.dkw svg {
    fill: none;
    stroke: currentColor;
    stroke-width: 2;
    stroke-linecap: round;
    stroke-linejoin: round;
}
.dkw__head {
    max-width: 900px;
    margin: 0 auto;
    text-align: center;
}
.dkw__head .dk-h2 {
    font-size: clamp(36px, 5vw, 72px);
}
.dk.deva .dkw__head .dk-h2 {
    font-size: clamp(32px, 4.2vw, 58px);
}
.dkw__head .dk-lead {
    max-width: 58ch;
    margin: 22px auto 0;
    color: #c3cae6;
}

/* the loop: everything inside is placed in the drawing's 1280 wide space (1cqw = 12.8) */
.dkw__loop {
    container-type: inline-size;
    position: relative;
    max-width: 1280px;
    aspect-ratio: 1280 / 700;
    margin: 128px auto 0;
}
.dkw__bars,
.dkw__who {
    display: none;
}
.dkw__path {
    position: absolute;
    z-index: 2;
    inset: 0;
    pointer-events: none;
    width: 100%;
    height: 100%;
    overflow: visible;
}
.dkw__path path {
    stroke: rgba(255, 255, 255, 0.17);
    stroke-width: 2;
}
.dkw__path .tail,
.dkw__path .glow {
    stroke: var(--mari);
    stroke-width: 4;
    stroke-dasharray: 16 84;
    transition: stroke-dashoffset 1.3s cubic-bezier(0.5, 0, 0.2, 1);
}
.dkw__path .glow {
    stroke-width: 20;
    opacity: 0.2;
}
.dkw__priya {
    offset-rotate: 0deg;
    transition: offset-distance 1.3s cubic-bezier(0.5, 0, 0.2, 1);
}
.dkw__priya circle {
    fill: var(--mari);
    stroke: #0a0e2c;
    stroke-width: 5;
}
.dkw__priya text {
    fill: var(--night);
    stroke: none;
    font: 700 19px/1 var(--f);
}

/* the six moments, each a real piece of the product */
.dkw__at {
    position: absolute;
    display: block;
    width: 19cqw;
    padding: 0;
    border: 0;
    background: none;
    color: var(--ink);
    text-align: left;
    cursor: pointer;
    opacity: 0.56;
    translate: -50% -50%;
    scale: 0.88;
    transition:
        opacity 0.5s ease,
        scale 0.6s var(--ease);
}
.dkw__at:hover {
    opacity: 0.85;
}
.dkw__at.on {
    opacity: 1;
    scale: 1;
}
.dkw__at:focus-visible {
    outline: 2px solid var(--mari);
    outline-offset: 6px;
    border-radius: 14px;
}
.dkw__at > * {
    box-shadow: 0 30px 44px -22px rgba(0, 2, 20, 0.95);
}
/* just outside the line, so Priya passes in front of them */
.dkw__at.s1 {
    left: 19.53%;
    top: 2.6%;
    width: 12.4cqw;
}
.dkw__at.s2 {
    left: 50%;
    top: 4.4%;
}
.dkw__at.s3 {
    left: 80.47%;
    top: 8%;
    width: 21cqw;
}
.dkw__at.s4 {
    left: 80.47%;
    top: 93.5%;
    width: 20cqw;
}
.dkw__at.s5 {
    left: 50%;
    top: 94%;
}
.dkw__at.s6 {
    left: 19.53%;
    top: 94%;
}
.dkw__web,
.dkw__chat,
.dkw__kept,
.dkw__rev,
.dkw__bday {
    display: block;
    border-radius: 16px;
    background: #fff;
    font: 400 15px/1.4 var(--f);
}
.dkw__web {
    overflow: hidden;
    height: calc(9.4cqw + 31px);
}
.dkw__web small {
    display: block;
    padding: 9px 8px;
    background: #e8ecf6;
    font: 500 12px/1 var(--f);
    white-space: nowrap;
    color: var(--ink-2);
    text-align: center;
}
.dkw__web img {
    display: block;
    width: 100%;
    height: auto;
}
.dkw__chat {
    display: flex;
    align-items: flex-start;
    gap: 11px;
    padding: 15px 16px;
    border-radius: 18px 18px 4px 18px;
}
.dkw__chat i {
    flex: none;
    display: grid;
    place-items: center;
    width: 34px;
    height: 34px;
    border-radius: 50%;
    background: #1fa855;
    color: #fff;
}
.dkw__chat svg {
    width: 18px;
}
.dkw__chat time {
    display: block;
    margin-top: 3px;
    font: 400 12px/1 var(--f);
    color: var(--ink-3);
}
.dkw__kept {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 13px 16px;
}
.dkw__kept svg {
    flex: none;
    width: 42px;
    stroke: none;
}
.dkw b {
    display: block;
    font-weight: 650;
}
.dkw small {
    font: 400 13.5px/1.4 var(--f);
    color: var(--ink-2);
}
.dkw__kept small {
    color: #14693d;
    font-weight: 500;
}
.dkw__rev {
    padding: 16px 18px;
}
.dkw__rev > span {
    display: flex;
    gap: 2px;
    margin-bottom: 7px;
}
.dkw__rev svg {
    width: 26px;
    fill: #f2a50c;
    stroke: none;
}
.dkw__bday {
    padding: 18px;
    background: linear-gradient(135deg, #2447c9, #14308f);
    color: #fff;
}
.dkw__bday svg {
    width: 34px;
    margin-bottom: 8px;
    color: #ffd23f;
    stroke-width: 1.7;
}
.dkw__bday b {
    font-size: 17px;
}
.dkw__bday small {
    color: #cfdaff;
}

/* what is happening, in the middle of the loop */
.dkw__say {
    position: absolute;
    left: 50%;
    top: 47.5%;
    width: 52cqw;
    translate: -50% -50%;
    text-align: center;
}
.dkw__say p {
    margin: 0;
    font: 500 16px/1.4 var(--f);
    color: var(--mari);
}
.dkw__say h3 {
    margin: 10px 0 0;
    font: 650 clamp(34px, 4.7cqw, 60px) / 1.02 var(--fp);
    font-stretch: 88%;
    letter-spacing: -0.02em;
    text-wrap: balance;
}
.dkw__say h3 + p {
    max-width: 46ch;
    margin: 14px auto 0;
    font: 400 17.5px/1.55 var(--f);
    color: #c9d0ea;
    text-wrap: balance;
}
.dk.deva .dkw__say h3 {
    font-size: clamp(30px, 3.9cqw, 50px);
    line-height: 1.18;
    letter-spacing: 0;
}
.dkw-enter-active,
.dkw-leave-active {
    transition:
        opacity 0.28s ease,
        translate 0.4s var(--ease);
}
.dkw-enter-from {
    opacity: 0;
    translate: 0 14px;
}
.dkw-leave-to {
    opacity: 0;
}
.dkw__nav {
    position: absolute;
    left: 50%;
    top: 70.5%;
    display: flex;
    gap: 8px;
    translate: -50% 0;
}
.dkw__nav button {
    display: grid;
    place-items: center;
    width: 42px;
    height: 42px;
    border: 0;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.09);
    color: #fff;
    cursor: pointer;
    transition: background 0.2s;
}
.dkw__nav button:hover {
    background: rgba(255, 255, 255, 0.2);
}
.dkw__nav button:focus-visible {
    outline: 2px solid var(--mari);
    outline-offset: 2px;
}
.dkw__nav svg {
    width: 18px;
}

/* the usual way against one app */
.dkw__sum {
    display: grid;
    grid-template-columns: minmax(0, 1.2fr) minmax(0, 1fr);
    gap: 40px 96px;
    margin-top: 104px;
}
.dkw__sum h3 {
    margin: 0 0 16px;
    font: 500 16px/1.3 var(--f);
    color: #a9b1cf;
}
.dkw__sum ul {
    display: flex;
    flex-wrap: wrap;
    gap: 8px 26px;
    margin: 0;
    padding: 0;
    list-style: none;
    font: 650 clamp(22px, 2.1vw, 30px) / 1.24 var(--fp);
    font-stretch: 88%;
    color: #8790b6;
}
.dkw__sum li {
    background: linear-gradient(var(--mari), var(--mari)) 0 58% / 100% 2px no-repeat;
}
.dkw__sum p {
    margin: 12px 0 0;
    font: 400 16.5px/1.5 var(--f);
    color: #c3cae6;
}
.dkw__sum .dkw__one {
    margin: -6px 0 0;
    font: 650 clamp(38px, 4.2vw, 60px) / 1 var(--fp);
    font-stretch: 88%;
    letter-spacing: -0.02em;
    color: #fff;
    text-wrap: balance;
}
.dk.deva .dkw__one {
    font-size: clamp(32px, 3.4vw, 48px);
    line-height: 1.18;
    letter-spacing: 0;
}

@media (min-width: 1020px) and (max-width: 1279px) {
    .dkw__web small {
        font-size: 11px;
    }
    .dkw__kept {
        padding: 17px 12px 11px;
        gap: 11px;
    }
    .dkw__kept svg {
        width: 34px;
    }
    .dkw__kept b {
        white-space: nowrap;
    }
}

/* small screens: the same story as a WhatsApp status, one moment at a time */
@media (max-width: 1019px) {
    .dkw {
        padding: 76px 0 80px;
    }
    .dkw__loop {
        display: flex;
        flex-direction: column;
        max-width: 560px;
        aspect-ratio: auto;
        height: 594px;
        margin-top: 40px;
        padding: 16px 20px 20px;
        border-radius: 24px;
        background:
            radial-gradient(90% 46% at 50% 42%, rgba(255, 176, 74, 0.28), transparent),
            linear-gradient(180deg, #202a72, #151b4d);
    }
    .dkw__path {
        display: none;
    }
    .dkw__bars {
        display: flex;
        gap: 5px;
    }
    .dkw__bars i {
        flex: 1;
        height: 3px;
        border-radius: 2px;
        background: rgba(255, 255, 255, 0.28);
        overflow: hidden;
    }
    .dkw__bars b {
        display: block;
        width: 0;
        height: 100%;
        background: #fff;
    }
    .dkw__bars .done b {
        width: 100%;
    }
    .dkw__bars .now b {
        width: 100%;
        transform-origin: 0 50%;
        animation: dkw-bar 4.6s linear both;
    }
    .still .dkw__bars .now b {
        animation: none;
    }
    @keyframes dkw-bar {
        from {
            transform: scaleX(0);
        }
    }
    .dkw__who {
        display: flex;
        align-items: center;
        gap: 11px;
        margin: 16px 0 0;
        font: 400 15px/1.2 var(--f);
    }
    .dkw__who i {
        display: grid;
        place-items: center;
        width: 36px;
        height: 36px;
        border-radius: 50%;
        background: var(--mari);
        color: var(--night);
        font: 700 16px/1 var(--f);
    }
    .dkw__at.dkw__at {
        left: 50%;
        top: 204px;
        width: 252px;
        opacity: 0;
        scale: 0.9;
        visibility: hidden;
        pointer-events: none;
        transition:
            opacity 0.3s ease,
            scale 0.5s var(--ease);
    }
    .dkw__at.dkw__at.s1 {
        width: 176px;
    }
    .dkw__at.dkw__at.on {
        opacity: 1;
        scale: 1;
        visibility: visible;
    }
    .dkw__web {
        height: 246px;
    }
    .dkw__say {
        position: static;
        width: auto;
        margin-top: auto;
        translate: none;
        text-align: left;
    }
    .dkw__say > div {
        min-height: 164px;
    }
    .dkw__say h3,
    .dk.deva .dkw__say h3 {
        margin-top: 6px;
        font-size: 30px;
    }
    .dkw__say h3 + p {
        margin: 9px 0 0;
        font-size: 16px;
        text-wrap: pretty;
    }
    .dkw__nav {
        position: static;
        margin-top: 10px;
        translate: none;
    }
    .dkw__nav button {
        width: 46px;
        height: 46px;
    }
    .dkw__nav button:last-child {
        margin-left: auto;
        background: #fff;
        color: var(--night);
    }
    .dkw__sum {
        grid-template-columns: minmax(0, 1fr);
        margin-top: 64px;
    }
}
@media (max-width: 699px) {
    .dkw__head {
        text-align: left;
    }
    .dkw__head .dk-lead {
        margin-left: 0;
    }
}
@media (max-width: 599px) {
    .dkw__loop {
        margin-inline: calc(var(--gut) * -1 + 8px);
        max-width: none;
    }
    .dkw__sum ul {
        display: grid;
        gap: 7px;
        justify-items: start;
    }
}
@media (prefers-reduced-motion: reduce) {
    .dkw *,
    .dkw__bars .now b {
        animation: none !important;
        transition: none !important;
    }
}
</style>
