<script setup lang="ts">
// The rest of the app: the enquiry desk running off the right edge with a chat that becomes a sale, then
// one sheet for everything after the sale. Its two halves share the same lines (title, words, picture):
// the review score with a review whose "show on website" switch really works, and wishes for people who
// said yes; the smaller tools stand in the row below, on the same grid.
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

            <!-- everything after the sale, in one sheet: two tools shown at work, the smaller ones below -->
            <header class="dkx__head">
                <h2 class="dk-h2">{{ t('public.home.after.title') }}</h2>
                <p class="dk-lead">{{ t('public.home.after.sub') }}</p>
            </header>
            <div class="dkx__sheet">
                <article class="dkx__cell">
                    <h3>{{ t('public.landing.story.reviews.t') }}</h3>
                    <p>{{ t('public.landing.story.reviews.d') }}</p>
                    <div class="dkx__work">
                        <div class="dkx__sum" aria-hidden="true">
                            <b>4.8</b>
                            <span><span class="dkx__stars"><svg v-for="n in 5" :key="n" viewBox="0 0 24 24"><path :d="STAR" /></svg></span>{{ t('public.landing.screen.rev.avg', { n: 28 }) }}</span>
                            <ul><li v-for="(d, i) in DIST" :key="i">{{ 5 - i }}<i><b :style="{ width: `${d}%` }"></b></i></li></ul>
                        </div>
                        <blockquote>
                            <p>{{ t('public.home.feat.r1') }}</p>
                            <footer>
                                <span aria-hidden="true">{{ t('public.landing.demo.revName').slice(0, 1) }}</span>
                                <b>{{ t('public.landing.demo.revName') }}</b>
                                <button type="button" role="switch" :aria-checked="onSite" @click="onSite = !onSite">{{ onSite ? t('public.landing.screen.rev.onSite') : t('public.landing.demo.showOnSite') }}<i></i></button>
                            </footer>
                        </blockquote>
                    </div>
                </article>

                <article class="dkx__cell">
                    <h3>{{ t('public.landing.story.wishes.t') }}</h3>
                    <p>{{ t('public.landing.story.wishes.d') }}</p>
                    <div class="dkx__work dkx__list" aria-hidden="true">
                        <p>{{ t('public.landing.screen.wish.head') }}</p>
                        <div v-for="p in PEOPLE" :key="p.id" :class="{ no: !p.yes }">
                            <i>{{ t(`public.landing.screen.wish.${p.id}`).slice(0, 1) }}</i>
                            <span><b>{{ t(`public.landing.screen.wish.${p.id}`) }}</b>{{ p.yes ? t('public.home.feat.yes') : t('public.landing.screen.wish.no') }}</span>
                            <em v-if="p.yes"><svg viewBox="0 0 24 24"><path d="M5 12.500l4.500 4.500L19 7.500" /></svg>{{ t('public.landing.screen.wish.sent') }}</em>
                        </div>
                    </div>
                </article>

                <ul class="dkx__more">
                    <li v-for="d in TOOLS" :key="d.id">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path :d="d.d" /></svg>
                        <h3>{{ t(`public.home.extras.${d.id}.t`) }}<span v-if="d.id === 'gbp'">{{ t('public.home.extras.gbp.soon') }}</span></h3>
                        <p>{{ t(`public.home.extras.${d.id}.d`) }}</p>
                    </li>
                </ul>
            </div>
        </div>
    </section>
</template>

<style scoped>
.dkx {
    background: linear-gradient(180deg, #fff, #fff 34%, #eaf0fa 62%);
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

/* after the sale: one white sheet, ruled into two halves and a row of four */
.dkx__head {
    display: grid;
    gap: 14px;
    margin-top: 128px;
}
.dkx .dkx__head .dk-lead {
    margin: 0;
    max-width: 60ch;
}
.dkx__sheet {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    grid-template-rows: auto auto 1fr auto;
    margin-top: 40px;
    border-radius: 26px;
    background: #fff;
    box-shadow:
        0 0 0 1px #d8dfee,
        0 50px 80px -60px rgba(13, 19, 51, 0.5);
}
.dkx__cell {
    display: grid;
    grid-row: 1 / 4;
    grid-template-rows: subgrid;
    padding: 44px 48px 40px;
}
.dkx__cell + .dkx__cell {
    border-left: 1px solid #e1e6f2;
}
.dkx__cell > h3 {
    margin: 0;
    font: 650 34px/1.08 var(--fp);
    font-stretch: 88%;
    letter-spacing: -0.014em;
}
.dk-page.deva .dkx__cell > h3 {
    font-size: 28px;
    line-height: 1.3;
    letter-spacing: 0;
}
.dkx__cell > p {
    margin: 12px 0 0;
    max-width: 50ch;
    font: 400 16.5px/1.58 var(--f);
    color: var(--ink-2);
}
.dkx__work {
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    margin-top: 30px;
}
.dkx__sum {
    display: grid;
    grid-template-columns: auto auto minmax(0, 1fr);
    align-items: center;
    gap: 22px;
    padding-bottom: 22px;
}
.dkx__sum > b {
    font: 650 92px/0.8 var(--fp);
    font-stretch: 84%;
    letter-spacing: -0.04em;
}
.dkx__sum > span {
    font: 400 14px/1.4 var(--f);
    color: var(--ink-3);
}
.dkx__stars {
    display: flex;
    gap: 1px;
    margin-bottom: 5px;
}
.dkx .dkx__stars svg {
    width: 21px;
    fill: var(--mari);
    stroke: none;
}
.dkx__sum ul {
    display: grid;
    gap: 5px;
    margin: 0;
    padding: 0 0 0 22px;
    border-left: 1px solid #e1e6f2;
    list-style: none;
}
.dkx__sum li {
    display: flex;
    align-items: center;
    gap: 9px;
    font: 500 11.5px/1 var(--f);
    color: var(--ink-3);
}
.dkx__sum li i {
    flex: 1;
    height: 6px;
    border-radius: 3px;
    background: #e8ecf6;
}
.dkx__sum li b {
    display: block;
    height: 100%;
    border-radius: 3px;
    background: var(--mari);
}
.dkx blockquote {
    margin: 0;
    padding: 20px 22px 12px;
    border-radius: 16px;
    background: var(--paper);
}
.dkx blockquote p {
    margin: 0;
    font: 500 18px/1.45 var(--f);
}
.dkx blockquote footer {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-top: 10px;
    font: 600 15px/1.3 var(--f);
}
.dkx blockquote footer > span {
    display: grid;
    place-items: center;
    width: 32px;
    height: 32px;
    border-radius: 50%;
    background: #dde3f2;
    color: var(--ink-2);
    font: 600 13.5px/1 var(--f);
}
.dkx blockquote button {
    display: flex;
    align-items: center;
    gap: 11px;
    min-height: 44px;
    margin-left: auto;
    padding: 0;
    border: 0;
    background: none;
    color: var(--ink);
    font: 500 15px/1.2 var(--f);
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
    margin: 0 0 12px;
    font: 600 15px/1.3 var(--f);
}
.dkx__list > div {
    display: flex;
    flex: 1;
    align-items: center;
    gap: 14px;
    min-height: 66px;
    border-top: 1px solid #e1e6f2;
}
.dkx__list > div:last-child {
    margin-bottom: -12px;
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

/* the smaller tools: the last row of the sheet, two under each half */
.dkx__more {
    grid-column: 1 / -1;
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    margin: 0;
    padding: 0;
    border-top: 1px solid #e1e6f2;
    border-radius: 0 0 26px 26px;
    background: #f8f9fd;
    list-style: none;
}
.dkx__more li {
    padding: 32px 24px 34px 48px;
}
.dkx__more li + li {
    border-left: 1px solid #e1e6f2;
}
.dkx__more li:nth-child(even) {
    padding: 32px 36px 34px 32px;
}
.dkx__more svg {
    width: 28px;
    color: #2447c9;
}
.dkx__more h3 {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 5px 9px;
    margin: 14px 0 0;
    font: 600 17px/1.3 var(--f);
}
.dkx__more h3 span {
    padding: 4px 8px;
    border-radius: 6px;
    background: #ffe6a8;
    color: #6b4300;
    font: 600 12px/1.1 var(--f);
}
.dkx__more p {
    margin: 6px 0 0;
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
    .dkx__head {
        margin-top: 96px;
    }
    .dkx__cell {
        padding: 34px 32px 30px;
    }
    .dkx__more {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .dkx__more li,
    .dkx__more li:nth-child(even) {
        padding: 26px 32px 28px;
    }
    .dkx__more li:nth-child(odd) {
        border-left: 0;
    }
    .dkx__more li:nth-child(n + 3) {
        border-top: 1px solid #e1e6f2;
    }
    .dkx__sum {
        grid-template-columns: auto minmax(0, 1fr);
    }
    .dkx__sum ul {
        display: none;
    }
}
@media (max-width: 899px) {
    .dkx {
        padding: 76px 0 80px;
    }
    .dkx__head {
        margin-top: 76px;
    }
    .dkx__sheet {
        display: block;
        margin-top: 30px;
    }
    .dkx__cell {
        display: block;
    }
    .dkx__cell + .dkx__cell {
        border-left: 0;
        border-top: 1px solid #e1e6f2;
    }
    .dkx__sum {
        grid-template-columns: auto auto minmax(0, 1fr);
    }
    .dkx__sum ul {
        display: grid;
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
    .dkx__sheet {
        margin-inline: calc(var(--gut) * -1 + 8px);
        border-radius: 22px;
    }
    .dkx__cell {
        padding: 28px 20px 26px;
    }
    .dkx__cell > h3 {
        font-size: 28px;
    }
    .dk-page.deva .dkx__cell > h3 {
        font-size: 25px;
    }
    .dkx__work {
        margin-top: 24px;
    }
    .dkx__sum {
        gap: 16px;
    }
    .dkx__sum > b {
        font-size: 74px;
    }
    .dkx__sum ul {
        padding-left: 16px;
    }
    .dkx .dkx__stars svg {
        width: 18px;
    }
    .dkx blockquote {
        padding: 18px 16px 10px;
    }
    .dkx__more {
        display: block;
        padding: 10px 20px 14px;
    }
    .dkx__more li,
    .dkx__more li:nth-child(even) {
        display: grid;
        grid-template-columns: 28px minmax(0, 1fr);
        gap: 0 16px;
        padding: 16px 0;
    }
    .dkx__more li + li {
        border-left: 0;
        border-top: 1px solid #e1e6f2;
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
