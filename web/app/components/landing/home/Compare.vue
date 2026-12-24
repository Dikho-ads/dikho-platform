<script setup lang="ts">
// The problem and the answer: drag the line to compare an owner's phone without Dikho (unanswered
// questions, a poster not started) with the same phone with Dikho. The line runs through the whole
// section: on its left the towns of the hero are dark, on its right they are lit. The lists say it in
// words. The line moves once by itself when the section comes on screen.
const { t } = useI18n();
const ITEMS = ['poster', 'lang', 'price', 'review', 'online'];
const root = ref<HTMLElement | null>(null);
const seen = useInView(root, { margin: '0px 0px -35% 0px' });
const x = ref(50);
const easing = ref(false);
let touched = false;
watch(seen, (now) => {
    if (!now || touched || window.matchMedia?.('(prefers-reduced-motion: reduce)').matches) return;
    x.value = 88;
    setTimeout(() => {
        if (touched) return;
        easing.value = true;
        x.value = 34;
        setTimeout(() => (easing.value = false), 1700);
    }, 700);
});
function onInput(e: Event) {
    touched = true;
    easing.value = false;
    x.value = Number((e.target as HTMLInputElement).value);
}
const CHATS = [
    { n: 'unknown', m: 'm1', at: '9:40', c: 4 },
    { n: 'n2', m: 'm2', at: '9:12', c: 1 },
    { n: 'unknown', m: 'm3', at: '8:55', c: 2 },
    { n: 'n4', m: 'm4', at: '8:31', c: 3 },
];
</script>

<template>
    <section class="dkc" :class="{ easing }" :style="{ '--n': x }">
        <div class="dkc__bg" aria-hidden="true">
            <img class="dark" src="/images/landing/night-town.webp" width="1920" height="880" alt="" loading="lazy" decoding="async" />
            <img class="lit" src="/images/landing/night-town.webp" width="1920" height="880" alt="" loading="lazy" decoding="async" />
            <i class="dkc__beam"></i>
        </div>
        <div class="dk-in dkc__in">
            <header class="dkc__head">
                <h2 class="dk-h2">{{ t('public.home.chores.title') }}</h2>
                <p class="dk-lead">{{ t('public.home.chores.solTitle') }} {{ t('public.home.chores.solSub') }}</p>
            </header>

            <div ref="root" class="dkc__grid">
                <div class="dkc__side own">
                    <h3>{{ t('public.home.compare.own') }}</h3>
                    <ul>
                        <li v-for="id in ITEMS" :key="id"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 12h10" /></svg>{{ t(`public.home.chores.items.${id}.todo`) }}</li>
                    </ul>
                </div>

                <div class="dkc__phone">
                    <LandingArtPhone tone="ink" :status="false">
                        <!-- with Dikho -->
                        <div class="dkc__scr" aria-hidden="true"><div class="dkc__st"><span>10:15</span></div><LandingArtAppHome shop="mobile" shared asked /></div>
                        <!-- without -->
                        <div class="dkc__scr before" aria-hidden="true">
                            <div class="dkc__st"><span>10:15</span></div>
                            <b class="dkc__h">{{ t('public.home.compare.head') }}</b>
                            <p class="dkc__miss"><svg viewBox="0 0 24 24"><path d="M5 4h4l2 5-2.500 1.500a11 11 0 0 0 5 5L15 13l5 2v4a1 1 0 0 1-1 1A15 15 0 0 1 4 5a1 1 0 0 1 1-1z" /></svg>{{ t('public.home.compare.missed') }}</p>
                            <div v-for="(c, i) in CHATS" :key="i" class="dkc__chat"><i><svg viewBox="0 0 24 24"><circle cx="12" cy="9" r="4" /><path d="M4.500 20a7.500 7.500 0 0 1 15 0z" /></svg></i><span><b>{{ t(`public.home.compare.${c.n}`) }}</b>{{ t(`public.home.compare.${c.m}`) }}</span><em>{{ c.at }}<u>{{ c.c }}</u></em></div>
                            <div class="dkc__note"><span></span><div><b>{{ t('public.home.compare.poster') }}</b>{{ t('public.home.compare.notyet') }}</div></div>
                        </div>
                    </LandingArtPhone>
                    <span class="dkc__line" aria-hidden="true"><i><svg viewBox="0 0 24 24"><path d="M9 7l-5 5 5 5M15 7l5 5-5 5" /></svg></i></span>
                    <input type="range" min="4" max="96" step="1" :value="x" :aria-label="t('public.home.compare.slide')" @input="onInput" />
                </div>

                <div class="dkc__side with">
                    <h3>{{ t('public.home.chores.with') }}</h3>
                    <ul>
                        <li v-for="id in ITEMS" :key="id"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6.500 12.500l3.500 3.500 7.500-8" /></svg>{{ t(`public.home.chores.items.${id}.done`) }}</li>
                    </ul>
                </div>
            </div>
        </div>
    </section>
</template>

<style scoped>
.dkc {
    /* where the line is, from the middle of the screen: the phone's glass is 282px wide */
    --glass: 282;
    --x: calc(50% + (var(--n) - 50) * var(--glass) * 0.01px);
    position: relative;
    z-index: 1;
    isolation: isolate;
    background: #0a0e2c;
    color: #fff;
}
.dkc__bg {
    position: absolute;
    z-index: -1;
    inset: 0;
    overflow: hidden;
}
.dkc__bg img {
    position: absolute;
    inset: 0;
    display: block;
    width: 100%;
    height: 100%;
    object-fit: cover;
}
.dkc__bg .dark {
    opacity: 0.34;
    filter: grayscale(0.85) brightness(0.55);
}
.dkc__bg .lit {
    clip-path: inset(0 0 0 var(--x));
    filter: brightness(1.5);
}
.dkc__bg::after {
    content: '';
    position: absolute;
    inset: 0;
    background:
        linear-gradient(180deg, #0a0e2c, rgba(10, 14, 44, 0.78) 26%, rgba(10, 14, 44, 0.1) 60%, transparent),
        linear-gradient(270deg, rgba(10, 14, 44, 0.62), rgba(10, 14, 44, 0.56) 30%, transparent 48%);
}
/* the line of the phone, carried through the section */
.dkc__beam {
    position: absolute;
    z-index: 1;
    top: 0;
    bottom: 0;
    left: var(--x);
    width: 2px;
    margin-left: -1px;
    background: linear-gradient(180deg, transparent 30%, rgba(247, 179, 43, 0.8) 54%);
}
.dkc__in {
    padding-top: 92px;
}
.dkc__head {
    max-width: 1080px;
    margin: 0 auto;
    text-align: center;
}
.dkc__head .dk-lead {
    max-width: 58ch;
    margin: 20px auto 0;
    color: #c9d0ea;
}
.dkc__grid {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 300px minmax(0, 1fr);
    align-items: center;
    gap: clamp(36px, 7vw, 104px);
    margin-top: 60px;
}
.dkc__side h3 {
    margin: 0 0 10px;
    font: 600 17px/1.3 var(--f);
}
.dkc__side ul {
    margin: 0;
    padding: 0;
    list-style: none;
}
.dkc__side li {
    display: flex;
    gap: 14px;
    min-height: 72px;
    align-items: center;
    padding: 12px 0;
    border-top: 1px solid rgba(255, 255, 255, 0.16);
    font: 400 17px/1.42 var(--f);
}
.dkc__side svg {
    flex: none;
    width: 26px;
    height: 26px;
    padding: 5px;
    border-radius: 50%;
    fill: none;
    stroke: currentColor;
    stroke-width: 2.8;
    stroke-linecap: round;
    stroke-linejoin: round;
}
.own {
    padding-bottom: 84px;
}
.own h3,
.own li {
    color: #a9b1cf;
}
.own svg {
    background: rgba(255, 255, 255, 0.1);
}
.with {
    padding-bottom: 84px;
}
.with li {
    font-weight: 500;
}
.with svg {
    background: var(--mari);
    color: var(--night);
}

/* the phone stands over the edge of the next section */
.dkc__phone {
    position: relative;
    margin-bottom: -76px;
    color: var(--ink);
}
.dkc__phone :deep(.lph) {
    --w: 300;
}
.dkc__scr {
    position: absolute;
    inset: 0;
    display: flex;
    flex-direction: column;
    background: #f6f7fc;
}
.dkc__scr.before {
    padding: 0 15px;
    background: #fff;
    clip-path: inset(0 calc(100% - var(--n) * 1%) 0 0);
}
.dkc__st {
    flex: none;
    height: 38px;
    padding: 13px 10px 0 24px;
    font: 600 13px/1 var(--f);
}
.before .dkc__st {
    padding-left: 9px;
}
.dkc__h {
    margin: 6px 2px 10px;
    font: 700 24px/1.2 var(--f);
    letter-spacing: -0.02em;
}
.dkc__miss {
    display: flex;
    align-items: center;
    gap: 9px;
    margin: 0 0 6px;
    padding: 11px 12px;
    border-radius: 12px;
    background: #fdecec;
    color: #b4232a;
    font: 600 13.5px/1.2 var(--f);
}
.dkc__miss svg {
    width: 17px;
    fill: currentColor;
}
.dkc__chat {
    display: flex;
    align-items: center;
    gap: 11px;
    padding: 11px 2px;
    border-bottom: 1px solid #edf0f6;
}
.dkc__chat i {
    flex: none;
    display: grid;
    place-items: end center;
    width: 42px;
    height: 42px;
    border-radius: 50%;
    background: #e3e7f1;
    overflow: hidden;
}
.dkc__chat i svg {
    width: 34px;
    fill: #aab3c9;
}
.dkc__chat span {
    flex: 1;
    min-width: 0;
    font: 400 13px/1.4 var(--f);
    color: #5d6585;
}
.dkc__chat b,
.dkc__note b {
    display: block;
    font: 600 14px/1.3 var(--f);
    color: #26304a;
}
.dkc__chat em {
    display: grid;
    justify-items: end;
    gap: 5px;
    font: 400 11.5px/1 var(--f);
    color: #8b93ad;
}
.dkc__chat u {
    display: grid;
    place-items: center;
    min-width: 20px;
    height: 20px;
    border-radius: 10px;
    background: #1fa855;
    color: #fff;
    font: 600 11.5px/1 var(--f);
    text-decoration: none;
}
.dkc__note {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-top: 14px;
    padding: 12px;
    border-radius: 14px;
    border: 1.5px dashed #c9d0e2;
    font: 400 13px/1.4 var(--f);
    color: #5d6585;
}
.dkc__note span {
    flex: none;
    width: 46px;
    height: 58px;
    border-radius: 6px;
    background: #eef1f8;
}
/* the dividing line and the invisible slider over the screen */
.dkc__line {
    position: absolute;
    z-index: 2;
    top: 9px;
    bottom: 9px;
    left: calc(50% + (var(--n) - 50) * var(--glass) * 0.01px);
    width: 2px;
    margin-left: -1px;
    background: var(--mari);
    pointer-events: none;
}
.dkc__line i {
    position: absolute;
    left: 50%;
    top: 58%;
    display: grid;
    place-items: center;
    width: 46px;
    height: 46px;
    margin: -23px 0 0 -23px;
    border-radius: 50%;
    background: var(--mari);
    box-shadow: 0 10px 22px -8px rgba(13, 19, 51, 0.6);
}
.dkc__line svg {
    width: 24px;
    fill: none;
    stroke: var(--night);
    stroke-width: 2.4;
    stroke-linecap: round;
    stroke-linejoin: round;
}
.dkc__phone input {
    position: absolute;
    z-index: 3;
    inset: 0;
    width: 100%;
    height: 100%;
    margin: 0;
    opacity: 0;
    cursor: ew-resize;
    touch-action: pan-y;
}
.dkc__phone:has(input:focus-visible) .dkc__line i {
    outline: 3px solid var(--ink);
    outline-offset: 3px;
}
.easing .before,
.easing .lit,
.easing .dkc__beam,
.easing .dkc__line {
    transition:
        clip-path 1.6s cubic-bezier(0.5, 0, 0.2, 1),
        left 1.6s cubic-bezier(0.5, 0, 0.2, 1);
}

@media (max-width: 899px) {
    .dkc__in {
        padding-top: 72px;
        padding-bottom: 64px;
    }
    .dkc__head {
        text-align: left;
    }
    .dkc__head .dk-lead {
        margin-left: 0;
    }
    .dkc__grid {
        grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
        gap: 44px 36px;
        margin-top: 40px;
    }
    .dkc__phone {
        grid-column: 1 / -1;
        grid-row: 1;
        justify-self: center;
        margin: 0;
    }
    .own,
    .with {
        padding: 0;
    }
    .dkc__bg::after {
        background: linear-gradient(180deg, #0a0e2c, rgba(10, 14, 44, 0.7) 26%, rgba(10, 14, 44, 0.3) 44%, rgba(10, 14, 44, 0.84) 66%);
    }
    .dkc__beam {
        background: linear-gradient(180deg, transparent 18%, rgba(247, 179, 43, 0.75) 40%, transparent 66%);
    }
}
@media (max-width: 599px) {
    .dkc {
        --glass: 253;
    }
    .dkc__grid {
        grid-template-columns: minmax(0, 1fr);
        gap: 34px;
    }
    .dkc__phone :deep(.lph) {
        --w: 268;
    }
    /* on a phone the answer comes first; the pains are already on the screen above */
    .own {
        display: none;
    }
    .dkc__side li {
        min-height: 60px;
        font-size: 16px;
    }
}
</style>
