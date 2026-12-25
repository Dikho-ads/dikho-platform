<script setup lang="ts">
// Website: where an owner makes the business website their own and keeps it fresh. On a wide screen: the steps, the open step
// and the website itself, live, on a phone or a laptop. On a phone: the list of steps, then one step at a time, with the
// preview a tap away. Each step saves on its own (GET/PATCH site, media, products; see API.md v2); changes to the look show
// in the preview before they are saved.
definePageMeta({ layout: 'app', title: 'common.nav.website' });

type SiteRes = { data: any; preview: any; preview_url?: string | null };
type Catalog = { groups: { key: string; label: string; template: string; types: { key: string; template: string }[] }[]; templates: { key: string; name: string; for: string; groups?: string[] }[] };

const { t } = useI18n();
const api = useApi();
const auth = useAuth();
const toast = useToast();
const { confirm } = useConfirm();
const origin = useRequestURL().origin;

const { data: res, pending, error, refresh } = useApiData<SiteRes>('website:site', 'site');
const settings = computed(() => res.value?.data ?? null);
const preview = computed(() => res.value?.preview ?? null);
const shop = computed(() => auth.shop);

// Business-type catalog: names of the designs in the owner's language and the design made for their type.
const { data: catalog } = useAsyncData<Catalog | null>('website:catalog', () => api<Catalog>('business-types').catch(() => null), { lazy: true, server: false });
const recommended = computed<string | null>(() => {
    const groups = catalog.value?.groups ?? [];
    const type = shop.value?.business_type;
    for (const g of groups) {
        const hit = g.types.find((x) => x.key === type);
        if (hit) return hit.template ?? g.template;
    }
    return groups.find((g) => g.key === shop.value?.main_category)?.template ?? null;
});
// The owner's kind of business: designs made for it come first in the picker, and its pictures show this kind of business.
const group = computed<string | null>(() => {
    if (settings.value?.group) return settings.value.group;
    const type = shop.value?.business_type;
    return catalog.value?.groups.find((g) => g.types.some((x) => x.key === type))?.key ?? shop.value?.main_category ?? null;
});
const groupList = computed(() => (catalog.value?.groups ?? []).map((g) => ({ key: g.key, label: g.label })));
const currentTemplate = computed<string | null>(() => settings.value?.template ?? shop.value?.site_template ?? preview.value?.template ?? null);
const templateName = computed(() => {
    const key = currentTemplate.value;
    if (!key) return '';
    return catalog.value?.templates.find((x) => x.key === key)?.name ?? key.charAt(0).toUpperCase() + key.slice(1);
});

const toAbsolute = (u: string) => new URL(u, origin).toString();
const siteUrl = computed(() => {
    const u = settings.value?.url ?? shop.value?.site_url ?? (shop.value?.slug ? `/business/${shop.value.slug}` : '');
    return u ? toAbsolute(u) : '';
});
// The preview is always rendered by this Nuxt app, so keep only the path and the signed query.
const previewSrc = computed(() => {
    const raw = res.value?.preview_url ?? settings.value?.preview_url ?? null;
    if (raw) {
        const u = new URL(raw, origin);
        return u.pathname + u.search;
    }
    return settings.value?.published && siteUrl.value ? new URL(siteUrl.value).pathname : null;
});
const published = computed(() => !!(settings.value?.published ?? shop.value?.site_published));
const draft = computed(() => !!(settings.value?.ai_draft ?? settings.value?.generated ?? settings.value?.starter ?? settings.value?.draft));
const version = ref(0);

/** `quiet`: only the look changed, and the preview already shows it. */
function take(next: any, quiet = false) {
    if (!next) return;
    if (next.data) res.value = { ...(res.value ?? {}), ...next } as SiteRes;
    if (next.account) auth.set(next.account);
    if (!quiet) version.value = Date.now();
}

// Every step saves through here: website fields to PATCH site, contact/address to PATCH shop.
async function saveSite(patch: Record<string, any>, shopPatch?: Record<string, any>): Promise<boolean> {
    try {
        if (shopPatch && Object.keys(shopPatch).length) {
            const s = await api<{ data: any }>('shop', { method: 'PATCH', body: shopPatch });
            if (s?.data && auth.account) auth.account.shop = { ...auth.account.shop, ...s.data };
        }
        if (Object.keys(patch).length) take(await api<SiteRes>('site', { method: 'PATCH', body: patch }), Object.keys(patch).join() === 'custom');
        else version.value = Date.now();
        toast.ok(t('website.edit.saved'));
        return true;
    } catch (e: any) {
        const first = Object.values(e.errors ?? {})[0] as string[] | undefined;
        toast.error(first?.[0] || e.message);
        return false;
    }
}

const busy = ref(false);
async function publish() {
    const ok = await confirm({ title: t('website.status.publishTitle'), body: t('website.status.publishBody'), confirm: t('website.status.publish') });
    if (!ok) return;
    busy.value = true;
    try {
        take(await api<SiteRes>('site/publish', { method: 'POST' }));
        toast.ok(t('website.status.published'));
    } catch (e: any) {
        toast.error(e.message);
    }
    busy.value = false;
}
async function unpublish() {
    const ok = await confirm({ title: t('website.status.unpublishTitle'), body: t('website.status.unpublishBody'), confirm: t('website.status.unpublish'), danger: true });
    if (!ok) return;
    busy.value = true;
    try {
        take(await api<SiteRes>('site/unpublish', { method: 'POST' }));
        toast.ok(t('website.status.unpublished'));
    } catch (e: any) {
        toast.error(e.message);
    }
    busy.value = false;
}

function addressChanged(next: any) {
    take(next);
    if (auth.account?.shop && next?.data?.slug) auth.account.shop = { ...auth.account.shop, slug: next.data.slug, site_url: next.data.url };
}

/** Something that is not in the settings changed (photos, products): fetch them again and reload the preview. */
async function reload() {
    await refresh();
    version.value = Date.now();
}

const applying = ref<string | null>(null);
async function applyTemplate(key: string) {
    // colours and fonts of the owner's choice would cover the new design's: ask which to keep
    const own = settings.value?.custom ?? {};
    const styled = ['accent', 'dark', 'fonts', 'corners', 'mode'].some((k) => own[k]);
    const fresh = styled && (await confirm({ title: t('website.design.freshTitle'), body: t('website.design.freshBody'), confirm: t('website.design.freshYes'), cancel: t('website.design.freshNo') }));
    applying.value = key;
    try {
        take(await api<SiteRes>('site', { method: 'PATCH', body: { template: key, ...(fresh ? { custom: { accent: null, dark: null, fonts: null, corners: null, mode: null } } : {}) } }));
        if (auth.account?.shop) auth.account.shop.site_template = key;
        toast.ok(t('website.design.applied'));
    } catch (e: any) {
        toast.error(e.message);
    }
    applying.value = null;
}

/* the steps, as the menu lists them */
interface Step {
    key: string;
    title: string;
    icon: string;
}
const ICONS: Record<string, string> = {
    design: 'M4 5h16v14H4zM4 9.500h16M10 9.500V19',
    style: 'M12 3a9 9 0 1 0 0 18c1 0 1.500-.700 1.500-1.500 0-1.100-.900-1.500-.900-2.500 0-.800.700-1.500 1.500-1.500H16a5 5 0 0 0 5-5c0-4.100-4-7.500-9-7.500zM7.500 12h.01M9.500 8h.01M14.500 8h.01',
    first: 'M4 5h16v14H4zM4 15.500l4-4 4 4 3-3 5 5M8.500 9h.01',
    sections: 'M4 4.500h16V9H4zM4 11.500h16v3H4zM4 17h16v3H4z',
    basics: 'M4 9l1.400-4.500h13.200L20 9M4 9v11h16V9M4 9c0 1.500 1.200 2.600 2.700 2.600S9.300 10.500 9.300 9c0 1.500 1.200 2.600 2.700 2.600s2.700-1.100 2.700-2.600c0 1.500 1.200 2.600 2.700 2.600S20 10.500 20 9',
    photos: 'M4 7h4l1.500-2h5L16 7h4v12H4zM12 16a3.500 3.500 0 1 0 0-7 3.500 3.500 0 0 0 0 7z',
    products: 'M4 4h7l9 9-7 7-9-9zM8 8h.01',
    highlights: 'M12 3.500l2.600 5.400 5.900.8-4.300 4.100 1 5.800L12 16.900 6.800 19.600l1-5.800L3.500 9.700l5.900-.8z',
    steps: 'M10 6h10M10 12h10M10 18h10M4 5.500l1.500-1v4M4 11h2l-2 3h2',
    faqs: 'M12 21a9 9 0 1 0-8-4.900L3 21l4.900-1a9 9 0 0 0 4.100 1zM9.500 9.500a2.500 2.500 0 1 1 3.500 2.300c-.7.300-1 .8-1 1.700M12 16.500h.01',
    clinic: 'M8 3h8v4H8zM5 5h3v2h8V5h3v16H5zM12 11v6M9 14h6',
    address: 'M10 14a4 4 0 0 0 5.700 0l3-3A4 4 0 0 0 13 5.300l-1 1M14 10a4 4 0 0 0-5.700 0l-3 3a4 4 0 0 0 5.700 5.700l1-1',
    legal: 'M12 3l7 3v6c0 4.500-3 7.700-7 9-4-1.300-7-4.500-7-9V6zM9 12l2.200 2.200L15.500 10',
    offer: 'M3 10v4a1 1 0 0 0 1 1h3l6 4V5L7 9H4a1 1 0 0 0-1 1zM17 8.500a5 5 0 0 1 0 7',
    socials: 'M7 12a2.500 2.500 0 1 0-5 0 2.500 2.500 0 0 0 5 0zM22 6a2.500 2.500 0 1 0-5 0 2.500 2.500 0 0 0 5 0zM22 18a2.500 2.500 0 1 0-5 0 2.500 2.500 0 0 0 5 0zM6.700 10.800l10.600-3.700M6.700 13.200l10.600 3.700',
    enquiry: 'M3.500 6h17v12h-17zM4 6.500l8 6.500 8-6.500',
};
const menu = computed(() => {
    const step = (key: string, title = `website.${key}.title`): Step => ({ key, title: t(title), icon: ICONS[key]! });
    return [
        { key: 'look', steps: [step('design'), step('style'), step('first'), step('sections')] },
        { key: 'content', steps: [step('basics'), step('photos'), step('products'), step('highlights'), step('steps'), step('faqs'), ...(settings.value?.rules?.people ? [step('clinic', type.value === 'lawyer' ? 'website.clinic.titleLaw' : 'website.clinic.title')] : [])] },
        { key: 'more', steps: [step('address'), step('legal'), step('offer'), step('socials'), step('enquiry')] },
    ];
});
const type = computed<string>(() => preview.value?.type?.key ?? shop.value?.business_type ?? '');
const all = computed(() => menu.value.flatMap((g) => g.steps.map((x) => x.key)));

// The open step is in the address (?step=photos), so the back button of a phone goes from a step to the list. Without one a
// wide screen opens the first step and a phone shows the list (CSS).
const route = useRoute();
const router = useRouter();
const step = computed(() => (typeof route.query.step === 'string' && all.value.includes(route.query.step) ? route.query.step : null));
const open = computed(() => step.value ?? 'design');
const top = ref<HTMLElement | null>(null);
function go(key: string | null) {
    if (key === step.value) return;
    if (!key && String(window.history.state?.back ?? '').startsWith('/app/website')) return router.back();
    const narrow = window.matchMedia('(max-width: 899px)').matches;
    const { step: _, ...query } = route.query;
    router[narrow && key && !step.value ? 'push' : 'replace']({ query: key ? { ...query, step: key } : query });
}
watch(open, () =>
    nextTick(() => {
        if (window.matchMedia('(max-width: 899px)').matches) window.scrollTo({ top: 0, behavior: 'instant' });
        else if (top.value && top.value.getBoundingClientRect().top < 0) top.value.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }),
);

// What the law asks this kind of business to show and is still empty; each one opens its step.
const STEP: Record<string, string> = { fssai: 'legal', rera: 'legal', rates: 'clinic', people: 'clinic' };
const missing = computed<string[]>(() => settings.value?.rules?.missing ?? []);

/* the preview: beside the step on a wide screen, over the page everywhere */
const device = ref<'phone' | 'laptop'>('phone');
const big = ref(false);
const studio = provideWebsiteStudio(go, () => (big.value = true));
const look = computed(() => Object.assign({}, preview.value?.custom ?? {}, ...Object.values(studio.drafts)));
const trying = computed(() => ['style', 'first', 'sections'].some((k) => studio.state[k]?.dirty));
const note = computed(() => t(trying.value ? 'website.preview.noteTry' : published.value ? 'website.preview.noteLive' : 'website.preview.noteDraft'));
const shortUrl = computed(() => siteUrl.value.replace(/^https?:\/\//, ''));
const doneIn = (steps: Step[]) => steps.filter((x) => studio.state[x.key]?.done).length;
const onKey = (e: KeyboardEvent) => e.key === 'Escape' && (big.value = false);
watch(big, (on) => {
    document.documentElement.style.overflow = on ? 'hidden' : '';
    window[on ? 'addEventListener' : 'removeEventListener']('keydown', onKey as EventListener);
});
onBeforeUnmount(() => {
    document.documentElement.style.overflow = '';
    window.removeEventListener('keydown', onKey);
});

// leaving with changes that are not saved
onBeforeRouteLeave(async () => {
    if (!Object.values(studio.state).some((x) => x.dirty)) return true;
    return await confirm({ title: t('website.leave.title'), body: t('website.leave.body'), confirm: t('website.leave.yes'), cancel: t('website.leave.no'), danger: true });
});
</script>

<template>
    <div class="o-page wide wb" :class="{ inside: step }">
        <h1 class="wb__title">{{ t('website.title') }}</h1>

        <LoadState v-if="!settings" :pending="pending" :error="error" :rows="6" @retry="refresh" />

        <template v-else>
            <WebsiteStatus
                class="wb__status"
                :published="published"
                :url="siteUrl"
                :shop-name="shop?.name ?? preview?.name ?? ''"
                :shop-lang="shop?.languages?.[0] ?? preview?.locale ?? 'en'"
                :views="settings.views_30d ?? null"
                :busy="busy"
                @publish="publish"
                @unpublish="unpublish"
            />
            <div v-if="missing.length" class="o-banner amber wb__law">
                <p>{{ t('website.legal.missing') }}</p>
                <button v-for="k in missing" :key="k" type="button" class="btn bs md" @click="go(STEP[k]!)">{{ t(`website.legal.missing_${k}`) }}</button>
            </div>

            <button type="button" class="wb__peek" @click="big = true">
                <span class="wb__ico"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.500 12S6 5 12 5s9.500 7 9.500 7-3.500 7-9.500 7-9.500-7-9.500-7zM12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6z" /></svg></span>
                <span class="wb__name"><b>{{ t('website.preview.title') }}</b><small>{{ t('website.preview.both') }}</small></span>
                <svg class="wb__go" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 6l6 6-6 6" /></svg>
            </button>

            <div ref="top" class="wb__desk" :class="device">
                <nav class="wb__menu" :aria-label="t('website.title')">
                    <div v-for="g in menu" :key="g.key">
                        <h2>{{ t(`website.menu.${g.key}`) }}<span v-if="g.key === 'content'">{{ t('website.menu.done', { n: doneIn(g.steps), all: g.steps.length }) }}</span></h2>
                        <button v-for="x in g.steps" :key="x.key" type="button" :class="{ on: open === x.key }" :aria-current="open === x.key ? 'step' : undefined" @click="go(x.key)">
                            <span class="wb__ico"><svg viewBox="0 0 24 24" aria-hidden="true"><path :d="x.icon" /></svg></span>
                            <span class="wb__name"><b>{{ x.title }}</b><small>{{ studio.state[x.key]?.sub }}</small></span>
                            <i v-if="studio.state[x.key]?.dirty" class="wb__dirty">{{ t('website.edit.unsaved') }}</i>
                            <svg v-else-if="studio.state[x.key]?.done" class="wb__tick" viewBox="0 0 24 24" role="img" :aria-label="t('website.menu.ready')"><path d="M5 12.500l4.500 4.500L19 7.500" /></svg>
                            <svg class="wb__go" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 6l6 6-6 6" /></svg>
                        </button>
                    </div>
                </nav>

                <div class="wb__edit">
                    <WebsiteStep name="design">
                        <WebsiteSection :title="t('website.design.title')" :sub="templateName ? t('website.design.current', { name: templateName }) : t('website.design.sub')" :icon="ICONS.design!" :open="open === 'design'" :done="!!currentTemplate" no-save @toggle="go(null)">
                            <p class="o-small">{{ t('website.design.hint') }}</p>
                            <WebsiteTemplates :current="currentTemplate" :recommended="recommended" :group="group" :groups="groupList" :templates="catalog?.templates ?? []" :busy="applying" @apply="applyTemplate" />
                        </WebsiteSection>
                    </WebsiteStep>
                    <WebsiteStep name="style"><WebsiteStyle :settings="settings" :brand="shop?.brand?.colors ?? []" :open="open === 'style'" :save="saveSite" @toggle="go(null)" /></WebsiteStep>
                    <WebsiteStep name="first"><WebsiteFirst :settings="settings" :preview="preview" :open="open === 'first'" :save="saveSite" @toggle="go(null)" @changed="reload" /></WebsiteStep>
                    <WebsiteStep name="sections"><WebsiteSections :settings="settings" :preview="preview" :open="open === 'sections'" :save="saveSite" @toggle="go(null)" /></WebsiteStep>
                    <WebsiteStep name="basics"><WebsiteBasics :settings="settings" :shop="shop" :draft="draft" :open="open === 'basics'" :save="saveSite" @toggle="go(null)" /></WebsiteStep>
                    <WebsiteStep name="photos"><WebsitePhotos :preview="preview" :open="open === 'photos'" @toggle="go(null)" @changed="reload" /></WebsiteStep>
                    <WebsiteStep name="products"><WebsiteProducts :settings="settings" :open="open === 'products'" :save="saveSite" @toggle="go(null)" @changed="reload" /></WebsiteStep>
                    <WebsiteStep name="highlights"><WebsiteHighlights :settings="settings" :draft="draft" :open="open === 'highlights'" :save="saveSite" @toggle="go(null)" /></WebsiteStep>
                    <WebsiteStep name="steps"><WebsiteSteps :settings="settings" :draft="draft" :open="open === 'steps'" :save="saveSite" @toggle="go(null)" /></WebsiteStep>
                    <WebsiteStep name="faqs"><WebsiteFaqs :settings="settings" :preview="preview" :group="group" :draft="draft" :open="open === 'faqs'" :save="saveSite" @toggle="go(null)" /></WebsiteStep>
                    <WebsiteStep v-if="settings.rules?.people" name="clinic"><WebsiteClinic :settings="settings" :type="type" :open="open === 'clinic'" :save="saveSite" @toggle="go(null)" /></WebsiteStep>
                    <WebsiteStep name="address"><WebsiteAddress :settings="settings" :origin="origin" :open="open === 'address'" @toggle="go(null)" @changed="addressChanged" /></WebsiteStep>
                    <WebsiteStep name="legal"><WebsiteLegal :settings="settings" :type="shop?.business_type ?? null" :group="group" :open="open === 'legal'" :save="saveSite" @toggle="go(null)" /></WebsiteStep>
                    <WebsiteStep name="offer"><WebsiteOffer :settings="settings" :preview="preview" :published="published" :origin="origin" :open="open === 'offer'" :save="saveSite" @toggle="go(null)" /></WebsiteStep>
                    <WebsiteStep name="socials"><WebsiteSocials :settings="settings" :open="open === 'socials'" :save="saveSite" @toggle="go(null)" /></WebsiteStep>
                    <WebsiteStep name="enquiry"><WebsiteEnquiry :settings="settings" :open="open === 'enquiry'" :save="saveSite" @toggle="go(null)" /></WebsiteStep>
                </div>

                <aside class="wb__preview" :aria-label="t('website.preview.title')">
                    <div class="wb__pvhead">
                        <WebsiteDevices v-model="device" />
                        <button type="button" class="wb__tool" :aria-label="t('website.preview.refresh')" :title="t('website.preview.refresh')" @click="version = Date.now()"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 11a8 8 0 1 0-2.300 5.700M20 4v7h-7" /></svg></button>
                        <button type="button" class="wb__tool" :aria-label="t('website.preview.big')" :title="t('website.preview.big')" @click="big = true"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 4h6v6M20 4l-7 7M10 20H4v-6M4 20l7-7" /></svg></button>
                    </div>
                    <div class="wb__stage"><WebsitePreview v-if="!big" :src="previewSrc" :version="version" :device="device" :url="shortUrl" :custom="look" :show="studio.show.value" /></div>
                    <p class="o-small wb__pvnote">{{ note }}</p>
                </aside>
            </div>
        </template>

        <Teleport to="body">
            <div v-if="big" class="pp" role="dialog" aria-modal="true" :aria-label="t('website.preview.title')">
                <div class="pp__bar">
                    <button type="button" class="pp__back" @click="big = false"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7" /></svg><span>{{ t('website.preview.back') }}</span></button>
                    <WebsiteDevices v-model="device" />
                    <button type="button" class="wb__tool" :aria-label="t('website.preview.refresh')" @click="version = Date.now()"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 11a8 8 0 1 0-2.300 5.700M20 4v7h-7" /></svg></button>
                </div>
                <div class="pp__stage"><WebsitePreview :src="previewSrc" :version="version" :device="device" :url="shortUrl" :custom="look" :show="studio.show.value" /></div>
                <p class="o-small pp__note">{{ note }}</p>
            </div>
        </Teleport>
    </div>
</template>

<style scoped>
.o-page.wide.wb { max-width: 1560px; gap: 16px; padding-top: 20px; }
/* the bar above already says it */
.wb__title { position: absolute; width: 1px; height: 1px; overflow: hidden; clip-path: inset(50%); }
.wb__law { display: flex; flex-wrap: wrap; align-items: center; gap: 8px 10px; }
.wb__law p { margin: 0 6px 0 0; }
.wb__desk { display: grid; grid-template-columns: 226px minmax(0, 1fr) minmax(330px, 400px); align-items: start; gap: 20px; scroll-margin-top: 20px; }
.wb__desk.laptop { grid-template-columns: 226px minmax(340px, 1fr) minmax(420px, 1.35fr); }

/* the steps */
.wb__menu { position: sticky; top: 20px; display: grid; gap: 18px; max-height: calc(100vh - 40px); overflow-y: auto; padding: 14px 10px; border: 1px solid var(--line); border-radius: 18px; background: var(--card); box-shadow: var(--o-shadow); scrollbar-width: thin; }
.wb__menu h2 { display: flex; align-items: baseline; justify-content: space-between; margin: 0 10px 6px; font: 600 13px/1.3 var(--f); color: var(--ink-3); }
.wb__menu h2 span { font-weight: 500; }
.wb__menu button { display: flex; align-items: center; gap: 11px; width: 100%; min-height: 42px; padding: 0 10px; border: 0; border-radius: 11px; background: none; color: var(--ink-2); text-align: left; cursor: pointer; }
.wb__menu button:hover { background: var(--sunk); }
.wb__menu button.on { background: var(--ink); color: #fff; }
.wb__menu button:focus-visible, .wb__tool:focus-visible, .pp__back:focus-visible { outline: 2px solid var(--ink); outline-offset: 2px; }
.wb__ico { flex: none; display: grid; place-items: center; }
.wb__menu svg, .wb__peek svg { width: 20px; fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; }
.wb__name { flex: 1; min-width: 0; }
.wb__name b { display: block; font: 500 14.5px/1.3 var(--f); }
.on .wb__name b { font-weight: 600; }
.wb__name small, .wb__go { display: none; }
.wb__menu .wb__tick { flex: none; width: 17px; stroke: #16a34a; stroke-width: 2.6; }
.wb__menu .on .wb__tick { stroke: #86efac; }
.wb__dirty { flex: none; width: 9px; height: 9px; border-radius: 50%; background: #f59e0b; font-size: 0; }
.wb__edit { min-width: 0; }

/* the website beside it */
.wb__preview { position: sticky; top: 20px; display: flex; flex-direction: column; gap: 12px; height: min(calc(100vh - 190px), 900px); min-height: 460px; }
.wb__pvhead { display: flex; align-items: center; justify-content: center; gap: 6px; }
.wb__tool { display: grid; place-items: center; width: 42px; height: 42px; border: 0; border-radius: 11px; background: none; color: var(--ink-2); cursor: pointer; }
.wb__tool:hover { background: #e6eaf0; color: var(--ink); }
.wb__tool svg { width: 20px; fill: none; stroke: currentColor; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }
.wb__stage { flex: 1; min-height: 0; }
.laptop .wb__stage { flex: none; aspect-ratio: 1500 / 902; }
.wb__pvnote { text-align: center; }
.wb__peek { display: none; }

/* over the page */
.pp { position: fixed; inset: 0; z-index: 90; display: flex; flex-direction: column; background: #e9edf3; }
.pp__bar { display: grid; grid-template-columns: 1fr auto 1fr; align-items: center; gap: 8px; padding: calc(10px + env(safe-area-inset-top)) 16px 10px; background: #fff; border-bottom: 1px solid var(--line); }
.pp__bar .wb__tool { justify-self: end; }
.pp__back { justify-self: start; display: inline-flex; align-items: center; gap: 6px; height: 44px; padding: 0 12px 0 4px; border: 0; border-radius: 10px; background: none; color: var(--ink); font: 600 15px/1 var(--f); cursor: pointer; }
.pp__back svg { width: 24px; fill: none; stroke: currentColor; stroke-width: 2.2; stroke-linecap: round; stroke-linejoin: round; }
.pp__stage { flex: 1; min-height: 0; padding: 22px 28px 10px; }
.pp__note { padding: 4px 16px calc(14px + env(safe-area-inset-bottom)); text-align: center; }

@media (max-width: 1399px) {
    .wb__desk { grid-template-columns: 206px minmax(0, 1fr) minmax(290px, 340px); gap: 16px; }
    .wb__desk.laptop { grid-template-columns: 206px minmax(300px, 1fr) minmax(360px, 1.2fr); }
}
@media (max-width: 1179px) {
    .wb__desk, .wb__desk.laptop { grid-template-columns: 220px minmax(0, 1fr); }
    .wb__preview { display: none; }
}
/* a phone: the list, or one step */
@media (max-width: 899px) {
    .o-page.wide.wb { gap: 14px; }
    .wb__desk, .wb__desk.laptop { display: block; }
    .wb:not(.inside) .wb__edit, .inside .wb__menu, .inside .wb__status, .inside .wb__law, .inside .wb__peek { display: none; }
    .wb__menu { position: static; max-height: none; gap: 20px; padding: 0; border: 0; border-radius: 0; background: none; box-shadow: none; }
    .wb__menu > div { overflow: hidden; }
    .wb__menu h2 { margin: 0 2px 8px; font-size: 14px; }
    .wb__menu button, .wb__menu button.on { min-height: 66px; padding: 9px 12px 9px 14px; gap: 13px; border-radius: 0; border: 1px solid var(--line); border-top-width: 0; background: var(--card); color: var(--ink); }
    .wb__menu h2 + button, .wb__menu h2 + button.on { border-top-width: 1px; border-radius: 16px 16px 0 0; }
    .wb__menu button:last-child, .wb__menu button.on:last-child { border-radius: 0 0 16px 16px; }
    .wb__ico { width: 40px; height: 40px; border-radius: 12px; background: var(--sunk); }
    .wb__name b, .on .wb__name b { font: 600 15.5px/1.3 var(--f); }
    .wb__name small { display: block; margin-top: 2px; font: 400 13.5px/1.35 var(--f); color: var(--ink-3); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .wb__go { display: block; flex: none; color: var(--ink-4); }
    .wb__menu .on .wb__tick { stroke: #16a34a; }
    .wb__dirty { width: auto; height: auto; padding: 5px 8px; border-radius: 7px; background: var(--o-amber-bg); color: var(--o-amber); font: 600 12px/1 var(--f); }
    .wb__peek { display: flex; align-items: center; gap: 13px; width: 100%; min-height: 66px; padding: 9px 12px 9px 14px; border: 0; border-radius: 16px; background: var(--ink); color: #fff; text-align: left; cursor: pointer; }
    .wb__peek .wb__ico { background: rgba(255, 255, 255, .13); }
    .wb__peek .wb__name small, .wb__peek .wb__go { color: #cbd5e1; }
    .inside.o-page.wide.wb { padding-top: 6px; }
    .pp__bar { padding-inline: 6px; }
    .pp__back span { display: none; }
    .pp__stage { padding: 14px 12px 6px; }
}
</style>
