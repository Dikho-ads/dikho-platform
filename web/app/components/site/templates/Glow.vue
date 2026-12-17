<script setup lang="ts">
// Glow: hair salons, beauty parlours, spas, makeup and mehendi artists (design canvas t05).
// Blush and plum with a bronze line, arches, Playfair Display + DM Sans.
import { prettyPhone, stars, trackTap, useSiteCopy, type PublicSite } from '~/utils/site';

const props = defineProps<{ site: PublicSite }>();
const s = computed(() => props.site);

const t = useSiteCopy(props.site, {
    navServices: { en: 'Services', hi: 'सेवाएँ', mr: 'सेवा' },
    navPackages: { en: 'Packages', hi: 'पैकेज', mr: 'पॅकेज' },
    navWork: { en: 'Our work', hi: 'हमारा काम', mr: 'आमचं काम' },
    navVisit: { en: 'Visit', hi: 'पता', mr: 'पत्ता' },
    book: { en: 'Book an appointment', hi: 'अपॉइंटमेंट लें', mr: 'अपॉइंटमेंट घ्या' },
    bookWhatsapp: { en: 'Book on WhatsApp', hi: 'WhatsApp पर बुक करें', mr: 'WhatsApp वर बुक करा' },
    bookShort: { en: 'Book', hi: 'बुक करें', mr: 'बुक करा' },
    seePrices: { en: 'See prices', hi: 'रेट देखें', mr: 'दर पाहा' },
    servicesTitle: { en: 'Services & prices', hi: 'सेवाएँ और रेट', mr: 'सेवा आणि दर' },
    servicesNote: { en: 'Final price after a short consultation', hi: 'पक्का रेट छोटी सी सलाह के बाद', mr: 'अंतिम दर छोट्या सल्ल्यानंतर' },
    packagesTitle: { en: 'Packages', hi: 'पैकेज', mr: 'पॅकेज' },
    packagesText: { en: 'Ask on WhatsApp for a trial or to check a date.', hi: 'ट्रायल या तारीख के लिए WhatsApp पर पूछें।', mr: 'ट्रायल किंवा तारखेसाठी WhatsApp वर विचारा.' },
    whyTitle: { en: 'Why clients come back', hi: 'ग्राहक दोबारा क्यों आते हैं', mr: 'ग्राहक पुन्हा का येतात' },
    stepsTitle: { en: 'How booking works', hi: 'बुकिंग कैसे होती है', mr: 'बुकिंग कशी होते' },
    weUse: { en: 'Products we use', hi: 'हम ये प्रोडक्ट इस्तेमाल करते हैं', mr: 'आम्ही वापरतो ती उत्पादने' },
    workTitle: { en: 'Our work', hi: 'हमारा काम', mr: 'आमचं काम' },
    visitTitle: { en: 'Visit the studio', hi: 'स्टूडियो आएँ', mr: 'स्टुडिओला भेट द्या' },
    callStudio: { en: 'Call the studio', hi: 'स्टूडियो पर कॉल करें', mr: 'स्टुडिओत कॉल करा' },
});

const place = computed(() => [s.value.address.area, s.value.address.city].filter(Boolean).join(', '));
const eyebrow = computed(() => [s.value.type.label, place.value].filter(Boolean).join(' — '));
const phone = computed(() => s.value.contact.phone || s.value.contact.whatsapp);
const hasContact = computed(() => !!(s.value.contact.tel_link || s.value.contact.whatsapp_link));
const year = new Date().getFullYear();
const tap = (kind: 'call' | 'whatsapp' | 'directions') => trackTap(s.value.slug, kind);
const hasMap = computed(() => !!(s.value.address.lat && s.value.address.lng));

// "Unhurried care, and a look that lasts." -> the part after the first comma is set in italics.
const headline = computed(() => {
    const text = s.value.tagline || s.value.name;
    const i = text.indexOf(', ');
    return i > 0 && i < text.length - 4 ? { lead: text.slice(0, i + 1) + ' ', rest: text.slice(i + 2) } : { lead: text, rest: '' };
});

const photos = computed(() => [...(s.value.cover_url ? [{ url: s.value.cover_url, caption: null as string | null }] : []), ...s.value.gallery].slice(0, 3));
const arches = computed(() => (photos.value.length >= 3 ? [photos.value[1]!, photos.value[0]!, photos.value[2]!] : photos.value.slice(0, 1)));

// Package details are written one per line (or separated by " · "); each becomes a bullet.
const bullets = (text: string | null) => (text ? text.split(/\n|\s·\s|;\s*/).map((x) => x.trim()).filter(Boolean) : []);
const featured = computed(() => (s.value.products.length === 3 ? 1 : -1));
</script>

<template>
    <div class="gl">
        <header class="gl-head">
            <div class="gl-wrap gl-head__in">
                <nav class="gl-nav gl-desk" aria-label="Sections">
                    <a v-if="s.services.length" href="#services">{{ t('navServices') }}</a>
                    <a v-if="s.products.length" href="#packages">{{ t('navPackages') }}</a>
                    <a v-if="s.gallery.length >= 3" href="#work">{{ t('navWork') }}</a>
                </nav>
                <a href="#top" class="gl-brand">
                    <img v-if="s.logo_url" :src="s.logo_url" alt="" class="gl-logo" width="44" height="44" />
                    <span class="gl-brand__name">{{ s.name }}</span>
                    <span class="gl-brand__sub">{{ s.type.label }}</span>
                </a>
                <div class="gl-head__end gl-desk">
                    <a href="#visit" class="gl-head__link">{{ t('navVisit') }}</a>
                    <a v-if="s.contact.whatsapp_link" :href="s.contact.whatsapp_link" class="gl-btn gl-btn--plum" @click="tap('whatsapp')">{{ t('book') }}</a>
                    <a v-else-if="s.contact.tel_link" :href="s.contact.tel_link" class="gl-btn gl-btn--plum" @click="tap('call')">{{ t('callNumber', { phone: prettyPhone(phone) }) }}</a>
                </div>
                <details class="gl-menu gl-mob">
                    <summary :aria-label="t('openMenu')">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M4 8h16M4 16h16"></path></svg>
                    </summary>
                    <nav class="gl-menu__list">
                        <a v-if="s.services.length" href="#services">{{ t('navServices') }}</a>
                        <a v-if="s.products.length" href="#packages">{{ t('navPackages') }}</a>
                        <a v-if="s.gallery.length >= 3" href="#work">{{ t('navWork') }}</a>
                        <a href="#visit">{{ t('navVisit') }}</a>
                        <a href="#enquire">{{ t('enquireTitle') }}</a>
                    </nav>
                </details>
            </div>
        </header>

        <section id="top" class="gl-hero">
            <div class="gl-wrap gl-hero__in">
                <p class="gl-eyebrow">{{ eyebrow }}</p>
                <h1 class="gl-h1">
                    <span v-if="s.tagline" class="gl-vh">{{ s.name }}: </span>{{ headline.lead }}<i v-if="headline.rest">{{ headline.rest }}</i>
                </h1>
                <p v-if="s.about" class="gl-lead">{{ s.about }}</p>
                <div class="gl-cta">
                    <a v-if="s.contact.whatsapp_link" :href="s.contact.whatsapp_link" class="gl-btn gl-btn--plum gl-btn--lg" @click="tap('whatsapp')">{{ t('bookWhatsapp') }}</a>
                    <a v-if="s.services.length" href="#services" class="gl-btn gl-btn--line gl-btn--lg">{{ t('seePrices') }}</a>
                    <a v-else-if="s.contact.tel_link" :href="s.contact.tel_link" class="gl-btn gl-btn--line gl-btn--lg" @click="tap('call')">{{ t('callStudio') }}</a>
                </div>
                <div v-if="s.open_now || s.rating" class="gl-meta">
                    <span v-if="s.open_now" class="gl-status" :class="{ closed: !s.open_now.open }"><i></i>{{ s.open_now.label }}</span>
                    <span v-if="s.rating" class="gl-meta__rating">
                        <span class="gl-stars" aria-hidden="true"><svg v-for="(on, k) in stars(s.rating.value)" :key="k" width="13" height="13" viewBox="0 0 24 24" :class="{ on }"><path fill="currentColor" d="M12 3.5l2.6 5.4 5.9.8-4.3 4.1 1 5.8L12 16.9 6.8 19.6l1-5.8L3.5 9.7l5.9-.8z"></path></svg></span>
                        {{ t('reviewsOn', { value: s.rating.value, source: s.rating.source, count: s.rating.count }) }}
                    </span>
                </div>
                <p v-if="s.offer" class="gl-offer">
                    <span class="gl-offer__tag">{{ t('offer') }}</span>
                    <span><b>{{ s.offer.title }}</b><template v-if="s.offer.detail"> · {{ s.offer.detail }}</template><template v-if="s.offer.ends_on"> · {{ t('offerTill', { date: s.offer.ends_on }) }}</template></span>
                </p>
                <div v-if="arches.length" class="gl-arches" :class="{ one: arches.length === 1 }">
                    <figure v-for="(p, i) in arches" :key="i" class="gl-arch">
                        <img :src="p.url" :alt="p.caption || s.name" />
                        <figcaption v-if="p.caption">{{ p.caption }}</figcaption>
                    </figure>
                </div>
            </div>
        </section>

        <section v-if="s.services.length" id="services" class="gl-sec gl-white">
            <div class="gl-wrap gl-stack">
                <div class="gl-row">
                    <h2 class="gl-h2">{{ t('servicesTitle') }}</h2>
                    <span v-if="s.services.some((x) => x.price)" class="gl-muted">{{ t('servicesNote') }}</span>
                </div>
                <div class="gl-price">
                    <div v-for="row in s.services" :key="row.name" class="gl-price__row">
                        <span class="gl-price__name">{{ row.name }}</span>
                        <span class="gl-price__val">{{ row.price }}</span>
                        <span v-if="row.detail" class="gl-price__detail">{{ row.detail }}</span>
                    </div>
                </div>
                <div v-if="s.brands.length" class="gl-brands">
                    <span class="gl-brands__label">{{ t('weUse') }}</span>
                    <span v-for="b in s.brands" :key="b">{{ b }}</span>
                </div>
            </div>
        </section>

        <section v-if="s.products.length" id="packages" class="gl-sec gl-plum">
            <div class="gl-wrap gl-stack">
                <div class="gl-intro">
                    <h2 class="gl-h2">{{ t('packagesTitle') }}</h2>
                    <p v-if="s.contact.whatsapp_link">{{ t('packagesText') }}</p>
                </div>
                <div class="gl-packs">
                    <article v-for="(p, i) in s.products" :key="p.id" class="gl-pack" :class="{ feat: i === featured }">
                        <img v-if="p.image_url" :src="p.image_url" :alt="p.name" class="gl-pack__img" loading="lazy" />
                        <span v-if="p.offer || p.category" class="gl-pack__tag">{{ p.offer || p.category }}</span>
                        <h3 class="gl-pack__name">{{ p.name }}</h3>
                        <span v-if="p.price" class="gl-pack__price">{{ p.price }} <s v-if="p.mrp">{{ p.mrp }}</s></span>
                        <ul v-if="bullets(p.description).length" class="gl-pack__list">
                            <li v-for="(b, k) in bullets(p.description)" :key="k">{{ b }}</li>
                        </ul>
                    </article>
                </div>
            </div>
        </section>

        <section v-if="!s.services.length && s.brands.length" class="gl-sec gl-sec--tight gl-white">
            <div class="gl-wrap">
                <div class="gl-brands">
                    <span class="gl-brands__label">{{ t('weUse') }}</span>
                    <span v-for="b in s.brands" :key="b">{{ b }}</span>
                </div>
            </div>
        </section>

        <section v-if="s.highlights.length" class="gl-sec">
            <div class="gl-wrap gl-stack">
                <h2 class="gl-h2 gl-center">{{ t('whyTitle') }}</h2>
                <div class="gl-grid3">
                    <div v-for="h in s.highlights" :key="h.title" class="gl-hl">
                        <span class="gl-hl__orn" aria-hidden="true">✦</span>
                        <h3 class="gl-h3">{{ h.title }}</h3>
                        <p class="gl-muted">{{ h.text }}</p>
                    </div>
                </div>
            </div>
        </section>

        <section v-if="s.steps.length" class="gl-sec" :class="{ 'gl-sec--top': s.highlights.length }">
            <div class="gl-wrap gl-stack">
                <h2 class="gl-h2 gl-center">{{ t('stepsTitle') }}</h2>
                <ol class="gl-steps">
                    <li v-for="(st, i) in s.steps" :key="i">
                        <span class="gl-steps__no">{{ i + 1 }}</span>
                        <h3 class="gl-h3">{{ st.title }}</h3>
                        <p class="gl-muted">{{ st.text }}</p>
                    </li>
                </ol>
            </div>
        </section>

        <section v-if="s.gallery.length >= 3" id="work" class="gl-sec">
            <div class="gl-wrap gl-stack">
                <h2 class="gl-h2">{{ t('workTitle') }}</h2>
                <div class="gl-gallery">
                    <figure v-for="(g, i) in s.gallery" :key="i" class="gl-photo">
                        <img :src="g.url" :alt="g.caption || s.name" loading="lazy" />
                        <figcaption v-if="g.caption">{{ g.caption }}</figcaption>
                    </figure>
                </div>
            </div>
        </section>

        <section v-if="s.reviews.length" class="gl-sec gl-white">
            <div class="gl-wrap gl-reviews">
                <span v-if="s.rating" class="gl-eyebrow">{{ t('reviewsOn', { value: s.rating.value, source: s.rating.source, count: s.rating.count }) }}</span>
                <h2 class="gl-vh">{{ t('reviews') }}</h2>
                <figure v-for="(r, i) in s.reviews" :key="i" class="gl-quote">
                    <blockquote>“{{ r.text }}”</blockquote>
                    <figcaption>{{ r.name }} · {{ r.source }} · {{ r.when }}</figcaption>
                </figure>
            </div>
        </section>

        <section id="enquire" class="gl-sec gl-blush2">
            <div class="gl-wrap gl-enq">
                <div class="gl-stack gl-stack--sm">
                    <h2 class="gl-h2">{{ t('enquireTitle') }}</h2>
                    <p class="gl-muted">{{ t('enquireText') }}</p>
                </div>
                <SiteEnquiry :site="s" :t="t" />
            </div>
        </section>

        <section id="visit" class="gl-sec">
            <div class="gl-wrap gl-visit" :class="{ solo: !hasMap }">
                <div class="gl-stack gl-stack--md">
                    <h2 class="gl-h2">{{ t('visitTitle') }}</h2>
                    <div v-if="s.address.line || s.address.landmark" class="gl-addr">
                        <b v-if="s.address.line">{{ s.address.line }}</b>
                        <span v-if="s.address.landmark" class="gl-muted">{{ t('landmark') }}: {{ s.address.landmark }}</span>
                    </div>
                    <div v-if="s.hours.length">
                        <div v-for="h in s.hours" :key="h.days" class="gl-hours__row">
                            <span class="gl-muted">{{ h.days }}</span><span>{{ h.time }}</span>
                        </div>
                    </div>
                    <div class="gl-cta gl-cta--left">
                        <a v-if="s.address.directions_url" :href="s.address.directions_url" class="gl-btn gl-btn--plum" target="_blank" rel="noopener" @click="tap('directions')">{{ t('directions') }}</a>
                        <a v-if="s.contact.tel_link" :href="s.contact.tel_link" class="gl-btn gl-btn--line" @click="tap('call')">{{ t('callStudio') }}</a>
                    </div>
                    <div v-if="s.faqs.length" class="gl-faqs">
                        <h3 class="gl-h3">{{ t('faqs') }}</h3>
                        <details v-for="(f, i) in s.faqs" :key="i" class="gl-faq" :open="i === 0">
                            <summary>{{ f.q }}</summary>
                            <p class="gl-muted">{{ f.a }}</p>
                        </details>
                    </div>
                </div>
                <div v-if="hasMap" class="gl-map">
                    <SiteMap :lat="s.address.lat!" :lng="s.address.lng!" :label="`${s.name}, ${place}`" />
                </div>
            </div>
        </section>

        <footer class="gl-foot">
            <div class="gl-wrap gl-foot__in">
                <div class="gl-foot__col">
                    <span class="gl-foot__name">{{ s.name }}</span>
                    <span v-if="s.address.line">{{ s.address.line }}</span>
                    <span v-if="phone">+91 {{ prettyPhone(phone) }}</span>
                </div>
                <div class="gl-foot__links">
                    <a v-if="s.socials.instagram" :href="s.socials.instagram" rel="noopener" target="_blank">Instagram</a>
                    <a v-if="s.socials.facebook" :href="s.socials.facebook" rel="noopener" target="_blank">Facebook</a>
                    <a v-if="s.socials.youtube" :href="s.socials.youtube" rel="noopener" target="_blank">YouTube</a>
                    <a v-if="s.feedback_url" :href="s.feedback_url">{{ t('rateUs') }}</a>
                    <span>{{ t('allRights', { year, name: s.name }) }}</span>
                    <a href="/" class="gl-made">{{ t('madeWith') }}</a>
                </div>
            </div>
        </footer>

        <div v-if="hasContact" class="gl-sticky gl-mob">
            <a v-if="s.contact.tel_link" :href="s.contact.tel_link" class="gl-btn gl-btn--line" @click="tap('call')">{{ t('call') }}</a>
            <a v-if="s.contact.whatsapp_link" :href="s.contact.whatsapp_link" class="gl-btn gl-btn--plum" @click="tap('whatsapp')">{{ t('bookShort') }}</a>
        </div>
    </div>
</template>

<style scoped>
.gl {
    --bg: #f7ece8;
    --bg2: #f1e1db;
    --fg: #2b1426;
    --plum: #4a1d3f;
    --plum2: #5a2850;
    --plum-line: #6e3d62;
    --body: #5a3a4f;
    --muted: #6b4a60;
    --line: #e3cfc8;
    --line2: #ead9d3;
    --bronze: #b98a5e;
    --gold: #d7b48f;
    --serif: 'Playfair Display', 'Noto Sans Devanagari', Georgia, serif;
    --sans: 'DM Sans', 'Noto Sans Devanagari', system-ui, sans-serif;
    --px: 56px;
    --sec: 104px;
    background: var(--bg);
    color: var(--fg);
    font: 400 16px/1.6 var(--sans);
    min-height: 100vh;
    -webkit-font-smoothing: antialiased;
    --se-bg: #fffaf8;
    --se-fg: var(--fg);
    --se-muted: var(--muted);
    --se-line: #d9c2ba;
    --se-acc: var(--plum);
    --se-acc-fg: var(--bg);
    --se-radius: 14px;
}
.gl a {
    color: inherit;
}
.gl p {
    margin: 0;
}
.gl-wrap {
    max-width: 1240px;
    margin: 0 auto;
    padding: 0 var(--px);
    box-sizing: border-box;
}
.gl-vh {
    position: absolute;
    width: 1px;
    height: 1px;
    overflow: hidden;
    clip: rect(0 0 0 0);
    white-space: nowrap;
}
.gl-muted {
    color: var(--muted);
}
.gl-center {
    text-align: center;
}
.gl-stack {
    display: flex;
    flex-direction: column;
    gap: 40px;
}
.gl-stack--md {
    gap: 22px;
}
.gl-stack--sm {
    gap: 14px;
}
.gl-row {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: flex-end;
    gap: 12px 16px;
}
.gl-row > span {
    font-size: 14.5px;
}
.gl-h1 {
    margin: 0;
    font: 500 clamp(46px, 6.4vw, 92px) / 1.04 var(--serif);
    letter-spacing: -0.02em;
    color: var(--plum);
    max-width: 980px;
    text-wrap: balance;
}
.gl-h2 {
    margin: 0;
    font: 500 clamp(36px, 3.9vw, 56px) / 1.05 var(--serif);
    color: var(--plum);
    text-wrap: balance;
}
.gl-h3 {
    margin: 0;
    font: 500 22px/1.25 var(--serif);
    color: var(--plum);
}
.gl-eyebrow {
    font: 500 13px/1.4 var(--sans);
    letter-spacing: 0.18em;
    text-transform: uppercase;
    color: var(--muted);
}

/* header */
.gl-head {
    background: var(--bg);
    position: sticky;
    top: 0;
    z-index: 10;
    border-bottom: 1px solid transparent;
}
.gl-head__in {
    display: grid;
    grid-template-columns: minmax(0, 1fr) auto minmax(0, 1fr);
    align-items: center;
    gap: 20px;
    padding-top: 18px;
    padding-bottom: 18px;
}
.gl-nav {
    display: flex;
    gap: 26px;
    font: 500 14.5px/1 var(--sans);
}
.gl-nav a,
.gl-head__link {
    text-decoration: none;
    font: 500 14.5px/1 var(--sans);
}
.gl-nav a:hover,
.gl-head__link:hover {
    color: var(--plum);
    text-decoration: underline;
    text-underline-offset: 5px;
}
.gl-brand {
    justify-self: center;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 5px;
    text-decoration: none;
    color: var(--plum) !important;
    text-align: center;
    min-width: 0;
}
.gl-logo {
    width: 44px;
    height: 44px;
    border-radius: 50%;
    object-fit: cover;
}
.gl-brand__name {
    font: italic 500 28px/1.05 var(--serif);
}
.gl-brand__sub {
    font: 500 11px/1.2 var(--sans);
    letter-spacing: 0.26em;
    text-transform: uppercase;
}
.gl-head__end {
    justify-self: end;
    display: flex;
    gap: 16px;
    align-items: center;
}
.gl-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    height: 48px;
    padding: 0 22px;
    border-radius: 99px;
    text-decoration: none;
    font: 600 15px/1 var(--sans);
    white-space: nowrap;
    box-sizing: border-box;
}
.gl-btn--lg {
    height: 54px;
    padding: 0 26px;
    font-size: 15.5px;
}
.gl-btn--plum {
    background: var(--plum);
    color: var(--bg) !important;
}
.gl-btn--plum:hover {
    background: var(--plum2);
}
.gl-btn--line {
    border: 1px solid var(--bronze);
    color: var(--fg);
}
.gl-btn--line:hover {
    background: rgba(185, 138, 94, 0.1);
}
.gl-menu {
    justify-self: end;
    position: relative;
}
.gl-menu summary {
    list-style: none;
    width: 44px;
    height: 44px;
    border-radius: 99px;
    border: 1px solid #d9c2ba;
    display: grid;
    place-items: center;
    cursor: pointer;
}
.gl-menu summary::-webkit-details-marker {
    display: none;
}
.gl-menu__list {
    position: absolute;
    right: 0;
    top: 52px;
    background: #fffaf8;
    border: 1px solid var(--line);
    border-radius: 18px;
    padding: 6px;
    display: flex;
    flex-direction: column;
    min-width: 210px;
    box-shadow: 0 18px 40px rgba(74, 29, 63, 0.14);
}
.gl-menu__list a {
    padding: 13px 14px;
    border-radius: 12px;
    text-decoration: none;
}
.gl-menu__list a:hover {
    background: var(--bg);
}

/* hero */
.gl-hero {
    padding: 48px 0 96px;
}
.gl-hero__in {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 26px;
    text-align: center;
}
.gl-lead {
    font-size: 18px;
    color: var(--body);
    max-width: 600px;
}
.gl-cta {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 12px;
}
.gl-cta--left {
    justify-content: flex-start;
}
.gl-meta {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 8px 24px;
    font: 500 14px/1.3 var(--sans);
    color: var(--muted);
}
.gl-meta__rating {
    display: inline-flex;
    align-items: center;
    gap: 8px;
}
.gl-status {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    color: var(--fg);
}
.gl-status i {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: #3f8f5a;
}
.gl-status.closed i {
    background: #c2410c;
}
.gl-stars {
    display: inline-flex;
    gap: 2px;
    color: #e3cfc8;
}
.gl-stars .on {
    color: var(--bronze);
}
.gl-offer {
    display: inline-flex;
    flex-wrap: wrap;
    justify-content: center;
    align-items: center;
    gap: 8px 12px;
    padding: 12px 18px;
    border: 1px dashed var(--bronze);
    border-radius: 99px;
    font-size: 15px;
    line-height: 1.45;
    max-width: 680px;
}
.gl-offer__tag {
    font: 600 11.5px/1 var(--sans);
    letter-spacing: 0.14em;
    text-transform: uppercase;
    color: var(--bronze);
}
.gl-arches {
    width: 100%;
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1.3fr) minmax(0, 1fr);
    align-items: end;
    gap: 14px;
    margin-top: 12px;
}
.gl-arches.one {
    grid-template-columns: minmax(0, 520px);
    justify-content: center;
}
.gl-arch {
    margin: 0;
    position: relative;
    height: 360px;
    border-radius: 200px 200px 18px 18px;
    overflow: hidden;
    background: var(--bg2);
}
.gl-arch:nth-child(2),
.gl-arches.one .gl-arch {
    height: 440px;
}
.gl-arch img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.gl-arch figcaption,
.gl-photo figcaption {
    position: absolute;
    left: 50%;
    bottom: 14px;
    transform: translateX(-50%);
    white-space: nowrap;
    font: 500 12px/1 var(--sans);
    background: var(--bg);
    padding: 7px 11px;
    border-radius: 99px;
}

/* sections */
.gl-sec {
    padding: var(--sec) 0;
}
.gl-sec--tight {
    padding: 40px 0;
}
.gl-sec--top {
    padding-top: 0;
}
.gl-white {
    background: #fff;
}
.gl-blush2 {
    background: var(--bg2);
}
.gl-plum {
    background: var(--plum);
    color: var(--bg);
}
.gl-plum .gl-h2 {
    color: var(--bg);
}
.gl-price {
    columns: 2;
    column-gap: 72px;
}
.gl-price__row {
    break-inside: avoid;
    display: grid;
    grid-template-columns: minmax(0, 1fr) auto;
    gap: 4px 16px;
    padding: 14px 0;
    border-bottom: 1px solid var(--line2);
}
.gl-price__name {
    font: 500 16px/1.35 var(--sans);
}
.gl-price__val {
    font: 600 16px/1.35 var(--sans);
    text-align: right;
    white-space: nowrap;
}
.gl-price__detail {
    grid-column: 1 / -1;
    font-size: 13.5px;
    line-height: 1.35;
    color: var(--muted);
}
.gl-brands {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    align-items: baseline;
    gap: 8px 26px;
    font: italic 500 19px/1.3 var(--serif);
    color: var(--plum);
}
.gl-brands__label {
    flex-basis: 100%;
    text-align: center;
    font: 500 12px/1.3 var(--sans);
    letter-spacing: 0.18em;
    text-transform: uppercase;
    color: var(--muted);
}
.gl-intro {
    display: flex;
    flex-direction: column;
    gap: 12px;
    max-width: 640px;
}
.gl-intro p {
    font-size: 16.5px;
    color: #e3cfd8;
}
.gl-packs {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 16px;
}
.gl-pack {
    border: 1px solid var(--plum-line);
    border-radius: 22px;
    padding: 26px;
    display: flex;
    flex-direction: column;
    gap: 14px;
}
.gl-pack.feat {
    background: var(--plum2);
}
.gl-pack__img {
    width: 100%;
    aspect-ratio: 4 / 3;
    object-fit: cover;
    border-radius: 120px 120px 14px 14px;
}
.gl-pack__tag {
    font: 500 12px/1.2 var(--sans);
    letter-spacing: 0.16em;
    text-transform: uppercase;
    color: #e3cfd8;
}
.gl-pack__name {
    margin: 0;
    font: 500 28px/1.1 var(--serif);
}
.gl-pack__price {
    font: 600 22px/1 var(--sans);
}
.gl-pack__price s {
    font-size: 15px;
    font-weight: 400;
    opacity: 0.7;
}
.gl-pack__list {
    margin: 4px 0 0;
    padding: 0;
    list-style: none;
    display: flex;
    flex-direction: column;
    gap: 9px;
    font-size: 14.5px;
    line-height: 1.45;
    color: #efdfe6;
}
.gl-pack__list li {
    display: flex;
    gap: 9px;
}
.gl-pack__list li::before {
    content: '';
    flex: none;
    width: 6px;
    height: 6px;
    margin-top: 8px;
    border-radius: 50%;
    background: var(--gold);
}
.gl-grid3 {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 20px;
}
.gl-hl {
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
    gap: 10px;
    padding: 30px 26px;
    border-radius: 160px 160px 20px 20px;
    background: #fbf4f1;
    border: 1px solid var(--line);
}
.gl-hl__orn {
    color: var(--bronze);
    font-size: 18px;
}
.gl-steps {
    list-style: none;
    margin: 0;
    padding: 0;
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 28px;
    text-align: center;
}
.gl-steps li {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 8px;
}
.gl-steps__no {
    width: 44px;
    height: 44px;
    border-radius: 50%;
    border: 1px solid var(--bronze);
    display: grid;
    place-items: center;
    font: italic 500 20px/1 var(--serif);
    color: var(--plum);
}
.gl-gallery {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    grid-auto-rows: 210px;
    gap: 12px;
}
.gl-photo {
    margin: 0;
    position: relative;
    border-radius: 16px;
    overflow: hidden;
    background: var(--bg2);
}
.gl-photo:nth-child(6n + 1),
.gl-photo:nth-child(6n + 4) {
    grid-row: span 2;
}
.gl-photo img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.gl-reviews {
    max-width: 980px;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 40px;
    text-align: center;
}
.gl-quote {
    margin: 0;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 14px;
}
.gl-quote blockquote {
    margin: 0;
    font: italic 500 clamp(22px, 2.2vw, 30px) / 1.4 var(--serif);
    color: var(--plum);
}
.gl-quote figcaption {
    font: 500 14px/1.3 var(--sans);
    color: var(--muted);
}
.gl-enq {
    display: grid;
    grid-template-columns: minmax(0, 0.85fr) minmax(0, 1.15fr);
    gap: 72px;
    align-items: start;
}
.gl-visit {
    display: grid;
    grid-template-columns: minmax(0, 1.1fr) minmax(0, 1fr);
    gap: 72px;
}
.gl-visit.solo {
    grid-template-columns: minmax(0, 1fr);
    max-width: 760px;
    margin-left: auto;
    margin-right: auto;
}
.gl-addr {
    display: flex;
    flex-direction: column;
    gap: 4px;
    font-size: 16px;
    line-height: 1.55;
}
.gl-addr b {
    font-weight: 600;
}
.gl-hours__row {
    display: flex;
    justify-content: space-between;
    gap: 16px;
    padding: 12px 0;
    border-bottom: 1px solid var(--line);
    font-size: 15px;
}
.gl-hours__row span:last-child {
    text-align: right;
}
.gl-faqs {
    margin-top: 12px;
    display: flex;
    flex-direction: column;
}
.gl-faqs .gl-h3 {
    margin-bottom: 8px;
}
.gl-faq {
    border-top: 1px solid var(--line);
    padding: 16px 0;
}
.gl-faq summary {
    font: 600 15.5px/1.4 var(--sans);
    cursor: pointer;
}
.gl-faq p {
    margin-top: 8px;
    font-size: 15px;
    color: var(--body);
}
.gl-map {
    border-radius: 200px 200px 22px 22px;
    overflow: hidden;
    min-height: 560px;
    position: relative;
    background: #efdcd5;
}
.gl-map > * {
    position: absolute;
    inset: 0;
}

/* footer */
.gl-foot {
    border-top: 1px solid var(--line);
    padding: 40px 0 48px;
    font-size: 14px;
    color: var(--body);
}
.gl-foot__in {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    gap: 16px 40px;
}
.gl-foot__col {
    display: flex;
    flex-direction: column;
    gap: 4px;
}
.gl-foot__name {
    font: italic 500 24px/1.1 var(--serif);
    color: var(--plum);
    margin-bottom: 4px;
}
.gl-foot__links {
    display: flex;
    flex-wrap: wrap;
    gap: 10px 18px;
    align-items: flex-end;
}
.gl-foot__links a {
    color: var(--plum);
}
.gl-made {
    text-decoration: none;
    opacity: 0.75;
}

.gl-sticky {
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
.gl-sticky .gl-btn {
    height: 50px;
}

.gl-mob {
    display: none;
}
@media (max-width: 760px) {
    .gl {
        --px: 20px;
        --sec: 64px;
    }
    .gl-desk {
        display: none !important;
    }
    .gl-mob {
        display: block;
    }
    .gl-sticky.gl-mob {
        display: grid;
    }
    .gl-head__in {
        grid-template-columns: minmax(0, 1fr) auto;
        padding-top: 14px;
        padding-bottom: 14px;
    }
    .gl-brand {
        justify-self: start;
        align-items: flex-start;
        text-align: left;
    }
    .gl-brand__name {
        font-size: 25px;
    }
    .gl-hero {
        padding: 24px 0 56px;
    }
    .gl-hero__in {
        gap: 22px;
    }
    .gl-btn--lg {
        flex: 1 1 auto;
    }
    .gl-offer {
        border-radius: 18px;
    }
    .gl-arches {
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 8px;
    }
    .gl-arch {
        height: 180px;
    }
    .gl-arch:nth-child(2) {
        height: 220px;
    }
    .gl-arches.one {
        grid-template-columns: minmax(0, 1fr);
    }
    .gl-arches.one .gl-arch {
        height: 320px;
    }
    .gl-arch figcaption {
        display: none;
    }
    .gl-price {
        columns: 1;
    }
    .gl-packs,
    .gl-grid3,
    .gl-enq,
    .gl-visit {
        grid-template-columns: minmax(0, 1fr);
        gap: 36px;
    }
    .gl-grid3 {
        gap: 14px;
    }
    .gl-packs {
        gap: 14px;
    }
    .gl-pack {
        padding: 22px;
    }
    .gl-gallery {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        grid-auto-rows: 140px;
        gap: 10px;
    }
    .gl-photo:nth-child(6n + 1),
    .gl-photo:nth-child(6n + 4) {
        grid-row: auto;
    }
    .gl-map {
        min-height: 320px;
    }
    .gl-foot {
        padding-bottom: 28px;
    }
}
</style>
