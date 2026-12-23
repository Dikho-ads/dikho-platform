<script setup lang="ts">
// The closing scene: a shopfront at night. The shutter rolls up as it comes on screen, the sign
// lights, and inside are the two ways in, between the owner's app and the shop's website.
const props = defineProps<{ ctaTo: string; ctaLabel: string; freeNote: string | null }>();
const { t } = useI18n();
const title = computed(() => {
    const full = t('public.home.final.title');
    const m = full.match(/^(.*?)([.।!])$/s);
    return m ? { text: m[1]!, stop: m[2]! } : { text: full, stop: '' };
});
const shop = ref<HTMLElement | null>(null);
const up = useInView(shop, { margin: '0px 0px -38% 0px' });
// The shutter is down only once the page runs, so nothing stays hidden without JavaScript.
const armed = ref(false);
onMounted(() => (armed.value = true));
</script>

<template>
    <section class="dkf" :class="{ shut: armed && !up }">
        <div class="dk-in">
            <div ref="shop" class="dkf__shop">
                <div class="dkf__sign">
                    <h2 class="dkf__title">{{ title.text }}<span>{{ title.stop }}</span></h2>
                </div>
                <div class="dkf__canopy" aria-hidden="true"></div>
                <div class="dkf__door">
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
    background: linear-gradient(180deg, #0a0f2a, #0f1640);
    color: #fff;
    padding: 112px 0 0;
    overflow: clip;
}
.dkf__shop {
    position: relative;
    border-radius: 10px 10px 0 0;
    background: #1c2556;
    box-shadow:
        inset 0 1px 0 rgba(255, 255, 255, 0.16),
        inset 1px 0 0 rgba(255, 255, 255, 0.06),
        inset -1px 0 0 rgba(255, 255, 255, 0.06);
}
/* fascia: the headline as a lit sign */
.dkf__sign {
    display: grid;
    place-items: center;
    margin: 0 22px;
    padding: 62px 28px 56px;
    text-align: center;
}
.dkf__title {
    margin: 0;
    max-width: 16ch;
    font: 650 clamp(40px, 6vw, 86px) / 0.98 var(--fp);
    font-stretch: 88%;
    letter-spacing: -0.022em;
    text-wrap: balance;
    text-shadow: 0 0 44px rgba(255, 214, 140, 0.42);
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
/* a plain marigold canopy */
.dkf__canopy {
    position: relative;
    z-index: 3;
    height: 44px;
    margin: 0 -10px;
    background: linear-gradient(180deg, #ffc857, var(--mari) 40%, #dd9716 82%, #c58209 82%);
    clip-path: polygon(24px 0, calc(100% - 24px) 0, 100% 82%, 100% 100%, 0 100%, 0 82%);
}
.dkf__door {
    position: relative;
    display: grid;
    place-items: center;
    height: 420px;
    margin: 0 30px;
    background: linear-gradient(180deg, #e9c98a 0, #fff1d2 13%, #fff9ec 46%, #fbe9c6);
    overflow: hidden;
}
.dkf__ph {
    position: absolute;
    bottom: -190px;
}
.dkf__ph.a {
    --w: 246;
    left: 44px;
}
.dkf__ph.b {
    --w: 246;
    right: 44px;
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
    max-width: 380px;
    padding: 24px 0 0;
    text-align: center;
    color: var(--ink);
}
.dkf__inside p {
    margin: 0;
    font: 500 21px/1.45 var(--f);
    text-wrap: balance;
}
.dkf__cta {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 10px;
    margin-top: 26px;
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
    margin-top: 16px;
    font: 400 14px/1.4 var(--f);
    color: #6a5327;
}
.dkf__shutter {
    position: absolute;
    z-index: 2;
    inset: 0;
    background: repeating-linear-gradient(180deg, #7e89ab 0 2px, #56608a 2px 13px, #39426c 13px 16px);
    transform: translateY(-101%);
    transition: transform 1.7s cubic-bezier(0.6, 0, 0.2, 1);
}
.dkf__shutter::after {
    content: '';
    position: absolute;
    inset: auto 0 0;
    height: 16px;
    background: #2b335c;
}
.dkf__shutter i {
    position: absolute;
    left: 50%;
    bottom: 34px;
    width: 96px;
    height: 8px;
    margin-left: -48px;
    border-radius: 4px;
    background: #232a50;
}
.shut .dkf__shutter {
    transform: none;
}
/* light on the pavement, only once the shutter is up */
.shut .dkf__floor {
    background: linear-gradient(180deg, #39437a 0, #39437a 2px, #0b1030 2px);
}
.dkf__floor {
    height: 96px;
    background:
        radial-gradient(44% 90px at 50% 0, rgba(255, 226, 166, 0.55), rgba(255, 210, 130, 0.1) 60%, transparent),
        linear-gradient(180deg, #39437a 0, #39437a 2px, #0b1030 2px);
    transition: opacity 0.8s ease 0.7s;
}
.dk.deva .dkf__title {
    font-size: clamp(34px, 4.8vw, 66px);
    line-height: 1.16;
    letter-spacing: 0;
}

@media (max-width: 1099px) {
    .dkf__ph.a {
        --w: 200;
        left: 14px;
    }
    .dkf__ph.b {
        --w: 200;
        right: 14px;
    }
    .dkf__inside {
        max-width: 300px;
    }
}
@media (max-width: 819px) {
    .dkf {
        padding-top: 72px;
    }
    .dkf__sign {
        margin: 0;
        padding: 40px 18px 36px;
    }
    .dkf__canopy {
        height: 34px;
    }
    /* phone: the words first, both phones standing below them */
    .dkf__door {
        align-items: start;
        height: 560px;
        margin: 0 14px;
    }
    .dkf__inside {
        max-width: none;
        width: 100%;
        padding: 34px 18px 0;
    }
    .dkf__inside p {
        font-size: 18px;
    }
    .dkf__cta > * {
        flex: 1 1 100%;
    }
    .dkf__ph.a {
        --w: 170;
        left: 50%;
        bottom: -150px;
        margin-left: -164px;
    }
    .dkf__ph.b {
        --w: 170;
        right: 50%;
        bottom: -190px;
        margin-right: -164px;
    }
    .dkf__floor {
        height: 64px;
    }
}
@media (prefers-reduced-motion: reduce) {
    .dkf__shutter,
    .dkf__title {
        transition: none;
    }
}
</style>
