<script setup lang="ts">
// Posts being made: pick an occasion and a language, and the post is laid out, ground first, then the
// picture, the words and the shop's name. The next ones wait beside it in a row that scrolls by hand: swipe
// it, drag it with a mouse, or use the arrows. The post that stands first is the picked one, and the last
// card is the visitor's own shop. When a post is ready the places to share it light up.
import type { PostKind } from '../art/Post.vue';
const props = defineProps<{ ctaTo: string; ctaLabel: string }>();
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
        if (build.value < 3) timer = setTimeout(next, 70);
    };
    timer = setTimeout(next, 40);
}
watch(seen, (now) => now && make());

/* the row: native scrolling with snap points; the list and the arrows only move it */
const row = ref<HTMLElement | null>(null);
const chips = ref<HTMLElement | null>(null);
const last = computed(() => at.value === KINDS.length - 1);
let going: PostKind | null = null; // where a tap sent the row, until it gets there
let rest: ReturnType<typeof setTimeout> | null = null;
const calm = () => window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;
const gapOf = (el: HTMLElement) => (el.children[1] as HTMLElement).offsetLeft - (el.children[0] as HTMLElement).offsetLeft;
function pickKind(k: PostKind) {
    const el = row.value;
    const i = KINDS.findIndex((x) => x.id === k);
    going = k;
    kind.value = k;
    el?.scrollTo({ left: i * gapOf(el), behavior: calm() ? 'auto' : 'smooth' });
    make();
    settle();
}
const move = (by: -1 | 1) => pickKind(KINDS[Math.min(KINDS.length - 1, Math.max(0, at.value + by))]!.id);
function settle() {
    if (rest) clearTimeout(rest);
    rest = setTimeout(() => (going = null), 160);
}
function onScroll() {
    settle();
    const el = row.value;
    if (!el || going) return;
    const i = Math.min(KINDS.length - 1, Math.max(0, Math.round(el.scrollLeft / gapOf(el))));
    kind.value = KINDS[i]!.id;
}
// a turned phone or a resized window changes the size of a post: stay on the picked one
function onResize() {
    if (!row.value) return;
    going = kind.value;
    row.value.scrollLeft = at.value * gapOf(row.value);
    settle();
}
onMounted(() => window.addEventListener('resize', onResize));
// on a phone the picked occasion stays in sight in its own row
watch(at, (i) => {
    const el = chips.value;
    const chip = el?.children[i] as HTMLElement | undefined;
    if (el && chip && el.scrollWidth > el.clientWidth) el.scrollTo({ left: chip.offsetLeft - (el.clientWidth - chip.offsetWidth) / 2, behavior: calm() ? 'auto' : 'smooth' });
});

/* a mouse drags the row like a finger does; touch scrolls on its own */
const dragging = ref(false);
let from: { x: number; left: number; at: number } | null = null;
let moved = false;
function grab(e: PointerEvent) {
    moved = false;
    if (e.pointerType !== 'mouse' || e.button !== 0 || !row.value) return;
    from = { x: e.clientX, left: row.value.scrollLeft, at: at.value };
}
function drag(e: PointerEvent) {
    if (!from || !row.value) return;
    const by = e.clientX - from.x;
    if (!moved && Math.abs(by) < 6) return;
    if (!moved) row.value.setPointerCapture(e.pointerId);
    moved = true;
    dragging.value = true;
    row.value.scrollLeft = from.left - by;
}
function drop(e: PointerEvent) {
    if (!from) return;
    const by = e.clientX - from.x;
    const start = from.at;
    from = null;
    if (!moved) return;
    dragging.value = false;
    // a short pull is enough to move on by one
    const near = at.value === start && Math.abs(by) > 60 ? start + (by < 0 ? 1 : -1) : at.value;
    const el = row.value!;
    kind.value = KINDS[Math.min(KINDS.length - 1, Math.max(0, near))]!.id;
    going = kind.value;
    el.scrollTo({ left: at.value * gapOf(el), behavior: calm() ? 'auto' : 'smooth' });
    settle();
}
const tapPost = (k: PostKind) => !moved && k !== kind.value && pickKind(k);
function pickLang(l: Lang) {
    lang.value = l;
    make();
}
onBeforeUnmount(() => {
    window.removeEventListener('resize', onResize);
    if (timer) clearTimeout(timer);
    if (rest) clearTimeout(rest);
});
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
                    <div ref="chips" class="dkq__occ" role="group" aria-labelledby="dkq-occ">
                        <button v-for="k in KINDS" :key="k.id" type="button" :class="{ on: kind === k.id }" :aria-pressed="kind === k.id" @click="pickKind(k.id)">
                            <i aria-hidden="true" :style="{ background: `linear-gradient(135deg, ${k.colours[0]} 50%, ${k.colours[1]} 50%)` }"></i><b>{{ t(`public.home.studio.kinds.${k.id}`) }}</b><small>{{ t(`public.home.studio.when.${k.id}`) }}</small>
                        </button>
                    </div>

                    <p id="dkq-lang" class="dkq__lab">{{ t('public.home.studio.lang') }}</p>
                    <div class="dkq__langs" role="group" aria-labelledby="dkq-lang">
                        <button v-for="l in LANGS" :key="l.id" type="button" :lang="l.id" :class="{ on: lang === l.id }" :aria-pressed="lang === l.id" @click="pickLang(l.id)">{{ l.name }}</button>
                    </div>
                </div>

                <div class="dkq__work">
                    <div class="dkq__top">
                        <span class="dkq__state" aria-hidden="true"><i></i>{{ t('public.home.studio.ready') }}</span>
                        <span class="dkq__cols" aria-hidden="true">{{ t('public.home.studio.colours') }}<i v-for="(c, i) in KINDS[at]!.colours" :key="i" :style="{ background: c }"></i></span>
                        <span class="dkq__arrows">
                            <button type="button" :disabled="at === 0" :aria-label="t('public.home.studio.prev')" @click="move(-1)"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14.500 6l-6 6 6 6" /></svg></button>
                            <button type="button" :disabled="last" :aria-label="t('public.home.studio.next')" @click="move(1)"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9.500 6l6 6-6 6" /></svg></button>
                        </span>
                    </div>
                    <div
                        ref="row"
                        class="dkq__row"
                        :class="{ dragging }"
                        role="group"
                        tabindex="0"
                        :aria-label="t('public.landing.story.posts.t')"
                        @scroll.passive="onScroll"
                        @pointerdown="grab"
                        @pointermove="drag"
                        @pointerup="drop"
                        @pointercancel="drop"
                        @dragstart.prevent
                    >
                        <div v-for="(k, i) in KINDS" :key="k.id" class="dkq__slot" aria-hidden="true" @click="tapPost(k.id)">
                            <div class="dkq__post" :class="{ now: i === at }" :style="{ '--k': Math.max(0, i - at - 1) }">
                                <LandingArtPost :kind="k.id" :lang="lang" :build="i === at ? build : 3" />
                                <span v-if="i === at" class="dkq__sel"><i v-for="n in 4" :key="n"></i></span>
                            </div>
                        </div>
                        <div class="dkq__slot">
                            <div class="dkq__yours" :style="{ '--k': KINDS.length - at - 1 }">
                                <span aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 9l1.400-4.500h13.200L20 9M4 9v11h16V9M4 9c0 1.500 1.200 2.600 2.700 2.600S9.300 10.500 9.300 9c0 1.500 1.200 2.600 2.700 2.600s2.700-1.100 2.700-2.600c0 1.500 1.200 2.600 2.700 2.600S20 10.500 20 9M10 20v-4.500h4V20" /></svg></span>
                                <b>{{ t('public.home.studio.yours') }}</b>
                                <p>{{ t('public.home.studio.yoursD') }}</p>
                                <NuxtLink class="dk-btn mari" :to="props.ctaTo" draggable="false">{{ props.ctaLabel }}</NuxtLink>
                            </div>
                        </div>
                    </div>
                    <div class="dkq__goes" aria-hidden="true">
                        <span>{{ t('public.home.studio.goes') }}</span>
                        <b class="wa"><i><svg viewBox="0 0 24 24"><path d="M4 20l1.300-3.900A8 8 0 1 1 8 19z" /></svg></i>{{ t('public.home.studio.status') }}</b>
                        <b class="ig"><i><svg viewBox="0 0 24 24"><rect x="4" y="4" width="16" height="16" rx="5" /><circle cx="12" cy="12" r="3.700" /><path d="M16.700 7.300h.01" /></svg></i>{{ t('public.home.studio.insta') }}</b>
                        <b class="fb"><i><svg viewBox="0 0 24 24"><path d="M14.500 8H17V4.500h-2.500C12 4.500 10.500 6.200 10.500 8.500V11H8v3.500h2.500V21H14v-6.500h2.600L17 11h-3V9c0-.6.200-1 .5-1z" /></svg></i>{{ t('public.home.studio.fb') }}</b>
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
    padding: 108px 0 172px;
    overflow: clip;
}
.dkq__head .dk-h2 {
    max-width: 21ch;
    font-size: clamp(36px, 5vw, 72px);
}
.dk-page.deva .dkq__head .dk-h2 {
    font-size: clamp(32px, 4.2vw, 58px);
}
.dkq__head .dk-lead {
    margin-top: 20px;
    max-width: 60ch;
    color: var(--ink-2);
}
.dkq__app {
    --post: 408px;
    --gap: 28px;
    display: grid;
    grid-template-columns: 372px minmax(0, 1fr);
    gap: 84px;
    margin-top: 60px;
}
.dkq__side > p:nth-child(2) {
    margin: 12px 0 0;
    font: 400 16px/1.56 var(--f);
    color: var(--ink-2);
}
.dkq__lab {
    margin: 28px 0 8px;
    font: 600 14.5px/1.2 var(--f);
}
.dkq__side {
    position: relative;
    z-index: 2;
}
.dkq__occ {
    display: grid;
    gap: 7px;
}
.dkq__occ button {
    display: flex;
    align-items: center;
    gap: 12px;
    width: 100%;
    height: 50px;
    padding: 0 16px;
    border: 0;
    border-radius: 13px;
    background: #fff;
    box-shadow: inset 0 0 0 1px #d3d9e8;
    color: var(--ink-2);
    text-align: left;
    cursor: pointer;
    transition:
        background 0.18s,
        color 0.18s,
        box-shadow 0.18s;
}
.dkq__occ i {
    flex: none;
    width: 14px;
    height: 14px;
    border-radius: 50%;
    transition: transform 0.3s var(--ease);
}
.dkq__occ b {
    font: 500 16px/1.25 var(--f);
}
.dkq__occ small {
    margin-left: auto;
    font: 400 14px/1.3 var(--f);
    color: var(--ink-3);
}
.dkq__occ button:hover {
    box-shadow: inset 0 0 0 1.5px var(--ink-3);
    color: var(--ink);
}
.dkq__occ button.on {
    background: var(--night);
    box-shadow: none;
    color: #fff;
}
.dkq__occ .on small {
    color: #b9c1dd;
}
.dkq__occ .on b {
    font-weight: 650;
}
.dkq__occ .on i {
    transform: scale(1.25);
    box-shadow: 0 0 0 2px #fff;
}
.dkq__langs {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    padding: 4px;
    border-radius: 12px;
    background: #e2e7f4;
}
.dkq__langs button {
    height: 42px;
    border: 0;
    border-radius: 9px;
    background: transparent;
    color: var(--ink-2);
    font: 500 15px/1 var(--f);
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

.dkq__work {
    margin-right: calc(var(--bleed) * -1);
}
.dkq__top {
    display: flex;
    align-items: center;
    gap: 34px;
    height: 30px;
    margin-bottom: 26px;
    font: 500 15px/1.2 var(--f);
}
.dkq__state,
.dkq__cols {
    display: flex;
    align-items: center;
    gap: 9px;
}
.dkq__cols {
    color: var(--ink-3);
}
.dkq__cols i {
    flex: none;
    width: 20px;
    height: 20px;
    margin-left: -4px;
    border-radius: 50%;
    box-shadow:
        0 0 0 2px var(--paper),
        inset 0 0 0 1px rgba(13, 19, 51, 0.12);
    transition: background 0.3s;
}
.dkq__cols i:first-of-type {
    margin-left: 2px;
}
.dkq__state i {
    flex: none;
    width: 10px;
    height: 10px;
    border-radius: 50%;
    background: var(--mari);
    transition: background 0.2s;
}
.made .dkq__state i {
    background: #1fa855;
}
.dkq__arrows {
    display: flex;
    gap: 8px;
    margin-left: auto;
    padding-right: var(--bleed);
}
.dkq__arrows button {
    display: grid;
    place-items: center;
    width: 46px;
    height: 46px;
    border: 0;
    border-radius: 50%;
    background: #fff;
    box-shadow: inset 0 0 0 1px #d3d9e8;
    color: var(--ink);
    cursor: pointer;
    transition:
        background 0.18s,
        color 0.18s,
        opacity 0.18s;
}
.dkq__arrows button:hover:not(:disabled) {
    background: var(--night);
    color: #fff;
}
.dkq__arrows button:disabled {
    opacity: 0.4;
    cursor: default;
}
.dkq__arrows svg {
    width: 22px;
    fill: none;
    stroke: currentColor;
    stroke-width: 2.2;
    stroke-linecap: round;
    stroke-linejoin: round;
}
/* the picked post stands first, full size; the rest wait smaller and go on past the screen's edge. The room
   above and below is for the frame and the shadows, which a scrolling row would cut off */
.dkq__row {
    display: flex;
    gap: var(--gap);
    margin: -14px 0 -64px -14px;
    padding: 14px max(var(--bleed), calc(100% - var(--post) * 2 - var(--gap) - 14px)) 64px 14px;
    overflow-x: auto;
    overscroll-behavior-x: contain;
    scroll-snap-type: x mandatory;
    scroll-padding-left: 14px;
    scrollbar-width: none;
    cursor: grab;
}
.dkq__row::-webkit-scrollbar {
    display: none;
}
.dkq__row.dragging {
    cursor: grabbing;
    scroll-snap-type: none;
    user-select: none;
}
.dkq__row:focus-visible {
    outline: 2px solid var(--ink);
    outline-offset: -4px;
    border-radius: 20px;
}
.dkq__slot {
    flex: none;
    width: var(--post);
    scroll-snap-align: start;
}
.dkq__slot:last-child {
    scroll-snap-align: none;
}
.dkq__post {
    position: relative;
    border-radius: 16px;
    box-shadow: 0 34px 46px -30px rgba(13, 19, 51, 0.6);
    opacity: 0.94;
    transform: translateX(calc(var(--k) * var(--post) * -0.1)) scale(0.9);
    transform-origin: 0 100%;
    transition:
        transform 0.4s var(--ease),
        opacity 0.25s;
}
.dkq__post.now {
    opacity: 1;
    transform: none;
}
.dkq__post:not(.now):hover {
    opacity: 1;
    box-shadow: 0 40px 50px -26px rgba(13, 19, 51, 0.7);
}
/* the last card: the visitor's own shop */
.dkq__yours {
    display: flex;
    flex-direction: column;
    justify-content: flex-end;
    align-items: flex-start;
    box-sizing: border-box;
    height: 100%;
    padding: 28px;
    border-radius: 16px;
    background: #fff;
    box-shadow: inset 0 0 0 1px #d3d9e8;
    transition: transform 0.4s var(--ease);
    transform: translateX(calc(var(--k) * var(--post) * -0.1)) scale(0.9);
    transform-origin: 0 100%;
}
.dkq__yours span {
    display: grid;
    place-items: center;
    width: 64px;
    height: 64px;
    margin-bottom: auto;
    border-radius: 18px;
    background: #fff0cc;
}
.dkq__yours svg {
    width: 34px;
    fill: none;
    stroke: var(--ink);
    stroke-width: 1.7;
    stroke-linecap: round;
    stroke-linejoin: round;
}
.dkq__yours b {
    margin-top: 24px;
    font: 650 clamp(24px, 2.2vw, 32px) / 1.1 var(--fp);
    font-stretch: 88%;
    text-wrap: balance;
}
.dkq__yours p {
    margin: 10px 0 20px;
    font: 400 16px/1.5 var(--f);
    color: var(--ink-2);
}
/* the selection frame of a design tool, while the post is being laid out */
.dkq__sel {
    position: absolute;
    inset: -9px;
    border: 1.5px solid #3d63f2;
    transition: opacity 0.25s 0.1s;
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
    align-items: center;
    gap: 26px;
    margin-top: 28px;
    font: 500 15px/1.2 var(--f);
    color: var(--ink-3);
}
.dkq__goes b {
    display: flex;
    align-items: center;
    gap: 9px;
    font-weight: 600;
    color: var(--ink);
    opacity: 0.32;
    transition: opacity 0.4s;
}
.made .dkq__goes b {
    opacity: 1;
}
.made .dkq__goes .ig {
    transition-delay: 0.05s;
}
.made .dkq__goes .fb {
    transition-delay: 0.1s;
}
.dkq__goes i {
    display: grid;
    place-items: center;
    width: 34px;
    height: 34px;
    border-radius: 50%;
}
.dkq__goes svg {
    width: 19px;
    fill: none;
    stroke: #fff;
    stroke-width: 2;
    stroke-linecap: round;
    stroke-linejoin: round;
}
.wa i {
    background: #1fa855;
}
.ig i {
    background: linear-gradient(45deg, #f9a13a, #e4316f 55%, #7b3fd1);
}
.fb i {
    background: #1f6fe5;
}
.fb svg {
    fill: #fff;
    stroke: none;
}

@media (max-width: 1139px) {
    .dkq__app {
        --post: 340px;
        grid-template-columns: 310px minmax(0, 1fr);
        gap: 44px;
    }
    .dkq__goes > span {
        display: none;
    }
}
@media (max-width: 899px) {
    .dkq {
        padding: 76px 0 116px;
    }
}
@media (max-width: 819px) {
    .dkq__app {
        --post: min(300px, 74vw);
        --gap: 14px;
        display: block;
        margin-top: 36px;
    }
    .dkq__occ {
        display: flex;
        gap: 8px;
        margin: 0 calc(var(--gut) * -1);
        padding: 2px var(--gut);
        overflow-x: auto;
        scrollbar-width: none;
    }
    .dkq__occ::-webkit-scrollbar {
        display: none;
    }
    .dkq__occ button,
    .dkq__occ button.on {
        flex: none;
        width: auto;
        height: 46px;
        padding: 0 16px 0 14px;
        border-radius: 12px;
    }
    .dkq__occ .on i {
        transform: none;
    }
    .dkq__occ b {
        font-size: 15px;
    }
    .dkq__occ small {
        display: none;
    }
    .dkq__langs button {
        height: 44px;
    }
    .dkq__work {
        margin: 30px calc(var(--gut) * -1) 0 0;
    }
    .dkq__cols {
        display: none;
    }
    .dkq__top {
        height: 44px;
        margin-bottom: 16px;
        font-size: 14px;
    }
    .dkq__arrows {
        padding-right: var(--gut);
    }
    .dkq__arrows button {
        width: 44px;
        height: 44px;
    }
    /* swiping brings one post at a time to the left margin; the row runs from edge to edge */
    .dkq__row {
        margin: -14px 0 -56px calc(var(--gut) * -1);
        padding: 14px var(--gut) 56px;
        scroll-padding-left: var(--gut);
    }
    .dkq__yours {
        padding: 22px;
    }
    .dkq__goes {
        justify-content: space-between;
        gap: 4px;
        max-width: 420px;
        margin: 26px 0 0 calc(var(--gut) * -0.5);
        padding-right: var(--gut);
        font-size: 13.5px;
    }
    .dkq__goes b {
        flex: 1;
        flex-direction: column;
        gap: 7px;
        white-space: nowrap;
    }
}
@media (prefers-reduced-motion: reduce) {
    .dkq__post {
        transition: none;
    }
}
</style>
