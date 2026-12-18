<script setup lang="ts">
// The owner's Home screen in the landing hero, played as a short day at the shop. The parent owns
// the clock (useBeats) and passes `beat`; see HERO_BEATS in HeroStage.vue for what each beat is:
//  0 Home · 1 enquiry arrives · 2 tap reply · 3 replied
//  4-6 today's post builds · 7 tap share · 8 share targets · 9 shared
//  10 review arrives · 11 tap "show on website" · 12 added · 13 website visits count up
const props = withDefaults(defineProps<{ beat: number; visits?: number }>(), { visits: 412 });
const { t, locale } = useI18n();

const b = computed(() => props.beat);
const left = computed(() => 3 - Number(b.value >= 3) - Number(b.value >= 9) - Number(b.value >= 12));
const enq = computed(() => (b.value >= 3 ? 'done' : b.value === 2 ? 'tap' : b.value === 1 ? 'new' : 'idle'));
const post = computed(() => (b.value >= 9 ? 'done' : b.value >= 4 ? 'open' : 'idle'));
const rev = computed(() => (b.value >= 12 ? 'done' : b.value >= 10 ? 'open' : 'idle'));
const posterReveal = computed(() => (b.value >= 6 ? 2 : b.value >= 5 ? 1 : 0));
const posterLang = computed(() => (['hi', 'mr'].includes(locale.value) ? (locale.value as 'hi' | 'mr') : 'en'));

// Website visits come from the parent so the floating chart beside the phone shows the same number.
const visits = computed(() => props.visits);

const I = {
    chat: 'M4 20l1.3-3.9A8 8 0 1 1 8 19z',
    image: 'M4 5h16v14H4zM4 15l4.5-4.5L13 15l2.5-2.5L20 17M15 9h.01',
    star: 'M12 3.5l2.6 5.4 5.9.8-4.3 4.1 1 5.8L12 16.9 6.8 19.6l1-5.8L3.5 9.7l5.9-.8z',
    globe: 'M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18z',
    check: 'M5 12.5l4.5 4.5L19 7.5',
    bell: 'M6 16V11a6 6 0 0 1 12 0v5l1.5 2h-15zM10 20.5a2 2 0 0 0 4 0',
    share: 'M18 8a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM6 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM18 22a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM8.6 13.5l6.8 4M15.4 6.5l-6.8 4',
    camera: 'M4 8h3l2-3h6l2 3h3v11H4zM12 17a4 4 0 1 0 0-8 4 4 0 0 0 0 8z',
    people: 'M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM2 21a7 7 0 0 1 14 0M17 4a4 4 0 0 1 0 7M22 21a7 7 0 0 0-4.5-6.5',
};
</script>

<template>
    <div class="dh" aria-hidden="true">
        <!-- notification -->
        <div class="dh-toast" :class="{ on: b === 1 || b === 2 }">
            <span class="dh-toast__ico"><Logo variant="square" :width="24" :height="24" radius="26%" /></span>
            <span class="dh-toast__txt">
                <b>{{ t('public.landing.demo.toast') }}</b>
                <span>{{ t('public.landing.screen.enq.priya') }}: {{ t('public.landing.demo.enqMsg') }}</span>
            </span>
            <span class="dh-toast__when">{{ t('public.landing.demo.now') }}</span>
        </div>

        <header class="dh-bar">
            <Logo variant="square" :width="24" :height="24" radius="26%" />
            <span class="dh-bar__title">{{ t('public.landing.demo.home') }}</span>
            <span class="dh-bar__bell"><svg viewBox="0 0 24 24"><path :d="I.bell" /></svg><i v-if="b === 1 || b === 2"></i></span>
        </header>

        <div class="dh-hello">
            <h4>{{ t('public.landing.demo.hello') }}</h4>
            <p :class="{ done: left === 0 }">
                <svg v-if="left === 0" viewBox="0 0 24 24"><path :d="I.check" /></svg>{{ left === 0 ? t('public.landing.demo.allDone') : t('public.landing.demo.left', { n: left }, left) }}
            </p>
        </div>

        <div class="dh-list">
            <!-- enquiry -->
            <article class="dc" :class="'s-' + enq">
                <template v-if="enq !== 'done'">
                    <div class="dc__row">
                        <span class="dc__bub wa"><svg viewBox="0 0 24 24"><path :d="I.chat" /></svg><i v-if="enq === 'new' || enq === 'tap'"></i></span>
                        <span class="dc__txt"><b>{{ t('public.landing.demo.enqTitle') }}</b><span>{{ t('public.landing.demo.enqMsg') }}</span></span>
                    </div>
                    <span class="dc__btn wa" :class="{ tap: enq === 'tap' }"><svg viewBox="0 0 24 24"><path :d="I.chat" /></svg>{{ t('public.landing.demo.reply') }}</span>
                </template>
                <div v-else class="dc__done"><svg viewBox="0 0 24 24"><path :d="I.check" /></svg>{{ t('public.landing.demo.replied') }}</div>
            </article>

            <!-- today's post -->
            <article class="dc" :class="'s-' + post">
                <template v-if="post !== 'done'">
                    <div class="dc__row">
                        <span class="dc__bub acc"><svg viewBox="0 0 24 24"><path :d="I.image" /></svg></span>
                        <span class="dc__txt"><b>{{ t('public.landing.demo.postTitle') }}</b></span>
                    </div>
                    <div class="dc__post" :class="{ open: post === 'open' }">
                        <LandingDemoPoster :lang="posterLang" :reveal="posterReveal" :width="118" />
                        <div class="dc__post-side">
                            <span class="dc__btn ink" :class="{ tap: b === 7 }"><svg viewBox="0 0 24 24"><path :d="I.share" /></svg>{{ t('public.landing.demo.share') }}</span>
                            <div class="dc__targets" :class="{ on: b >= 8 }">
                                <span class="g"><svg viewBox="0 0 24 24"><path :d="I.chat" /></svg>Status</span>
                                <span class="p"><svg viewBox="0 0 24 24"><path :d="I.camera" /></svg>Instagram</span>
                                <span class="bl"><svg viewBox="0 0 24 24"><path :d="I.people" /></svg>Facebook</span>
                            </div>
                        </div>
                    </div>
                </template>
                <div v-else class="dc__done"><svg viewBox="0 0 24 24"><path :d="I.check" /></svg>{{ t('public.landing.demo.shared') }}</div>
            </article>

            <!-- review -->
            <article class="dc" :class="'s-' + rev">
                <template v-if="rev !== 'done'">
                    <div class="dc__row">
                        <span class="dc__bub amber"><svg viewBox="0 0 24 24"><path :d="I.star" /></svg></span>
                        <span class="dc__txt"><b>{{ t('public.landing.demo.revTitle') }}</b></span>
                    </div>
                    <div class="dc__rev" :class="{ open: rev === 'open' }">
                        <span class="dc__stars"><svg v-for="i in 5" :key="i" viewBox="0 0 24 24" :style="{ transitionDelay: i * 90 + 'ms' }"><path :d="I.star" /></svg></span>
                        <p>“{{ t('public.landing.demo.revText') }}”</p>
                        <span class="dc__switch" :class="{ on: b >= 11, tap: b === 11 }"><span>{{ t('public.landing.demo.showOnSite') }}</span><i></i></span>
                    </div>
                </template>
                <div v-else class="dc__done"><svg viewBox="0 0 24 24"><path :d="I.check" /></svg>{{ t('public.landing.demo.revDone') }}</div>
            </article>
        </div>

        <div class="dh-week" :class="{ hide: post === 'open' }">
            <span><b>9</b>{{ t('public.landing.demo.weekEnq') }}</span>
            <span><b>37</b>{{ t('public.landing.demo.weekTaps') }}</span>
        </div>

        <!-- website -->
        <div class="dh-site" :class="{ hot: b === 13 }">
            <span class="dc__bub violet"><svg viewBox="0 0 24 24"><path :d="I.globe" /></svg></span>
            <span class="dh-site__txt"><b>{{ t('public.landing.demo.site') }}</b><span class="dh-site__live">{{ t('public.landing.demo.live') }}</span></span>
            <span class="dh-site__num"><b>{{ visits }}</b><span>{{ t('public.landing.demo.visits') }}</span></span>
        </div>
    </div>
</template>

<style scoped>
.dh {
    position: absolute;
    inset: 0;
    padding: 4px 14px 14px;
    display: flex;
    flex-direction: column;
    gap: 10px;
    font: 400 13px/1.35 var(--f);
    color: #0f172a;
}
svg {
    fill: none;
    stroke: currentColor;
    stroke-width: 1.8;
    stroke-linecap: round;
    stroke-linejoin: round;
}

/* notification */
.dh-toast {
    position: absolute;
    left: 10px;
    right: 10px;
    top: -2px;
    z-index: 5;
    display: flex;
    gap: 10px;
    align-items: flex-start;
    padding: 10px 12px;
    border-radius: 18px;
    background: rgba(255, 255, 255, 0.92);
    backdrop-filter: blur(10px);
    box-shadow:
        0 0 0 1px rgba(15, 23, 42, 0.06),
        0 14px 30px -12px rgba(15, 23, 42, 0.4);
    transform: translateY(-120%);
    opacity: 0;
    transition:
        transform 0.5s var(--ease),
        opacity 0.3s;
}
.dh-toast.on {
    transform: translateY(0);
    opacity: 1;
}
.dh-toast__ico {
    flex: 0 0 auto;
}
.dh-toast__txt {
    flex: 1;
    min-width: 0;
    display: flex;
    flex-direction: column;
    gap: 2px;
    font-size: 12px;
    color: #334155;
}
.dh-toast__txt b {
    font-weight: 650;
    color: #0f172a;
}
.dh-toast__when {
    font-size: 11px;
    color: #94a3b8;
}

.dh-bar {
    display: flex;
    align-items: center;
    gap: 8px;
    height: 34px;
}
.dh-bar__title {
    flex: 1;
    font: 650 15px/1 var(--f);
}
.dh-bar__bell {
    position: relative;
    width: 20px;
    height: 20px;
    color: #334155;
}
.dh-bar__bell i {
    position: absolute;
    right: 1px;
    top: 0;
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: #f2a007;
    box-shadow: 0 0 0 2px #f8fafc;
}

.dh-hello h4 {
    margin: 0;
    font: 700 21px/1.15 var(--fp);
    font-stretch: 88%;
    letter-spacing: -0.01em;
}
.dh-hello p {
    margin: 3px 0 0;
    display: flex;
    align-items: center;
    gap: 5px;
    color: #be123c;
    font-weight: 500;
    font-size: 12.5px;
}
.dh-hello p.done {
    color: #15803d;
}
.dh-hello p svg {
    width: 15px;
    height: 15px;
    stroke-width: 2.4;
}

.dh-list {
    display: flex;
    flex-direction: column;
    gap: 8px;
}
.dc {
    background: #fff;
    border-radius: 14px;
    box-shadow: 0 0 0 1px #e2e8f0;
    padding: 11px 12px;
    display: flex;
    flex-direction: column;
    gap: 9px;
    transition:
        box-shadow 0.3s,
        background 0.3s;
}
.dc.s-new,
.dc.s-tap {
    box-shadow:
        0 0 0 1.5px #16a34a,
        0 8px 20px -12px rgba(22, 163, 74, 0.5);
}
.dc.s-open {
    box-shadow:
        0 0 0 1px #cbd5e1,
        0 10px 24px -14px rgba(15, 23, 42, 0.35);
}
.dc.s-done {
    padding: 9px 12px;
    background: #f0fdf4;
    box-shadow: 0 0 0 1px #bbf7d0;
}
.dc__row {
    display: flex;
    gap: 10px;
    align-items: flex-start;
}
.dc__bub {
    position: relative;
    flex: 0 0 30px;
    height: 30px;
    border-radius: 9px;
    display: grid;
    place-items: center;
}
.dc__bub svg {
    width: 16px;
    height: 16px;
}
.dc__bub i {
    position: absolute;
    top: -3px;
    right: -3px;
    width: 9px;
    height: 9px;
    border-radius: 50%;
    background: #16a34a;
    box-shadow: 0 0 0 2px #fff;
    animation: dh-ping 1.2s ease-out infinite;
}
.dc__bub.wa {
    background: #dcfce7;
    color: #15803d;
}
.dc__bub.acc {
    background: #fef3dc;
    color: #8a5300;
}
.dc__bub.amber {
    background: #fdf0d2;
    color: #b45309;
}
.dc__bub.violet {
    background: #efeafe;
    color: #6d3fd6;
}
.dc__txt {
    flex: 1;
    min-width: 0;
    display: flex;
    flex-direction: column;
    gap: 2px;
    padding-top: 1px;
}
.dc__txt b {
    font-weight: 650;
    font-size: 13.5px;
}
.dc__txt span {
    color: #475569;
    font-size: 12.5px;
}
.dc__btn {
    position: relative;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    height: 34px;
    padding: 0 12px;
    border-radius: 10px;
    font: 600 12.5px/1 var(--f);
    color: #fff;
    transition: transform 0.15s;
}
.dc__btn svg {
    width: 15px;
    height: 15px;
}
.dc__btn.wa {
    background: #16a34a;
}
.dc__btn.ink {
    background: #0f172a;
}
/* a fingertip pressing the button */
.tap {
    transform: scale(0.97);
}
.tap::after {
    content: '';
    position: absolute;
    left: 50%;
    top: 50%;
    width: 30px;
    height: 30px;
    margin: -15px 0 0 -15px;
    border-radius: 50%;
    background: rgba(15, 23, 42, 0.22);
    box-shadow: 0 0 0 2px rgba(255, 255, 255, 0.9);
    animation: dh-tap 0.9s var(--ease) both;
}
.dc__done {
    display: flex;
    align-items: center;
    gap: 8px;
    color: #15803d;
    font-weight: 600;
    font-size: 12.5px;
    animation: dh-in 0.4s var(--ease) both;
}
.dc__done svg {
    width: 16px;
    height: 16px;
    stroke-width: 2.4;
}

/* post */
.dc__post {
    display: grid;
    grid-template-columns: 118px 1fr;
    gap: 12px;
    align-items: start;
    max-height: 0;
    opacity: 0;
    overflow: hidden;
    transition:
        max-height 0.5s var(--ease),
        opacity 0.3s;
}
.dc__post.open {
    max-height: 160px;
    opacity: 1;
}
.dc__post-side {
    display: flex;
    flex-direction: column;
    gap: 8px;
    padding-top: 2px;
}
.dc__targets {
    display: flex;
    flex-direction: column;
    gap: 5px;
}
.dc__targets span {
    display: flex;
    align-items: center;
    gap: 6px;
    height: 24px;
    padding: 0 8px;
    border-radius: 8px;
    font: 600 11px/1 var(--f);
    opacity: 0;
    transform: translateX(-6px);
    transition:
        opacity 0.3s,
        transform 0.35s var(--ease);
}
.dc__targets span svg {
    width: 13px;
    height: 13px;
}
.dc__targets.on span {
    opacity: 1;
    transform: none;
}
.dc__targets.on span:nth-child(2) {
    transition-delay: 0.08s;
}
.dc__targets.on span:nth-child(3) {
    transition-delay: 0.16s;
}
.dc__targets .g {
    background: #dcfce7;
    color: #15803d;
    box-shadow: inset 0 0 0 1.5px #16a34a;
}
.dc__targets .p {
    background: #fce7f3;
    color: #be185d;
}
.dc__targets .bl {
    background: #e0e7ff;
    color: #3730a3;
}

/* review */
.dc__rev {
    display: flex;
    flex-direction: column;
    gap: 7px;
    max-height: 0;
    opacity: 0;
    overflow: hidden;
    transition:
        max-height 0.5s var(--ease),
        opacity 0.3s;
}
.dc__rev.open {
    max-height: 150px;
    opacity: 1;
}
.dc__rev p {
    margin: 0;
    font-size: 12.5px;
    color: #334155;
}
.dc__stars {
    display: inline-flex;
    gap: 2px;
}
.dc__stars svg {
    width: 16px;
    height: 16px;
    fill: #e2e8f0;
    stroke: none;
    transition: fill 0.25s;
}
.dc__rev.open .dc__stars svg {
    fill: #f2a007;
}
.dc__switch {
    position: relative;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    height: 34px;
    padding: 0 4px 0 10px;
    border-radius: 10px;
    background: #f1f5f9;
    font: 600 12px/1 var(--f);
}
.dc__switch i {
    position: relative;
    width: 38px;
    height: 22px;
    border-radius: 99px;
    background: #cbd5e1;
    transition: background 0.25s;
}
.dc__switch i::before {
    content: '';
    position: absolute;
    left: 3px;
    top: 3px;
    width: 16px;
    height: 16px;
    border-radius: 50%;
    background: #fff;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.3);
    transition: transform 0.25s var(--ease);
}
.dc__switch.on i {
    background: #16a34a;
}
.dc__switch.on i::before {
    transform: translateX(16px);
}
.dc__switch.tap::after {
    left: auto;
    right: 4px;
    margin: -15px 0 0 0;
}

/* this week */
.dh-week {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 8px;
    max-height: 70px;
    overflow: hidden;
    transition:
        max-height 0.4s var(--ease),
        opacity 0.3s;
}
.dh-week.hide {
    max-height: 0;
    opacity: 0;
}
.dh-week span {
    display: flex;
    flex-direction: column;
    gap: 3px;
    padding: 9px 11px;
    border-radius: 12px;
    background: #eef2f7;
    font-size: 11px;
    line-height: 1.25;
    color: #64748b;
}
.dh-week b {
    font: 700 18px/1 var(--fp);
    color: #0f172a;
}

/* website */
.dh-site {
    margin-top: auto;
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 11px 12px;
    border-radius: 14px;
    background: #fff;
    box-shadow: 0 0 0 1px #e2e8f0;
    transition: box-shadow 0.3s;
}
.dh-site.hot {
    box-shadow:
        0 0 0 1.5px #6d3fd6,
        0 10px 24px -14px rgba(109, 63, 214, 0.5);
}
.dh-site__txt {
    flex: 1;
    display: flex;
    flex-direction: column;
    gap: 3px;
}
.dh-site__txt b {
    font-weight: 650;
    font-size: 13px;
}
.dh-site__live {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    font: 600 11px/1 var(--f);
    color: #15803d;
}
.dh-site__live::before {
    content: '';
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: #16a34a;
}
.dh-site__num {
    display: flex;
    flex-direction: column;
    align-items: flex-end;
    gap: 2px;
}
.dh-site__num b {
    font: 700 20px/1 var(--fp);
    font-variant-numeric: tabular-nums;
}
.dh-site__num span {
    font-size: 10.5px;
    color: #64748b;
}

@keyframes dh-ping {
    0% {
        box-shadow:
            0 0 0 2px #fff,
            0 0 0 2px rgba(22, 163, 74, 0.6);
    }
    100% {
        box-shadow:
            0 0 0 2px #fff,
            0 0 0 10px rgba(22, 163, 74, 0);
    }
}
@keyframes dh-tap {
    0% {
        transform: scale(1.8);
        opacity: 0;
    }
    40% {
        transform: scale(1);
        opacity: 1;
    }
    100% {
        transform: scale(0.9);
        opacity: 0.85;
    }
}
@keyframes dh-in {
    from {
        opacity: 0;
        transform: translateY(4px);
    }
}
@media (prefers-reduced-motion: reduce) {
    .dh *,
    .dh *::before,
    .dh *::after {
        animation: none !important;
        transition: none !important;
    }
}
</style>
