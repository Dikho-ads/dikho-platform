<script setup lang="ts">
// Circuit: electronics, mobile & repair. A dark shop with a lit display case: the goods are the brightest thing on the page.
// Reference template: the others follow the same structure (props, copy, pictures, section order, sticky bar).
import { prettyPhone, stars, trackTap, useSiteCopy, type PublicSite } from '~/utils/site';
import type { SiteWordKey } from '~/utils/site-words';

const props = defineProps<{ site: PublicSite }>();
const s = computed(() => props.site);
const show = useSiteShow(() => props.site);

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
}, FROM_TYPE);

const place = computed(() => [s.value.address.area, s.value.address.city].filter(Boolean).join(', '));
const phone = computed(() => s.value.contact.phone || s.value.contact.whatsapp);
const hasContact = computed(() => !!(s.value.contact.tel_link || s.value.contact.whatsapp_link));
const year = new Date().getFullYear();
const tap = (kind: 'call' | 'whatsapp' | 'directions') => trackTap(s.value.slug, kind);
</script>

<template>
    <div class="ci" :style="show.vars" :lang="s.locale">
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
            <div class="ci-wrap ci-hero__grid">
                <div class="ci-hero__copy">
                    <h1 class="ci-h1"><span class="sk-vh">{{ s.name }}: </span>{{ show.hero.big }} <small>{{ show.hero.small }}</small></h1>
                    <SiteFacts :site="s" :t="t" class="ci-facts" />
                    <div class="ci-cta">
                        <a v-if="s.contact.whatsapp_link" :href="s.contact.whatsapp_link" class="ci-btn ci-btn--acc ci-btn--lg" @click="tap('whatsapp')">
                            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4a8 8 0 0 0-6.9 12L4 20l4.1-1.1A8 8 0 1 0 12 4Z"></path></svg>
                            {{ t('quote') }}
                        </a>
                        <a v-if="s.products.length" href="#products" class="ci-btn ci-btn--line ci-btn--lg">{{ t('browse') }}</a>
                        <a v-else-if="s.services.length" href="#services" class="ci-btn ci-btn--line ci-btn--lg">{{ t('servicesTitle') }}</a>
                    </div>
                </div>
                <SiteStage :view="show.stage" :name="s.name" class="ci-case" />
            </div>
        </section>

        <div v-if="s.offer" class="ci-wrap">
            <SiteOffer :site="s" :t="t" />
        </div>

        <section v-if="s.products.length" id="products" class="ci-sec">
            <div class="ci-wrap ci-stack">
                <h2 class="ci-h2">{{ t('inTheShop') }}</h2>
                <div class="ci-products">
                    <article v-for="(p, i) in s.products" :key="p.id" class="ci-product">
                        <div class="ci-product__img">
                            <SiteArt :photo="p.image_url" :art="show.products[i]!" :name="p.name" />
                            <span v-if="p.offer" class="ci-product__tag">{{ p.offer }}</span>
                        </div>
                        <h3 class="ci-product__name">{{ p.name }}</h3>
                        <p v-if="p.description" class="ci-muted ci-small ci-product__txt">{{ p.description }}</p>
                        <span v-if="p.price" class="ci-product__price">{{ p.price }} <s v-if="p.mrp" class="ci-muted">{{ p.mrp }}</s></span>
                    </article>
                </div>
                <p v-if="s.brands.length" class="ci-brands">
                    <span class="ci-muted">{{ t('weSell') }}</span>
                    <b v-for="b in s.brands" :key="b">{{ b }}</b>
                </p>
            </div>
        </section>

        <section v-if="s.services.length" id="services" class="ci-sec ci-sec--alt">
            <div class="ci-wrap ci-stack">
                <h2 class="ci-h2">{{ t('servicesTitle') }}</h2>
                <SiteServices :items="s.services" :arts="show.services" />
                <p v-if="s.services.some((x) => x.price)" class="ci-muted ci-small">{{ t('servicesNote') }}</p>
                <p v-if="s.brands.length && !s.products.length" class="ci-brands">
                    <span class="ci-muted">{{ t('weSell') }}</span>
                    <b v-for="b in s.brands" :key="b">{{ b }}</b>
                </p>
            </div>
        </section>

        <section v-if="s.reviews.length" class="ci-sec">
            <div class="ci-wrap ci-stack">
                <div class="ci-row">
                    <h2 class="ci-h2">{{ t('reviews') }}</h2>
                    <span v-if="s.rating" class="ci-muted">{{ t('reviewsOn', { value: s.rating.value, source: s.rating.source, count: s.rating.count }) }}</span>
                </div>
                <div class="ci-grid3 sk-rail">
                    <figure v-for="(r, i) in s.reviews" :key="i" class="ci-review">
                        <div class="ci-stars" role="img" :aria-label="`${r.rating}/5`">
                            <svg v-for="(on, k) in stars(r.rating)" :key="k" width="18" height="18" viewBox="0 0 24 24" :class="{ on }" aria-hidden="true"><path fill="currentColor" d="M12 3.5l2.6 5.4 5.9.8-4.3 4.1 1 5.8L12 16.9 6.8 19.6l1-5.8L3.5 9.7l5.9-.8z"></path></svg>
                        </div>
                        <blockquote>{{ r.text }}</blockquote>
                        <figcaption class="ci-muted ci-small"><b>{{ r.name }}</b><br />{{ [r.source, r.when].filter(Boolean).join(', ') }}</figcaption>
                    </figure>
                </div>
            </div>
        </section>

        <section v-if="s.highlights.length || s.about" class="ci-sec ci-sec--alt">
            <div class="ci-wrap ci-about" :class="{ solo: !s.highlights.length }">
                <div class="ci-stack">
                    <h2 class="ci-h2">{{ s.highlights.length ? t('whyUs') : t('aboutTitle') }}</h2>
                    <p v-if="s.about" class="ci-muted ci-about__p">{{ s.about }}</p>
                </div>
                <SiteTicks v-if="s.highlights.length" :items="s.highlights" />
            </div>
        </section>

        <section v-if="s.gallery.length >= 3" class="ci-sec">
            <div class="ci-wrap ci-stack">
                <h2 class="ci-h2">{{ t('gallery') }}</h2>
                <div class="ci-gallery sk-rail">
                    <figure v-for="(g, i) in s.gallery" :key="i">
                        <img :src="g.url" :alt="g.caption || s.name" loading="lazy" />
                    </figure>
                </div>
            </div>
        </section>

        <section v-if="s.steps.length" class="ci-sec">
            <div class="ci-wrap ci-stack">
                <h2 class="ci-h2">{{ t('stepsTitle') }}</h2>
                <ol class="ci-steps sk-rail">
                    <li v-for="(st, i) in s.steps" :key="i" class="ci-step">
                        <span class="ci-step__no">{{ i + 1 }}</span>
                        <h3 class="ci-h3">{{ st.title }}</h3>
                        <p class="ci-muted">{{ st.text }}</p>
                    </li>
                </ol>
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
                        <details v-for="(f, i) in s.faqs" :key="i" class="ci-faq">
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
    --sec: 80px;
    background: var(--bg);
    color: var(--fg);
    font: 400 16px/1.6 var(--body);
    min-height: 100vh;
    -webkit-font-smoothing: antialiased;
    /* shared parts (SiteOffer, SiteServices, SiteTicks) */
    --sk-head: var(--head);
    --sk-price: var(--acc2);
    --so-bg: var(--acc);
    --so-fg: var(--bg);
    --so-tag: var(--bg);
    --so-tag-fg: var(--acc2);
    --st-mark: var(--acc);
    --st-on: var(--bg);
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
    font: 700 clamp(44px, 6.2vw, 88px) / 0.98 var(--head);
    letter-spacing: -0.035em;
    text-wrap: balance;
}
.ci-h1 small {
    display: block;
    margin-top: 20px;
    font: 400 18px/1.45 var(--body);
    letter-spacing: 0;
    color: var(--fg2);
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

/* hero: the display case stands on the page like a lit shop window */
.ci-hero {
    padding: 56px 0 72px;
}
.ci-hero__grid {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1.08fr);
    gap: 56px;
    align-items: center;
}
.ci-hero__copy {
    display: flex;
    flex-direction: column;
    gap: 28px;
}
.ci-facts {
    --sf-star: var(--acc2);
}
.ci-cta {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
}
.ci-case {
    aspect-ratio: 1.12;
    border-radius: 28px;
    background: radial-gradient(90% 60% at 50% 0%, #fff 0%, transparent 70%), linear-gradient(var(--sa-3) 71%, var(--sa-1) 71%);
    box-shadow: 0 0 0 1px var(--line2), 0 40px 120px -30px color-mix(in srgb, var(--acc) 55%, transparent);
}
.ci-case.ss--scene {
    padding: 0 0 3%;
    box-sizing: border-box;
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
    gap: 32px 20px;
}
.ci-product {
    display: flex;
    flex-direction: column;
    gap: 5px;
}
.ci-product__img {
    aspect-ratio: 1;
    position: relative;
    border-radius: 20px;
    overflow: hidden;
    margin-bottom: 9px;
    background: linear-gradient(var(--sa-3) 78%, var(--sa-1) 78%);
}
.ci-product:nth-child(3n + 2) .ci-product__img {
    background: linear-gradient(color-mix(in srgb, var(--sa-2) 60%, #fff) 78%, var(--sa-2) 78%);
}
.ci-product__img img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.ci-product__tag {
    position: absolute;
    left: 12px;
    top: 12px;
    background: var(--bg);
    color: var(--acc2);
    font: 600 13px/1 var(--body);
    padding: 7px 10px;
    border-radius: 8px;
}
.ci-product__name {
    margin: 0;
    font: 600 17px/1.3 var(--body);
}
.ci-product__price {
    margin-top: auto;
    padding-top: 4px;
    font: 700 21px/1.1 var(--head);
    color: var(--acc2);
}
.ci-product__price s {
    font: 500 14px/1 var(--body);
}
.ci-brands {
    display: flex;
    flex-wrap: wrap;
    align-items: baseline;
    gap: 8px 26px;
    padding-top: 12px;
}
.ci-brands b {
    font: 600 18px/1.2 var(--head);
    color: var(--fg2);
}
.ci-about {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1.1fr);
    gap: 40px 72px;
    align-items: start;
}
.ci-about.solo {
    grid-template-columns: minmax(0, 720px);
}
.ci-about__p {
    font-size: 17px;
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
    padding-top: 20px;
    border-top: 2px solid var(--acc);
}
.ci-step__no {
    font: 700 40px/1 var(--head);
    color: var(--acc2);
}
.ci-step .ci-muted {
    font-size: 15px;
    line-height: 1.45;
}
.ci-grid3 {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 16px;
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
    padding: 24px;
    border-radius: 20px;
    background: var(--bg2);
    display: flex;
    flex-direction: column;
    gap: 14px;
}
.ci-review blockquote {
    margin: 0;
    font-size: 18px;
    line-height: 1.5;
    color: var(--fg);
}
.ci-review figcaption {
    margin-top: auto;
}
.ci-review b {
    font-size: 15px;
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
        --sec: 48px;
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
        padding: 28px 0 40px;
    }
    .ci-hero__grid,
    .ci-visit,
    .ci-enq,
    .ci-about {
        grid-template-columns: minmax(0, 1fr);
        gap: 28px;
    }
    .ci-hero__copy {
        gap: 18px;
    }
    .ci-h1 small {
        margin-top: 12px;
        font-size: 16px;
    }
    /* the bar at the bottom of the screen has the same buttons */
    .ci-cta {
        display: none;
    }
    .ci-case {
        border-radius: 22px;
    }
    .ci-products {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 24px 12px;
    }
    .ci-product__img {
        border-radius: 16px;
    }
    .ci-product__txt {
        display: none;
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
