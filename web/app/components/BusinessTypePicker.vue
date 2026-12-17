<script setup lang="ts">
// Pick a business type (sub-category). Data: GET business-types (main groups with icons → types,
// labels in the UI language). Browse in two levels (groups grid → types in that group) or search.
// Search matches labels (and, when the API sends them, labels in every language and keywords);
// for words the list does not know ("steel shutters") it also asks POST shop/classify.
// v-model is the business_type key; `pick` also gives the label, group and template.
type BType = { key: string; label: string; template: string; labels?: Record<string, string>; keywords?: string[] };
type BGroup = { key: string; label: string; icon: string; template: string; types: BType[]; labels?: Record<string, string> };
type Catalog = { groups: BGroup[]; templates: { key: string; name: string; for: string }[] };
type Flat = BType & { group: string; group_label: string; icon: string };
type Picked = { key: string; label: string; group: string; group_label: string; template: string; icon: string };

const props = withDefaults(
    defineProps<{
        modelValue?: string | null;
        /** Type keys to show first as "best guesses" (e.g. from shop/classify). */
        suggested?: string[];
        /** Group to open first (e.g. the best guess's group). */
        startGroup?: string | null;
        /** Ask shop/classify when the search finds little (needs a signed-in shop). */
        remote?: boolean;
    }>(),
    { modelValue: null, suggested: () => [], startGroup: null, remote: true },
);
const emit = defineEmits<{ 'update:modelValue': [string]; pick: [Picked] }>();

const { t, locale } = useI18n();
const api = useApi();
const { data: catalog, pending, error, refresh } = useAsyncData<Catalog>(() => `business-types:${locale.value}`, () => api<Catalog>('business-types'), { server: false, lazy: true });

const q = ref('');
const openGroup = ref<string | null>(props.startGroup);
watch(
    () => props.startGroup,
    (g) => {
        if (g && !q.value) openGroup.value = g;
    },
);

const groups = computed(() => catalog.value?.groups ?? []);
const all = computed<Flat[]>(() => groups.value.flatMap((g) => g.types.map((x) => ({ ...x, group: g.key, group_label: g.label, icon: g.icon }))));
const byKey = computed(() => new Map(all.value.map((x) => [x.key, x])));
const group = computed(() => groups.value.find((g) => g.key === openGroup.value) ?? null);
const selectedGroup = computed(() => byKey.value.get(props.modelValue ?? '')?.group ?? null);
const best = computed(() => props.suggested.map((k) => byKey.value.get(k)).filter((x): x is Flat => !!x).slice(0, 4));

// ---- search ---------------------------------------------------------------------------------
const norm = (s: string) =>
    s
        .toLowerCase()
        .normalize('NFKD')
        .replace(/[̀-ͯ]/g, '')
        .replace(/[^\p{L}\p{M}\p{N}]+/gu, ' ')
        .trim();
const hay = computed(
    () =>
        new Map(
            all.value.map((x) => {
                const g = groups.value.find((gg) => gg.key === x.group);
                const words = [x.label, x.key.replace(/_/g, ' '), ...Object.values(x.labels ?? {}), ...(x.keywords ?? []), x.group_label, ...Object.values(g?.labels ?? {})];
                return [x.key, { label: norm([x.label, ...Object.values(x.labels ?? {})].join(' ')), all: norm(words.join(' ')) }];
            }),
        ),
);
const local = computed<Flat[]>(() => {
    const words = norm(q.value).split(' ').filter(Boolean);
    if (!words.length) return [];
    const scored: [Flat, number][] = [];
    for (const x of all.value) {
        const h = hay.value.get(x.key)!;
        if (!words.every((w) => h.all.includes(w))) continue;
        let score = 0;
        for (const w of words) score += h.label.split(' ').some((p) => p.startsWith(w)) ? 3 : h.label.includes(w) ? 2 : 1;
        scored.push([x, score]);
    }
    return scored.sort((a, b) => b[1] - a[1]).map((s) => s[0]);
});

// Words the list doesn't know: ask the classifier (debounced, only when the list finds little).
const remoteKeys = ref<string[]>([]);
const remoteBusy = ref(false);
let timer: ReturnType<typeof setTimeout> | undefined;
let seq = 0;
watch(q, (text) => {
    clearTimeout(timer);
    remoteKeys.value = [];
    const clean = text.trim();
    if (!props.remote || clean.length < 3 || local.value.length >= 3) {
        remoteBusy.value = false;
        return;
    }
    remoteBusy.value = true;
    timer = setTimeout(async () => {
        const my = ++seq;
        try {
            const res = await api<{ suggestions: { type: string; confidence: number }[] }>('shop/classify', { method: 'POST', body: { name: clean } });
            if (my === seq) remoteKeys.value = (res.suggestions ?? []).filter((s) => s.type !== 'other' && s.confidence >= 0.25).map((s) => s.type);
        } catch {
            // Search still works on the list itself.
        } finally {
            if (my === seq) remoteBusy.value = false;
        }
    }, 700);
});
onBeforeUnmount(() => clearTimeout(timer));

const results = computed<Flat[]>(() => {
    const seen = new Set<string>();
    const out: Flat[] = [];
    for (const x of [...local.value, ...remoteKeys.value.map((k) => byKey.value.get(k)).filter((x): x is Flat => !!x)]) {
        if (seen.has(x.key)) continue;
        seen.add(x.key);
        out.push(x);
    }
    return out.slice(0, 12);
});

function choose(x: Flat) {
    emit('update:modelValue', x.key);
    emit('pick', { key: x.key, label: x.label, group: x.group, group_label: x.group_label, template: x.template, icon: x.icon });
}
function clearSearch() {
    q.value = '';
}
</script>

<template>
    <div class="btp">
        <label class="btp-search">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10.5 17a6.5 6.5 0 1 0 0-13 6.5 6.5 0 0 0 0 13zM15.5 15.5 20 20"></path></svg>
            <input v-model="q" type="search" enterkeyhint="search" :placeholder="t('setup.picker.search')" :aria-label="t('setup.picker.search')" autocomplete="off" />
            <button v-if="q" type="button" class="btp-x" :aria-label="t('setup.picker.clear')" @click="clearSearch">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"></path></svg>
            </button>
        </label>

        <div v-if="!catalog && (pending || !error)" class="btp-grid" aria-busy="true">
            <span v-for="i in 8" :key="i" class="o-skel" style="height: 64px"></span>
        </div>
        <div v-else-if="!catalog" class="o-banner amber">
            <span class="grow">{{ t('setup.picker.failed') }}</span>
            <button type="button" class="btn bs md" @click="refresh()">{{ t('setup.picker.retry') }}</button>
        </div>

        <!-- search results -->
        <template v-else-if="q.trim()">
            <div v-if="results.length" class="o-card flat o-list">
                <button v-for="x in results" :key="x.key" type="button" class="o-item" :class="{ on: x.key === modelValue }" :aria-pressed="x.key === modelValue" @click="choose(x)">
                    <SetupTypeIcon :icon="x.icon" size="sm" />
                    <span class="o-item__main"><span class="o-item__title">{{ x.label }}</span><span class="o-item__sub">{{ x.group_label }}</span></span>
                    <span v-if="x.key === modelValue" class="btp-tick" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M5 12.5l4.5 4.5L19 7.5"></path></svg></span>
                </button>
            </div>
            <p v-if="remoteBusy" class="o-small">{{ t('setup.picker.searching') }}</p>
            <div v-else-if="!results.length" class="o-card flat pad btp-none">
                <span class="o-h3">{{ t('setup.picker.noMatch', { q: q.trim() }) }}</span>
                <span class="o-small">{{ t('setup.picker.noMatchHint') }}</span>
                <button type="button" class="btn bs md" @click="clearSearch">{{ t('setup.picker.browse') }}</button>
            </div>
        </template>

        <!-- one group: its types -->
        <template v-else-if="group">
            <div class="btp-head">
                <button type="button" class="btn bg md" @click="openGroup = null">
                    <svg class="i s" viewBox="0 0 24 24" aria-hidden="true"><path d="M15 6l-6 6 6 6"></path></svg>{{ t('setup.picker.allGroups') }}
                </button>
            </div>
            <div class="o-card flat">
                <div class="o-card__head"><SetupTypeIcon :icon="group.icon" size="sm" /><span class="o-h3">{{ group.label }}</span></div>
                <div class="o-list">
                    <button v-for="x in group.types" :key="x.key" type="button" class="o-item" :class="{ on: x.key === modelValue }" :aria-pressed="x.key === modelValue" @click="choose({ ...x, group: group.key, group_label: group.label, icon: group.icon })">
                        <span :class="'btp-rd' + (x.key === modelValue ? ' on' : '')" aria-hidden="true"></span>
                        <span class="o-item__main"><span class="o-item__title">{{ x.label }}</span></span>
                        <span v-if="suggested.includes(x.key) && x.key !== modelValue" class="o-pill amber">{{ t('setup.picker.guess') }}</span>
                    </button>
                </div>
            </div>
        </template>

        <!-- all groups -->
        <template v-else>
            <div v-if="best.length" class="btp-best">
                <span class="o-label">{{ t('setup.picker.best') }}</span>
                <div class="btp-chips">
                    <button v-for="x in best" :key="x.key" type="button" class="o-tab" :class="{ on: x.key === modelValue }" @click="choose(x)">{{ x.label }}</button>
                </div>
            </div>
            <span class="o-label">{{ t('setup.picker.groups') }}</span>
            <div class="btp-grid">
                <button v-for="g in groups" :key="g.key" type="button" class="o-choice" :class="{ on: g.key === selectedGroup }" @click="openGroup = g.key">
                    <SetupTypeIcon :icon="g.icon" size="sm" />
                    <span class="btp-gl">{{ g.label }}</span>
                </button>
            </div>
        </template>
    </div>
</template>

<style scoped>
.btp {
    display: flex;
    flex-direction: column;
    gap: 14px;
    min-width: 0;
}
.btp-search {
    display: flex;
    align-items: center;
    gap: 10px;
    height: 50px;
    padding: 0 6px 0 14px;
    border: 1px solid var(--line-2);
    border-radius: 12px;
    background: var(--card);
    transition: border-color 0.15s, box-shadow 0.15s;
}
.btp-search:focus-within {
    border-color: var(--ink);
    box-shadow: 0 0 0 4px rgba(15, 23, 42, 0.08);
}
.btp-search > svg,
.btp-x svg,
.btp-tick svg {
    width: 20px;
    height: 20px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.9;
    stroke-linecap: round;
    stroke-linejoin: round;
    flex-shrink: 0;
}
.btp-search > svg {
    color: var(--ink-3);
}
.btp-search input {
    flex: 1;
    min-width: 0;
    height: 100%;
    border: 0;
    outline: none;
    background: transparent;
    font: 400 16px/1 var(--f);
    color: var(--ink);
}
.btp-search input::-webkit-search-cancel-button {
    display: none;
}
.btp-x {
    width: 40px;
    height: 40px;
    border: 0;
    border-radius: 10px;
    background: none;
    color: var(--ink-3);
    display: grid;
    place-items: center;
    cursor: pointer;
}
.btp-x:hover {
    background: var(--sunk);
}
.btp-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(min(200px, 100%), 1fr));
    gap: 10px;
}
.btp-gl {
    min-width: 0;
    overflow-wrap: anywhere;
}
.btp-head {
    display: flex;
    margin: -4px 0 -4px -8px;
}
.btp-best {
    display: flex;
    flex-direction: column;
    gap: 8px;
}
.btp-chips {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}
.btp-chips .o-tab {
    height: 44px;
}
.o-item.on {
    background: #fbfcfd;
}
.o-item.on .o-item__title {
    color: var(--ink);
}
.btp-tick {
    width: 28px;
    height: 28px;
    border-radius: 50%;
    background: var(--ink);
    color: #fff;
    display: grid;
    place-items: center;
}
.btp-tick svg {
    width: 16px;
    height: 16px;
    stroke-width: 2.4;
}
.btp-rd {
    width: 22px;
    height: 22px;
    border-radius: 50%;
    border: 2px solid var(--line-2);
    flex-shrink: 0;
    transition: border 0.15s;
}
.btp-rd.on {
    border: 7px solid var(--ink);
}
.btp-none {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 8px;
}
@media (max-width: 520px) {
    .btp-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .btp-grid .o-choice {
        flex-direction: column;
        align-items: flex-start;
        gap: 8px;
        font-size: 14px;
    }
}
</style>
