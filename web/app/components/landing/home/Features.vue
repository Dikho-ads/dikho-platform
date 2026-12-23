<script setup lang="ts">
// Four parts of Dikho as the app shows them: the enquiry list with a chat that becomes a sale, the
// review summary (its "show on website" switch really works), wishes for people who said yes, and
// the smaller tools.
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
    <section class="dkx">
        <div class="dk-in dkx__grid">
            <article class="dkx__enq">
                <div class="dkx__txt">
                    <h3 class="dk-h3">{{ t('public.landing.story.enq.t') }}</h3>
                    <p>{{ t('public.landing.story.enq.d') }}</p>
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
            </article>

            <article class="dkx__rev">
                <div class="dkx__txt">
                    <h3 class="dk-h3">{{ t('public.landing.story.reviews.t') }}</h3>
                    <p>{{ t('public.landing.story.reviews.d') }}</p>
                </div>
                <div class="dkx__sum" aria-hidden="true">
                    <b>4.8</b>
                    <span><span class="dkx__stars"><svg v-for="n in 5" :key="n" viewBox="0 0 24 24"><path :d="STAR" /></svg></span>{{ t('public.landing.screen.rev.avg', { n: 28 }) }}</span>
                    <ul><li v-for="(d, i) in DIST" :key="i"><i :style="{ width: `${d}%` }"></i></li></ul>
                </div>
                <div class="dkx__card">
                    <p><b>{{ t('public.landing.demo.revName') }}</b><span class="dkx__stars" aria-hidden="true"><svg v-for="n in 5" :key="n" viewBox="0 0 24 24"><path :d="STAR" /></svg></span></p>
                    <p>{{ t('public.home.feat.r1') }}</p>
                    <button type="button" role="switch" :aria-checked="onSite" @click="onSite = !onSite">{{ onSite ? t('public.landing.screen.rev.onSite') : t('public.landing.demo.showOnSite') }}<i></i></button>
                </div>
            </article>

            <article class="dkx__wish">
                <div class="dkx__txt">
                    <h3 class="dk-h3">{{ t('public.landing.story.wishes.t') }}</h3>
                    <p>{{ t('public.landing.story.wishes.d') }}</p>
                </div>
                <div class="dkx__list" aria-hidden="true">
                    <p>{{ t('public.landing.screen.wish.head') }}</p>
                    <div v-for="p in PEOPLE" :key="p.id" :class="{ no: !p.yes }">
                        <i>{{ t(`public.landing.screen.wish.${p.id}`).slice(0, 1) }}</i>
                        <span><b>{{ t(`public.landing.screen.wish.${p.id}`) }}</b>{{ p.yes ? t('public.home.feat.yes') : t('public.landing.screen.wish.no') }}</span>
                        <em v-if="p.yes"><svg viewBox="0 0 24 24"><path d="M5 12.500l4.500 4.500L19 7.500" /></svg>{{ t('public.landing.screen.wish.sent') }}</em>
                    </div>
                </div>
            </article>

            <article class="dkx__more">
                <ul>
                    <li v-for="d in TOOLS" :key="d.id">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path :d="d.d" /></svg>
                        <h3>{{ t(`public.home.extras.${d.id}.t`) }}<span v-if="d.id === 'gbp'">{{ t('public.home.extras.gbp.soon') }}</span></h3>
                        <p>{{ t(`public.home.extras.${d.id}.d`) }}</p>
                    </li>
                </ul>
            </article>
        </div>
    </section>
</template>

<style scoped>
.dkx {
    background: var(--paper);
    color: var(--ink);
}
.dkx__grid {
    display: grid;
    grid-template-columns: repeat(12, minmax(0, 1fr));
    gap: 24px;
    padding-top: 24px;
    padding-bottom: 120px;
}
.dkx article {
    border-radius: 24px;
    background: #fff;
    box-shadow: 0 0 0 1px var(--p-line);
    overflow: hidden;
}
.dkx__txt p {
    margin: 10px 0 0;
    max-width: 58ch;
    font: 400 15.5px/1.56 var(--f);
    color: var(--ink-2);
    text-wrap: pretty;
}
.dkx article svg {
    fill: none;
    stroke: currentColor;
    stroke-width: 1.8;
    stroke-linecap: round;
    stroke-linejoin: round;
}

/* enquiries: list on the left, the open chat on the right */
.dkx__enq {
    grid-column: span 8;
    display: flex;
    flex-direction: column;
}
.dkx__enq .dkx__txt {
    padding: 34px 36px 28px;
}
.dkx__desk {
    flex: 1;
    display: grid;
    grid-template-columns: 268px minmax(0, 1fr);
    min-height: 356px;
    border-top: 1px solid var(--p-line);
}
.dkx__inbox {
    border-right: 1px solid var(--p-line);
}
.dkx__inbox > p {
    display: flex;
    gap: 18px;
    margin: 0;
    padding: 17px 20px 13px;
    font: 500 14px/1.3 var(--f);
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
    min-width: 20px;
    height: 20px;
    border-radius: 10px;
    background: var(--mari);
    font: 600 12px/1 var(--f);
}
.dkx__inbox > div {
    display: flex;
    gap: 11px;
    padding: 13px 18px 13px 20px;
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
    width: 36px;
    height: 36px;
    border-radius: 50%;
    background: #e4e9f6;
    color: var(--ink-2);
    font: 600 14px/1 var(--f);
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
    font: 600 14.5px/1.3 var(--f);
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
    font: 400 13px/1.4 var(--f);
    color: var(--ink-3);
}
.dkx__chat {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 10px;
    padding: 16px 24px 24px;
    background: #f7f8fc;
}
.dkx__chat p {
    margin: 0;
}
.dkx__who {
    margin: 0 0 6px !important;
    font: 400 13px/1.4 var(--f);
    color: var(--ink-3);
}
.dkx__who b {
    display: block;
    font: 600 15px/1.3 var(--f);
    color: var(--ink);
}
.dkx__msg {
    max-width: 82%;
    padding: 10px 14px;
    border-radius: 16px 16px 16px 5px;
    background: #fff;
    box-shadow: 0 0 0 1px var(--p-line);
    font: 400 15px/1.45 var(--f);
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
    margin: 6px 0 0 12px;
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
    gap: 8px;
    margin-top: auto !important;
    align-self: stretch;
    padding: 11px 14px;
    border-radius: 12px;
    background: #fff4db;
    font: 600 14px/1.2 var(--f);
}
.dkx__note svg {
    width: 19px;
}

/* reviews */
.dkx article.dkx__rev {
    grid-column: span 4;
    display: flex;
    flex-direction: column;
    padding: 34px 30px 30px;
    background: var(--night);
    box-shadow: none;
    color: #fff;
}
.dkx__rev .dkx__txt p {
    color: #bdc4df;
}
.dkx__sum {
    display: grid;
    grid-template-columns: auto 1fr;
    align-items: center;
    gap: 14px 14px;
    margin-top: auto;
    padding-top: 28px;
}
.dkx__sum > b {
    font: 650 56px/1 var(--fp);
    font-stretch: 90%;
    letter-spacing: -0.02em;
}
.dkx__sum > span {
    font: 400 13.5px/1.4 var(--f);
    color: #bdc4df;
}
.dkx__sum ul {
    grid-column: 1 / -1;
    display: grid;
    gap: 6px;
    margin: 0;
    padding: 0;
    list-style: none;
}
.dkx__sum li {
    height: 5px;
    border-radius: 3px;
    background: rgba(255, 255, 255, 0.12);
}
.dkx__sum li i {
    display: block;
    height: 100%;
    border-radius: 3px;
    background: var(--mari);
}
.dkx__stars {
    display: flex;
    gap: 1px;
    margin-bottom: 3px;
}
.dkx article .dkx__stars svg {
    width: 17px;
    fill: var(--mari);
    stroke: none;
}
.dkx__card {
    margin-top: 22px;
    padding: 16px 16px 14px;
    border-radius: 16px;
    background: #fff;
    color: var(--ink);
}
.dkx__card p {
    margin: 0;
    font: 400 14.5px/1.5 var(--f);
}
.dkx__card p:first-child {
    display: flex;
    justify-content: space-between;
    margin-bottom: 5px;
}
.dkx__card p b {
    font-weight: 600;
}
.dkx__card button {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    width: 100%;
    min-height: 44px;
    margin-top: 10px;
    padding: 10px 0 0;
    border: 0;
    border-top: 1px solid var(--p-line);
    background: none;
    color: var(--ink);
    font: 600 14px/1.2 var(--f);
    text-align: left;
    cursor: pointer;
}
.dkx__card button i {
    position: relative;
    flex: none;
    width: 40px;
    height: 24px;
    border-radius: 99px;
    background: #b3bbd0;
    transition: background 0.2s;
}
.dkx__card button i::after {
    content: '';
    position: absolute;
    left: 3px;
    top: 3px;
    width: 18px;
    height: 18px;
    border-radius: 50%;
    background: #fff;
    transition: transform 0.25s var(--ease);
}
.dkx__card button[aria-checked='true'] i {
    background: #14894a;
}
.dkx__card button[aria-checked='true'] i::after {
    transform: translateX(16px);
}
.dkx__card button:focus-visible {
    outline: 2px solid var(--ink);
    outline-offset: 3px;
    border-radius: 6px;
}

/* wishes */
.dkx__wish {
    grid-column: span 5;
    display: flex;
    flex-direction: column;
    padding: 34px 32px 14px;
}
.dkx__list {
    margin-top: auto;
    padding-top: 24px;
}
.dkx__list > p {
    margin: 0 0 6px;
    font: 600 14px/1.3 var(--f);
}
.dkx__list > div {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 0;
    border-top: 1px solid var(--p-line);
}
.dkx__list span {
    flex: 1;
    font: 400 13.5px/1.4 var(--f);
    color: var(--ink-3);
}
.dkx__list span b {
    display: block;
    font: 600 15px/1.3 var(--f);
    color: var(--ink);
}
.dkx__list .no {
    opacity: 0.6;
}
.dkx__list em {
    display: flex;
    align-items: center;
    gap: 5px;
    padding: 6px 11px 6px 8px;
    border-radius: 99px;
    background: #e2f4e9;
    font: 600 13px/1 var(--f);
    color: #14693d;
}
.dkx__list em svg {
    width: 14px;
    stroke-width: 3;
}

/* the smaller tools */
.dkx__more {
    grid-column: span 7;
}
.dkx__more ul {
    display: grid;
    grid-template-columns: 1fr 1fr;
    height: 100%;
    margin: 0;
    padding: 0;
    list-style: none;
}
.dkx__more li {
    padding: 30px 30px 32px;
    border: 0 solid var(--p-line);
}
.dkx__more li:nth-child(odd) {
    border-right-width: 1px;
}
.dkx__more li:nth-child(n + 3) {
    border-top-width: 1px;
}
.dkx article .dkx__more li svg,
.dkx__more li svg {
    width: 26px;
    color: var(--ink);
}
.dkx__more h3 {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 5px 9px;
    margin: 18px 0 0;
    font: 600 17px/1.3 var(--f);
}
.dkx__more h3 span {
    padding: 4px 8px;
    border-radius: 6px;
    background: #fff0cc;
    color: #6b4300;
    font: 600 12px/1.1 var(--f);
}
.dkx__more p {
    margin: 7px 0 0;
    font: 400 15px/1.55 var(--f);
    color: var(--ink-2);
}

@media (max-width: 1099px) {
    .dkx article.dkx__enq,
    .dkx article.dkx__rev,
    .dkx article.dkx__wish,
    .dkx article.dkx__more {
        grid-column: 1 / -1;
    }
}
@media (max-width: 699px) {
    .dkx__grid {
        gap: 16px;
        padding-top: 16px;
        padding-bottom: 76px;
    }
    .dkx article {
        border-radius: 20px;
    }
    .dkx__enq .dkx__txt {
        padding: 26px 20px 22px;
    }
    .dkx__desk {
        grid-template-columns: minmax(0, 1fr);
    }
    .dkx__inbox {
        display: none;
    }
    .dkx__chat {
        min-height: 350px;
        padding: 16px 18px 20px;
    }
    .dkx article.dkx__rev,
    .dkx__wish {
        padding: 26px 20px 20px;
    }
    .dkx__more ul {
        grid-template-columns: minmax(0, 1fr);
    }
    .dkx__more li {
        display: grid;
        grid-template-columns: 26px minmax(0, 1fr);
        gap: 0 16px;
        padding: 20px;
        border-width: 1px 0 0 !important;
    }
    .dkx__more li:first-child {
        border-top-width: 0 !important;
    }
    .dkx__more h3 {
        margin: 1px 0 0;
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
