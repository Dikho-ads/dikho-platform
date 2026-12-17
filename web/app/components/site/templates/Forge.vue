<script setup lang="ts">
// Forge: manufacturing, industrial & wholesale (design canvas t14). Concrete grey, ink and signal blue;
// Inter Tight + IBM Plex Mono for the spec-sheet details.
import { prettyPhone, stars, trackTap, useSiteCopy, type PublicSite } from '~/utils/site';

const props = defineProps<{ site: PublicSite }>();
const s = computed(() => props.site);

const t = useSiteCopy(props.site, {
    navCapability: { en: 'Capabilities', hi: 'क्षमता', mr: 'क्षमता' },
    navProducts: { en: 'Products', hi: 'प्रोडक्ट', mr: 'उत्पादने' },
    navProcess: { en: 'Process', hi: 'प्रक्रिया', mr: 'प्रक्रिया' },
    navPlant: { en: 'Plant', hi: 'यूनिट', mr: 'युनिट' },
    quote: { en: 'Request a quote', hi: 'कोटेशन माँगें', mr: 'कोटेशन मागवा' },
    quoteLong: { en: 'Send your requirement', hi: 'अपनी ज़रूरत भेजें', mr: 'तुमची गरज पाठवा' },
    callSales: { en: 'Call sales', hi: 'सेल्स को कॉल करें', mr: 'सेल्सला कॉल करा' },
    factEstablished: { en: 'Established', hi: 'स्थापना', mr: 'स्थापना' },
    factLocation: { en: 'Location', hi: 'जगह', mr: 'ठिकाण' },
    factHours: { en: 'Working hours', hi: 'काम का समय', mr: 'कामाची वेळ' },
    factRating: { en: 'Buyer rating', hi: 'रेटिंग', mr: 'रेटिंग' },
    factRange: { en: 'Product range', hi: 'प्रोडक्ट रेंज', mr: 'उत्पादन श्रेणी' },
    factRangeValue: { en: '{n} product lines', hi: '{n} प्रोडक्ट लाइन', mr: '{n} उत्पादन प्रकार' },
    capabilityTitle: { en: 'What we do', hi: 'हम क्या करते हैं', mr: 'आम्ही काय करतो' },
    colService: { en: 'Service', hi: 'सेवा', mr: 'सेवा' },
    colDetail: { en: 'Details', hi: 'जानकारी', mr: 'तपशील' },
    colPrice: { en: 'Rate', hi: 'रेट', mr: 'दर' },
    productsTitle: { en: 'Products we make & supply', hi: 'हम क्या बनाते और सप्लाई करते हैं', mr: 'आम्ही काय बनवतो आणि पुरवतो' },
    brandsLabel: { en: 'Industries & brands', hi: 'उद्योग और ब्रांड', mr: 'उद्योग आणि ब्रँड' },
    whyTitle: { en: 'Why buyers work with us', hi: 'खरीदार हमारे साथ क्यों काम करते हैं', mr: 'खरेदीदार आमच्यासोबत का काम करतात' },
    stepsTitle: { en: 'How an order works', hi: 'ऑर्डर कैसे पूरा होता है', mr: 'ऑर्डर कशी पूर्ण होते' },
    rfqTitle: { en: 'Send your requirement. Get a quote quickly.', hi: 'अपनी ज़रूरत भेजें। जल्दी कोटेशन पाएँ।', mr: 'तुमची गरज पाठवा. लवकर कोटेशन मिळवा.' },
    rfqText: {
        en: 'Tell us the product, quantity and delivery place. We call or WhatsApp you back with a price.',
        hi: 'प्रोडक्ट, मात्रा और डिलीवरी की जगह बताएँ। हम कॉल या WhatsApp पर दाम बताएँगे।',
        mr: 'उत्पादन, प्रमाण आणि डिलिव्हरीचं ठिकाण सांगा. आम्ही कॉल किंवा WhatsApp वर दर कळवू.',
    },
    whatsappTo: { en: 'WhatsApp drawings or photos to +91 {phone}', hi: 'ड्रॉइंग या फ़ोटो WhatsApp करें: +91 {phone}', mr: 'ड्रॉइंग किंवा फोटो WhatsApp करा: +91 {phone}' },
    plantTitle: { en: 'The plant', hi: 'हमारी यूनिट', mr: 'आमचं युनिट' },
    faqTitle: { en: 'FAQs', hi: 'सवाल-जवाब', mr: 'प्रश्नोत्तरे' },
});

const place = computed(() => [s.value.address.area, s.value.address.city].filter(Boolean).join(', '));
const sub = computed(() => [s.value.type.label, place.value].filter(Boolean).join(' · '));
const phone = computed(() => s.value.contact.phone || s.value.contact.whatsapp);
const hasContact = computed(() => !!(s.value.contact.tel_link || s.value.contact.whatsapp_link));
const hasPrices = computed(() => s.value.services.some((x) => x.price));

/** The spec-sheet card in the hero, built only from real fields. */
const facts = computed(() => {
    const out: { k: string; v: string }[] = [];
    if (s.value.since_year) out.push({ k: t('factEstablished'), v: String(s.value.since_year) });
    if (place.value) out.push({ k: t('factLocation'), v: place.value });
    if (s.value.hours[0]) out.push({ k: t('factHours'), v: `${s.value.hours[0].days}, ${s.value.hours[0].time}` });
    if (s.value.products.length >= 3) out.push({ k: t('factRange'), v: t('factRangeValue', { n: s.value.products.length }) });
    if (s.value.rating) out.push({ k: t('factRating'), v: `${s.value.rating.value} / 5 · ${s.value.rating.source}` });
    return out;
});

let n = 0;
const sectionNo = computed(() => {
    n = 0;
    const next = (on: boolean) => (on ? String(++n).padStart(2, '0') : '');
    return {
        capability: next(s.value.services.length > 0),
        products: next(s.value.products.length > 0),
        why: next(s.value.highlights.length > 0),
        steps: next(s.value.steps.length > 0),
        plant: next(true),
    };
});
const pad = (i: number) => String(i + 1).padStart(2, '0');
const year = new Date().getFullYear();
const tap = (kind: 'call' | 'whatsapp' | 'directions') => trackTap(s.value.slug, kind);
</script>

<template>
    <div class="fo">
        <header class="fo-head">
            <div class="fo-wrap fo-head__in">
                <a href="#top" class="fo-brand">
                    <img v-if="s.logo_url" :src="s.logo_url" alt="" class="fo-logo" width="36" height="36" />
                    <svg v-else class="fo-logo" width="36" height="36" viewBox="0 0 36 36" aria-hidden="true"><rect x="1" y="1" width="34" height="34" fill="#111827"></rect><circle cx="18" cy="18" r="8" fill="none" stroke="#FFFFFF" stroke-width="3"></circle><path d="M18 4v6M18 26v6M4 18h6M26 18h6" stroke="#0047FF" stroke-width="3"></path></svg>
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
            <div class="fo-wrap fo-hero__grid" :class="{ solo: !facts.length && !s.cover_url }">
                <div class="fo-hero__copy">
                    <p class="fo-eyebrow">{{ s.type.label }}<template v-if="s.since_year"> · {{ t('since', { year: s.since_year }) }}</template></p>
                    <h1 class="fo-h1">
                        <template v-if="s.tagline"><span class="fo-vh">{{ s.name }}: </span>{{ s.tagline }}</template>
                        <template v-else>{{ s.name }}</template>
                    </h1>
                    <p v-if="s.about" class="fo-lead">{{ s.about }}</p>
                    <div class="fo-cta">
                        <a href="#enquire" class="fo-btn fo-btn--acc fo-btn--lg">
                            {{ t('quoteLong') }}
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"></path></svg>
                        </a>
                        <a v-if="s.contact.tel_link" :href="s.contact.tel_link" class="fo-btn fo-btn--line fo-btn--lg" @click="tap('call')">{{ t('callSales') }}</a>
                    </div>
                    <div v-if="s.offer" class="fo-offer">
                        <span class="fo-offer__tag">{{ t('offer') }}</span>
                        <span><b>{{ s.offer.title }}</b><template v-if="s.offer.detail"> · {{ s.offer.detail }}</template></span>
                        <span v-if="s.offer.ends_on" class="fo-mono fo-muted">{{ t('offerTill', { date: s.offer.ends_on }) }}</span>
                    </div>
                </div>
                <div v-if="facts.length || s.cover_url" class="fo-hero__side">
                    <img v-if="s.cover_url" :src="s.cover_url" :alt="s.name" class="fo-hero__img" />
                    <dl v-if="facts.length" class="fo-facts">
                        <div v-for="f in facts" :key="f.k">
                            <dt>{{ f.k }}</dt>
                            <dd>{{ f.v }}</dd>
                        </div>
                    </dl>
                </div>
            </div>
        </section>

        <section v-if="s.services.length" id="capability" class="fo-sec fo-sec--white">
            <div class="fo-wrap fo-side">
                <div class="fo-title">
                    <span class="fo-no">{{ sectionNo.capability }}</span>
                    <h2 class="fo-h2">{{ t('capabilityTitle') }}</h2>
                </div>
                <div class="fo-table" role="table" :class="{ noprice: !hasPrices }">
                    <div class="fo-table__head" role="row">
                        <span role="columnheader">{{ t('colService') }}</span>
                        <span role="columnheader">{{ t('colDetail') }}</span>
                        <span v-if="hasPrices" role="columnheader">{{ t('colPrice') }}</span>
                    </div>
                    <div v-for="row in s.services" :key="row.name" class="fo-table__row" role="row">
                        <b role="cell">{{ row.name }}</b>
                        <span role="cell" class="fo-table__detail">{{ row.detail }}</span>
                        <span v-if="hasPrices" role="cell" class="fo-mono fo-table__price">{{ row.price }}</span>
                    </div>
                </div>
            </div>
        </section>

        <section v-if="s.products.length" id="products" class="fo-sec">
            <div class="fo-wrap fo-stack">
                <div class="fo-title">
                    <span class="fo-no">{{ sectionNo.products }}</span>
                    <h2 class="fo-h2">{{ t('productsTitle') }}</h2>
                </div>
                <div class="fo-parts">
                    <article v-for="p in s.products" :key="p.id" class="fo-part">
                        <div class="fo-part__img">
                            <img v-if="p.image_url" :src="p.image_url" :alt="p.name" loading="lazy" />
                            <span v-else class="fo-part__ph" aria-hidden="true">
                                <svg width="56" height="56" viewBox="0 0 56 56" fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="28" cy="28" r="17"></circle><circle cx="28" cy="28" r="7"></circle><path d="M28 4v8M28 44v8M4 28h8M44 28h8" stroke-dasharray="2 3"></path></svg>
                                <b>{{ p.name.slice(0, 1) }}</b>
                            </span>
                            <span v-if="p.offer" class="fo-part__tag">{{ p.offer }}</span>
                        </div>
                        <h3 class="fo-part__name">{{ p.name }}</h3>
                        <span v-if="p.description || p.category" class="fo-mono fo-part__spec">{{ [p.category, p.description].filter(Boolean).join(' · ') }}</span>
                        <span v-if="p.price" class="fo-part__price">{{ p.price }} <s v-if="p.mrp" class="fo-muted">{{ p.mrp }}</s></span>
                    </article>
                </div>
                <div v-if="s.brands.length" class="fo-chips">
                    <span class="fo-mono fo-chips__label">{{ t('brandsLabel') }}</span>
                    <span v-for="b in s.brands" :key="b" class="fo-chip">{{ b }}</span>
                </div>
            </div>
        </section>
        <div v-else-if="s.brands.length" class="fo-wrap fo-chips fo-chips--solo">
            <span class="fo-mono fo-chips__label">{{ t('brandsLabel') }}</span>
            <span v-for="b in s.brands" :key="b" class="fo-chip">{{ b }}</span>
        </div>

        <section v-if="s.highlights.length" class="fo-sec fo-sec--white">
            <div class="fo-wrap fo-stack">
                <div class="fo-title">
                    <span class="fo-no">{{ sectionNo.why }}</span>
                    <h2 class="fo-h2">{{ t('whyTitle') }}</h2>
                </div>
                <div class="fo-why">
                    <div v-for="h in s.highlights" :key="h.title" class="fo-why__item">
                        <h3 class="fo-h3">{{ h.title }}</h3>
                        <p class="fo-body">{{ h.text }}</p>
                    </div>
                </div>
            </div>
        </section>

        <section v-if="s.steps.length" id="process" class="fo-sec fo-sec--ink">
            <div class="fo-wrap fo-stack">
                <div class="fo-title">
                    <span class="fo-no">{{ sectionNo.steps }}</span>
                    <h2 class="fo-h2">{{ t('stepsTitle') }}</h2>
                </div>
                <ol class="fo-steps">
                    <li v-for="(st, i) in s.steps" :key="i">
                        <span class="fo-mono fo-steps__no">{{ pad(i) }}</span>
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

        <section v-if="s.reviews.length" class="fo-sec" :class="{ 'fo-sec--tight': s.gallery.length >= 3 }">
            <div class="fo-wrap fo-stack">
                <div class="fo-row">
                    <h2 class="fo-h2">{{ t('reviews') }}</h2>
                    <span v-if="s.rating" class="fo-mono fo-muted">{{ t('reviewsOn', { value: s.rating.value, source: s.rating.source, count: s.rating.count }) }}</span>
                </div>
                <div class="fo-reviews">
                    <figure v-for="(r, i) in s.reviews" :key="i" class="fo-review">
                        <div class="fo-stars" role="img" :aria-label="`${r.rating}/5`">
                            <svg v-for="(on, k) in stars(r.rating)" :key="k" width="14" height="14" viewBox="0 0 24 24" :class="{ on }" aria-hidden="true"><path fill="currentColor" d="M12 3.5l2.6 5.4 5.9.8-4.3 4.1 1 5.8L12 16.9 6.8 19.6l1-5.8L3.5 9.7l5.9-.8z"></path></svg>
                        </div>
                        <blockquote>“{{ r.text }}”</blockquote>
                        <figcaption class="fo-mono fo-muted">{{ r.name }} · {{ r.source }} · {{ r.when }}</figcaption>
                    </figure>
                </div>
            </div>
        </section>

        <section id="plant" class="fo-sec" :class="{ 'fo-sec--tight': s.reviews.length }">
            <div class="fo-wrap fo-visit" :class="{ solo: !s.faqs.length }">
                <div class="fo-stack fo-stack--sm">
                    <div class="fo-title">
                        <span class="fo-no">{{ sectionNo.plant }}</span>
                        <h2 class="fo-h2">{{ t('plantTitle') }}</h2>
                    </div>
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
                        <details v-for="(f, i) in s.faqs" :key="i" class="fo-faq" :open="i === 0">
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
    --px: 56px;
    --sec: 96px;
    --sans: 'Inter Tight', 'Noto Sans Devanagari', system-ui, sans-serif;
    --mono: 'IBM Plex Mono', 'Noto Sans Devanagari', ui-monospace, monospace;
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
.fo-vh {
    position: absolute;
    width: 1px;
    height: 1px;
    overflow: hidden;
    clip: rect(0 0 0 0);
    white-space: nowrap;
}
.fo-mono {
    font-family: var(--mono);
    font-size: 13px;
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
    font: 600 clamp(38px, 4.6vw, 64px) / 1.04 var(--sans);
    letter-spacing: -0.04em;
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
.fo-title {
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.fo-no {
    font: 500 12px/1 var(--mono);
    color: var(--muted);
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
    font: 400 12px/1.25 var(--mono);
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
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    height: 46px;
    padding: 0 18px;
    text-decoration: none;
    font: 600 14.5px/1 var(--sans);
    white-space: nowrap;
}
.fo-btn--lg {
    height: 52px;
    padding: 0 22px;
    font-size: 15.5px;
}
.fo-btn--acc {
    background: var(--acc);
    color: #fff !important;
}
.fo-btn--acc:hover {
    background: #0039cc;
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

/* hero */
.fo-hero {
    padding: 80px 0 96px;
}
.fo-hero__grid {
    display: grid;
    grid-template-columns: minmax(0, 1.4fr) minmax(0, 1fr);
    gap: 72px;
    align-items: start;
}
.fo-hero__grid.solo {
    grid-template-columns: minmax(0, 1fr);
    max-width: 900px;
}
.fo-hero__copy {
    display: flex;
    flex-direction: column;
    gap: 24px;
}
.fo-eyebrow {
    font: 500 12.5px/1.4 var(--mono);
    letter-spacing: 0.04em;
    color: var(--acc);
}
.fo-lead {
    font-size: 17.5px;
    color: var(--body);
    max-width: 600px;
}
.fo-cta {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
}
.fo-offer {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px 12px;
    padding: 14px 16px;
    background: var(--white);
    border: 1px solid var(--line);
    border-left: 3px solid var(--acc);
    font-size: 15px;
}
.fo-offer__tag {
    font: 500 11.5px/1 var(--mono);
    text-transform: uppercase;
    letter-spacing: 0.06em;
    color: var(--acc);
}
.fo-hero__side {
    display: flex;
    flex-direction: column;
}
.fo-hero__img {
    width: 100%;
    height: 260px;
    object-fit: cover;
    display: block;
}
.fo-facts {
    margin: 0;
    background: var(--ink);
    color: var(--bg);
    padding: 16px 28px;
    display: flex;
    flex-direction: column;
}
.fo-facts div {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1.3fr);
    gap: 12px;
    padding: 13px 0;
    border-bottom: 1px solid #263042;
}
.fo-facts div:last-child {
    border-bottom: 0;
}
.fo-facts dt {
    font: 400 12.5px/1.4 var(--mono);
    color: #9ca3af;
    text-transform: uppercase;
    letter-spacing: 0.03em;
}
.fo-facts dd {
    margin: 0;
    font-weight: 500;
    font-size: 15px;
    line-height: 1.4;
    text-align: right;
}

/* sections */
.fo-sec {
    padding: var(--sec) 0;
}
.fo-sec--tight {
    padding-top: 0;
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
.fo-sec--ink .fo-no {
    color: #9ca3af;
}
.fo-sec--blue {
    background: var(--acc);
    color: #fff;
}
.fo-side {
    display: grid;
    grid-template-columns: 320px minmax(0, 1fr);
    gap: 72px;
}
.fo-table {
    border: 1px solid var(--line);
}
.fo-table__head,
.fo-table__row {
    display: grid;
    grid-template-columns: minmax(0, 1.1fr) minmax(0, 1.6fr) minmax(0, 0.7fr);
    gap: 16px;
    padding: 14px 16px;
}
.fo-table.noprice .fo-table__head,
.fo-table.noprice .fo-table__row {
    grid-template-columns: minmax(0, 1fr) minmax(0, 1.6fr);
}
.fo-table__head {
    background: var(--bg);
    font: 500 12px/1.3 var(--mono);
    text-transform: uppercase;
    letter-spacing: 0.03em;
    color: var(--muted);
}
.fo-table__row {
    border-top: 1px solid var(--line2);
    font-size: 15px;
    line-height: 1.4;
}
.fo-table__row b {
    font-weight: 600;
}
.fo-table__detail {
    color: var(--body);
}
.fo-table__price {
    font-size: 14px;
    text-align: right;
}
.fo-parts {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 1px;
    background: var(--line);
    border: 1px solid var(--line);
}
.fo-part {
    background: var(--white);
    padding: 14px;
    display: flex;
    flex-direction: column;
    gap: 8px;
}
.fo-part__img {
    aspect-ratio: 4 / 3;
    position: relative;
    margin-bottom: 4px;
    background: #eef0f3;
    overflow: hidden;
}
.fo-part__img img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.fo-part__ph {
    position: absolute;
    inset: 0;
    display: grid;
    place-items: center;
    color: #9aa8c7;
    background:
        linear-gradient(90deg, rgba(0, 71, 255, 0.07) 1px, transparent 1px) 0 0 / 16px 16px,
        linear-gradient(0deg, rgba(0, 71, 255, 0.07) 1px, transparent 1px) 0 0 / 16px 16px,
        #eef2fb;
}
.fo-part__ph svg,
.fo-part__ph b {
    grid-area: 1 / 1;
}
.fo-part__ph b {
    font: 600 22px/1 var(--sans);
    color: var(--acc);
    text-transform: uppercase;
}
.fo-part__tag {
    position: absolute;
    left: 8px;
    top: 8px;
    background: var(--ink);
    color: #fff;
    font: 500 11px/1 var(--mono);
    padding: 6px 8px;
}
.fo-part__name {
    margin: 0;
    font: 600 16px/1.3 var(--sans);
}
.fo-part__spec {
    font-size: 12.5px;
    color: var(--muted);
}
.fo-part__price {
    margin-top: auto;
    font-weight: 600;
    font-size: 16px;
}
.fo-part__price s {
    font-size: 13px;
    font-weight: 400;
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
.fo-why {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
    border-top: 1px solid var(--line);
}
.fo-why__item {
    padding: 22px 24px 0 0;
    display: flex;
    flex-direction: column;
    gap: 8px;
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
    color: #7ea2ff;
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
    color: #dce6ff;
}
.fo-rfq__wa {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    align-self: flex-start;
    min-height: 52px;
    padding: 0 18px;
    border: 1px solid #7ea2ff;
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
    font-size: 17px;
    line-height: 1.55;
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
    font: 400 13px/1.6 var(--mono);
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
    .fo-side {
        grid-template-columns: minmax(0, 1fr);
        gap: 28px;
    }
}
@media (max-width: 760px) {
    .fo {
        --px: 20px;
        --sec: 64px;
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
    .fo-hero {
        padding: 40px 0 56px;
    }
    .fo-hero__grid,
    .fo-visit,
    .fo-rfq {
        grid-template-columns: minmax(0, 1fr);
        gap: 28px;
    }
    .fo-facts {
        padding: 8px 20px;
    }
    .fo-table__head {
        display: none;
    }
    .fo-table__row,
    .fo-table.noprice .fo-table__row {
        grid-template-columns: minmax(0, 1fr) auto;
        gap: 4px 12px;
    }
    .fo-table__detail {
        grid-column: 1 / -1;
        grid-row: 2;
        font-size: 14px;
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
}
</style>
