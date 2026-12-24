<script setup lang="ts">
// Website: where an owner gets the business website live and keeps it fresh. Top: live status and
// share actions (publish / unpublish, WhatsApp, copy, QR, open). Right (desktop) or behind a
// "Preview" button (phone): the site itself from the signed preview_url. Left: design picker and
// the content steps, each saved on its own (GET/PATCH site, media, products; see API.md v2).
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

function take(next: any) {
    if (!next) return;
    if (next.data) res.value = { ...(res.value ?? {}), ...next } as SiteRes;
    if (next.account) auth.set(next.account);
    version.value = Date.now();
}

// Every step saves through here: website fields to PATCH site, contact/address to PATCH shop.
async function saveSite(patch: Record<string, any>, shopPatch?: Record<string, any>): Promise<boolean> {
    try {
        if (shopPatch && Object.keys(shopPatch).length) {
            const s = await api<{ data: any }>('shop', { method: 'PATCH', body: shopPatch });
            if (s?.data && auth.account) auth.account.shop = { ...auth.account.shop, ...s.data };
        }
        if (Object.keys(patch).length) take(await api<SiteRes>('site', { method: 'PATCH', body: patch }));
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

const applying = ref<string | null>(null);
async function applyTemplate(key: string) {
    applying.value = key;
    try {
        take(await api<SiteRes>('site', { method: 'PATCH', body: { template: key } }));
        if (auth.account?.shop) auth.account.shop.site_template = key;
        toast.ok(t('website.design.applied'));
    } catch (e: any) {
        toast.error(e.message);
    }
    applying.value = null;
}

const open = ref<string | null>(null);
const toggle = (key: string) => (open.value = open.value === key ? null : key);

// What the law asks this kind of business to show and is still empty; each one opens its step.
const STEP: Record<string, string> = { fssai: 'legal', rera: 'legal', rates: 'clinic', people: 'clinic' };
const missing = computed<string[]>(() => settings.value?.rules?.missing ?? []);
function openStep(key: string) {
    open.value = key;
    nextTick(() => document.getElementById(`step-${key}`)?.scrollIntoView({ behavior: 'smooth', block: 'start' }));
}

// Phone: the preview opens over the page.
const phonePreview = ref(false);
watch(phonePreview, (on) => {
    if (import.meta.client) document.documentElement.style.overflow = on ? 'hidden' : '';
});
onBeforeUnmount(() => {
    if (import.meta.client) document.documentElement.style.overflow = '';
});
</script>

<template>
    <div class="o-page wide">
        <header class="o-head">
            <div class="grow">
                <h1 class="o-title">{{ t('website.title') }}</h1>
                <p class="o-sub">{{ t('website.sub') }}</p>
            </div>
        </header>

        <LoadState v-if="!settings" :pending="pending" :error="error" :rows="6" @retry="refresh" />

        <template v-else>
            <WebsiteStatus
                :published="published"
                :url="siteUrl"
                :shop-name="shop?.name ?? preview?.name ?? ''"
                :shop-lang="shop?.languages?.[0] ?? preview?.locale ?? 'en'"
                :views="settings.views_30d ?? null"
                :busy="busy"
                @publish="publish"
                @unpublish="unpublish"
                @preview="phonePreview = true"
            />

            <div class="wb">
                <div class="wb__edit">
                    <div class="wb__intro">
                        <h2 class="o-h2">{{ t('website.edit.heading') }}</h2>
                        <p class="o-small">{{ t('website.edit.headingSub') }}</p>
                    </div>

                    <div v-if="missing.length" class="o-banner amber wb__law">
                        <p>{{ t('website.legal.missing') }}</p>
                        <button v-for="k in missing" :key="k" type="button" class="btn bs md" @click="openStep(STEP[k]!)">{{ t(`website.legal.missing_${k}`) }}</button>
                    </div>

                    <WebsiteSection
                        :title="t('website.design.title')"
                        :sub="templateName ? t('website.design.current', { name: templateName }) : t('website.design.sub')"
                        icon="M12 3a9 9 0 1 0 0 18c1 0 1.5-.7 1.5-1.5 0-1.1-.9-1.5-.9-2.5 0-.8.7-1.5 1.5-1.5H16a5 5 0 0 0 5-5c0-4.1-4-7.5-9-7.5zM7.5 12h.01M9.5 8h.01M14.5 8h.01"
                        :open="open === 'design'"
                        :done="!!currentTemplate"
                        no-save
                        @toggle="toggle('design')"
                    >
                        <p class="o-small">{{ t('website.design.hint') }}</p>
                        <WebsiteTemplates
                            :current="currentTemplate"
                            :recommended="recommended"
                            :group="group"
                            :groups="groupList"
                            :templates="catalog?.templates ?? []"
                            :busy="applying"
                            @apply="applyTemplate"
                        />
                    </WebsiteSection>

                    <WebsiteAddress :settings="settings" :origin="origin" :open="open === 'address'" @toggle="toggle('address')" @changed="addressChanged" />
                    <WebsiteBasics :settings="settings" :shop="shop" :draft="draft" :open="open === 'basics'" :save="saveSite" @toggle="toggle('basics')" />
                    <WebsitePhotos :preview="preview" :open="open === 'photos'" @toggle="toggle('photos')" @changed="version = Date.now()" />
                    <WebsiteProducts :settings="settings" :open="open === 'products'" :save="saveSite" @toggle="toggle('products')" @changed="version = Date.now()" />
                    <WebsiteHighlights :settings="settings" :draft="draft" :open="open === 'highlights'" :save="saveSite" @toggle="toggle('highlights')" />
                    <WebsiteFaqs :settings="settings" :preview="preview" :group="group" :draft="draft" :open="open === 'faqs'" :save="saveSite" @toggle="toggle('faqs')" />
                    <WebsiteClinic v-if="settings.rules?.people" id="step-clinic" :settings="settings" :type="preview?.type?.key ?? shop?.business_type ?? ''" :open="open === 'clinic'" :save="saveSite" @toggle="toggle('clinic')" />
                    <WebsiteLegal id="step-legal" :settings="settings" :open="open === 'legal'" :save="saveSite" @toggle="toggle('legal')" />
                    <WebsiteOffer :settings="settings" :preview="preview" :published="published" :origin="origin" :open="open === 'offer'" :save="saveSite" @toggle="toggle('offer')" />
                    <WebsiteSocials :settings="settings" :open="open === 'socials'" :save="saveSite" @toggle="toggle('socials')" />
                    <WebsiteEnquiry :settings="settings" :open="open === 'enquiry'" :save="saveSite" @toggle="toggle('enquiry')" />
                </div>

                <aside class="wb__preview" :aria-label="t('website.preview.title')">
                    <div class="wb__pvhead">
                        <b class="o-h3">{{ t('website.preview.title') }}</b>
                        <button type="button" class="btn bg md" @click="version = Date.now()">{{ t('website.preview.refresh') }}</button>
                    </div>
                    <WebsitePreview :src="previewSrc" :version="version" />
                    <p class="o-small wb__pvnote">{{ published ? t('website.preview.noteLive') : t('website.preview.noteDraft') }}</p>
                </aside>
            </div>
        </template>

        <Teleport to="body">
            <div v-if="phonePreview" class="pp" role="dialog" aria-modal="true" :aria-label="t('website.preview.title')">
                <div class="pp__bar">
                    <button type="button" class="btn bs xl" @click="phonePreview = false">
                        <svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="M15 6l-6 6 6 6" /></svg>{{ t('website.preview.back') }}
                    </button>
                    <span class="o-small pp__lbl">{{ published ? t('website.preview.live') : t('website.preview.draft') }}</span>
                    <button type="button" class="btn bg ib xl" :aria-label="t('website.preview.refresh')" @click="version = Date.now()">
                        <svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 11a8 8 0 1 0-2.3 5.7M20 4v7h-7" /></svg>
                    </button>
                </div>
                <WebsitePreview class="pp__frame" :src="previewSrc" :version="version" full />
            </div>
        </Teleport>
    </div>
</template>

<style scoped>
.wb__law { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
.wb__law p { flex: 1 1 100%; }
[id^='step-'] { scroll-margin-top: 84px; }
.wb { display: grid; grid-template-columns: minmax(0, 1fr) 400px; gap: 28px; align-items: start; }
.wb__edit { display: flex; flex-direction: column; gap: 12px; min-width: 0; }
.wb__intro { display: flex; flex-direction: column; gap: 4px; padding: 6px 2px 2px; }
.wb__preview { position: sticky; top: 76px; display: flex; flex-direction: column; gap: 10px; align-items: center; }
.wb__pvhead { display: flex; align-items: center; justify-content: space-between; width: 375px; max-width: 100%; }
.wb__pvnote { text-align: center; max-width: 340px; }
.pp { position: fixed; inset: 0; z-index: 90; background: #fff; display: flex; flex-direction: column; }
.pp__bar { display: flex; align-items: center; gap: 10px; padding: 8px 10px; border-bottom: 1px solid var(--line); padding-top: calc(8px + env(safe-area-inset-top)); }
.pp__lbl { flex: 1; text-align: center; }
.pp__frame { flex: 1; min-height: 0; }
.ib.xl { width: 48px; padding: 0; }
@media (max-width: 1279px) {
    .wb { grid-template-columns: minmax(0, 1fr) 360px; gap: 20px; }
    .wb__pvhead { width: 340px; }
}
@media (max-width: 899px) {
    .wb { grid-template-columns: minmax(0, 1fr); }
    .wb__preview { display: none; }
}
</style>
