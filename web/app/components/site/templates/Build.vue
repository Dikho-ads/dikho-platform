<script setup lang="ts">
// Build: construction, real estate, interiors, hardware and home repairs (design canvas t07).
// Warm concrete grey, near-black and safety orange, Barlow Condensed + Barlow. Builders and property
// dealers get project words (configurations, site office); other home businesses get plain service words.
import { prettyPhone, stars, trackTap, useSiteCopy, type PublicSite } from '~/utils/site';
import type { SiteWordKey } from '~/utils/site-words';

const props = defineProps<{ site: PublicSite }>();
const s = computed(() => props.site);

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
    bandOther: 'enquireBand',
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
    plansTitle: { en: 'Configurations', hi: 'फ़्लैट के प्रकार', mr: 'फ्लॅटचे प्रकार' },
    plansNote: {
        en: 'Prices exclude stamp duty, registration and GST. Ask us for the full cost sheet.',
        hi: 'दाम में स्टांप ड्यूटी, रजिस्ट्रेशन और GST शामिल नहीं। पूरी कॉस्ट शीट हमसे माँगें।',
        mr: 'किमतीत स्टॅम्प ड्युटी, नोंदणी आणि GST समाविष्ट नाही. पूर्ण कॉस्ट शीट आमच्याकडून मागवा.',
    },
    colType: { en: 'Type', hi: 'प्रकार', mr: 'प्रकार' },
    colService: { en: 'Service', hi: 'सेवा', mr: 'सेवा' },
    colDetails: { en: 'Details', hi: 'जानकारी', mr: 'माहिती' },
    colPrice: { en: 'Starting price', hi: 'शुरुआती दाम', mr: 'सुरुवातीची किंमत' },
    projectsTitle: { en: 'Our projects', hi: 'हमारे प्रोजेक्ट', mr: 'आमचे प्रोजेक्ट' },
    stockTitle: { en: 'In stock', hi: 'स्टॉक में', mr: 'स्टॉकमध्ये' },
    amenitiesTitle: { en: 'Amenities', hi: 'सुविधाएँ', mr: 'सुविधा' },
    loansFrom: { en: 'Home loans from', hi: 'होम लोन यहाँ से', mr: 'गृहकर्ज यांच्याकडून' },
    bandRealty: { en: 'Come and see the site', hi: 'साइट देखने आइए', mr: 'साइट पाहायला या' },
    residentsTitle: { en: 'From our residents', hi: 'हमारे निवासियों से', mr: 'आमच्या रहिवाशांकडून' },
    siteOffice: { en: 'Site office', hi: 'साइट ऑफ़िस', mr: 'साइट ऑफिस' },
    specSince: { en: 'Since', hi: 'से', mr: 'पासून' },
    specLocation: { en: 'Location', hi: 'जगह', mr: 'ठिकाण' },
    specRating: { en: 'Rating', hi: 'रेटिंग', mr: 'रेटिंग' },
    specToday: { en: 'Today', hi: 'आज', mr: 'आज' },
    navProjects: { en: 'Projects', hi: 'प्रोजेक्ट', mr: 'प्रोजेक्ट' },
}, FROM_TYPE);

const realty = computed(() => ['builder', 'real_estate'].includes(s.value.type.key));
const store = computed(() => s.value.type.key === 'building_materials');
const place = computed(() => [s.value.address.area, s.value.address.city].filter(Boolean).join(', '));
const sub = computed(() => [s.value.type.label, s.value.address.city].filter(Boolean).join(' · '));
const phone = computed(() => s.value.contact.phone || s.value.contact.whatsapp);
const hasContact = computed(() => !!(s.value.contact.tel_link || s.value.contact.whatsapp_link));
const hasMap = computed(() => !!(s.value.address.lat && s.value.address.lng));
const productsTitle = computed(() => (realty.value ? t('projectsTitle') : store.value ? t('stockTitle') : t('workTitle')));
const spec = computed(() => {
    const out: { k: string; v: string }[] = [];
    if (s.value.since_year) out.push({ k: t('specSince'), v: String(s.value.since_year) });
    if (place.value) out.push({ k: t('specLocation'), v: place.value });
    if (s.value.rating) out.push({ k: t('specRating'), v: `${s.value.rating.value} ★ ${s.value.rating.source}` });
    if (s.value.open_now) out.push({ k: t('specToday'), v: s.value.open_now.label });
    return out;
});
const year = new Date().getFullYear();
const tap = (kind: 'call' | 'whatsapp' | 'directions') => trackTap(s.value.slug, kind);
</script>

<template>
    <div class="bd">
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

        <section id="top" class="bd-hero" :class="{ photo: !!s.cover_url }">
            <img v-if="s.cover_url" :src="s.cover_url" :alt="s.name" class="bd-hero__img" fetchpriority="high" />
            <svg v-else-if="s.type.group === 'construction'" class="bd-hero__art" viewBox="0 0 640 420" preserveAspectRatio="xMaxYMax meet" aria-hidden="true">
                <g fill="none" stroke="#4a4844" stroke-width="2">
                    <path d="M60 420V150h120v270M180 420V90h150v330M330 420V200h110v220M440 420V120h140v300"></path>
                    <path d="M210 90V60h90v30M470 120V96h80v24"></path>
                </g>
                <g fill="#3a3935">
                    <rect v-for="r in 9" :key="'a' + r" x="84" :y="150 + r * 26" width="22" height="12"></rect>
                    <rect v-for="r in 9" :key="'b' + r" x="132" :y="150 + r * 26" width="22" height="12"></rect>
                    <rect v-for="r in 11" :key="'c' + r" x="208" :y="96 + r * 28" width="26" height="14"></rect>
                    <rect v-for="r in 11" :key="'d' + r" x="276" :y="96 + r * 28" width="26" height="14"></rect>
                    <rect v-for="r in 10" :key="'e' + r" x="468" :y="126 + r * 28" width="26" height="14"></rect>
                    <rect v-for="r in 10" :key="'f' + r" x="526" :y="126 + r * 28" width="26" height="14"></rect>
                </g>
                <path d="M600 40v380M560 40h110M600 40l-40 40" stroke-width="3" fill="none" style="stroke: var(--org)"></path>
            </svg>
            <div class="bd-wrap bd-hero__in">
                <span class="bd-tag">{{ s.offer ? s.offer.title : s.type.label }}</span>
                <h1 class="bd-h1">{{ s.name }}</h1>
                <p v-if="s.tagline" class="bd-hero__tag">{{ s.tagline }}</p>
                <p v-if="s.about" class="bd-hero__lead">{{ s.about }}</p>
                <p v-if="s.offer && (s.offer.detail || s.offer.ends_on)" class="bd-hero__offer">
                    <template v-if="s.offer.detail">{{ s.offer.detail }}</template>
                    <template v-if="s.offer.detail && s.offer.ends_on"> · </template>
                    <template v-if="s.offer.ends_on">{{ t('offerTill', { date: s.offer.ends_on }) }}</template>
                </p>
                <div v-if="hasContact" class="bd-cta">
                    <a v-if="s.contact.whatsapp_link" :href="s.contact.whatsapp_link" class="bd-btn bd-btn--org bd-btn--lg" @click="tap('whatsapp')">{{ realty ? t('bookWhatsapp') : t('quoteWhatsapp') }}</a>
                    <a v-if="s.contact.tel_link" :href="s.contact.tel_link" class="bd-btn bd-btn--ghost bd-btn--lg" @click="tap('call')">{{ t('callNumber', { phone: prettyPhone(phone) }) }}</a>
                </div>
            </div>
        </section>
        <div v-if="spec.length" class="bd-spec">
            <div class="bd-wrap bd-spec__grid">
                <div v-for="x in spec" :key="x.k" class="bd-spec__item">
                    <span class="bd-spec__k">{{ x.k }}</span>
                    <span class="bd-spec__v">{{ x.v }}</span>
                </div>
            </div>
        </div>

        <section v-if="s.services.length" id="prices" class="bd-sec">
            <div class="bd-wrap bd-side">
                <div class="bd-side__head">
                    <h2 class="bd-h2">{{ realty ? t('plansTitle') : t('servicesTitle') }}</h2>
                    <p v-if="s.services.some((x) => x.price)" class="bd-body">{{ realty ? t('plansNote') : t('servicesNote') }}</p>
                </div>
                <div class="bd-table">
                    <div class="bd-table__head bd-desk">
                        <span>{{ realty ? t('colType') : t('colService') }}</span><span>{{ t('colDetails') }}</span><span>{{ t('colPrice') }}</span>
                    </div>
                    <div v-for="row in s.services" :key="row.name" class="bd-table__row">
                        <span class="bd-table__name">{{ row.name }}</span>
                        <span class="bd-table__detail">{{ row.detail }}</span>
                        <span class="bd-table__price">{{ row.price }}</span>
                    </div>
                </div>
            </div>
        </section>

        <section v-if="s.products.length" id="work" class="bd-sec bd-sec--white">
            <div class="bd-wrap bd-stack">
                <h2 class="bd-h2">{{ productsTitle }}</h2>
                <div class="bd-projects">
                    <article v-for="p in s.products" :key="p.id" class="bd-project">
                        <div class="bd-project__img">
                            <img v-if="p.image_url" :src="p.image_url" :alt="p.name" loading="lazy" />
                            <span v-else class="bd-project__ph" aria-hidden="true">
                                <b v-if="s.type.group !== 'construction'" class="bd-project__ini">{{ p.name.trim().charAt(0) }}</b>
                                <svg v-else width="64" height="64" viewBox="0 0 34 34"><path d="M3 31V14L17 4l14 10v17" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"></path><path d="M12 31V20h10v11" fill="none" stroke-width="2" style="stroke: var(--org)"></path></svg>
                            </span>
                            <span v-if="p.offer || p.category" class="bd-project__tag" :class="{ alt: !p.offer }">{{ p.offer || p.category }}</span>
                        </div>
                        <h3 class="bd-h3">{{ p.name }}</h3>
                        <p v-if="p.description" class="bd-body">{{ p.description }}</p>
                        <span v-if="p.price" class="bd-project__price">{{ p.price }} <s v-if="p.mrp">{{ p.mrp }}</s></span>
                    </article>
                </div>
            </div>
        </section>

        <div v-if="s.brands.length" class="bd-brands">
            <div class="bd-wrap bd-brands__in">
                <span class="bd-brands__k">{{ realty ? t('loansFrom') : t('brandsWeUse') }}</span>
                <span v-for="b in s.brands" :key="b" class="bd-brands__b">{{ b }}</span>
            </div>
        </div>

        <section v-if="s.highlights.length" id="amenities" class="bd-sec">
            <div class="bd-wrap bd-side">
                <h2 class="bd-h2">{{ realty ? t('amenitiesTitle') : t('whyUs') }}</h2>
                <div class="bd-amen" :class="{ text: s.highlights.some((h) => h.text) }">
                    <div v-for="h in s.highlights" :key="h.title" class="bd-amen__item">
                        <i aria-hidden="true"></i>
                        <span class="bd-amen__txt">
                            <b>{{ h.title }}</b>
                            <span v-if="h.text" class="bd-body">{{ h.text }}</span>
                        </span>
                    </div>
                </div>
            </div>
        </section>

        <section v-if="s.steps.length" class="bd-sec bd-sec--white">
            <div class="bd-wrap bd-stack">
                <h2 class="bd-h2">{{ t('stepsTitle') }}</h2>
                <ol class="bd-steps">
                    <li v-for="(st, i) in s.steps" :key="i">
                        <span class="bd-steps__no">{{ String(i + 1).padStart(2, '0') }}</span>
                        <h3 class="bd-h3">{{ st.title }}</h3>
                        <p class="bd-body">{{ st.text }}</p>
                    </li>
                </ol>
            </div>
        </section>

        <section v-if="hasContact" class="bd-band">
            <div class="bd-wrap bd-band__in">
                <h2 class="bd-h2">{{ realty ? t('bandRealty') : t('bandOther') }}</h2>
                <div class="bd-cta">
                    <a v-if="s.contact.whatsapp_link" :href="s.contact.whatsapp_link" class="bd-btn bd-btn--black bd-btn--lg" @click="tap('whatsapp')">{{ realty ? t('bookWhatsapp') : t('quoteWhatsapp') }}</a>
                    <a v-if="s.contact.tel_link" :href="s.contact.tel_link" class="bd-btn bd-btn--outline bd-btn--lg" @click="tap('call')">{{ realty ? t('callSales') : t('call') }}</a>
                </div>
            </div>
        </section>

        <section v-if="s.gallery.length >= 3" class="bd-sec">
            <div class="bd-wrap bd-stack">
                <h2 class="bd-h2">{{ t('gallery') }}</h2>
                <div class="bd-gallery">
                    <figure v-for="(g, i) in s.gallery" :key="i">
                        <img :src="g.url" :alt="g.caption || s.name" loading="lazy" />
                    </figure>
                </div>
            </div>
        </section>

        <section v-if="s.reviews.length" class="bd-sec bd-sec--white">
            <div class="bd-wrap bd-stack">
                <div class="bd-row">
                    <h2 class="bd-h2">{{ realty ? t('residentsTitle') : t('reviewsTitle') }}</h2>
                    <span v-if="s.rating" class="bd-muted">{{ t('reviewsOn', { value: s.rating.value, source: s.rating.source, count: s.rating.count }) }}</span>
                </div>
                <div class="bd-reviews">
                    <figure v-for="(r, i) in s.reviews" :key="i" class="bd-review">
                        <div class="bd-stars" role="img" :aria-label="`${r.rating}/5`">
                            <svg v-for="(on, k) in stars(r.rating)" :key="k" width="15" height="15" viewBox="0 0 24 24" :class="{ on }" aria-hidden="true"><path fill="currentColor" d="M12 3.5l2.6 5.4 5.9.8-4.3 4.1 1 5.8L12 16.9 6.8 19.6l1-5.8L3.5 9.7l5.9-.8z"></path></svg>
                        </div>
                        <blockquote>“{{ r.text }}”</blockquote>
                        <figcaption><b>{{ r.name }}</b> · {{ r.source }} · {{ r.when }}</figcaption>
                    </figure>
                </div>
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
                        <details v-for="(f, i) in s.faqs" :key="i" class="bd-faq" :open="i === 0">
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
    --sec: 104px;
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
    font: 700 clamp(56px, 8.4vw, 120px) / 0.9 var(--cond);
    text-transform: uppercase;
    letter-spacing: 0.005em;
    overflow-wrap: break-word;
    text-wrap: balance;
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
.bd-btn--ghost {
    border: 2px solid rgba(255, 255, 255, 0.55);
    color: #fff !important;
}
.bd-btn--ghost:hover {
    border-color: #fff;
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

/* hero */
.bd-hero {
    position: relative;
    background: linear-gradient(180deg, #3b3a37 0%, #1e1e1e 100%);
    color: #fff;
    min-height: 640px;
    display: flex;
    align-items: flex-end;
    overflow: hidden;
}
.bd-hero__img {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
}
.bd-hero.photo::before {
    content: '';
    position: absolute;
    inset: 0;
    z-index: 1;
    background: linear-gradient(180deg, rgba(22, 22, 22, 0.15) 0%, rgba(22, 22, 22, 0.55) 45%, rgba(22, 22, 22, 0.92) 100%);
}
.bd-hero__art {
    position: absolute;
    right: 0;
    bottom: 0;
    width: min(56vw, 760px);
    height: auto;
    opacity: 0.9;
}
.bd-hero__in {
    position: relative;
    z-index: 2;
    width: 100%;
    padding-top: 64px;
    padding-bottom: 64px;
    display: flex;
    flex-direction: column;
    gap: 18px;
}
.bd-tag {
    align-self: flex-start;
    background: var(--org);
    color: var(--ink);
    font: 600 13px/1.2 var(--sans);
    letter-spacing: 0.06em;
    text-transform: uppercase;
    padding: 8px 12px;
}
.bd-hero__tag {
    font: 600 clamp(22px, 2.2vw, 30px) / 1.2 var(--cond);
    max-width: 760px;
}
.bd-hero__lead {
    font-size: 18px;
    line-height: 1.55;
    color: #e2dfda;
    max-width: 640px;
}
.bd-hero__offer {
    font-size: 15px;
    color: var(--stone);
}
.bd-cta {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    padding-top: 6px;
}
.bd-spec {
    background: var(--ink);
    color: var(--bg);
}
.bd-spec__grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
}
.bd-spec__item {
    padding: 20px 20px 20px 0;
    border-top: 1px solid #333;
    display: flex;
    flex-direction: column;
    gap: 6px;
    min-width: 0;
}
.bd-spec__k {
    font: 500 12px/1.2 var(--sans);
    letter-spacing: 0.1em;
    text-transform: uppercase;
    color: var(--stone);
}
.bd-spec__v {
    font: 600 22px/1.15 var(--cond);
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
.bd-table {
    background: var(--white);
    align-self: start;
}
.bd-table__head,
.bd-table__row {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1.3fr) minmax(0, 1fr);
    gap: 16px;
    padding: 18px 20px;
}
.bd-table__head {
    padding: 14px 20px;
    background: var(--ink);
    color: var(--bg);
    font: 600 13px/1.2 var(--sans);
    letter-spacing: 0.06em;
    text-transform: uppercase;
}
.bd-table__row {
    border-bottom: 1px solid var(--line2);
    align-items: baseline;
}
.bd-table__name {
    font: 700 21px/1.1 var(--cond);
}
.bd-table__detail {
    color: var(--ink2);
    font-size: 15.5px;
    line-height: 1.45;
}
.bd-table__price {
    font-weight: 600;
}
.bd-projects {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 32px 20px;
}
.bd-project {
    display: flex;
    flex-direction: column;
    gap: 12px;
}
.bd-project__img {
    aspect-ratio: 4 / 3;
    position: relative;
    background: #d9d5ce;
    margin-bottom: 4px;
}
.bd-project__img img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.bd-project__ini {
    font-size: 48px;
    line-height: 1;
}
.bd-project__ph {
    position: absolute;
    inset: 0;
    display: grid;
    place-items: center;
    color: var(--ink);
    background: linear-gradient(135deg, #e2dfda 0%, #cfcbc4 100%);
}
.bd-project__tag {
    position: absolute;
    left: 0;
    top: 14px;
    background: var(--org);
    color: var(--ink);
    font: 600 12.5px/1.2 var(--sans);
    letter-spacing: 0.06em;
    text-transform: uppercase;
    padding: 7px 10px;
}
.bd-project__tag.alt {
    background: var(--ink);
    color: #fff;
}
.bd-project__price {
    font: 700 20px/1 var(--cond);
}
.bd-project__price s {
    font-size: 15px;
    font-weight: 500;
    color: var(--muted);
}
.bd-brands {
    background: var(--white);
    border-top: 1px solid var(--line2);
}
.bd-brands__in {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 10px 32px;
    padding-top: 22px;
    padding-bottom: 22px;
}
.bd-brands__k {
    font: 500 13px/1.2 var(--sans);
    letter-spacing: 0.08em;
    text-transform: uppercase;
    color: var(--muted);
}
.bd-brands__b {
    font: 700 20px/1 var(--cond);
    text-transform: uppercase;
}
.bd-amen {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    border-top: 2px solid var(--ink);
    column-gap: 20px;
}
.bd-amen.text {
    grid-template-columns: repeat(2, minmax(0, 1fr));
}
.bd-amen__item {
    padding: 18px 0;
    border-bottom: 1px solid var(--line);
    display: flex;
    gap: 12px;
    align-items: baseline;
}
.bd-amen__item i {
    width: 8px;
    height: 8px;
    background: var(--org);
    flex: none;
    transform: translateY(-2px);
}
.bd-amen__txt {
    display: flex;
    flex-direction: column;
    gap: 4px;
}
.bd-amen__txt b {
    font: 500 16.5px/1.3 var(--sans);
}
.bd-amen.text .bd-amen__txt b {
    font-weight: 600;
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
    color: var(--org);
}
.bd-band {
    background: var(--org);
    color: var(--ink);
}
.bd-band__in {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
    padding-top: 64px;
    padding-bottom: 64px;
}
.bd-band .bd-h2 {
    max-width: 720px;
}
.bd-band .bd-cta {
    padding-top: 0;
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
        --sec: 64px;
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
    .bd-hero {
        min-height: 520px;
    }
    .bd-hero__in {
        padding-top: 120px;
        padding-bottom: 40px;
    }
    .bd-hero__art {
        width: 92vw;
        opacity: 0.55;
        top: 0;
        bottom: auto;
    }
    .bd-h1 {
        font-size: 52px;
    }
    .bd-h2 {
        font-size: 40px;
    }
    .bd-hero__lead {
        font-size: 16.5px;
    }
    .bd-cta .bd-btn {
        flex: 1 1 100%;
    }
    .bd-spec__grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .bd-spec__v {
        font-size: 20px;
    }
    .bd-side,
    .bd-visit {
        grid-template-columns: minmax(0, 1fr);
    }
    .bd-table__row {
        grid-template-columns: minmax(0, 1fr) auto;
        gap: 6px 16px;
        padding: 16px;
    }
    .bd-table__name {
        grid-column: 1;
    }
    .bd-table__price {
        grid-column: 2;
        grid-row: 1;
        text-align: right;
    }
    .bd-table__detail {
        grid-column: 1 / -1;
    }
    .bd-projects,
    .bd-reviews {
        grid-template-columns: minmax(0, 1fr);
    }
    .bd-amen {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        column-gap: 14px;
    }
    .bd-amen.text {
        grid-template-columns: minmax(0, 1fr);
    }
    .bd-band__in {
        padding-top: 44px;
        padding-bottom: 44px;
    }
    .bd-map {
        min-height: 300px;
    }
    .bd-foot {
        padding-bottom: 28px;
    }
}
</style>
