<script setup lang="ts">
// Footer of the public pages: what Dikho is for, every part of the product, live samples for the most
// asked kinds of business, the newest guides, the account and legal pages, and where to write to us.
type Catalog = { groups: { key: string; label: string; types: { key: string; label: string }[] }[] };
type Guide = { slug: string; language: string; title: string };
const POPULAR = ['mobile_shop', 'restaurant', 'salon', 'kirana_store', 'clinic', 'coaching'];

const { t, locale, locales, setLocale } = useI18n();
const auth = useAuth();
const route = useRoute();
const year = new Date().getFullYear();
const { data: catalog } = useApiData<Catalog>(() => `business-types-${locale.value}`, 'business-types', { lazy: true, watch: [locale] });
const { data: blog } = useApiData<{ data: Guide[] }>(() => `blog:${locale.value}`, 'blog', { lazy: true, watch: [locale] });

const kinds = computed(() => POPULAR.flatMap((key) => (catalog.value?.groups ?? []).flatMap((g) => g.types.filter((ty) => ty.key === key).map((ty) => ({ key, label: ty.label, group: g.key })))));
const guides = computed(() => (blog.value?.data ?? []).slice(0, 4));
const lang = computed(() => (locale.value === 'en' ? '' : `&lang=${locale.value}`));
const PARTS = [
    { hash: '#features', key: 'posts' },
    { hash: '#website', key: 'site' },
    { hash: '#enquiries', key: 'enq' },
    { hash: '#how', key: 'how' },
    { hash: '#why', key: 'why' },
] as const;
/** A section of the landing page: a plain anchor there, a link back to it from any other page. */
const section = (hash: string) => (route.path === '/' ? hash : `/${hash}`);
</script>

<template>
    <footer class="dkft dk-bar">
        <div class="dk-in">
            <div class="dkft__top">
                <div class="dkft__brand">
                    <NuxtLink to="/" class="dkft__logo" :aria-label="t('common.layout.homeAria')"><Logo variant="square" :width="44" :height="44" radius="26%" show-label /></NuxtLink>
                    <p>{{ t('public.landing.hero.sub') }}</p>
                    <p class="dkft__write">{{ t('public.home.footer.help') }}<a :href="`mailto:${LEGAL_EMAIL}`">{{ LEGAL_EMAIL }}</a></p>
                    <div class="dkft__lang" role="group" :aria-label="t('common.language')">
                        <button v-for="item in locales" :key="item.code" type="button" :lang="item.code" :class="{ on: locale === item.code }" :aria-pressed="locale === item.code" @click="setLocale(item.code)">{{ item.code === 'en' ? 'English' : item.name }}</button>
                    </div>
                </div>

                <nav class="dkft__cols" :aria-label="t('public.home.footer.all')">
                    <div>
                        <h2>{{ t('public.home.footer.product') }}</h2>
                        <a v-for="p in PARTS" :key="p.key" :href="section(p.hash)">{{ t(`public.home.footer.parts.${p.key}`) }}</a>
                        <NuxtLink to="/pricing">{{ t('public.home.nav.pricing') }}</NuxtLink>
                    </div>
                    <div>
                        <h2>{{ t('public.home.footer.samples') }}</h2>
                        <NuxtLink v-for="k in kinds" :key="k.key" :to="`/preview/${k.key}?group=${k.group}&type=${k.key}${lang}`">{{ k.label }}</NuxtLink>
                        <a class="more" :href="section('#kinds')">{{ t('public.home.footer.allKinds') }}</a>
                    </div>
                    <div class="wide">
                        <h2>{{ t('public.home.footer.guides') }}</h2>
                        <NuxtLink v-for="g in guides" :key="g.slug" :to="`/blog/${g.slug}`" :lang="g.language">{{ g.title }}</NuxtLink>
                        <NuxtLink class="more" to="/blog">{{ t('public.home.footer.allGuides') }}</NuxtLink>
                    </div>
                    <div>
                        <h2>{{ t('public.home.footer.account') }}</h2>
                        <template v-if="!auth.signedIn">
                            <NuxtLink to="/signup">{{ t('public.landing.hero.start') }}</NuxtLink>
                            <NuxtLink to="/login">{{ t('public.nav.signIn') }}</NuxtLink>
                        </template>
                        <NuxtLink v-else to="/app">{{ t('public.cta.dashboard') }}</NuxtLink>
                        <a :href="section('#faq')">{{ t('public.home.nav.faq') }}</a>
                    </div>
                </nav>
            </div>

            <div class="dkft__base">
                <span>© {{ year }} Dikho</span>
                <NuxtLink to="/privacy">{{ t('public.landing.footer.privacy') }}</NuxtLink>
                <NuxtLink to="/terms">{{ t('public.landing.footer.terms') }}</NuxtLink>
                <span class="made">{{ t('public.home.footer.made') }}</span>
            </div>
        </div>
    </footer>
</template>

<style src="~/assets/css/landing.css"></style>
<style scoped>
.dkft {
    background: #0b1030;
    color: var(--n-mute);
}
.dkft__top {
    display: grid;
    grid-template-columns: minmax(0, 340px) minmax(0, 1fr);
    gap: 48px clamp(48px, 7vw, 120px);
    padding: 60px 0 56px;
}
.dkft__logo {
    display: inline-flex;
    color: #fff;
    text-decoration: none;
    border-radius: 10px;
}
.dkft__brand p {
    margin: 20px 0 0;
    font: 400 15.5px/1.6 var(--f);
}
.dkft__write a {
    display: block;
    width: fit-content;
    margin-top: 2px;
    padding: 4px 0;
    font: 600 18px/1.4 var(--f);
    color: #fff;
    text-decoration: underline;
    text-decoration-color: var(--mari);
    text-decoration-thickness: 2px;
    text-underline-offset: 6px;
}
.dkft__lang {
    display: inline-flex;
    margin-top: 26px;
    padding: 3px;
    border-radius: 12px;
    box-shadow: inset 0 0 0 1px var(--n-line-2);
}
.dkft__lang button {
    height: 40px;
    padding: 0 15px;
    border: 0;
    border-radius: 9px;
    background: none;
    color: var(--n-mute);
    font: 500 14.5px/1 var(--f);
    cursor: pointer;
    transition: color 0.15s;
}
.dkft__lang button:hover {
    color: #fff;
}
.dkft__lang .on {
    background: rgba(255, 255, 255, 0.12);
    color: #fff;
}
.dkft__cols {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1fr) minmax(0, 1.55fr) minmax(0, 0.9fr);
    gap: 40px 36px;
}
.dkft__cols div {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 3px;
}
.dkft__cols h2 {
    margin: 0 0 8px;
    font: 600 15px/1.4 var(--f);
    color: #fff;
}
.dkft__cols a {
    padding: 6px 0;
    font: 400 15px/1.42 var(--f);
    color: var(--n-mute);
    text-decoration: none;
    text-wrap: balance;
    transition: color 0.15s;
}
.dkft__cols a:hover,
.dkft__base a:hover {
    color: #fff;
}
.dkft__cols .more {
    font-weight: 600;
    color: var(--mari);
}
.dkft a:focus-visible,
.dkft button:focus-visible {
    outline: 2px solid var(--mari);
    outline-offset: 2px;
    border-radius: 6px;
}
.dkft__base {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 4px 28px;
    padding: 18px 0 calc(22px + env(safe-area-inset-bottom));
    border-top: 1px solid var(--n-line);
    font: 400 14px/1.4 var(--f);
}
.dkft__base a {
    padding: 8px 0;
    color: var(--n-mute);
    text-decoration: none;
    transition: color 0.15s;
}
.dkft__base .made {
    margin-left: auto;
}
@media (max-width: 1239px) {
    .dkft__top {
        grid-template-columns: minmax(0, 1fr);
        padding: 44px 0 44px;
    }
    .dkft__brand p {
        max-width: 52ch;
    }
}
@media (max-width: 799px) {
    .dkft__cols {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 34px 24px;
    }
    /* the guides have long names: a row of their own */
    .dkft__cols .wide {
        grid-column: 1 / -1;
        order: 1;
    }
}
@media (max-width: 499px) {
    .dkft__base .made {
        margin: 0;
        width: 100%;
    }
}
</style>
