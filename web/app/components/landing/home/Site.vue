<script setup lang="ts">
// The shop's website: real sample sites on two phones (pictures of the live designs, scrolling while
// on screen), how people find it, and the QR standee for the counter. Pick one of three kinds of shop.
// The band runs from edge to edge; the phones stand out of it into the sections above and below.
const { t, locale } = useI18n();
const SITES = [
    { id: 'mobile', img: 'mobile_shop', h: 3456, slug: 'sai-mobile-point', to: '/preview/mobile_shop?group=electronics&type=mobile_shop', dot: '#a78bfa' },
    { id: 'food', img: 'restaurant', h: 2916, slug: 'kesar-kitchen', to: '/preview/restaurant?group=food&type=restaurant', dot: '#3c1a10' },
    { id: 'beauty', img: 'beauty_parlour', h: 3044, slug: 'aarohi-beauty-parlour', to: '/preview/beauty_parlour?group=beauty&type=beauty_parlour', dot: '#a3154f' },
] as const;
const at = ref(0);
const site = computed(() => SITES[at.value]!);
const next = computed(() => SITES[(at.value + 1) % SITES.length]!);
const root = ref<HTMLElement | null>(null);
const live = useInView(root, { once: false, margin: '-10% 0px -20% 0px' });
const lang = computed(() => (locale.value === 'en' ? '' : `&lang=${locale.value}`));
</script>

<template>
    <section id="website" class="dkv">
        <!-- a sleeping street in the background: shutters down, the website stays open -->
                <svg class="dkv__shut" viewBox="0 0 700 420" preserveAspectRatio="xMaxYMax slice" aria-hidden="true">
                    <defs><pattern id="dkv-slat" width="20" height="12" patternUnits="userSpaceOnUse"><path d="M0 11h20" stroke="#c98509" stroke-width="2" /></pattern></defs>
                    <g fill="#eda31b"><path d="M20 120h190v300H20zM240 80h210v340H240zM480 130h200v290H480z" /></g><g fill="url(#dkv-slat)"><path d="M40 190h150v230H40zM260 160h170v260H260zM500 200h160v220H500z" /></g><g fill="#d98f0d"><path d="M32 140h166v38H32zM252 104h186v42H252zM492 150h176v38H492z" /></g><g fill="#fbd27c"><path d="M52 154h84v8H52zM272 120h110v9H272zM512 164h90v8h-90z" /></g>
                </svg>
        <div ref="root" class="dkv__in" :class="{ live }">
            <div class="dkv__panel">
                <div class="dkv__copy">
                    <h3 class="dk-h2">{{ t('public.home.show.site.t') }}</h3>
                    <p>{{ t('public.landing.story.site.d') }}</p>
                    <div class="dkv__pick" role="group" :aria-label="t('public.home.press.pick')">
                        <button v-for="(s, i) in SITES" :key="s.id" type="button" :class="{ on: at === i }" :aria-pressed="at === i" @click="at = i"><i :style="{ background: s.dot }" aria-hidden="true"></i>{{ t(`public.home.press.cats.${s.id}`) }}</button>
                    </div>
                    <NuxtLink class="dkv__open" :to="site.to + lang">{{ t('public.home.kinds.open') }}<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 16L17 7M9.500 7H17v7.500" /></svg></NuxtLink>
                </div>

                <div class="dkv__stage" aria-hidden="true">
                    <LandingArtPhone class="dkv__ph back" :turn="[4, -24, 5]">
                        <p class="dkv__url"><svg viewBox="0 0 24 24"><path d="M7 11V8a5 5 0 0 1 10 0v3M6 11h12v9H6z" /></svg>/business/{{ next.slug }}</p>
                        <div class="dkv__view"><Transition name="dkv"><img :key="next.img" class="dkv__shot still" :src="`/images/landing/site-${next.img}.webp`" width="527" :height="next.h" alt="" loading="lazy" decoding="async" /></Transition></div>
                    </LandingArtPhone>
                    <LandingArtPhone class="dkv__ph front" :turn="[6, 18, -3]" tone="ink">
                        <p class="dkv__url"><svg viewBox="0 0 24 24"><path d="M7 11V8a5 5 0 0 1 10 0v3M6 11h12v9H6z" /></svg>/business/{{ site.slug }}</p>
                        <div class="dkv__view"><Transition name="dkv"><img :key="site.img" class="dkv__shot" :src="`/images/landing/site-${site.img}.webp`" width="527" :height="site.h" alt="" loading="lazy" decoding="async" /></Transition></div>
                    </LandingArtPhone>

                    <!-- someone nearby searches -->
                    <div class="dkv__find">
                        <p><svg viewBox="0 0 24 24"><path d="M10.500 4a6.500 6.500 0 1 0 0 13 6.500 6.500 0 0 0 0-13zM20 20l-4.800-4.800" /></svg>{{ t(`public.home.site.find.${site.id}`) }}</p>
                        <div>
                            <small>/business/{{ site.slug }}</small>
                            <b>{{ t(`public.home.press.shops.${site.id}.name`) }}</b>
                            <span>{{ t(`public.home.press.shops.${site.id}.sells`) }}</span>
                            <em>{{ t('public.home.site.open') }}</em>
                        </div>
                    </div>

                    <!-- the counter standee -->
                    <div class="dkv__stand">
                        <div class="dkv__card">
                            <b>{{ t(`public.home.press.shops.${site.id}.name`) }}</b>
                            <LandingArtQr />
                            <span>{{ t('public.home.site.scan') }}</span>
                        </div>
                        <i class="dkv__foot"></i>
                    </div>
                </div>

                <dl class="dkv__two">
                    <div><dt>{{ t('public.home.extras.search.t') }}</dt><dd>{{ t('public.home.extras.search.d') }}</dd></div>
                    <div><dt>{{ t('public.home.extras.qr.t') }}</dt><dd>{{ t('public.home.extras.qr.d') }}</dd></div>
                </dl>
            </div>
        </div>
    </section>
</template>

<style scoped>
.dkv {
    position: relative;
    z-index: 1;
    background: linear-gradient(100deg, #ffc04a, var(--mari) 46%, #f2a51b);
    color: var(--ink);
}
.dkv__in {
    max-width: var(--wrap);
    margin: 0 auto;
    padding: 0 var(--gut);
}
.dkv__panel {
    position: relative;
    display: grid;
    grid-template-columns: minmax(0, 0.76fr) minmax(0, 1fr);
    grid-template-rows: auto 1fr;
    column-gap: 40px;
}
.dkv__shut {
    position: absolute;
    right: 0;
    bottom: 0;
    width: 62%;
    height: 82%;
    -webkit-mask-image: linear-gradient(90deg, transparent, #000 34%);
    mask-image: linear-gradient(90deg, transparent, #000 34%);
}
.dkv__copy {
    position: relative;
    padding: 88px 0 0;
}
.dkv__copy .dk-h2 {
    max-width: 12ch;
}
.dkv__copy > p {
    margin: 20px 0 0;
    max-width: 46ch;
    font: 400 17.5px/1.58 var(--f);
    color: #33290c;
}
.dkv__pick {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin-top: 24px;
}
.dkv__pick button {
    display: flex;
    align-items: center;
    gap: 8px;
    height: 40px;
    padding: 0 12px 0 9px;
    border: 0;
    border-radius: 10px;
    background: rgba(255, 255, 255, 0.34);
    color: var(--ink);
    font: 500 14px/1 var(--f);
    cursor: pointer;
    transition: background 0.2s;
}
.dkv__pick button:hover {
    background: rgba(255, 255, 255, 0.6);
}
.dkv__pick button.on {
    background: var(--ink);
    color: #fff;
}
.dkv__pick i {
    width: 14px;
    height: 14px;
    border-radius: 50%;
    box-shadow: 0 0 0 2px #fff;
}
.dkv__open {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    margin-top: 18px;
    padding: 6px 0;
    color: var(--ink);
    font: 600 15.5px/1.2 var(--f);
    text-decoration: underline;
    text-decoration-thickness: 1.5px;
    text-underline-offset: 4px;
}
.dkv__open svg {
    width: 18px;
    fill: none;
    stroke: currentColor;
    stroke-width: 2.2;
    stroke-linecap: round;
    stroke-linejoin: round;
    transition: transform 0.25s var(--ease);
}
.dkv__open:hover svg {
    transform: translate(2px, -2px);
}
.dkv button:focus-visible,
.dkv a:focus-visible {
    outline: 2px solid var(--ink);
    outline-offset: 3px;
    border-radius: 8px;
}
.dkv__two {
    position: relative;
    grid-column: 1;
    align-self: end;
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 0 32px;
    margin: 40px 0 72px;
    padding-top: 22px;
    border-top: 1.5px solid rgba(13, 19, 51, 0.2);
}
.dkv__two dt {
    font: 600 15px/1.3 var(--f);
}
.dkv__two dd {
    margin: 6px 0 0;
    font: 400 14.5px/1.5 var(--f);
    color: #3a2f10;
}

.dkv__stage {
    position: relative;
    grid-area: 1 / 2 / 3 / 3;
    width: 690px;
    min-height: 640px;
    justify-self: end;
}
.dkv__ph {
    position: absolute;
}
.dkv__ph.front {
    --w: 324;
    left: 74px;
    top: -86px;
    z-index: 2;
}
.dkv__ph.back {
    --w: 278;
    left: 390px;
    top: -14px;
}
.dkv__url {
    flex: none;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    margin: 2px 14px 9px;
    padding: 8px 12px;
    border-radius: 99px;
    background: #e8ecf6;
    font: 500 12px/1 var(--f);
    color: var(--ink-2);
}
.dkv__url svg {
    width: 12px;
    fill: none;
    stroke: currentColor;
    stroke-width: 2.4;
    stroke-linejoin: round;
}
.dkv__view {
    position: relative;
    flex: 1;
    min-height: 0;
    overflow: hidden;
}
.dkv__shot {
    position: absolute;
    left: 0;
    top: 0;
    width: 100%;
    height: auto;
    will-change: transform;
}
.live .dkv__shot:not(.still) {
    animation: dkv-pan 26s cubic-bezier(0.45, 0, 0.55, 1) infinite alternate;
}
@keyframes dkv-pan {
    0%,
    9% {
        transform: translateY(0);
    }
    30%,
    38% {
        transform: translateY(-24%);
    }
    60%,
    68% {
        transform: translateY(-46%);
    }
    92%,
    100% {
        transform: translateY(-62%);
    }
}
.dkv-enter-active,
.dkv-leave-active {
    transition: opacity 0.45s ease;
}
.dkv-enter-from,
.dkv-leave-to {
    opacity: 0;
}
.dkv__find {
    position: absolute;
    z-index: 3;
    left: -18px;
    top: 398px;
    width: 262px;
    border-radius: 16px;
    background: #fff;
    box-shadow: 0 30px 44px -20px rgba(70, 40, 0, 0.6);
    overflow: hidden;
}
.dkv__find p {
    display: flex;
    align-items: center;
    gap: 9px;
    margin: 0;
    padding: 12px 14px;
    background: #eef1fa;
    font: 500 14px/1.2 var(--f);
    white-space: nowrap;
}
.dkv__find svg {
    width: 17px;
    flex: none;
    fill: none;
    stroke: var(--ink-3);
    stroke-width: 2.2;
    stroke-linecap: round;
}
.dkv__find div {
    padding: 12px 14px 14px;
    display: grid;
    gap: 3px;
    font: 400 13px/1.4 var(--f);
    color: var(--ink-2);
}
.dkv__find small {
    font: 400 12px/1.2 var(--f);
    color: var(--ink-3);
}
.dkv__find b {
    font: 600 16.5px/1.25 var(--f);
    color: #1b45b4;
}
.dkv__find em {
    font-style: normal;
    font-weight: 500;
    color: #157a40;
}
/* acrylic standee on the counter */
.dkv__stand {
    position: absolute;
    z-index: 4;
    right: 0;
    bottom: 0;
    width: 168px;
}
.dkv__card {
    position: relative;
    display: grid;
    justify-items: center;
    gap: 10px;
    padding: 15px 14px 14px;
    border-radius: 9px;
    background: #fff;
    box-shadow:
        0 0 0 6px rgba(255, 255, 255, 0.45),
        0 0 0 7px rgba(255, 255, 255, 0.85),
        0 26px 30px -14px rgba(70, 40, 0, 0.6);
    text-align: center;
}
.dkv__card::after {
    content: '';
    position: absolute;
    inset: -6px;
    border-radius: 13px;
    background: linear-gradient(115deg, rgba(255, 255, 255, 0.65), transparent 26%);
    pointer-events: none;
}
.dkv__card b {
    font: 700 17px/1.1 var(--fp);
    font-stretch: 86%;
}
.dkv__card svg {
    width: 112px;
}
.dkv__card span {
    font: 500 12px/1.25 var(--f);
    color: var(--ink-2);
}
.dkv__foot {
    display: block;
    height: 24px;
    margin: 6px -14px 0;
    border-radius: 3px 3px 0 0;
    background: linear-gradient(180deg, rgba(255, 255, 255, 0.9) 0 3px, rgba(255, 255, 255, 0.42) 3px);
    clip-path: polygon(9% 0, 91% 0, 100% 100%, 0 100%);
}
@media (max-width: 1339px) {
    .dkv__stage {
        width: 590px;
        min-height: 590px;
    }
    .dkv__ph.front {
        --w: 284;
        left: 46px;
        top: -64px;
    }
    .dkv__ph.back {
        --w: 240;
        left: 322px;
        top: -4px;
    }
    .dkv__find {
        left: -14px;
        top: 360px;
        width: 246px;
    }
    .dkv__stand {
        width: 154px;
    }
}
@media (max-width: 1099px) {
    .dkv__panel {
        grid-template-columns: minmax(0, 1fr);
        grid-template-rows: none;
    }
    .dkv__copy {
        padding-top: 72px;
    }
    .dkv__copy .dk-h2 {
        max-width: 16ch;
    }
    .dkv__stage {
        grid-area: auto;
        justify-self: center;
        margin-top: 44px;
        min-height: 628px;
    }
    .dkv__ph.front {
        top: 0;
    }
    .dkv__ph.back {
        top: 60px;
    }
    .dkv__find {
        top: 420px;
    }
    .dkv__shut {
        width: 100%;
        height: 560px;
        bottom: 0;
    }
    /* the two facts close the band, on a darker strip that the standee stands on */
    .dkv__two {
        margin: 0 calc(var(--gut) * -1);
        padding: 24px var(--gut) 30px;
        border: 0;
        background: #dc920c;
    }
    .dkv__two dd {
        color: #2c2208;
    }
}
/* phone: one thing at a time. One website on one phone, standing behind the darker strip; then the two ways
   people find it, each picture right above its own words */
@media (max-width: 699px) {
    .dkv__panel {
        grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
        grid-template-rows: auto auto auto auto;
        column-gap: 18px;
    }
    .dkv__copy {
        grid-column: 1 / -1;
        padding-top: 64px;
    }
    .dkv__copy > p {
        font-size: 16.5px;
    }
    .dkv__pick {
        flex-wrap: nowrap;
        gap: 6px;
        margin-inline: calc(var(--gut) * -1);
        padding-inline: var(--gut);
        overflow-x: auto;
        scrollbar-width: none;
    }
    .dkv__pick::-webkit-scrollbar {
        display: none;
    }
    .dkv__pick button {
        flex: none;
        height: 44px;
        padding: 0 12px 0 9px;
        gap: 7px;
    }
    .dkv__stage,
    .dkv__two {
        display: contents;
    }
    .dkv__ph.back {
        display: none;
    }
    .dkv__ph.front {
        --w: 236;
        position: relative;
        left: auto;
        top: auto;
        z-index: 1;
        grid-column: 1 / -1;
        grid-row: 2;
        justify-self: center;
        margin: 30px 0 -72px;
    }
    /* the strip that the phone stands behind */
    .dkv__panel::after {
        content: '';
        position: relative;
        z-index: 2;
        grid-column: 1 / -1;
        grid-row: 3 / 5;
        margin-inline: calc(var(--gut) * -1);
        background: #dc920c;
        box-shadow: 0 -22px 30px -24px rgba(70, 40, 0, 0.7);
    }
    .dkv__find,
    .dkv__stand {
        position: relative;
        inset: auto;
        z-index: 3;
        grid-row: 3;
        width: auto;
        margin-top: 28px;
    }
    .dkv__find {
        grid-column: 1;
        display: flex;
        flex-direction: column;
        border-radius: 14px;
        box-shadow: 0 18px 26px -18px rgba(70, 40, 0, 0.6);
    }
    .dkv__find p {
        gap: 7px;
        padding: 11px 12px;
        font-size: 13px;
        white-space: normal;
    }
    .dkv__find div {
        flex: 1;
        align-content: center;
        padding: 12px 12px 14px;
    }
    .dkv__find small {
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .dkv__find b {
        font-size: 16px;
    }
    .dkv__stand {
        grid-column: 2;
    }
    .dkv__card {
        box-sizing: border-box;
        height: 100%;
        align-content: center;
        gap: 8px;
        padding: 14px 10px 12px;
        border-radius: 14px;
        box-shadow: 0 18px 26px -18px rgba(70, 40, 0, 0.6);
    }
    .dkv__card::after,
    .dkv__foot {
        display: none;
    }
    .dkv__card b {
        font-size: 15px;
    }
    .dkv__card svg {
        width: 96px;
    }
    .dkv__two > div {
        position: relative;
        z-index: 3;
        grid-area: 4 / 1;
        padding: 18px 0 34px;
    }
    .dkv__two > div + div {
        grid-column: 2;
    }
    .dkv__shut {
        display: none;
    }
}
@media (min-width: 420px) and (max-width: 699px) {
    .dkv__ph.front {
        --w: 264;
    }
}
@media (prefers-reduced-motion: reduce) {
    .dkv__shot {
        animation: none !important;
    }
}
</style>
