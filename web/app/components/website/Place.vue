<script setup lang="ts">
// Choosing the shop's place on the map: search an area or pincode, paste a Google Maps link, or use this phone's
// location, then move the map until the pin stands on the shop. A rough location (a computer knows only its area) is
// said to be rough and never taken as the shop's.
import { INDIA, metresBetween, otherDistrict, type Point } from '~/utils/map';

type Found = Point & { title: string; detail: string | null; zoom: number; exact: boolean };
const props = defineProps<{ open: boolean; lat: number | null; lng: number | null; area: string; city: string; pincode: string }>();
const emit = defineEmits<{ close: []; pick: [Point & { link: string | null }] }>();
const { t, locale } = useI18n();
const api = useApi();
const { locating, locate, cancel } = useExactLocation();

const CLOSE = 16; // a street fills the map: near enough to stand on a shop
const map = ref<{ goTo: (p: Point, zoom: number) => void } | null>(null);
const at = ref<Point & { zoom: number }>({ ...INDIA });
const from = ref<Point & { zoom: number }>({ ...INDIA });
/** the owner (or an exact link, or good GPS) has put the pin where it is */
const chosen = ref(false);
const note = ref<{ tone: 'plain' | 'good' | 'warn'; text: string } | null>(null);
const around = ref<(Point & { metres: number }) | null>(null);
const near = ref<{ line: string; pincode: string | null } | null>(null);
const words = ref('');
const looking = ref(false);
const found = ref<Found[]>([]);
const link = ref<string | null>(null);

const closeEnough = computed(() => at.value.zoom >= CLOSE);
const elsewhere = computed(() => closeEnough.value && otherDistrict(near.value?.pincode, props.pincode));
const distance = (m: number) => (m < 1000 ? t('website.place.metres', { n: m < 20 ? m : Math.round(m / 10) * 10 }) : t('website.place.km', { n: Math.round(m / 1000) }));

let visit = 0;
let nearTimer: ReturnType<typeof setTimeout> | undefined;
function show(p: Point, zoom: number) {
    found.value = [];
    map.value?.goTo(p, zoom);
}
function onRest(p: Point & { zoom: number; byHand: boolean }) {
    at.value = p;
    if (p.byHand) {
        chosen.value = true;
        note.value = null;
        link.value = null;
    }
    clearTimeout(nearTimer);
    if (p.zoom >= CLOSE) nearTimer = setTimeout(lookNear, 900);
    else near.value = null;
}
async function lookNear() {
    const { lat, lng } = at.value;
    const mine = visit;
    const res = await api('site/places/near', { query: { lat, lng, lang: locale.value } }).catch(() => null);
    if (mine === visit && lat === at.value.lat && lng === at.value.lng) near.value = res?.data ?? null;
}

async function look(q: string): Promise<{ data: Found[]; problem: 'none' | 'link' | 'busy' | null }> {
    looking.value = true;
    const res = await api('site/places', { query: { q, lang: locale.value } }).catch(() => ({ data: [], problem: 'busy' as const }));
    looking.value = false;
    return res;
}
function choose(p: Found) {
    around.value = null;
    chosen.value = p.exact;
    note.value = p.exact ? { tone: 'good', text: t('website.place.fromLink') } : { tone: 'plain', text: t('website.place.moveTo', { place: p.title }) };
    show(p, p.zoom);
}
async function search() {
    const q = words.value.trim();
    if (q.length < 3 || looking.value) return;
    const mine = visit;
    const { data, problem } = await look(q);
    if (mine !== visit) return;
    const address = q.match(/https?:\/\/\S+/)?.[0] ?? null;
    link.value = data[0]?.exact ? address : null;
    if (!data.length) note.value = { tone: 'warn', text: t(`website.place.problem.${problem ?? 'none'}`) };
    else if (data.length === 1) choose(data[0]!);
    else {
        note.value = null;
        found.value = data;
    }
}

async function here() {
    found.value = [];
    note.value = { tone: 'plain', text: t('website.place.finding') };
    const mine = visit;
    const { fix, problem } = await locate();
    if (mine !== visit) return;
    if (!fix) {
        note.value = { tone: 'warn', text: t(`website.place.problem.${problem ?? 'failed'}`) };
        return;
    }
    link.value = null;
    if (fix.metres > 2000) {
        // Only the area is known, and even that may be wrong: the map stays where it is.
        around.value = null;
        note.value = { tone: 'warn', text: t('website.place.rough', { far: distance(fix.metres) }) };
        return;
    }
    around.value = fix;
    chosen.value = fix.metres <= 100;
    note.value = chosen.value ? { tone: 'good', text: t('website.place.within', { far: distance(fix.metres) }) } : { tone: 'warn', text: t('website.place.about', { far: distance(fix.metres) }) };
    show(fix, fix.metres <= 100 ? 18 : fix.metres <= 500 ? 16 : 15);
}

function done() {
    if (!closeEnough.value) return map.value?.goTo(at.value, 17);
    if (!chosen.value) return;
    emit('pick', { lat: at.value.lat, lng: at.value.lng, link: link.value });
}

// ---- opening and closing
const closeBtn = ref<HTMLButtonElement | null>(null);
let opener: Element | null = null;
const onKey = (e: KeyboardEvent) => e.key === 'Escape' && emit('close');
watch(
    () => props.open,
    async (open) => {
        visit++;
        clearTimeout(nearTimer);
        if (!open) {
            cancel();
            document.removeEventListener('keydown', onKey);
            (opener as HTMLElement | null)?.focus?.();
            return;
        }
        opener = document.activeElement;
        document.addEventListener('keydown', onKey);
        const pinned = props.lat !== null && props.lng !== null;
        from.value = pinned ? { lat: props.lat!, lng: props.lng!, zoom: 17 } : { ...INDIA };
        at.value = { ...from.value };
        chosen.value = pinned;
        [near.value, around.value, link.value, words.value, found.value] = [null, null, null, '', []];
        note.value = pinned ? null : { tone: 'plain', text: t('website.place.start') };
        await nextTick();
        closeBtn.value?.focus();
        if (pinned) return lookNear();
        // begin at the area in the address, so the owner has little to move
        const address = [props.area, props.city, props.pincode].map((x) => x.trim()).filter(Boolean).join(', ');
        if (address.length < 3) return;
        const mine = visit;
        const { data } = await look(address);
        if (mine === visit && data[0] && !chosen.value && !words.value && metresBetween(at.value, INDIA) < 1) choose({ ...data[0], exact: false });
    },
);
onBeforeUnmount(() => {
    if (import.meta.client) document.removeEventListener('keydown', onKey);
    clearTimeout(nearTimer);
});
</script>

<template>
    <Teleport to="body">
        <div v-if="props.open" class="o-sheet-bg" @click.self="emit('close')">
            <div class="o-sheet wide pck" role="dialog" aria-modal="true" :aria-label="t('website.place.title')">
                <div class="o-sheet__head pck__head">
                    <b class="o-h3" style="flex: 1">{{ t('website.place.title') }}</b>
                    <button ref="closeBtn" type="button" class="btn bg ib lg" :aria-label="t('website.qr.close')" @click="emit('close')">
                        <svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" /></svg>
                    </button>
                </div>
                <form class="pck__find" role="search" @submit.prevent="search">
                    <input v-model="words" class="o-input" type="text" enterkeyhint="search" autocomplete="off" :placeholder="t('website.place.searchPh')" :aria-label="t('website.place.searchPh')" />
                    <button type="submit" class="btn bs xl" :disabled="looking || words.trim().length < 3">{{ looking ? t('website.place.looking') : t('website.place.search') }}</button>
                </form>
                <div class="pck__map">
                    <WebsiteMapPane ref="map" class="pck__pane" :lat="from.lat" :lng="from.lng" :zoom="from.zoom" :label="t('website.place.mapLabel')" :bare="at.zoom < 12" :around="around" @rest="onRest" />
                    <ul v-if="found.length" class="pck__list">
                        <li v-for="(p, i) in found" :key="i">
                            <button type="button" @click="choose(p)">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-7-6.2-7-11.500a7 7 0 0 1 14 0C19 14.8 12 21 12 21zM12 12a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5z" /></svg>
                                <span><b>{{ p.title }}</b><small v-if="p.detail">{{ p.detail }}</small></span>
                            </button>
                        </li>
                    </ul>
                    <button type="button" class="btn bs xl pck__here" :disabled="locating" @click="here">
                        <svg class="i" :class="{ turn: locating }" viewBox="0 0 24 24" aria-hidden="true"><path v-if="locating" d="M12 3a9 9 0 1 0 9 9" /><path v-else d="M12 2v4M12 18v4M2 12h4M18 12h4M12 18a6 6 0 1 0 0-12 6 6 0 0 0 0 12zM12 13a1 1 0 1 0 0-2 1 1 0 0 0 0 2z" /></svg>
                        {{ locating ? t('website.place.locating') : t('website.place.here') }}
                    </button>
                </div>
                <div class="pck__foot">
                    <div class="pck__say" aria-live="polite">
                        <p v-if="near && closeEnough" class="pck__near">{{ [near.line, near.pincode].filter(Boolean).join(' ') }}</p>
                        <p v-if="note" class="pck__note" :class="note.tone">{{ note.text }}</p>
                        <p v-else-if="elsewhere" class="pck__note warn">{{ t('website.place.elsewhere', { pin: near!.pincode, address: props.pincode }) }}</p>
                        <p v-else-if="chosen && closeEnough" class="pck__note">{{ t('website.place.check') }}</p>
                    </div>
                    <button type="button" class="btn bp xl" :disabled="closeEnough && !chosen" @click="done">{{ closeEnough ? t('website.place.use') : t('website.place.closer') }}</button>
                </div>
            </div>
        </div>
    </Teleport>
</template>

<style scoped>
.o-sheet.pck { display: flex; flex-direction: column; height: min(760px, calc(100vh - 40px)); overflow: hidden; }
.pck__head { padding: 12px 12px 12px 20px; border-bottom: 0; }
.pck__find { display: flex; gap: 10px; padding: 0 20px 14px; }
.pck__find .o-input { flex: 1; min-width: 0; }
.pck__map { position: relative; flex: 1; min-height: 220px; border-block: 1px solid var(--line); }
.pck__pane { position: absolute; inset: 0; }
.pck__here { position: absolute; left: 12px; bottom: 14px; box-shadow: 0 2px 10px rgba(10, 15, 30, .2); }
.turn { animation: pck-turn .9s linear infinite; }
.pck__list { position: absolute; z-index: 2; inset: 0 0 auto; max-height: 100%; margin: 0; padding: 6px; overflow: auto; list-style: none; background: #fff; box-shadow: 0 10px 24px rgba(10, 15, 30, .16); }
.pck__list button { display: flex; gap: 12px; align-items: flex-start; width: 100%; padding: 11px 14px; border: 0; border-radius: 10px; background: none; color: var(--ink); text-align: left; cursor: pointer; }
.pck__list button:hover, .pck__list button:focus-visible { background: var(--sunk); }
.pck__list svg { flex: none; width: 20px; height: 20px; margin-top: 1px; fill: none; stroke: #64748b; stroke-width: 1.7; }
.pck__list b { display: block; font: 600 15px/1.35 var(--f); }
.pck__list small { display: block; margin-top: 2px; font: 400 13.500px/1.4 var(--f); color: #64748b; }
.pck__foot { display: flex; align-items: center; gap: 20px; padding: 14px 20px; }
.pck__say { flex: 1; min-width: 0; min-height: 48px; display: flex; flex-direction: column; justify-content: center; gap: 3px; }
.pck__say p { margin: 0; }
.pck__near { font: 600 15px/1.35 var(--f); color: var(--ink); }
.pck__note { font: 400 14px/1.45 var(--f); color: #475569; }
.pck__note.warn { color: #92400e; }
.pck__note.good { color: #166534; }
.pck__foot .btn { flex: none; }
@keyframes pck-turn { to { transform: rotate(1turn); } }
@media (max-width: 899px) {
    .o-sheet.pck { height: 94vh; height: 94dvh; max-height: none; }
    .pck__head { padding: 8px 6px 6px 16px; }
    .pck__find { gap: 8px; padding: 0 16px 12px; }
    .pck__foot { flex-direction: column; align-items: stretch; gap: 10px; padding: 12px 16px calc(14px + env(safe-area-inset-bottom)); }
    .pck__say { flex: none; min-height: 44px; }
}
@media (prefers-reduced-motion: reduce) { .turn { animation-duration: 3s; } }
</style>
