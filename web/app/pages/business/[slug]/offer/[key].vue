<script setup lang="ts">
// One offer of a business, on its own page: /business/{slug}/offer/{key} ("main" = the owner's banner, "c<id>" = a
// live campaign). Made to be shared on WhatsApp and Status: the offer, a WhatsApp button with the offer already in
// the message, and a short form that saves the visitor as a customer (source "offer"). Coloured like the business's
// website design; an ended offer says so and points to the website.
import { movedSlug, prettyPhone, trackTap, useSiteCopy, type PublicSite, type SiteLang } from '~/utils/site';
import { themeVars } from '~/utils/site-themes';
import { resolveDesign } from '~/utils/site-designs';

definePageMeta({ layout: false });

const route = useRoute();
const slug = computed(() => String(route.params.slug || ''));
const key = computed(() => String(route.params.key || ''));

const { data: site, error } = await useAsyncData<PublicSite>(
    () => `offer-site:${slug.value}`,
    () => (import.meta.server ? useRequestFetch() : $fetch)(`/api/public/sites/${encodeURIComponent(slug.value)}`) as Promise<PublicSite>,
);
const moved = movedSlug(error.value);
if (moved) await navigateTo({ path: `/business/${moved}/offer/${key.value}`, query: route.query }, { redirectCode: 301, replace: true });
if (error.value || !site.value) throw createError({ statusCode: 404, statusMessage: 'This business page does not exist.', fatal: true });

const s = computed(() => site.value!);
const offer = computed(() => s.value.offers?.find((o) => o.key === key.value) ?? null);

const WORDS: Record<string, Record<SiteLang, string>> = {
    offer: { en: 'Offer', hi: 'ऑफ़र', mr: 'ऑफर' },
    till: { en: 'Till {date}', hi: '{date} तक', mr: '{date} पर्यंत' },
    claim: { en: 'Get this offer on WhatsApp', hi: 'यह ऑफ़र WhatsApp पर लें', mr: 'ही ऑफर WhatsApp वर घ्या' },
    claimText: { en: 'Hello {name}, I saw your offer: {offer}. Is it still on?', hi: 'नमस्ते {name}, मैंने आपका ऑफ़र देखा: {offer}। क्या यह अभी चालू है?', mr: 'नमस्कार {name}, मी तुमची ऑफर पाहिली: {offer}. ती अजून चालू आहे का?' },
    callNow: { en: 'Call {phone}', hi: 'कॉल करें {phone}', mr: 'कॉल करा {phone}' },
    formTitle: { en: 'Or leave your number', hi: 'या अपना नंबर दें', mr: 'किंवा तुमचा नंबर द्या' },
    formText: { en: 'We will call or WhatsApp you about this offer.', hi: 'हम इस ऑफ़र के बारे में कॉल या WhatsApp करेंगे।', mr: 'आम्ही या ऑफरबद्दल कॉल किंवा WhatsApp करू.' },
    seeSite: { en: 'See everything at {name}', hi: '{name} में और क्या है, देखें', mr: '{name} मध्ये आणखी काय आहे ते पाहा' },
    ended: { en: 'This offer has ended', hi: 'यह ऑफ़र खत्म हो गया है', mr: 'ही ऑफर संपली आहे' },
    endedText: { en: 'See what {name} has today.', hi: 'देखें आज {name} में क्या है।', mr: 'आज {name} मध्ये काय आहे ते पाहा.' },
    openSite: { en: 'Open the website', hi: 'वेबसाइट खोलें', mr: 'वेबसाइट उघडा' },
    directions: { en: 'Directions', hi: 'रास्ता', mr: 'रस्ता' },
};
const t = useSiteCopy(site.value, WORDS);

const theme = computed(() => resolveDesign(s.value.template, s.value.custom).theme);
const phone = computed(() => s.value.contact.phone || s.value.contact.whatsapp);
const claimLink = computed(() => {
    const base = s.value.contact.whatsapp_link;
    if (!base || !offer.value) return base;
    try {
        const url = new URL(base);
        url.searchParams.set('text', t('claimText', { name: s.value.name, offer: offer.value.title }));
        return url.toString();
    } catch {
        return base;
    }
});
const tap = (kind: 'call' | 'whatsapp' | 'directions') => trackTap(s.value.slug, kind);
/** The numbers the law wants on every promotion: FSSAI for food, RERA for property, and a financial adviser's. */
const numbers = computed(() => {
    const l = s.value.legal;
    if (!l) return [];
    const f = l.finance ?? {};
    return [
        l.fssai ? `${t(l.fssai.startsWith('2') ? 'fssaiReg' : 'fssaiLic')} ${l.fssai}` : null,
        ...l.rera.map((r) => `${t('reraNo')} ${r.number}${r.name ? ` (${r.name})` : ''}`),
        l.rera.length && l.rera_site ? new URL(l.rera_site).host : null,
        f.sebi ? `${t('sebiNo')} ${f.sebi}` : null,
        f.irdai ? `${t('irdaiNo')} ${f.irdai}` : null,
        f.amfi ? `${t('amfiNo')} ${f.amfi}` : null,
    ].filter((x): x is string => !!x);
});
const siteUrl = computed(() => `/business/${s.value.slug}`);
const image = computed(() => offer.value?.image_url || s.value.cover_url || null);

useHead(() => {
    const o = offer.value;
    const title = o ? `${o.title} · ${s.value.name}` : `${t('ended')} · ${s.value.name}`;
    const description = o ? [o.detail, o.ends_on ? t('till', { date: o.ends_on }) : null, s.value.address.city].filter(Boolean).join(' · ') : s.value.seo.description;
    const abs = (u: string | null) => (u ? (u.startsWith('http') ? u : `${new URL(s.value.seo.canonical).origin}${u}`) : null);
    const og = abs(image.value) ?? s.value.seo.image;
    return {
        title,
        titleTemplate: '%s',
        htmlAttrs: { lang: s.value.locale === 'en' ? 'en-IN' : `${s.value.locale}-IN` },
        link: [
            { rel: 'canonical', href: `${new URL(s.value.seo.canonical).origin}${siteUrl.value}/offer/${key.value}` },
            { rel: 'stylesheet', href: resolveDesign(s.value.template, s.value.custom).fontHref },
            ...(s.value.logo_url ? [{ rel: 'icon', href: s.value.logo_url }] : []),
        ],
        meta: [
            { name: 'description', content: description },
            { property: 'og:type', content: 'website' },
            { property: 'og:title', content: title },
            { property: 'og:description', content: description },
            ...(og ? [{ property: 'og:image', content: og }] : []),
            { name: 'theme-color', content: theme.value.head },
            ...(o ? [] : [{ name: 'robots', content: 'noindex' }]),
        ],
        style: [{ innerHTML: 'html,body{margin:0;padding:0}' }],
    };
});
</script>

<template>
    <div class="of" :class="{ caps: theme.caps }" :style="themeVars(theme)">
        <header class="of-head">
            <a :href="siteUrl" class="of-brand">
                <img v-if="s.logo_url" :src="s.logo_url" alt="" width="40" height="40" class="of-logo" />
                <span v-else class="of-logo of-logo--mark" aria-hidden="true">{{ s.name.trim().charAt(0).toUpperCase() }}</span>
                <span class="of-brand__txt">
                    <b>{{ s.name }}</b>
                    <span>{{ [s.type.label, s.address.city].filter(Boolean).join(' · ') }}</span>
                </span>
            </a>
        </header>

        <main class="of-main">
            <template v-if="offer">
                <section class="of-card">
                    <div class="of-tags">
                        <span class="of-tag">{{ t('offer') }}</span>
                        <span v-if="offer.ends_on" class="of-till">{{ t('till', { date: offer.ends_on }) }}</span>
                    </div>
                    <h1 class="of-title">{{ offer.title }}</h1>
                    <p v-if="offer.detail" class="of-detail">{{ offer.detail }}</p>
                    <img v-if="image" :src="image" :alt="offer.title" class="of-img" />
                    <div class="of-actions">
                        <a v-if="claimLink" :href="claimLink" class="of-btn of-btn--acc" @click="tap('whatsapp')">{{ t('claim') }}</a>
                        <a v-if="s.contact.tel_link" :href="s.contact.tel_link" class="of-btn of-btn--line" @click="tap('call')">{{ t('callNow', { phone: prettyPhone(phone) }) }}</a>
                    </div>
                </section>

                <section class="of-form">
                    <h2 class="of-h2">{{ t('formTitle') }}</h2>
                    <p class="of-muted">{{ t('formText') }}</p>
                    <SiteEnquiry :site="s" :t="t" source="offer" :prefill="offer.title" compact />
                </section>
            </template>

            <section v-else class="of-card of-card--ended">
                <h1 class="of-title">{{ t('ended') }}</h1>
                <p class="of-detail">{{ t('endedText', { name: s.name }) }}</p>
                <div class="of-actions">
                    <a :href="siteUrl" class="of-btn of-btn--acc">{{ t('openSite') }}</a>
                </div>
            </section>

            <footer class="of-foot">
                <a :href="siteUrl" class="of-link">{{ t('seeSite', { name: s.name }) }} →</a>
                <p v-if="s.address.line" class="of-muted">
                    {{ s.address.line }}
                    <template v-if="s.address.directions_url"> · <a :href="s.address.directions_url" target="_blank" rel="noopener" @click="tap('directions')">{{ t('directions') }}</a></template>
                </p>
                <p v-if="numbers.length" class="of-muted"><span v-for="(n, i) in numbers" :key="i" class="of-law">{{ n }}</span></p>
                <a href="/" class="of-made">{{ t('madeWith') }}</a>
            </footer>
        </main>
    </div>
</template>

<style scoped>
.of-law {
    display: block;
}
.of { min-height: 100vh; background: var(--t-bg); color: var(--t-ink); font: 400 16px/1.5 var(--t-body); }
.of-head { background: var(--t-head); color: var(--t-on-head); }
.of-brand { display: flex; align-items: center; gap: 12px; max-width: 640px; margin: 0 auto; padding: 14px 20px; color: inherit; text-decoration: none; }
.of-logo { width: 40px; height: 40px; border-radius: min(var(--t-radius), 10px); object-fit: cover; background: #fff; }
.of-logo--mark { display: grid; place-items: center; background: var(--t-on-head); color: var(--t-head); font: 700 20px/1 var(--t-display); }
.of-brand__txt { display: flex; flex-direction: column; min-width: 0; }
.of-brand__txt b { font: 700 16px/1.25 var(--t-display); }
.of.caps .of-brand__txt b { text-transform: uppercase; }
.of-brand__txt span { font-size: 13px; opacity: 0.75; }
.of-main { max-width: 640px; margin: 0 auto; padding: 20px 20px 40px; display: flex; flex-direction: column; gap: 20px; }
.of-card { background: var(--t-surface); border: 1px solid var(--t-line); border-radius: var(--t-radius); padding: 24px 22px; display: flex; flex-direction: column; gap: 14px; }
.of-tags { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
.of-tag { background: var(--t-acc); color: var(--t-on-acc); font-weight: 700; font-size: 13px; padding: 4px 10px; border-radius: 999px; }
.of-till { font-size: 14px; font-weight: 600; color: var(--t-muted); }
.of-title { margin: 0; font: 700 clamp(30px, 8vw, 44px) / 1.08 var(--t-display); letter-spacing: -0.01em; overflow-wrap: break-word; }
.of.caps .of-title { text-transform: uppercase; letter-spacing: 0.01em; }
.of-detail { margin: 0; font-size: 18px; color: var(--t-muted); }
.of-img { width: 100%; border-radius: min(var(--t-radius), 14px); aspect-ratio: 1; object-fit: cover; }
.of-actions { display: flex; flex-direction: column; gap: 10px; margin-top: 4px; }
.of-btn { display: flex; align-items: center; justify-content: center; min-height: 52px; padding: 0 18px; border-radius: min(var(--t-radius), 14px); font: 700 16px/1.2 var(--t-display); text-decoration: none; text-align: center; }
.of.caps .of-btn { text-transform: uppercase; letter-spacing: 0.03em; }
.of-btn--acc { background: var(--t-acc); color: var(--t-on-acc); }
.of-btn--line { border: 1.5px solid var(--t-ink); color: var(--t-ink); }
.of-btn:focus-visible, .of-link:focus-visible, .of-brand:focus-visible { outline: 3px solid var(--t-acc); outline-offset: 2px; }
.of-form { background: var(--t-surface); border: 1px solid var(--t-line); border-radius: var(--t-radius); padding: 22px; display: flex; flex-direction: column; gap: 8px; --se-acc: var(--t-acc); --se-acc-fg: var(--t-on-acc); --se-radius: min(var(--t-radius), 12px); --se-bg: var(--t-surface); --se-fg: var(--t-ink); --se-line: var(--t-line); --se-muted: var(--t-ink); --se-font: var(--t-body); }
.of-h2 { margin: 0; font: 700 22px/1.2 var(--t-display); }
.of.caps .of-h2 { text-transform: uppercase; }
.of-muted { margin: 0; color: var(--t-muted); font-size: 15px; }
.of-foot { display: flex; flex-direction: column; gap: 8px; align-items: flex-start; }
.of-link { color: var(--t-ink); font-weight: 700; }
.of-foot a { color: inherit; }
.of-made { font-size: 13px; color: var(--t-muted); }
</style>
