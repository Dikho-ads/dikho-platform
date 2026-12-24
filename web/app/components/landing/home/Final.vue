<script setup lang="ts">
// The closing scene: a street at night, all of it in one look, where only one shop is lit. The shutter
// rolls up as it comes on screen, the sign lights, and inside are the two ways in, between the owner's
// app and the shop's website. Its height follows the screen, so roof and pavement are seen together.
const props = defineProps<{ ctaTo: string; ctaLabel: string; freeNote: string | null }>();
const { t } = useI18n();
const title = computed(() => {
    const full = t('public.home.final.title');
    const m = full.match(/^(.*?)([.।!])$/s);
    return m ? { text: m[1]!, stop: m[2]! } : { text: full, stop: '' };
});
const shop = ref<HTMLElement | null>(null);
const up = useInView(shop, { margin: '0px 0px -34% 0px' });
// The shutter is down only once the page runs, so nothing stays hidden without JavaScript.
const armed = ref(false);
onMounted(() => (armed.value = true));
</script>

<template>
    <section class="dkf" :class="{ shut: armed && !up }">
        <div class="dkf__street">
            <LandingArtStreet class="dkf__next a" part="a" /><LandingArtStreet class="dkf__next b" part="b" />
            <div ref="shop" class="dkf__shop">
                <div class="dkf__sign">
                    <h2 class="dkf__title">{{ title.text }}<span>{{ title.stop }}</span></h2>
                </div>
                <div class="dkf__canopy" aria-hidden="true"></div>
                <div class="dkf__door">
                    <LandingArtPhone class="dkf__ph a" :turn="[4, 18, -3]" tone="ink"><LandingArtAppHome shop="mobile" shared /></LandingArtPhone>
                    <LandingArtPhone class="dkf__ph b" :turn="[4, -18, 3]" tone="ink">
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
    background:
        radial-gradient(48% 62% at 50% 72%, rgba(255, 190, 96, 0.16), transparent 72%),
        linear-gradient(180deg, #0a0e2c, #151c4e);
    color: #fff;
    padding: 64px 0 0;
    overflow: clip;
}
.dkf__street {
    position: relative;
    padding: 0 var(--gut);
}
/* the closed shops on both sides, out to the edges of the screen */
.dkf__next {
    position: absolute;
    bottom: 0;
}
.dkf__next.a {
    right: calc(50% + min(50% - var(--gut), 520px) - 2px);
}
.dkf__next.b {
    left: calc(50% + min(50% - var(--gut), 520px) - 2px);
}
.dkf__shop {
    position: relative;
    max-width: 1040px;
    margin: 0 auto;
    background: linear-gradient(180deg, #2a3576, #1b2359);
}
/* the ledge of the roof */
.dkf__shop::before {
    content: '';
    position: absolute;
    left: -12px;
    right: -12px;
    top: -14px;
    height: 16px;
    background: linear-gradient(180deg, #5a68b4, #3a478c);
}
/* fascia: the headline as a lit sign */
.dkf__sign {
    display: grid;
    place-items: center;
    padding: clamp(28px, 4.6svh, 46px) 24px clamp(24px, 4svh, 40px);
    background: radial-gradient(50% 130% at 50% 100%, rgba(255, 200, 110, 0.28), transparent);
    text-align: center;
}
.dkf__title {
    margin: 0;
    font: 650 clamp(48px, 5.6vw, 78px) / 1 var(--fp);
    font-stretch: 88%;
    letter-spacing: -0.024em;
    text-wrap: balance;
    text-shadow: 0 0 46px rgba(255, 214, 140, 0.55);
    transition:
        text-shadow 0.4s ease 0.7s,
        color 0.4s ease 0.7s;
}
.dk-page.deva .dkf__title {
    font-size: clamp(40px, 4.6vw, 64px);
    line-height: 1.18;
    letter-spacing: 0;
}
.dkf__title span {
    color: var(--mari);
}
.shut .dkf__title {
    color: #8f99c8;
    text-shadow: none;
}
/* a plain marigold canopy, wider than the shop */
.dkf__canopy {
    position: relative;
    z-index: 5;
    height: 42px;
    margin: 0 -22px;
    background: linear-gradient(180deg, #ffcb62, var(--mari) 40%, #dd9716 80%, #b97705 80%);
    clip-path: polygon(30px 0, calc(100% - 30px) 0, 100% 80%, 100% 100%, 0 100%, 0 80%);
}
/* inside: a warm wall, a counter and a floor */
.dkf__door {
    position: relative;
    display: grid;
    place-items: center;
    height: clamp(286px, calc(100svh - 470px), 390px);
    margin: 0 26px;
    background:
        linear-gradient(180deg, transparent 88%, #d3a75c 88%, #d3a75c 88.7%, #f0cd8d 88.7%),
        linear-gradient(180deg, rgba(160, 98, 16, 0.4), transparent 11%),
        radial-gradient(56% 90% at 50% 34%, #fffdf6, #fff2d4 56%, #f7dda8);
    overflow: hidden;
}
.dkf__ph {
    --w: 196;
    position: absolute;
    z-index: 2;
    top: 34px;
}
.dkf__ph.a {
    left: 7%;
}
.dkf__ph.b {
    right: 7%;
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
    max-width: 400px;
    margin-bottom: 26px;
    text-align: center;
    color: var(--ink);
}
.dkf__inside p {
    margin: 0;
    font: 500 21px/1.42 var(--f);
    text-wrap: balance;
}
.dkf__cta {
    display: flex;
    justify-content: center;
    gap: 10px;
    margin-top: 22px;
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
    margin-top: 14px;
    font: 400 14.5px/1.4 var(--f);
    color: #6a5327;
}
.dkf__shutter {
    position: absolute;
    z-index: 6;
    inset: 0;
    background: repeating-linear-gradient(180deg, #7e89ab 0 2px, #56608a 2px 13px, #39426c 13px 16px);
    transform: translateY(-101%);
    transition: transform 1.6s cubic-bezier(0.6, 0, 0.2, 1);
}
.dkf__shutter::after {
    content: '';
    position: absolute;
    inset: auto 0 0;
    height: 14px;
    background: #2b335c;
}
.dkf__shutter i {
    position: absolute;
    left: 50%;
    bottom: 30px;
    width: 96px;
    height: 8px;
    margin-left: -48px;
    border-radius: 4px;
    background: #232a50;
}
.shut .dkf__shutter {
    transform: none;
}
/* the pavement: light falls on it only once the shutter is up */
.dkf__floor {
    position: relative;
    height: 76px;
    background:
        radial-gradient(620px 74px at 50% 0, rgba(255, 226, 166, 0.55), rgba(255, 210, 130, 0.14) 62%, transparent),
        linear-gradient(180deg, #4a5490 0 3px, #1b2250 3px 26px, #0b1030 26px);
}
.shut .dkf__floor {
    background: linear-gradient(180deg, #39437a 0 3px, #151b44 3px 26px, #0b1030 26px);
}

@media (max-width: 1099px) {
    .dkf__shop {
        max-width: 860px;
    }
    .dkf__next.a {
        right: calc(50% + min(50% - var(--gut), 430px) - 2px);
    }
    .dkf__next.b {
        left: calc(50% + min(50% - var(--gut), 430px) - 2px);
    }
    .dkf__ph {
        --w: 168;
    }
    .dkf__ph.a {
        left: 4%;
    }
    .dkf__ph.b {
        right: 4%;
    }
    .dkf__inside {
        max-width: 300px;
    }
    .dkf__inside p {
        font-size: 18.5px;
    }
}
/* phone: a small shop, the words first; both phones stand in a row of their own below them, so however long the
   words get (Hindi, a narrow screen) nothing meets */
@media (max-width: 819px) {
    .dkf {
        padding-top: 60px;
    }
    .dkf__sign {
        padding: 28px 14px 24px;
    }
    .dkf__title {
        max-width: 14ch;
        font-size: clamp(36px, 10.4vw, 64px);
    }
    .dk-page.deva .dkf__title {
        max-width: 16ch;
        font-size: clamp(31px, 8.8vw, 54px);
    }
    .dkf__canopy {
        height: 32px;
        margin: 0 -10px;
        clip-path: polygon(20px 0, calc(100% - 20px) 0, 100% 80%, 100% 100%, 0 100%, 0 80%);
    }
    .dkf__door {
        grid-template-columns: 1fr 1fr;
        grid-template-rows: auto 186px;
        place-items: start center;
        column-gap: 14px;
        height: auto;
        margin: 0 12px;
        background: linear-gradient(180deg, #e9c98a 0, #fff1d2 13%, #fff9ec 46%, #fbe9c6);
    }
    .dkf__inside {
        grid-column: 1 / -1;
        grid-row: 1;
        justify-self: center;
        max-width: 420px;
        width: 100%;
        margin: 0;
        padding: 26px 14px 30px;
    }
    .dkf__inside p {
        font-size: 17.5px;
    }
    .dkf__cta {
        margin-top: 18px;
    }
    .dkf__cta .dk-btn {
        flex: 1;
        padding: 0 10px;
        font-size: 16px;
    }
    .dkf__ph {
        --w: 116;
        position: relative;
        top: auto;
        grid-row: 2;
    }
    .dkf__ph.a {
        left: auto;
        grid-column: 1;
        justify-self: end;
    }
    .dkf__ph.b {
        right: auto;
        grid-column: 2;
        justify-self: start;
        margin-top: 16px;
    }
    .dkf__floor {
        height: 52px;
    }
}
@media (min-width: 600px) and (max-width: 819px) {
    .dkf__door {
        grid-template-rows: auto 230px;
        column-gap: 24px;
    }
    .dkf__ph {
        --w: 150;
    }
}
@media (prefers-reduced-motion: reduce) {
    .dkf__shutter,
    .dkf__title {
        transition: none;
    }
}
</style>
