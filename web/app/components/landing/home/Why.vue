<script setup lang="ts">
// Why Dikho: one customer's week, all of it in one look. Six moments stand on a loop of light: a post,
// the website, a question, a sale, a review, a birthday wish. Each is a piece of the product and is made
// by the one before it; the line then runs back to the start, because the next post brings her in again.
// The line is drawn once when the section comes on screen. Narrower screens tell it as a list.
const { t, locale } = useI18n();
const lang = computed(() => (locale.value === 'hi' || locale.value === 'mr' ? locale.value : 'en') as 'en' | 'hi' | 'mr');
const flow = ref<HTMLElement | null>(null);
const seen = useInView(flow, { margin: '0px 0px -25% 0px' });
// Dim only once the page runs, so nothing stays hidden without JavaScript.
const armed = ref(false);
onMounted(() => (armed.value = true));
const MOMENTS = ['s1', 's2', 's3', 's4', 's5', 's6'] as const;
const STAR = 'M12 3.500l2.600 5.400 5.900.8-4.300 4.100 1 5.800L12 16.900l-5.200 2.700 1-5.800L3.500 9.700l5.900-.8z';
</script>

<template>
    <section id="why" class="dkw">
        <div class="dk-in">
            <header class="dkw__head">
                <h2 class="dk-h2">{{ t('public.home.story.title') }}</h2>
                <p class="dk-lead">{{ t('public.home.story.sub') }}</p>
            </header>

            <div ref="flow" class="dkw__flow" :class="{ wait: armed && !seen }">
                <i class="dkw__loop" aria-hidden="true"></i><i class="dkw__loop on" aria-hidden="true"></i>
                <ol>
                    <li v-for="(m, i) in MOMENTS" :key="m" :style="{ '--i': i }">
                        <div class="dkw__art" :class="m" aria-hidden="true">
                            <LandingArtPost v-if="m === 's1'" kind="mobile" :lang="lang" />
                            <span v-else-if="m === 's2'" class="dkw__web"><small>/business/sai-mobile-point</small><img src="/images/site-designs/mobile_shop.jpg" width="312" height="416" alt="" loading="lazy" decoding="async" /></span>
                            <span v-else-if="m === 's3'" class="dkw__chat"><i><svg viewBox="0 0 24 24"><path d="M4 20l1.300-3.900A8 8 0 1 1 8 19z" /></svg></i><span>{{ t('public.home.press.shops.mobile.ask') }}<small>9:14</small></span></span>
                            <span v-else-if="m === 's4'" class="dkw__kept"><svg viewBox="0 0 44 62"><rect x="2" y="2" width="40" height="58" rx="8" fill="#0b1030" /><rect x="5" y="5" width="34" height="52" rx="5" fill="#ff9a5a" /><path d="M5 38c10-10 22-4 34-16v30a5 5 0 0 1-5 5H10a5 5 0 0 1-5-5z" fill="#7a2f9a" /></svg><span><b>Galaxy A15 5G</b><small>{{ t('public.home.story.kept') }}</small></span></span>
                            <span v-else-if="m === 's5'" class="dkw__rev"><i><svg v-for="n in 5" :key="n" viewBox="0 0 24 24"><path :d="STAR" /></svg></i><span><b>{{ t('public.home.press.shops.mobile.who') }}</b><small>{{ t('public.landing.screen.rev.onSite') }}</small></span></span>
                            <span v-else class="dkw__bday"><svg viewBox="0 0 24 24"><path d="M4 20.500h16M5 20.500V14a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v6.500M5 16.500c1.800 1.400 3.200 1.400 4.700 0 1.500 1.400 3.100 1.400 4.600 0 1.500 1.400 2.900 1.400 4.700 0M12 12V8.500M12 6.200c-1-1-.9-2 0-3.200.9 1.200 1 2.200 0 3.200z" /></svg><span><b>{{ t('public.home.story.wish') }}</b><small>{{ t('public.home.press.shops.mobile.name') }}</small></span></span>
                        </div>
                        <div class="dkw__txt">
                            <p>{{ t(`public.home.story.${m}.at`) }}</p>
                            <h3>{{ t(`public.home.story.${m}.t`) }}</h3>
                            <p>{{ t(`public.home.story.${m}.d`) }}</p>
                        </div>
                    </li>
                </ol>
                <p class="dkw__again"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H6M11.500 6l-6 6 6 6" /></svg>{{ t('public.home.story.again') }}</p>
            </div>
        </div>
    </section>
</template>

<style scoped>
.dkw {
    --ground: #0a0e2c;
    position: relative;
    background:
        radial-gradient(56% 60% at 50% 66%, rgba(84, 66, 190, 0.32), transparent 74%),
        var(--ground);
    color: #fff;
    padding: 84px 0 92px;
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
    display: grid;
    gap: 16px;
}
.dkw__head .dk-lead {
    max-width: 74ch;
    color: #c3cae6;
    text-wrap: balance;
}
.dkw__flow {
    position: relative;
    margin-top: 44px;
}
.dkw ol {
    position: relative;
    margin: 0;
    padding: 0;
    list-style: none;
}
.dkw__art {
    color: var(--ink);
    font: 400 14px/1.4 var(--f);
}
.dkw__art b {
    display: block;
    font: 650 14.5px/1.3 var(--f);
}
.dkw__art small {
    display: block;
    font: 400 12.5px/1.4 var(--f);
    color: var(--ink-2);
}
.dkw__web,
.dkw__chat,
.dkw__kept,
.dkw__rev,
.dkw__bday {
    border-radius: 14px;
    background: #fff;
}
.dkw__web {
    display: block;
    overflow: hidden;
}
.dkw__web img {
    display: block;
    width: 100%;
    height: auto;
}
.dkw__chat i {
    flex: none;
    display: grid;
    place-items: center;
    width: 32px;
    height: 32px;
    border-radius: 50%;
    background: #1fa855;
    color: #fff;
}
.dkw__chat i svg {
    width: 18px;
}
.dkw__kept svg {
    flex: none;
    stroke: none;
}
.dkw__kept small {
    font-weight: 500;
    color: #14693d;
}
.dkw__rev i {
    display: flex;
}
.dkw__rev svg {
    fill: #f2a50c;
    stroke: none;
}
.dkw__bday {
    background: linear-gradient(135deg, #2a4bd6, #14308f);
    color: #fff;
}
.dkw__bday > svg {
    color: #ffd23f;
    stroke-width: 1.7;
}
.dkw__bday small {
    color: #cfdaff;
}
.dkw__txt p {
    margin: 0;
    font: 500 14px/1.35 var(--f);
    color: var(--mari);
}
.dkw__txt h3 {
    margin: 5px 0 0;
    font: 650 24px/1.12 var(--fp);
    font-stretch: 88%;
    letter-spacing: -0.01em;
    text-wrap: balance;
}
.dk-page.deva .dkw__txt h3 {
    font-size: 21px;
    line-height: 1.3;
    letter-spacing: 0;
}
.dkw__txt h3 + p {
    margin-top: 8px;
    font: 400 15px/1.52 var(--f);
    color: #c9d0ea;
}
.dkw__again {
    display: flex;
    align-items: center;
    gap: 10px;
    margin: 0;
    font: 500 15px/1.3 var(--f);
    color: #ffd68a;
}
.dkw__again svg {
    flex: none;
    width: 20px;
}
/* each moment lights up as the line reaches it */
.dkw li > div {
    transition: opacity 0.5s ease calc(var(--i) * 0.42s);
}
.wait li > div {
    opacity: 0.22;
    transition: none;
}

/* wide: the pictures stand on the line, the words are inside the loop */
@media (min-width: 1120px) {
    .dkw__flow {
        --art: 168px;
        padding: 0 34px;
    }
    .dkw ol {
        display: grid;
        grid-template-columns: repeat(6, minmax(0, 1fr));
        gap: 0 26px;
    }
    .dkw li {
        display: grid;
        grid-template: var(--art) auto / minmax(0, 1fr);
    }
    .dkw__art {
        display: flex;
        align-items: flex-end;
    }
    .dkw__art > * {
        max-width: 100%;
        margin-bottom: 14px;
        box-shadow: 0 24px 34px -18px rgba(0, 2, 20, 0.95);
    }
    .dkw__art.s1 > * {
        width: 123px;
    }
    .dkw__web {
        width: 150px;
        height: 147px;
    }
    .dkw__web small {
        padding: 6px 4px;
        background: #e8ecf6;
        font-size: 10px;
        line-height: 1.2;
        text-align: center;
        white-space: nowrap;
    }
    .dkw__chat {
        display: flex;
        gap: 10px;
        padding: 13px;
        border-bottom-left-radius: 4px;
    }
    .dkw__kept {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 11px 14px 11px 12px;
    }
    .dkw__kept svg {
        width: 34px;
    }
    .dkw__rev {
        padding: 13px 13px 13px 12px;
    }
    .dkw__rev i {
        gap: 1px;
        margin-bottom: 6px;
    }
    .dkw__rev svg {
        width: clamp(20px, 1.7vw, 24px);
    }
    .dkw__bday {
        padding: 14px 16px;
    }
    .dkw__bday > svg {
        width: 30px;
        margin-bottom: 4px;
    }
    .dkw__txt {
        position: relative;
        padding: 30px 0 46px;
    }
    /* where the moment stands on the line */
    .dkw__txt::before {
        content: '';
        position: absolute;
        left: 0;
        top: -6px;
        width: 14px;
        height: 14px;
        border-radius: 50%;
        background: var(--mari);
        box-shadow: 0 0 0 5px var(--ground);
    }
    .dkw__loop {
        position: absolute;
        inset: var(--art) 0 0;
        border: 2px solid rgba(255, 255, 255, 0.16);
        border-radius: 40px;
    }
    .dkw__loop.on {
        border-color: var(--mari);
        /* over the top from the left, then back along the foot */
        animation: dkw-round 4.4s cubic-bezier(0.4, 0, 0.3, 1) both;
    }
    .wait .dkw__loop.on {
        animation: none;
        clip-path: inset(0 100% 100% 0);
    }
    @keyframes dkw-round {
        0% {
            clip-path: polygon(0 0, 0 0, 0 50%, 0 50%, 0 50%, 0 50%);
        }
        62% {
            clip-path: polygon(0 0, 100% 0, 100% 50%, 100% 50%, 100% 50%, 0 50%);
        }
        66% {
            clip-path: polygon(0 0, 100% 0, 100% 100%, 100% 100%, 100% 50%, 0 50%);
        }
        99.9% {
            clip-path: polygon(0 0, 100% 0, 100% 100%, 0 100%, 0 50%, 0 50%);
        }
        100% {
            clip-path: none;
        }
    }
    .dkw__again {
        position: absolute;
        left: 50%;
        bottom: 1px;
        padding: 0 20px;
        background: #15144a;
        translate: -50% 50%;
        white-space: nowrap;
    }
}

/* narrower: the same six as a list, a small picture for each, joined by the line */
@media (max-width: 1119px) {
    .dkw {
        padding: 68px 0 72px;
    }
    .dkw__loop {
        display: none;
    }
    .dkw__flow {
        margin-top: 34px;
    }
    .dkw li {
        position: relative;
        display: grid;
        grid-template-columns: 76px minmax(0, 1fr);
        gap: 18px;
        padding-bottom: 20px;
    }
    .dkw li::before {
        content: '';
        position: absolute;
        left: 37px;
        top: 0;
        bottom: 0;
        width: 2px;
        background: var(--mari);
        transform-origin: 0 0;
        transition: transform 0.42s linear calc(var(--i) * 0.42s);
    }
    .wait li::before {
        transform: scaleY(0);
        transition: none;
    }
    .dkw__art {
        position: relative;
    }
    .wait .dkw__art {
        opacity: 1;
    }
    .dkw__art > * {
        width: 76px;
        height: 76px;
        border-radius: 16px;
    }
    .dkw__art.s1 > * {
        height: auto;
        border-radius: 10px;
    }
    .dkw__art span span,
    .dkw__web small {
        display: none;
    }
    .dkw__chat,
    .dkw__kept,
    .dkw__rev,
    .dkw__bday {
        display: grid;
        place-items: center;
    }
    .dkw__chat i {
        width: 44px;
        height: 44px;
    }
    .dkw__chat i svg {
        width: 25px;
    }
    .dkw__kept svg {
        width: 38px;
    }
    .dkw__rev i {
        flex-wrap: wrap;
        justify-content: center;
        width: 62px;
    }
    .dkw__rev svg {
        width: 20px;
    }
    .dkw__bday > svg {
        width: 42px;
    }
    .dkw__txt h3 {
        margin-top: 3px;
        font-size: 23px;
    }
    .dkw__txt h3 + p {
        margin-top: 5px;
        font-size: 15.5px;
        text-wrap: pretty;
    }
    .dkw__again {
        position: relative;
        padding: 0 0 0 94px;
    }
    /* the line turns back up */
    .dkw__again svg {
        position: absolute;
        left: 28px;
        top: 50%;
        width: 22px;
        margin-top: -11px;
        color: var(--mari);
        rotate: 90deg;
    }
}
@media (min-width: 700px) and (max-width: 1119px) {
    .dkw ol {
        display: grid;
        grid-template: repeat(3, auto) / auto-flow minmax(0, 1fr);
        gap: 0 44px;
    }
}
@media (prefers-reduced-motion: reduce) {
    .dkw__loop.on {
        animation: none;
    }
    .dkw li::before,
    .dkw li > div {
        transition: none;
    }
}
</style>
