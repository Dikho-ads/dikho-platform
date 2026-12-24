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
import { TYPE_PHOTOS, photoOf } from '~/utils/site-photos';

definePageMeta({ layout: false });

const route = useRoute();
const key = computed(() => String(route.params.template));
if (!isDesign(key.value)) throw createError({ statusCode: 404, fatal: true });
const design = resolveDesign(key.value);
// ?custom=<json>: the owner's choices, for checking them on every design
const custom = ((): PublicSite['custom'] => {
    try {
        return typeof route.query.custom === 'string' ? JSON.parse(route.query.custom) : null;
    } catch {
        return null;
    }
})();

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
    const typed = { ...(q('type') ? withType(s, q('type'), q('label')) : s), template: key.value, custom };
    const pictured = withLegal(route.query.sparse ? typed : withPhotos(typed));
    return lang === 'hi' || lang === 'mr' ? { ...pictured, locale: lang } : pictured;
});
const Comp = defineAsyncComponent(components[componentPath] as any);

// The sample's own photos (a real website shows only what the owner uploaded): the type's licensed ones.
function withPhotos(s: PublicSite): PublicSite {
    const ids = TYPE_PHOTOS[s.type.key] ?? TYPE_PHOTOS.other!;
    return { ...s, gallery: [...new Set(ids)].map((id) => ({ url: photoOf(id).src, caption: null })) };
}

// What each trade has to show, filled in with made-up numbers.
function withLegal(s: PublicSite): PublicSite {
    const { key, group } = s.type;
    const legal = { ...s.legal };
    if (group === 'food' || group === 'grocery') legal.fssai = '11526001000123';
    if (key === 'builder' || key === 'real_estate') {
        legal.rera = [{ name: key === 'builder' ? 'Shivneri Heights, Phase 1' : 'Real estate agent', number: key === 'builder' ? 'P52100000000' : 'A52100000000', url: 'https://maharera.maharashtra.gov.in/' }];
        legal.rera_site = 'https://maharera.maharashtra.gov.in/';
        if (key === 'builder') legal.company = { name: 'Shivneri Developers Private Limited', cin: 'U45200MH2006PTC000000', office: s.address.line ?? '', email: 'office@example.com', phone: '98765 43210' };
    }
    if (key === 'finance') {
        legal.finance = { irdai: 'IRDAI/IND/0000000', amfi: 'ARN-000000' };
        legal.grievance = { name: 'Asha Kulkarni', phone: '98765 43210', email: 'help@example.com' };
    }
    if (!['clinic', 'dental', 'physio', 'ayurveda', 'diagnostic', 'lawyer'].includes(key)) return { ...s, legal };
    const people = key === 'lawyer'
        ? [{ name: 'Adv. Meera Deshmukh', qualification: 'BA LLB', registration: 'MAH/0000/2004', timing: 'Mon – Sat, 5 – 8 PM' }]
        : [
              { name: 'Dr. Anjali Patil', qualification: key === 'dental' ? 'BDS, MDS' : key === 'physio' ? 'BPTh, MPTh' : key === 'ayurveda' ? 'BAMS, MD (Ayu)' : 'MBBS, MD (Medicine)', registration: '2009/00/0000', timing: 'Mon – Sat, 10 AM – 1 PM' },
              { name: 'Dr. Sameer Joshi', qualification: key === 'dental' ? 'BDS' : key === 'physio' ? 'BPTh' : key === 'ayurveda' ? 'BAMS' : 'MBBS, DCH', registration: '2015/00/0000', timing: 'Mon – Fri, 6 – 9 PM' },
          ];
    const rates = [
        { en: 'First consultation', hi: 'पहला परामर्श', mr: 'पहिली तपासणी', price: '₹400' },
        { en: 'Follow-up within 7 days', hi: '7 दिन में दोबारा परामर्श', mr: '7 दिवसांत पुन्हा तपासणी', price: '₹200' },
        { en: 'Home visit', hi: 'घर पर विज़िट', mr: 'घरी भेट', price: '₹800' },
    ];
    // no patient reviews, ratings or offers for these (App\Services\SiteRules)
    return { ...s, legal, people, rates: key === 'lawyer' ? [] : rates, rates_updated_on: key === 'lawyer' ? null : '1 Dec 2026', reviews: [], rating: null, offer: null, offers: [], feedback_url: null, consent_text: 'Yes, send me updates on WhatsApp. I can stop anytime.' };
}

// With ?type=: the sample business becomes one of that type (its name and starter words, site_copy.php), so the
// picture of a type's design shows that type. Sample words live in site-fixtures/types.json.
type TypeSample = { name: string; label: string; highlights: { title: string; text: string }[]; steps: { title: string; text: string }[]; tagline: string; about: string; services: { name: string; detail: string }[]; faqs: { q: string; a: string }[]; products?: { name: string; price: string | null; category?: string }[] };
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
        products: (sample.products ?? []).map((x, i) => ({ id: i + 1, name: x.name, description: null, price: x.price, mrp: null, offer: null, image_url: null, category: x.category ?? null })),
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
    <component :is="Comp" :site="site" />
</template>
