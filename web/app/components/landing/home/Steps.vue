<script setup lang="ts">
// How to start: a road with three kilometre stones. At each one stands a phone with the real screen of
// that step (setup, the website going live, sharing the link). The centre line of the road turns
// marigold up to the last stone as the section comes on screen. On a phone the road runs down the side.
const { t } = useI18n();
const road = ref<HTMLElement | null>(null);
const seen = useInView(road, { margin: '0px 0px -20% 0px' });
const STEPS = [
    { id: 'setup', title: 'public.landing.story.setup.t', text: 'public.landing.story.setup.d', turn: [4, 14, -2] },
    { id: 'site', title: 'public.landing.story.site.t', text: 'public.landing.story.site.d', turn: [4, 0, 0] },
    { id: 'share', title: 'public.landing.steps.share.t', text: 'public.landing.steps.share.d', turn: [4, -14, 2] },
] as const;
const KEYS = ['qwertyuiop', 'asdfghjkl', 'zxcvbnm'].map((r) => Array.from(r));
</script>

<template>
    <section id="how" class="dkst" :class="{ seen }">
        <div class="dk-in dkst__in">
            <header class="dkst__head">
                <h2 class="dk-h2">{{ t('public.landing.steps.title') }}</h2>
                <p class="dk-lead">{{ t('public.landing.steps.sub') }}</p>
            </header>

            <div class="dkst__way">
        <svg class="dkst__land" viewBox="0 0 1600 420" preserveAspectRatio="none" aria-hidden="true">
            <path d="M0 420V250Q220 150 470 214t470-16 660 6v216z" fill="#d3e0f4" /><path d="M0 420V318q250-70 520-20t560-14 520 10v126z" fill="#c0d2ec" />
        </svg>

        <div ref="road" class="dkst__road" aria-hidden="true"><i></i></div>
            <ol class="dkst__list">
                <li v-for="(s, i) in STEPS" :key="s.id" class="dkst__step" :data-n="i + 1">
                    <div class="dkst__scene" aria-hidden="true">
                        <LandingArtPhone class="dkst__phone" :turn="[...s.turn]" :tone="i === 1 ? 'ink' : 'steel'" :class="s.id">
                            <div v-if="s.id === 'setup'" class="dkst__app"><LandingDemoSetup /><div class="dkst__keys"><span v-for="(row, ri) in KEYS" :key="ri"><b v-for="k in row" :key="k">{{ k }}</b></span></div></div>
                            <div v-else-if="s.id === 'site'" class="dkst__site">
                                <img src="/images/landing/site-mobile_shop.webp" width="527" height="3456" alt="" loading="lazy" decoding="async" />
                                <span class="dkst__live"><i></i>{{ t('public.landing.screen.site.live') }}</span>
                            </div>
                            <div v-else class="dkst__app wa"><LandingDemoShare /></div>
                        </LandingArtPhone>
                        <!-- the kilometre stone -->
                        <svg class="dkst__stone" viewBox="0 0 96 132"><ellipse cx="48" cy="124" rx="46" ry="7" fill="#1b2430" opacity=".3" /><path d="M10 122V48a38 38 0 0 1 76 0v74z" fill="#cfc9bb" /><path d="M10 122V48a38 38 0 0 1 72-17 40 40 0 0 0-62 34v57z" fill="#fff" /><path d="M14 122V48a34 34 0 0 1 68 0v74z" fill="#fdfbf4" /><path d="M14 58V48a34 34 0 0 1 68 0v10z" fill="#f7b32b" /><text x="48" y="101" text-anchor="middle" fill="#0d1333" font-family="'Anek Latin', sans-serif" font-weight="700" font-size="46">{{ i + 1 }}</text></svg>
                    </div>
                    <div class="dkst__txt">
                        <p class="dkst__n">{{ t('public.home.steps.n', { n: i + 1 }) }}</p>
                        <h3 class="dk-h3">{{ t(s.title) }}</h3>
                        <p>{{ t(s.text) }}</p>
                    </div>
                </li>
            </ol>
            </div>
        </div>
    </section>
</template>

<style scoped>
.dkst {
    --scene: 410px;
    --road: 84px;
    position: relative;
    background: #e8eff9;
    color: var(--ink);
    overflow: clip;
}
.dkst__in {
    position: relative;
    padding-top: 112px;
    padding-bottom: 104px;
}
.dkst__head {
    display: grid;
    grid-template-columns: minmax(0, 1.25fr) minmax(0, 1fr);
    gap: 20px 72px;
    align-items: end;
}
.dkst__head .dk-h2 {
    max-width: 15ch;
}
.dkst__head .dk-lead {
    max-width: 42ch;
    color: var(--ink-2);
}
.dkst__way {
    position: relative;
    margin-top: 60px;
}
/* under the road the page is white again */
.dkst__way::before {
    content: '';
    position: absolute;
    left: 50%;
    top: calc(var(--scene) + var(--road) - 1px);
    bottom: -200px;
    width: 100vw;
    margin-left: -50vw;
    background: #fff;
}
.dkst__land {
    position: absolute;
    left: 50%;
    top: calc(var(--scene) - 338px);
    width: 100vw;
    margin-left: -50vw;
    height: 340px;
}
.dkst__road {
    position: absolute;
    z-index: 1;
    left: 50%;
    top: var(--scene);
    width: 100vw;
    margin-left: -50vw;
    height: var(--road);
    background:
        repeating-linear-gradient(90deg, #8c95ad 0 44px, transparent 44px 88px) 0 40px / 100% 4px no-repeat,
        linear-gradient(180deg, #fff 0 3px, #323a52 3px calc(100% - 3px), #fff calc(100% - 3px));
}
.dkst__road i {
    position: absolute;
    left: 0;
    top: 40px;
    width: calc(50% + min(50vw - var(--gut), 580px) * 0.72);
    height: 4px;
    background: repeating-linear-gradient(90deg, var(--mari) 0 44px, transparent 44px 88px);
    clip-path: inset(0 100% 0 0);
}
.seen .dkst__road i {
    clip-path: inset(0);
    transition: clip-path 2.6s cubic-bezier(0.4, 0, 0.2, 1) 0.3s;
}
.dkst__list {
    position: relative;
    z-index: 2;
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 0 40px;
    margin: 0;
    padding: 0;
    list-style: none;
}
.dkst__step {
    display: grid;
    grid-template-rows: var(--scene) auto;
}
.dkst__scene {
    position: relative;
    clip-path: inset(-80px -60px 0);
}
.dkst__phone {
    --w: 250;
    position: absolute;
    left: 50%;
    top: 0;
    margin-left: -125px;
}
.dkst__stone {
    position: absolute;
    left: 0;
    bottom: 0;
    width: 84px;
}
.dkst__app {
    flex: 1;
    padding: 12px 12px 0;
}
.dkst__keys {
    display: grid;
    gap: 7px;
    margin: 14px -12px 0;
    padding: 9px 6px 40px;
    background: #d6dbe8;
}
.dkst__keys span {
    display: flex;
    justify-content: center;
    gap: 5px;
}
.dkst__keys b {
    width: 23px;
    height: 32px;
    border-radius: 5px;
    background: #fff;
    box-shadow: 0 1.5px 0 #9aa3bb;
    font: 400 15px/31px var(--f);
    text-align: center;
}
.dkst__app.wa {
    padding: 0;
    background: #efeae2;
}
.dkst__app.wa :deep(.sh) {
    border-radius: 0;
    box-shadow: none;
}
.dkst__app :deep(.su) {
    box-shadow: none;
    border-radius: 18px;
}
.dkst__site {
    position: relative;
    flex: 1;
    min-height: 0;
    overflow: hidden;
}
.dkst__site img {
    display: block;
    width: 100%;
    height: auto;
}
.dkst__live {
    position: absolute;
    left: 50%;
    top: 14px;
    display: flex;
    align-items: center;
    gap: 9px;
    padding: 11px 17px 11px 14px;
    border-radius: 99px;
    background: #fff;
    box-shadow: 0 14px 26px -8px rgba(0, 0, 0, 0.7);
    font: 600 14.5px/1 var(--f);
    white-space: nowrap;
    transform: translate(-50%, -80px);
}
.seen .dkst__live {
    transform: translateX(-50%);
    transition: transform 0.6s cubic-bezier(0.3, 0, 0.2, 1.3) 0.9s;
}
.dkst__live i {
    width: 10px;
    height: 10px;
    border-radius: 50%;
    background: #1fa855;
    box-shadow: 0 0 0 4px rgba(31, 168, 85, 0.2);
}
.dkst__txt {
    position: relative;
    padding: calc(var(--road) + 32px) 0 0;
}
.dkst__n {
    margin: 0 0 6px;
    font: 500 14.5px/1.3 var(--f);
    color: var(--ink-3);
}
.dkst__txt .dk-h3 + p {
    margin: 10px 0 0;
    max-width: 40ch;
    font: 400 16px/1.58 var(--f);
    color: var(--ink-2);
}

@media (max-width: 1099px) {
    .dkst {
        --scene: 350px;
    }
    .dkst__list {
        gap: 0 24px;
    }
    .dkst__phone {
        --w: 210;
        margin-left: -100px;
    }
    .dkst__stone {
        width: 68px;
        left: -12px;
    }
}
@media (min-width: 700px) and (max-width: 899px) {
    .dkst {
        --scene: 300px;
        --road: 72px;
    }
    .dkst__road,
    .dkst__road i {
        background-position-y: 34px, 0;
    }
    .dkst__road i {
        top: 34px;
        background-position: 0 0;
    }
    .dkst__phone {
        --w: 176;
        margin-left: -76px;
    }
    .dkst__stone {
        width: 56px;
        left: -10px;
    }
    .dkst__txt .dk-h3 + p {
        font-size: 15px;
    }
}
/* phone: the road runs down the left side, a stone at each step */
@media (max-width: 699px) {
    .dkst {
        background: #e8eff9;
    }
    .dkst__in {
        padding-top: 72px;
        padding-bottom: 0;
    }
    .dkst__head {
        grid-template-columns: minmax(0, 1fr);
    }
    .dkst__way {
        margin: 34px calc(var(--gut) * -1) 0;
    }
    .dkst__way::before,
    .dkst__land {
        display: none;
    }
    .dkst__road {
        left: 0;
        top: 0;
        bottom: 0;
        width: 58px;
        height: auto;
        margin: 0;
        background:
            repeating-linear-gradient(180deg, #8c95ad 0 26px, transparent 26px 52px) 27px 0 / 4px 100% no-repeat,
            linear-gradient(90deg, #323a52 calc(100% - 3px), #fff calc(100% - 3px));
    }
    .dkst__road i {
        left: 27px;
        top: 0;
        width: 4px;
        height: 74%;
        background: repeating-linear-gradient(180deg, var(--mari) 0 26px, transparent 26px 52px);
        clip-path: inset(0 0 100% 0);
    }
    .seen .dkst__road i {
        clip-path: inset(0);
        transition-duration: 5s;
    }
    .dkst__list {
        grid-template-columns: minmax(0, 1fr);
    }
    .dkst__step {
        display: flex;
        flex-direction: column;
        padding: 30px var(--gut) 0 82px;
    }
    .dkst__txt {
        order: -1;
        padding: 0;
    }
    .dkst__scene {
        height: 326px;
        margin-top: 24px;
        clip-path: inset(-60px 0 0);
        border-bottom: 1px solid #c3cfe4;
    }
    .dkst__step:last-child .dkst__scene {
        border: 0;
    }
    .dkst__phone {
        --w: 206;
        left: 0;
        margin-left: 8px;
    }
    .dkst__stone {
        display: none;
    }
    /* the stone, at the head of each step */
    .dkst__step::before {
        content: attr(data-n);
        position: absolute;
        left: 7px;
        display: grid;
        place-items: end center;
        width: 44px;
        height: 58px;
        padding-bottom: 7px;
        border-radius: 22px 22px 3px 3px;
        background: linear-gradient(180deg, var(--mari) 0 21px, #fff 21px);
        box-shadow: 0 8px 14px -6px rgba(0, 0, 0, 0.6);
        font: 700 25px/1 var(--fp);
    }
}
@media (prefers-reduced-motion: reduce) {
    .dkst__road i,
    .dkst__live {
        transition: none !important;
    }
}
</style>
