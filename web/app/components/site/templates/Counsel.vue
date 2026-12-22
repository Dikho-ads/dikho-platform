<script setup lang="ts">
// Counsel: professional services, and the fallback for any other business (design canvas t06).
// Light grey and white, navy ink with a brass accent, IBM Plex Serif + IBM Plex Sans. Must look complete
// with only a name, phone, address and hours, so the hero card falls back to opening hours.
import { prettyPhone, stars, trackTap, useSiteCopy, type PublicSite } from '~/utils/site';
import type { SiteWordKey } from '~/utils/site-words';

const props = defineProps<{ site: PublicSite }>();
const s = computed(() => props.site);

/** Words that depend on the kind of business (site-words.ts): this design only styles them. */
const FROM_TYPE: Record<string, SiteWordKey> = {
    getInTouch: 'ctaHead',
    askWhatsapp: 'cta',
    callOffice: 'callPlace',
    callUs: 'callShort',
    servicesNote: 'servicesNote',
    servicesPlain: 'servicesNote',
    stepsTitle: 'stepsTitle',
    whyTitle: 'whyTitle',
    reviewsTitle: 'reviewsTitle',
    faqTitle: 'faqTitle',
    navServices: 'servicesNav',
    gallery: 'photosTitle',
    hours: 'hoursTitle',
    products: 'productsTitle',
};
const t = useSiteCopy(props.site, {
    consult: { en: 'Book a consultation', hi: 'मिलने का समय लें', mr: 'भेटीची वेळ घ्या' },
    whoWeServe: { en: 'Who we work with', hi: 'हम किनके साथ काम करते हैं', mr: 'आम्ही कोणासोबत काम करतो' },
    atAGlance: { en: 'At a glance', hi: 'एक नज़र में', mr: 'एका नजरेत' },
    talkTitle: { en: 'Talk to us', hi: 'हमसे बात करें', mr: 'आमच्याशी बोला' },
    talkText: {
        en: 'Send your question on WhatsApp or call during office hours. We reply the same working day.',
        hi: 'अपना सवाल WhatsApp पर भेजें या ऑफ़िस के समय कॉल करें। हम उसी कामकाजी दिन जवाब देते हैं।',
        mr: 'तुमचा प्रश्न WhatsApp वर पाठवा किंवा ऑफिसच्या वेळेत कॉल करा. आम्ही त्याच कामाच्या दिवशी उत्तर देतो.',
    },
    whatsappNo: { en: 'WhatsApp +91 {phone}', hi: 'WhatsApp +91 {phone}', mr: 'WhatsApp +91 {phone}' },
    onRating: { en: '{value} ★ on {source}', hi: '{source} पर {value} ★', mr: '{source} वर {value} ★' },
    navFaq: { en: 'FAQs', hi: 'सवाल', mr: 'प्रश्न' },
    navContact: { en: 'Contact', hi: 'संपर्क', mr: 'संपर्क' },
    todayLabel: { en: 'Today', hi: 'आज', mr: 'आज' },
}, FROM_TYPE);

const PROFESSIONAL = ['ca_tax', 'lawyer', 'finance', 'agency'];
const professional = computed(() => PROFESSIONAL.includes(s.value.type.key));
const place = computed(() => [s.value.address.area, s.value.address.city].filter(Boolean).join(', '));
const sub = computed(() => [s.value.type.label, s.value.address.city].filter(Boolean).join(' · '));
const eyebrow = computed(() => {
    const bits: string[] = [];
    if (s.value.since_year) bits.push(t('since', { year: s.value.since_year }));
    if (s.value.rating) bits.push(t('onRating', { value: s.value.rating.value, source: s.value.rating.source }));
    if (!bits.length) bits.push(sub.value);
    return bits.join(' · ');
});
const phone = computed(() => s.value.contact.phone || s.value.contact.whatsapp);
const hasContact = computed(() => !!(s.value.contact.tel_link || s.value.contact.whatsapp_link));
const hasPrices = computed(() => s.value.services.some((x) => x.price));
const showAside = computed(() => s.value.brands.length > 0 || s.value.hours.length > 0);
// Sections alternate white / grey in the order they appear, whichever ones the business has data for.
const tone = computed(() => {
    const shown: [string, boolean][] = [
        ['services', s.value.services.length > 0],
        ['products', s.value.products.length > 0],
        ['steps', s.value.steps.length > 0],
        ['highlights', s.value.highlights.length > 0],
        ['gallery', s.value.gallery.length >= 3],
        ['reviews', s.value.reviews.length > 0],
        ['faq', s.value.faqs.length > 0],
        ['enquire', true],
    ];
    const out: Record<string, string> = {};
    let white = true;
    for (const [key, on] of shown) {
        if (!on) continue;
        out[key] = white ? 'cs-sec--white' : '';
        white = !white;
    }
    return out;
});
const num = (i: number) => String(i + 1).padStart(2, '0');
const year = new Date().getFullYear();
const tap = (kind: 'call' | 'whatsapp' | 'directions') => trackTap(s.value.slug, kind);
</script>

<template>
    <div class="cs">
        <header class="cs-head">
            <div class="cs-wrap cs-head__in">
                <a href="#top" class="cs-brand">
                    <img v-if="s.logo_url" :src="s.logo_url" alt="" class="cs-logo" width="40" height="40" />
                    <span class="cs-brand__txt">
                        <span class="cs-brand__name">{{ s.name }}</span>
                        <span class="cs-brand__sub">{{ sub }}</span>
                    </span>
                </a>
                <nav class="cs-nav cs-desk" aria-label="Sections">
                    <a v-if="s.services.length" href="#services">{{ t('navServices') }}</a>
                    <a v-if="s.faqs.length" href="#faq">{{ t('navFaq') }}</a>
                    <a href="#contact">{{ t('navContact') }}</a>
                </nav>
                <a href="#enquire" class="cs-btn cs-btn--navy cs-desk">{{ professional ? t('consult') : t('getInTouch') }}</a>
                <details class="cs-menu cs-mob">
                    <summary :aria-label="t('openMenu')">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"></path></svg>
                    </summary>
                    <nav class="cs-menu__list">
                        <a v-if="s.services.length" href="#services">{{ t('navServices') }}</a>
                        <a v-if="s.faqs.length" href="#faq">{{ t('navFaq') }}</a>
                        <a href="#enquire">{{ t('enquireTitle') }}</a>
                        <a href="#contact">{{ t('navContact') }}</a>
                    </nav>
                </details>
            </div>
        </header>

        <section id="top" class="cs-hero">
            <div class="cs-wrap cs-hero__grid" :class="{ solo: !showAside }">
                <div class="cs-hero__copy">
                    <span class="cs-eyebrow"><i aria-hidden="true"></i>{{ eyebrow }}</span>
                    <h1 class="cs-h1">
                        <template v-if="s.tagline"><span class="cs-vh">{{ s.name }}: </span>{{ s.tagline }}</template>
                        <template v-else>{{ s.name }}</template>
                    </h1>
                    <p v-if="s.about" class="cs-lead">{{ s.about }}</p>
                    <div v-if="hasContact" class="cs-cta">
                        <a v-if="s.contact.whatsapp_link" :href="s.contact.whatsapp_link" class="cs-btn cs-btn--navy cs-btn--lg" @click="tap('whatsapp')">{{ t('askWhatsapp') }}</a>
                        <a v-if="s.contact.tel_link" :href="s.contact.tel_link" class="cs-btn cs-btn--line cs-btn--lg" @click="tap('call')">{{ professional ? t('callOffice') : t('callUs') }}</a>
                    </div>
                    <div v-if="s.offer" class="cs-offer">
                        <span class="cs-offer__tag">{{ t('offer') }}</span>
                        <span><a v-if="s.offer.url" :href="s.offer.url" style="color: inherit; text-decoration: underline; text-underline-offset: 3px"><b>{{ s.offer.title }}</b></a><b v-else>{{ s.offer.title }}</b><template v-if="s.offer.detail"> · {{ s.offer.detail }}</template></span>
                        <span v-if="s.offer.ends_on" class="cs-muted">{{ t('offerTill', { date: s.offer.ends_on }) }}</span>
                    </div>
                </div>
                <aside v-if="showAside" class="cs-aside">
                    <template v-if="s.brands.length">
                        <h2 class="cs-aside__h">{{ professional ? t('whoWeServe') : t('atAGlance') }}</h2>
                        <div v-for="(b, i) in s.brands" :key="b" class="cs-aside__row">
                            <span class="cs-no">{{ num(i) }}</span><span>{{ b }}</span>
                        </div>
                    </template>
                    <template v-else>
                        <h2 class="cs-aside__h">{{ t('hours') }}</h2>
                        <div v-if="s.open_now" class="cs-aside__row">
                            <span class="cs-dot" :class="{ closed: !s.open_now.open }" aria-hidden="true"></span>
                            <span><b>{{ t('todayLabel') }}</b> · {{ s.open_now.label }}</span>
                        </div>
                        <div v-for="h in s.hours" :key="h.days" class="cs-aside__row cs-aside__row--split">
                            <span class="cs-muted">{{ h.days }}</span><span>{{ h.time }}</span>
                        </div>
                        <a v-if="s.contact.tel_link" :href="s.contact.tel_link" class="cs-aside__call" @click="tap('call')">{{ t('callNumber', { phone: prettyPhone(phone) }) }}</a>
                    </template>
                </aside>
            </div>
        </section>

        <section v-if="s.services.length" id="services" class="cs-sec" :class="tone.services">
            <div class="cs-wrap cs-side">
                <div class="cs-side__head">
                    <h2 class="cs-h2">{{ t('navServices') }}</h2>
                    <p class="cs-body">{{ hasPrices ? t('servicesNote') : t('servicesPlain') }}</p>
                </div>
                <div>
                    <div v-for="(row, i) in s.services" :key="row.name" class="cs-svc" :class="{ noprice: !hasPrices }">
                        <span class="cs-no">{{ num(i) }}</span>
                        <div class="cs-svc__txt">
                            <h3 class="cs-h3">{{ row.name }}</h3>
                            <p v-if="row.detail" class="cs-body">{{ row.detail }}</p>
                        </div>
                        <span v-if="hasPrices" class="cs-svc__fee">{{ row.price }}</span>
                    </div>
                </div>
            </div>
        </section>

        <section v-if="s.products.length" id="products" class="cs-sec" :class="tone.products">
            <div class="cs-wrap cs-stack">
                <h2 class="cs-h2">{{ t('products') }}</h2>
                <div class="cs-products">
                    <article v-for="p in s.products" :key="p.id" class="cs-product">
                        <div class="cs-product__img">
                            <img v-if="p.image_url" :src="p.image_url" :alt="p.name" loading="lazy" />
                            <span v-else class="cs-product__ph" aria-hidden="true"><b>{{ p.name.slice(0, 1) }}</b></span>
                            <span v-if="p.offer" class="cs-product__tag">{{ p.offer }}</span>
                        </div>
                        <div class="cs-product__body">
                            <span v-if="p.category" class="cs-muted cs-small">{{ p.category }}</span>
                            <h3 class="cs-product__name">{{ p.name }}</h3>
                            <p v-if="p.description" class="cs-muted cs-small">{{ p.description }}</p>
                            <span v-if="p.price" class="cs-product__price">{{ p.price }} <s v-if="p.mrp" class="cs-muted">{{ p.mrp }}</s></span>
                        </div>
                    </article>
                </div>
            </div>
        </section>

        <section v-if="s.steps.length" class="cs-sec" :class="tone.steps">
            <div class="cs-wrap cs-stack">
                <h2 class="cs-h2">{{ t('stepsTitle') }}</h2>
                <ol class="cs-steps">
                    <li v-for="(st, i) in s.steps" :key="i">
                        <span class="cs-steps__no">{{ i + 1 }}.</span>
                        <h3 class="cs-h3 cs-h3--sans">{{ st.title }}</h3>
                        <p class="cs-body">{{ st.text }}</p>
                    </li>
                </ol>
            </div>
        </section>

        <section v-if="s.highlights.length" class="cs-sec" :class="tone.highlights">
            <div class="cs-wrap cs-stack">
                <h2 class="cs-h2">{{ t('whyTitle') }}</h2>
                <div class="cs-grid3">
                    <div v-for="h in s.highlights" :key="h.title" class="cs-hl">
                        <h3 class="cs-h3">{{ h.title }}</h3>
                        <p class="cs-body">{{ h.text }}</p>
                    </div>
                </div>
            </div>
        </section>

        <section v-if="s.gallery.length >= 3" class="cs-sec" :class="tone.gallery">
            <div class="cs-wrap cs-stack">
                <h2 class="cs-h2">{{ t('gallery') }}</h2>
                <div class="cs-gallery">
                    <figure v-for="(g, i) in s.gallery" :key="i">
                        <img :src="g.url" :alt="g.caption || s.name" loading="lazy" />
                    </figure>
                </div>
            </div>
        </section>

        <section v-if="s.reviews.length" class="cs-sec" :class="tone.reviews">
            <div class="cs-wrap cs-side">
                <div class="cs-side__head">
                    <h2 class="cs-h2">{{ t('reviewsTitle') }}</h2>
                    <span v-if="s.rating" class="cs-muted">{{ t('reviewsOn', { value: s.rating.value, source: s.rating.source, count: s.rating.count }) }}</span>
                </div>
                <div class="cs-reviews">
                    <figure v-for="(r, i) in s.reviews" :key="i" class="cs-review">
                        <div class="cs-stars" role="img" :aria-label="`${r.rating}/5`">
                            <svg v-for="(on, k) in stars(r.rating)" :key="k" width="14" height="14" viewBox="0 0 24 24" :class="{ on }" aria-hidden="true"><path fill="currentColor" d="M12 3.5l2.6 5.4 5.9.8-4.3 4.1 1 5.8L12 16.9 6.8 19.6l1-5.8L3.5 9.7l5.9-.8z"></path></svg>
                        </div>
                        <blockquote>“{{ r.text }}”</blockquote>
                        <figcaption><b>{{ r.name }}</b> · {{ r.source }} · {{ r.when }}</figcaption>
                    </figure>
                </div>
            </div>
        </section>

        <section v-if="s.faqs.length" id="faq" class="cs-sec" :class="tone.faq">
            <div class="cs-wrap cs-side">
                <h2 class="cs-h2">{{ t('faqTitle') }}</h2>
                <div>
                    <details v-for="(f, i) in s.faqs" :key="i" class="cs-faq" :open="i === 0">
                        <summary>{{ f.q }}</summary>
                        <p class="cs-body">{{ f.a }}</p>
                    </details>
                </div>
            </div>
        </section>

        <section id="enquire" class="cs-sec" :class="tone.enquire">
            <div class="cs-wrap cs-side">
                <div class="cs-side__head">
                    <h2 class="cs-h2">{{ t('enquireTitle') }}</h2>
                    <p class="cs-body">{{ t('enquireText') }}</p>
                </div>
                <div class="cs-enq">
                    <SiteEnquiry :site="s" :t="t" />
                </div>
            </div>
        </section>

        <section id="contact" class="cs-contact">
            <div class="cs-wrap cs-contact__grid" :class="{ solo: !(s.address.lat && s.address.lng) }">
                <div class="cs-contact__copy">
                    <h2 class="cs-h2">{{ t('talkTitle') }}</h2>
                    <p>{{ t('talkText') }}</p>
                    <div class="cs-contact__btns">
                        <a v-if="s.contact.whatsapp_link" :href="s.contact.whatsapp_link" class="cs-cbtn cs-cbtn--brass" @click="tap('whatsapp')">
                            {{ t('whatsappNo', { phone: prettyPhone(s.contact.whatsapp || phone) }) }}
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"></path></svg>
                        </a>
                        <a v-if="s.contact.tel_link" :href="s.contact.tel_link" class="cs-cbtn" @click="tap('call')">{{ professional ? t('callOffice') : t('callUs') }}</a>
                    </div>
                </div>
                <div class="cs-contact__visit">
                    <div v-if="s.address.lat && s.address.lng" class="cs-map">
                        <SiteMap :lat="s.address.lat" :lng="s.address.lng" :label="`${s.name}, ${place}`" />
                    </div>
                    <div class="cs-contact__info">
                        <span v-if="s.address.line" class="cs-contact__col">
                            <b>{{ s.address.line }}</b>
                            <span v-if="s.address.landmark">{{ t('landmark') }}: {{ s.address.landmark }}</span>
                        </span>
                        <span v-if="s.hours.length" class="cs-contact__col">
                            <span v-for="h in s.hours" :key="h.days">{{ h.days }} · {{ h.time }}</span>
                        </span>
                    </div>
                    <a v-if="s.address.directions_url" :href="s.address.directions_url" class="cs-contact__dir" target="_blank" rel="noopener" @click="tap('directions')">{{ t('directions') }}</a>
                </div>
            </div>
        </section>

        <footer class="cs-foot">
            <div class="cs-wrap cs-foot__in">
                <span>{{ t('allRights', { year, name: s.name }) }}<template v-if="s.address.line"> · {{ s.address.line }}</template><template v-if="phone"> · +91 {{ prettyPhone(phone) }}</template></span>
                <span class="cs-foot__links">
                    <a v-if="s.socials.instagram" :href="s.socials.instagram" rel="noopener" target="_blank">Instagram</a>
                    <a v-if="s.socials.facebook" :href="s.socials.facebook" rel="noopener" target="_blank">Facebook</a>
                    <a v-if="s.socials.youtube" :href="s.socials.youtube" rel="noopener" target="_blank">YouTube</a>
                    <a v-if="s.feedback_url" :href="s.feedback_url">{{ t('rateUs') }}</a>
                    <a href="/" class="cs-made">{{ t('madeWith') }}</a>
                </span>
            </div>
        </footer>

        <div v-if="hasContact" class="cs-sticky cs-mob">
            <a v-if="s.contact.tel_link" :href="s.contact.tel_link" class="cs-btn cs-btn--line" @click="tap('call')">{{ t('call') }}</a>
            <a v-if="s.contact.whatsapp_link" :href="s.contact.whatsapp_link" class="cs-btn cs-btn--navy" @click="tap('whatsapp')">{{ t('whatsapp') }}</a>
        </div>
    </div>
</template>

<style scoped>
.cs {
    --bg: #f5f6f8;
    --white: #ffffff;
    --navy: #1b2a4a;
    --navy2: #14203a;
    --ink2: #3c4a66;
    --muted: #5b6780;
    --line: #e1e4ea;
    --line2: #a9b1c2;
    --brass: #c58b2a;
    --brass-ink: #9a6a1a;
    --navy-hover: #26385f;
    --navy-hi: #23365e;
    --brass-light: #e9d3ac;
    --on-navy: #c9d1e0;
    --navy-line: #3d4f75;
    --navy-line2: #6b7ea6;
    --brass-hover: #d39a38;
    --navy-map: #24365c;
    --on-navy-muted: #a9b4c9;
    --px: 56px;
    --sec: 96px;
    --gap: 72px;
    --serif: 'IBM Plex Serif', 'Noto Sans Devanagari', Georgia, serif;
    --sans: 'IBM Plex Sans', 'Noto Sans Devanagari', system-ui, sans-serif;
    background: var(--bg);
    color: var(--navy);
    font: 400 16px/1.6 var(--sans);
    min-height: 100vh;
    -webkit-font-smoothing: antialiased;
    --se-bg: var(--white);
    --se-fg: var(--navy);
    --se-muted: var(--muted);
    --se-line: var(--line2);
    --se-acc: var(--navy);
    --se-acc-fg: #fff;
    --se-radius: 6px;
}
.cs a {
    color: inherit;
}
.cs p {
    margin: 0;
}
.cs-wrap {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 var(--px);
    box-sizing: border-box;
}
.cs-vh {
    position: absolute;
    width: 1px;
    height: 1px;
    overflow: hidden;
    clip: rect(0 0 0 0);
    white-space: nowrap;
}
.cs-muted {
    color: var(--muted);
}
.cs-small {
    font-size: 13.5px;
    line-height: 1.4;
}
.cs-body {
    font-size: 15.5px;
    line-height: 1.6;
    color: var(--ink2);
}
.cs-stack {
    display: flex;
    flex-direction: column;
    gap: 32px;
}
.cs-h1 {
    margin: 0;
    font: 500 clamp(40px, 5vw, 62px) / 1.08 var(--serif);
    letter-spacing: -0.02em;
    text-wrap: balance;
    overflow-wrap: break-word;
}
.cs-h2 {
    margin: 0;
    font: 500 clamp(30px, 3.2vw, 40px) / 1.12 var(--serif);
    letter-spacing: -0.01em;
}
.cs-h3 {
    margin: 0;
    font: 600 19px/1.3 var(--serif);
}
.cs-h3--sans {
    font: 600 18px/1.3 var(--sans);
}
.cs-no {
    font: 500 13.5px/1.4 var(--sans);
    color: var(--brass-ink);
    font-variant-numeric: tabular-nums;
}

/* header */
.cs-head {
    background: var(--white);
    border-bottom: 1px solid var(--line);
    position: sticky;
    top: 0;
    z-index: 10;
}
.cs-head__in {
    display: flex;
    align-items: center;
    gap: 28px;
    padding-top: 16px;
    padding-bottom: 16px;
}
.cs-brand {
    display: flex;
    align-items: center;
    gap: 12px;
    text-decoration: none;
    min-width: 0;
}
.cs-logo {
    width: 40px;
    height: 40px;
    border-radius: 6px;
    object-fit: cover;
    flex-shrink: 0;
}
.cs-brand__txt {
    display: flex;
    flex-direction: column;
    gap: 5px;
    min-width: 0;
}
.cs-brand__name {
    font: 600 21px/1.1 var(--serif);
}
.cs-brand__sub {
    font: 500 12.5px/1.2 var(--sans);
    color: var(--muted);
}
.cs-nav {
    display: flex;
    gap: 26px;
    margin-left: auto;
    font: 500 14.5px/1 var(--sans);
}
.cs-nav a {
    text-decoration: none;
}
.cs-nav a:hover {
    color: var(--brass-ink);
}
.cs-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 9px;
    min-height: 46px;
    padding: 0 20px;
    border-radius: 6px;
    text-decoration: none;
    font: 600 14.5px/1.1 var(--sans);
    text-align: center;
    box-sizing: border-box;
}
.cs-btn--lg {
    min-height: 52px;
    padding: 0 22px;
    font-size: 15.5px;
}
.cs-btn--navy {
    background: var(--navy);
    color: #fff !important;
}
.cs-btn--navy:hover {
    background: var(--navy-hover);
}
.cs-btn--line {
    border: 1px solid var(--line2);
    color: var(--navy);
    background: var(--white);
}
.cs-btn--line:hover {
    border-color: var(--navy);
}
.cs-menu {
    margin-left: auto;
    position: relative;
}
.cs-menu summary {
    list-style: none;
    width: 44px;
    height: 44px;
    border-radius: 6px;
    border: 1px solid var(--line);
    display: grid;
    place-items: center;
    cursor: pointer;
}
.cs-menu summary::-webkit-details-marker {
    display: none;
}
.cs-menu__list {
    position: absolute;
    right: 0;
    top: 52px;
    background: var(--white);
    border: 1px solid var(--line);
    border-radius: 8px;
    padding: 6px;
    display: flex;
    flex-direction: column;
    min-width: 210px;
    box-shadow: 0 12px 32px rgba(27, 42, 74, 0.12);
}
.cs-menu__list a {
    padding: 13px 14px;
    border-radius: 6px;
    text-decoration: none;
}
.cs-menu__list a:hover {
    background: var(--bg);
}

/* hero */
.cs-hero {
    padding: 88px 0 96px;
}
.cs-hero__grid {
    display: grid;
    grid-template-columns: minmax(0, 1.6fr) minmax(0, 1fr);
    gap: var(--gap);
    align-items: end;
}
.cs-hero__grid.solo {
    grid-template-columns: minmax(0, 1fr);
    max-width: 900px;
    margin-left: 0;
}
.cs-hero__copy {
    display: flex;
    flex-direction: column;
    gap: 24px;
}
.cs-eyebrow {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    font: 500 13.5px/1.4 var(--sans);
    color: var(--muted);
}
.cs-eyebrow i {
    width: 28px;
    height: 2px;
    background: var(--brass);
    flex-shrink: 0;
}
.cs-lead {
    font-size: 17.5px;
    line-height: 1.65;
    color: var(--ink2);
    max-width: 600px;
}
.cs-cta {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
}
.cs-offer {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px 12px;
    padding: 14px 16px;
    border: 1px solid var(--line);
    border-left: 3px solid var(--brass);
    border-radius: 6px;
    background: var(--white);
    font-size: 15px;
}
.cs-offer__tag {
    font: 600 12px/1 var(--sans);
    letter-spacing: 0.06em;
    text-transform: uppercase;
    color: var(--brass-ink);
}
.cs-aside {
    background: var(--white);
    border: 1px solid var(--line);
    border-radius: 10px;
    padding: 28px;
    display: flex;
    flex-direction: column;
    gap: 12px;
}
.cs-aside__h {
    margin: 0 0 2px;
    font: 600 13px/1.3 var(--sans);
    letter-spacing: 0.08em;
    text-transform: uppercase;
    color: var(--muted);
}
.cs-aside__row {
    display: flex;
    gap: 12px;
    align-items: baseline;
    padding-top: 12px;
    border-top: 1px solid #eef0f4;
    font: 500 15.5px/1.4 var(--sans);
}
.cs-aside__row--split {
    justify-content: space-between;
    font-weight: 400;
}
.cs-aside__row--split span:last-child {
    text-align: right;
}
.cs-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #2f9e6a;
    flex-shrink: 0;
    align-self: center;
}
.cs-dot.closed {
    background: #c2453a;
}
.cs-aside__call {
    margin-top: 6px;
    display: flex;
    align-items: center;
    justify-content: center;
    height: 48px;
    border-radius: 6px;
    background: var(--bg);
    border: 1px solid var(--line);
    text-decoration: none;
    font: 600 15px/1 var(--sans);
}

/* sections */
.cs-sec {
    padding: var(--sec) 0;
}
.cs-sec--white {
    background: var(--white);
}
.cs-side {
    display: grid;
    grid-template-columns: 300px minmax(0, 1fr);
    gap: var(--gap);
}
.cs-side__head {
    display: flex;
    flex-direction: column;
    gap: 12px;
}
.cs-svc {
    display: grid;
    grid-template-columns: 48px minmax(0, 1fr) 190px;
    gap: 8px 24px;
    padding: 22px 0;
    border-top: 1px solid var(--line);
}
.cs-svc.noprice {
    grid-template-columns: 48px minmax(0, 1fr);
}
.cs-svc__txt {
    display: flex;
    flex-direction: column;
    gap: 6px;
}
.cs-svc__fee {
    font: 500 14.5px/1.4 var(--sans);
    text-align: right;
}
.cs-products {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 16px;
}
.cs-product {
    background: var(--white);
    border: 1px solid var(--line);
    border-radius: 10px;
    overflow: hidden;
    display: flex;
    flex-direction: column;
}
.cs-product__img {
    aspect-ratio: 4 / 3;
    position: relative;
    background: var(--navy);
}
.cs-product__img img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.cs-product__ph {
    position: absolute;
    inset: 0;
    display: grid;
    place-items: center;
    background: linear-gradient(160deg, var(--navy-hi) 0%, var(--navy) 60%, var(--navy2) 100%);
}
.cs-product__ph b {
    font: 500 56px/1 var(--serif);
    color: var(--brass-light);
    padding-bottom: 10px;
    border-bottom: 2px solid var(--brass);
    min-width: 56px;
    text-align: center;
}
.cs-product__tag {
    position: absolute;
    left: 10px;
    top: 10px;
    background: var(--brass);
    color: var(--navy);
    font: 600 12px/1 var(--sans);
    padding: 6px 8px;
    border-radius: 4px;
}
.cs-product__body {
    padding: 16px;
    display: flex;
    flex-direction: column;
    gap: 6px;
    flex: 1;
}
.cs-product__name {
    margin: 0;
    font: 600 17px/1.3 var(--serif);
}
.cs-product__price {
    margin-top: auto;
    padding-top: 6px;
    font: 600 16px/1 var(--sans);
}
.cs-product__price s {
    font-size: 13px;
    font-weight: 400;
}
.cs-steps {
    margin: 0;
    padding: 0;
    list-style: none;
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
    border-top: 2px solid var(--navy);
}
.cs-steps li {
    padding: 22px 24px 0 0;
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.cs-steps__no {
    font: italic 500 32px/1 var(--serif);
    color: var(--brass);
}
.cs-grid3 {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 24px 32px;
}
.cs-hl {
    display: flex;
    flex-direction: column;
    gap: 8px;
    padding-top: 18px;
    border-top: 2px solid var(--brass);
}
.cs-gallery {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
    gap: 12px;
}
.cs-gallery figure {
    margin: 0;
    aspect-ratio: 4 / 3;
    border-radius: 10px;
    overflow: hidden;
}
.cs-gallery img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.cs-reviews {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 20px;
}
.cs-review {
    margin: 0;
    background: var(--white);
    border: 1px solid var(--line);
    border-radius: 10px;
    padding: 24px;
    display: flex;
    flex-direction: column;
    gap: 14px;
}
.cs-review blockquote {
    margin: 0;
    font: italic 500 18px/1.5 var(--serif);
}
.cs-review figcaption {
    margin-top: auto;
    font: 500 14px/1.35 var(--sans);
    color: var(--muted);
}
.cs-review b {
    color: var(--navy);
    font-weight: 600;
}
.cs-stars {
    display: flex;
    gap: 3px;
    color: var(--line);
}
.cs-stars .on {
    color: var(--brass);
}
.cs-faq {
    border-top: 1px solid var(--line);
    padding: 18px 0;
}
.cs-faq:last-child {
    border-bottom: 1px solid var(--line);
}
.cs-faq summary {
    font: 600 16.5px/1.4 var(--sans);
    cursor: pointer;
}
.cs-faq p {
    margin-top: 10px;
}
.cs-enq {
    max-width: 640px;
}

/* contact */
.cs-contact {
    background: var(--navy);
    color: #fff;
    padding: var(--sec) 0;
}
.cs-contact__grid {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1.2fr);
    gap: var(--gap);
}
.cs-contact__grid.solo {
    grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
    align-items: end;
}
.cs-contact__copy {
    display: flex;
    flex-direction: column;
    gap: 22px;
}
.cs-contact__copy p {
    color: var(--on-navy);
    font-size: 16px;
}
.cs-contact__btns {
    display: flex;
    flex-direction: column;
    gap: 12px;
}
.cs-cbtn {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    min-height: 54px;
    padding: 0 20px;
    border-radius: 8px;
    border: 1px solid var(--navy-line);
    text-decoration: none;
    font: 500 15.5px/1.2 var(--sans);
    color: #fff;
}
.cs-cbtn:hover {
    border-color: var(--navy-line2);
}
.cs-cbtn--brass {
    min-height: 58px;
    background: var(--brass);
    border-color: var(--brass);
    color: var(--navy) !important;
    font-weight: 600;
    font-size: 16px;
}
.cs-cbtn--brass:hover {
    background: var(--brass-hover);
    border-color: var(--brass-hover);
}
.cs-contact__visit {
    display: flex;
    flex-direction: column;
    gap: 16px;
}
.cs-map {
    border-radius: 10px;
    overflow: hidden;
    height: 300px;
    background: var(--navy-map);
}
.cs-contact__info {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    gap: 12px 24px;
    font-size: 15px;
    line-height: 1.55;
    color: var(--on-navy);
}
.cs-contact__col {
    display: flex;
    flex-direction: column;
}
.cs-contact__col b {
    color: #fff;
    font-weight: 600;
}
.cs-contact__dir {
    align-self: flex-start;
    font: 600 15px/1 var(--sans);
    color: #fff;
    padding: 14px 0;
}

/* footer */
.cs-foot {
    background: var(--navy2);
    color: var(--on-navy-muted);
    padding: 28px 0 40px;
    font-size: 13.5px;
    line-height: 1.6;
}
.cs-foot__in {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    gap: 12px 32px;
}
.cs-foot__links {
    display: flex;
    flex-wrap: wrap;
    gap: 6px 18px;
}
.cs-foot__links a {
    color: #fff;
}
.cs-foot .cs-made {
    color: var(--on-navy-muted);
    text-decoration: none;
}

.cs-sticky {
    position: sticky;
    bottom: 0;
    z-index: 10;
    display: grid;
    grid-auto-flow: column;
    grid-auto-columns: minmax(0, 1fr);
    gap: 10px;
    padding: 12px 16px calc(12px + env(safe-area-inset-bottom));
    background: var(--white);
    border-top: 1px solid var(--line);
}
.cs-sticky .cs-btn {
    min-height: 50px;
    font-size: 15px;
}

.cs-mob {
    display: none;
}
/* Tablets: the section links move into the menu, so the name and the main button keep their room. */
@media (max-width: 1023px) {
    .cs {
        --px: 32px;
    }
    .cs-nav.cs-desk {
        display: none !important;
    }
    .cs-menu.cs-mob {
        display: block;
    }
}
@media (max-width: 760px) {
    .cs-btn {
        white-space: normal;
        text-align: center;
        line-height: 1.2;
    }
    .cs {
        --px: 20px;
        --sec: 64px;
        --gap: 32px;
    }
    .cs-desk {
        display: none !important;
    }
    .cs-mob {
        display: block;
    }
    .cs-sticky.cs-mob {
        display: grid;
    }
    .cs-brand__name {
        font-size: 19px;
    }
    .cs-hero {
        padding: 44px 0 56px;
    }
    .cs-h1 {
        font-size: 36px;
    }
    .cs-h2 {
        font-size: 30px;
    }
    .cs-hero__grid,
    .cs-hero__grid.solo,
    .cs-side,
    .cs-contact__grid,
    .cs-contact__grid.solo {
        grid-template-columns: minmax(0, 1fr);
    }
    .cs-cta .cs-btn {
        flex: 1 1 100%;
    }
    .cs-aside {
        padding: 20px;
    }
    .cs-svc,
    .cs-svc.noprice {
        grid-template-columns: 36px minmax(0, 1fr);
    }
    .cs-svc__fee {
        grid-column: 2;
        text-align: left;
        color: var(--brass-ink);
        font-weight: 600;
    }
    .cs-products {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }
    .cs-product__body {
        padding: 12px;
    }
    .cs-product__name {
        font-size: 15.5px;
    }
    .cs-steps {
        grid-template-columns: minmax(0, 1fr);
    }
    .cs-steps li {
        padding-right: 0;
        padding-bottom: 18px;
    }
    .cs-grid3,
    .cs-reviews {
        grid-template-columns: minmax(0, 1fr);
    }
    .cs-map {
        height: 220px;
    }
    .cs-foot {
        padding-bottom: 28px;
    }
}
</style>
