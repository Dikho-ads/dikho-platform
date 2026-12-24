<script setup lang="ts">
// Dukaan: clothes, shoes and shopping. A sale poster: one block of colour, the goods standing out of it, and type as big as the shutter.
import { prettyPhone, stars, trackTap, useSiteCopy, type PublicSite } from '~/utils/site';
import type { SiteWordKey } from '~/utils/site-words';

const props = defineProps<{ site: PublicSite }>();
const s = computed(() => props.site);
const show = useSiteShow(() => props.site, (ink) => ({ a: '#ffffff', b: ink.b }));

/** Words that depend on the kind of business (site-words.ts): this design only styles them. */
const FROM_TYPE: Record<string, SiteWordKey> = {
    navShop: 'productsNav',
    navWhy: 'whyNav',
    navStore: 'visitNav',
    whatsappShop: 'cta',
    seeStore: 'productsSee',
    shopTitle: 'productsTitle',
    brandsTitle: 'brandsTitle',
    servicesTitle: 'servicesTitle',
    reviewsTitle: 'reviewsTitle',
    visitTitle: 'visitTitle',
    callShop: 'callPlace',
    faqTitle: 'faqTitle',
    whyUs: 'whyTitle',
    gallery: 'photosTitle',
    howItWorks: 'stepsTitle',
};
const t = useSiteCopy(props.site, {
    navReviews: { en: 'Reviews', hi: 'रिव्यू', mr: 'रिव्ह्यू' },
    all: { en: 'All', hi: 'सभी', mr: 'सगळे' },
    askItem: { en: 'Ask about this', hi: 'इसके बारे में पूछें', mr: 'याबद्दल विचारा' },
    askText: { en: 'Hi, is this available: {name}?', hi: 'नमस्ते, क्या यह मिलेगा: {name}?', mr: 'नमस्कार, हे मिळेल का: {name}?' },
}, FROM_TYPE);

const deva = computed(() => s.value.locale !== 'en');
const place = computed(() => [s.value.address.area, s.value.address.city].filter(Boolean).join(', '));
const subline = computed(() => [s.value.address.city || s.value.address.area, s.value.since_year ? t('since', { year: s.value.since_year }) : null].filter(Boolean).join(' · '));
const phone = computed(() => s.value.contact.phone || s.value.contact.whatsapp);
const hasContact = computed(() => !!(s.value.contact.tel_link || s.value.contact.whatsapp_link));
const year = new Date().getFullYear();
const tap = (kind: 'call' | 'whatsapp' | 'directions') => trackTap(s.value.slug, kind);

// Category chips filter the products in the browser; without JavaScript every product is shown.
const categories = computed(() => [...new Set(s.value.products.map((p) => p.category?.trim()).filter((c): c is string => !!c))]);
const active = ref<string | null>(null);
/** a product's place in the full list, which its drawing goes by */
const artOf = (id: number) => show.products[s.value.products.findIndex((p) => p.id === id)]!;
const shown = computed(() => (active.value ? s.value.products.filter((p) => p.category?.trim() === active.value) : s.value.products));

function askLink(name: string): string | null {
    const link = s.value.contact.whatsapp_link;
    if (!link) return null;
    return `${link}${link.includes('?') ? '&' : '?'}text=${encodeURIComponent(t('askText', { name }))}`;
}
</script>

<template>
    <div class="du" :class="{ deva }" :style="show.vars" :lang="s.locale">
        <header class="du-head">
            <div class="du-wrap du-head__in">
                <a href="#top" class="du-brand">
                    <img v-if="s.logo_url" :src="s.logo_url" alt="" class="du-logo" width="44" height="44" />
                    <span class="du-brand__txt">
                        <span class="du-brand__name">{{ s.name }}</span>
                        <span v-if="subline" class="du-brand__sub">{{ subline }}</span>
                    </span>
                </a>
                <nav class="du-nav du-desk" aria-label="Sections">
                    <a v-if="s.products.length" href="#shop">{{ t('navShop') }}</a>
                    <a v-if="s.highlights.length" href="#why">{{ t('navWhy') }}</a>
                    <a v-if="s.reviews.length" href="#reviews">{{ t('navReviews') }}</a>
                    <a href="#visit">{{ t('navStore') }}</a>
                </nav>
                <a v-if="s.contact.whatsapp_link" :href="s.contact.whatsapp_link" class="du-btn du-btn--ink du-desk" @click="tap('whatsapp')">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4a8 8 0 0 0-6.9 12L4 20l4.1-1.1A8 8 0 1 0 12 4Z"></path></svg>
                    {{ t('whatsappShop') }}
                </a>
                <details class="du-menu du-mob">
                    <summary :aria-label="t('openMenu')">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"></path></svg>
                    </summary>
                    <nav class="du-menu__list">
                        <a v-if="s.products.length" href="#shop">{{ t('navShop') }}</a>
                        <a v-if="s.highlights.length" href="#why">{{ t('navWhy') }}</a>
                        <a v-if="s.reviews.length" href="#reviews">{{ t('navReviews') }}</a>
                        <a href="#visit">{{ t('navStore') }}</a>
                        <a href="#enquire">{{ t('enquireTitle') }}</a>
                    </nav>
                </details>
            </div>
        </header>

        <section id="top" class="du-hero">
            <div class="du-wrap du-hero__grid">
                <div class="du-hero__copy">
                    <h1 class="du-h1" :class="{ long: show.hero.long }"><span class="du-vh">{{ s.name }}: </span>{{ show.hero.big }} <small>{{ show.hero.small }}</small></h1>
                    <SiteFacts :site="s" :t="t" class="du-facts" />
                    <div class="du-cta">
                        <a v-if="s.products.length" href="#shop" class="du-btn du-btn--ink du-btn--lg">{{ t('seeStore') }}</a>
                        <a v-if="s.contact.whatsapp_link" :href="s.contact.whatsapp_link" class="du-btn du-btn--lg" :class="s.products.length ? 'du-btn--line' : 'du-btn--ink'" @click="tap('whatsapp')"><svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4a8 8 0 0 0-6.9 12L4 20l4.1-1.1A8 8 0 1 0 12 4Z"></path></svg>{{ t('whatsappShop') }}</a>
                    </div>
                </div>
                <SiteStage :view="show.stage" :name="s.name" class="du-window" />
            </div>
        </section>

        <SiteOffer v-if="s.offer" :site="s" :t="t" class="du-offer" />

        <section v-if="s.products.length || s.brands.length" id="shop" class="du-sec">
            <div class="du-wrap du-stack">
                <template v-if="s.products.length">
                    <div class="du-row">
                        <h2 class="du-h2">{{ t('shopTitle') }}</h2>
                    </div>
                    <div v-if="categories.length > 1" class="du-chips" role="group">
                        <button type="button" :class="{ on: !active }" :aria-pressed="!active" @click="active = null">{{ t('all') }}</button>
                        <button v-for="c in categories" :key="c" type="button" :class="{ on: active === c }" :aria-pressed="active === c" @click="active = c">{{ c }}</button>
                    </div>
                    <div class="du-products">
                        <article v-for="p in shown" :key="p.id" class="du-product">
                            <div class="du-product__img">
                                <SiteArt :photo="p.image_url" :art="artOf(p.id)" :name="p.name" />
                                <span v-if="p.offer" class="du-product__tag">{{ p.offer }}</span>
                            </div>
                            <h3 class="du-product__name">{{ p.name }}</h3>
                            <div v-if="p.price" class="du-product__price">
                                <span>{{ p.price }}</span><s v-if="p.mrp">{{ p.mrp }}</s>
                            </div>
                            <p v-if="p.description" class="du-muted du-small">{{ p.description }}</p>
                            <a v-if="askLink(p.name)" :href="askLink(p.name)!" class="du-product__ask" @click="tap('whatsapp')">{{ t('askItem') }}</a>
                        </article>
                    </div>
                </template>
                <div v-if="s.brands.length" class="du-brands">
                    <span class="du-brands__label">{{ t('brandsTitle') }}</span>
                    <span v-for="b in s.brands" :key="b">{{ b }}</span>
                </div>
            </div>
        </section>

        <section v-if="s.services.length" class="du-sec du-grey">
            <div class="du-wrap du-stack">
                <h2 class="du-h2">{{ t('servicesTitle') }}</h2>
                <SiteServices :items="s.services" :arts="show.services" />
            </div>
        </section>

        <section v-if="s.reviews.length" id="reviews" class="du-sec du-ink">
            <div class="du-wrap du-stack">
                <div class="du-row">
                    <h2 class="du-h2">{{ t('reviewsTitle') }}</h2>
                    <span v-if="s.rating" class="du-ink__muted">{{ t('reviewsOn', { value: s.rating.value, source: s.rating.source, count: s.rating.count }) }}</span>
                </div>
                <div class="du-grid3 sk-rail">
                    <figure v-for="(r, i) in s.reviews" :key="i" class="du-review">
                        <div class="du-stars" role="img" :aria-label="`${r.rating}/5`">
                            <svg v-for="(on, k) in stars(r.rating)" :key="k" width="18" height="18" viewBox="0 0 24 24" :class="{ on }" aria-hidden="true"><path fill="currentColor" d="M12 3.5l2.6 5.4 5.9.8-4.3 4.1 1 5.8L12 16.9 6.8 19.6l1-5.8L3.5 9.7l5.9-.8z"></path></svg>
                        </div>
                        <blockquote>{{ r.text }}</blockquote>
                        <figcaption class="du-ink__muted">{{ r.name }} · {{ r.source }} · {{ r.when }}</figcaption>
                    </figure>
                </div>
            </div>
        </section>

        <section v-if="s.highlights.length || s.about" id="why" class="du-sec">
            <div class="du-wrap du-about" :class="{ solo: !s.highlights.length }">
                <div class="du-about__copy">
                    <h2 class="du-h2">{{ s.highlights.length ? t('whyUs') : t('aboutTitle') }}</h2>
                    <p v-if="s.about">{{ s.about }}</p>
                </div>
                <SiteTicks v-if="s.highlights.length" :items="s.highlights" />
            </div>
        </section>

        <section v-if="s.gallery.length >= 3" class="du-sec du-sec--flush">
            <div class="du-wrap du-stack">
                <h2 class="du-h2">{{ t('gallery') }}</h2>
                <div class="du-gallery sk-rail">
                    <figure v-for="(g, i) in s.gallery" :key="i" class="du-pic">
                        <img :src="g.url" :alt="g.caption || s.name" loading="lazy" />
                        <figcaption v-if="g.caption">{{ g.caption }}</figcaption>
                    </figure>
                </div>
            </div>
        </section>

        <section v-if="s.steps.length" class="du-sec du-grey">
            <div class="du-wrap du-stack">
                <h2 class="du-h2">{{ t('howItWorks') }}</h2>
                <ol class="du-steps sk-rail">
                    <li v-for="(st, i) in s.steps" :key="i">
                        <span class="du-why__no">{{ i + 1 }}</span>
                        <h3 class="du-h3">{{ st.title }}</h3>
                        <p class="du-body">{{ st.text }}</p>
                    </li>
                </ol>
            </div>
        </section>

        <section id="enquire" class="du-sec">
            <div class="du-wrap du-split">
                <div class="du-stack du-stack--sm">
                    <h2 class="du-h2">{{ t('enquireTitle') }}</h2>
                    <p class="du-body">{{ t('enquireText') }}</p>
                </div>
                <SiteEnquiry :site="s" :t="t" />
            </div>
        </section>

        <section id="visit" class="du-sec du-sec--flush">
            <div class="du-wrap">
                <div class="du-visit" :class="{ solo: !(s.address.lat && s.address.lng) }">
                    <div v-if="s.address.lat && s.address.lng" class="du-map">
                        <SiteMap :lat="s.address.lat" :lng="s.address.lng" :label="`${s.name}, ${place}`" />
                    </div>
                    <div class="du-visit__card">
                        <h2 class="du-h2 du-h2--sm">{{ t('visitTitle') }}</h2>
                        <div v-if="s.address.line || s.address.landmark" class="du-addr">
                            <b v-if="s.address.line">{{ s.address.line }}</b>
                            <span v-if="s.address.landmark" class="du-muted">{{ t('landmark') }}: {{ s.address.landmark }}</span>
                        </div>
                        <div v-if="s.hours.length">
                            <div v-for="h in s.hours" :key="h.days" class="du-hours__row">
                                <span class="du-muted">{{ h.days }}</span><span>{{ h.time }}</span>
                            </div>
                        </div>
                        <div class="du-cta">
                            <a v-if="s.address.directions_url" :href="s.address.directions_url" class="du-btn du-btn--ink" target="_blank" rel="noopener" @click="tap('directions')">{{ t('directions') }}</a>
                            <a v-if="s.contact.tel_link" :href="s.contact.tel_link" class="du-btn du-btn--line" @click="tap('call')">{{ t('callShop') }}</a>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section v-if="s.faqs.length" class="du-sec">
            <div class="du-wrap du-split">
                <h2 class="du-h2">{{ t('faqTitle') }}</h2>
                <div>
                    <details v-for="(f, i) in s.faqs" :key="i" class="du-faq">
                        <summary>{{ f.q }}</summary>
                        <p class="du-body">{{ f.a }}</p>
                    </details>
                </div>
            </div>
        </section>

        <div v-else class="du-gap" aria-hidden="true"></div>

        <footer class="du-foot">
            <div class="du-wrap du-foot__in">
                <div class="du-foot__col">
                    <b class="du-foot__name">{{ s.name }}</b>
                    <span v-if="s.address.line">{{ s.address.line }}</span>
                    <span v-if="phone">+91 {{ prettyPhone(phone) }}</span>
                </div>
                <div class="du-foot__links">
                    <a v-if="s.socials.instagram" :href="s.socials.instagram" rel="noopener" target="_blank">Instagram</a>
                    <a v-if="s.socials.facebook" :href="s.socials.facebook" rel="noopener" target="_blank">Facebook</a>
                    <a v-if="s.socials.youtube" :href="s.socials.youtube" rel="noopener" target="_blank">YouTube</a>
                    <a v-if="s.feedback_url" :href="s.feedback_url">{{ t('rateUs') }}</a>
                    <span>{{ t('allRights', { year, name: s.name }) }}</span>
                    <a href="/" class="du-made">{{ t('madeWith') }}</a>
                </div>
            </div>
        </footer>

        <div v-if="hasContact" class="du-sticky du-mob">
            <a v-if="s.contact.tel_link" :href="s.contact.tel_link" class="du-sticky__call" @click="tap('call')">{{ t('call') }}</a>
            <a v-if="s.contact.whatsapp_link" :href="s.contact.whatsapp_link" class="du-sticky__wa" @click="tap('whatsapp')">{{ t('whatsapp') }}</a>
        </div>
    </div>
</template>

<style scoped>
.du {
    --bg: #ffffff;
    --grey: #f5f5f4;
    --ink: #111111;
    --body: #44403c;
    --muted: #57534e;
    --line: #e7e5e4;
    --line2: #d6d3d1;
    --acc: #e8553e;
    --font: Archivo, 'Noto Sans Devanagari', system-ui, sans-serif;
    --px: 56px;
    --sec: 84px;
    background: var(--bg);
    color: var(--ink);
    font: 400 16px/1.55 var(--font);
    min-height: 100vh;
    -webkit-font-smoothing: antialiased;
    --se-bg: #fff;
    --se-fg: var(--ink);
    --se-muted: var(--muted);
    --se-line: #a8a29e;
    --se-acc: var(--ink);
    --se-acc-fg: #fff;
    --se-radius: 0px;
    /* shared parts (SiteOffer, SiteServices, SiteTicks) */
    --sk-head: var(--font);
    --sv-radius: 0px;
    --so-bg: var(--ink);
    --so-fg: #fff;
    --so-tag: #fff;
    --so-tag-fg: var(--ink);
    --so-radius: 0px;
    --st-mark: var(--ink);
}
.du a {
    color: inherit;
}
.du p {
    margin: 0;
}
.du-wrap {
    max-width: 1280px;
    margin: 0 auto;
    padding: 0 var(--px);
    box-sizing: border-box;
}
.du-vh {
    position: absolute;
    width: 1px;
    height: 1px;
    overflow: hidden;
    clip: rect(0 0 0 0);
    white-space: nowrap;
}
.du-muted {
    color: var(--muted);
}
.du-body {
    color: var(--body);
}
.du-small {
    font-size: 14px;
    line-height: 1.4;
}
.du-stack {
    display: flex;
    flex-direction: column;
    gap: 28px;
}
.du-stack--sm {
    gap: 14px;
}
.du-row {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: flex-end;
    gap: 12px 16px;
}
.du-row > span {
    font-size: 14.5px;
    line-height: 1.4;
}
.du-h1 {
    margin: 0;
    font: 800 clamp(60px, 9vw, 130px) / 0.88 var(--font);
    font-stretch: 70%;
    text-transform: uppercase;
    letter-spacing: -0.015em;
    text-wrap: balance;
}
.du-h1.long {
    font-size: clamp(45px, 6.8vw, 98px);
}
.du-h2 {
    margin: 0;
    font: 800 clamp(40px, 4.4vw, 64px) / 0.95 var(--font);
    font-stretch: 75%;
    text-transform: uppercase;
    text-wrap: balance;
}
.du-h2--sm {
    font-size: clamp(36px, 3.4vw, 48px);
}
.deva .du-h2 {
    font-size: clamp(32px, 3.4vw, 48px);
    line-height: 1.15;
}
.du-h3 {
    margin: 0;
    font: 700 20px/1.25 var(--font);
}

/* header */
.du-head {
    border-bottom: 1px solid var(--line);
    background: var(--bg);
    position: sticky;
    top: 0;
    z-index: 10;
}
.du-head__in {
    display: flex;
    align-items: center;
    gap: 28px;
    padding-top: 18px;
    padding-bottom: 18px;
}
.du-brand {
    display: flex;
    align-items: center;
    gap: 12px;
    text-decoration: none;
    min-width: 0;
}
.du-logo {
    width: 44px;
    height: 44px;
    object-fit: cover;
    flex-shrink: 0;
}
.du-brand__txt {
    display: flex;
    flex-direction: column;
    gap: 4px;
    min-width: 0;
}
.du-brand__name {
    font: 800 24px/1 var(--font);
    font-stretch: 75%;
    letter-spacing: 0.01em;
    text-transform: uppercase;
}
.du-brand__sub {
    font: 500 11.5px/1.1 var(--font);
    letter-spacing: 0.14em;
    text-transform: uppercase;
    color: var(--muted);
}
.du-nav {
    display: flex;
    gap: 28px;
    margin-left: auto;
    font: 500 15px/1 var(--font);
}
.du-nav a {
    text-decoration: none;
}
.du-nav a:hover {
    text-decoration: underline;
    text-underline-offset: 5px;
}
.du-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 9px;
    min-height: 48px;
    padding: 0 20px;
    text-decoration: none;
    font: 600 15px/1 var(--font);
    white-space: nowrap;
    box-sizing: border-box;
}
.du-btn--lg {
    min-height: 54px;
    padding: 0 24px;
    font-size: 16px;
}
.du-btn--ink {
    background: var(--ink);
    color: #fff !important;
}
.du-btn--ink:hover {
    background: #333;
}
.du-btn--line {
    border: 1.5px solid var(--ink);
    color: var(--ink);
}
.du-btn--line:hover {
    background: var(--ink);
    color: #fff !important;
}
.du-menu {
    margin-left: auto;
    position: relative;
}
.du-menu summary {
    list-style: none;
    width: 44px;
    height: 44px;
    border: 1.5px solid var(--ink);
    display: grid;
    place-items: center;
    cursor: pointer;
    box-sizing: border-box;
}
.du-menu summary::-webkit-details-marker {
    display: none;
}
.du-menu__list {
    position: absolute;
    right: 0;
    top: 52px;
    background: #fff;
    border: 2px solid var(--ink);
    display: flex;
    flex-direction: column;
    min-width: 210px;
}
.du-menu__list a {
    padding: 14px 16px;
    text-decoration: none;
    font-weight: 600;
    border-bottom: 1px solid var(--line);
}
.du-menu__list a:last-child {
    border-bottom: 0;
}

/* hero: the poster. The headline runs over the edge of the colour. */
.du-hero {
    background: linear-gradient(90deg, #fff 52%, var(--acc) 0);
    overflow: hidden;
}
.du-hero__grid {
    display: grid;
    grid-template-columns: repeat(12, minmax(0, 1fr));
    align-items: center;
    min-height: min(680px, calc(100vh - 90px));
}
.du-hero__copy {
    grid-area: 1 / 1 / 2 / 9;
    display: flex;
    flex-direction: column;
    gap: 28px;
    padding: 48px 0;
    position: relative;
    z-index: 1;
    pointer-events: none;
}
.du-hero__copy a {
    pointer-events: auto;
}
.du-h1 small {
    display: block;
    max-width: 470px;
    margin-top: 24px;
    font: 500 19px/1.4 var(--font);
    font-stretch: 100%;
    text-transform: none;
    letter-spacing: 0;
}
.du-window {
    grid-area: 1 / 7 / 2 / 13;
    height: 86%;
    margin-right: calc(var(--px) * -0.5);
    overflow: visible;
}
.du-window.ss--scene > :deep(img) {
    filter: drop-shadow(0 30px 30px rgb(0 0 0 / 0.18));
}
.du-window.ss--photo {
    height: 100%;
    grid-column-start: 8;
    margin-right: calc((100vw - 1280px) / -2 - var(--px));
    margin-right: min(calc(var(--px) * -1), calc((100vw - 1280px) / -2 - var(--px)));
    overflow: hidden;
    gap: 0;
}
.du-facts,
.du-cta {
    max-width: 480px;
}
.du-cta {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
}
.du-offer {
    justify-content: center;
}
.du-pic {
    margin: 0;
    position: relative;
    aspect-ratio: 1;
    background: var(--grey);
    overflow: hidden;
}
.du-pic img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.du-pic figcaption {
    position: absolute;
    left: 10px;
    bottom: 10px;
    background: #fff;
    color: var(--ink);
    font: 600 12.5px/1 var(--font);
    padding: 7px 10px;
}

/* sections */
.du-sec {
    padding: var(--sec) 0;
}
.du-sec--flush {
    padding-top: 0;
}
.du-gap {
    height: var(--sec);
}
.du-grey {
    background: var(--grey);
}
.du-ink {
    background: var(--ink);
    color: #fff;
}
.du-ink__muted {
    color: #d6d3d1;
}
.du-chips {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}
.du-chips button {
    height: 44px;
    padding: 0 16px;
    border: 1.5px solid var(--line2);
    background: #fff;
    color: var(--ink);
    font: 600 14px/1 var(--font);
    cursor: pointer;
}
.du-chips button.on {
    background: var(--ink);
    border-color: var(--ink);
    color: #fff;
}
.du-products {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 40px 16px;
}
.du-product {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 6px;
    min-width: 0;
}
.du-product__img {
    width: 100%;
    aspect-ratio: 4 / 5;
    position: relative;
    overflow: hidden;
    margin-bottom: 8px;
    background: var(--sa-1);
}
.du-product:nth-child(4n + 2) .du-product__img,
.du-product:nth-child(4n + 3) .du-product__img {
    background: var(--sa-2);
}
.du-product__img img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.du-product__tag {
    position: absolute;
    left: 0;
    top: 14px;
    background: var(--acc);
    color: var(--on-acc, #fff);
    font: 700 14px/1 var(--font);
    padding: 9px 12px;
}
.du-product__name {
    margin: 0;
    font: 600 17px/1.3 var(--font);
}
.du-product__price {
    display: flex;
    align-items: baseline;
    gap: 9px;
}
.du-product__price span {
    font: 800 26px/1.1 var(--font);
    font-stretch: 80%;
}
.du-product__price s {
    font-size: 15px;
    color: #78716c;
}
.du-product__ask {
    display: inline-flex;
    align-items: center;
    min-height: 44px;
    margin-top: -4px;
    font: 600 15px/1.2 var(--font);
    text-underline-offset: 5px;
}
.du-brands {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 10px 28px;
    padding-top: 8px;
    font: 600 15px/1.2 var(--font);
    color: var(--body);
}
.du-brands__label {
    font: 500 12.5px/1.2 var(--font);
    letter-spacing: 0.12em;
    text-transform: uppercase;
    color: var(--muted);
}

.du-about {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1.1fr);
    gap: 40px 72px;
    align-items: start;
}
.du-about.solo {
    grid-template-columns: minmax(0, 760px);
}
.du-about__copy {
    display: flex;
    flex-direction: column;
    gap: 18px;
}
.du-about__copy p {
    font-size: 17px;
    line-height: 1.6;
    opacity: 0.85;
}
.du-split .du-h2 {
    font-size: clamp(36px, 3.4vw, 50px);
}

/* split sections */
.du-split {
    display: grid;
    grid-template-columns: 360px minmax(0, 1fr);
    gap: 64px;
    align-items: start;
}
.du-why__no {
    font: 800 56px/0.9 var(--font);
    font-stretch: 70%;
    color: var(--acc);
}
.du-steps {
    list-style: none;
    margin: 0;
    padding: 0;
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 0 24px;
}
.du-steps li {
    padding: 24px 0;
    border-top: 2px solid var(--ink);
    display: flex;
    flex-direction: column;
    gap: 8px;
}
.du-gallery {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 10px;
}

/* reviews */
.du-grid3 {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 28px;
}
.du-review {
    margin: 0;
    display: flex;
    flex-direction: column;
    gap: 14px;
    padding-top: 20px;
    border-top: 1px solid #44403c;
}
.du-review blockquote {
    margin: 0;
    font-size: 18px;
    line-height: 1.5;
}
.du-review figcaption {
    font-size: 14px;
}
.du-stars {
    display: flex;
    gap: 3px;
    color: var(--muted);
}
.du-stars .on {
    color: var(--acc);
}

/* visit */
.du-visit {
    display: grid;
    grid-template-columns: minmax(0, 1.3fr) minmax(0, 1fr);
    border: 2px solid var(--ink);
}
.du-visit.solo {
    grid-template-columns: minmax(0, 1fr);
}
.du-visit.solo .du-visit__card {
    border-left: 0;
    max-width: 720px;
}
.du-map {
    min-height: 460px;
    position: relative;
}
.du-map > * {
    position: absolute;
    inset: 0;
}
.du-visit__card {
    padding: 40px;
    display: flex;
    flex-direction: column;
    gap: 22px;
    border-left: 2px solid var(--ink);
}
.du-addr {
    display: flex;
    flex-direction: column;
    gap: 6px;
    font-size: 16px;
}
.du-addr b {
    font-weight: 600;
}
.du-hours__row {
    display: flex;
    justify-content: space-between;
    gap: 16px;
    padding: 11px 0;
    border-bottom: 1px solid var(--line);
    font-size: 15px;
}
.du-hours__row span:last-child {
    text-align: right;
}

/* faq */
.du-faq {
    border-top: 1.5px solid var(--ink);
    padding: 18px 0;
}
.du-faq summary {
    font: 600 17px/1.4 var(--font);
    cursor: pointer;
}
.du-faq p {
    margin-top: 10px;
    font-size: 15.5px;
}

/* footer */
.du-foot {
    background: var(--ink);
    color: #d6d3d1;
    padding: 40px 0 48px;
    font-size: 14.5px;
}
.du-foot__in {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    gap: 20px 40px;
}
.du-foot__col {
    display: flex;
    flex-direction: column;
    gap: 4px;
}
.du-foot__name {
    font: 800 22px/1 var(--font);
    font-stretch: 75%;
    text-transform: uppercase;
    color: #fff;
    margin-bottom: 4px;
}
.du-foot__links {
    display: flex;
    flex-wrap: wrap;
    gap: 10px 18px;
    align-items: flex-end;
}
.du-foot__links a {
    color: #fff;
}
.du-made {
    text-decoration: none;
    opacity: 0.75;
}

.du-sticky {
    position: sticky;
    bottom: 0;
    z-index: 10;
    display: grid;
    grid-auto-flow: column;
    grid-auto-columns: minmax(0, 1fr);
    background: #fff;
    border-top: 2px solid var(--ink);
    padding-bottom: env(safe-area-inset-bottom);
}
.du-sticky a {
    display: flex;
    align-items: center;
    justify-content: center;
    height: 56px;
    text-decoration: none;
    font: 700 15px/1 var(--font);
}
.du-sticky__call + .du-sticky__wa {
    border-left: 2px solid var(--ink);
}
.du-sticky__wa {
    background: var(--ink);
    color: #fff !important;
}

.du-mob {
    display: none;
}
/* Tablets: the section links move into the menu, so the name and the main button keep their room. */
@media (max-width: 1023px) {
    .du-facts,
    .du-cta,
    .du-h1 small {
        max-width: 45vw;
    }
    .du-hero__grid {
        min-height: 540px;
    }
    .du-window {
        height: 66%;
    }
    .du {
        --px: 32px;
    }
    .du-nav.du-desk {
        display: none !important;
    }
    .du-menu.du-mob {
        display: block;
    }
    .du-split {
        grid-template-columns: minmax(0, 1fr);
    }
}
@media (max-width: 760px) {
    .du-btn {
        white-space: normal;
        text-align: center;
        line-height: 1.2;
    }
    .du {
        --px: 20px;
        --sec: 48px;
    }
    .du-desk {
        display: none !important;
    }
    .du-mob {
        display: block;
    }
    .du-sticky.du-mob {
        display: grid;
    }
    .du-hero__grid,
    .du-split {
        grid-template-columns: minmax(0, 1fr);
        gap: 32px;
    }
    .du-brand__name {
        font-size: 21px;
    }
    .du-btn--lg {
        flex: 1 1 auto;
    }
    .du-products {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }
    .du-product__ask {
        white-space: normal;
        text-align: center;
        line-height: 1.2;
        padding: 0 8px;
    }
    .du-chips {
        flex-wrap: nowrap;
        overflow-x: auto;
        margin: 0 calc(-1 * var(--px));
        padding: 0 var(--px) 4px;
        scrollbar-width: none;
    }
    .du-chips button {
        flex-shrink: 0;
    }
    .du-grid3 {
        grid-template-columns: minmax(0, 1fr);
    }
    .du-gallery {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .du-visit {
        grid-template-columns: minmax(0, 1fr);
    }
    .du-map {
        min-height: 260px;
    }
    .du-visit__card {
        border-left: 0;
        border-top: 2px solid var(--ink);
        padding: 24px 20px;
    }
    .du-visit.solo .du-visit__card {
        border-top: 0;
    }
    .du-foot {
        padding-bottom: 28px;
    }
    .du-facts,
    .du-h1 small {
        max-width: none;
    }
    .du-hero {
        background: #fff;
        padding: 0;
    }
    .du-hero__grid {
        display: flex;
        flex-direction: column;
        align-items: stretch;
        min-height: 0;
    }
    /* on a phone the poster's colour comes first, edge to edge */
    .du-window,
    .du-window.ss--photo {
        order: -1;
        height: auto;
        aspect-ratio: 1.22;
        margin: 0 calc(var(--px) * -1);
        background: var(--acc);
    }
    .du-window.ss--scene {
        padding: 26px var(--px) 34px;
        box-sizing: border-box;
    }
    .du-hero__copy {
        padding: 0 0 36px;
        gap: 16px;
    }
    .du-h1 {
        font-size: clamp(56px, 17vw, 76px);
        margin-top: -20px;
    }
    .deva .du-h1 {
        margin-top: 20px;
    }
    .du-h1 small {
        margin-top: 14px;
        font-size: 16px;
    }
    /* the bar at the bottom of the screen has the same buttons */
    .du-hero .du-cta {
        display: none;
    }
    .du-offer {
        justify-content: flex-start;
    }
    .du-about {
        grid-template-columns: minmax(0, 1fr);
        gap: 28px;
    }
    .du-products {
        gap: 26px 12px;
    }
    .du-product .du-small,
    .du-product__ask {
        display: none;
    }
    .du-product__name {
        font-size: 16px;
    }
    .du-product__price span {
        font-size: 22px;
    }
}
</style>
