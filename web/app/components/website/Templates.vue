<script setup lang="ts">
// Design picker: the design made for the shop's kind of business first ("Recommended"), then the rest.
// Each card shows a small live sample (/preview/<key>, loaded only when the card scrolls into view);
// a design that has no sample yet shows its colours instead.
import { SITE_TEMPLATES } from '~/utils/site';

type Tpl = { key: string; name: string; for: string };
const props = defineProps<{ current: string | null; recommended: string | null; templates: Tpl[]; busy: string | null }>();
const emit = defineEmits<{ apply: [key: string] }>();
const { t } = useI18n();

// Colours of each design (from the design canvas), for the swatch shown before / instead of the live sample.
const SWATCH: Record<string, [string, string, string]> = {
    rasoi: ['#7c2d12', '#f59e0b', '#fff7ed'],
    dukaan: ['#1e1b4b', '#e11d48', '#fdf2f8'],
    circuit: ['#0b1220', '#22d3ee', '#e2e8f0'],
    care: ['#0f4c5c', '#5eead4', '#f0fdfa'],
    glow: ['#4a1d3a', '#f9a8d4', '#fdf4f7'],
    counsel: ['#1f2937', '#b08d57', '#f8f5ef'],
    build: ['#1c1917', '#f97316', '#f5f5f4'],
    vidya: ['#1e3a8a', '#facc15', '#eff6ff'],
    stay: ['#3f2d20', '#d6a461', '#faf6f0'],
    garage: ['#111827', '#ef4444', '#f3f4f6'],
    fit: ['#0a0a0a', '#a3e635', '#f4f4f5'],
    kirana: ['#14532d', '#f59e0b', '#f7fee7'],
    krishi: ['#365314', '#84cc16', '#fefce8'],
    forge: ['#1f2937', '#64748b', '#f1f5f9'],
};

const list = computed<Tpl[]>(() => {
    const known = new Map(props.templates.map((x) => [x.key, x]));
    const all: Tpl[] = SITE_TEMPLATES.map((key) => known.get(key) ?? { key, name: key.charAt(0).toUpperCase() + key.slice(1), for: '' });
    const rec = props.recommended;
    return rec ? [...all.filter((x) => x.key === rec), ...all.filter((x) => x.key !== rec)] : all;
});

// Live samples: only templates whose /preview page answers, and only once the card is on screen.
const available = ref<Record<string, boolean>>({});
const visible = ref<Record<string, boolean>>({});
const cards = ref<HTMLElement[]>([]);
let io: IntersectionObserver | null = null;
let ro: ResizeObserver | null = null;
// All cards are the same width; the sample is scaled to fit it.
const scale = ref(0.45);

// Samples load two at a time, so a slow dev server (or phone) is never tied up by 14 pages at once
// and saving a design is never stuck waiting behind them.
const queue: string[] = [];
let active = 0;
function pump() {
    while (active < 2 && queue.length) {
        const key = queue.shift()!;
        active++;
        probe(key).then((ok) => {
            if (!ok) return release();
            setTimeout(release, 6000); // safety if the frame never reports back
        });
    }
}
function release() {
    if (active > 0) active--;
    pump();
}
async function probe(key: string): Promise<boolean> {
    if (key in available.value) return false;
    available.value[key] = false;
    try {
        const res = await fetch(`/preview/${key}`, { method: 'GET', headers: { Accept: 'text/html' } });
        available.value[key] = res.ok;
        return res.ok;
    } catch {
        return false;
    }
}

onMounted(() => {
    io = new IntersectionObserver(
        (entries) => {
            for (const e of entries) {
                const key = (e.target as HTMLElement).dataset.key!;
                if (e.isIntersecting && !visible.value[key]) {
                    visible.value[key] = true;
                    queue.push(key);
                    pump();
                    io?.unobserve(e.target);
                }
            }
        },
        { rootMargin: '200px' },
    );
    cards.value.forEach((el) => io!.observe(el));
    const first = cards.value[0]?.querySelector('.tp__thumb');
    if (first) {
        ro = new ResizeObserver(([entry]) => {
            if (entry) scale.value = entry.contentRect.width / 390;
        });
        ro.observe(first);
    }
});
onBeforeUnmount(() => {
    io?.disconnect();
    ro?.disconnect();
});
</script>

<template>
    <div class="tp">
        <div
            v-for="tpl in list"
            :key="tpl.key"
            ref="cards"
            :data-key="tpl.key"
            class="tp__card"
            :class="{ on: tpl.key === props.current }"
        >
            <div class="tp__thumb" :style="{ background: SWATCH[tpl.key]?.[2] }">
                <iframe
                    v-if="visible[tpl.key] && available[tpl.key]"
                    :src="`/preview/${tpl.key}`"
                    loading="lazy"
                    tabindex="-1"
                    aria-hidden="true"
                    :title="tpl.name"
                    :style="{ transform: `scale(${scale})` }"
                    @load="release"
                ></iframe>
                <div v-else class="tp__swatch" aria-hidden="true">
                    <i :style="{ background: SWATCH[tpl.key]?.[0] }"><b :style="{ background: SWATCH[tpl.key]?.[1] }"></b></i>
                    <span :style="{ background: SWATCH[tpl.key]?.[0] }"></span>
                    <span class="s" :style="{ background: SWATCH[tpl.key]?.[1] }"></span>
                    <em><u v-for="n in 3" :key="n" :style="{ borderColor: SWATCH[tpl.key]?.[0] }"></u></em>
                </div>
                <span v-if="tpl.key === props.recommended" class="o-pill ink tp__rec">{{ t('website.design.recommended') }}</span>
            </div>
            <div class="tp__meta">
                <b class="o-h3">{{ tpl.name }}</b>
                <span v-if="tpl.for" class="o-small">{{ tpl.for }}</span>
            </div>
            <span v-if="tpl.key === props.current" class="o-pill green dot tp__act">{{ t('website.design.inUse') }}</span>
            <button v-else type="button" class="btn bs xl tp__act" :disabled="!!props.busy" @click="emit('apply', tpl.key)">
                {{ props.busy === tpl.key ? t('website.edit.saving') : t('website.design.use') }}
            </button>
        </div>
    </div>
</template>

<style scoped>
.tp { display: grid; grid-template-columns: repeat(auto-fill, minmax(190px, 1fr)); gap: 14px; }
.tp__card { display: flex; flex-direction: column; gap: 10px; padding: 10px; border: 1.5px solid var(--line); border-radius: 16px; background: var(--card); min-width: 0; }
.tp__card.on { border-color: var(--ink); box-shadow: inset 0 0 0 1px var(--ink); }
.tp__thumb { position: relative; aspect-ratio: 3 / 4; border-radius: 12px; overflow: hidden; }
/* the sample renders at phone width (390px) and is scaled down to the card */
.tp__thumb iframe { position: absolute; top: 0; left: 0; width: 390px; height: 520px; border: 0; transform-origin: 0 0; pointer-events: none; background: #fff; }
.tp__swatch { position: absolute; inset: 0; padding: 12px; display: flex; flex-direction: column; gap: 8px; }
.tp__swatch i { display: block; height: 46%; border-radius: 8px; position: relative; }
.tp__swatch i b { position: absolute; left: 10px; bottom: 10px; width: 40%; height: 12px; border-radius: 6px; }
.tp__swatch span { display: block; height: 8px; width: 70%; border-radius: 4px; opacity: .8; }
.tp__swatch span.s { width: 40%; }
.tp__swatch em { display: grid; grid-template-columns: repeat(3, 1fr); gap: 6px; margin-top: auto; }
.tp__swatch u { display: block; aspect-ratio: 1; border: 2px solid; border-radius: 8px; opacity: .35; }
.tp__rec { position: absolute; top: 8px; left: 8px; }
.tp__meta { display: flex; flex-direction: column; gap: 2px; min-height: 42px; }
.tp__act { width: 100%; justify-content: center; }
.o-pill.tp__act { height: 48px; border-radius: 12px; font-size: 14px; }
@media (max-width: 899px) {
    .tp { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
    .tp__card { padding: 8px; }
    .tp__act.btn { padding: 0 8px; }
}
</style>
