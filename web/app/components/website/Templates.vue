<script setup lang="ts">
// Design picker. Every business type has its own design (a base layout with the type's colours and fonts), and the
// 14 base layouts can still be picked. Designs are style only: the words, sections and photos come from the business.
// First: the owner's own type's design ("Best for you"), the other designs of their group and the base layouts made
// for their group, with the one in use. Every other kind of business is a closed row; its designs show when it is opened.
// Pictures (public/images/site-designs, scripts/site-previews.mjs): a type's design
// shows that type; a base layout shows the owner's kind of business.
import { designColours, isDesign } from '~/utils/site-designs';

type Tpl = { key: string; name: string; for: string; groups?: string[]; type?: string };
type Group = { key: string; label: string };
const props = defineProps<{ current: string | null; recommended: string | null; group: string | null; templates: Tpl[]; groups: Group[]; busy: string | null }>();
const emit = defineEmits<{ apply: [key: string] }>();
const { t } = useI18n();

const all = computed<Tpl[]>(() => props.templates.filter((x) => isDesign(x.key)));
const groupOf = (tpl: Tpl) => tpl.groups?.[0] ?? '';
const isOurs = (tpl: Tpl) => tpl.key === props.recommended || (!!props.group && (tpl.type ? groupOf(tpl) === props.group : (tpl.groups ?? []).includes(props.group)));
const ours = computed(() => {
    const list = all.value.filter(isOurs);
    const rank = (x: Tpl) => (x.key === props.recommended ? 0 : x.type ? 1 : 2);
    const inUse = all.value.find((x) => x.key === props.current && !isOurs(x));
    return [...(inUse ? [inUse] : []), ...list.sort((a, b) => rank(a) - rank(b))];
});
const others = computed(() => all.value.filter((x) => !isOurs(x)));
// The rest, by kind of business (in the catalog's group order), then the base layouts.
const sections = computed(() => {
    const out: { key: string; label: string; items: Tpl[] }[] = [];
    for (const g of props.groups) {
        const items = others.value.filter((x) => x.type && groupOf(x) === g.key);
        if (items.length) out.push({ key: g.key, label: g.label, items });
    }
    const layouts = others.value.filter((x) => !x.type);
    if (layouts.length) out.push({ key: 'layouts', label: t('website.design.layouts'), items: layouts });
    return out;
});
const opened = ref<string | null>(null);

const groupLabel = (key?: string) => props.groups.find((g) => g.key === key)?.label ?? '';
const madeFor = (tpl: Tpl) => (tpl.type ? groupLabel(groupOf(tpl)) || tpl.for : groupLabel(tpl.groups?.[0]) || tpl.for);
const pictureGroup = computed(() => props.group ?? 'services');
const failed = ref<Record<string, boolean>>({});
const picture = (tpl: Tpl) => (tpl.type ? `/images/site-designs/${tpl.key}.jpg` : `/images/site-designs/${tpl.key}-${pictureGroup.value}.jpg`);
</script>

<template>
    <div class="tp">
        <p v-if="ours.length" class="o-small tp__label">{{ t('website.design.yours') }}</p>
        <div class="tp__grid">
            <WebsiteTemplateCard
                v-for="tpl in ours"
                :key="tpl.key"
                :tpl="tpl"
                :picture="failed[tpl.key] ? null : picture(tpl)"
                :swatch="designColours(tpl.key)"
                :made-for="tpl.type ? '' : madeFor(tpl)"
                :recommended="tpl.key === props.recommended"
                :current="tpl.key === props.current"
                :busy="props.busy"
                @failed="failed[tpl.key] = true"
                @apply="emit('apply', tpl.key)"
            />
        </div>

        <div v-if="sections.length" class="tp__rest">
            <h3 class="o-h3">{{ t('website.design.others') }}</h3>
            <p class="o-small">{{ t('website.design.moreNote') }}</p>
            <section v-for="sec in sections" :key="sec.key" class="tp__sec" :class="{ open: opened === sec.key }">
                <button type="button" :aria-expanded="opened === sec.key" @click="opened = opened === sec.key ? null : sec.key">
                    <span class="tp__peek" aria-hidden="true"><img v-for="tpl in sec.items.slice(0, 3)" :key="tpl.key" :src="picture(tpl)" alt="" width="34" height="45" loading="lazy" /></span>
                    <b>{{ sec.label }}</b><small>{{ t('website.design.count', { n: sec.items.length }, sec.items.length) }}</small>
                    <svg class="o-chev" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9l6 6 6-6" /></svg>
                </button>
                <div v-if="opened === sec.key" class="tp__grid">
                    <WebsiteTemplateCard
                        v-for="tpl in sec.items"
                        :key="tpl.key"
                        :tpl="tpl"
                        :picture="failed[tpl.key] ? null : picture(tpl)"
                        :swatch="designColours(tpl.key)"
                        :made-for="tpl.type ? '' : madeFor(tpl)"
                        :recommended="false"
                        :current="tpl.key === props.current"
                        :busy="props.busy"
                        :other="!tpl.type"
                        @failed="failed[tpl.key] = true"
                        @apply="emit('apply', tpl.key)"
                    />
                </div>
            </section>
        </div>
    </div>
</template>

<style scoped>
.tp { display: flex; flex-direction: column; gap: 12px; }
.tp__label { font-weight: 600; color: var(--ink); margin: 0; }
.tp__grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 14px; }
.tp__rest { display: grid; gap: 8px; margin-top: 14px; padding-top: 20px; border-top: 1px solid var(--line); }
.tp__rest > p { margin-bottom: 6px; }
.tp__sec { border: 1px solid var(--line); border-radius: 14px; background: #fff; }
.tp__sec.open { border-color: var(--line-2); }
.tp__sec > button { display: flex; align-items: center; gap: 12px; width: 100%; min-height: 64px; padding: 8px 16px 8px 12px; border: 0; border-radius: 14px; background: none; color: var(--ink); text-align: left; cursor: pointer; }
.tp__sec > button:hover { background: #f8fafc; }
.tp__sec > button:focus-visible { outline: 2px solid var(--ink); outline-offset: 2px; }
.tp__sec b { flex: 1; min-width: 0; font: 600 15px/1.3 var(--f); }
.tp__sec small { flex: none; font: 400 13.5px/1.2 var(--f); color: var(--ink-3); }
.tp__sec .o-chev { transition: transform .2s var(--ease); }
.tp__sec.open .o-chev { transform: rotate(180deg); }
.tp__sec .tp__grid { padding: 6px 12px 14px; }
.tp__peek { flex: none; display: flex; width: 68px; }
.tp__peek img { width: 34px; height: 45px; border: 1.5px solid #fff; border-radius: 6px; object-fit: cover; object-position: top; box-shadow: 0 1px 4px rgba(15, 23, 42, .22); }
.tp__peek img + img { margin-left: -17px; }
@media (max-width: 899px) {
    .tp__grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
}
</style>
