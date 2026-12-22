<script setup lang="ts">
// Garage: automotive & repair (design canvas t10). Charcoal with a hazard-yellow accent, Saira Condensed + Saira.
import { prettyPhone, stars, trackTap, useSiteCopy, type PublicSite } from '~/utils/site';
import type { SiteWordKey } from '~/utils/site-words';

const props = defineProps<{ site: PublicSite }>();
const s = computed(() => props.site);

/** Words that depend on the kind of business (site-words.ts): this design only styles them. */
const FROM_TYPE: Record<string, SiteWordKey> = {
    navServices: 'servicesNav',
    navVisit: 'visitNav',
    book: 'cta',
    bookShort: 'ctaShort',
    seeRates: 'servicesSee',
    servicesTitle: 'servicesTitle',
    servicesNote: 'servicesNote',
    productsTitle: 'productsTitle',
    stepsTitle: 'stepsTitle',
    photosTitle: 'photosTitle',
    visitTitle: 'visitTitle',
    faqTitle: 'faqTitle',
    whyUs: 'whyTitle',
    reviews: 'reviewsTitle',
};
const t = useSiteCopy(props.site, {
    navReviews: { en: 'Reviews', hi: 'रिव्यू', mr: 'रिव्ह्यू' },
    today: { en: 'Today', hi: 'आज', mr: 'आज' },
    rating: { en: 'Rating', hi: 'रेटिंग', mr: 'रेटिंग' },
    ratingValue: { en: '{value} ★ · {count} {source} reviews', hi: '{value} ★ · {source} पर {count} रिव्यू', mr: '{value} ★ · {source} वर {count} रिव्ह्यू' },
    sinceLabel: { en: 'Working since', hi: 'कब से', mr: 'कधीपासून' },
    sinceValue: { en: '{year} · {n} years', hi: '{year} से · {n} साल', mr: '{year} पासून · {n} वर्षे' },
    helpTitle: { en: 'Talk to us now', hi: 'अभी बात करें', mr: 'आत्ता बोला' },
    helpText: { en: 'Call {phone} for a quick price', hi: 'जल्दी दाम जानने के लिए {phone} पर कॉल करें', mr: 'लगेच दर जाणून घ्यायला {phone} वर कॉल करा' },
}, FROM_TYPE);

const place = computed(() => [s.value.address.area, s.value.address.city].filter(Boolean).join(', '));
const sub = computed(() => [s.value.type.label, s.value.address.city].filter(Boolean).join(' · '));
const phone = computed(() => s.value.contact.phone || s.value.contact.whatsapp);
const hasContact = computed(() => !!(s.value.contact.tel_link || s.value.contact.whatsapp_link));
const hasPanel = computed(() => !!(s.value.open_now || s.value.rating || s.value.since_year));
const hasSide = computed(() => !!(s.value.cover_url || hasPanel.value || s.value.contact.tel_link));
const pad = (i: number) => String(i + 1).padStart(2, '0');
const year = new Date().getFullYear();
const tap = (kind: 'call' | 'whatsapp' | 'directions') => trackTap(s.value.slug, kind);
</script>

<template>
    <div class="ga">
        <div class="ga-hazard" aria-hidden="true"></div>
        <header class="ga-head">
            <div class="ga-wrap ga-head__in">
                <a href="#top" class="ga-brand">
                    <img v-if="s.logo_url" :src="s.logo_url" alt="" class="ga-logo" width="42" height="42" />
                    <span v-else class="ga-logo ga-logo--mark" aria-hidden="true">
                        <b v-if="s.type.group !== 'auto'">{{ s.name.trim().charAt(0).toUpperCase() }}</b>
                        <svg v-else width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.5 5.5a4 4 0 0 0-5 5L4 16l4 4 5.5-5.5a4 4 0 0 0 5-5l-2.5 2.5-2.5-.5-.5-2.5z"></path></svg>
                    </span>
                    <span class="ga-brand__txt">
                        <span class="ga-brand__name">{{ s.name }}</span>
                        <span class="ga-brand__sub">{{ sub }}</span>
                    </span>
                </a>
                <nav class="ga-nav ga-desk" aria-label="Sections">
                    <a v-if="s.services.length" href="#services">{{ t('navServices') }}</a>
                    <a v-if="s.reviews.length" href="#reviews">{{ t('navReviews') }}</a>
                    <a href="#visit">{{ t('navVisit') }}</a>
                </nav>
                <a v-if="s.contact.tel_link" :href="s.contact.tel_link" class="ga-btn ga-btn--acc ga-desk" @click="tap('call')">{{ t('callNumber', { phone: prettyPhone(phone) }) }}</a>
                <details class="ga-menu ga-mob">
                    <summary :aria-label="t('openMenu')">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"></path></svg>
                    </summary>
                    <nav class="ga-menu__list">
                        <a v-if="s.services.length" href="#services">{{ t('navServices') }}</a>
                        <a v-if="s.reviews.length" href="#reviews">{{ t('navReviews') }}</a>
                        <a href="#visit">{{ t('navVisit') }}</a>
                        <a href="#enquire">{{ t('enquireTitle') }}</a>
                    </nav>
                </details>
            </div>
        </header>

        <section id="top" class="ga-hero">
            <div class="ga-wrap ga-hero__grid" :class="{ solo: !hasSide }">
                <div class="ga-hero__copy">
                    <h1 class="ga-h1">
                        <template v-if="s.tagline"><span class="ga-vh">{{ s.name }}: </span>{{ s.tagline }}</template>
                        <template v-else>{{ s.name }}</template>
                    </h1>
                    <p v-if="s.about" class="ga-lead">{{ s.about }}</p>
                    <div class="ga-cta">
                        <a v-if="s.contact.whatsapp_link" :href="s.contact.whatsapp_link" class="ga-btn ga-btn--acc ga-btn--lg" @click="tap('whatsapp')">
                            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4a8 8 0 0 0-6.9 12L4 20l4.1-1.1A8 8 0 1 0 12 4Z"></path></svg>
                            {{ t('book') }}
                        </a>
                        <a v-if="s.services.length" href="#services" class="ga-btn ga-btn--line ga-btn--lg">{{ t('seeRates') }}</a>
                    </div>
                    <div v-if="s.brands.length" class="ga-tags">
                        <span v-for="b in s.brands" :key="b">{{ b }}</span>
                    </div>
                    <div v-if="s.offer" class="ga-offer">
                        <span class="ga-offer__tag">{{ t('offer') }}</span>
                        <span><a v-if="s.offer.url" :href="s.offer.url" style="color: inherit; text-decoration: underline; text-underline-offset: 3px"><b>{{ s.offer.title }}</b></a><b v-else>{{ s.offer.title }}</b><template v-if="s.offer.detail"> · {{ s.offer.detail }}</template></span>
                        <span v-if="s.offer.ends_on" class="ga-muted">{{ t('offerTill', { date: s.offer.ends_on }) }}</span>
                    </div>
                </div>
                <div v-if="hasSide" class="ga-hero__side">
                    <img v-if="s.cover_url" :src="s.cover_url" :alt="s.name" class="ga-hero__img" />
                    <dl v-if="hasPanel" class="ga-panel">
                        <div v-if="s.open_now">
                            <dt>{{ t('today') }}</dt>
                            <dd><i :class="{ closed: !s.open_now.open }"></i>{{ s.open_now.label }}</dd>
                        </div>
                        <div v-if="s.rating">
                            <dt>{{ t('rating') }}</dt>
                            <dd>{{ t('ratingValue', { value: s.rating.value, count: s.rating.count, source: s.rating.source }) }}</dd>
                        </div>
                        <div v-if="s.since_year">
                            <dt>{{ t('sinceLabel') }}</dt>
                            <dd>{{ s.years ? t('sinceValue', { year: s.since_year, n: s.years }) : s.since_year }}</dd>
                        </div>
                    </dl>
                    <a v-if="s.contact.tel_link" :href="s.contact.tel_link" class="ga-help" @click="tap('call')">
                        <span class="ga-help__txt">
                            <b>{{ t('helpTitle') }}</b>
                            <span>{{ t('helpText', { phone: prettyPhone(phone) }) }}</span>
                        </span>
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"></path></svg>
                    </a>
                </div>
            </div>
        </section>

        <section v-if="s.services.length" id="services" class="ga-sec ga-sec--light">
            <div class="ga-wrap ga-stack">
                <div class="ga-row">
                    <h2 class="ga-h2">{{ t('servicesTitle') }}</h2>
                    <span v-if="s.services.some((x) => x.price)" class="ga-note">{{ t('servicesNote') }}</span>
                </div>
                <div class="ga-rates">
                    <div v-for="row in s.services" :key="row.name" class="ga-rate">
                        <span class="ga-rate__name">{{ row.name }}</span>
                        <span v-if="row.price" class="ga-rate__price">{{ row.price }}</span>
                        <span v-if="row.detail" class="ga-rate__detail">{{ row.detail }}</span>
                    </div>
                </div>
            </div>
        </section>

        <section v-if="s.products.length" id="products" class="ga-sec">
            <div class="ga-wrap ga-stack">
                <h2 class="ga-h2">{{ t('productsTitle') }}</h2>
                <div class="ga-products">
                    <article v-for="p in s.products" :key="p.id" class="ga-product">
                        <div class="ga-product__img">
                            <img v-if="p.image_url" :src="p.image_url" :alt="p.name" loading="lazy" />
                            <span v-else class="ga-product__ph" aria-hidden="true">{{ p.name.slice(0, 1) }}</span>
                            <span v-if="p.offer" class="ga-product__tag">{{ p.offer }}</span>
                        </div>
                        <div class="ga-product__body">
                            <span v-if="p.category" class="ga-product__cat">{{ p.category }}</span>
                            <h3 class="ga-product__name">{{ p.name }}</h3>
                            <p v-if="p.description" class="ga-muted ga-small">{{ p.description }}</p>
                            <span v-if="p.price" class="ga-product__price">{{ p.price }} <s v-if="p.mrp" class="ga-muted">{{ p.mrp }}</s></span>
                        </div>
                    </article>
                </div>
            </div>
        </section>

        <section v-if="s.highlights.length" class="ga-sec" :class="{ 'ga-sec--tight': s.products.length }">
            <div class="ga-wrap">
                <h2 class="ga-vh">{{ t('whyUs') }}</h2>
                <div class="ga-why">
                    <div v-for="(h, i) in s.highlights" :key="h.title" class="ga-why__item">
                        <span class="ga-why__no">{{ pad(i) }}</span>
                        <h3 class="ga-h3">{{ h.title }}</h3>
                        <p class="ga-muted">{{ h.text }}</p>
                    </div>
                </div>
            </div>
        </section>

        <section v-if="s.steps.length" class="ga-sec ga-sec--alt">
            <div class="ga-wrap ga-stack">
                <h2 class="ga-h2">{{ t('stepsTitle') }}</h2>
                <ol class="ga-steps">
                    <li v-for="(st, i) in s.steps" :key="i" class="ga-step">
                        <span class="ga-step__no">{{ i + 1 }}</span>
                        <span class="ga-step__txt">
                            <h3 class="ga-h3">{{ st.title }}</h3>
                            <p class="ga-muted">{{ st.text }}</p>
                        </span>
                    </li>
                </ol>
            </div>
        </section>

        <section v-if="s.gallery.length >= 3" class="ga-sec">
            <div class="ga-wrap ga-stack">
                <h2 class="ga-h2">{{ t('photosTitle') }}</h2>
                <div class="ga-gallery">
                    <figure v-for="(g, i) in s.gallery" :key="i">
                        <img :src="g.url" :alt="g.caption || s.name" loading="lazy" />
                        <figcaption v-if="g.caption">{{ g.caption }}</figcaption>
                    </figure>
                </div>
            </div>
        </section>

        <section v-if="s.reviews.length" id="reviews" class="ga-sec ga-sec--alt">
            <div class="ga-wrap ga-stack">
                <div class="ga-row">
                    <h2 class="ga-h2">{{ t('reviews') }}</h2>
                    <span v-if="s.rating" class="ga-muted">{{ t('reviewsOn', { value: s.rating.value, source: s.rating.source, count: s.rating.count }) }}</span>
                </div>
                <div class="ga-grid3">
                    <figure v-for="(r, i) in s.reviews" :key="i" class="ga-review">
                        <div class="ga-stars" role="img" :aria-label="`${r.rating}/5`">
                            <svg v-for="(on, k) in stars(r.rating)" :key="k" width="15" height="15" viewBox="0 0 24 24" :class="{ on }" aria-hidden="true"><path fill="currentColor" d="M12 3.5l2.6 5.4 5.9.8-4.3 4.1 1 5.8L12 16.9 6.8 19.6l1-5.8L3.5 9.7l5.9-.8z"></path></svg>
                        </div>
                        <blockquote>“{{ r.text }}”</blockquote>
                        <figcaption class="ga-muted ga-small"><b>{{ r.name }}</b> · {{ r.source }} · {{ r.when }}</figcaption>
                    </figure>
                </div>
            </div>
        </section>

        <section id="enquire" class="ga-sec ga-sec--light">
            <div class="ga-wrap ga-enq">
                <div class="ga-stack ga-enq__copy">
                    <h2 class="ga-h2">{{ t('enquireTitle') }}</h2>
                    <p class="ga-note">{{ t('enquireText') }}</p>
                </div>
                <SiteEnquiry :site="s" :t="t" class="ga-enq__form" />
            </div>
        </section>

        <section id="visit" class="ga-sec">
            <div class="ga-wrap ga-visit" :class="{ solo: !s.faqs.length }">
                <div class="ga-stack ga-stack--sm">
                    <h2 class="ga-h2">{{ t('visitTitle') }}</h2>
                    <div v-if="s.address.lat && s.address.lng" class="ga-map">
                        <SiteMap :lat="s.address.lat" :lng="s.address.lng" :label="`${s.name}, ${place}`" />
                    </div>
                    <div class="ga-row ga-row--center">
                        <span class="ga-addr">
                            <b>{{ s.address.line }}</b>
                            <span v-if="s.address.landmark" class="ga-muted">{{ t('landmark') }}: {{ s.address.landmark }}</span>
                        </span>
                        <a v-if="s.address.directions_url" :href="s.address.directions_url" class="ga-btn ga-btn--acc" target="_blank" rel="noopener" @click="tap('directions')">{{ t('directions') }}</a>
                    </div>
                    <div v-if="s.hours.length">
                        <div v-for="h in s.hours" :key="h.days" class="ga-hours__row">
                            <span class="ga-muted">{{ h.days }}</span><span>{{ h.time }}</span>
                        </div>
                    </div>
                </div>
                <div v-if="s.faqs.length" class="ga-stack ga-stack--sm">
                    <h2 class="ga-h2">{{ t('faqTitle') }}</h2>
                    <div>
                        <details v-for="(f, i) in s.faqs" :key="i" class="ga-faq" :open="i === 0">
                            <summary>{{ f.q }}</summary>
                            <p class="ga-muted">{{ f.a }}</p>
                        </details>
                    </div>
                </div>
            </div>
        </section>

        <footer class="ga-foot">
            <div class="ga-wrap ga-foot__in">
                <span>
                    <b class="ga-foot__name">{{ s.name }}</b>
                    <template v-if="s.address.line"> · {{ s.address.line }}</template>
                    <template v-if="phone"> · +91 {{ prettyPhone(phone) }}</template>
                </span>
                <span class="ga-foot__links">
                    <a v-if="s.socials.instagram" :href="s.socials.instagram" rel="noopener" target="_blank">Instagram</a>
                    <a v-if="s.socials.facebook" :href="s.socials.facebook" rel="noopener" target="_blank">Facebook</a>
                    <a v-if="s.socials.youtube" :href="s.socials.youtube" rel="noopener" target="_blank">YouTube</a>
                    <a v-if="s.feedback_url" :href="s.feedback_url">{{ t('rateUs') }}</a>
                    <span>{{ t('allRights', { year, name: s.name }) }}</span>
                    <a href="/" class="ga-made">{{ t('madeWith') }}</a>
                </span>
            </div>
        </footer>

        <div v-if="hasContact" class="ga-sticky ga-mob">
            <a v-if="s.contact.tel_link" :href="s.contact.tel_link" @click="tap('call')">{{ t('call') }}</a>
            <a v-if="s.contact.whatsapp_link" :href="s.contact.whatsapp_link" class="acc" @click="tap('whatsapp')">{{ t('bookShort') }}</a>
        </div>
    </div>
</template>

<style scoped>
.ga {
    --bg: #161616;
    --bg2: #1f1f1f;
    --fg: #f2f2f2;
    --fg2: #e0e0e0;
    --muted: #b3b3b3;
    --body: #c7c7c7;
    --line: #2e2e2e;
    --line2: #3a3a3a;
    --acc: #ffc400;
    --acc-hover: #ffd23f;
    --body: Saira, 'Noto Sans Devanagari', system-ui, sans-serif;
    --px: 56px;
    --sec: 96px;
    --cond: 'Saira Condensed', 'Noto Sans Devanagari', sans-serif;
    background: var(--bg);
    color: var(--fg);
    font: 400 16px/1.6 var(--body);
    min-height: 100vh;
    -webkit-font-smoothing: antialiased;
    --se-bg: #ffffff;
    --se-fg: #161616;
    --se-muted: #4d4d4d;
    --se-line: #c9c9c9;
    --se-acc: #161616;
    --se-acc-fg: var(--acc);
    --se-radius: 0px;
}
.ga a {
    color: inherit;
}
.ga p {
    margin: 0;
}
.ga-wrap {
    max-width: 1240px;
    margin: 0 auto;
    padding: 0 var(--px);
    box-sizing: border-box;
}
.ga-vh {
    position: absolute;
    width: 1px;
    height: 1px;
    overflow: hidden;
    clip: rect(0 0 0 0);
    white-space: nowrap;
}
.ga-muted {
    color: var(--muted);
}
.ga-small {
    font-size: 13.5px;
    line-height: 1.4;
}
.ga-stack {
    display: flex;
    flex-direction: column;
    gap: 32px;
}
.ga-stack--sm {
    gap: 18px;
}
.ga-row {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: flex-end;
    gap: 12px 16px;
}
.ga-row--center {
    align-items: center;
}
.ga-h1 {
    margin: 0;
    font: 800 clamp(48px, 6.6vw, 96px) / 0.92 var(--cond);
    text-transform: uppercase;
    letter-spacing: -0.005em;
    text-wrap: balance;
}
.ga-h2 {
    margin: 0;
    font: 800 clamp(38px, 4.2vw, 58px) / 0.98 var(--cond);
    text-transform: uppercase;
}
.ga-h3 {
    margin: 0;
    font: 700 21px/1.15 var(--cond);
    text-transform: uppercase;
}

.ga-hazard {
    height: 8px;
    background: repeating-linear-gradient(135deg, var(--acc) 0 14px, var(--bg) 14px 28px);
}
.ga-head {
    border-bottom: 1px solid var(--line);
    background: var(--bg);
    position: sticky;
    top: 0;
    z-index: 10;
}
.ga-head__in {
    display: flex;
    align-items: center;
    gap: 24px;
    padding-top: 14px;
    padding-bottom: 14px;
}
.ga-brand {
    display: flex;
    align-items: center;
    gap: 12px;
    text-decoration: none;
    min-width: 0;
}
.ga-brand__txt {
    display: flex;
    flex-direction: column;
    gap: 3px;
    min-width: 0;
}
.ga-brand__name {
    font: 800 22px/1 var(--cond);
    text-transform: uppercase;
    letter-spacing: 0.02em;
}
.ga-brand__sub {
    font-size: 12.5px;
    line-height: 1.2;
    color: var(--muted);
}
.ga-logo {
    width: 42px;
    height: 42px;
    object-fit: cover;
    flex-shrink: 0;
}
.ga-logo--mark {
    background: var(--acc);
    color: var(--bg);
    display: grid;
    place-items: center;
}
.ga-nav {
    display: flex;
    gap: 24px;
    margin-left: auto;
    font-weight: 500;
    font-size: 15px;
}
.ga-nav a {
    color: var(--fg2);
    text-decoration: none;
}
.ga-nav a:hover {
    color: var(--acc);
}
.ga-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 9px;
    min-height: 46px;
    padding: 0 20px;
    text-decoration: none;
    font: 700 15px/1 var(--body);
    white-space: nowrap;
}
.ga-btn--lg {
    min-height: 54px;
    padding: 0 24px;
    font-size: 16px;
}
.ga-btn--acc {
    background: var(--acc);
    color: var(--bg) !important;
}
.ga-btn--acc:hover {
    background: var(--acc-hover);
}
.ga-btn--line {
    border: 1.5px solid #4a4a4a;
    color: var(--fg);
    font-weight: 600;
}
.ga-btn--line:hover {
    border-color: var(--acc);
}
.ga-menu {
    margin-left: auto;
    position: relative;
}
.ga-menu summary {
    list-style: none;
    width: 44px;
    height: 44px;
    border: 1px solid var(--line2);
    display: grid;
    place-items: center;
    cursor: pointer;
}
.ga-menu summary::-webkit-details-marker {
    display: none;
}
.ga-menu__list {
    position: absolute;
    right: 0;
    top: 52px;
    background: var(--bg2);
    border: 1px solid var(--line2);
    border-top: 3px solid var(--acc);
    padding: 6px;
    display: flex;
    flex-direction: column;
    min-width: 210px;
}
.ga-menu__list a {
    padding: 12px 14px;
    text-decoration: none;
    font-weight: 500;
}
.ga-menu__list a:hover {
    background: var(--line);
}

/* hero */
.ga-hero {
    padding: 72px 0 96px;
}
.ga-hero__grid {
    display: grid;
    grid-template-columns: minmax(0, 1.25fr) minmax(0, 1fr);
    gap: 64px;
    align-items: center;
}
.ga-hero__grid.solo {
    grid-template-columns: minmax(0, 1fr);
    max-width: 1000px;
    margin-left: 0;
}
.ga-hero__copy {
    display: flex;
    flex-direction: column;
    gap: 22px;
}
.ga-lead {
    font-size: 17px;
    color: var(--body);
    max-width: 560px;
}
.ga-cta {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
}
.ga-tags {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}
.ga-tags span {
    font-weight: 500;
    font-size: 13.5px;
    line-height: 1;
    color: var(--fg2);
    border: 1px solid var(--line2);
    padding: 8px 11px;
}
.ga-offer {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px 12px;
    padding: 14px 16px;
    border: 1px solid var(--line2);
    border-left: 4px solid var(--acc);
    background: var(--bg2);
    font-size: 15px;
}
.ga-offer__tag {
    background: var(--acc);
    color: var(--bg);
    font: 800 13px/1 var(--cond);
    text-transform: uppercase;
    letter-spacing: 0.04em;
    padding: 6px 8px;
}
.ga-hero__side {
    display: flex;
    flex-direction: column;
    gap: 12px;
}
.ga-hero__img {
    width: 100%;
    height: 340px;
    object-fit: cover;
    display: block;
}
.ga-panel {
    margin: 0;
    background: var(--bg2);
    border: 1px solid var(--line);
    padding: 6px 20px;
}
.ga-panel div {
    display: flex;
    justify-content: space-between;
    align-items: baseline;
    gap: 16px;
    padding: 14px 0;
    border-bottom: 1px solid var(--line);
}
.ga-panel div:last-child {
    border-bottom: 0;
}
.ga-panel dt {
    font: 700 15px/1.2 var(--cond);
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: var(--muted);
    white-space: nowrap;
}
.ga-panel dd {
    margin: 0;
    font-weight: 600;
    font-size: 15.5px;
    line-height: 1.35;
    text-align: right;
    display: inline-flex;
    align-items: center;
    gap: 8px;
}
.ga-panel dd i {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #4ade80;
    flex-shrink: 0;
}
.ga-panel dd i.closed {
    background: #f87171;
}
.ga-help {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 16px;
    padding: 18px 20px;
    background: var(--acc);
    color: var(--bg) !important;
    text-decoration: none;
}
.ga-help:hover {
    background: var(--acc-hover);
}
.ga-help__txt {
    display: flex;
    flex-direction: column;
    gap: 4px;
}
.ga-help__txt b {
    font: 800 21px/1 var(--cond);
    text-transform: uppercase;
}
.ga-help__txt span {
    font-weight: 500;
    font-size: 14px;
    line-height: 1.3;
}

/* sections */
.ga-sec {
    padding: var(--sec) 0;
}
.ga-sec--tight {
    padding-top: 0;
}
.ga-sec--light {
    background: #f2f2f2;
    color: var(--bg);
}
.ga-sec--alt {
    background: var(--bg2);
    border-top: 1px solid var(--line);
    border-bottom: 1px solid var(--line);
}
.ga-note {
    font-weight: 500;
    font-size: 14.5px;
    line-height: 1.4;
    color: #4d4d4d;
}
.ga-rates {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    column-gap: 40px;
    border-top: 4px solid var(--bg);
}
.ga-rate {
    display: grid;
    grid-template-columns: minmax(0, 1fr) auto;
    gap: 4px 16px;
    padding: 16px;
    background: #fff;
    border-bottom: 1px solid #d4d4d4;
}
.ga-rate__name {
    font-weight: 600;
    font-size: 16.5px;
    line-height: 1.3;
}
.ga-rate__price {
    font-weight: 700;
    font-size: 17px;
    line-height: 1.3;
    white-space: nowrap;
    text-align: right;
}
.ga-rate__detail {
    grid-column: 1 / -1;
    font-size: 14px;
    line-height: 1.4;
    color: #4d4d4d;
}
.ga-products {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 16px;
}
.ga-product {
    background: var(--bg2);
    border: 1px solid var(--line);
    display: flex;
    flex-direction: column;
}
.ga-product__img {
    aspect-ratio: 4 / 3;
    position: relative;
    background: #232323;
    overflow: hidden;
}
.ga-product__img img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.ga-product__ph {
    position: absolute;
    inset: 0;
    display: grid;
    place-items: center;
    font: 800 76px/1 var(--cond);
    text-transform: uppercase;
    color: var(--acc);
    background: radial-gradient(90% 80% at 50% 50%, #2b2b2b 0%, #1c1c1c 100%);
    border-bottom: 6px solid transparent;
    border-image: repeating-linear-gradient(135deg, var(--acc) 0 10px, #1c1c1c 10px 20px) 6;
}
.ga-product__tag {
    position: absolute;
    left: 10px;
    top: 10px;
    background: var(--acc);
    color: var(--bg);
    font: 700 12px/1 var(--body);
    padding: 6px 8px;
}
.ga-product__body {
    padding: 16px;
    display: flex;
    flex-direction: column;
    gap: 6px;
    flex: 1;
}
.ga-product__cat {
    font: 700 13px/1 var(--cond);
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: var(--acc);
}
.ga-product__name {
    margin: 0;
    font-weight: 600;
    font-size: 16px;
    line-height: 1.3;
}
.ga-product__price {
    margin-top: auto;
    padding-top: 6px;
    font: 800 22px/1 var(--cond);
}
.ga-product__price s {
    font: 500 14px var(--body);
}
.ga-why {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    border-top: 1px solid var(--line);
}
.ga-why__item {
    padding: 24px 20px 0 0;
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.ga-why__item p {
    font-size: 15px;
    line-height: 1.55;
    color: var(--body);
}
.ga-why__no {
    font: 800 40px/1 var(--cond);
    color: var(--acc);
}
.ga-steps {
    margin: 0;
    padding: 0;
    list-style: none;
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px 40px;
}
.ga-step {
    display: flex;
    gap: 18px;
    align-items: flex-start;
    padding: 18px 0;
    border-top: 1px solid var(--line2);
}
.ga-step__no {
    width: 48px;
    height: 48px;
    flex-shrink: 0;
    display: grid;
    place-items: center;
    background: var(--acc);
    color: var(--bg);
    font: 800 26px/1 var(--cond);
}
.ga-step__txt {
    display: flex;
    flex-direction: column;
    gap: 6px;
}
.ga-step__txt p {
    font-size: 15px;
    line-height: 1.55;
    color: var(--body);
}
.ga-gallery {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 8px;
}
.ga-gallery figure {
    margin: 0;
    aspect-ratio: 1;
    position: relative;
    overflow: hidden;
    background: #2a2a2a;
}
.ga-gallery img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.ga-gallery figcaption {
    position: absolute;
    left: 10px;
    bottom: 10px;
    font-size: 12px;
    line-height: 1;
    background: var(--bg);
    padding: 6px 9px;
}
.ga-grid3 {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 16px;
}
.ga-review {
    margin: 0;
    padding: 22px;
    background: var(--bg);
    border: 1px solid var(--line);
    display: flex;
    flex-direction: column;
    gap: 14px;
}
.ga-review blockquote {
    margin: 0;
    font-size: 15.5px;
    line-height: 1.6;
    color: var(--fg2);
}
.ga-review figcaption {
    margin-top: auto;
}
.ga-review b {
    color: var(--fg);
    font-weight: 600;
}
.ga-stars {
    display: flex;
    gap: 3px;
    color: var(--line2);
}
.ga-stars .on {
    color: var(--acc);
}
.ga-enq {
    display: grid;
    grid-template-columns: minmax(0, 0.8fr) minmax(0, 1.2fr);
    gap: 64px;
    align-items: start;
}
.ga-enq__copy {
    gap: 16px;
}
.ga-visit {
    display: grid;
    grid-template-columns: minmax(0, 1.1fr) minmax(0, 1fr);
    gap: 64px;
}
.ga-visit.solo {
    grid-template-columns: minmax(0, 1fr);
    max-width: 820px;
}
.ga-map {
    height: 300px;
    overflow: hidden;
    border: 1px solid var(--line);
}
.ga-addr {
    display: flex;
    flex-direction: column;
    gap: 4px;
    font-size: 15.5px;
    line-height: 1.5;
}
.ga-addr b {
    font-weight: 600;
}
.ga-hours__row {
    display: flex;
    justify-content: space-between;
    gap: 16px;
    padding: 12px 0;
    border-bottom: 1px solid var(--line);
    font-size: 15.5px;
}
.ga-faq {
    border-bottom: 1px solid var(--line);
    padding: 16px 0;
}
.ga-faq summary {
    font-weight: 600;
    font-size: 16.5px;
    line-height: 1.4;
    cursor: pointer;
}
.ga-faq summary::marker {
    color: var(--acc);
}
.ga-faq p {
    margin-top: 10px;
    font-size: 15px;
    color: var(--body);
}

.ga-foot {
    border-top: 1px solid var(--line);
    padding: 32px 0 44px;
    font-size: 14px;
    line-height: 1.6;
    color: var(--muted);
}
.ga-foot__in {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    gap: 12px 32px;
}
.ga-foot__name {
    color: var(--fg);
}
.ga-foot__links {
    display: flex;
    flex-wrap: wrap;
    gap: 8px 18px;
}
.ga-foot__links a {
    color: var(--fg);
}
.ga-made {
    text-decoration: none;
    opacity: 0.7;
}

.ga-sticky {
    position: sticky;
    bottom: 0;
    z-index: 10;
    display: grid;
    grid-auto-flow: column;
    grid-auto-columns: minmax(0, 1fr);
    background: var(--bg);
    border-top: 1px solid var(--line);
    padding-bottom: env(safe-area-inset-bottom);
}
.ga-sticky a {
    display: flex;
    align-items: center;
    justify-content: center;
    height: 56px;
    text-decoration: none;
    font-weight: 700;
    font-size: 15px;
}
.ga-sticky a.acc {
    background: var(--acc);
    color: var(--bg);
}

.ga-mob {
    display: none;
}
@media (max-width: 1000px) {
    .ga-products,
    .ga-why {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .ga-why {
        row-gap: 24px;
    }
}
/* Tablets: the section links move into the menu, so the name and the main button keep their room. */
@media (max-width: 1023px) {
    .ga {
        --px: 32px;
    }
    .ga-nav.ga-desk {
        display: none !important;
    }
    .ga-menu.ga-mob {
        display: block;
    }
}
@media (max-width: 760px) {
    .ga-btn {
        white-space: normal;
        text-align: center;
        line-height: 1.2;
    }
    .ga {
        --px: 20px;
        --sec: 64px;
    }
    .ga-desk {
        display: none !important;
    }
    .ga-mob {
        display: block;
    }
    .ga-sticky.ga-mob {
        display: grid;
    }
    .ga-brand__name {
        font-size: 20px;
    }
    .ga-hero {
        padding: 40px 0 56px;
    }
    .ga-hero__grid,
    .ga-visit,
    .ga-enq {
        grid-template-columns: minmax(0, 1fr);
        gap: 32px;
    }
    .ga-hero__img {
        height: 220px;
    }
    .ga-rates,
    .ga-steps,
    .ga-grid3 {
        grid-template-columns: minmax(0, 1fr);
    }
    .ga-products {
        gap: 10px;
    }
    .ga-product__body {
        padding: 12px;
    }
    .ga-product__ph {
        font-size: 56px;
    }
    .ga-gallery {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .ga-why__item {
        padding-right: 14px;
    }
    .ga-map {
        height: 220px;
    }
    .ga-foot {
        padding-bottom: 28px;
    }
}
</style>
