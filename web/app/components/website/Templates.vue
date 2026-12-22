<script setup lang="ts">
// Design picker. Every business type has its own design (a base layout with the type's colours and fonts), and the
// 14 base layouts can still be picked. Designs are style only: the words, sections and photos come from the business.
// First: the owner's own type's design ("Best for you"), the other designs of their group and the base layouts made
// for their group. Behind "View more designs": every other design, by kind of business, with a note that they were
// made for other kinds of business. Pictures (public/images/site-designs, scripts/site-previews.mjs): a type's design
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
    return [...list].sort((a, b) => rank(a) - rank(b));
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
// The design in use always shows, even when it is one of the others.
const showMore = ref(false);
watch(
    () => props.current,
    (key) => {
        if (key && others.value.some((x) => x.key === key)) showMore.value = true;
    },
    { immediate: true },
);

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

        <button v-if="others.length" type="button" class="btn soft xl tp__more" :aria-expanded="showMore" @click="showMore = !showMore">
            {{ showMore ? t('website.design.less') : t('website.design.more', { n: others.length }) }}
        </button>

        <template v-if="showMore && others.length">
            <p class="o-small tp__note">{{ t('website.design.moreNote') }}</p>
            <section v-for="sec in sections" :key="sec.key" class="tp__sec" :aria-label="sec.label">
                <h3 class="o-small tp__label">{{ sec.label }}</h3>
                <div class="tp__grid">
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
        </template>
    </div>
</template>

<style scoped>
.tp { display: flex; flex-direction: column; gap: 12px; }
.tp__label { font-weight: 600; color: var(--ink); margin: 0; }
.tp__sec { display: flex; flex-direction: column; gap: 10px; margin-top: 6px; }
.tp__grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(190px, 1fr)); gap: 14px; }
.tp__more { align-self: flex-start; }
.tp__note { padding: 10px 12px; border-radius: 12px; background: var(--soft, #f4f4f5); }
@media (max-width: 899px) {
    .tp__grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
    .tp__more { align-self: stretch; justify-content: center; }
}
</style>
