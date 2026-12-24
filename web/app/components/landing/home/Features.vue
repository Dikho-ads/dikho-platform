<script setup lang="ts">
// The rest of the app, laid open on the page instead of in boxes: the enquiry desk running off the
// right edge with a chat that becomes a sale, the review score with a review whose "show on website"
// switch really works, wishes for people who said yes, and the smaller tools.
const { t } = useI18n();
const chat = ref<HTMLElement | null>(null);
//  0 the question · 1 typing · 2 the answer · 3 she says yes · 4 a call back is noted
const { beat } = useBeats([1500, 1300, 1900, 1700, 4600], { el: chat, loop: true, still: 4 });
const STAR = 'M12 3.500l2.600 5.400 5.900.8-4.300 4.100 1 5.800L12 16.900l-5.200 2.700 1-5.800L3.500 9.700l5.900-.8z';
const onSite = ref(true);
const DIST = [82, 14, 4, 0, 0];
const INBOX = [
    { id: 'priya', msg: 'public.landing.demo.enqMsg', at: 'today' },
    { id: 'rahul', msg: 'public.landing.screen.enq.rahulMsg', at: 'today' },
    { id: 'sneha', msg: 'public.landing.screen.enq.snehaMsg', at: 'yesterday' },
];
const PEOPLE = [
    { id: 'vikas', yes: true },
    { id: 'pooja', yes: true },
    { id: 'imran', yes: false },
];
const TOOLS = [
    { id: 'festivals', d: 'M8 3v3.500M16 3v3.500M4 9.500h16M5.500 5h13A1.500 1.500 0 0 1 20 6.500v12a1.500 1.500 0 0 1-1.500 1.500h-13A1.500 1.500 0 0 1 4 18.500v-12A1.500 1.500 0 0 1 5.500 5zM9 15l2.200 2 4-4.200' },
    { id: 'offers', d: 'M3.500 12.500l9-9H20v7.500l-9 9zM16 8h.01' },
    { id: 'team', d: 'M9 11.500a3.500 3.500 0 1 0 0-7 3.500 3.500 0 0 0 0 7zM2.500 20a6.500 6.500 0 0 1 13 0M16 4.800a3.500 3.500 0 0 1 0 6.400M18.200 14.300A6.500 6.500 0 0 1 21.500 20' },
    { id: 'gbp', d: 'M12 21s-7-6.200-7-11.500a7 7 0 0 1 14 0C19 14.800 12 21 12 21zM12 12a2.500 2.500 0 1 0 0-5 2.500 2.500 0 0 0 0 5z' },
];
</script>

<template>
    <section id="enquiries" class="dkx">
        <div class="dk-in">
            <div class="dkx__enq">
                <div class="dkx__txt">
                    <h3 class="dk-h2">{{ t('public.landing.story.enq.t') }}</h3>
                    <p class="dk-lead">{{ t('public.landing.story.enq.d') }}</p>
                </div>
                <div ref="chat" class="dkx__desk" aria-hidden="true">
                    <div class="dkx__inbox">
                        <p><b>{{ t('public.landing.screen.enq.tabNew') }}<i>3</i></b><span>{{ t('public.landing.screen.enq.tabFollow') }}</span></p>
                        <div v-for="(r, i) in INBOX" :key="r.id" :class="{ on: i === 0 }"><i>{{ t(`public.landing.screen.enq.${r.id}`).slice(0, 1) }}</i><span><b>{{ t(`public.landing.screen.enq.${r.id}`) }}<em>{{ t(`public.landing.screen.enq.${r.at}`) }}</em></b><small>{{ t(r.msg) }}</small></span></div>
                    </div>
                    <div class="dkx__chat">
                        <p class="dkx__who"><b>{{ t('public.home.press.shops.mobile.who') }}</b>{{ t('public.home.feat.from') }}</p>
                        <p class="dkx__msg her show">{{ t('public.home.press.shops.mobile.ask') }}<time>5:12</time></p>
                        <p class="dkx__msg you" :class="{ show: beat >= 1 }"><span v-if="beat < 2" class="dkx__dots"><b></b><b></b><b></b></span><template v-else>{{ t('public.home.feat.a1') }}<time>5:13</time></template></p>
                        <p class="dkx__msg her" :class="{ show: beat >= 3 }">{{ t('public.home.feat.a2') }}<time>5:14</time></p>
                        <p class="dkx__note" :class="{ show: beat >= 4 }"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="8" /><path d="M12 7.500V12l3 2" /></svg>{{ t('public.home.feat.back') }}</p>
                    </div>
                </div>
            </div>

            <div class="dkx__two">
                <div class="dkx__rev">
                    <div class="dkx__sum" aria-hidden="true">
                        <b>4.8</b>
                        <div>
                            <span class="dkx__stars"><svg v-for="n in 5" :key="n" viewBox="0 0 24 24"><path :d="STAR" /></svg></span>
                            <ul><li v-for="(d, i) in DIST" :key="i"><i :style="{ width: `${d}%` }"></i></li></ul>
                            <small>{{ t('public.landing.screen.rev.avg', { n: 28 }) }}</small>
                        </div>
                    </div>
                    <h3 class="dk-h2">{{ t('public.landing.story.reviews.t') }}</h3>
                    <p class="dk-lead">{{ t('public.landing.story.reviews.d') }}</p>
                    <blockquote>
                        <p>{{ t('public.home.feat.r1') }}</p>
                        <footer>
                            <b>{{ t('public.landing.demo.revName') }}</b>
                            <button type="button" role="switch" :aria-checked="onSite" @click="onSite = !onSite"><i></i>{{ onSite ? t('public.landing.screen.rev.onSite') : t('public.landing.demo.showOnSite') }}</button>
                        </footer>
                    </blockquote>
                </div>

                <div class="dkx__wish">
                    <div class="dkx__list" aria-hidden="true">
                        <p>{{ t('public.landing.screen.wish.head') }}</p>
                        <div v-for="p in PEOPLE" :key="p.id" :class="{ no: !p.yes }">
                            <i>{{ t(`public.landing.screen.wish.${p.id}`).slice(0, 1) }}</i>
                            <span><b>{{ t(`public.landing.screen.wish.${p.id}`) }}</b>{{ p.yes ? t('public.home.feat.yes') : t('public.landing.screen.wish.no') }}</span>
                            <em v-if="p.yes"><svg viewBox="0 0 24 24"><path d="M5 12.500l4.500 4.500L19 7.500" /></svg>{{ t('public.landing.screen.wish.sent') }}</em>
                        </div>
                    </div>
                    <h3 class="dk-h2">{{ t('public.landing.story.wishes.t') }}</h3>
                    <p class="dk-lead">{{ t('public.landing.story.wishes.d') }}</p>
                </div>
            </div>

            <ul class="dkx__more">
                <li v-for="d in TOOLS" :key="d.id">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path :d="d.d" /></svg>
                    <h3>{{ t(`public.home.extras.${d.id}.t`) }}<span v-if="d.id === 'gbp'">{{ t('public.home.extras.gbp.soon') }}</span></h3>
                    <p>{{ t(`public.home.extras.${d.id}.d`) }}</p>
                </li>
            </ul>
        </div>
    </section>
</template>

<style scoped>
.dkx {
    background: linear-gradient(180deg, #fff, #fff 46%, #eaf0fa);
    color: var(--ink);
    padding: 132px 0 112px;
    overflow: clip;
}
.dkx svg {
    fill: none;
    stroke: currentColor;
    stroke-width: 1.8;
    stroke-linecap: round;
    stroke-linejoin: round;
}
.dkx .dk-lead {
    margin-top: 18px;
    max-width: 44ch;
    color: var(--ink-2);
}

/* enquiries: the desk runs off the right edge of the screen */
.dkx__enq {
    display: grid;
    grid-template-columns: 384px minmax(0, 1fr);
    align-items: center;
    gap: 72px;
}
.dkx__desk {
    display: grid;
    grid-template-columns: 300px minmax(0, 1fr);
    min-height: 456px;
    margin-right: calc(var(--bleed) * -1);
    border-radius: 22px 0 0 22px;
    background: #fff;
    box-shadow:
        0 0 0 1px var(--p-line),
        0 60px 80px -60px rgba(13, 19, 51, 0.55);
}
.dkx__inbox {
    border-right: 1px solid var(--p-line);
}
.dkx__inbox > p {
    display: flex;
    gap: 18px;
    margin: 0;
    padding: 22px 24px 16px;
    font: 500 14.5px/1.3 var(--f);
    color: var(--ink-3);
}
.dkx__inbox > p b {
    display: flex;
    align-items: center;
    gap: 7px;
    font-weight: 600;
    color: var(--ink);
}
.dkx__inbox > p i {
    display: grid;
    place-items: center;
    min-width: 21px;
    height: 21px;
    border-radius: 11px;
    background: var(--mari);
    font: 600 12px/1 var(--f);
}
.dkx__inbox > div {
    display: flex;
    gap: 12px;
    padding: 16px 20px 16px 24px;
    border-top: 1px solid #edf0f7;
}
.dkx__inbox > div.on {
    background: var(--paper);
    box-shadow: inset 3px 0 0 var(--mari);
}
.dkx__inbox > div > i,
.dkx__list i {
    flex: none;
    display: grid;
    place-items: center;
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: #e4e9f6;
    color: var(--ink-2);
    font: 600 15px/1 var(--f);
}
.dkx__inbox span {
    flex: 1;
    min-width: 0;
}
.dkx__inbox div b {
    display: flex;
    align-items: baseline;
    justify-content: space-between;
    gap: 8px;
    font: 600 15px/1.3 var(--f);
}
.dkx__inbox em {
    font: 400 12px/1 var(--f);
    color: var(--ink-3);
}
.dkx__inbox small {
    display: -webkit-box;
    margin-top: 2px;
    overflow: hidden;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    font: 400 13.5px/1.4 var(--f);
    color: var(--ink-3);
}
.dkx__chat {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 12px;
    padding: 22px max(28px, calc(var(--bleed) - 40px)) 28px 30px;
    background: #f7f8fc;
}
.dkx__chat p {
    margin: 0;
}
.dkx__who {
    margin: 0 0 8px !important;
    font: 400 13.5px/1.4 var(--f);
    color: var(--ink-3);
}
.dkx__who b {
    display: block;
    font: 600 16px/1.3 var(--f);
    color: var(--ink);
}
.dkx__msg {
    max-width: 420px;
    padding: 11px 15px;
    border-radius: 16px 16px 16px 5px;
    background: #fff;
    box-shadow: 0 0 0 1px var(--p-line);
    font: 400 15.5px/1.45 var(--f);
}
.dkx__msg,
.dkx__note {
    opacity: 0;
    transform: translateY(10px);
    transition:
        opacity 0.25s ease,
        transform 0.4s var(--ease);
}
.dkx__chat .show {
    opacity: 1;
    transform: none;
}
.dkx__msg.you {
    align-self: flex-end;
    border-radius: 16px 16px 5px 16px;
    background: #dcf5e4;
    box-shadow: none;
}
.dkx__msg time {
    float: right;
    margin: 7px 0 0 12px;
    font: 400 11.5px/1 var(--f);
    color: #6a7590;
}
.dkx__dots {
    display: flex;
    gap: 5px;
    padding: 7px 2px;
}
.dkx__dots b {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: #4f8f67;
    animation: dkx-dot 1s ease-in-out infinite;
}
.dkx__dots b:nth-child(2) {
    animation-delay: 0.15s;
}
.dkx__dots b:nth-child(3) {
    animation-delay: 0.3s;
}
@keyframes dkx-dot {
    40% {
        transform: translateY(-4px);
        opacity: 0.5;
    }
}
.dkx__note {
    display: flex;
    align-items: center;
    gap: 9px;
    margin-top: auto !important;
    align-self: stretch;
    padding: 13px 16px;
    border-radius: 12px;
    background: #ffefca;
    font: 600 15px/1.2 var(--f);
}
.dkx__note svg {
    width: 20px;
}

/* reviews and wishes, side by side on the open page */
.dkx__two {
    display: grid;
    grid-template-columns: minmax(0, 1.12fr) minmax(0, 1fr);
    gap: 48px 120px;
    margin-top: 132px;
}
.dkx__rev,
.dkx__wish {
    display: flex;
    flex-direction: column;
}
.dkx__sum,
.dkx__list {
    min-height: 236px;
    margin-bottom: 34px;
}
.dkx__sum {
    display: flex;
    align-items: center;
    gap: 30px;
}
.dkx__sum > b {
    font: 650 210px/0.78 var(--fp);
    font-stretch: 82%;
    letter-spacing: -0.045em;
}
.dkx__sum > div {
    flex: 1;
    max-width: 250px;
}
.dkx__stars {
    display: flex;
    gap: 2px;
}
.dkx .dkx__stars svg {
    width: 26px;
    fill: var(--mari);
    stroke: none;
}
.dkx__sum ul {
    display: grid;
    gap: 7px;
    margin: 14px 0 12px;
    padding: 0;
    list-style: none;
}
.dkx__sum li {
    height: 6px;
    border-radius: 3px;
    background: #e5e9f4;
}
.dkx__sum li i {
    display: block;
    height: 100%;
    border-radius: 3px;
    background: var(--mari);
}
.dkx__sum small {
    font: 400 14.5px/1.3 var(--f);
    color: var(--ink-3);
}
.dkx blockquote {
    margin: 30px 0 0;
    padding: 4px 0 0 22px;
    border-left: 3px solid var(--mari);
}
.dkx blockquote p {
    margin: 0;
    max-width: 34ch;
    font: 500 20px/1.45 var(--f);
}
.dkx blockquote footer {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 6px 24px;
    margin-top: 10px;
    font: 400 15px/1.3 var(--f);
}
.dkx blockquote b {
    font-weight: 500;
    color: var(--ink-3);
}
.dkx blockquote button {
    display: flex;
    align-items: center;
    gap: 11px;
    min-height: 44px;
    padding: 0;
    border: 0;
    background: none;
    color: var(--ink);
    font: 600 15px/1.2 var(--f);
    cursor: pointer;
}
.dkx blockquote button i {
    position: relative;
    flex: none;
    width: 44px;
    height: 26px;
    border-radius: 99px;
    background: #aab3ca;
    transition: background 0.2s;
}
.dkx blockquote button i::after {
    content: '';
    position: absolute;
    left: 3px;
    top: 3px;
    width: 20px;
    height: 20px;
    border-radius: 50%;
    background: #fff;
    transition: transform 0.25s var(--ease);
}
.dkx button[aria-checked='true'] i {
    background: #14894a;
}
.dkx button[aria-checked='true'] i::after {
    transform: translateX(18px);
}
.dkx button:focus-visible {
    outline: 2px solid var(--ink);
    outline-offset: 3px;
    border-radius: 6px;
}
.dkx__list > p {
    margin: 0 0 8px;
    font: 600 15px/1.3 var(--f);
}
.dkx__list > div {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 13px 0;
    border-top: 1px solid var(--p-line);
}
.dkx__list span {
    flex: 1;
    font: 400 14px/1.4 var(--f);
    color: var(--ink-3);
}
.dkx__list span b {
    display: block;
    font: 600 16px/1.3 var(--f);
    color: var(--ink);
}
.dkx__list .no {
    opacity: 0.6;
}
.dkx__list em {
    display: flex;
    align-items: center;
    gap: 5px;
    font: 600 14.5px/1 var(--f);
    color: #14693d;
}
.dkx__list em svg {
    width: 17px;
    stroke-width: 2.8;
}

/* the smaller tools */
.dkx__more {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 34px 44px;
    margin: 112px 0 0;
    padding: 40px 0 0;
    border-top: 1px solid #cfd7e8;
    list-style: none;
}
.dkx__more svg {
    width: 28px;
}
.dkx__more h3 {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 5px 9px;
    margin: 16px 0 0;
    font: 600 17.5px/1.3 var(--f);
}
.dkx__more h3 span {
    padding: 4px 8px;
    border-radius: 6px;
    background: #ffe6a8;
    color: #6b4300;
    font: 600 12px/1.1 var(--f);
}
.dkx__more p {
    margin: 7px 0 0;
    font: 400 15px/1.55 var(--f);
    color: var(--ink-2);
}

@media (max-width: 1199px) {
    .dkx__enq {
        grid-template-columns: minmax(0, 1fr);
        gap: 44px;
    }
    .dkx__enq .dk-lead {
        max-width: 60ch;
    }
    .dkx__two {
        gap: 48px 64px;
    }
    .dkx__sum > b {
        font-size: 150px;
    }
    .dkx__more {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        margin-top: 88px;
    }
}
@media (max-width: 899px) {
    .dkx {
        padding: 76px 0 80px;
    }
    .dkx__two {
        grid-template-columns: minmax(0, 1fr);
        gap: 80px;
        margin-top: 80px;
    }
    .dkx__sum,
    .dkx__list {
        min-height: 0;
        margin-bottom: 26px;
    }
}
@media (max-width: 699px) {
    .dkx__enq {
        gap: 30px;
    }
    /* the open chat, from edge to edge */
    .dkx__desk {
        grid-template-columns: minmax(0, 1fr);
        min-height: 0;
        margin: 0 calc(var(--gut) * -1);
        border-radius: 0;
        box-shadow: inset 0 1px 0 var(--p-line), inset 0 -1px 0 var(--p-line);
    }
    .dkx__inbox {
        display: none;
    }
    .dkx__chat {
        min-height: 372px;
        padding: 20px var(--gut) 22px;
        background: #f1f4fb;
    }
    .dkx__msg {
        max-width: 84%;
    }
    .dkx__sum {
        gap: 22px;
    }
    .dkx__sum > b {
        font-size: 116px;
    }
    .dkx .dkx__stars svg {
        width: 21px;
    }
    .dkx blockquote p {
        font-size: 18px;
    }
    .dkx__more {
        grid-template-columns: minmax(0, 1fr);
        gap: 24px;
        margin-top: 68px;
        padding-top: 30px;
    }
    .dkx__more li {
        display: grid;
        grid-template-columns: 28px minmax(0, 1fr);
        gap: 0 16px;
    }
    .dkx__more h3 {
        margin: 2px 0 0;
    }
    .dkx__more p {
        grid-column: 2;
    }
}
@media (prefers-reduced-motion: reduce) {
    .dkx__dots b {
        animation: none;
    }
    .dkx * {
        transition: none !important;
    }
}
</style>
