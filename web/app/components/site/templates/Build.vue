<script setup lang="ts">
// Build: builders, repairs, steel work. The hoarding at a building site: full colour, very large type, the work standing on the ground, a warning stripe under it.
import { prettyPhone, stars, trackTap, useSiteCopy, type PublicSite } from '~/utils/site';
import type { SiteWordKey } from '~/utils/site-words';

const props = defineProps<{ site: PublicSite }>();
const s = computed(() => props.site);
const show = useSiteShow(() => props.site, () => ({ a: '#ffffff', b: '#39424f' }));

/** Words that depend on the kind of business (site-words.ts): this design only styles them. */
const FROM_TYPE: Record<string, SiteWordKey> = {
    getQuote: 'ctaHead',
    quoteWhatsapp: 'cta',
    callSales: 'callPlace',
    servicesTitle: 'servicesTitle',
    servicesNote: 'servicesNote',
    workTitle: 'productsTitle',
    brandsWeUse: 'brandsTitle',
    stepsTitle: 'stepsTitle',
    reviewsTitle: 'reviewsTitle',
    navWork: 'productsNav',
    navPrices: 'servicesNav',
    navVisit: 'visitNav',
    whyUs: 'whyTitle',
    gallery: 'photosTitle',
    visit: 'visitTitle',
    faqs: 'faqTitle',
};
const t = useSiteCopy(props.site, {
    siteVisit: { en: 'Book a site visit', hi: 'साइट विज़िट बुक करें', mr: 'साइट व्हिजिट बुक करा' },
    bookWhatsapp: { en: 'Book on WhatsApp', hi: 'WhatsApp पर बुक करें', mr: 'WhatsApp वर बुक करा' },
    projectsTitle: { en: 'Our projects', hi: 'हमारे प्रोजेक्ट', mr: 'आमचे प्रोजेक्ट' },
    stockTitle: { en: 'In stock', hi: 'स्टॉक में', mr: 'स्टॉकमध्ये' },
    residentsTitle: { en: 'From our residents', hi: 'हमारे निवासियों से', mr: 'आमच्या रहिवाशांकडून' },
    siteOffice: { en: 'Site office', hi: 'साइट ऑफ़िस', mr: 'साइट ऑफिस' },
    navProjects: { en: 'Projects', hi: 'प्रोजेक्ट', mr: 'प्रोजेक्ट' },
}, FROM_TYPE);

const place = computed(() => [s.value.address.area, s.value.address.city].filter(Boolean).join(', '));
const sub = computed(() => [s.value.type.label, s.value.address.city].filter(Boolean).join(' · '));
const phone = computed(() => s.value.contact.phone || s.value.contact.whatsapp);
const hasContact = computed(() => !!(s.value.contact.tel_link || s.value.contact.whatsapp_link));
const hasMap = computed(() => !!(s.value.address.lat && s.value.address.lng));
const productsTitle = computed(() => (s.value.type.key === 'builder' ? t('projectsTitle') : s.value.type.key === 'building_materials' ? t('stockTitle') : t('workTitle')));
const realty = computed(() => ['builder', 'real_estate'].includes(s.value.type.key));
const year = new Date().getFullYear();
const tap = (kind: 'call' | 'whatsapp' | 'directions') => trackTap(s.value.slug, kind);
</script>

<template>
    <div class="bd" :style="show.vars" :lang="s.locale">
        <header class="bd-head">
            <div class="bd-wrap bd-head__in">
                <a href="#top" class="bd-brand">
                    <img v-if="s.logo_url" :src="s.logo_url" alt="" class="bd-logo" width="38" height="38" />
                    <svg v-else-if="s.type.group === 'construction'" class="bd-logo" width="34" height="34" viewBox="0 0 34 34" aria-hidden="true"><path d="M3 31V14L17 4l14 10v17" fill="none" stroke-width="3" stroke-linejoin="round" style="stroke: var(--org)"></path><path d="M12 31V20h10v11" fill="none" stroke-width="3" style="stroke: var(--bg)"></path></svg>
                    <span class="bd-brand__txt">
                        <span class="bd-brand__name">{{ s.name }}</span>
                        <span class="bd-brand__sub">{{ sub }}</span>
                    </span>
                </a>
                <nav class="bd-nav bd-desk" aria-label="Sections">
                    <a v-if="s.services.length" href="#prices">{{ t('navPrices') }}</a>
                    <a v-if="s.products.length" href="#work">{{ realty ? t('navProjects') : t('navWork') }}</a>
                    <a href="#visit">{{ realty ? t('siteOffice') : t('navVisit') }}</a>
                </nav>
                <a v-if="s.contact.whatsapp_link" :href="s.contact.whatsapp_link" class="bd-btn bd-btn--org bd-desk" @click="tap('whatsapp')">{{ realty ? t('siteVisit') : t('getQuote') }}</a>
                <details class="bd-menu bd-mob">
                    <summary :aria-label="t('openMenu')">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"></path></svg>
                    </summary>
                    <nav class="bd-menu__list">
                        <a v-if="s.services.length" href="#prices">{{ t('navPrices') }}</a>
                        <a v-if="s.products.length" href="#work">{{ realty ? t('navProjects') : t('navWork') }}</a>
                        <a href="#enquire">{{ t('enquireTitle') }}</a>
                        <a href="#visit">{{ realty ? t('siteOffice') : t('navVisit') }}</a>
                    </nav>
                </details>
            </div>
        </header>

        <section id="top" class="bd-hero">
            <div class="bd-wrap bd-hero__grid">
                <div class="bd-hero__copy">
                    <h1 class="bd-h1" :class="{ long: show.hero.long }"><span class="sk-vh">{{ s.name }}: </span>{{ show.hero.big }} <small>{{ show.hero.small }}</small></h1>
                    <SiteFacts :site="s" :t="t" class="bd-facts" />
                    <div v-if="hasContact" class="bd-cta">
                        <a v-if="s.contact.whatsapp_link" :href="s.contact.whatsapp_link" class="bd-btn bd-btn--black bd-btn--lg" @click="tap('whatsapp')"><svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4a8 8 0 0 0-6.9 12L4 20l4.1-1.1A8 8 0 1 0 12 4Z"></path></svg>{{ realty ? t('bookWhatsapp') : t('quoteWhatsapp') }}</a>
                        <a v-if="s.contact.tel_link" :href="s.contact.tel_link" class="bd-btn bd-btn--outline bd-btn--lg" @click="tap('call')">{{ t('callNumber', { phone: prettyPhone(phone) }) }}</a>
                    </div>
                </div>
                <SiteStage :view="show.stage" :name="s.name" :max="1" class="bd-site" />
            </div>
            <div class="bd-stripe" aria-hidden="true"></div>
        </section>

        <SiteOffer v-if="s.offer" :site="s" :t="t" class="bd-offer" />

        <section v-if="s.services.length" id="prices" class="bd-sec">
            <div class="bd-wrap bd-stack">
                <h2 class="bd-h2">{{ t('servicesTitle') }}</h2>
                <SiteServices :items="s.services" :arts="show.services" />
                <p v-if="s.services.some((x) => x.price)" class="bd-body">{{ t('servicesNote') }}</p>
            </div>
        </section>

        <section v-if="s.products.length" id="work" class="bd-sec bd-sec--white">
            <div class="bd-wrap bd-stack">
                <h2 class="bd-h2">{{ productsTitle }}</h2>
                <div class="bd-projects">
                    <article v-for="(p, i) in s.products" :key="p.id" class="bd-project">
                        <div class="bd-project__img">
                            <SiteArt :photo="p.image_url" :art="show.products[i]!" :name="p.name" />
                            <span v-if="p.offer" class="bd-project__tag">{{ p.offer }}</span>
                        </div>
                        <h3 class="bd-h3">{{ p.name }}</h3>
                        <span v-if="p.price" class="bd-project__price">{{ p.price }} <s v-if="p.mrp">{{ p.mrp }}</s></span>
                        <p v-if="p.description" class="bd-body bd-project__txt">{{ p.description }}</p>
                    </article>
                </div>
            </div>
        </section>

        <section v-if="s.reviews.length" class="bd-sec">
            <div class="bd-wrap bd-stack">
                <div class="bd-row">
                    <h2 class="bd-h2">{{ realty ? t('residentsTitle') : t('reviewsTitle') }}</h2>
                    <span v-if="s.rating" class="bd-muted">{{ t('reviewsOn', { value: s.rating.value, source: s.rating.source, count: s.rating.count }) }}</span>
                </div>
                <div class="bd-reviews sk-rail">
                    <figure v-for="(r, i) in s.reviews" :key="i" class="bd-review">
                        <div class="bd-stars" role="img" :aria-label="`${r.rating}/5`">
                            <svg v-for="(on, k) in stars(r.rating)" :key="k" width="18" height="18" viewBox="0 0 24 24" :class="{ on }" aria-hidden="true"><path fill="currentColor" d="M12 3.5l2.6 5.4 5.9.8-4.3 4.1 1 5.8L12 16.9 6.8 19.6l1-5.8L3.5 9.7l5.9-.8z"></path></svg>
                        </div>
                        <blockquote>{{ r.text }}</blockquote>
                        <figcaption><b>{{ r.name }}</b> · {{ r.source }} · {{ r.when }}</figcaption>
                    </figure>
                </div>
            </div>
        </section>

        <section v-if="s.highlights.length || s.about" id="amenities" class="bd-sec bd-sec--white">
            <div class="bd-wrap bd-about" :class="{ solo: !s.highlights.length }">
                <div class="bd-about__copy">
                    <h2 class="bd-h2">{{ s.highlights.length ? t('whyUs') : t('aboutTitle') }}</h2>
                    <p v-if="s.about">{{ s.about }}</p>
                    <div v-if="s.brands.length" class="bd-brands">
                        <span>{{ t('brandsWeUse') }}</span>
                        <b v-for="b in s.brands" :key="b">{{ b }}</b>
                    </div>
                </div>
                <SiteTicks v-if="s.highlights.length" :items="s.highlights" />
            </div>
        </section>

        <section v-if="s.gallery.length >= 3" class="bd-sec">
            <div class="bd-wrap bd-stack">
                <h2 class="bd-h2">{{ t('gallery') }}</h2>
                <div class="bd-gallery sk-rail">
                    <figure v-for="(g, i) in s.gallery" :key="i">
                        <img :src="g.url" :alt="g.caption || s.name" loading="lazy" />
                    </figure>
                </div>
            </div>
        </section>

        <section v-if="s.steps.length" class="bd-sec">
            <div class="bd-wrap bd-stack">
                <h2 class="bd-h2">{{ t('stepsTitle') }}</h2>
                <ol class="bd-steps sk-rail">
                    <li v-for="(st, i) in s.steps" :key="i">
                        <span class="bd-steps__no">{{ String(i + 1).padStart(2, '0') }}</span>
                        <h3 class="bd-h3">{{ st.title }}</h3>
                        <p class="bd-body">{{ st.text }}</p>
                    </li>
                </ol>
            </div>
        </section>

        <section id="enquire" class="bd-sec bd-sec--dark">
            <div class="bd-wrap bd-side">
                <div class="bd-side__head">
                    <h2 class="bd-h2">{{ t('enquireTitle') }}</h2>
                    <p class="bd-body">{{ t('enquireText') }}</p>
                </div>
                <SiteEnquiry :site="s" :t="t" class="bd-enq" />
            </div>
        </section>

        <section id="visit" class="bd-sec">
            <div class="bd-wrap bd-visit" :class="{ solo: !hasMap }">
                <div class="bd-stack bd-stack--tight">
                    <h2 class="bd-h2">{{ realty ? t('siteOffice') : t('visit') }}</h2>
                    <div class="bd-addr">
                        <b>{{ s.address.line }}</b>
                        <span v-if="s.address.landmark" class="bd-muted">{{ t('landmark') }}: {{ s.address.landmark }}</span>
                    </div>
                    <div v-if="s.hours.length">
                        <div v-for="h in s.hours" :key="h.days" class="bd-hours__row">
                            <span class="bd-muted">{{ h.days }}</span><span>{{ h.time }}</span>
                        </div>
                    </div>
                    <a v-if="s.address.directions_url" :href="s.address.directions_url" class="bd-btn bd-btn--black bd-self" target="_blank" rel="noopener" @click="tap('directions')">{{ t('directions') }}</a>
                    <div v-if="s.faqs.length" class="bd-faqs">
                        <h3 class="bd-h3">{{ t('faqs') }}</h3>
                        <details v-for="(f, i) in s.faqs" :key="i" class="bd-faq">
                            <summary>{{ f.q }}</summary>
                            <p class="bd-body">{{ f.a }}</p>
                        </details>
                    </div>
                </div>
                <div v-if="hasMap" class="bd-map">
                    <SiteMap :lat="s.address.lat!" :lng="s.address.lng!" :label="`${s.name}, ${place}`" />
                </div>
            </div>
        </section>

        <footer class="bd-foot">
            <div class="bd-wrap bd-foot__in">
                <span><b>{{ s.name }}</b><template v-if="s.address.line"> · {{ s.address.line }}</template><template v-if="phone"> · +91 {{ prettyPhone(phone) }}</template></span>
                <span class="bd-foot__links">
                    <a v-if="s.socials.instagram" :href="s.socials.instagram" rel="noopener" target="_blank">Instagram</a>
                    <a v-if="s.socials.facebook" :href="s.socials.facebook" rel="noopener" target="_blank">Facebook</a>
                    <a v-if="s.socials.youtube" :href="s.socials.youtube" rel="noopener" target="_blank">YouTube</a>
                    <a v-if="s.feedback_url" :href="s.feedback_url">{{ t('rateUs') }}</a>
                    <span>{{ t('allRights', { year, name: s.name }) }}</span>
                    <a href="/" class="bd-made">{{ t('madeWith') }}</a>
                </span>
            </div>
        </footer>

        <div v-if="hasContact" class="bd-sticky bd-mob">
            <a v-if="s.contact.tel_link" :href="s.contact.tel_link" @click="tap('call')">{{ realty ? t('callSales') : t('call') }}</a>
            <a v-if="s.contact.whatsapp_link" :href="s.contact.whatsapp_link" class="org" @click="tap('whatsapp')">{{ realty ? t('siteVisit') : t('getQuote') }}</a>
        </div>
    </div>
</template>

<style scoped>
.bd {
    --bg: #eceae6;
    --white: #ffffff;
    --ink: #161616;
    --ink2: #4a4843;
    --muted: #6b6862;
    --stone: #b5b1a9;
    --line: #cfcbc4;
    --line2: #e2dfda;
    --org: #f05a28;
    --org-hover: #ff6d3c;
    --px: 56px;
    --sec: 84px;
    --gap: 72px;
    --cond: 'Barlow Condensed', 'Noto Sans Devanagari', 'Arial Narrow', sans-serif;
    --sans: Barlow, 'Noto Sans Devanagari', system-ui, sans-serif;
    background: var(--bg);
    color: var(--ink);
    font: 400 16px/1.6 var(--sans);
    min-height: 100vh;
    -webkit-font-smoothing: antialiased;
    --se-bg: #1f1f1f;
    --se-fg: #ffffff;
    --se-muted: var(--stone);
    --se-line: #3a3a3a;
    --se-acc: var(--org);
    --se-acc-fg: var(--ink);
    --se-radius: 0px;
    /* shared parts (SiteOffer, SiteServices, SiteTicks) */
    --sk-head: var(--sans);
    --sv-radius: 0px;
    --sv-radius-s: 0px;
    --so-bg: var(--ink);
    --so-fg: #fff;
    --so-tag: var(--org);
    --so-tag-fg: var(--ink);
    --so-radius: 0px;
    --st-mark: var(--org);
    --st-on: var(--ink);
}
.bd a {
    color: inherit;
}
.bd p {
    margin: 0;
}
.bd-wrap {
    max-width: 1280px;
    margin: 0 auto;
    padding: 0 var(--px);
    box-sizing: border-box;
}
.bd-muted {
    color: var(--ink2);
}
.bd-body {
    font-size: 15.5px;
    line-height: 1.6;
    color: var(--ink2);
}
.bd-stack {
    display: flex;
    flex-direction: column;
    gap: 28px;
}
.bd-stack--tight {
    gap: 22px;
}
.bd-row {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: flex-end;
    gap: 12px;
}
.bd-h1 {
    margin: 0;
    font: 700 clamp(60px, 9.4vw, 146px) / 0.88 var(--cond);
    text-transform: uppercase;
    overflow-wrap: break-word;
    text-wrap: balance;
}
.bd-h1.long {
    font-size: clamp(45px, 7.1vw, 110px);
}
.bd-h2 {
    margin: 0;
    font: 700 clamp(40px, 4.4vw, 60px) / 0.95 var(--cond);
    text-transform: uppercase;
}
.bd-h3 {
    margin: 0;
    font: 700 26px/1.05 var(--cond);
    text-transform: uppercase;
}

/* header */
.bd-head {
    background: var(--ink);
    color: var(--bg);
    position: sticky;
    top: 0;
    z-index: 10;
}
.bd-head__in {
    display: flex;
    align-items: center;
    gap: 28px;
    padding-top: 14px;
    padding-bottom: 14px;
}
.bd-brand {
    display: flex;
    align-items: center;
    gap: 12px;
    text-decoration: none;
    min-width: 0;
}
.bd-logo {
    width: 38px;
    height: 38px;
    object-fit: cover;
    flex-shrink: 0;
}
.bd-brand__txt {
    display: flex;
    flex-direction: column;
    gap: 4px;
    min-width: 0;
}
.bd-brand__name {
    font: 700 22px/1 var(--cond);
    letter-spacing: 0.04em;
    text-transform: uppercase;
}
.bd-brand__sub {
    font: 500 12.5px/1.2 var(--sans);
    color: var(--stone);
}
.bd-nav {
    display: flex;
    gap: 26px;
    margin-left: auto;
    font: 500 15px/1 var(--sans);
}
.bd-nav a {
    text-decoration: none;
}
.bd-nav a:hover {
    color: var(--org);
}
.bd-btn {
    gap: 9px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 46px;
    padding: 0 20px;
    text-decoration: none;
    font: 600 15px/1.1 var(--sans);
    text-align: center;
    box-sizing: border-box;
}
.bd-btn--lg {
    min-height: 54px;
    padding: 0 24px;
    font-size: 16px;
}
.bd-btn--org {
    background: var(--org);
    color: var(--ink) !important;
}
.bd-btn--org:hover {
    background: var(--org-hover);
}
.bd-btn--black {
    background: var(--ink);
    color: #fff !important;
}
.bd-btn--outline {
    border: 2px solid var(--ink);
    color: var(--ink) !important;
}
.bd-self {
    align-self: flex-start;
}
.bd-menu {
    margin-left: auto;
    position: relative;
}
.bd-menu summary {
    list-style: none;
    width: 44px;
    height: 44px;
    border: 1px solid #3a3a3a;
    display: grid;
    place-items: center;
    cursor: pointer;
}
.bd-menu summary::-webkit-details-marker {
    display: none;
}
.bd-menu__list {
    position: absolute;
    right: 0;
    top: 52px;
    background: var(--ink);
    border: 1px solid #3a3a3a;
    padding: 6px;
    display: flex;
    flex-direction: column;
    min-width: 210px;
}
.bd-menu__list a {
    padding: 13px 14px;
    text-decoration: none;
}
.bd-menu__list a:hover {
    background: #262626;
}

/* hero: the hoarding */
.bd-h1 small {
    display: block;
    max-width: 480px;
    margin-top: 22px;
    font: 600 19px/1.4 var(--sans);
    text-transform: none;
}
.bd-hero {
    position: relative;
    overflow: hidden;
    color: var(--ink);
    background:
        linear-gradient(rgb(255 255 255 / 0.22) 1px, transparent 1px) 0 0 / 44px 44px,
        linear-gradient(90deg, rgb(255 255 255 / 0.22) 1px, transparent 1px) 0 0 / 44px 44px,
        var(--org);
}
.bd-hero__grid {
    display: grid;
    grid-template-columns: repeat(12, minmax(0, 1fr));
    align-items: center;
}
.bd-hero__copy {
    grid-area: 1 / 1 / 2 / 9;
    position: relative;
    z-index: 1;
    display: flex;
    flex-direction: column;
    gap: 28px;
    padding: 56px 0 72px;
    pointer-events: none;
}
.bd-hero__copy a {
    pointer-events: auto;
}
.bd-site {
    grid-area: 1 / 7 / 2 / 13;
    align-self: end;
    height: 560px;
}
.bd-site.ss--scene > :deep(img) {
    object-position: 50% 100%;
}
.bd-site.ss--photo {
    grid-column-start: 8;
    align-self: stretch;
    height: auto;
    min-height: 560px;
    margin-right: min(calc(var(--px) * -1), calc((100vw - 1280px) / -2 - var(--px)));
}
.bd-site.ss--photo > :deep(img) {
    position: absolute;
    inset: 0;
}
.bd-facts {
    --sf-star: var(--ink);
}
.bd-stripe {
    position: relative;
    z-index: 2;
    height: 26px;
    background: repeating-linear-gradient(-55deg, var(--ink) 0 26px, #fff 26px 52px);
}
.bd-cta {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}
.bd-offer {
    justify-content: center;
}

/* sections */
.bd-sec {
    padding: var(--sec) 0;
}
.bd-sec--white {
    background: var(--white);
}
.bd-sec--dark {
    background: var(--ink);
    color: #fff;
}
.bd-sec--dark .bd-body {
    color: var(--stone);
}
.bd-side {
    display: grid;
    grid-template-columns: 340px minmax(0, 1fr);
    gap: var(--gap);
}
.bd-side__head {
    display: flex;
    flex-direction: column;
    gap: 14px;
}
.bd-projects {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 36px 18px;
}
.bd-project {
    display: flex;
    flex-direction: column;
    gap: 6px;
}
.bd-project__img {
    aspect-ratio: 1;
    position: relative;
    overflow: hidden;
    margin-bottom: 10px;
    background: var(--sa-1);
}
.bd-project:nth-child(even) .bd-project__img {
    background: var(--bg);
}
.bd-project__img img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.bd-project__tag {
    position: absolute;
    left: 0;
    top: 16px;
    background: var(--ink);
    color: #fff;
    font: 600 14px/1.2 var(--sans);
    padding: 8px 12px;
}
.bd-project__price {
    font: 700 28px/1 var(--cond);
}
.bd-project__price s {
    font-size: 18px;
    font-weight: 500;
    color: var(--muted);
}
.bd-project__txt {
    font-size: 15px;
    line-height: 1.45;
}
.bd-brands {
    display: flex;
    flex-wrap: wrap;
    align-items: baseline;
    gap: 6px 22px;
}
.bd-brands b {
    font: 700 22px/1.1 var(--cond);
    text-transform: uppercase;
}
.bd-about {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1.1fr);
    gap: 40px 72px;
    align-items: start;
}
.bd-about.solo {
    grid-template-columns: minmax(0, 760px);
}
.bd-about__copy {
    display: flex;
    flex-direction: column;
    gap: 18px;
}
.bd-about__copy p {
    font-size: 17px;
    line-height: 1.6;
    opacity: 0.85;
}

.bd-steps {
    margin: 0;
    padding: 0;
    list-style: none;
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 24px;
}
.bd-steps li {
    border-top: 3px solid var(--ink);
    padding-top: 16px;
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.bd-steps__no {
    font: 700 44px/1 var(--cond);
    color: var(--ink);
}
.bd-gallery {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
    gap: 12px;
}
.bd-gallery figure {
    margin: 0;
    aspect-ratio: 4 / 3;
    overflow: hidden;
}
.bd-gallery img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.bd-reviews {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 24px;
}
.bd-review {
    margin: 0;
    border-top: 3px solid var(--ink);
    padding-top: 18px;
    display: flex;
    flex-direction: column;
    gap: 12px;
}
.bd-review blockquote {
    margin: 0;
    font-size: 17px;
    line-height: 1.55;
}
.bd-review figcaption {
    font: 500 14px/1.3 var(--sans);
    color: var(--ink2);
}
.bd-review b {
    color: var(--ink);
}
.bd-stars {
    display: flex;
    gap: 3px;
    color: var(--line);
}
.bd-stars .on {
    color: var(--org);
}
.bd-enq {
    max-width: 680px;
}
.bd-visit {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1.2fr);
    gap: var(--gap);
}
.bd-visit.solo {
    grid-template-columns: minmax(0, 1fr);
    max-width: 760px;
    margin-left: 0;
}
.bd-addr {
    display: flex;
    flex-direction: column;
    gap: 4px;
}
.bd-addr b {
    font-weight: 600;
}
.bd-hours__row {
    display: flex;
    justify-content: space-between;
    gap: 16px;
    padding: 12px 0;
    border-bottom: 1px solid var(--line);
    font-size: 15.5px;
}
.bd-faqs {
    margin-top: 10px;
    display: flex;
    flex-direction: column;
}
.bd-faqs .bd-h3 {
    margin-bottom: 12px;
}
.bd-faq {
    border-top: 1px solid var(--line);
    padding: 16px 0;
}
.bd-faq summary {
    font: 600 16px/1.4 var(--sans);
    cursor: pointer;
}
.bd-faq p {
    margin-top: 8px;
}
.bd-map {
    min-height: 520px;
    background: #dedad3;
}

/* footer */
.bd-foot {
    background: var(--ink);
    color: var(--stone);
    padding: 36px 0 44px;
    font-size: 14px;
    line-height: 1.6;
}
.bd-foot__in {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    gap: 12px 32px;
}
.bd-foot b {
    color: var(--bg);
}
.bd-foot__links {
    display: flex;
    flex-wrap: wrap;
    gap: 6px 18px;
}
.bd-foot__links a {
    color: var(--bg);
}
.bd-foot .bd-made {
    color: var(--stone);
    text-decoration: none;
}

.bd-sticky {
    position: sticky;
    bottom: 0;
    z-index: 10;
    display: grid;
    grid-auto-flow: column;
    grid-auto-columns: minmax(0, 1fr);
    background: var(--ink);
    padding-bottom: env(safe-area-inset-bottom);
}
.bd-sticky a {
    display: flex;
    align-items: center;
    justify-content: center;
    height: 56px;
    color: #fff;
    text-decoration: none;
    font: 600 15.5px/1 var(--sans);
}
.bd-sticky a.org {
    background: var(--org);
    color: var(--ink);
}

.bd-mob {
    display: none;
}
/* Tablets: the section links move into the menu, so the name and the main button keep their room. */
@media (max-width: 1023px) {
    .bd-facts,
    .bd-cta,
    .bd-h1 small {
        max-width: 46vw;
    }
    .bd-site {
        height: 400px;
    }
    .bd {
        --px: 32px;
    }
    .bd-nav.bd-desk {
        display: none !important;
    }
    .bd-menu.bd-mob {
        display: block;
    }
}
@media (max-width: 760px) {
    .bd-btn {
        white-space: normal;
        text-align: center;
        line-height: 1.2;
    }
    .bd {
        --px: 20px;
        --sec: 48px;
        --gap: 28px;
    }
    .bd-desk {
        display: none !important;
    }
    .bd-mob {
        display: block;
    }
    .bd-sticky.bd-mob {
        display: grid;
    }
    .bd-brand__name {
        font-size: 20px;
    }
    .bd-h2 {
        font-size: 40px;
    }
    .bd-cta .bd-btn {
        flex: 1 1 100%;
    }
    .bd-side,
    .bd-visit {
        grid-template-columns: minmax(0, 1fr);
    }
    .bd-projects,
    .bd-reviews {
        grid-template-columns: minmax(0, 1fr);
    }
    .bd-map {
        min-height: 300px;
    }
    .bd-foot {
        padding-bottom: 28px;
    }
    .bd-facts,
    .bd-h1 small {
        max-width: none;
    }
    .bd-hero__grid {
        display: flex;
        flex-direction: column;
        align-items: stretch;
    }
    .bd-hero__copy {
        padding: 28px 0 0;
        gap: 16px;
    }
    .bd-h1 {
        font-size: clamp(56px, 17.5vw, 78px);
    }
    .bd-h1 small {
        margin-top: 12px;
        font-size: 16px;
    }
    /* the bar at the bottom of the screen has the same buttons */
    .bd-hero .bd-cta {
        display: none;
    }
    .bd-site,
    .bd-site.ss--photo {
        align-self: stretch;
        height: auto;
        min-height: 0;
        aspect-ratio: 1.25;
        margin: 18px 0 0;
    }
    .bd-site.ss--photo {
        margin: 24px calc(var(--px) * -1) 0;
    }
    .bd-stripe {
        height: 18px;
    }
    .bd-offer {
        justify-content: flex-start;
    }
    .bd-projects {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 24px 12px;
    }
    .bd-project__txt {
        display: none;
    }
    .bd-h3 {
        font-size: 23px;
    }
    .bd-about {
        grid-template-columns: minmax(0, 1fr);
        gap: 28px;
    }
}
</style>
