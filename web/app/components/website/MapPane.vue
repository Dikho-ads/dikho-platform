<script setup lang="ts">
// A small map with the pin always in its middle: the owner moves the map, not the pin. Drag, tap a place, pinch, the
// wheel, the + and − buttons and the arrow keys all work; zooming keeps the place under the pin. `still` is the
// picture on the form. Tiles come from OpenStreetMap (runtimeConfig public.mapTiles), only those on screen, and its
// name must stay on the map: https://operations.osmfoundation.org/policies/tiles/
import { MAX_ZOOM, TILE, fromWorld, metresPerPixel, toWorld, type Point } from '~/utils/map';

const props = defineProps<{ lat: number; lng: number; zoom: number; label: string; still?: boolean; bare?: boolean; around?: (Point & { metres: number }) | null }>();
const emit = defineEmits<{ rest: [Point & { zoom: number; byHand: boolean }] }>();
const { t } = useI18n();
const url = useRuntimeConfig().public.mapTiles;

const box = ref<HTMLElement | null>(null);
const size = ref({ w: 0, h: 0 });
const start = toWorld(props);
const view = ref({ x: start.x, y: start.y, zoom: props.zoom });
const held = ref(false);

/** The tiles of one zoom level that are on screen. */
function level(z: number) {
    const { w, h } = size.value;
    if (!w || !h) return [];
    const n = 2 ** z;
    const edge = TILE * 2 ** (view.value.zoom - z);
    const cx = view.value.x * n;
    const cy = view.value.y * n;
    const out = [];
    for (let y = Math.max(0, Math.floor(cy - h / 2 / edge)); y <= Math.min(n - 1, Math.floor(cy + h / 2 / edge)); y++) {
        for (let x = Math.floor(cx - w / 2 / edge); x <= Math.floor(cx + w / 2 / edge); x++) {
            const wrapped = ((x % n) + n) % n;
            const left = Math.round((x - cx) * edge + w / 2);
            const top = Math.round((y - cy) * edge + h / 2);
            out.push({
                key: `${z}/${x}/${y}`,
                src: url.replace('{z}', String(z)).replace('{x}', String(wrapped)).replace('{y}', String(y)),
                // the next tile's edge, so rounding leaves no line between two tiles
                style: { left: `${left}px`, top: `${top}px`, width: `${Math.round((x + 1 - cx) * edge + w / 2) - left}px`, height: `${Math.round((y + 1 - cy) * edge + h / 2) - top}px` },
            });
        }
    }
    return out;
}
const now = computed(() => Math.max(1, Math.min(MAX_ZOOM, Math.round(view.value.zoom))));
const loaded = reactive(new Set<string>());
const before = ref<number | null>(null);
watch(now, (_, old) => (before.value = old));
const tiles = computed(() => level(now.value));
// while a new level loads, the pictures already there stay underneath
const under = computed(() => (before.value === null || tiles.value.every((x) => loaded.has(x.key)) ? [] : level(before.value).filter((x) => loaded.has(x.key))));

const circle = computed(() => {
    if (!props.around) return null;
    const p = toWorld(props.around);
    const all = TILE * 2 ** view.value.zoom;
    const r = props.around.metres / metresPerPixel(props.around.lat, view.value.zoom);
    return { left: `${(p.x - view.value.x) * all + size.value.w / 2 - r}px`, top: `${(p.y - view.value.y) * all + size.value.h / 2 - r}px`, width: `${r * 2}px`, height: `${r * 2}px` };
});

// ---- moving
let frame = 0;
let restTimer: ReturnType<typeof setTimeout> | undefined;
const calm = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;
function rest(byHand: boolean) {
    clearTimeout(restTimer);
    restTimer = setTimeout(() => emit('rest', { ...fromWorld(view.value.x, view.value.y), zoom: view.value.zoom, byHand }), 120);
}
function glide(to: { x: number; y: number; zoom: number }, byHand: boolean) {
    cancelAnimationFrame(frame);
    const from = { ...view.value };
    const all = TILE * 2 ** Math.min(from.zoom, to.zoom);
    const far = Math.hypot(to.x - from.x, to.y - from.y) * all > 1200 || Math.abs(to.zoom - from.zoom) > 3;
    if (far || calm()) {
        view.value = to;
        return rest(byHand);
    }
    const t0 = performance.now();
    const step = (time: number) => {
        const k = Math.min(1, Math.max(0, (time - t0) / 260));
        const e = 1 - (1 - k) ** 3;
        view.value = { x: from.x + (to.x - from.x) * e, y: from.y + (to.y - from.y) * e, zoom: from.zoom + (to.zoom - from.zoom) * e };
        if (k < 1) frame = requestAnimationFrame(step);
        else rest(byHand);
    };
    frame = requestAnimationFrame(step);
}
const clampZoom = (z: number) => Math.max(4, Math.min(MAX_ZOOM, z));
let aim = Math.round(props.zoom);
function zoomBy(by: number) {
    aim = clampZoom(aim + by);
    glide({ x: view.value.x, y: view.value.y, zoom: aim }, false);
}
function shift(dx: number, dy: number, base = view.value) {
    const all = TILE * 2 ** view.value.zoom;
    return { x: base.x - dx / all, y: Math.max(0, Math.min(1, base.y - dy / all)), zoom: view.value.zoom };
}
function goTo(point: Point, zoom: number) {
    aim = clampZoom(Math.round(zoom));
    glide({ ...toWorld(point), zoom: aim }, false);
}
defineExpose({ goTo, zoomBy });

const fingers = new Map<number, { x: number; y: number }>();
let grip = { x: 0, y: 0, view: { x: 0, y: 0, zoom: 0 }, span: 0, moved: false };
function hold(moved: boolean) {
    const [a, b] = [...fingers.values()];
    grip = { x: a!.x, y: a!.y, view: { ...view.value }, span: b ? Math.hypot(a!.x - b.x, a!.y - b.y) : 0, moved };
}
function down(e: PointerEvent) {
    if (props.still || e.button > 0) return;
    cancelAnimationFrame(frame);
    clearTimeout(restTimer);
    (e.currentTarget as HTMLElement).setPointerCapture(e.pointerId);
    fingers.set(e.pointerId, { x: e.clientX, y: e.clientY });
    hold(fingers.size > 1);
}
function move(e: PointerEvent) {
    if (!fingers.has(e.pointerId)) return;
    fingers.set(e.pointerId, { x: e.clientX, y: e.clientY });
    const [a, b] = [...fingers.values()];
    if (b) {
        view.value = { ...view.value, zoom: clampZoom(grip.view.zoom + Math.log2(Math.max(1, Math.hypot(a!.x - b.x, a!.y - b.y)) / Math.max(1, grip.span))) };
        return;
    }
    const dx = a!.x - grip.x;
    const dy = a!.y - grip.y;
    if (!grip.moved && Math.hypot(dx, dy) < 5) return;
    grip.moved = true;
    held.value = true;
    view.value = shift(dx, dy, grip.view);
}
function up(e: PointerEvent) {
    if (!fingers.delete(e.pointerId)) return;
    if (fingers.size) return hold(true);
    held.value = false;
    aim = clampZoom(Math.round(view.value.zoom));
    if (!grip.moved && e.type === 'pointerup' && box.value) {
        // a tap: that place comes under the pin
        const r = box.value.getBoundingClientRect();
        return glide(shift(r.left + r.width / 2 - e.clientX, r.top + r.height / 2 - e.clientY), true);
    }
    if (view.value.zoom !== aim) glide({ ...view.value, zoom: aim }, true);
    else rest(true);
}
let turned = 0;
function wheel(e: WheelEvent) {
    if (props.still) return;
    e.preventDefault();
    turned += e.deltaY * (e.deltaMode ? 30 : 1);
    if (Math.abs(turned) < 50) return;
    zoomBy(turned < 0 ? 1 : -1);
    turned = 0;
}
function key(e: KeyboardEvent) {
    const by: Record<string, [number, number]> = { ArrowLeft: [60, 0], ArrowRight: [-60, 0], ArrowUp: [0, 60], ArrowDown: [0, -60] };
    if (by[e.key]) glide(shift(...by[e.key]!), true);
    else if (e.key === '+' || e.key === '=') zoomBy(1);
    else if (e.key === '-') zoomBy(-1);
    else return;
    e.preventDefault();
}

watch(
    () => [props.lat, props.lng],
    () => {
        if (props.still) view.value = { ...toWorld(props), zoom: props.zoom };
    },
);
let watcher: ResizeObserver | undefined;
onMounted(() => {
    watcher = new ResizeObserver(([e]) => (size.value = { w: Math.round(e!.contentRect.width), h: Math.round(e!.contentRect.height) }));
    watcher.observe(box.value!);
    box.value!.addEventListener('wheel', wheel, { passive: false });
});
onBeforeUnmount(() => {
    watcher?.disconnect();
    cancelAnimationFrame(frame);
    clearTimeout(restTimer);
});
</script>

<template>
    <div class="mpn" :class="{ still: props.still, held }">
        <div
            ref="box"
            class="mpn__view"
            :role="props.still ? 'img' : 'application'"
            :aria-label="props.label"
            :tabindex="props.still ? undefined : 0"
            @pointerdown="down"
            @pointermove="move"
            @pointerup="up"
            @pointercancel="up"
            @keydown="key"
        >
            <img v-for="x in under" :key="`u${x.key}`" class="mpn__tile" :src="x.src" :style="x.style" alt="" draggable="false" />
            <img v-for="x in tiles" :key="x.key" class="mpn__tile" :class="{ in: loaded.has(x.key) }" :src="x.src" :style="x.style" alt="" draggable="false" decoding="async" @load="loaded.add(x.key)" />
            <i v-if="circle" class="mpn__around" :style="circle"></i>
            <span v-if="!props.bare" class="mpn__pin" aria-hidden="true">
                <svg viewBox="0 0 40 52"><path d="M20 1C9.5 1 1.5 9 1.5 19.300 1.5 32.5 20 51 20 51s18.5-18.5 18.5-31.700C38.5 9 30.5 1 20 1z" /><circle cx="20" cy="19.5" r="7.5" /></svg>
                <i></i>
            </span>
        </div>
        <div v-if="!props.still" class="mpn__zoom">
            <button type="button" :aria-label="t('website.place.zoomIn')" :disabled="view.zoom >= MAX_ZOOM" @click="zoomBy(1)"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14" /></svg></button>
            <button type="button" :aria-label="t('website.place.zoomOut')" @click="zoomBy(-1)"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14" /></svg></button>
        </div>
        <component :is="props.still ? 'span' : 'a'" class="mpn__credit" href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">© OpenStreetMap</component>
    </div>
</template>

<style scoped>
.mpn { position: relative; overflow: hidden; background: #e8ebe6; isolation: isolate; }
.mpn__view { position: absolute; inset: 0; overflow: hidden; touch-action: none; cursor: grab; user-select: none; -webkit-user-select: none; }
.mpn__view:focus-visible { outline: 3px solid var(--o-blue); outline-offset: -3px; }
.held .mpn__view { cursor: grabbing; }
.still .mpn__view { pointer-events: none; }
.mpn__tile { position: absolute; max-width: none; pointer-events: none; }
.mpn__tile.in { background: #e8ebe6; }
.mpn__around { position: absolute; border: 1.500px solid rgba(37, 99, 235, .55); border-radius: 50%; background: rgba(37, 99, 235, .12); pointer-events: none; }
/* its tip is the exact middle of the map */
.mpn__pin { position: absolute; left: 50%; top: 50%; width: 40px; height: 52px; margin: -52px 0 0 -20px; pointer-events: none; }
.mpn__pin svg { position: relative; z-index: 1; display: block; width: 40px; height: 52px; filter: drop-shadow(0 3px 5px rgba(10, 15, 30, .32)); transition: transform .16s var(--ease); }
.mpn__pin path { fill: var(--ink); stroke: #fff; stroke-width: 2; }
.mpn__pin circle { fill: #fff; }
.mpn__pin i { position: absolute; left: 50%; bottom: -3px; width: 10px; height: 6px; margin-left: -5px; border-radius: 50%; background: rgba(10, 15, 30, .38); }
.held .mpn__pin svg { transform: translateY(-9px); }
.mpn__zoom { position: absolute; right: 12px; bottom: 34px; display: grid; overflow: hidden; border-radius: 12px; background: #fff; box-shadow: 0 2px 10px rgba(10, 15, 30, .2); }
.mpn__zoom button { display: grid; place-items: center; width: 44px; height: 44px; padding: 0; border: 0; background: none; color: var(--ink); cursor: pointer; }
.mpn__zoom button + button { border-top: 1px solid var(--line); }
.mpn__zoom button:hover { background: var(--sunk); }
.mpn__zoom button:disabled { opacity: .35; cursor: default; }
.mpn__zoom svg { width: 20px; height: 20px; fill: none; stroke: currentColor; stroke-width: 2; stroke-linecap: round; }
.mpn__credit { position: absolute; right: 0; bottom: 0; padding: 3px 7px; border-radius: 8px 0 0; background: rgba(255, 255, 255, .86); font: 500 11px/1.3 var(--f); color: #334155; text-decoration: none; }
@media (prefers-reduced-motion: reduce) { .mpn__pin svg { transition: none; } }
</style>
