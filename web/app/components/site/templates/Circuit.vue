<script setup lang="ts">
// Circuit: electronics, mobile & repair (design canvas t03). Dark, blue accent, Space Grotesk + Inter.
// Reference template: the others follow the same structure (props, copy, section rules, sticky bar).
import { prettyPhone, stars, trackTap, useSiteCopy, type PublicSite } from '~/utils/site';
import type { SiteWordKey } from '~/utils/site-words';

const props = defineProps<{ site: PublicSite }>();
const s = computed(() => props.site);

/** Words that depend on the kind of business (site-words.ts): this design only styles them. */
const FROM_TYPE: Record<string, SiteWordKey> = {
    servicesTitle: 'servicesTitle',
    servicesNote: 'servicesNote',
    inTheShop: 'productsTitle',
    weSell: 'brandsTitle',
    browse: 'productsSee',
    quote: 'cta',
    quoteShort: 'ctaShort',
    stepsTitle: 'stepsTitle',
    navServices: 'servicesNav',
    navProducts: 'productsNav',
    navVisit: 'visitNav',
    visitTitle: 'visitTitle',
    whyUs: 'whyTitle',
    gallery: 'photosTitle',
    faqs: 'faqTitle',
    reviews: 'reviewsTitle',
};
const t = useSiteCopy(props.site, {
    startingPrices: { en: 'starting prices', hi: 'शुरुआती दाम', mr: 'सुरुवातीच्या किमती' },
    step: { en: 'Step {n}', hi: 'स्टेप {n}', mr: 'पायरी {n}' },
}, FROM_TYPE);

const place = computed(() => [s.value.address.area, s.value.address.city].filter(Boolean).join(', '));
const eyebrow = computed(() => [s.value.type.label, place.value].filter(Boolean).join(' · '));
const phone = computed(() => s.value.contact.phone || s.value.contact.whatsapp);
const hasContact = computed(() => !!(s.value.contact.tel_link || s.value.contact.whatsapp_link));
const year = new Date().getFullYear();
const tap = (kind: 'call' | 'whatsapp' | 'directions') => trackTap(s.value.slug, kind);
</script>

<template>
    <div class="ci">
        <header class="ci-head">
            <div class="ci-wrap ci-head__in">
                <a href="#top" class="ci-brand">
                    <img v-if="s.logo_url" :src="s.logo_url" :alt="''" class="ci-logo" width="36" height="36" />
                    <span v-else class="ci-logo ci-logo--mark" aria-hidden="true">
                        <b v-if="s.type.group !== 'electronics'">{{ s.name.trim().charAt(0).toUpperCase() }}</b>
                        <svg v-else width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="7" y="3" width="10" height="18" rx="2.5"></rect><path d="M11 17.5h2"></path></svg>
                    </span>
                    <span class="ci-brand__name">{{ s.name }}</span>
                </a>
                <span v-if="s.open_now" class="ci-status ci-desk" :class="{ closed: !s.open_now.open }"><i></i>{{ s.open_now.label }}</span>
                <nav class="ci-nav ci-desk" aria-label="Sections">
                    <a v-if="s.services.length" href="#services">{{ t('navServices') }}</a>
                    <a v-if="s.products.length" href="#products">{{ t('navProducts') }}</a>
                    <a href="#visit">{{ t('navVisit') }}</a>
                </nav>
                <a v-if="s.contact.tel_link" :href="s.contact.tel_link" class="ci-btn ci-btn--acc ci-desk" @click="tap('call')">{{ t('callNumber', { phone: prettyPhone(phone) }) }}</a>
                <details class="ci-menu ci-mob">
                    <summary :aria-label="t('openMenu')">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"></path></svg>
                    </summary>
                    <nav class="ci-menu__list">
                        <a v-if="s.services.length" href="#services">{{ t('navServices') }}</a>
                        <a v-if="s.products.length" href="#products">{{ t('navProducts') }}</a>
                        <a href="#visit">{{ t('navVisit') }}</a>
                        <a href="#enquire">{{ t('enquireTitle') }}</a>
                    </nav>
                </details>
            </div>
        </header>

        <section id="top" class="ci-hero">
            <div class="ci-wrap ci-hero__grid" :class="{ solo: !s.services.length }">
                <div class="ci-hero__copy">
                    <p class="ci-eyebrow">{{ eyebrow }}</p>
                    <h1 class="ci-h1">
                        <template v-if="s.tagline"><span class="ci-vh">{{ s.name }}: </span>{{ s.tagline }}</template>
                        <template v-else>{{ s.name }}</template>
                    </h1>
                    <p v-if="s.about" class="ci-lead">{{ s.about }}</p>
                    <div class="ci-cta">
                        <a v-if="s.contact.whatsapp_link" :href="s.contact.whatsapp_link" class="ci-btn ci-btn--acc ci-btn--lg" @click="tap('whatsapp')">
                            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4a8 8 0 0 0-6.9 12L4 20l4.1-1.1A8 8 0 1 0 12 4Z"></path></svg>
                            {{ t('quote') }}
                        </a>
                        <a v-if="s.products.length" href="#products" class="ci-btn ci-btn--line ci-btn--lg">{{ t('browse') }}</a>
                    </div>
                    <div v-if="s.offer" class="ci-offer">
                        <span class="ci-offer__tag">{{ t('offer') }}</span>
                        <span><a v-if="s.offer.url" :href="s.offer.url" style="color: inherit; text-decoration: underline; text-underline-offset: 3px"><b>{{ s.offer.title }}</b></a><b v-else>{{ s.offer.title }}</b><template v-if="s.offer.detail"> · {{ s.offer.detail }}</template></span>
                        <span v-if="s.offer.ends_on" class="ci-muted">{{ t('offerTill', { date: s.offer.ends_on }) }}</span>
                    </div>
                </div>
                <div v-if="s.services.length" id="services" class="ci-card ci-services">
                    <div class="ci-services__head">
                        <h2 class="ci-h3">{{ t('servicesTitle') }}</h2>
                        <span v-if="s.services.some((x) => x.price)" class="ci-muted ci-small">{{ t('startingPrices') }}</span>
                    </div>
                    <div v-for="row in s.services" :key="row.name" class="ci-services__row">
                        <span class="ci-services__name">
                            <span>{{ row.name }}</span>
                            <span v-if="row.detail" class="ci-muted ci-small">{{ row.detail }}</span>
                        </span>
                        <span v-if="row.price" class="ci-price">{{ row.price }}</span>
                    </div>
                    <p v-if="s.services.some((x) => x.price)" class="ci-muted ci-small ci-services__note">{{ t('servicesNote') }}</p>
                </div>
            </div>
        </section>

        <div v-if="s.brands.length" class="ci-brands">
            <div class="ci-wrap ci-brands__in">
                <span class="ci-muted ci-small">{{ t('weSell') }}</span>
                <span v-for="b in s.brands" :key="b" class="ci-brands__b">{{ b }}</span>
            </div>
        </div>

        <section v-if="s.products.length" id="products" class="ci-sec">
            <div class="ci-wrap ci-stack">
                <h2 class="ci-h2">{{ t('inTheShop') }}</h2>
                <div class="ci-products">
                    <article v-for="p in s.products" :key="p.id" class="ci-product">
                        <div class="ci-product__img">
                            <img v-if="p.image_url" :src="p.image_url" :alt="p.name" loading="lazy" />
                            <span v-else class="ci-product__ph" aria-hidden="true">{{ p.name.slice(0, 1) }}</span>
                            <span v-if="p.offer" class="ci-product__tag">{{ p.offer }}</span>
                        </div>
                        <div class="ci-product__body">
                            <span v-if="p.category" class="ci-muted ci-small">{{ p.category }}</span>
                            <h3 class="ci-product__name">{{ p.name }}</h3>
                            <p v-if="p.description" class="ci-muted ci-small">{{ p.description }}</p>
                            <span v-if="p.price" class="ci-product__price">{{ p.price }} <s v-if="p.mrp" class="ci-muted">{{ p.mrp }}</s></span>
                        </div>
                    </article>
                </div>
            </div>
        </section>

        <section v-if="s.steps.length" class="ci-sec ci-sec--alt">
            <div class="ci-wrap ci-stack">
                <h2 class="ci-h2">{{ t('stepsTitle') }}</h2>
                <ol class="ci-steps">
                    <li v-for="(st, i) in s.steps" :key="i" class="ci-step">
                        <span class="ci-step__no">{{ t('step', { n: i + 1 }) }}</span>
                        <h3 class="ci-h3">{{ st.title }}</h3>
                        <p class="ci-muted">{{ st.text }}</p>
                    </li>
                </ol>
            </div>
        </section>

        <section v-if="s.highlights.length" class="ci-sec">
            <div class="ci-wrap ci-stack">
                <h2 class="ci-h2">{{ t('whyUs') }}</h2>
                <div class="ci-grid3">
                    <div v-for="h in s.highlights" :key="h.title" class="ci-hl">
                        <h3 class="ci-h3">{{ h.title }}</h3>
                        <p class="ci-muted">{{ h.text }}</p>
                    </div>
                </div>
            </div>
        </section>

        <section v-if="s.gallery.length >= 3" class="ci-sec">
            <div class="ci-wrap ci-stack">
                <h2 class="ci-h2">{{ t('gallery') }}</h2>
                <div class="ci-gallery">
                    <figure v-for="(g, i) in s.gallery" :key="i">
                        <img :src="g.url" :alt="g.caption || s.name" loading="lazy" />
                    </figure>
                </div>
            </div>
        </section>

        <section v-if="s.reviews.length" class="ci-sec">
            <div class="ci-wrap ci-stack">
                <div class="ci-row">
                    <h2 class="ci-h2">{{ t('reviews') }}</h2>
                    <span v-if="s.rating" class="ci-muted">{{ t('reviewsOn', { value: s.rating.value, source: s.rating.source, count: s.rating.count }) }}</span>
                </div>
                <div class="ci-grid3">
                    <figure v-for="(r, i) in s.reviews" :key="i" class="ci-review">
                        <div class="ci-stars" role="img" :aria-label="`${r.rating}/5`">
                            <svg v-for="(on, k) in stars(r.rating)" :key="k" width="15" height="15" viewBox="0 0 24 24" :class="{ on }" aria-hidden="true"><path fill="currentColor" d="M12 3.5l2.6 5.4 5.9.8-4.3 4.1 1 5.8L12 16.9 6.8 19.6l1-5.8L3.5 9.7l5.9-.8z"></path></svg>
                        </div>
                        <blockquote>“{{ r.text }}”</blockquote>
                        <figcaption class="ci-muted ci-small"><b>{{ r.name }}</b> · {{ r.source }} · {{ r.when }}</figcaption>
                    </figure>
                </div>
            </div>
        </section>

        <section id="enquire" class="ci-sec ci-sec--alt">
            <div class="ci-wrap ci-enq">
                <div class="ci-stack ci-enq__copy">
                    <h2 class="ci-h2">{{ t('enquireTitle') }}</h2>
                    <p class="ci-muted">{{ t('enquireText') }}</p>
                </div>
                <SiteEnquiry :site="s" :t="t" class="ci-enq__form" />
            </div>
        </section>

        <section id="visit" class="ci-sec">
            <div class="ci-wrap ci-visit" :class="{ solo: !s.faqs.length }">
                <div class="ci-stack">
                    <h2 class="ci-h2">{{ t('visitTitle') }}</h2>
                    <div v-if="s.address.lat && s.address.lng" class="ci-map">
                        <SiteMap :lat="s.address.lat" :lng="s.address.lng" :label="`${s.name}, ${place}`" />
                    </div>
                    <div class="ci-row">
                        <span class="ci-addr">
                            <b>{{ s.address.line }}</b>
                            <span v-if="s.address.landmark" class="ci-muted">{{ t('landmark') }}: {{ s.address.landmark }}</span>
                        </span>
                        <a v-if="s.address.directions_url" :href="s.address.directions_url" class="ci-btn ci-btn--line" target="_blank" rel="noopener" @click="tap('directions')">{{ t('directions') }}</a>
                    </div>
                    <div v-if="s.hours.length" class="ci-hours">
                        <div v-for="h in s.hours" :key="h.days" class="ci-hours__row">
                            <span class="ci-muted">{{ h.days }}</span><span>{{ h.time }}</span>
                        </div>
                    </div>
                </div>
                <div v-if="s.faqs.length" class="ci-stack">
                    <h2 class="ci-h2">{{ t('faqs') }}</h2>
                    <div>
                        <details v-for="(f, i) in s.faqs" :key="i" class="ci-faq" :open="i === 0">
                            <summary>{{ f.q }}</summary>
                            <p class="ci-muted">{{ f.a }}</p>
                        </details>
                    </div>
                </div>
            </div>
        </section>

        <footer class="ci-foot">
            <div class="ci-wrap ci-foot__in">
                <div class="ci-foot__col">
                    <b class="ci-foot__name">{{ s.name }}</b>
                    <span v-if="s.address.line">{{ s.address.line }}</span>
                    <span v-if="phone">+91 {{ prettyPhone(phone) }}</span>
                </div>
                <div class="ci-foot__links">
                    <a v-if="s.socials.instagram" :href="s.socials.instagram" rel="noopener" target="_blank">Instagram</a>
                    <a v-if="s.socials.facebook" :href="s.socials.facebook" rel="noopener" target="_blank">Facebook</a>
                    <a v-if="s.socials.youtube" :href="s.socials.youtube" rel="noopener" target="_blank">YouTube</a>
                    <a v-if="s.feedback_url" :href="s.feedback_url">{{ t('rateUs') }}</a>
                    <span>{{ t('allRights', { year, name: s.name }) }}</span>
                    <a href="/" class="ci-made">{{ t('madeWith') }}</a>
                </div>
            </div>
        </footer>

        <div v-if="hasContact" class="ci-sticky ci-mob">
            <a v-if="s.contact.tel_link" :href="s.contact.tel_link" class="ci-btn ci-btn--line" @click="tap('call')">{{ t('call') }}</a>
            <a v-if="s.contact.whatsapp_link" :href="s.contact.whatsapp_link" class="ci-btn ci-btn--acc" @click="tap('whatsapp')">{{ t('quoteShort') }}</a>
        </div>
    </div>
</template>

<style scoped>
.ci {
    --bg: #0e1116;
    --bg2: #161b22;
    --fg: #e6eaf2;
    --fg2: #c8d0dc;
    --muted: #a3adbd;
    --line: #262d38;
    --line2: #343c49;
    --acc: #4f8cff;
    --acc2: #8fb4ff;
    --acc-hover: #6d9fff;
    --ph-bg: #1b2533;
    --ph-glow: #22304a;
    --head: 'Space Grotesk', 'Noto Sans Devanagari', sans-serif;
    --body: Inter, 'Noto Sans Devanagari', system-ui, sans-serif;
    --px: 56px;
    --sec: 96px;
    background: var(--bg);
    color: var(--fg);
    font: 400 16px/1.6 var(--body);
    min-height: 100vh;
    -webkit-font-smoothing: antialiased;
    /* enquiry form colours */
    --se-bg: var(--bg);
    --se-fg: var(--fg);
    --se-muted: var(--muted);
    --se-line: var(--line2);
    --se-acc: var(--acc);
    --se-acc-fg: var(--bg);
    --se-radius: 12px;
}
.ci a {
    color: inherit;
}
.ci-wrap {
    max-width: 1240px;
    margin: 0 auto;
    padding: 0 var(--px);
    box-sizing: border-box;
}
.ci-vh {
    position: absolute;
    width: 1px;
    height: 1px;
    overflow: hidden;
    clip: rect(0 0 0 0);
    white-space: nowrap;
}
.ci-muted {
    color: var(--muted);
}
.ci-small {
    font-size: 13px;
    line-height: 1.35;
}
.ci-stack {
    display: flex;
    flex-direction: column;
    gap: 24px;
}
.ci-row {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: flex-end;
    gap: 16px;
}
.ci-h1 {
    margin: 0;
    font: 700 clamp(40px, 5.6vw, 70px) / 1.02 var(--head);
    letter-spacing: -0.04em;
    text-wrap: balance;
}
.ci-h2 {
    margin: 0;
    font: 700 clamp(30px, 3.6vw, 46px) / 1.05 var(--head);
    letter-spacing: -0.03em;
}
.ci-h3 {
    margin: 0;
    font: 600 19px/1.25 var(--head);
}
.ci p {
    margin: 0;
}

/* header */
.ci-head {
    border-bottom: 1px solid var(--line);
    background: var(--bg);
    position: sticky;
    top: 0;
    z-index: 10;
}
.ci-head__in {
    display: flex;
    align-items: center;
    gap: 24px;
    padding-top: 14px;
    padding-bottom: 14px;
}
.ci-brand {
    display: flex;
    align-items: center;
    gap: 10px;
    text-decoration: none;
    min-width: 0;
}
.ci-brand__name {
    font: 700 18px/1.1 var(--head);
}
.ci-logo {
    width: 36px;
    height: 36px;
    border-radius: 10px;
    object-fit: cover;
    flex-shrink: 0;
}
.ci-logo--mark {
    background: var(--acc);
    color: var(--bg);
    display: grid;
    place-items: center;
}
.ci-status {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font: 500 13px/1 var(--body);
    color: var(--muted);
    border: 1px solid var(--line);
    border-radius: 99px;
    padding: 7px 11px;
    white-space: nowrap;
}
.ci-status i {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: #4ade80;
}
.ci-status.closed i {
    background: #f87171;
}
.ci-nav {
    display: flex;
    gap: 24px;
    margin-left: auto;
    font: 500 14.5px/1 var(--body);
}
.ci-nav a {
    color: var(--fg2);
    text-decoration: none;
}
.ci-nav a:hover {
    color: var(--fg);
}
.ci-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 9px;
    min-height: 44px;
    padding: 0 16px;
    border-radius: 10px;
    text-decoration: none;
    font: 600 14.5px/1 var(--body);
    white-space: nowrap;
}
.ci-btn--lg {
    min-height: 52px;
    padding: 0 22px;
    border-radius: 12px;
    font-size: 15.5px;
}
.ci-btn--acc {
    background: var(--acc);
    color: var(--bg) !important;
}
.ci-btn--acc:hover {
    background: var(--acc-hover);
}
.ci-btn--line {
    border: 1px solid var(--line2);
    color: var(--fg);
}
.ci-btn--line:hover {
    border-color: var(--muted);
}
.ci-menu {
    margin-left: auto;
    position: relative;
}
.ci-menu summary {
    list-style: none;
    width: 44px;
    height: 44px;
    border-radius: 10px;
    border: 1px solid var(--line);
    display: grid;
    place-items: center;
    cursor: pointer;
}
.ci-menu summary::-webkit-details-marker {
    display: none;
}
.ci-menu__list {
    position: absolute;
    right: 0;
    top: 52px;
    background: var(--bg2);
    border: 1px solid var(--line);
    border-radius: 12px;
    padding: 6px;
    display: flex;
    flex-direction: column;
    min-width: 200px;
}
.ci-menu__list a {
    padding: 12px 14px;
    border-radius: 8px;
    text-decoration: none;
}
.ci-menu__list a:hover {
    background: var(--line);
}

/* hero */
.ci-hero {
    padding: 80px 0 96px;
}
.ci-hero__grid {
    display: grid;
    grid-template-columns: minmax(0, 1.2fr) minmax(0, 1fr);
    gap: 64px;
    align-items: center;
}
.ci-hero__grid.solo {
    grid-template-columns: minmax(0, 1fr);
    max-width: 900px;
}
.ci-hero__copy {
    display: flex;
    flex-direction: column;
    gap: 22px;
}
.ci-eyebrow {
    font: 500 13px/1.3 var(--body);
    color: var(--acc2);
}
.ci-lead {
    font-size: 17px;
    color: var(--muted);
    max-width: 540px;
}
.ci-cta {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
}
.ci-offer {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px 12px;
    padding: 14px 16px;
    border: 1px solid var(--line2);
    border-radius: 12px;
    background: var(--bg2);
    font-size: 15px;
}
.ci-offer__tag {
    background: var(--acc);
    color: var(--bg);
    font: 700 11.5px/1 var(--body);
    padding: 6px 8px;
    border-radius: 6px;
    text-transform: uppercase;
    letter-spacing: 0.04em;
}
.ci-card {
    background: var(--bg2);
    border: 1px solid var(--line);
    border-radius: 20px;
    padding: 28px;
}
.ci-services {
    display: flex;
    flex-direction: column;
}
.ci-services__head {
    display: flex;
    justify-content: space-between;
    align-items: baseline;
    padding-bottom: 12px;
}
.ci-services__row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 13px 0;
    border-top: 1px solid var(--line);
}
.ci-services__name {
    display: flex;
    flex-direction: column;
    gap: 4px;
    font: 500 15.5px/1.3 var(--body);
}
.ci-price {
    font: 600 16px/1 var(--head);
    color: var(--acc2);
    white-space: nowrap;
}
.ci-services__note {
    padding-top: 10px;
}

/* brands strip */
.ci-brands {
    border-top: 1px solid var(--line);
    border-bottom: 1px solid var(--line);
}
.ci-brands__in {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 12px 32px;
    padding-top: 20px;
    padding-bottom: 20px;
}
.ci-brands__b {
    font: 600 16px/1 var(--head);
    color: var(--fg2);
}

/* sections */
.ci-sec {
    padding: var(--sec) 0;
}
.ci-sec--alt {
    background: var(--bg2);
    border-top: 1px solid var(--line);
    border-bottom: 1px solid var(--line);
}
.ci-products {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 16px;
}
.ci-product {
    background: var(--bg2);
    border: 1px solid var(--line);
    border-radius: 16px;
    overflow: hidden;
    display: flex;
    flex-direction: column;
}
.ci-product__img {
    aspect-ratio: 1;
    position: relative;
    background: var(--ph-bg);
}
.ci-product__img img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.ci-product__ph {
    position: absolute;
    inset: 0;
    display: grid;
    place-items: center;
    font: 700 64px/1 var(--head);
    color: var(--line2);
    background: radial-gradient(120% 90% at 30% 20%, var(--ph-glow) 0%, #161b22 70%);
}
.ci-product__tag {
    position: absolute;
    left: 10px;
    top: 10px;
    background: var(--bg);
    color: var(--acc2);
    border: 1px solid var(--line2);
    font: 600 11.5px/1 var(--body);
    padding: 6px 8px;
    border-radius: 8px;
}
.ci-product__body {
    padding: 14px;
    display: flex;
    flex-direction: column;
    gap: 6px;
    flex: 1;
}
.ci-product__name {
    margin: 0;
    font: 600 15.5px/1.3 var(--body);
}
.ci-product__price {
    margin-top: auto;
    padding-top: 6px;
    font: 700 17px/1 var(--head);
}
.ci-product__price s {
    font-size: 13px;
    font-weight: 500;
}
.ci-steps {
    margin: 0;
    padding: 0;
    list-style: none;
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 16px;
}
.ci-step {
    display: flex;
    flex-direction: column;
    gap: 10px;
    padding: 20px;
    border-radius: 16px;
    border: 1px solid var(--line);
    background: var(--bg);
}
.ci-step__no {
    font: 600 13px/1 var(--head);
    color: var(--acc2);
}
.ci-grid3 {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 16px;
}
.ci-hl {
    padding: 22px;
    border-radius: 16px;
    border: 1px solid var(--line);
    display: flex;
    flex-direction: column;
    gap: 8px;
}
.ci-gallery {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
    gap: 12px;
}
.ci-gallery figure {
    margin: 0;
    aspect-ratio: 4 / 3;
    border-radius: 14px;
    overflow: hidden;
    border: 1px solid var(--line);
}
.ci-gallery img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.ci-review {
    margin: 0;
    padding: 22px;
    border-radius: 16px;
    border: 1px solid var(--line);
    display: flex;
    flex-direction: column;
    gap: 14px;
}
.ci-review blockquote {
    margin: 0;
    font-size: 15.5px;
    line-height: 1.55;
    color: #d5dbe5;
}
.ci-review b {
    color: var(--fg);
    font-weight: 600;
}
.ci-stars {
    display: flex;
    gap: 3px;
    color: var(--line2);
}
.ci-stars .on {
    color: var(--acc2);
}
.ci-enq {
    display: grid;
    grid-template-columns: minmax(0, 0.8fr) minmax(0, 1.2fr);
    gap: 64px;
    align-items: start;
}
.ci-visit {
    display: grid;
    grid-template-columns: minmax(0, 1.2fr) minmax(0, 1fr);
    gap: 64px;
}
.ci-visit.solo {
    grid-template-columns: minmax(0, 1fr);
    max-width: 820px;
}
.ci-map {
    border-radius: 18px;
    overflow: hidden;
    height: 320px;
    border: 1px solid var(--line);
}
.ci-addr {
    display: flex;
    flex-direction: column;
    gap: 4px;
    font-size: 15px;
}
.ci-addr b {
    font-weight: 600;
}
.ci-hours__row {
    display: flex;
    justify-content: space-between;
    padding: 11px 0;
    border-bottom: 1px solid var(--line);
    font-size: 15px;
}
.ci-faq {
    border-bottom: 1px solid var(--line);
    padding: 16px 0;
}
.ci-faq summary {
    font: 600 16px/1.4 var(--body);
    cursor: pointer;
}
.ci-faq p {
    margin-top: 10px;
    font-size: 15px;
}

/* footer */
.ci-foot {
    border-top: 1px solid var(--line);
    padding: 36px 0 48px;
    font-size: 14px;
    color: var(--muted);
}
.ci-foot__in {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    gap: 16px 40px;
}
.ci-foot__col {
    display: flex;
    flex-direction: column;
    gap: 4px;
}
.ci-foot__name {
    font: 700 17px/1.2 var(--head);
    color: var(--fg);
}
.ci-foot__links {
    display: flex;
    flex-wrap: wrap;
    gap: 10px 18px;
    align-items: flex-end;
}
.ci-foot__links a {
    color: var(--fg2);
}
.ci-made {
    text-decoration: none;
    opacity: 0.7;
}

.ci-sticky {
    position: sticky;
    bottom: 0;
    z-index: 10;
    display: grid;
    grid-auto-flow: column;
    grid-auto-columns: minmax(0, 1fr);
    gap: 10px;
    padding: 12px 16px calc(12px + env(safe-area-inset-bottom));
    background: var(--bg);
    border-top: 1px solid var(--line);
}
.ci-sticky .ci-btn {
    min-height: 50px;
    border-radius: 12px;
    font-size: 15px;
}

.ci-mob {
    display: none;
}
/* Tablets: the section links move into the menu, so the name and the main button keep their room. */
@media (max-width: 1023px) {
    .ci {
        --px: 32px;
    }
    .ci-nav.ci-desk {
        display: none !important;
    }
    .ci-menu.ci-mob {
        display: block;
    }
}
@media (max-width: 760px) {
    .ci-btn {
        white-space: normal;
        text-align: center;
        line-height: 1.2;
    }
    .ci {
        --px: 20px;
        --sec: 64px;
    }
    .ci-desk {
        display: none !important;
    }
    .ci-mob {
        display: block;
    }
    .ci-sticky.ci-mob {
        display: grid;
    }
    .ci-hero {
        padding: 40px 0 56px;
    }
    .ci-hero__grid,
    .ci-visit,
    .ci-enq {
        grid-template-columns: minmax(0, 1fr);
        gap: 36px;
    }
    .ci-card {
        padding: 20px;
    }
    .ci-products {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }
    .ci-steps,
    .ci-grid3 {
        grid-template-columns: minmax(0, 1fr);
    }
    .ci-map {
        height: 240px;
    }
    .ci-foot {
        padding-bottom: 28px;
    }
}
</style>
