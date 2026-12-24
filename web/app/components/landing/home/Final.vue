<script setup lang="ts">
// The closing scene: a shopfront at night, as wide as the screen. The shutter rolls up as it comes on
// screen, the sign lights, and inside are the two ways in, between the owner's app and the shop's
// website, with finished posts framed on the wall. On a phone it is a small shop with both phones.
const props = defineProps<{ ctaTo: string; ctaLabel: string; freeNote: string | null }>();
const { t, locale } = useI18n();
const title = computed(() => {
    const full = t('public.home.final.title');
    const m = full.match(/^(.*?)([.।!])$/s);
    return m ? { text: m[1]!, stop: m[2]! } : { text: full, stop: '' };
});
const lang = computed(() => (locale.value === 'hi' || locale.value === 'mr' ? locale.value : 'en') as 'en' | 'hi' | 'mr');
const shop = ref<HTMLElement | null>(null);
const up = useInView(shop, { margin: '0px 0px -38% 0px' });
// The shutter is down only once the page runs, so nothing stays hidden without JavaScript.
const armed = ref(false);
onMounted(() => (armed.value = true));
</script>

<template>
    <section class="dkf" :class="{ shut: armed && !up }">
        <div class="dkf__wide">
            <div ref="shop" class="dkf__shop">
                <div class="dkf__sign">
                    <h2 class="dkf__title">{{ title.text }}<span>{{ title.stop }}</span></h2>
                </div>
                <div class="dkf__canopy" aria-hidden="true"></div>
                <div class="dkf__door">
                    <div class="dkf__wall" aria-hidden="true">
                        <LandingArtPost v-for="(k, i) in (['thali', 'diwali', 'wedding', 'sankranti'] as const)" :key="k" :class="`f${i}`" :kind="k" :lang="lang" />
                    </div>
                    <LandingArtPhone class="dkf__ph a" :turn="[4, 20, -3]" tone="ink"><LandingArtAppHome shop="mobile" shared /></LandingArtPhone>
                    <LandingArtPhone class="dkf__ph b" :turn="[4, -20, 3]" tone="ink">
                        <div class="dkf__site"><img src="/images/landing/site-mobile_shop.webp" width="527" height="3456" alt="" loading="lazy" decoding="async" /></div>
                    </LandingArtPhone>
                    <div class="dkf__inside">
                        <p>{{ t('public.home.final.sub') }}</p>
                        <div class="dkf__cta">
                            <NuxtLink class="dk-btn ink" :to="props.ctaTo">{{ props.ctaLabel }}</NuxtLink>
                            <NuxtLink class="dk-btn dkf__second" to="/pricing">{{ t('public.nav.pricing') }}</NuxtLink>
                        </div>
                        <p v-if="props.freeNote" class="dkf__note">{{ props.freeNote }}</p>
                    </div>
                    <div class="dkf__shutter" aria-hidden="true"><i></i></div>
                </div>
            </div>
        </div>
        <div class="dkf__floor" aria-hidden="true"></div>
    </section>
</template>

<style scoped>
.dkf {
    position: relative;
    background: linear-gradient(180deg, #0a0e2c, #0f1640);
    color: #fff;
    padding: 96px 0 0;
    overflow: clip;
}
.dkf__shop {
    position: relative;
    background: linear-gradient(180deg, #232d68, #1a2256);
    box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.2);
}
/* fascia: the headline as a lit sign */
.dkf__sign {
    position: relative;
    display: grid;
    place-items: center;
    padding: clamp(64px, 6.4vw, 104px) 28px clamp(56px, 5.6vw, 92px);
    background: radial-gradient(46% 120% at 50% 100%, rgba(255, 200, 110, 0.26), transparent);
    text-align: center;
    transition: background 0.4s ease;
}
.dkf__title {
    margin: 0;
    max-width: 14ch;
    font: 650 clamp(44px, 8.4vw, 148px) / 0.94 var(--fp);
    font-stretch: 88%;
    letter-spacing: -0.028em;
    text-wrap: balance;
    text-shadow: 0 0 64px rgba(255, 214, 140, 0.5);
    transition:
        text-shadow 0.4s ease 0.7s,
        color 0.4s ease 0.7s;
}
.dkf__title span {
    color: var(--mari);
}
.shut .dkf__title {
    color: #8f99c8;
    text-shadow: none;
}
/* a plain marigold canopy, from wall to wall */
.dkf__canopy {
    position: relative;
    z-index: 5;
    height: 62px;
    background: linear-gradient(180deg, #ffcb62, var(--mari) 40%, #dd9716 82%, #b97705 82%);
    box-shadow: 0 34px 44px -14px rgba(120, 66, 0, 0.42);
}
/* inside: a warm wall, a counter and a floor */
.dkf__door {
    position: relative;
    display: grid;
    place-items: center;
    height: 640px;
    background:
        linear-gradient(180deg, transparent 87%, #d3a75c 87%, #d3a75c 87.5%, #f0cd8d 87.5%),
        radial-gradient(52% 74% at 50% 34%, #fffdf6, #fff2d4 52%, #f7dda8);
    overflow: hidden;
}
.dkf__door::before,
.dkf__door::after {
    content: '';
    position: absolute;
    z-index: 4;
    top: 0;
    bottom: 0;
    width: clamp(20px, 3.4vw, 64px);
    background: linear-gradient(90deg, #18204f, #28326f);
}
.dkf__door::before {
    left: 0;
}
.dkf__door::after {
    right: 0;
    transform: scaleX(-1);
}
/* finished posts, framed on the wall */
.dkf__wall :deep(.lap) {
    position: absolute;
    top: 82px;
    width: clamp(120px, 11.4vw, 200px);
    border-radius: 4px;
    outline: 9px solid #fff;
    box-shadow:
        0 0 0 10px #d9bd86,
        0 26px 30px -6px rgba(120, 72, 8, 0.45);
}
.dkf__wall :deep(.f0) {
    left: 6.6vw;
}
.dkf__wall :deep(.f1) {
    left: 24.6vw;
    top: 116px;
    width: clamp(90px, 8.2vw, 144px);
}
.dkf__wall :deep(.f2) {
    right: 24.6vw;
    top: 116px;
    width: clamp(90px, 8.2vw, 144px);
}
.dkf__wall :deep(.f3) {
    right: 6.6vw;
}
.dkf__ph {
    position: absolute;
    z-index: 2;
    bottom: -196px;
}
.dkf__ph.a {
    --w: 282;
    left: calc(50% - min(39vw, 600px));
}
.dkf__ph.b {
    --w: 282;
    right: calc(50% - min(39vw, 600px));
}
.dkf__site {
    flex: 1;
    min-height: 0;
    overflow: hidden;
}
.dkf__site img {
    display: block;
    width: 100%;
    height: auto;
}
.dkf__inside {
    position: relative;
    z-index: 3;
    max-width: 440px;
    margin-bottom: 40px;
    text-align: center;
    color: var(--ink);
}
.dkf__inside p {
    margin: 0;
    font: 500 24px/1.42 var(--f);
    text-wrap: balance;
}
.dkf__cta {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 10px;
    margin-top: 28px;
}
.dkf__cta .dk-btn {
    height: 60px;
    padding: 0 32px;
    font-size: 17.5px;
}
.dkf__second {
    background: #fff;
    box-shadow: inset 0 0 0 1px #e3d3ae;
    color: var(--ink);
}
.dkf__second:hover {
    box-shadow: inset 0 0 0 1px var(--ink);
}
.dkf__door .dk-btn:focus-visible {
    outline-color: var(--ink);
}
.dkf__inside .dkf__note {
    margin-top: 18px;
    font: 400 15px/1.4 var(--f);
    color: #6a5327;
}
.dkf__shutter {
    position: absolute;
    z-index: 6;
    inset: 0;
    background: repeating-linear-gradient(180deg, #7e89ab 0 2px, #56608a 2px 15px, #39426c 15px 18px);
    transform: translateY(-101%);
    transition: transform 1.9s cubic-bezier(0.6, 0, 0.2, 1);
}
.dkf__shutter::after {
    content: '';
    position: absolute;
    inset: auto 0 0;
    height: 18px;
    background: #2b335c;
}
.dkf__shutter i {
    position: absolute;
    left: 50%;
    bottom: 40px;
    width: 120px;
    height: 9px;
    margin-left: -60px;
    border-radius: 5px;
    background: #232a50;
}
.shut .dkf__shutter {
    transform: none;
}
/* light on the pavement, only once the shutter is up */
.dkf__floor {
    height: 132px;
    background:
        radial-gradient(56% 128px at 50% 0, rgba(255, 226, 166, 0.5), rgba(255, 210, 130, 0.12) 60%, transparent),
        linear-gradient(180deg, #4a5490 0, #4a5490 3px, #0b1030 3px);
}
.shut .dkf__floor {
    background: linear-gradient(180deg, #39437a 0, #39437a 3px, #0b1030 3px);
}
.dk.deva .dkf__title {
    max-width: 16ch;
    font-size: clamp(36px, 6.4vw, 108px);
    line-height: 1.12;
    letter-spacing: 0;
}

@media (min-width: 1100px) and (max-width: 1359px) {
    .dkf__ph.a,
    .dkf__ph.b {
        --w: 240;
    }
    .dkf__door {
        height: 580px;
    }
    .dkf__wall :deep(.f1),
    .dkf__wall :deep(.f2) {
        display: none;
    }
}
@media (max-width: 1099px) {
    .dkf__door {
        height: 480px;
    }
    .dkf__wall {
        display: none;
    }
    .dkf__ph.a {
        --w: 206;
        left: 5vw;
    }
    .dkf__ph.b {
        --w: 206;
        right: 5vw;
    }
    .dkf__inside {
        max-width: 300px;
    }
    .dkf__inside p {
        font-size: 20px;
    }
}
/* phone: a small shop, the words first, both phones standing below them */
@media (max-width: 819px) {
    .dkf {
        padding-top: 72px;
    }
    .dkf__wide {
        padding: 0 var(--gut);
    }
    .dkf__shop {
        border-radius: 10px 10px 0 0;
    }
    .dkf__sign {
        padding: 40px 18px 36px;
    }
    .dkf__title,
    .dk.deva .dkf__title {
        font-size: clamp(38px, 11.4vw, 72px);
    }
    .dk.deva .dkf__title {
        font-size: clamp(32px, 9.4vw, 60px);
    }
    .dkf__canopy {
        height: 34px;
        margin: 0 -10px;
        clip-path: polygon(24px 0, calc(100% - 24px) 0, 100% 82%, 100% 100%, 0 100%, 0 82%);
    }
    .dkf__door {
        align-items: start;
        height: 580px;
        margin: 0 14px;
        background: linear-gradient(180deg, #e9c98a 0, #fff1d2 13%, #fff9ec 46%, #fbe9c6);
    }
    .dkf__door::before,
    .dkf__door::after {
        display: none;
    }
    .dkf__inside {
        max-width: none;
        width: 100%;
        margin: 0;
        padding: 34px 18px 0;
    }
    .dkf__inside p {
        font-size: 18px;
    }
    .dkf__cta > * {
        flex: 1 1 100%;
    }
    .dkf__cta .dk-btn {
        height: 52px;
        padding: 0 20px;
        font-size: 16.5px;
    }
    .dkf__ph.a {
        --w: 154;
        left: 50%;
        bottom: -112px;
        margin-left: -152px;
    }
    .dkf__ph.b {
        --w: 154;
        right: 50%;
        bottom: -148px;
        margin-right: -152px;
    }
    .dkf__floor {
        height: 64px;
    }
}
@media (min-width: 600px) and (max-width: 819px) {
    .dkf__ph.a {
        --w: 216;
        margin-left: -226px;
        bottom: -150px;
    }
    .dkf__ph.b {
        --w: 216;
        margin-right: -226px;
        bottom: -190px;
    }
    .dkf__cta > * {
        flex: 0 1 220px;
    }
}
@media (max-width: 385px) {
    .dkf__ph.a {
        --w: 138;
        margin-left: -136px;
    }
    .dkf__ph.b {
        --w: 138;
        margin-right: -136px;
    }
}
@media (prefers-reduced-motion: reduce) {
    .dkf__shutter,
    .dkf__title {
        transition: none;
    }
}
</style>
