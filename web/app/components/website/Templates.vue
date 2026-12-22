<script setup lang="ts">
// Design picker. Designs are style only: the words, sections and photos come from the business, so every card shows
// the design with the owner's own kind of business (a picture per design and group, public/images/site-designs,
// made by scripts/site-previews.mjs). Designs made for the owner's group come first ("best for you" first of all);
// the rest wait behind "View more designs", with a note that they were made for other kinds of business.
import { SITE_TEMPLATES, TEMPLATE_COLOURS } from '~/utils/site';

type Tpl = { key: string; name: string; for: string; groups?: string[] };
type Group = { key: string; label: string };
const props = defineProps<{ current: string | null; recommended: string | null; group: string | null; templates: Tpl[]; groups: Group[]; busy: string | null }>();
const emit = defineEmits<{ apply: [key: string] }>();
const { t } = useI18n();

const SWATCH = TEMPLATE_COLOURS;

const all = computed<Tpl[]>(() => {
    const known = new Map(props.templates.map((x) => [x.key, x]));
    return SITE_TEMPLATES.map((key) => known.get(key) ?? { key, name: key.charAt(0).toUpperCase() + key.slice(1), for: '', groups: [] });
});
const isOurs = (tpl: Tpl) => tpl.key === props.recommended || (!!props.group && (tpl.groups ?? []).includes(props.group));
const ours = computed(() => {
    const list = all.value.filter(isOurs);
    return [...list.filter((x) => x.key === props.recommended), ...list.filter((x) => x.key !== props.recommended)];
});
const others = computed(() => all.value.filter((x) => !isOurs(x)));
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
const madeFor = (tpl: Tpl) => groupLabel(tpl.groups?.[0]) || tpl.for;
const pictureGroup = computed(() => props.group ?? 'services');
const failed = ref<Record<string, boolean>>({});
const picture = (key: string) => `/images/site-designs/${key}-${pictureGroup.value}.jpg`;
</script>

<template>
    <div class="tp">
        <p v-if="ours.length" class="o-small tp__label">{{ t('website.design.yours') }}</p>
        <div class="tp__grid">
            <WebsiteTemplateCard
                v-for="tpl in ours"
                :key="tpl.key"
                :tpl="tpl"
                :picture="failed[tpl.key] ? null : picture(tpl.key)"
                :swatch="SWATCH[tpl.key]"
                :made-for="madeFor(tpl)"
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
            <div class="tp__grid">
                <WebsiteTemplateCard
                    v-for="tpl in others"
                    :key="tpl.key"
                    :tpl="tpl"
                    :picture="failed[tpl.key] ? null : picture(tpl.key)"
                    :swatch="SWATCH[tpl.key]"
                    :made-for="madeFor(tpl)"
                    :recommended="false"
                    :current="tpl.key === props.current"
                    :busy="props.busy"
                    other
                    @failed="failed[tpl.key] = true"
                    @apply="emit('apply', tpl.key)"
                />
            </div>
        </template>
    </div>
</template>

<style scoped>
.tp { display: flex; flex-direction: column; gap: 12px; }
.tp__label { font-weight: 600; color: var(--ink); }
.tp__grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(190px, 1fr)); gap: 14px; }
.tp__more { align-self: flex-start; }
.tp__note { padding: 10px 12px; border-radius: 12px; background: var(--soft, #f4f4f5); }
@media (max-width: 899px) {
    .tp__grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
    .tp__more { align-self: stretch; justify-content: center; }
}
</style>
