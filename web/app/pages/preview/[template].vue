<script setup lang="ts">
// Preview of a website template with sample data: /preview/<template>?sparse=1&lang=mr.
// Not linked anywhere; used while building templates and for the template gallery thumbnails.
import { sparse as toSparse } from '~/utils/site-fixtures/base';
import { siteJsonLd, templateFontHref, SITE_TEMPLATES, type PublicSite, type SiteTemplateKey } from '~/utils/site';

definePageMeta({ layout: false });

const route = useRoute();
const key = computed(() => String(route.params.template) as SiteTemplateKey);
if (!SITE_TEMPLATES.includes(key.value)) throw createError({ statusCode: 404, fatal: true });

const fixtures = import.meta.glob('~/utils/site-fixtures/*.ts');
const components = import.meta.glob('~/components/site/templates/*.vue');
const name = key.value.charAt(0).toUpperCase() + key.value.slice(1);

const fixturePath = Object.keys(fixtures).find((p) => p.endsWith(`/${key.value}.ts`));
const componentPath = Object.keys(components).find((p) => p.endsWith(`/${name}.vue`));
if (!fixturePath || !componentPath) throw createError({ statusCode: 404, statusMessage: 'Template or fixture missing', fatal: true });

const base = ((await fixtures[fixturePath]!()) as { default: PublicSite }).default;
const site = computed<PublicSite>(() => {
    const s = route.query.sparse ? toSparse(base) : base;
    const lang = route.query.lang;
    return lang === 'hi' || lang === 'mr' ? { ...s, locale: lang } : s;
});
const Comp = defineAsyncComponent(components[componentPath] as any);

useHead({
    title: `${name} · template preview`,
    link: [{ rel: 'stylesheet', href: templateFontHref(key.value) }],
    meta: [{ name: 'robots', content: 'noindex' }],
    script: siteJsonLd(base).map((json) => ({ type: 'application/ld+json', innerHTML: JSON.stringify(json) })),
    style: [{ innerHTML: 'html,body{margin:0;padding:0}' }],
});
</script>

<template>
    <component :is="Comp" :site="site" />
</template>
