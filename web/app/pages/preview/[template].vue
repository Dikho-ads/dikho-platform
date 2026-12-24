<script setup lang="ts">
// Preview of a website design with sample data: /preview/<design>?sparse=1&lang=mr&group=food&type=bakery.
// <design> is a base layout ('care') or a business type's design ('dental'). `group` (or `sample=<template>`) shows
// another kind of business in this design: designs are style only. `type` (and `label`) use that type's words, `photos=1`
// shows placeholder photos.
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
    const typed = { ...(q('type') ? withType(s, q('type'), q('label')) : s), template: key.value };
    const pictured = route.query.photos ? withPhotos(typed) : typed;
    return lang === 'hi' || lang === 'mr' ? { ...pictured, locale: lang } : pictured;
});
const Comp = defineAsyncComponent(components[componentPath] as any);

// With ?photos=1: placeholder photos, to see each design as it looks once the owner has added some.
function withPhotos(s: PublicSite): PublicSite {
    const photo = (n: number) => `data:image/svg+xml,${encodeURIComponent(`<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 600"><rect width="800" height="600" fill="hsl(${n * 67} 35% 45%)"/><circle cx="${160 * n}" cy="230" r="120" fill="hsl(${n * 67 + 30} 45% 65%)"/><path d="M0 600l260-260 180 170 130-110 230 200z" fill="hsl(${n * 67} 40% 28%)"/></svg>`)}`;
    return {
        ...s,
        cover_url: photo(1),
        gallery: [2, 3, 4, 5].map((n) => ({ url: photo(n), caption: null })),
        products: s.products.map((p, i) => ({ ...p, image_url: i % 2 ? photo(i + 2) : null })),
    };
}

// With ?type=: the sample business becomes one of that type (its name and starter words, site_copy.php), so the
// picture of a type's design shows that type. Sample words live in site-fixtures/types.json.
type TypeSample = { name: string; label: string; highlights: { title: string; text: string }[]; steps: { title: string; text: string }[]; tagline: string; about: string; services: { name: string; detail: string }[]; faqs: { q: string; a: string }[]; products?: { name: string; price: string | null }[] };
const typeSamples = q('type') ? ((await import('~/utils/site-fixtures/types.json')).default as Record<string, TypeSample>) : {};
const OWN_LABEL = ['restaurant', 'hotel', 'homestay', 'clinic', 'dental', 'physio', 'ayurveda'];
// Sample words that fit any kind of business: a jeweller's preview must not talk about shoes.
const SAMPLE_REVIEWS = ['They explained everything patiently and the price was fair. We will come again.', 'I messaged on WhatsApp and got a reply the same morning. Everything was ready when I came.', 'Good work and polite people. It gets busy in the evening, so go early.'];
function withType(s: PublicSite, type: string, label: string): PublicSite {
    const sample = typeSamples[type];
    const fill = (text: string) =>
        text
            .replaceAll('{shop}', sample?.name ?? s.name)
            .replaceAll('{place}', s.address.area ?? s.address.city ?? '')
            .replaceAll('{city}', s.address.city ?? '')
            .replaceAll('{years}', '');
    const next: PublicSite = { ...s, type: { ...s.type, key: type, label: label || sample?.label || s.type.label } };
    if (!sample) return next;
    return {
        ...next,
        // the group sample's own offer and placeholder cover would not fit another type
        offer: null,
        offers: [],
        cover_url: s.cover_url?.startsWith('data:') ? null : s.cover_url,
        name: sample.name,
        name_local: null,
        // "Rooms available", "lunch till 3:30" and "OPD today" belong to the group's own sample only
        open_now: s.open_now && { ...s.open_now, label: /room|lunch|OPD/i.test(s.open_now.label) && !OWN_LABEL.includes(type) ? 'Open till 8:30 PM' : s.open_now.label },
        hours: OWN_LABEL.includes(type) || !/hospitality|food|health/.test(s.type.group) ? s.hours : [{ days: 'Mon – Sat', time: '9:30 AM – 8:30 PM' }, { days: 'Sunday', time: '10:00 AM – 2:00 PM' }],
        tagline: fill(sample.tagline),
        about: fill(sample.about),
        services: sample.services.map((x) => ({ name: x.name, detail: x.detail || null, price: null })),
        faqs: sample.faqs,
        products: (sample.products ?? []).map((x, i) => ({ id: i + 1, name: x.name, description: null, price: x.price, mrp: null, offer: null, image_url: null, category: null })),
        highlights: sample.highlights.map((x) => ({ title: fill(x.title), text: fill(x.text) })),
        steps: sample.steps.map((x) => ({ title: fill(x.title), text: fill(x.text) })),
        reviews: s.reviews.map((r, i) => ({ ...r, text: SAMPLE_REVIEWS[i % SAMPLE_REVIEWS.length]! })),
        gallery: [],
        brands: [],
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
