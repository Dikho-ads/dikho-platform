<script setup lang="ts">
// The problem and the answer, on a stage in two halves: grey for a day on your own, lit blue for the same
// day with Dikho. An owner's phone stands on the border; drag the line and the border, the phone's screen
// and the ground all move with it. Each chore on the left faces the same chore done on the right. The
// line moves once by itself when the section comes on screen. Heading and stage fit one laptop screen, so
// the phone shows its top part and stands behind the lower edge.
const { t } = useI18n();
const ITEMS = ['poster', 'lang', 'price', 'review', 'online'];
// One line for each job.
const lines = computed(() => t('public.home.chores.title').split(/(?<=[.।])\s+/));
const root = ref<HTMLElement | null>(null);
const seen = useInView(root, { margin: '0px 0px -35% 0px' });
const x = ref(50);
const easing = ref(false);
let touched = false;
watch(seen, (now) => {
    if (!now || touched || window.matchMedia?.('(prefers-reduced-motion: reduce)').matches) return;
    x.value = 88;
    setTimeout(() => {
        if (touched) return;
        easing.value = true;
        x.value = 34;
        setTimeout(() => (easing.value = false), 1700);
    }, 700);
});
function onInput(e: Event) {
    touched = true;
    easing.value = false;
    x.value = Number((e.target as HTMLInputElement).value);
}
const CHATS = [
    { n: 'unknown', m: 'm1', at: '9:40', c: 4 },
    { n: 'n2', m: 'm2', at: '9:12', c: 1 },
    { n: 'unknown', m: 'm3', at: '8:55', c: 2 },
    { n: 'n4', m: 'm4', at: '8:31', c: 3 },
];
</script>

<template>
    <section class="dkc" :class="{ easing }" :style="{ '--n': x }">
        <header class="dk-in dkc__head">
            <h2 class="dk-h2"><span v-for="(line, i) in lines" :key="i">{{ line }}</span></h2>
            <p class="dk-lead">{{ t('public.home.chores.solTitle') }} {{ t('public.home.chores.solSub') }}</p>
        </header>

        <div class="dkc__stage">
            <div class="dkc__lit" aria-hidden="true"></div>
            <i class="dkc__beam" aria-hidden="true"></i>
            <div ref="root" class="dk-in dkc__in">
                <div class="dkc__heads" aria-hidden="true"><b>{{ t('public.home.compare.own') }}</b><b>{{ t('public.home.chores.with') }}</b></div>
                <ul class="dkc__list">
                    <li v-for="id in ITEMS" :key="id">
                        <span class="todo"><i class="vh">{{ t('public.home.compare.own') }}: </i>{{ t(`public.home.chores.items.${id}.todo`) }}<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 12h10" /></svg></span>
                        <span class="done"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6.500 12.500l3.500 3.500 7.500-8" /></svg><i class="vh">{{ t('public.home.chores.with') }}: </i>{{ t(`public.home.chores.items.${id}.done`) }}</span>
                    </li>
                </ul>

                <div class="dkc__phone">
                    <LandingArtPhone tone="ink" :status="false">
                        <!-- with Dikho -->
                        <div class="dkc__scr" aria-hidden="true"><div class="dkc__st"><span>10:15</span></div><LandingArtAppHome shop="mobile" shared asked /></div>
                        <!-- without -->
                        <div class="dkc__scr before" aria-hidden="true">
                            <div class="dkc__st"><span>10:15</span></div>
                            <b class="dkc__h">{{ t('public.home.compare.head') }}</b>
                            <p class="dkc__miss"><svg viewBox="0 0 24 24"><path d="M5 4h4l2 5-2.500 1.500a11 11 0 0 0 5 5L15 13l5 2v4a1 1 0 0 1-1 1A15 15 0 0 1 4 5a1 1 0 0 1 1-1z" /></svg>{{ t('public.home.compare.missed') }}</p>
                            <div v-for="(c, i) in CHATS" :key="i" class="dkc__chat"><i><svg viewBox="0 0 24 24"><circle cx="12" cy="9" r="4" /><path d="M4.500 20a7.500 7.500 0 0 1 15 0z" /></svg></i><span><b>{{ t(`public.home.compare.${c.n}`) }}</b>{{ t(`public.home.compare.${c.m}`) }}</span><em>{{ c.at }}<u>{{ c.c }}</u></em></div>
                            <div class="dkc__note"><span></span><div><b>{{ t('public.home.compare.poster') }}</b>{{ t('public.home.compare.notyet') }}</div></div>
                        </div>
                    </LandingArtPhone>
                    <span class="dkc__line" aria-hidden="true"><i><svg viewBox="0 0 24 24"><path d="M9 7l-5 5 5 5M15 7l5 5-5 5" /></svg></i></span>
                    <input type="range" min="4" max="96" step="1" :value="x" :aria-label="t('public.home.compare.slide')" @input="onInput" />
                </div>
            </div>
        </div>
    </section>
</template>

<style scoped>
.dkc {
    /* where the line is, from the middle of the screen: the phone's glass is 244px wide */
    --glass: 244;
    --x: calc(50% + (var(--n) - 50) * var(--glass) * 0.01px);
    position: relative;
    background: #fff;
    color: var(--ink);
    padding-top: 56px;
}
.dkc__head {
    text-align: center;
}
.dkc__head .dk-h2 {
    font-size: clamp(33px, 3.1vw, 46px);
}
.dk.deva .dkc__head .dk-h2 {
    font-size: clamp(29px, 2.7vw, 40px);
}
.dkc__head .dk-h2 span {
    display: block;
}
.dkc__head .dk-lead {
    max-width: 92ch;
    margin: 10px auto 0;
    color: var(--ink-2);
}
.dkc__stage {
    position: relative;
    isolation: isolate;
    margin-top: 50px;
    /* one street along the foot of the stage: shut on the left, open for business on the right */
    background: #dfe4ee url('/images/landing/street-shut.svg') center bottom / auto 98px repeat-x;
}
.dkc__lit {
    position: absolute;
    z-index: -1;
    inset: 0;
    background:
        url('/images/landing/street-open.svg') center bottom / auto 98px repeat-x,
        radial-gradient(70% 62% at 74% 100%, rgba(120, 150, 255, 0.62), transparent),
        linear-gradient(180deg, #1c37b4, #2a4bd6);
    clip-path: inset(0 0 0 var(--x));
}
/* the line of the phone, carried through the stage */
.dkc__beam {
    position: absolute;
    z-index: -1;
    top: 0;
    bottom: 0;
    left: var(--x);
    width: 4px;
    margin-left: -2px;
    background: var(--mari);
}
.dkc__in {
    position: relative;
    padding-top: 20px;
    padding-bottom: 92px;
}
.dkc__heads,
.dkc__list li {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
    gap: 372px;
}
.dkc__heads {
    padding-bottom: 10px;
}
.dkc__heads b {
    font: 650 21px/1.2 var(--fp);
    font-stretch: 88%;
}
.dkc__heads b:first-child {
    text-align: right;
    color: #59617f;
}
.dkc__heads b:last-child {
    color: #fff;
}
.dkc__list {
    margin: 0;
    padding: 0;
    list-style: none;
}
.dkc__list span {
    display: flex;
    align-items: center;
    gap: 13px;
    min-height: 48px;
    padding: 6px 0;
    font: 400 16.5px/1.35 var(--f);
}
.dkc__list .todo {
    justify-content: flex-end;
    border-top: 1px solid #c3cbdc;
    color: #4d5573;
    text-align: right;
}
.dkc__list .done {
    border-top: 1px solid rgba(255, 255, 255, 0.24);
    color: #fff;
    font-weight: 500;
}
.dkc__list svg {
    flex: none;
    width: 26px;
    height: 26px;
    padding: 5px;
    border-radius: 50%;
    fill: none;
    stroke: currentColor;
    stroke-width: 2.8;
    stroke-linecap: round;
    stroke-linejoin: round;
}
.todo svg {
    background: #cad1e0;
}
.done svg {
    background: var(--mari);
    color: var(--night);
}
.vh {
    position: absolute;
    width: 1px;
    height: 1px;
    overflow: hidden;
    clip-path: inset(50%);
    white-space: nowrap;
}

/* the phone reaches out over the top of the stage; its lower part is behind the stage's edge */
.dkc__phone {
    position: absolute;
    left: 50%;
    top: -28px;
    bottom: 0;
    width: 260px;
    margin-left: -130px;
    clip-path: inset(-60px -60px 0);
    color: var(--ink);
}
.dkc__phone :deep(.lph) {
    --w: 260;
}
.dkc__scr {
    position: absolute;
    inset: 0;
    display: flex;
    flex-direction: column;
    background: #f6f7fc;
}
.dkc__scr.before {
    padding: 0 15px;
    background: #fff;
    clip-path: inset(0 calc(100% - var(--n) * 1%) 0 0);
}
.dkc__st {
    flex: none;
    height: 38px;
    padding: 13px 10px 0 24px;
    font: 600 13px/1 var(--f);
}
.before .dkc__st {
    padding-left: 9px;
}
.dkc__h {
    margin: 6px 2px 10px;
    font: 700 24px/1.2 var(--f);
    letter-spacing: -0.02em;
}
.dkc__miss {
    display: flex;
    align-items: center;
    gap: 9px;
    margin: 0 0 6px;
    padding: 11px 12px;
    border-radius: 12px;
    background: #fdecec;
    color: #b4232a;
    font: 600 13.5px/1.2 var(--f);
}
.dkc__miss svg {
    width: 17px;
    fill: currentColor;
}
.dkc__chat {
    display: flex;
    align-items: center;
    gap: 11px;
    padding: 11px 2px;
    border-bottom: 1px solid #edf0f6;
}
.dkc__chat i {
    flex: none;
    display: grid;
    place-items: end center;
    width: 42px;
    height: 42px;
    border-radius: 50%;
    background: #e3e7f1;
    overflow: hidden;
}
.dkc__chat i svg {
    width: 34px;
    fill: #aab3c9;
}
.dkc__chat span {
    flex: 1;
    min-width: 0;
    font: 400 13px/1.4 var(--f);
    color: #5d6585;
}
.dkc__chat b,
.dkc__note b {
    display: block;
    font: 600 14px/1.3 var(--f);
    color: #26304a;
}
.dkc__chat em {
    display: grid;
    justify-items: end;
    gap: 5px;
    font: 400 11.5px/1 var(--f);
    color: #8b93ad;
}
.dkc__chat u {
    display: grid;
    place-items: center;
    min-width: 20px;
    height: 20px;
    border-radius: 10px;
    background: #1fa855;
    color: #fff;
    font: 600 11.5px/1 var(--f);
    text-decoration: none;
}
.dkc__note {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-top: 14px;
    padding: 12px;
    border-radius: 14px;
    border: 1.5px dashed #c9d0e2;
    font: 400 13px/1.4 var(--f);
    color: #5d6585;
}
.dkc__note span {
    flex: none;
    width: 46px;
    height: 58px;
    border-radius: 6px;
    background: #eef1f8;
}
/* the dividing line and the invisible slider over the screen */
.dkc__line {
    position: absolute;
    z-index: 2;
    top: 7px;
    bottom: 0;
    left: calc(50% + (var(--n) - 50) * var(--glass) * 0.01px);
    width: 2px;
    margin-left: -1px;
    background: var(--mari);
    pointer-events: none;
}
.dkc__line i {
    position: absolute;
    left: 50%;
    top: 56%;
    display: grid;
    place-items: center;
    width: 42px;
    height: 42px;
    margin: -21px 0 0 -21px;
    border-radius: 50%;
    background: var(--mari);
    box-shadow: 0 10px 22px -8px rgba(13, 19, 51, 0.6);
}
.dkc__line svg {
    width: 24px;
    fill: none;
    stroke: var(--night);
    stroke-width: 2.4;
    stroke-linecap: round;
    stroke-linejoin: round;
}
.dkc__phone input {
    position: absolute;
    z-index: 3;
    inset: 0;
    width: 100%;
    height: 100%;
    margin: 0;
    opacity: 0;
    cursor: ew-resize;
    touch-action: pan-y;
}
.dkc__phone:has(input:focus-visible) .dkc__line i {
    outline: 3px solid var(--ink);
    outline-offset: 3px;
}
.easing .before,
.easing .dkc__lit,
.easing .dkc__beam,
.easing .dkc__line {
    transition:
        clip-path 1.6s cubic-bezier(0.5, 0, 0.2, 1),
        left 1.6s cubic-bezier(0.5, 0, 0.2, 1);
}

@media (min-width: 1000px) and (max-width: 1199px) {
    .dkc__heads,
    .dkc__list li {
        gap: 320px;
    }
    .dkc__list span {
        font-size: 15.5px;
    }
}
/* narrower: the phone first, on the two halves, then every chore with its answer on the lit ground */
@media (max-width: 999px) {
    .dkc {
        --top: 296px;
        padding-top: 60px;
    }
    .dkc__head {
        text-align: left;
    }
    .dkc__head .dk-lead {
        margin-left: 0;
    }
    .dkc__stage {
        margin-top: 50px;
        background: #dfe4ee;
    }
    .dkc__lit {
        background-size:
            auto 88px,
            auto,
            auto;
        clip-path: polygon(var(--x) 0, 100% 0, 100% 100%, 0 100%, 0 var(--top), var(--x) var(--top));
    }
    .dkc__beam {
        bottom: auto;
        height: var(--top);
    }
    .dkc__in {
        padding-top: calc(var(--top) + 10px);
        padding-bottom: 96px;
    }
    .dkc__phone {
        bottom: auto;
        height: calc(var(--top) + 28px);
    }
    .dkc__heads {
        position: absolute;
        top: 22px;
        left: var(--gut);
        right: var(--gut);
        gap: 290px;
    }
    .dkc__list li {
        display: block;
        max-width: 640px;
        margin: 0 auto;
        padding: 10px 0 11px 40px;
        border-top: 1px solid rgba(255, 255, 255, 0.22);
        position: relative;
    }
    .dkc__list li:first-child {
        border: 0;
    }
    .dkc__list span,
    .dkc__list .todo,
    .dkc__list .done {
        display: block;
        min-height: 0;
        padding: 0;
        border: 0;
        text-align: left;
    }
    .dkc__list .todo {
        font-size: 14.5px;
        color: #c6d1ff;
        text-decoration: line-through;
        text-decoration-color: rgba(247, 179, 43, 0.9);
        text-decoration-thickness: 1.5px;
    }
    .dkc__list .done {
        margin-top: 1px;
        font-size: 16px;
    }
    .todo svg {
        display: none;
    }
    .done svg {
        position: absolute;
        left: 0;
        top: 16px;
    }
}
@media (max-width: 699px) {
    .dkc {
        --top: 262px;
    }
    .dkc__heads {
        display: none;
    }
}
</style>
