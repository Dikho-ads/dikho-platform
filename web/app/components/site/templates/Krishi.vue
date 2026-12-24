<script setup lang="ts">
// Krishi: farm shops, nurseries, produce. A morning field: the sun behind the goods, furrows running up to them.
import { prettyPhone, stars, trackTap, useSiteCopy, type PublicSite, type SiteLang } from '~/utils/site';
import type { SiteWordKey } from '~/utils/site-words';

const props = defineProps<{ site: PublicSite }>();
const s = computed(() => props.site);
const show = useSiteShow(() => props.site);

const WORDS: Record<string, Record<SiteLang, string>> = {
    callLocal: { en: 'Call', hi: 'फ़ोन', mr: 'फोन' },
};
/** Words that depend on the kind of business (site-words.ts): this design only styles them. */
const FROM_TYPE: Record<string, SiteWordKey> = {
    navProducts: 'productsNav',
    navServices: 'servicesNav',
    navVisit: 'visitNav',
    askStock: 'cta',
    productsTitle: 'productsTitle',
    servicesTitle: 'servicesTitle',
    whyTitle: 'whyTitle',
    stepsTitle: 'stepsTitle',
    brandsTitle: 'brandsTitle',
    reviewsTitle: 'reviewsTitle',
    photosTitle: 'photosTitle',
    visitTitle: 'visitTitle',
    faqTitle: 'faqTitle',
};
const t = useSiteCopy(props.site, WORDS, FROM_TYPE);

/** The second language line under each heading: only on an English site, in the shop's own Indian language. */
const localLang = computed<SiteLang>(() => (s.value.languages.find((l) => l !== 'en') as SiteLang) || 'mr');

const place = computed(() => [s.value.address.area, s.value.address.city].filter(Boolean).join(', '));
const brandSub = computed(() => s.value.name_local || [s.value.type.label, s.value.address.city].filter(Boolean).join(' · '));
const phone = computed(() => s.value.contact.phone || s.value.contact.whatsapp);
const hasContact = computed(() => !!(s.value.contact.tel_link || s.value.contact.whatsapp_link));
const year = new Date().getFullYear();
const tap = (kind: 'call' | 'whatsapp' | 'directions') => trackTap(s.value.slug, kind);
</script>

<template>
    <div class="kr" :style="show.vars" :lang="s.locale">
        <header class="kr-head">
            <div class="kr-wrap kr-head__in">
                <a href="#top" class="kr-brand">
                    <img v-if="s.logo_url" :src="s.logo_url" alt="" class="kr-logo" width="40" height="40" />
                    <svg v-else-if="s.type.group === 'agriculture'" class="kr-logo" width="40" height="40" viewBox="0 0 40 40" aria-hidden="true"><circle cx="20" cy="20" r="19" style="fill: var(--bg)"></circle><path d="M20 31V14M20 20c-5 0-8-3-8-7 5 0 8 3 8 7zM20 17c5 0 8-3 8-7-5 0-8 3-8 7z" stroke-width="1.5" stroke-linejoin="round" style="fill: var(--acc); stroke: var(--acc)"></path></svg>
                    <span class="kr-brand__txt">
                        <span class="kr-brand__name">{{ s.name }}</span>
                        <span class="kr-brand__sub" :lang="s.name_local ? localLang : undefined">{{ brandSub }}</span>
                    </span>
                </a>
                <nav class="kr-nav kr-desk" aria-label="Sections">
                    <a v-if="s.products.length" href="#products">{{ t('navProducts') }}</a>
                    <a v-if="s.services.length" href="#services">{{ t('navServices') }}</a>
                    <a href="#visit">{{ t('navVisit') }}</a>
                </nav>
                <a v-if="s.contact.tel_link" :href="s.contact.tel_link" class="kr-btn kr-btn--cream kr-desk" @click="tap('call')">{{ t('callNumber', { phone: prettyPhone(phone) }) }}</a>
                <details class="kr-menu kr-mob">
                    <summary :aria-label="t('openMenu')">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"></path></svg>
                    </summary>
                    <nav class="kr-menu__list">
                        <a v-if="s.products.length" href="#products">{{ t('navProducts') }}</a>
                        <a v-if="s.services.length" href="#services">{{ t('navServices') }}</a>
                        <a href="#visit">{{ t('navVisit') }}</a>
                        <a href="#enquire">{{ t('enquireTitle') }}</a>
                    </nav>
                </details>
            </div>
        </header>

        <section id="top" class="kr-hero">
            <div class="kr-wrap kr-hero__grid">
                <div class="kr-hero__copy">
                    <h1 class="kr-h1"><span class="sk-vh">{{ s.name }}: </span>{{ show.hero.big }} <small>{{ show.hero.small }}</small></h1>
                    <SiteFacts :site="s" :t="t" class="kr-facts" />
                    <div class="kr-cta">
                        <a v-if="s.contact.whatsapp_link" :href="s.contact.whatsapp_link" class="kr-btn kr-btn--acc kr-btn--lg" @click="tap('whatsapp')"><svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4a8 8 0 0 0-6.9 12L4 20l4.1-1.1A8 8 0 1 0 12 4Z"></path></svg>{{ t('askStock') }}</a>
                        <a v-if="s.contact.tel_link" :href="s.contact.tel_link" class="kr-btn kr-btn--line kr-btn--lg" @click="tap('call')">{{ t('callNumber', { phone: prettyPhone(phone) }) }}</a>
                    </div>
                </div>
                <div class="kr-morning">
                    <SiteStage :view="show.stage" :name="s.name" :max="1" class="kr-stage" />
                </div>
            </div>
            <svg class="kr-field" viewBox="0 0 1440 170" preserveAspectRatio="none" aria-hidden="true">
                <path d="M0 40C260 6 520 0 820 10s440 14 620 34v126H0z" fill="color-mix(in srgb, var(--acc) 30%, #55902f)" />
                <path v-for="x in 15" :key="x" :d="`M${700 + x * 26} 9L${x * 260 - 1280} 170h120L${708 + x * 26} 9z`" fill="var(--soil)" opacity=".34" />
            </svg>
        </section>

        <div v-if="s.offer" class="kr-wrap kr-offer">
            <SiteOffer :site="s" :t="t" />
        </div>

        <section v-if="s.products.length" id="products" class="kr-sec kr-sec--paper">
            <div class="kr-wrap kr-stack">
                <h2 class="kr-h2">{{ t('productsTitle') }}</h2>
                <div class="kr-products">
                    <article v-for="(p, i) in s.products" :key="p.id" class="kr-product">
                        <div class="kr-product__img">
                            <SiteArt :photo="p.image_url" :art="show.products[i]!" :name="p.name" />
                            <span v-if="p.offer" class="kr-product__tag">{{ p.offer }}</span>
                        </div>
                        <h3 class="kr-product__name">{{ p.name }}</h3>
                        <span v-if="p.price" class="kr-product__price">{{ p.price }} <s v-if="p.mrp">{{ p.mrp }}</s></span>
                        <p v-if="p.description" class="kr-product__txt">{{ p.description }}</p>
                    </article>
                </div>
            </div>
        </section>

        <section v-if="s.services.length" id="services" class="kr-sec">
            <div class="kr-wrap kr-stack">
                <h2 class="kr-h2">{{ t('servicesTitle') }}</h2>
                <SiteServices :items="s.services" :arts="show.services" />
            </div>
        </section>

        <section v-if="s.reviews.length" class="kr-sec kr-sec--green">
            <div class="kr-wrap kr-stack">
                <div class="kr-row">
                    <h2 class="kr-h2">{{ t('reviewsTitle') }}</h2>
                    <span v-if="s.rating" class="kr-onacc">{{ t('reviewsOn', { value: s.rating.value, source: s.rating.source, count: s.rating.count }) }}</span>
                </div>
                <div class="kr-grid3 sk-rail">
                    <figure v-for="(r, i) in s.reviews" :key="i" class="kr-card kr-review">
                        <div class="kr-stars" role="img" :aria-label="`${r.rating}/5`">
                            <svg v-for="(on, k) in stars(r.rating)" :key="k" width="18" height="18" viewBox="0 0 24 24" :class="{ on }" aria-hidden="true"><path fill="currentColor" d="M12 3.5l2.6 5.4 5.9.8-4.3 4.1 1 5.8L12 16.9 6.8 19.6l1-5.8L3.5 9.7l5.9-.8z"></path></svg>
                        </div>
                        <blockquote>{{ r.text }}</blockquote>
                        <figcaption class="kr-soft"><b>{{ r.name }}</b> · {{ r.source }} · {{ r.when }}</figcaption>
                    </figure>
                </div>
            </div>
        </section>

        <section v-if="s.highlights.length || s.about" id="about" class="kr-sec kr-sec--paper">
            <div class="kr-wrap kr-about" :class="{ solo: !s.highlights.length }">
                <div class="kr-about__copy">
                    <h2 class="kr-h2">{{ s.highlights.length ? t('whyTitle') : t('aboutTitle') }}</h2>
                    <p v-if="s.about">{{ s.about }}</p>
                    <p v-if="s.brands.length" class="kr-brandline">
                        <span>{{ t('brandsTitle') }}</span>
                        <b v-for="b in s.brands" :key="b">{{ b }}</b>
                    </p>
                </div>
                <SiteTicks v-if="s.highlights.length" :items="s.highlights" />
            </div>
        </section>

        <section v-if="s.gallery.length >= 3" class="kr-sec">
            <div class="kr-wrap kr-stack">
                <h2 class="kr-h2">{{ t('photosTitle') }}</h2>
                <div class="kr-gallery sk-rail">
                    <figure v-for="(g, i) in s.gallery" :key="i">
                        <img :src="g.url" :alt="g.caption || s.name" loading="lazy" />
                        <figcaption v-if="g.caption">{{ g.caption }}</figcaption>
                    </figure>
                </div>
            </div>
        </section>

        <section v-if="s.steps.length" class="kr-sec">
            <div class="kr-wrap kr-stack">
                <h2 class="kr-h2">{{ t('stepsTitle') }}</h2>
                <ol class="kr-steps sk-rail">
                    <li v-for="(st, i) in s.steps" :key="i" class="kr-step">
                        <span class="kr-step__no">{{ i + 1 }}</span>
                        <div>
                            <h3 class="kr-h3">{{ st.title }}</h3>
                            <p class="kr-body">{{ st.text }}</p>
                        </div>
                    </li>
                </ol>
            </div>
        </section>

        <section id="enquire" class="kr-sec kr-sec--paper">
            <div class="kr-wrap kr-enq">
                <div class="kr-title kr-enq__copy">
                    <h2 class="kr-h2">{{ t('enquireTitle') }}</h2>
                    <p class="kr-body">{{ t('enquireText') }}</p>
                </div>
                <SiteEnquiry :site="s" :t="t" />
            </div>
        </section>

        <section id="visit" class="kr-sec">
            <div class="kr-wrap kr-visit" :class="{ solo: !s.faqs.length }">
                <div class="kr-stack kr-stack--sm">
                    <h2 class="kr-h2">{{ t('visitTitle') }}</h2>
                    <div v-if="s.address.lat && s.address.lng" class="kr-map">
                        <SiteMap :lat="s.address.lat" :lng="s.address.lng" :label="`${s.name}, ${place}`" />
                    </div>
                    <span class="kr-addr">
                        <b>{{ s.address.line }}</b>
                        <span v-if="s.address.landmark" class="kr-soft">{{ t('landmark') }}: {{ s.address.landmark }}</span>
                    </span>
                    <a v-if="s.address.directions_url" :href="s.address.directions_url" class="kr-btn kr-btn--acc kr-self" target="_blank" rel="noopener" @click="tap('directions')">{{ t('directions') }}</a>
                    <div v-if="s.hours.length">
                        <div v-for="h in s.hours" :key="h.days" class="kr-hours__row">
                            <span class="kr-soft">{{ h.days }}</span><span>{{ h.time }}</span>
                        </div>
                    </div>
                </div>
                <div v-if="s.faqs.length" class="kr-stack kr-stack--sm">
                    <h2 class="kr-h2">{{ t('faqTitle') }}</h2>
                    <details v-for="(f, i) in s.faqs" :key="i" class="kr-faq">
                        <summary>{{ f.q }}</summary>
                        <p class="kr-body">{{ f.a }}</p>
                    </details>
                </div>
            </div>
        </section>

        <footer class="kr-foot">
            <div class="kr-wrap kr-foot__in">
                <span>
                    <b class="kr-foot__name">{{ s.name }}</b>
                    <template v-if="s.name_local"> ({{ s.name_local }})</template>
                    <template v-if="s.address.line"> · {{ s.address.line }}</template>
                    <template v-if="phone"> · +91 {{ prettyPhone(phone) }}</template>
                </span>
                <span class="kr-foot__links">
                    <a v-if="s.socials.instagram" :href="s.socials.instagram" rel="noopener" target="_blank">Instagram</a>
                    <a v-if="s.socials.facebook" :href="s.socials.facebook" rel="noopener" target="_blank">Facebook</a>
                    <a v-if="s.socials.youtube" :href="s.socials.youtube" rel="noopener" target="_blank">YouTube</a>
                    <a v-if="s.feedback_url" :href="s.feedback_url">{{ t('rateUs') }}</a>
                    <span>{{ t('allRights', { year, name: s.name }) }}</span>
                    <a href="/" class="kr-made">{{ t('madeWith') }}</a>
                </span>
            </div>
        </footer>

        <div v-if="hasContact" class="kr-sticky kr-mob">
            <a v-if="s.contact.tel_link" :href="s.contact.tel_link" class="kr-btn kr-btn--line" @click="tap('call')">
                {{ t('call') }}<span v-if="s.locale === 'en'" :lang="localLang" class="kr-sticky__local">· {{ WORDS.callLocal![localLang] }}</span>
            </a>
            <a v-if="s.contact.whatsapp_link" :href="s.contact.whatsapp_link" class="kr-btn kr-btn--acc" @click="tap('whatsapp')">{{ t('whatsapp') }}</a>
        </div>
    </div>
</template>

<style scoped>
.kr {
    --bg: #f4eedc;
    --paper: #fffdf6;
    --fg: #2a2215;
    --body: #4a402c;
    --soft: #5e5442;
    --line: #e4dac0;
    --line2: #8a7a55;
    --acc: #3f6212;
    --acc-line: #5c7f2c;
    --soil: #5b3a1e;
    --sand: #e2c99a;
    --on-acc: #dde8c9;
    --acc-hover: #4d7716;
    --acc-pale: #e8f0d8;
    --sand-pale: #f1e4c8;
    --on-acc2: #e4edd6;
    --foot-ink: #d9cda8;
    --body: Hind, 'Noto Sans Devanagari', system-ui, sans-serif;
    --px: 56px;
    --sec: 80px;
    --head: Martel, Hind, 'Noto Sans Devanagari', serif;
    --body-font: Hind, 'Noto Sans Devanagari', system-ui, sans-serif;
    background: var(--bg);
    color: var(--fg);
    font: 400 17px/1.6 var(--body);
    min-height: 100vh;
    -webkit-font-smoothing: antialiased;
    --se-bg: #ffffff;
    --se-fg: var(--fg);
    --se-muted: var(--soft);
    --se-line: #d9cda8;
    --se-acc: var(--acc);
    --se-acc-fg: #ffffff;
    --se-radius: 10px;
    /* shared parts (SiteOffer, SiteServices, SiteTicks) */
    --sk-price: var(--acc);
    --so-bg: var(--soil);
    --so-fg: #fff;
    --so-tag: var(--sand);
    --so-tag-fg: var(--fg);
    --so-radius: 20px;
    --st-mark: var(--acc);
}
.kr a {
    color: inherit;
}
.kr p {
    margin: 0;
}
.kr-wrap {
    max-width: 1240px;
    margin: 0 auto;
    padding: 0 var(--px);
    box-sizing: border-box;
}
.kr-soft {
    color: var(--soft);
    font-size: 15px;
}
.kr-body {
    color: var(--body);
    font-size: 16px;
    line-height: 1.6;
}
.kr-stack {
    display: flex;
    flex-direction: column;
    gap: 30px;
}
.kr-stack--sm {
    gap: 16px;
}
.kr-row {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: flex-end;
    gap: 12px 16px;
}
.kr-h1 {
    margin: 0;
    font: 800 clamp(44px, 5.7vw, 82px) / 1.08 var(--head);
    letter-spacing: -0.015em;
    text-wrap: balance;
}
.kr-h2 {
    margin: 0;
    font: 800 clamp(28px, 2.7vw, 38px) / 1.25 var(--head);
}
.kr-h3 {
    margin: 0;
    font: 700 19px/1.3 var(--body);
}
.kr-title {
    display: flex;
    flex-direction: column;
    gap: 4px;
}
.kr-title > span {
    font-weight: 500;
    font-size: 16px;
    line-height: 1.4;
    color: var(--soft);
}

/* header */
.kr-head {
    background: var(--acc);
    color: #fff;
    position: sticky;
    top: 0;
    z-index: 10;
}
.kr-head__in {
    display: flex;
    align-items: center;
    gap: 24px;
    padding-top: 12px;
    padding-bottom: 12px;
}
.kr-brand {
    display: flex;
    align-items: center;
    gap: 12px;
    text-decoration: none;
    min-width: 0;
}
.kr-logo {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    object-fit: cover;
    flex-shrink: 0;
}
.kr-brand__txt {
    display: flex;
    flex-direction: column;
    gap: 1px;
    min-width: 0;
}
.kr-brand__name {
    font-weight: 700;
    font-size: 19px;
    line-height: 1.15;
}
.kr-brand__sub {
    font-weight: 500;
    font-size: 13.5px;
    line-height: 1.25;
    color: var(--on-acc);
}
.kr-nav {
    display: flex;
    gap: 24px;
    margin-left: auto;
    font-weight: 500;
    font-size: 16px;
}
.kr-nav a {
    color: #fff;
    text-decoration: none;
}
.kr-nav a:hover {
    text-decoration: underline;
    text-underline-offset: 4px;
}
.kr-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 9px;
    min-height: 48px;
    padding: 0 20px;
    border-radius: 10px;
    text-decoration: none;
    font: 600 16px/1 var(--body);
    white-space: nowrap;
}
.kr-btn--lg {
    min-height: 56px;
    padding: 0 24px;
    font-size: 17px;
}
.kr-btn--acc {
    background: var(--acc);
    color: #fff !important;
}
.kr-btn--acc:hover {
    background: var(--acc-hover);
}
.kr-btn--line {
    border: 1.5px solid var(--line2);
    color: var(--fg);
}
.kr-btn--line:hover {
    background: rgba(138, 122, 85, 0.1);
}
.kr-btn--cream {
    background: var(--bg);
    color: var(--fg) !important;
}
.kr-self {
    align-self: flex-start;
}
.kr-menu {
    margin-left: auto;
    position: relative;
}
.kr-menu summary {
    list-style: none;
    width: 44px;
    height: 44px;
    border-radius: 8px;
    border: 1px solid var(--acc-line);
    display: grid;
    place-items: center;
    cursor: pointer;
}
.kr-menu summary::-webkit-details-marker {
    display: none;
}
.kr-menu__list {
    position: absolute;
    right: 0;
    top: 52px;
    background: var(--paper);
    color: var(--fg);
    border: 1px solid var(--line);
    border-radius: 12px;
    padding: 6px;
    display: flex;
    flex-direction: column;
    min-width: 220px;
    box-shadow: 0 12px 30px rgba(42, 34, 21, 0.15);
}
.kr-menu__list a {
    padding: 12px 14px;
    border-radius: 8px;
    text-decoration: none;
    font-weight: 500;
}
.kr-menu__list a:hover {
    background: var(--bg);
}

/* hero: a morning field */
.kr-h1 small {
    display: block;
    margin-top: 22px;
    font: 500 18.5px/1.45 var(--body-font);
    letter-spacing: 0;
    text-transform: none;
    color: var(--body);
}
.kr-hero {
    position: relative;
    overflow: hidden;
    background: linear-gradient(var(--bg), color-mix(in srgb, var(--sand) 52%, #fff));
}
.kr-hero__grid {
    position: relative;
    z-index: 1;
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1.02fr);
    gap: 48px;
    align-items: center;
}
.kr-hero__copy {
    display: flex;
    flex-direction: column;
    gap: 28px;
    padding: 56px 0 190px;
}
.kr-facts {
    --sf-star: color-mix(in srgb, var(--sand) 42%, #c2700a);
}
.kr-cta {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
}
.kr-morning {
    align-self: end;
    padding-bottom: 62px;
    background: radial-gradient(circle at 50% 46%, color-mix(in srgb, var(--sand) 34%, #fff) 0 45%, transparent 45.4%);
}
.kr-stage {
    height: 520px;
    overflow: visible;
}
.kr-stage.ss--scene {
    padding-top: 44px;
    box-sizing: border-box;
}
.kr-stage.ss--scene > :deep(img) {
    object-position: 50% 100%;
}
.kr-stage.ss--photo {
    height: 470px;
    margin: 40px 0;
    border-radius: 28px;
    overflow: hidden;
}
.kr-field {
    position: absolute;
    left: 0;
    bottom: 0;
    width: 100%;
    height: 160px;
    display: block;
}
.kr-offer {
    padding-top: 40px;
}
.kr-brandline {
    display: flex;
    flex-wrap: wrap;
    align-items: baseline;
    gap: 6px 20px;
}
.kr-brandline b {
    font: 700 18px/1.3 var(--head);
}
.kr-onacc {
    color: var(--on-acc);
}

/* sections */
.kr-sec {
    padding: var(--sec) 0;
}
.kr-sec--paper {
    background: var(--paper);
}
.kr-sec--green {
    background: var(--acc);
    color: #fff;
}
.kr-sec--green .kr-title > span {
    color: var(--on-acc);
}
.kr-grid3 {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 14px;
}
.kr-card {
    border: 1px solid var(--line);
    border-radius: 16px;
    background: #fff;
}
.kr-products {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 36px 18px;
}
.kr-product {
    display: flex;
    flex-direction: column;
    gap: 5px;
    min-width: 0;
}
.kr-product__img {
    position: relative;
    aspect-ratio: 1;
    overflow: hidden;
    margin-bottom: 10px;
    border-radius: 22px;
    background: var(--sa-1);
}
.kr-product:nth-child(even) .kr-product__img {
    background: var(--sa-2);
}
.kr-product__img img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.kr-product__tag {
    position: absolute;
    left: 12px;
    top: 12px;
    background: var(--soil);
    color: #fff;
    font-weight: 600;
    font-size: 14px;
    line-height: 1;
    padding: 8px 12px;
    border-radius: 99px;
}
.kr-product__name {
    margin: 0;
    font-weight: 700;
    font-size: 18px;
    line-height: 1.3;
}
.kr-product__price {
    font-weight: 700;
    font-size: 21px;
    line-height: 1.2;
    color: var(--acc);
}
.kr-product__price s {
    font-size: 0.68em;
    font-weight: 400;
    opacity: 0.65;
}
.kr-product__txt {
    font-size: 15px;
    line-height: 1.45;
    opacity: 0.78;
}
.kr-about {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1.1fr);
    gap: 40px 72px;
    align-items: start;
}
.kr-about.solo {
    grid-template-columns: minmax(0, 760px);
}
.kr-about__copy {
    display: flex;
    flex-direction: column;
    gap: 18px;
}
.kr-about__copy p {
    font-size: 17px;
    line-height: 1.6;
    opacity: 0.85;
}
.kr-steps {
    margin: 0;
    padding: 0;
    list-style: none;
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
    gap: 14px;
}
.kr-step {
    display: flex;
    gap: 16px;
    align-items: flex-start;
    padding: 20px;
    border-radius: 16px;
    background: var(--paper);
    border: 1px solid var(--line);
}
.kr-step > div {
    display: flex;
    flex-direction: column;
    gap: 6px;
}
.kr-step__no {
    width: 44px;
    height: 44px;
    border-radius: 50%;
    flex-shrink: 0;
    display: grid;
    place-items: center;
    background: var(--acc);
    color: #fff;
    font: 800 20px/1 var(--head);
}
.kr-gallery {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
    gap: 12px;
}
.kr-gallery figure {
    margin: 0;
    aspect-ratio: 4 / 3;
    border-radius: 16px;
    overflow: hidden;
    position: relative;
}
.kr-gallery img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.kr-gallery figcaption {
    position: absolute;
    left: 12px;
    bottom: 12px;
    font-size: 13px;
    line-height: 1;
    background: var(--bg);
    padding: 7px 10px;
    border-radius: 99px;
}
.kr-review {
    margin: 0;
    padding: 22px;
    background: var(--paper);
    display: flex;
    flex-direction: column;
    gap: 12px;
}
.kr-review blockquote {
    margin: 0;
    font-size: 18px;
    line-height: 1.5;
    color: var(--fg);
}
.kr-review figcaption {
    margin-top: auto;
    font-size: 14px;
}
.kr-review b {
    color: var(--fg);
    font-weight: 600;
}
.kr-stars {
    display: flex;
    gap: 3px;
    color: var(--foot-ink);
}
.kr-stars .on {
    color: #b7791f;
}
.kr-enq {
    display: grid;
    grid-template-columns: minmax(0, 0.8fr) minmax(0, 1.2fr);
    gap: 64px;
    align-items: start;
}
.kr-enq__copy {
    gap: 8px;
}
.kr-enq__copy .kr-body {
    margin-top: 6px;
}
.kr-visit {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
    gap: 64px;
}
.kr-visit.solo {
    grid-template-columns: minmax(0, 1fr);
    max-width: 820px;
}
.kr-map {
    height: 300px;
    border-radius: 16px;
    overflow: hidden;
    border: 1px solid var(--line);
}
.kr-addr {
    display: flex;
    flex-direction: column;
    gap: 4px;
    font-size: 16px;
    line-height: 1.5;
}
.kr-addr b {
    font-weight: 600;
}
.kr-hours__row {
    display: flex;
    justify-content: space-between;
    gap: 16px;
    padding: 11px 0;
    border-bottom: 1px solid var(--line);
    font-size: 16px;
}
.kr-faq {
    background: var(--paper);
    border: 1px solid var(--line);
    border-radius: 12px;
    padding: 16px 18px;
}
.kr-faq summary {
    font-weight: 600;
    font-size: 16.5px;
    line-height: 1.4;
    cursor: pointer;
}
.kr-faq summary::marker {
    color: var(--acc);
}
.kr-faq p {
    margin-top: 10px;
    font-size: 15.5px;
}

.kr-foot {
    background: var(--fg);
    color: var(--foot-ink);
    padding: 32px 0 40px;
    font-size: 14.5px;
    line-height: 1.6;
}
.kr-foot__in {
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.kr-foot__name {
    color: #fff;
}
.kr-foot__links {
    display: flex;
    flex-wrap: wrap;
    gap: 8px 18px;
}
.kr-foot__links a {
    color: #fff;
}
.kr-made {
    text-decoration: none;
    opacity: 0.75;
}

.kr-sticky {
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
.kr-sticky .kr-btn {
    min-height: 52px;
}
.kr-sticky__local {
    margin-left: -3px;
}

.kr-mob {
    display: none;
}
@media (max-width: 1000px) {
    .kr-grid3 {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}
/* Tablets: the section links move into the menu, so the name and the main button keep their room. */
@media (max-width: 1023px) {
    .kr {
        --px: 32px;
    }
    .kr-nav.kr-desk {
        display: none !important;
    }
    .kr-menu.kr-mob {
        display: block;
    }
}
@media (max-width: 760px) {
    .kr-btn {
        white-space: normal;
        text-align: center;
        line-height: 1.2;
    }
    .kr {
        --px: 20px;
        --sec: 48px;
    }
    .kr-desk {
        display: none !important;
    }
    .kr-mob {
        display: block;
    }
    .kr-sticky.kr-mob {
        display: grid;
    }
    .kr-brand__name {
        font-size: 17px;
    }
    .kr-hero__grid,
    .kr-visit,
    .kr-enq {
        grid-template-columns: minmax(0, 1fr);
        gap: 28px;
    }
    .kr-grid3 {
        grid-template-columns: minmax(0, 1fr);
    }
    .kr-map {
        height: 220px;
    }
    .kr-foot {
        padding-bottom: 28px;
    }
    .kr-hero__grid,
    .kr-about {
        grid-template-columns: minmax(0, 1fr);
        gap: 8px;
    }
    .kr-about {
        gap: 28px;
    }
    .kr-hero__copy {
        padding: 26px 0 0;
        gap: 16px;
    }
    .kr-h1 small {
        margin-top: 12px;
        font-size: 16px;
    }
    /* the bar at the bottom of the screen has the same buttons */
    .kr-hero .kr-cta {
        display: none;
    }
    .kr-morning {
        padding-bottom: 26px;
    }
    .kr-stage {
        height: auto;
        aspect-ratio: 1.22;
    }
    .kr-stage.ss--scene {
        padding-top: 14px;
    }
    .kr-stage.ss--photo {
        height: auto;
        margin: 14px 0 20px;
    }
    .kr-field {
        height: 92px;
    }
    .kr-offer {
        padding-top: 28px;
    }
    .kr-products {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 24px 12px;
    }
    .kr-product__txt {
        display: none;
    }
}
</style>
