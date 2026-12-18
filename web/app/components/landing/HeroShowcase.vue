<script setup lang="ts">
// Landing hero showcase: the owner's phone plays a day at a sample shop (LandingDemoHome) and four
// floating cards around it light up as each moment happens. Tabs below jump between moments and a
// button pauses. Reduced motion: no autoplay; each tab shows its moment still.
const { t, locale } = useI18n();

// One entry per beat of LandingDemoHome (see its header comment).
const BEATS = [1600, 1700, 1100, 1300, 650, 900, 1300, 950, 1400, 1100, 1800, 1300, 1000, 2900];
const SCENES = [
    { id: 'enquiry', from: 0, to: 3, still: 1, icon: 'M4 20l1.3-3.9A8 8 0 1 1 8 19z' },
    { id: 'post', from: 4, to: 9, still: 8, icon: 'M4 5h16v14H4zM4 15l4.5-4.5L13 15l2.5-2.5L20 17M15 9h.01' },
    { id: 'review', from: 10, to: 12, still: 11, icon: 'M12 3.5l2.6 5.4 5.9.8-4.3 4.1 1 5.8L12 16.9 6.8 19.6l1-5.8L3.5 9.7l5.9-.8z' },
    { id: 'site', from: 13, to: 13, still: 13, icon: 'M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18z' },
].map((s) => ({ ...s, ms: BEATS.slice(s.from, s.to + 1).reduce((a, b) => a + b, 0) }));

const root = ref<HTMLElement | null>(null);
const { beat, playing, reduced, toggle, goTo } = useBeats(BEATS, { el: root, loop: true, still: 8 });
const b = computed(() => beat.value);

const current = computed(() => SCENES.find((s) => b.value >= s.from && b.value <= s.to) ?? SCENES[0]!);
const round = ref(0);
watch(() => current.value.id, () => round.value++);
function jump(s: (typeof SCENES)[number]) {
    goTo(reduced.value ? s.still : s.from);
}

// Website visits: the phone and the chart card show the same number, which climbs in the last moment.
const visits = ref(412);
let tick: ReturnType<typeof setInterval> | null = null;
watch(b, (now) => {
    if (tick) clearInterval(tick);
    if (now === 13) {
        tick = setInterval(() => {
            visits.value += 1;
            if (visits.value >= 431 && tick) clearInterval(tick);
        }, 110);
    } else if (now < 13) {
        visits.value = 412;
    }
});
onBeforeUnmount(() => tick && clearInterval(tick));
const bars = computed(() => [38, 52, 44, 61, 57, 70, 48 + (visits.value - 412) * 2.4]);

const posterLang = computed(() => (['hi', 'mr'].includes(locale.value) ? (locale.value as 'hi' | 'mr') : 'en'));
const I = {
    chat: 'M4 20l1.3-3.9A8 8 0 1 1 8 19z',
    check: 'M5 12.5l4.5 4.5L19 7.5',
    star: 'M12 3.5l2.6 5.4 5.9.8-4.3 4.1 1 5.8L12 16.9 6.8 19.6l1-5.8L3.5 9.7l5.9-.8z',
    globe: 'M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18z',
};
</script>

<template>
    <div ref="root" class="hx">
        <div class="hx__stage" role="img" :aria-label="t('public.landing.demo.stage')">
            <span class="hx__grid" aria-hidden="true"></span>

            <!-- floating: new enquiry -->
            <div class="hx__card c-enq" :class="{ on: current.id === 'enquiry' }" aria-hidden="true">
                <div class="hc-top"><span class="hc-dot wa"><svg viewBox="0 0 24 24"><path :d="I.chat" /></svg></span><b>{{ t('public.landing.demo.toast') }}</b></div>
                <div class="hc-person">
                    <span class="hc-av">{{ t('public.landing.screen.enq.priya').charAt(0) }}</span>
                    <span><b>{{ t('public.landing.screen.enq.priya') }}</b><span>{{ t('public.landing.demo.enqMsg') }}</span></span>
                </div>
                <span v-if="b < 3" class="hc-btn wa" :class="{ press: b === 2 }"><svg viewBox="0 0 24 24"><path :d="I.chat" /></svg>{{ t('public.landing.demo.reply') }}</span>
                <span v-else class="hc-ok"><svg viewBox="0 0 24 24"><path :d="I.check" /></svg>{{ t('public.landing.demo.replied') }}</span>
            </div>

            <!-- floating: today's post -->
            <div class="hx__card c-post" :class="{ on: current.id === 'post' }" aria-hidden="true">
                <LandingDemoPoster :lang="posterLang" :reveal="b >= 4 && b < 6 ? 1 : 2" :width="96" />
                <div class="hc-col">
                    <b>{{ t('public.landing.demo.postTitle') }}</b>
                    <span v-if="b >= 9" class="hc-ok"><svg viewBox="0 0 24 24"><path :d="I.check" /></svg>{{ t('public.landing.demo.shared') }}</span>
                    <span v-else class="hc-chips"><i class="g">Status</i><i class="p">Instagram</i><i class="bl">Facebook</i></span>
                </div>
            </div>

            <div class="hx__phone">
                <LandingDemoPhone :height="548"><LandingDemoHome :beat="b" :visits="visits" /></LandingDemoPhone>
            </div>

            <!-- floating: website visits -->
            <div class="hx__card c-site" :class="{ on: current.id === 'site' }" aria-hidden="true">
                <div class="hc-top"><span class="hc-dot violet"><svg viewBox="0 0 24 24"><path :d="I.globe" /></svg></span><b>{{ t('public.landing.demo.site') }}</b><span class="hc-live">{{ t('public.landing.demo.live') }}</span></div>
                <div class="hc-num"><b>{{ visits }}</b><span>{{ t('public.landing.demo.visits') }}</span></div>
                <div class="hc-bars"><i v-for="(h, i) in bars" :key="i" :style="{ height: Math.min(h, 100) + '%' }" :class="{ last: i === bars.length - 1 }"></i></div>
            </div>

            <!-- floating: review -->
            <div class="hx__card c-rev" :class="{ on: current.id === 'review' }" aria-hidden="true">
                <div class="hc-top"><span class="hc-stars"><svg v-for="i in 5" :key="i" viewBox="0 0 24 24" :class="{ lit: b >= 10 }" :style="{ transitionDelay: i * 80 + 'ms' }"><path :d="I.star" /></svg></span><b>{{ t('public.landing.demo.revName') }}</b></div>
                <p>“{{ t('public.landing.demo.revText') }}”</p>
                <span class="hc-switch" :class="{ on: b >= 11 }"><span>{{ t('public.landing.demo.showOnSite') }}</span><i></i></span>
            </div>

            <span class="hx__sample">{{ t('public.landing.demo.sample') }}: {{ t('public.landing.demo.signName') }}<span class="hx__sample-sub">, {{ t('public.landing.demo.signSub') }}</span></span>
        </div>

        <div class="hx__ctrl">
            <div class="hx__tabs" role="group" :aria-label="t('public.landing.demo.stage')">
                <button v-for="s in SCENES" :key="s.id" type="button" class="hx__tab" :class="{ on: current.id === s.id }" :aria-pressed="current.id === s.id" @click="jump(s)">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path :d="s.icon" /></svg>
                    <span>{{ t(`public.landing.demo.scene.${s.id}`) }}</span>
                    <span v-if="current.id === s.id && !reduced" class="hx__bar" :class="{ paused: !playing }" aria-hidden="true"><i :key="round" :style="{ animationDuration: s.ms + 'ms' }"></i></span>
                </button>
            </div>
            <button v-if="!reduced" type="button" class="hx__pp" :aria-label="playing ? t('public.landing.demo.pause') : t('public.landing.demo.play')" :title="playing ? t('public.landing.demo.pause') : t('public.landing.demo.play')" @click="toggle">
                <svg v-if="playing" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5v14M16 5v14" /></svg>
                <svg v-else viewBox="0 0 24 24" aria-hidden="true"><path d="M7 4.5v15l12-7.5z" /></svg>
            </button>
        </div>
        <p class="hx__cap">{{ t(`public.landing.demo.cap.${current.id}`) }}</p>
    </div>
</template>

<style scoped>
.hx {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 18px;
}
.hx__stage {
    position: relative;
    width: 100%;
    height: 640px;
    border-radius: 28px;
    display: grid;
    place-items: center;
    overflow: hidden;
    background:
        radial-gradient(34% 46% at 50% 52%, rgba(242, 160, 7, 0.22), transparent 70%),
        radial-gradient(40% 55% at 12% 18%, rgba(29, 58, 138, 0.16), transparent 72%),
        radial-gradient(40% 55% at 90% 85%, rgba(37, 99, 235, 0.13), transparent 72%),
        linear-gradient(180deg, #f4f7fd, #eef2fa);
    box-shadow: inset 0 0 0 1px rgba(15, 23, 42, 0.06);
}
.hx__grid {
    position: absolute;
    inset: 0;
    background-image: radial-gradient(rgba(29, 58, 138, 0.16) 1px, transparent 1.2px);
    background-size: 22px 22px;
    -webkit-mask-image: radial-gradient(70% 70% at 50% 50%, #000 30%, transparent 85%);
    mask-image: radial-gradient(70% 70% at 50% 50%, #000 30%, transparent 85%);
}
.hx__phone {
    position: relative;
    z-index: 2;
}
.hx__sample {
    position: absolute;
    left: 20px;
    top: 18px;
    z-index: 3;
    padding: 5px 11px;
    border-radius: 99px;
    background: rgba(255, 255, 255, 0.85);
    box-shadow: 0 0 0 1px rgba(15, 23, 42, 0.07);
    font: 500 12px/1.2 var(--f);
    color: #475569;
    white-space: nowrap;
}

/* floating cards */
.hx__card {
    position: absolute;
    z-index: 1;
    width: clamp(220px, 23%, 268px);
    padding: 14px;
    border-radius: 18px;
    background: rgba(255, 255, 255, 0.9);
    backdrop-filter: blur(8px);
    box-shadow:
        0 0 0 1px rgba(15, 23, 42, 0.06),
        0 24px 40px -26px rgba(15, 23, 42, 0.35);
    font: 400 13px/1.4 var(--f);
    color: #0f172a;
    opacity: 0.6;
    transform: scale(0.96);
    transition:
        opacity 0.45s var(--ease),
        transform 0.55s var(--ease),
        box-shadow 0.45s;
}
.hx__card.on {
    opacity: 1;
    transform: scale(1) translateY(-4px);
    box-shadow:
        0 0 0 1.5px rgba(242, 160, 7, 0.65),
        0 30px 50px -26px rgba(15, 23, 42, 0.45);
}
.c-enq {
    left: 5%;
    top: 64px;
    rotate: -2deg;
}
.c-post {
    left: 7%;
    bottom: 66px;
    display: flex;
    gap: 12px;
    align-items: center;
    rotate: 1.5deg;
}
.c-site {
    right: 5%;
    top: 74px;
    rotate: 2deg;
}
.c-rev {
    right: 7%;
    bottom: 70px;
    rotate: -1.5deg;
}
.hx__card svg {
    fill: none;
    stroke: currentColor;
    stroke-width: 1.9;
    stroke-linecap: round;
    stroke-linejoin: round;
}
.hc-top {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 12.5px;
}
.hc-top b {
    flex: 1;
    font-weight: 650;
}
.hc-dot {
    flex: 0 0 26px;
    height: 26px;
    border-radius: 8px;
    display: grid;
    place-items: center;
}
.hc-dot svg {
    width: 15px;
    height: 15px;
}
.hc-dot.wa {
    background: #dcfce7;
    color: #15803d;
}
.hc-dot.violet {
    background: #efeafe;
    color: #6d3fd6;
}
.hc-person {
    display: flex;
    gap: 10px;
    margin: 12px 0;
}
.hc-person > span:last-child {
    display: flex;
    flex-direction: column;
    gap: 2px;
}
.hc-person b {
    font-weight: 650;
}
.hc-person span span {
    color: #475569;
}
.hc-av {
    flex: 0 0 34px;
    height: 34px;
    border-radius: 50%;
    display: grid;
    place-items: center;
    background: #fde68a;
    color: #92400e;
    font: 700 14px/1 var(--f);
}
.hc-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    height: 34px;
    border-radius: 10px;
    font: 600 12.5px/1 var(--f);
    color: #fff;
    transition: transform 0.15s;
}
.hc-btn svg {
    width: 15px;
    height: 15px;
}
.hc-btn.wa {
    background: #16a34a;
}
.hc-btn.press {
    transform: scale(0.96);
    box-shadow: 0 0 0 4px rgba(22, 163, 74, 0.25);
}
.hc-ok {
    display: flex;
    align-items: center;
    gap: 6px;
    min-height: 34px;
    font: 600 12.5px/1.25 var(--f);
    color: #15803d;
}
.hc-ok svg {
    flex: 0 0 16px;
    width: 16px;
    height: 16px;
    stroke-width: 2.4;
}
.hc-col {
    display: flex;
    flex-direction: column;
    gap: 8px;
    min-width: 0;
}
.hc-col b {
    font-weight: 650;
}
.hc-chips {
    display: flex;
    flex-wrap: wrap;
    gap: 4px;
}
.hc-chips i {
    font: 600 11px/1 var(--f);
    font-style: normal;
    padding: 5px 7px;
    border-radius: 7px;
}
.hc-chips .g {
    background: #dcfce7;
    color: #15803d;
}
.hc-chips .p {
    background: #fce7f3;
    color: #be185d;
}
.hc-chips .bl {
    background: #e0e7ff;
    color: #3730a3;
}
.hc-live {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    font: 600 11px/1 var(--f);
    color: #15803d;
}
.hc-live::before {
    content: '';
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: #16a34a;
}
.hc-num {
    display: flex;
    align-items: baseline;
    gap: 8px;
    margin: 12px 0 10px;
}
.hc-num b {
    font: 700 30px/1 var(--fp);
    font-variant-numeric: tabular-nums;
    letter-spacing: -0.01em;
}
.hc-num span {
    font-size: 12px;
    color: #64748b;
}
.hc-bars {
    height: 54px;
    display: grid;
    grid-template-columns: repeat(7, 1fr);
    gap: 6px;
    align-items: end;
}
.hc-bars i {
    display: block;
    border-radius: 5px 5px 2px 2px;
    background: #dbe4f6;
    transition: height 0.12s linear;
}
.hc-bars i.last {
    background: linear-gradient(180deg, #f2a007, #f7c04a);
}
.hc-stars {
    display: inline-flex;
    gap: 2px;
}
.hc-stars svg {
    width: 15px;
    height: 15px;
    fill: #e2e8f0;
    stroke: none;
    transition: fill 0.25s;
}
.hc-stars svg.lit {
    fill: #f2a007;
}
.c-rev p {
    margin: 10px 0;
    color: #334155;
}
.hc-switch {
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
.hc-switch i {
    position: relative;
    flex: 0 0 38px;
    height: 22px;
    border-radius: 99px;
    background: #cbd5e1;
    transition: background 0.25s;
}
.hc-switch i::before {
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
.hc-switch.on i {
    background: #16a34a;
}
.hc-switch.on i::before {
    transform: translateX(16px);
}

/* controls */
.hx__ctrl {
    display: flex;
    align-items: center;
    gap: 10px;
    max-width: 100%;
}
.hx__tabs {
    display: flex;
    gap: 4px;
    padding: 5px;
    border-radius: 16px;
    background: #fff;
    box-shadow:
        0 0 0 1px #e2e8f0,
        0 10px 24px -18px rgba(15, 23, 42, 0.4);
    overflow-x: auto;
    scrollbar-width: none;
}
.hx__tab {
    position: relative;
    flex: 0 0 auto;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    height: 44px;
    padding: 0 16px;
    border: 0;
    border-radius: 12px;
    background: none;
    cursor: pointer;
    font: 550 14.5px/1 var(--f);
    color: #64748b;
    overflow: hidden;
}
.hx__tab svg {
    width: 17px;
    height: 17px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.9;
    stroke-linecap: round;
    stroke-linejoin: round;
}
.hx__tab:hover {
    color: #0f172a;
}
.hx__tab.on {
    background: #0f172a;
    color: #fff;
}
.hx__bar {
    position: absolute;
    left: 12px;
    right: 12px;
    bottom: 5px;
    height: 2px;
    border-radius: 2px;
    background: rgba(255, 255, 255, 0.2);
    overflow: hidden;
}
.hx__bar i {
    display: block;
    height: 100%;
    background: #f2a007;
    transform-origin: left;
    animation: hx-fill linear both;
}
.hx__bar.paused i {
    animation-play-state: paused;
}
@keyframes hx-fill {
    from {
        transform: scaleX(0);
    }
}
.hx__pp {
    flex: 0 0 48px;
    width: 48px;
    height: 48px;
    border: 0;
    border-radius: 50%;
    display: grid;
    place-items: center;
    background: #fff;
    box-shadow: 0 0 0 1px #e2e8f0;
    color: #334155;
    cursor: pointer;
}
.hx__pp svg {
    width: 16px;
    height: 16px;
    fill: none;
    stroke: currentColor;
    stroke-width: 2.4;
    stroke-linecap: round;
    stroke-linejoin: round;
}
.hx__tab:focus-visible,
.hx__pp:focus-visible {
    outline: 2px solid #1d3a8a;
    outline-offset: 2px;
}
.hx__cap {
    margin: 0;
    max-width: 560px;
    min-height: 3em;
    text-align: center;
    font: 400 16px/1.5 var(--f);
    color: #334155;
    text-wrap: balance;
}

@media (max-width: 1023px) {
    .c-enq,
    .c-site {
        top: 40px;
    }
    .c-post,
    .c-rev {
        bottom: 46px;
    }
    .hx__card {
        width: 210px;
    }
}
@media (max-width: 899px) {
    .hx__stage {
        height: auto;
        padding: 52px 0 26px;
        border-radius: 22px;
    }
    .hx__sample {
        left: 50%;
        top: 14px;
        transform: translateX(-50%);
    }
    .hx__sample-sub {
        display: none;
    }
    .hx__ctrl {
        width: 100%;
        gap: 8px;
    }
    .hx__tabs {
        flex: 1;
        min-width: 0;
    }
    .hx__tab {
        flex: 1 1 0;
        justify-content: center;
        min-width: 0;
    }
    .hx__pp {
        flex-basis: 44px;
        width: 44px;
        height: 44px;
    }
    .hx__card {
        display: none;
    }
    .hx__tab {
        padding: 0 6px;
        font-size: 12.5px;
        gap: 6px;
    }
    .hx__tab svg {
        display: none;
    }
    .hx__cap {
        font-size: 15px;
        padding: 0 8px;
    }
}
@media (max-width: 360px) {
    .hx__tab {
        font-size: 11.5px;
        padding: 0 4px;
    }
}
@media (prefers-reduced-motion: reduce) {
    .hx__card,
    .hc-bars i,
    .hc-stars svg {
        transition: none;
    }
}
</style>
