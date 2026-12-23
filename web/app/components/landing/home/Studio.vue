<script setup lang="ts">
// Posts being made: pick an occasion and a language, and the post is laid out on the canvas, ground
// first, then the picture, the words and the shop's name. When it is ready it shows up where the
// owner can share it. Plays once when it comes on screen, then only when something is picked.
import type { PostKind } from '../art/Post.vue';
const { t, locale } = useI18n();
const KINDS: { id: PostKind; colours: [string, string, string] }[] = [
    { id: 'mobile', colours: ['#1e3fc4', '#ffd23f', '#0b1a5a'] },
    { id: 'thali', colours: ['#0e4a34', '#ffcf5c', '#ffffff'] },
    { id: 'wedding', colours: ['#7a1040', '#f8c9cf', '#f3c46a'] },
    { id: 'diwali', colours: ['#a5141f', '#ffd978', '#4a060c'] },
    { id: 'sankranti', colours: ['#1e9ad6', '#f4433a', '#0c3a5c'] },
];
const LANGS = [
    { id: 'en', tile: 'A', name: 'English' },
    { id: 'hi', tile: 'अ', name: 'हिन्दी' },
    { id: 'mr', tile: 'म', name: 'मराठी' },
] as const;
type Lang = (typeof LANGS)[number]['id'];

const kind = ref<PostKind>('mobile');
const lang = ref<Lang>((locale.value as Lang) ?? 'en');
watch(locale, (l) => (lang.value = l as Lang));
const at = computed(() => KINDS.findIndex((x) => x.id === kind.value));

const root = ref<HTMLElement | null>(null);
const seen = useInView(root, { margin: '0px 0px -30% 0px' });
const build = ref(3);
let timer: ReturnType<typeof setTimeout> | null = null;
function make() {
    if (timer) clearTimeout(timer);
    if (window.matchMedia?.('(prefers-reduced-motion: reduce)').matches) {
        build.value = 3;
        return;
    }
    build.value = 0;
    const next = () => {
        build.value += 1;
        if (build.value < 3) timer = setTimeout(next, 620);
    };
    timer = setTimeout(next, 480);
}
watch(seen, (now) => now && make());
function pickKind(k: PostKind) {
    kind.value = k;
    make();
}
function pickLang(l: Lang) {
    lang.value = l;
    make();
}
onBeforeUnmount(() => timer && clearTimeout(timer));
</script>

<template>
    <section id="features" class="dkq">
        <div class="dk-in">
            <header class="dkq__head">
                <h2 class="dk-h2">{{ t('public.home.show.title') }}</h2>
                <p class="dk-lead">{{ t('public.home.show.sub') }}</p>
            </header>

            <div ref="root" class="dkq__app" :class="{ made: build === 3 }">
                <div class="dkq__side">
                    <h3 class="dk-h3">{{ t('public.landing.story.posts.t') }}</h3>
                    <p>{{ t('public.landing.story.posts.d') }}</p>

                    <p id="dkq-occ" class="dkq__lab">{{ t('public.home.studio.occ') }}</p>
                    <div class="dkq__occ" role="group" aria-labelledby="dkq-occ">
                        <button v-for="k in KINDS" :key="k.id" type="button" :class="{ on: kind === k.id }" :aria-pressed="kind === k.id" @click="pickKind(k.id)">
                            <i aria-hidden="true"><LandingArtPost :kind="k.id" lang="en" :build="1" /></i>
                            <span><b>{{ t(`public.home.studio.kinds.${k.id}`) }}</b><small>{{ t(`public.home.studio.when.${k.id}`) }}</small></span>
                        </button>
                    </div>

                    <p id="dkq-lang" class="dkq__lab">{{ t('public.home.studio.lang') }}</p>
                    <div class="dkq__langs" role="group" aria-labelledby="dkq-lang">
                        <button v-for="l in LANGS" :key="l.id" type="button" :lang="l.id" :class="{ on: lang === l.id }" :aria-pressed="lang === l.id" @click="pickLang(l.id)">{{ l.name }}</button>
                    </div>
                </div>

                <div class="dkq__canvas" aria-hidden="true">
                    <div class="dkq__top">
                        <span class="dkq__state"><i></i>{{ build === 3 ? t('public.home.studio.ready') : t('public.home.studio.making') }}</span>
                        <span class="dkq__cols">{{ t('public.home.studio.colours') }}<i v-for="(c, i) in KINDS[at]!.colours" :key="i" :style="{ background: c }"></i></span>
                    </div>
                    <div class="dkq__post">
                        <LandingArtPost :kind="kind" :lang="lang" :build="build" />
                        <span class="dkq__sel"><i v-for="n in 4" :key="n"></i></span>
                    </div>
                </div>

                <div class="dkq__goes" aria-hidden="true">
                    <p class="dkq__lab">{{ t('public.home.studio.goes') }}</p>
                    <div class="dkq__to wa">
                        <span class="dkq__ring"><svg viewBox="0 0 76 76"><circle cx="38" cy="38" r="35.500" pathLength="100" /></svg><LandingArtPost :kind="kind" :lang="lang" /></span>
                        <b>{{ t('public.home.studio.status') }}</b>
                    </div>
                    <div class="dkq__to ig">
                        <span class="dkq__frame"><em><i></i><u></u></em><LandingArtPost :kind="kind" :lang="lang" /></span>
                        <b>{{ t('public.home.studio.insta') }}</b>
                    </div>
                    <div class="dkq__to fb">
                        <span class="dkq__frame"><em><i></i><u></u></em><LandingArtPost :kind="kind" :lang="lang" /></span>
                        <b>{{ t('public.home.studio.fb') }}</b>
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>

<style scoped>
.dkq {
    background: var(--paper);
    color: var(--ink);
    padding: 120px 0 0;
}
.dkq__head {
    display: grid;
    grid-template-columns: minmax(0, 1.25fr) minmax(0, 1fr);
    align-items: end;
    gap: 20px 72px;
}
.dkq__head .dk-h2 {
    max-width: 16ch;
}
.dkq__head .dk-lead {
    max-width: 42ch;
    color: var(--ink-2);
}
.dkq__app {
    display: grid;
    grid-template-columns: 336px minmax(0, 1fr) 172px;
    margin-top: 56px;
    border-radius: 24px;
    background: #fff;
    box-shadow:
        0 0 0 1px var(--p-line),
        0 50px 70px -60px rgba(13, 19, 51, 0.5);
    overflow: hidden;
}
.dkq__side {
    padding: 34px 28px 32px 32px;
}
.dkq__side > p:nth-child(2) {
    margin: 12px 0 0;
    font: 400 15.5px/1.55 var(--f);
    color: var(--ink-2);
}
.dkq__lab {
    margin: 26px 0 10px;
    font: 600 14px/1.2 var(--f);
}
.dkq__occ {
    display: grid;
    gap: 2px;
    margin: 0 -10px;
}
.dkq__occ button {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 7px 10px;
    border: 0;
    border-radius: 12px;
    background: transparent;
    color: inherit;
    text-align: left;
    cursor: pointer;
    transition: background 0.18s;
}
.dkq__occ button:hover {
    background: var(--paper);
}
.dkq__occ button.on {
    background: #e9edf8;
}
.dkq__occ i {
    flex: none;
    display: block;
    width: 34px;
    border-radius: 6px;
    overflow: hidden;
}
.dkq__occ i :deep(.lap) {
    border-radius: 6px;
}
.dkq__occ b {
    display: block;
    font: 600 15px/1.25 var(--f);
}
.dkq__occ small {
    font: 400 13px/1.35 var(--f);
    color: var(--ink-3);
}
.dkq__langs {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    padding: 4px;
    border-radius: 12px;
    background: #e9edf8;
}
.dkq__langs button {
    height: 40px;
    border: 0;
    border-radius: 9px;
    background: transparent;
    color: var(--ink-2);
    font: 500 14.5px/1 var(--f);
    cursor: pointer;
    transition:
        background 0.18s,
        color 0.18s;
}
.dkq__langs button.on {
    background: #fff;
    box-shadow: 0 1px 3px rgba(13, 19, 51, 0.18);
    color: var(--ink);
}
.dkq button:focus-visible {
    outline: 2px solid var(--ink);
    outline-offset: 2px;
}

.dkq__canvas {
    display: flex;
    flex-direction: column;
    background: radial-gradient(#cbd3e8 1.1px, transparent 1.6px) 0 0 / 20px 20px #eef1f9;
    border-inline: 1px solid var(--p-line);
}
.dkq__top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    height: 56px;
    padding: 0 22px;
    background: #fff;
    border-bottom: 1px solid var(--p-line);
    font: 500 14px/1.2 var(--f);
}
.dkq__state,
.dkq__cols {
    display: flex;
    align-items: center;
    gap: 8px;
}
.dkq__cols {
    color: var(--ink-3);
}
.dkq__cols i {
    width: 18px;
    height: 18px;
    margin-left: -3px;
    border-radius: 50%;
    box-shadow:
        0 0 0 2px #fff,
        inset 0 0 0 1px rgba(13, 19, 51, 0.12);
    transition: background 0.3s;
}
.dkq__cols i:first-of-type {
    margin-left: 2px;
}
.dkq__state i {
    width: 9px;
    height: 9px;
    border-radius: 50%;
    background: var(--mari);
    transition: background 0.2s;
}
.made .dkq__state i {
    background: #1fa855;
}
.dkq__post {
    position: relative;
    width: 372px;
    margin: auto;
    border-radius: 14px;
    box-shadow: 0 34px 46px -28px rgba(13, 19, 51, 0.65);
}
/* the selection frame of a design tool, while the post is being laid out */
.dkq__sel {
    position: absolute;
    inset: -9px;
    border: 1.5px solid #3d63f2;
    transition: opacity 0.35s 0.2s;
}
.made .dkq__sel {
    opacity: 0;
}
.dkq__sel i {
    position: absolute;
    width: 10px;
    height: 10px;
    margin: -5.5px;
    border: 1.5px solid #3d63f2;
    background: #fff;
}
.dkq__sel i:nth-child(1) {
    left: 0;
    top: 0;
}
.dkq__sel i:nth-child(2) {
    right: 0;
    top: 0;
}
.dkq__sel i:nth-child(3) {
    left: 0;
    bottom: 0;
}
.dkq__sel i:nth-child(4) {
    right: 0;
    bottom: 0;
}
.dkq__goes {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 18px;
    padding: 20px 20px 26px;
}
.dkq__goes .dkq__lab {
    margin: 0 0 4px;
}
.dkq__to {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 9px;
    opacity: 0.25;
    transition: opacity 0.4s;
}
.made .dkq__to {
    opacity: 1;
}
.made .dkq__to:nth-child(3) {
    transition-delay: 0.14s;
}
.made .dkq__to:nth-child(4) {
    transition-delay: 0.28s;
}
.dkq__to b {
    font: 500 13px/1.2 var(--f);
    color: var(--ink-2);
}
.dkq__ring {
    position: relative;
    display: block;
    width: 96px;
    height: 96px;
    overflow: hidden;
    border-radius: 50%;
}
.dkq__ring svg {
    position: absolute;
    inset: 0;
    transform: rotate(-90deg);
}
.dkq__ring circle {
    fill: none;
    stroke: #1fa855;
    stroke-width: 3.4;
    stroke-dasharray: 31.3 2;
}
.dkq__ring :deep(.lap) {
    position: absolute;
    left: 8px;
    top: 8px;
    width: 80px;
    border-radius: 0;
    clip-path: circle(40px at 40px 40px);
}
.dkq__frame {
    display: block;
    width: 118px;
    padding: 6px;
    border-radius: 9px;
    background: #fff;
    box-shadow:
        0 0 0 1px var(--p-line),
        0 14px 20px -16px rgba(13, 19, 51, 0.6);
}
.dkq__frame :deep(.lap) {
    border-radius: 2px;
}
.dkq__frame em {
    display: flex;
    align-items: center;
    gap: 5px;
    padding: 1px 0 6px;
}
.dkq__frame em i {
    width: 12px;
    height: 12px;
    border-radius: 50%;
    background: linear-gradient(45deg, #f9a13a, #e4316f 55%, #7b3fd1);
}
.fb .dkq__frame em i {
    background: #1f6fe5;
}
.dkq__frame em u {
    width: 46px;
    height: 4px;
    border-radius: 3px;
    background: #dbe0ed;
}

@media (max-width: 1139px) {
    .dkq__app {
        grid-template-columns: 310px minmax(0, 1fr);
    }
    .dkq__side {
        grid-row: 1 / 3;
        padding: 28px 22px 28px 26px;
    }
    .dkq__canvas {
        min-height: 520px;
        border-right: 0;
    }
    .dkq__cols {
        display: none;
    }
    .dkq__post {
        width: min(330px, 76%);
    }
    .dkq__goes {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 12px;
        align-items: end;
        padding: 18px 24px 24px;
        border: solid var(--p-line);
        border-width: 1px 0 0 1px;
    }
    .dkq__goes .dkq__lab {
        grid-column: 1 / -1;
    }
}
@media (max-width: 819px) {
    .dkq {
        padding-top: 76px;
    }
    .dkq__head {
        grid-template-columns: minmax(0, 1fr);
    }
    .dkq__app {
        display: flex;
        flex-direction: column;
        margin-top: 34px;
        border-radius: 20px;
    }
    .dkq__side {
        padding: 26px 20px 22px;
    }
    .dkq__occ {
        display: flex;
        gap: 8px;
        margin: 0 -20px;
        padding: 0 20px;
        overflow-x: auto;
        scrollbar-width: none;
    }
    .dkq__occ::-webkit-scrollbar {
        display: none;
    }
    .dkq__occ button {
        flex: none;
        padding: 7px 14px 7px 7px;
        box-shadow: inset 0 0 0 1px var(--p-line);
    }
    .dkq__langs button {
        height: 44px;
    }
    .dkq__canvas {
        min-height: 0;
        border: solid var(--p-line);
        border-width: 1px 0;
    }
    .dkq__post {
        width: min(280px, 76%);
        margin: 34px auto;
    }
    .dkq__goes {
        border: 0;
        padding: 18px 16px 22px;
    }
    .dkq__frame {
        width: 100%;
        max-width: 112px;
    }
    .dkq__ring {
        width: 88px;
        height: 88px;
    }
    .dkq__ring :deep(.lap) {
        width: 72px;
        clip-path: circle(36px at 36px 36px);
    }
}
</style>
