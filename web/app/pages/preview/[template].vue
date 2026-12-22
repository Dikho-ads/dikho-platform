<script setup lang="ts">
// Preview of a website design with sample data: /preview/<design>?sparse=1&lang=mr&group=food&type=bakery.
// <design> is a base layout ('care') or a business type's design ('dental'). `group` (or `sample=<template>`) shows
// another kind of business in this design: designs are style only. `type` (and `label`) use that type's words.
// Not linked anywhere; used while building templates and to make the design picker's pictures
// (scripts/site-previews.mjs).
import { sparse as toSparse } from '~/utils/site-fixtures/base';
import { siteJsonLd, SITE_TEMPLATES, type PublicSite, type SiteTemplateKey } from '~/utils/site';
import { isDesign, resolveDesign } from '~/utils/site-designs';
import { useFitHeadings } from '~/utils/fit-text';

definePageMeta({ layout: false });

const route = useRoute();
const key = computed(() => String(route.params.template));
if (!isDesign(key.value)) throw createError({ statusCode: 404, fatal: true });
const design = resolveDesign(key.value);

const fixtures = import.meta.glob('~/utils/site-fixtures/*.ts');
const components = import.meta.glob('~/components/site/templates/*.vue');
const name = design.base.charAt(0).toUpperCase() + design.base.slice(1);

// The sample business of each group (the design made for that group).
const GROUP_SAMPLE: Record<string, string> = {
    food: 'rasoi', grocery: 'kirana', electronics: 'circuit', retail: 'dukaan', beauty: 'glow', health: 'care', education: 'vidya', fitness: 'fit',
    auto: 'garage', hospitality: 'stay', construction: 'build', services: 'counsel', agriculture: 'krishi', industrial: 'forge',
};
const q = (k: string) => (typeof route.query[k] === 'string' ? (route.query[k] as string) : '');
const sampleKey = GROUP_SAMPLE[q('group')] ?? (SITE_TEMPLATES.includes(q('sample') as SiteTemplateKey) ? q('sample') : design.base);
const fixturePath = Object.keys(fixtures).find((p) => p.endsWith(`/${sampleKey}.ts`));
const componentPath = Object.keys(components).find((p) => p.endsWith(`/${name}.vue`));
if (!fixturePath || !componentPath) throw createError({ statusCode: 404, statusMessage: 'Template or fixture missing', fatal: true });

const base = ((await fixtures[fixturePath]!()) as { default: PublicSite }).default;
const site = computed<PublicSite>(() => {
    const s = route.query.sparse ? toSparse(base) : base;
    const lang = route.query.lang;
    const typed = q('type') ? withType(s, q('type'), q('label')) : s;
    return lang === 'hi' || lang === 'mr' ? { ...typed, locale: lang } : typed;
});
const Comp = defineAsyncComponent(components[componentPath] as any);

// With ?type=: the sample business becomes one of that type (its name and starter words, site_copy.php), so the
// picture of a type's design shows that type. Sample words live in site-fixtures/types.json.
type TypeSample = { name: string; tagline: string; about: string; services: { name: string; detail: string }[]; faqs: { q: string; a: string }[] };
const typeSamples = q('type') ? ((await import('~/utils/site-fixtures/types.json')).default as Record<string, TypeSample>) : {};
function withType(s: PublicSite, type: string, label: string): PublicSite {
    const sample = typeSamples[type];
    const fill = (text: string) =>
        text
            .replaceAll('{shop}', sample?.name ?? s.name)
            .replaceAll('{place}', s.address.area ?? s.address.city ?? '')
            .replaceAll('{city}', s.address.city ?? '')
            .replaceAll('{years}', '');
    const next: PublicSite = { ...s, type: { ...s.type, key: type, label: label || s.type.label } };
    if (!sample) return next;
    return {
        ...next,
        // the group sample's own offer and placeholder cover would not fit another type
        offer: null,
        offers: [],
        cover_url: s.cover_url?.startsWith('data:') ? null : s.cover_url,
        name: sample.name,
        name_local: null,
        tagline: fill(sample.tagline),
        about: fill(sample.about),
        services: sample.services.map((x) => ({ name: x.name, detail: x.detail || null, price: null })),
        faqs: sample.faqs,
    };
}

useHead({
    title: `${key.value} · design preview`,
    link: [{ rel: 'stylesheet', href: design.fontHref }],
    meta: [{ name: 'robots', content: 'noindex' }],
    script: siteJsonLd(base).map((json) => ({ type: 'application/ld+json', innerHTML: JSON.stringify(json) })),
    style: [{ innerHTML: 'html,body{margin:0;padding:0;overflow-x:clip}' }],
});

// One long word in a big heading must not run off a phone screen.
useFitHeadings();
</script>

<template>
    <component :is="Comp" :site="site" :style="design.style" />
</template>
