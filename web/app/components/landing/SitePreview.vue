<script lang="ts">
// Each preview iframe boots the whole app, so only two load at a time, and none start before the
// page around them is running. Otherwise a page with many previews (the landing page) keeps the
// browser and the dev server busy, and the page's own links do not respond until they finish.
let loadingNow = 0;
const waiting: Array<() => void> = [];
function acquire(start: () => void) {
    if (loadingNow < 2) {
        loadingNow++;
        start();
    } else waiting.push(start);
}
function releaseSlot() {
    loadingNow = Math.max(0, loadingNow - 1);
    const next = waiting.shift();
    if (next) {
        loadingNow++;
        next();
    }
}
</script>

<script setup lang="ts">
// A live, scaled-down phone view of a website template (/preview/<template>), not a screenshot.
// With `tour`, the page scrolls slowly through its sections while it is on screen (not for people
// who ask for reduced motion). <LandingSitePreview template="circuit" :width="300" tour />
const props = withDefaults(defineProps<{ template: string; width?: number; frame?: boolean; lang?: string | null; eager?: boolean; tour?: boolean; height?: number }>(), {
    width: 260,
    frame: true,
    lang: null,
    eager: false,
    tour: false,
    height: 780,
});

const PHONE_W = 390;
const scale = computed(() => props.width / PHONE_W);
const src = computed(() => `/preview/${props.template}` + (props.lang && props.lang !== 'en' ? `?lang=${props.lang}` : ''));
const loaded = ref(false);
// The iframe is added only once the preview is close to view and a loading slot is free.
const show = ref(false);
let holding = false;
let near: IntersectionObserver | null = null;
let fallback: ReturnType<typeof setTimeout> | null = null;
function begin() {
    acquire(() => {
        holding = true;
        show.value = true;
        // A preview that never reports "loaded" must not block the others.
        fallback = setTimeout(done, 15000);
    });
}
function done() {
    if (fallback) clearTimeout(fallback);
    fallback = null;
    if (holding) {
        holding = false;
        releaseSlot();
    }
}
function onFrameLoad() {
    loaded.value = true;
    done();
}

const box = ref<HTMLElement | null>(null);
const frameEl = ref<HTMLIFrameElement | null>(null);
let io: IntersectionObserver | null = null;
let timer: ReturnType<typeof setInterval> | null = null;
let stop = 0;
const STOPS = [0, 0.22, 0.45, 0.68, 0.45, 0.22];

function step() {
    const win = frameEl.value?.contentWindow;
    if (!win) return;
    try {
        const max = Math.max(0, win.document.documentElement.scrollHeight - win.innerHeight);
        stop = (stop + 1) % STOPS.length;
        win.scrollTo({ top: Math.round(max * STOPS[stop]!), behavior: 'smooth' });
    } catch {
        // Another origin: leave the page where it is.
    }
}
function run(on: boolean) {
    if (timer) clearInterval(timer);
    timer = on ? setInterval(step, 2800) : null;
}
onMounted(() => {
    if (props.eager || !('IntersectionObserver' in window)) begin();
    else {
        near = new IntersectionObserver(
            ([e]) => {
                if (!e?.isIntersecting) return;
                near?.disconnect();
                near = null;
                begin();
            },
            { rootMargin: '200px' },
        );
        if (box.value) near.observe(box.value);
    }
    if (!props.tour || window.matchMedia?.('(prefers-reduced-motion: reduce)').matches || !('IntersectionObserver' in window)) return;
    io = new IntersectionObserver(([e]) => run(!!e?.isIntersecting && loaded.value), { threshold: 0.4 });
    if (box.value) io.observe(box.value);
});
watch(loaded, (now) => {
    if (now && io && box.value) {
        io.unobserve(box.value);
        io.observe(box.value);
    }
});
onBeforeUnmount(() => {
    run(false);
    io?.disconnect();
    near?.disconnect();
    done();
});
</script>

<template>
    <div ref="box" class="lsp" :class="{ framed: frame }" :style="{ width: width + 'px', height: Math.round(height * scale) + 'px' }">
        <div class="lsp__ph" :class="{ gone: loaded }" aria-hidden="true">
            <span class="lsp__bar"></span><span class="lsp__line w1"></span><span class="lsp__line w2"></span><span class="lsp__block"></span>
        </div>
        <iframe
            v-if="show"
            ref="frameEl"
            :src="src"
            :title="template"
            :loading="eager ? 'eager' : 'lazy'"
            tabindex="-1"
            scrolling="no"
            :style="{ width: PHONE_W + 'px', height: height + 'px', transform: `scale(${scale})` }"
            @load="onFrameLoad"
        ></iframe>
    </div>
</template>

<style scoped>
.lsp {
    position: relative;
    overflow: hidden;
    background: #fff;
    flex-shrink: 0;
}
.lsp.framed {
    border-radius: 26px;
    box-shadow:
        0 0 0 7px #0f172a,
        0 0 0 8px #334155,
        0 30px 60px -20px rgba(15, 23, 42, 0.45);
}
iframe {
    position: absolute;
    top: 0;
    left: 0;
    border: 0;
    transform-origin: 0 0;
    pointer-events: none;
    background: transparent;
}
.lsp__ph {
    position: absolute;
    inset: 0;
    padding: 18px 16px;
    display: flex;
    flex-direction: column;
    gap: 10px;
    background: linear-gradient(180deg, #f1f5f9, #fff);
    transition: opacity 0.4s;
}
.lsp__ph.gone {
    opacity: 0;
}
.lsp__ph span {
    display: block;
    border-radius: 8px;
    background: #e2e8f0;
}
.lsp__bar {
    height: 14px;
    width: 40%;
}
.lsp__line.w1 {
    height: 22px;
    width: 85%;
    margin-top: 18px;
}
.lsp__line.w2 {
    height: 22px;
    width: 60%;
}
.lsp__block {
    flex: 1;
    margin-top: 12px;
}
</style>
