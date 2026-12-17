<script setup lang="ts">
// Setup step 2: the business type. Shows the classifier's best guess as one big selected card,
// two or three other guesses as chips, and "Choose another" for the full BusinessTypePicker.
// When the guess is unsure (or the classifier is down) the picker opens straight away with the
// best guess highlighted.
type Sug = { type: string; label: string; group: string; group_label: string; template: string; confidence: number };
type BType = { key: string; label: string; template: string; labels?: Record<string, string>; keywords?: string[] };
type BGroup = { key: string; label: string; icon: string; template: string; types: BType[] };
type Catalog = { groups: BGroup[]; templates: { key: string; name: string; for: string }[] };

const props = defineProps<{
    modelValue: string;
    suggestions: Sug[];
    loading: boolean;
    failed: boolean;
    /** Name + "what do you sell" as typed, for the offline guess when the classifier is down. */
    text: string;
    /** True when the owner picked the type themselves (or it was saved before). */
    manual: boolean;
}>();
const emit = defineEmits<{ 'update:modelValue': [string]; manual: [] }>();

const { t, locale } = useI18n();
const api = useApi();
const { data: catalog } = useAsyncData<Catalog>(() => `business-types:${locale.value}`, () => api<Catalog>('business-types'), { server: false, lazy: true });

const UNSURE = 0.45;
const SURE = 0.72;

type Info = { key: string; label: string; group: string; group_label: string; icon: string; template: string };
const types = computed(() => {
    const m = new Map<string, Info & { words: string }>();
    for (const g of catalog.value?.groups ?? [])
        for (const x of g.types)
            m.set(x.key, {
                key: x.key,
                label: x.label,
                group: g.key,
                group_label: g.label,
                icon: g.icon,
                template: x.template,
                words: [x.label, ...Object.values(x.labels ?? {}), ...(x.keywords ?? [])].join(' ').toLowerCase(),
            });
    return m;
});
const templateName = (key?: string | null) => catalog.value?.templates.find((x) => x.key === key)?.name ?? (key ? key.charAt(0).toUpperCase() + key.slice(1) : '');

// The classifier is down: guess from the list itself (label/keyword words found in what was typed).
const offline = computed<Sug[]>(() => {
    if (!props.failed) return [];
    const text = props.text.toLowerCase();
    const words = text.split(/[^\p{L}\p{M}\p{N}]+/u).filter((w) => w.length >= 3);
    const out: Sug[] = [];
    for (const x of types.value.values()) {
        const hits = words.filter((w) => x.words.includes(w)).length;
        if (hits) out.push({ type: x.key, label: x.label, group: x.group, group_label: x.group_label, template: x.template, confidence: Math.min(0.4, 0.15 * hits) });
    }
    return out.sort((a, b) => b.confidence - a.confidence).slice(0, 4);
});
const list = computed(() => (props.suggestions.length ? props.suggestions : offline.value).filter((s) => s.type));
const top = computed(() => list.value[0] ?? null);
const confidence = computed(() => (top.value && top.value.type === props.modelValue ? top.value.confidence : null));

function info(key: string): Info | null {
    const x = types.value.get(key);
    if (x) return x;
    const s = list.value.find((y) => y.type === key);
    return s ? { key, label: s.label, group: s.group, group_label: s.group_label, icon: '', template: s.template } : null;
}
const chosen = computed(() => (props.modelValue ? info(props.modelValue) : null));
const others = computed(() =>
    list.value
        .filter((s) => s.type !== props.modelValue && s.type !== 'other')
        .slice(0, 3)
        .map((s) => info(s.type)!)
        .filter(Boolean),
);

const unsure = computed(() => !props.manual && !props.loading && (!top.value || props.failed || (confidence.value ?? 1) < UNSURE));
const pickerOpen = ref(false);
watch(
    unsure,
    (u) => {
        if (u) pickerOpen.value = true;
    },
    { immediate: true },
);

const heading = computed(() => {
    const c = chosen.value;
    if (!c) return t('setup.type.pickTitle');
    if (props.manual || confidence.value == null) return t('setup.type.youPicked', { type: c.label });
    if (confidence.value >= SURE) return t('setup.type.looksLike', { type: c.label });
    if (confidence.value >= UNSURE) return t('setup.type.thinkIts', { type: c.label });
    return t('setup.type.bestGuess', { type: c.label });
});

function pick(key: string, fromPicker = false) {
    emit('update:modelValue', key);
    emit('manual');
    if (fromPicker && import.meta.client) {
        pickerOpen.value = false;
        nextTick(() => document.querySelector('.ts-card')?.scrollIntoView({ block: 'nearest', behavior: 'smooth' }));
    }
}
</script>

<template>
    <div class="ts">
        <div v-if="loading && !manual" class="o-card pad ts-wait" aria-live="polite">
            <span class="ts-spin" aria-hidden="true"></span>
            <span class="o-item__main"><span class="o-h3">{{ t('setup.type.finding') }}</span><span class="o-small">{{ t('setup.type.findingHint') }}</span></span>
        </div>

        <template v-else>
            <p v-if="unsure" class="o-banner amber">{{ failed && !list.length ? t('setup.type.noGuess') : t('setup.type.unsure') }}</p>

            <div v-if="chosen" class="o-card ts-card">
                <div class="ts-main">
                    <SetupTypeIcon :icon="chosen.icon" size="lg" />
                    <span class="o-item__main">
                        <span class="o-small">{{ heading }}</span>
                        <span class="ts-type">{{ chosen.label }}</span>
                        <span class="o-text">{{ chosen.group_label }}</span>
                    </span>
                    <span class="ts-tick" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M5 12.5l4.5 4.5L19 7.5"></path></svg></span>
                </div>
                <div class="ts-design">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18z"></path></svg>
                    <span>{{ t('setup.type.design', { name: templateName(chosen.template) }) }}</span>
                </div>
            </div>

            <div v-if="others.length" class="ts-others">
                <span class="o-label">{{ chosen ? t('setup.type.orMaybe') : t('setup.type.guesses') }}</span>
                <div class="ts-chips">
                    <button v-for="o in others" :key="o.key" type="button" class="o-tab" @click="pick(o.key)">{{ o.label }}</button>
                </div>
            </div>

            <button v-if="!pickerOpen" type="button" class="btn bs xl ts-more" @click="pickerOpen = true">
                <svg class="i s" viewBox="0 0 24 24" aria-hidden="true"><path d="M10.5 17a6.5 6.5 0 1 0 0-13 6.5 6.5 0 0 0 0 13zM15.5 15.5 20 20"></path></svg>{{ t('setup.type.chooseAnother') }}
            </button>
            <div v-else class="ts-picker">
                <div class="ts-picker-head">
                    <span class="o-h3">{{ t('setup.type.allTypes') }}</span>
                    <button v-if="chosen" type="button" class="btn bg md" @click="pickerOpen = false">{{ t('setup.type.hide') }}</button>
                </div>
                <BusinessTypePicker :model-value="modelValue" :suggested="list.map((s) => s.type).filter((k) => k !== 'other')" @update:model-value="pick($event, true)" />
            </div>
        </template>
    </div>
</template>

<style scoped>
.ts {
    display: flex;
    flex-direction: column;
    gap: 16px;
}
.ts-wait {
    display: flex;
    align-items: center;
    gap: 16px;
}
.ts-spin {
    width: 34px;
    height: 34px;
    border-radius: 50%;
    border: 3px solid var(--sunk);
    border-top-color: var(--acc);
    animation: ts-rot 0.8s linear infinite;
    flex-shrink: 0;
}
@keyframes ts-rot {
    to {
        transform: rotate(360deg);
    }
}
.ts-card {
    border: 2px solid var(--ink);
    overflow: hidden;
}
.ts-main {
    display: flex;
    align-items: center;
    gap: 16px;
    padding: 20px;
}
.ts-type {
    font: 650 23px/1.15 var(--fp);
    letter-spacing: -0.015em;
    color: var(--ink);
    overflow-wrap: anywhere;
}
.ts-tick {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    background: var(--ink);
    color: #fff;
    display: grid;
    place-items: center;
    flex-shrink: 0;
    align-self: flex-start;
}
.ts-tick svg,
.ts-design svg {
    width: 18px;
    height: 18px;
    fill: none;
    stroke: currentColor;
    stroke-width: 2.2;
    stroke-linecap: round;
    stroke-linejoin: round;
}
.ts-design {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 12px 20px;
    background: var(--bg);
    border-top: 1px solid var(--line);
    font: 500 14px/1.4 var(--f);
    color: var(--ink-2);
}
.ts-design svg {
    stroke-width: 1.8;
    color: var(--ink-3);
    flex-shrink: 0;
}
.ts-others {
    display: flex;
    flex-direction: column;
    gap: 8px;
}
.ts-chips {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}
.ts-chips .o-tab {
    height: 44px;
}
.ts-more {
    align-self: flex-start;
}
.ts-picker {
    display: flex;
    flex-direction: column;
    gap: 12px;
    padding-top: 4px;
}
.ts-picker-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
}
@media (max-width: 520px) {
    .ts-main {
        padding: 16px;
        gap: 12px;
    }
    .ts-main :deep(.o-bub.lg) {
        width: 48px;
        height: 48px;
    }
    .ts-type {
        font-size: 20px;
    }
    .ts-more {
        align-self: stretch;
    }
}
</style>
