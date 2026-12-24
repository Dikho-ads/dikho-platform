<script setup lang="ts">
// Forge: makers, dealers, agencies. A drawing sheet: the product between crop marks and measuring lines, the facts in a plain row below.
import { prettyPhone, stars, trackTap, useSiteCopy, type PublicSite } from '~/utils/site';
import type { SiteWordKey } from '~/utils/site-words';

const props = defineProps<{ site: PublicSite }>();
const s = computed(() => props.site);
const show = useSiteShow(() => props.site);

/** Words that depend on the kind of business (site-words.ts): this design only styles them. */
const FROM_TYPE: Record<string, SiteWordKey> = {
    navCapability: 'servicesNav',
    navProducts: 'productsNav',
    navPlant: 'visitNav',
    quote: 'ctaHead',
    quoteLong: 'cta',
    callSales: 'callPlace',
    capabilityTitle: 'servicesTitle',
    productsTitle: 'productsTitle',
    brandsLabel: 'brandsTitle',
    whyTitle: 'whyTitle',
    stepsTitle: 'stepsTitle',
    rfqTitle: 'enquireBand',
    rfqText: 'enquireBandText',
    whatsappTo: 'whatsappTo',
    plantTitle: 'photosTitle',
    faqTitle: 'faqTitle',
    gallery: 'photosTitle',
    reviews: 'reviewsTitle',
};
const t = useSiteCopy(props.site, {
    navProcess: { en: 'Process', hi: 'प्रक्रिया', mr: 'प्रक्रिया' },
    factEstablished: { en: 'Established', hi: 'स्थापना', mr: 'स्थापना' },
    factLocation: { en: 'Location', hi: 'जगह', mr: 'ठिकाण' },
    factHours: { en: 'Working hours', hi: 'काम का समय', mr: 'कामाची वेळ' },
}, FROM_TYPE);

const place = computed(() => [s.value.address.area, s.value.address.city].filter(Boolean).join(', '));
const sub = computed(() => [s.value.type.label, place.value].filter(Boolean).join(' · '));
const phone = computed(() => s.value.contact.phone || s.value.contact.whatsapp);
const hasContact = computed(() => !!(s.value.contact.tel_link || s.value.contact.whatsapp_link));
/** The row of facts under the hero, only from real fields. */
const facts = computed(() => {
    const out: { k: string; v: string }[] = [];
    if (s.value.since_year) out.push({ k: t('factEstablished'), v: String(s.value.since_year) });
    if (place.value) out.push({ k: t('factLocation'), v: place.value });
    if (s.value.hours[0]) out.push({ k: t('factHours'), v: `${s.value.hours[0].days}, ${s.value.hours[0].time}` });
    return out;
});

const year = new Date().getFullYear();
const tap = (kind: 'call' | 'whatsapp' | 'directions') => trackTap(s.value.slug, kind);
</script>

<template>
    <div class="fo" :style="show.vars" :lang="s.locale">
        <header class="fo-head">
            <div class="fo-wrap fo-head__in">
                <a href="#top" class="fo-brand">
                    <img v-if="s.logo_url" :src="s.logo_url" alt="" class="fo-logo" width="36" height="36" />
                    <svg v-else-if="s.type.group === 'industrial' || s.type.group === 'construction'" class="fo-logo" width="36" height="36" viewBox="0 0 36 36" aria-hidden="true"><rect x="1" y="1" width="34" height="34" style="fill: var(--ink)"></rect><circle cx="18" cy="18" r="8" fill="none" stroke="#FFFFFF" stroke-width="3"></circle><path d="M18 4v6M18 26v6M4 18h6M26 18h6" stroke-width="3" style="stroke: var(--acc)"></path></svg>
                    <span class="fo-brand__txt">
                        <span class="fo-brand__name">{{ s.name }}</span>
                        <span class="fo-brand__sub">{{ sub }}</span>
                    </span>
                </a>
                <nav class="fo-nav fo-desk" aria-label="Sections">
                    <a v-if="s.services.length" href="#capability">{{ t('navCapability') }}</a>
                    <a v-if="s.products.length" href="#products">{{ t('navProducts') }}</a>
                    <a v-if="s.steps.length" href="#process">{{ t('navProcess') }}</a>
                    <a href="#plant">{{ t('navPlant') }}</a>
                </nav>
                <a href="#enquire" class="fo-btn fo-btn--acc fo-desk">{{ t('quote') }}</a>
                <details class="fo-menu fo-mob">
                    <summary :aria-label="t('openMenu')">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"></path></svg>
                    </summary>
                    <nav class="fo-menu__list">
                        <a v-if="s.services.length" href="#capability">{{ t('navCapability') }}</a>
                        <a v-if="s.products.length" href="#products">{{ t('navProducts') }}</a>
                        <a v-if="s.steps.length" href="#process">{{ t('navProcess') }}</a>
                        <a href="#plant">{{ t('navPlant') }}</a>
                        <a href="#enquire">{{ t('quote') }}</a>
                    </nav>
                </details>
            </div>
        </header>

        <section id="top" class="fo-hero">
            <div class="fo-wrap fo-hero__grid">
                <div class="fo-hero__copy">
                    <h1 class="fo-h1"><span class="sk-vh">{{ s.name }}: </span>{{ show.hero.big }} <small>{{ show.hero.small }}</small></h1>
                    <SiteFacts :site="s" :t="t" class="fo-facts2" />
                    <div class="fo-cta">
                        <a v-if="s.contact.whatsapp_link" :href="s.contact.whatsapp_link" class="fo-btn fo-btn--acc fo-btn--lg" @click="tap('whatsapp')"><svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4a8 8 0 0 0-6.9 12L4 20l4.1-1.1A8 8 0 1 0 12 4Z"></path></svg>{{ t('quoteLong') }}</a>
                        <a v-if="s.contact.tel_link" :href="s.contact.tel_link" class="fo-btn fo-btn--line fo-btn--lg" @click="tap('call')">{{ t('callNumber', { phone: prettyPhone(phone) }) }}</a>
                    </div>
                </div>
                <div class="fo-sheet">
                    <i class="fo-crop" aria-hidden="true"></i>
                    <SiteStage :view="show.stage" :name="s.name" :max="1" class="fo-stage" />
                    <i class="fo-dim" aria-hidden="true"></i><i class="fo-dim fo-dim--v" aria-hidden="true"></i>
                </div>
            </div>
            <div v-if="facts.length" class="fo-wrap">
                <dl class="fo-facts">
                    <div v-for="f in facts" :key="f.k">
                        <dt>{{ f.k }}</dt>
                        <dd>{{ f.v }}</dd>
                    </div>
                </dl>
            </div>
        </section>

        <div v-if="s.offer" class="fo-wrap fo-offer">
            <SiteOffer :site="s" :t="t" />
        </div>

        <section v-if="s.products.length" id="products" class="fo-sec">
            <div class="fo-wrap fo-stack">
                <h2 class="fo-h2">{{ t('productsTitle') }}</h2>
                <div class="fo-parts">
                    <article v-for="(p, i) in s.products" :key="p.id" class="fo-part">
                        <div class="fo-part__img">
                            <SiteArt :photo="p.image_url" :art="show.products[i]!" :name="p.name" />
                            <span v-if="p.offer" class="fo-part__tag">{{ p.offer }}</span>
                        </div>
                        <h3 class="fo-part__name">{{ p.name }}</h3>
                        <span v-if="p.price" class="fo-part__price">{{ p.price }} <s v-if="p.mrp">{{ p.mrp }}</s></span>
                        <p v-if="p.description" class="fo-part__txt">{{ p.description }}</p>
                    </article>
                </div>
                <p v-if="s.brands.length" class="fo-chips">
                    <span class="fo-chips__label">{{ t('brandsLabel') }}</span>
                    <span v-for="b in s.brands" :key="b" class="fo-chip">{{ b }}</span>
                </p>
            </div>
        </section>

        <div v-if="!s.products.length && s.brands.length" class="fo-wrap fo-chips fo-chips--solo">
            <span class="fo-chips__label">{{ t('brandsLabel') }}</span>
            <span v-for="b in s.brands" :key="b" class="fo-chip">{{ b }}</span>
        </div>

        <section v-if="s.services.length" id="capability" class="fo-sec fo-sec--white">
            <div class="fo-wrap fo-stack">
                <h2 class="fo-h2">{{ t('capabilityTitle') }}</h2>
                <SiteServices :items="s.services" :arts="show.services" />
            </div>
        </section>

        <section v-if="s.reviews.length" class="fo-sec">
            <div class="fo-wrap fo-stack">
                <div class="fo-row">
                    <h2 class="fo-h2">{{ t('reviews') }}</h2>
                    <span v-if="s.rating" class="fo-mono fo-muted">{{ t('reviewsOn', { value: s.rating.value, source: s.rating.source, count: s.rating.count }) }}</span>
                </div>
                <div class="fo-reviews sk-rail">
                    <figure v-for="(r, i) in s.reviews" :key="i" class="fo-review">
                        <div class="fo-stars" role="img" :aria-label="`${r.rating}/5`">
                            <svg v-for="(on, k) in stars(r.rating)" :key="k" width="14" height="14" viewBox="0 0 24 24" :class="{ on }" aria-hidden="true"><path fill="currentColor" d="M12 3.5l2.6 5.4 5.9.8-4.3 4.1 1 5.8L12 16.9 6.8 19.6l1-5.8L3.5 9.7l5.9-.8z"></path></svg>
                        </div>
                        <blockquote>{{ r.text }}</blockquote>
                        <figcaption class="fo-mono fo-muted">{{ r.name }} · {{ r.source }} · {{ r.when }}</figcaption>
                    </figure>
                </div>
            </div>
        </section>

        <section v-if="s.highlights.length || s.about" id="about" class="fo-sec fo-sec--white">
            <div class="fo-wrap fo-about" :class="{ solo: !s.highlights.length }">
                <div class="fo-about__copy">
                    <h2 class="fo-h2">{{ s.highlights.length ? t('whyTitle') : t('aboutTitle') }}</h2>
                    <p v-if="s.about">{{ s.about }}</p>
                </div>
                <SiteTicks v-if="s.highlights.length" :items="s.highlights" />
            </div>
        </section>

        <section v-if="s.gallery.length >= 3" class="fo-sec">
            <div class="fo-wrap fo-stack">
                <h2 class="fo-h2">{{ t('gallery') }}</h2>
                <div class="fo-gallery">
                    <figure v-for="(g, i) in s.gallery" :key="i">
                        <img :src="g.url" :alt="g.caption || s.name" loading="lazy" />
                        <figcaption v-if="g.caption" class="fo-mono">{{ g.caption }}</figcaption>
                    </figure>
                </div>
            </div>
        </section>

        <section v-if="s.steps.length" id="process" class="fo-sec fo-sec--ink">
            <div class="fo-wrap fo-stack">
                <h2 class="fo-h2">{{ t('stepsTitle') }}</h2>
                <ol class="fo-steps sk-rail">
                    <li v-for="(st, i) in s.steps" :key="i">
                        <span class="fo-steps__no">{{ i + 1 }}</span>
                        <h3 class="fo-h3">{{ st.title }}</h3>
                        <p>{{ st.text }}</p>
                    </li>
                </ol>
            </div>
        </section>

        <section id="enquire" class="fo-sec fo-sec--blue">
            <div class="fo-wrap fo-rfq">
                <div class="fo-rfq__copy">
                    <h2 class="fo-h2">{{ t('rfqTitle') }}</h2>
                    <p>{{ t('rfqText') }}</p>
                    <a v-if="s.contact.whatsapp_link" :href="s.contact.whatsapp_link" class="fo-rfq__wa" @click="tap('whatsapp')">
                        {{ t('whatsappTo', { phone: prettyPhone(s.contact.whatsapp || phone) }) }}
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"></path></svg>
                    </a>
                </div>
                <div class="fo-rfq__form">
                    <SiteEnquiry :site="s" :t="t" />
                </div>
            </div>
        </section>

        <section id="plant" class="fo-sec">
            <div class="fo-wrap fo-visit" :class="{ solo: !s.faqs.length }">
                <div class="fo-stack fo-stack--sm">
                    <h2 class="fo-h2">{{ t('plantTitle') }}</h2>
                    <div v-if="s.address.lat && s.address.lng" class="fo-map">
                        <SiteMap :lat="s.address.lat" :lng="s.address.lng" :label="`${s.name}, ${place}`" />
                    </div>
                    <span class="fo-addr">
                        <b>{{ s.address.line }}</b>
                        <span v-if="s.address.landmark" class="fo-muted">{{ t('landmark') }}: {{ s.address.landmark }}</span>
                    </span>
                    <a v-if="s.address.directions_url" :href="s.address.directions_url" class="fo-btn fo-btn--ink fo-self" target="_blank" rel="noopener" @click="tap('directions')">{{ t('directions') }}</a>
                    <div v-if="s.hours.length">
                        <div v-for="h in s.hours" :key="h.days" class="fo-hours__row">
                            <span class="fo-muted">{{ h.days }}</span><span class="fo-mono">{{ h.time }}</span>
                        </div>
                    </div>
                </div>
                <div v-if="s.faqs.length" class="fo-stack fo-stack--sm">
                    <h2 class="fo-h2">{{ t('faqTitle') }}</h2>
                    <div>
                        <details v-for="(f, i) in s.faqs" :key="i" class="fo-faq">
                            <summary>{{ f.q }}</summary>
                            <p class="fo-body">{{ f.a }}</p>
                        </details>
                    </div>
                </div>
            </div>
        </section>

        <footer class="fo-foot">
            <div class="fo-wrap fo-foot__in">
                <span>
                    <b class="fo-foot__name">{{ s.name }}</b>
                    <template v-if="s.address.line"> · {{ s.address.line }}</template>
                    <template v-if="phone"> · +91 {{ prettyPhone(phone) }}</template>
                </span>
                <span class="fo-foot__links">
                    <a v-if="s.socials.website" :href="s.socials.website" rel="noopener" target="_blank">Website</a>
                    <a v-if="s.socials.instagram" :href="s.socials.instagram" rel="noopener" target="_blank">Instagram</a>
                    <a v-if="s.socials.facebook" :href="s.socials.facebook" rel="noopener" target="_blank">Facebook</a>
                    <a v-if="s.socials.youtube" :href="s.socials.youtube" rel="noopener" target="_blank">YouTube</a>
                    <a v-if="s.feedback_url" :href="s.feedback_url">{{ t('rateUs') }}</a>
                    <span>{{ t('allRights', { year, name: s.name }) }}</span>
                    <a href="/" class="fo-made">{{ t('madeWith') }}</a>
                </span>
            </div>
        </footer>

        <div v-if="hasContact" class="fo-sticky fo-mob">
            <a v-if="s.contact.tel_link" :href="s.contact.tel_link" @click="tap('call')">{{ t('callSales') }}</a>
            <a v-if="s.contact.whatsapp_link" :href="s.contact.whatsapp_link" class="acc" @click="tap('whatsapp')">{{ t('whatsapp') }}</a>
        </div>
    </div>
</template>

<style scoped>
.fo {
    --bg: #f4f4f2;
    --white: #ffffff;
    --ink: #111827;
    --body: #374151;
    --muted: #4b5563;
    --line: #dcdcd8;
    --line2: #e8e8e4;
    --acc: #0047ff;
    --acc-hover: #0039cc;
    --acc-light: #7ea2ff;
    --acc-pale: #dce6ff;
    --acc-grid: rgba(0, 71, 255, 0.07);
    --acc-wash: #eef2fb;
    --acc-mute: #9aa8c7;
    --px: 56px;
    --sec: 80px;
    --sans: 'Inter Tight', 'Noto Sans Devanagari', system-ui, sans-serif;
    background: var(--bg);
    color: var(--ink);
    font: 400 16px/1.6 var(--sans);
    min-height: 100vh;
    -webkit-font-smoothing: antialiased;
    --se-bg: #ffffff;
    --se-fg: var(--ink);
    --se-muted: var(--muted);
    --se-line: #c9c9c4;
    --se-acc: var(--ink);
    --se-acc-fg: #ffffff;
    --se-radius: 0px;
    /* shared parts (SiteOffer, SiteServices, SiteTicks) */
    --sk-price: var(--acc);
    --sv-radius: 0px;
    --sv-radius-s: 0px;
    --so-bg: var(--acc);
    --so-fg: #fff;
    --so-tag: #fff;
    --so-tag-fg: var(--acc);
    --so-radius: 0px;
    --st-mark: var(--acc);
}
.fo a {
    color: inherit;
}
.fo p {
    margin: 0;
}
.fo-wrap {
    max-width: 1280px;
    margin: 0 auto;
    padding: 0 var(--px);
    box-sizing: border-box;
}
.fo-mono {
    font-size: 14px;
    line-height: 1.45;
}
.fo-muted {
    color: var(--muted);
}
.fo-body {
    color: var(--body);
    font-size: 15.5px;
    line-height: 1.6;
}
.fo-stack {
    display: flex;
    flex-direction: column;
    gap: 28px;
}
.fo-stack--sm {
    gap: 16px;
}
.fo-row {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: flex-end;
    gap: 12px 16px;
}
.fo-h1 {
    margin: 0;
    font: 600 clamp(46px, 6.1vw, 92px) / 0.98 var(--sans);
    letter-spacing: -0.045em;
    text-wrap: balance;
}
.fo-h2 {
    margin: 0;
    font: 600 clamp(30px, 3.1vw, 44px) / 1.08 var(--sans);
    letter-spacing: -0.03em;
}
.fo-h3 {
    margin: 0;
    font: 600 19px/1.25 var(--sans);
}

/* header */
.fo-head {
    background: var(--white);
    border-bottom: 1px solid var(--line);
    position: sticky;
    top: 0;
    z-index: 10;
}
.fo-head__in {
    display: flex;
    align-items: center;
    gap: 28px;
    padding-top: 14px;
    padding-bottom: 14px;
}
.fo-brand {
    display: flex;
    align-items: center;
    gap: 12px;
    text-decoration: none;
    min-width: 0;
}
.fo-logo {
    width: 36px;
    height: 36px;
    object-fit: cover;
    flex-shrink: 0;
}
.fo-brand__txt {
    display: flex;
    flex-direction: column;
    gap: 4px;
    min-width: 0;
}
.fo-brand__name {
    font: 700 18px/1.1 var(--sans);
    letter-spacing: -0.01em;
}
.fo-brand__sub {
    font: 400 12px/1.25 var(--sans);
    color: var(--muted);
}
.fo-nav {
    display: flex;
    gap: 26px;
    margin-left: auto;
    font-weight: 500;
    font-size: 14.5px;
}
.fo-nav a {
    text-decoration: none;
}
.fo-nav a:hover {
    color: var(--acc);
}
.fo-btn {
    gap: 9px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    min-height: 46px;
    padding: 0 18px;
    text-decoration: none;
    font: 600 14.5px/1 var(--sans);
    white-space: nowrap;
}
.fo-btn--lg {
    min-height: 52px;
    padding: 0 22px;
    font-size: 15.5px;
}
.fo-btn--acc {
    background: var(--acc);
    color: #fff !important;
}
.fo-btn--acc:hover {
    background: var(--acc-hover);
}
.fo-btn--line {
    border: 1px solid var(--ink);
}
.fo-btn--line:hover {
    background: var(--ink);
    color: #fff;
}
.fo-btn--ink {
    background: var(--ink);
    color: #fff !important;
}
.fo-self {
    align-self: flex-start;
}
.fo-menu {
    margin-left: auto;
    position: relative;
}
.fo-menu summary {
    list-style: none;
    width: 44px;
    height: 44px;
    border: 1px solid var(--line);
    display: grid;
    place-items: center;
    cursor: pointer;
}
.fo-menu summary::-webkit-details-marker {
    display: none;
}
.fo-menu__list {
    position: absolute;
    right: 0;
    top: 52px;
    background: var(--white);
    border: 1px solid var(--line);
    padding: 6px;
    display: flex;
    flex-direction: column;
    min-width: 220px;
    box-shadow: 0 12px 30px rgba(17, 24, 39, 0.12);
}
.fo-menu__list a {
    padding: 12px 14px;
    text-decoration: none;
    font-weight: 500;
}
.fo-menu__list a:hover {
    background: var(--bg);
}

/* hero: the drawing sheet */
.fo-h1 small {
    display: block;
    margin-top: 22px;
    font: 500 18.5px/1.45 var(--sans);
    letter-spacing: 0;
    text-transform: none;
    color: var(--body);
}
.fo-hero {
    padding: 56px 0 0;
}
.fo-hero__grid {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1.08fr);
    gap: 64px;
    align-items: center;
}
.fo-hero__copy {
    display: flex;
    flex-direction: column;
    gap: 28px;
}
.fo-facts2 {
    --sf-star: var(--acc);
}
.fo-cta {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
}
.fo-sheet {
    position: relative;
    margin: 0 34px 44px 0;
    background:
        linear-gradient(90deg, var(--acc-grid) 1px, transparent 1px) 0 0 / 28px 28px,
        linear-gradient(0deg, var(--acc-grid) 1px, transparent 1px) 0 0 / 28px 28px,
        var(--white);
}
.fo-stage {
    height: 480px;
}
.fo-stage.ss--scene {
    padding: 44px 46px;
    box-sizing: border-box;
}
/* crop marks at the four corners */
.fo-crop {
    --c: linear-gradient(var(--acc), var(--acc));
    position: absolute;
    inset: -11px;
    z-index: 1;
    pointer-events: none;
    background:
        var(--c) 0 0 / 34px 2px, var(--c) 0 0 / 2px 34px, var(--c) 100% 0 / 34px 2px, var(--c) 100% 0 / 2px 34px,
        var(--c) 0 100% / 34px 2px, var(--c) 0 100% / 2px 34px, var(--c) 100% 100% / 34px 2px, var(--c) 100% 100% / 2px 34px;
    background-repeat: no-repeat;
}
/* the measuring lines under and beside it */
.fo-dim {
    position: absolute;
    left: 26px;
    right: 26px;
    bottom: -34px;
    height: 13px;
    background: linear-gradient(var(--acc), var(--acc)) 50% 50% / 100% 1px no-repeat;
    border-inline: 2px solid var(--acc);
}
.fo-dim--v {
    left: auto;
    right: -34px;
    top: 26px;
    bottom: 26px;
    width: 13px;
    height: auto;
    background-size: 1px 100%;
    border-inline: 0;
    border-block: 2px solid var(--acc);
}
.fo-facts {
    margin: 36px 0 0;
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 0 40px;
    border-top: 2px solid var(--ink);
}
.fo-facts div {
    padding: 18px 0 26px;
}
.fo-facts dt {
    font-size: 14px;
    color: var(--muted);
}
.fo-facts dd {
    margin: 4px 0 0;
    font-weight: 600;
    font-size: 19px;
    line-height: 1.3;
}
.fo-offer {
    padding-bottom: 8px;
}

/* sections */
.fo-sec {
    padding: var(--sec) 0;
}
.fo-sec--white {
    background: var(--white);
    border-top: 1px solid var(--line);
    border-bottom: 1px solid var(--line);
}
.fo-sec--ink {
    background: var(--ink);
    color: var(--bg);
}
.fo-sec--blue {
    background: var(--acc);
    color: #fff;
}
.fo-parts {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 36px 18px;
}
.fo-part {
    display: flex;
    flex-direction: column;
    gap: 5px;
    min-width: 0;
}
.fo-part__img {
    position: relative;
    aspect-ratio: 1;
    overflow: hidden;
    margin-bottom: 10px;
    background:
        linear-gradient(90deg, var(--acc-grid) 1px, transparent 1px) 0 0 / 22px 22px,
        linear-gradient(0deg, var(--acc-grid) 1px, transparent 1px) 0 0 / 22px 22px,
        var(--white);
}
.fo-part__img img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.fo-part__tag {
    position: absolute;
    left: 12px;
    top: 12px;
    background: var(--ink);
    color: #fff;
    font-weight: 600;
    font-size: 13px;
    line-height: 1;
    padding: 8px 10px;
}
.fo-part__name {
    margin: 0;
    font: 600 18px/1.3 var(--sans);
}
.fo-part__price {
    font-weight: 700;
    font-size: 22px;
    line-height: 1.15;
    color: var(--acc);
}
.fo-part__price s {
    font-size: 0.68em;
    font-weight: 400;
    opacity: 0.65;
}
.fo-part__txt {
    font-size: 15px;
    line-height: 1.45;
    opacity: 0.78;
}
.fo-chips {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
}
.fo-chips--solo {
    padding-top: 8px;
    padding-bottom: 56px;
}
.fo-chips__label {
    font-size: 12px;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: var(--muted);
    margin-right: 8px;
}
.fo-chip {
    font-weight: 500;
    font-size: 14px;
    line-height: 1;
    border: 1px solid #c9c9c4;
    padding: 9px 12px;
    background: var(--white);
}
.fo-about {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1.1fr);
    gap: 40px 72px;
    align-items: start;
}
.fo-about.solo {
    grid-template-columns: minmax(0, 760px);
}
.fo-about__copy {
    display: flex;
    flex-direction: column;
    gap: 18px;
}
.fo-about__copy p {
    font-size: 17px;
    line-height: 1.6;
    opacity: 0.85;
}
.fo-steps {
    margin: 0;
    padding: 0;
    list-style: none;
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    border-top: 1px solid #374151;
}
.fo-steps li {
    padding: 22px 22px 0 0;
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.fo-steps__no {
    font: 600 40px/1 var(--sans);
    color: var(--acc-light);
}
.fo-steps p {
    font-size: 15px;
    line-height: 1.55;
    color: #c5cad3;
}
.fo-rfq {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
    gap: 72px;
    align-items: start;
}
.fo-rfq__copy {
    display: flex;
    flex-direction: column;
    gap: 16px;
}
.fo-rfq__copy p {
    font-size: 16.5px;
    color: #fff;
}
.fo-rfq__wa {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    align-self: flex-start;
    min-height: 52px;
    padding: 0 18px;
    border: 1px solid var(--acc-light);
    text-decoration: none;
    font-weight: 500;
    font-size: 15px;
    line-height: 1.3;
}
.fo-rfq__wa:hover {
    background: rgba(255, 255, 255, 0.08);
}
.fo-rfq__form {
    background: var(--white);
    color: var(--ink);
    padding: 28px;
}
.fo-gallery {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
    gap: 1px;
    background: var(--line);
    border: 1px solid var(--line);
}
.fo-gallery figure {
    margin: 0;
    aspect-ratio: 4 / 3;
    position: relative;
    overflow: hidden;
}
.fo-gallery img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.fo-gallery figcaption {
    position: absolute;
    left: 8px;
    bottom: 8px;
    font-size: 11.5px;
    background: var(--white);
    padding: 5px 8px;
}
.fo-reviews {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 20px;
}
.fo-review {
    margin: 0;
    background: var(--white);
    border: 1px solid var(--line);
    padding: 26px;
    display: flex;
    flex-direction: column;
    gap: 14px;
}
.fo-review blockquote {
    margin: 0;
    font-size: 18px;
    line-height: 1.5;
}
.fo-review figcaption {
    margin-top: auto;
}
.fo-stars {
    display: flex;
    gap: 3px;
    color: #d1d5db;
}
.fo-stars .on {
    color: var(--acc);
}
.fo-visit {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
    gap: 72px;
}
.fo-visit.solo {
    grid-template-columns: minmax(0, 1fr);
    max-width: 820px;
}
.fo-map {
    height: 300px;
    overflow: hidden;
    border: 1px solid var(--line);
}
.fo-addr {
    display: flex;
    flex-direction: column;
    gap: 4px;
    font-size: 15.5px;
    line-height: 1.5;
}
.fo-addr b {
    font-weight: 600;
}
.fo-hours__row {
    display: flex;
    justify-content: space-between;
    align-items: baseline;
    gap: 16px;
    padding: 12px 0;
    border-bottom: 1px solid var(--line);
    font-size: 15px;
}
.fo-faq {
    border-top: 1px solid var(--line);
    padding: 16px 0;
}
.fo-faq summary {
    font-weight: 600;
    font-size: 16px;
    line-height: 1.4;
    cursor: pointer;
}
.fo-faq summary::marker {
    color: var(--acc);
}
.fo-faq p {
    margin-top: 10px;
    font-size: 15px;
}

.fo-foot {
    background: var(--ink);
    color: #9ca3af;
    padding: 32px 0 40px;
    font: 400 13px/1.6 var(--sans);
}
.fo-foot__in {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    gap: 12px 32px;
}
.fo-foot__name {
    color: #fff;
    font: 600 14px var(--sans);
}
.fo-foot__links {
    display: flex;
    flex-wrap: wrap;
    gap: 8px 18px;
}
.fo-foot__links a {
    color: #fff;
}
.fo-made {
    text-decoration: none;
    opacity: 0.75;
}

.fo-sticky {
    position: sticky;
    bottom: 0;
    z-index: 10;
    display: grid;
    grid-auto-flow: column;
    grid-auto-columns: minmax(0, 1fr);
    background: var(--white);
    border-top: 1px solid var(--line);
    padding-bottom: env(safe-area-inset-bottom);
}
.fo-sticky a {
    display: flex;
    align-items: center;
    justify-content: center;
    height: 56px;
    text-decoration: none;
    font-weight: 600;
    font-size: 15px;
}
.fo-sticky a.acc {
    background: var(--acc);
    color: #fff;
}

.fo-mob {
    display: none;
}
@media (max-width: 1000px) {
    .fo-parts {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}
/* Tablets: the section links move into the menu, so the name and the main button keep their room. */
@media (max-width: 1023px) {
    .fo {
        --px: 32px;
    }
    .fo-nav.fo-desk {
        display: none !important;
    }
    .fo-menu.fo-mob {
        display: block;
    }
}
@media (max-width: 760px) {
    .fo-btn {
        white-space: normal;
        text-align: center;
        line-height: 1.2;
    }
    .fo {
        --px: 20px;
        --sec: 48px;
    }
    .fo-desk {
        display: none !important;
    }
    .fo-mob {
        display: block;
    }
    .fo-sticky.fo-mob {
        display: grid;
    }
    .fo-brand__name {
        font-size: 16.5px;
    }
    .fo-hero__grid,
    .fo-visit,
    .fo-rfq {
        grid-template-columns: minmax(0, 1fr);
        gap: 28px;
    }
    .fo-rfq__form {
        padding: 20px;
    }
    .fo-reviews {
        grid-template-columns: minmax(0, 1fr);
    }
    .fo-map {
        height: 220px;
    }
    .fo-foot {
        padding-bottom: 28px;
    }
    .fo-hero {
        padding: 28px 0 0;
    }
    .fo-hero__grid,
    .fo-about {
        grid-template-columns: minmax(0, 1fr);
        gap: 32px;
    }
    .fo-hero__copy {
        gap: 16px;
    }
    .fo-h1 small {
        margin-top: 12px;
        font-size: 16px;
    }
    /* the bar at the bottom of the screen has the same buttons */
    .fo-hero .fo-cta {
        display: none;
    }
    .fo-sheet {
        margin: 0 28px 36px 10px;
    }
    .fo-dim {
        bottom: -30px;
    }
    .fo-dim--v {
        right: -30px;
        bottom: 26px;
    }
    .fo-stage {
        height: auto;
        aspect-ratio: 1.22;
    }
    .fo-stage.ss--scene {
        padding: 20px;
    }
    .fo-facts {
        margin-top: 18px;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 0 20px;
    }
    .fo-facts div {
        padding: 12px 0 4px;
    }
    .fo-facts dd {
        font-size: 16px;
    }
    .fo-parts {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 24px 12px;
    }
    .fo-part__txt {
        display: none;
    }
}
</style>
