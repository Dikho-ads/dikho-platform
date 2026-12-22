<script setup lang="ts">
// A business's public website: /business/{slug}. Server-rendered, works without JavaScript, and shows
// only the sections the business has data for. The template comes from the business type (or the
// owner's pick in Website); each one is a design from the "Business Presence Websites" canvas.
import { movedSlug, siteJsonLd, type PublicSite, type SiteTemplateKey } from '~/utils/site';
import { resolveDesign } from '~/utils/site-designs';
import { useFitHeadings } from '~/utils/fit-text';

definePageMeta({ layout: false });

const route = useRoute();
const slug = computed(() => String(route.params.slug || ''));

const TEMPLATES: Record<SiteTemplateKey, ReturnType<typeof defineAsyncComponent>> = {
    rasoi: defineAsyncComponent(() => import('~/components/site/templates/Rasoi.vue')),
    dukaan: defineAsyncComponent(() => import('~/components/site/templates/Dukaan.vue')),
    circuit: defineAsyncComponent(() => import('~/components/site/templates/Circuit.vue')),
    care: defineAsyncComponent(() => import('~/components/site/templates/Care.vue')),
    glow: defineAsyncComponent(() => import('~/components/site/templates/Glow.vue')),
    counsel: defineAsyncComponent(() => import('~/components/site/templates/Counsel.vue')),
    build: defineAsyncComponent(() => import('~/components/site/templates/Build.vue')),
    vidya: defineAsyncComponent(() => import('~/components/site/templates/Vidya.vue')),
    stay: defineAsyncComponent(() => import('~/components/site/templates/Stay.vue')),
    garage: defineAsyncComponent(() => import('~/components/site/templates/Garage.vue')),
    fit: defineAsyncComponent(() => import('~/components/site/templates/Fit.vue')),
    kirana: defineAsyncComponent(() => import('~/components/site/templates/Kirana.vue')),
    krishi: defineAsyncComponent(() => import('~/components/site/templates/Krishi.vue')),
    forge: defineAsyncComponent(() => import('~/components/site/templates/Forge.vue')),
};

const query = computed(() => {
    const q: Record<string, string> = {};
    for (const key of ['src', 'preview', 'template', 'lang']) if (typeof route.query[key] === 'string') q[key] = route.query[key] as string;
    return q;
});

const { data: site, error } = await useAsyncData<PublicSite>(
    () => `site:${slug.value}:${JSON.stringify(query.value)}`,
    () => (import.meta.server ? useRequestFetch() : $fetch)(`/api/public/sites/${encodeURIComponent(slug.value)}`, { query: query.value }) as Promise<PublicSite>,
);

// An old address: send the visitor (and search engines) to the new one, keeping ?src=qr and the rest.
const moved = movedSlug(error.value);
if (moved) await navigateTo({ path: `/business/${moved}`, query: route.query }, { redirectCode: 301, replace: true });

if (error.value || !site.value) {
    throw createError({ statusCode: 404, statusMessage: 'This business page does not exist.', fatal: true });
}

// A business type's design is a base layout with its own colours and fonts (custom properties on the layout's root).
const design = computed(() => resolveDesign(site.value!.template));

useHead(() => {
    const s = site.value!;
    return {
        title: s.seo.title,
        titleTemplate: '%s',
        htmlAttrs: { lang: s.locale === 'en' ? 'en-IN' : `${s.locale}-IN` },
        link: [
            { rel: 'canonical', href: s.seo.canonical },
            { rel: 'preconnect', href: 'https://fonts.googleapis.com' },
            { rel: 'preconnect', href: 'https://fonts.gstatic.com', crossorigin: '' },
            { rel: 'stylesheet', href: design.value.fontHref },
            ...(s.logo_url ? [{ rel: 'icon', href: s.logo_url }] : []),
        ],
        meta: [
            { name: 'description', content: s.seo.description },
            { property: 'og:type', content: 'business.business' },
            { property: 'og:title', content: s.seo.title },
            { property: 'og:description', content: s.seo.description },
            { property: 'og:url', content: s.seo.canonical },
            { property: 'og:locale', content: s.locale === 'en' ? 'en_IN' : `${s.locale}_IN` },
            { property: 'og:site_name', content: s.name },
            ...(s.seo.image ? [{ property: 'og:image', content: s.seo.image }] : []),
            { name: 'twitter:card', content: s.seo.image ? 'summary_large_image' : 'summary' },
            { name: 'twitter:title', content: s.seo.title },
            { name: 'twitter:description', content: s.seo.description },
            ...(s.address.lat && s.address.lng ? [{ name: 'geo.position', content: `${s.address.lat};${s.address.lng}` }, { name: 'ICBM', content: `${s.address.lat}, ${s.address.lng}` }] : []),
            ...(s.address.city ? [{ name: 'geo.placename', content: s.address.city }, { name: 'geo.region', content: 'IN' }] : []),
            { name: 'theme-color', content: design.value.theme.head },
            ...(route.query.preview ? [{ name: 'robots', content: 'noindex' }] : []),
        ],
        script: siteJsonLd(s).map((json) => ({ type: 'application/ld+json', innerHTML: JSON.stringify(json) })),
        style: [{ innerHTML: 'html,body{margin:0;padding:0;overflow-x:clip}' }],
    };
});

// One long word in a big heading must not run off a phone screen.
useFitHeadings();
</script>

<template>
    <component :is="TEMPLATES[design.base]" v-if="site" :site="site" :style="design.style" />
</template>
