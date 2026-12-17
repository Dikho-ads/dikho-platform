<script setup lang="ts">
// Care: clinics, dentists, labs, physiotherapy, pharmacies and vets (design canvas t04).
// White and soft mint with deep teal, rounded cards, Plus Jakarta Sans.
import { prettyPhone, stars, trackTap, useSiteCopy, type PublicSite } from '~/utils/site';

const props = defineProps<{ site: PublicSite }>();
const s = computed(() => props.site);

const t = useSiteCopy(props.site, {
    navServices: { en: 'Services', hi: 'सेवाएँ', mr: 'सेवा' },
    navTimings: { en: 'Timings', hi: 'समय', mr: 'वेळ' },
    navLocation: { en: 'Location', hi: 'पता', mr: 'पत्ता' },
    book: { en: 'Book appointment', hi: 'अपॉइंटमेंट लें', mr: 'अपॉइंटमेंट घ्या' },
    bookWhatsapp: { en: 'Book on WhatsApp', hi: 'WhatsApp पर बुक करें', mr: 'WhatsApp वर बुक करा' },
    bookShort: { en: 'Book a slot', hi: 'समय बुक करें', mr: 'वेळ बुक करा' },
    callClinic: { en: 'Call the clinic', hi: 'क्लिनिक पर कॉल करें', mr: 'दवाखान्यात कॉल करा' },
    callShort: { en: 'Call clinic', hi: 'कॉल करें', mr: 'कॉल करा' },
    callTop: { en: 'Call {phone}', hi: 'कॉल करें {phone}', mr: 'कॉल करा {phone}' },
    practice: { en: '{n} years of care', hi: '{n} साल से सेवा में', mr: '{n} वर्षांपासून सेवेत' },
    servicesTitle: { en: 'What we treat', hi: 'हम किन चीज़ों का इलाज करते हैं', mr: 'आम्ही कशावर उपचार करतो' },
    servicesText: { en: 'Consultations, tests and follow-up care under one roof.', hi: 'जाँच, टेस्ट और फ़ॉलो-अप, सब एक ही जगह।', mr: 'तपासणी, चाचण्या आणि फॉलो-अप, सगळं एकाच ठिकाणी.' },
    timingsTitle: { en: 'Clinic timings', hi: 'क्लिनिक का समय', mr: 'दवाखान्याची वेळ' },
    timingsText: { en: 'Walk-ins are seen in turn. Booking on WhatsApp gives you a time and saves waiting.', hi: 'बिना बुकिंग आने वालों को बारी से देखा जाता है। WhatsApp पर बुक करने से समय मिलता है और इंतज़ार बचता है।', mr: 'थेट येणाऱ्यांना क्रमाने पाहिलं जातं. WhatsApp वर बुक केल्यास वेळ मिळते आणि थांबावं लागत नाही.' },
    day: { en: 'Day', hi: 'दिन', mr: 'दिवस' },
    time: { en: 'Time', hi: 'समय', mr: 'वेळ' },
    stepsTitle: { en: 'How a visit works', hi: 'विज़िट कैसे होती है', mr: 'भेट कशी होते' },
    productsTitle: { en: 'Available here', hi: 'यहाँ उपलब्ध', mr: 'इथे उपलब्ध' },
    photosTitle: { en: 'Inside the clinic', hi: 'क्लिनिक के अंदर', mr: 'दवाखान्याच्या आत' },
    reviewsTitle: { en: 'What patients say', hi: 'मरीज़ क्या कहते हैं', mr: 'रुग्ण काय म्हणतात' },
    faqTitle: { en: 'Before you visit', hi: 'आने से पहले', mr: 'येण्यापूर्वी' },
    visitTitle: { en: 'How to reach us', hi: 'हम तक कैसे पहुँचें', mr: 'आमच्यापर्यंत कसं यायचं' },
    disclaimer: {
        en: 'This website is for clinic information only and isn’t medical advice. In an emergency, go to the nearest hospital.',
        hi: 'यह वेबसाइट सिर्फ़ क्लिनिक की जानकारी के लिए है, यह डॉक्टरी सलाह नहीं है। इमरजेंसी में नज़दीकी अस्पताल जाएँ।',
        mr: 'ही वेबसाइट फक्त दवाखान्याच्या माहितीसाठी आहे, हा वैद्यकीय सल्ला नाही. आपत्कालीन स्थितीत जवळच्या रुग्णालयात जा.',
    },
});

const place = computed(() => [s.value.address.area, s.value.address.city].filter(Boolean).join(', '));
const subline = computed(() => [s.value.type.label, place.value].filter(Boolean).join(' · '));
const phone = computed(() => s.value.contact.phone || s.value.contact.whatsapp);
const hasContact = computed(() => !!(s.value.contact.tel_link || s.value.contact.whatsapp_link));
const photo = computed(() => s.value.cover_url);
const year = new Date().getFullYear();
const tap = (kind: 'call' | 'whatsapp' | 'directions') => trackTap(s.value.slug, kind);
const hasMap = computed(() => !!(s.value.address.lat && s.value.address.lng));
</script>

<template>
    <div class="ca">
        <div v-if="s.open_now || s.contact.tel_link" class="ca-top">
            <div class="ca-wrap ca-top__in">
                <span v-if="s.open_now">{{ s.open_now.label }}</span>
                <a v-if="s.contact.tel_link" :href="s.contact.tel_link" @click="tap('call')">{{ t('callTop', { phone: prettyPhone(phone) }) }}</a>
            </div>
        </div>

        <header class="ca-head">
            <div class="ca-wrap ca-head__in">
                <a href="#top" class="ca-brand">
                    <img v-if="s.logo_url" :src="s.logo_url" alt="" class="ca-logo" width="40" height="40" />
                    <span v-else class="ca-logo ca-logo--mark" aria-hidden="true">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M12 5v14M5 12h14"></path></svg>
                    </span>
                    <span class="ca-brand__txt">
                        <span class="ca-brand__name">{{ s.name }}</span>
                        <span class="ca-brand__sub">{{ subline }}</span>
                    </span>
                </a>
                <nav class="ca-nav ca-desk" aria-label="Sections">
                    <a v-if="s.services.length" href="#services">{{ t('navServices') }}</a>
                    <a v-if="s.hours.length" href="#timings">{{ t('navTimings') }}</a>
                    <a href="#visit">{{ t('navLocation') }}</a>
                </nav>
                <a v-if="s.contact.whatsapp_link" :href="s.contact.whatsapp_link" class="ca-btn ca-btn--acc ca-desk" @click="tap('whatsapp')">{{ t('book') }}</a>
                <details class="ca-menu ca-mob">
                    <summary :aria-label="t('openMenu')">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"></path></svg>
                    </summary>
                    <nav class="ca-menu__list">
                        <a v-if="s.services.length" href="#services">{{ t('navServices') }}</a>
                        <a v-if="s.hours.length" href="#timings">{{ t('navTimings') }}</a>
                        <a href="#visit">{{ t('navLocation') }}</a>
                        <a href="#enquire">{{ t('enquireTitle') }}</a>
                    </nav>
                </details>
            </div>
        </header>

        <section id="top" class="ca-hero">
            <div class="ca-wrap ca-hero__grid">
                <div class="ca-hero__copy">
                    <span class="ca-pill">{{ s.type.label }}</span>
                    <h1 class="ca-h1">
                        <template v-if="s.tagline"><span class="ca-vh">{{ s.name }}: </span>{{ s.tagline }}</template>
                        <template v-else>{{ s.name }}</template>
                    </h1>
                    <p v-if="s.about" class="ca-lead">{{ s.about }}</p>
                    <div class="ca-cta">
                        <a v-if="s.contact.whatsapp_link" :href="s.contact.whatsapp_link" class="ca-btn ca-btn--acc ca-btn--lg" @click="tap('whatsapp')">
                            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4a8 8 0 0 0-6.9 12L4 20l4.1-1.1A8 8 0 1 0 12 4Z"></path></svg>
                            {{ t('bookWhatsapp') }}
                        </a>
                        <a v-if="s.contact.tel_link" :href="s.contact.tel_link" class="ca-btn ca-btn--line ca-btn--lg" @click="tap('call')">{{ t('callClinic') }}</a>
                    </div>
                    <div v-if="s.offer" class="ca-offer">
                        <span class="ca-offer__tag">{{ t('offer') }}</span>
                        <span><b>{{ s.offer.title }}</b><template v-if="s.offer.detail"> · {{ s.offer.detail }}</template><template v-if="s.offer.ends_on"> · {{ t('offerTill', { date: s.offer.ends_on }) }}</template></span>
                    </div>
                    <div v-if="s.rating" class="ca-rating">
                        <span class="ca-stars" aria-hidden="true">
                            <svg v-for="(on, k) in stars(s.rating.value)" :key="k" width="15" height="15" viewBox="0 0 24 24" :class="{ on }"><path fill="currentColor" d="M12 3.5l2.6 5.4 5.9.8-4.3 4.1 1 5.8L12 16.9 6.8 19.6l1-5.8L3.5 9.7l5.9-.8z"></path></svg>
                        </span>
                        {{ t('reviewsOn', { value: s.rating.value, source: s.rating.source, count: s.rating.count }) }}
                    </div>
                </div>

                <div class="ca-card" :class="{ pic: photo }">
                    <img v-if="photo" :src="photo" :alt="s.name" class="ca-card__img" />
                    <div class="ca-card__body">
                        <h2 class="ca-card__title">{{ s.name }}</h2>
                        <span class="ca-card__sub">{{ [s.type.label, s.years ? t('practice', { n: s.years }) : null].filter(Boolean).join(' · ') }}</span>
                        <ul v-if="s.highlights.length" class="ca-checks">
                            <li v-for="h in s.highlights.slice(0, 4)" :key="h.title">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"></path></svg>
                                <span class="ca-checks__txt"><b>{{ h.title }}</b><span v-if="h.text" class="ca-muted">{{ h.text }}</span></span>
                            </li>
                        </ul>
                        <div v-else-if="s.address.line" class="ca-card__addr">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21Z"></path><circle cx="12" cy="9.5" r="2.5"></circle></svg>
                            <span>{{ s.address.line }}<span v-if="s.address.landmark" class="ca-muted"> · {{ s.address.landmark }}</span></span>
                        </div>
                        <div v-if="s.brands.length" class="ca-tags">
                            <span v-for="b in s.brands" :key="b">{{ b }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section v-if="s.services.length" id="services" class="ca-sec">
            <div class="ca-wrap ca-stack">
                <div class="ca-intro">
                    <h2 class="ca-h2">{{ t('servicesTitle') }}</h2>
                    <p class="ca-muted">{{ t('servicesText') }}</p>
                </div>
                <div class="ca-grid3">
                    <div v-for="(sv, i) in s.services" :key="sv.name" class="ca-svc">
                        <span class="ca-svc__no">{{ String(i + 1).padStart(2, '0') }}</span>
                        <h3 class="ca-h3">{{ sv.name }}</h3>
                        <p v-if="sv.detail" class="ca-muted">{{ sv.detail }}</p>
                        <span v-if="sv.price" class="ca-svc__price">{{ sv.price }}</span>
                    </div>
                </div>
            </div>
        </section>

        <section v-if="s.hours.length" id="timings" class="ca-sec ca-mint">
            <div class="ca-wrap ca-two">
                <div class="ca-stack ca-stack--sm">
                    <h2 class="ca-h2">{{ t('timingsTitle') }}</h2>
                    <p class="ca-muted">{{ t('timingsText') }}</p>
                    <span v-if="s.open_now" class="ca-status" :class="{ closed: !s.open_now.open }"><i></i>{{ s.open_now.label }}</span>
                </div>
                <div class="ca-table">
                    <div class="ca-table__head"><span>{{ t('day') }}</span><span>{{ t('time') }}</span></div>
                    <div v-for="h in s.hours" :key="h.days" class="ca-table__row">
                        <span>{{ h.days }}</span><span>{{ h.time }}</span>
                    </div>
                </div>
            </div>
        </section>

        <section v-if="s.steps.length" class="ca-sec">
            <div class="ca-wrap ca-stack">
                <h2 class="ca-h2">{{ t('stepsTitle') }}</h2>
                <ol class="ca-steps">
                    <li v-for="(st, i) in s.steps" :key="i">
                        <span class="ca-svc__no">{{ i + 1 }}</span>
                        <div>
                            <h3 class="ca-h3">{{ st.title }}</h3>
                            <p class="ca-muted">{{ st.text }}</p>
                        </div>
                    </li>
                </ol>
            </div>
        </section>

        <section v-if="s.products.length" class="ca-sec" :class="{ 'ca-sec--top': s.steps.length }">
            <div class="ca-wrap ca-stack">
                <h2 class="ca-h2">{{ t('productsTitle') }}</h2>
                <div class="ca-products">
                    <article v-for="p in s.products" :key="p.id" class="ca-product">
                        <div class="ca-product__img">
                            <img v-if="p.image_url" :src="p.image_url" :alt="p.name" loading="lazy" />
                            <svg v-else width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="7" width="16" height="13" rx="3"></rect><path d="M9 7V5h6v2M12 11v5M9.5 13.5h5"></path></svg>
                            <span v-if="p.offer" class="ca-product__tag">{{ p.offer }}</span>
                        </div>
                        <div class="ca-product__body">
                            <span v-if="p.category" class="ca-muted ca-small">{{ p.category }}</span>
                            <h3 class="ca-product__name">{{ p.name }}</h3>
                            <p v-if="p.description" class="ca-muted ca-small">{{ p.description }}</p>
                            <span v-if="p.price" class="ca-product__price">{{ p.price }} <s v-if="p.mrp">{{ p.mrp }}</s></span>
                        </div>
                    </article>
                </div>
            </div>
        </section>

        <section v-if="s.gallery.length >= 3" class="ca-sec">
            <div class="ca-wrap ca-stack">
                <h2 class="ca-h2">{{ t('photosTitle') }}</h2>
                <div class="ca-grid3">
                    <figure v-for="(g, i) in s.gallery" :key="i" class="ca-photo">
                        <img :src="g.url" :alt="g.caption || s.name" loading="lazy" />
                        <figcaption v-if="g.caption">{{ g.caption }}</figcaption>
                    </figure>
                </div>
            </div>
        </section>

        <section v-if="s.reviews.length" class="ca-sec">
            <div class="ca-wrap ca-stack">
                <div class="ca-row">
                    <h2 class="ca-h2">{{ t('reviewsTitle') }}</h2>
                    <span v-if="s.rating" class="ca-muted">{{ t('reviewsOn', { value: s.rating.value, source: s.rating.source, count: s.rating.count }) }}</span>
                </div>
                <div class="ca-grid3">
                    <figure v-for="(r, i) in s.reviews" :key="i" class="ca-review">
                        <div class="ca-stars" role="img" :aria-label="`${r.rating}/5`">
                            <svg v-for="(on, k) in stars(r.rating)" :key="k" width="15" height="15" viewBox="0 0 24 24" :class="{ on }" aria-hidden="true"><path fill="currentColor" d="M12 3.5l2.6 5.4 5.9.8-4.3 4.1 1 5.8L12 16.9 6.8 19.6l1-5.8L3.5 9.7l5.9-.8z"></path></svg>
                        </div>
                        <blockquote>“{{ r.text }}”</blockquote>
                        <figcaption class="ca-muted ca-small"><b>{{ r.name }}</b> · {{ r.source }} · {{ r.when }}</figcaption>
                    </figure>
                </div>
            </div>
        </section>

        <section id="enquire" class="ca-sec ca-mint">
            <div class="ca-wrap ca-two">
                <div class="ca-stack ca-stack--sm">
                    <h2 class="ca-h2">{{ t('enquireTitle') }}</h2>
                    <p class="ca-muted">{{ t('enquireText') }}</p>
                </div>
                <div class="ca-formcard">
                    <SiteEnquiry :site="s" :t="t" />
                </div>
            </div>
        </section>

        <section id="visit" class="ca-sec">
            <div class="ca-wrap ca-two" :class="{ solo: !s.faqs.length }">
                <div v-if="s.faqs.length" class="ca-stack ca-stack--sm">
                    <h2 class="ca-h2">{{ t('faqTitle') }}</h2>
                    <details v-for="(f, i) in s.faqs" :key="i" class="ca-faq" :open="i === 0">
                        <summary>{{ f.q }}</summary>
                        <p class="ca-muted">{{ f.a }}</p>
                    </details>
                </div>
                <div class="ca-stack ca-stack--sm">
                    <h2 v-if="!s.faqs.length" class="ca-h2">{{ t('visitTitle') }}</h2>
                    <div v-if="hasMap" class="ca-map">
                        <SiteMap :lat="s.address.lat!" :lng="s.address.lng!" :label="`${s.name}, ${place}`" />
                    </div>
                    <div v-if="s.address.line || s.address.landmark" class="ca-addr">
                        <b v-if="s.address.line">{{ s.address.line }}</b>
                        <span v-if="s.address.landmark" class="ca-muted">{{ t('landmark') }}: {{ s.address.landmark }}</span>
                    </div>
                    <div class="ca-cta">
                        <a v-if="s.address.directions_url" :href="s.address.directions_url" class="ca-btn ca-btn--acc" target="_blank" rel="noopener" @click="tap('directions')">{{ t('directions') }}</a>
                        <a v-if="s.contact.tel_link" :href="s.contact.tel_link" class="ca-btn ca-btn--line" @click="tap('call')">{{ t('callNumber', { phone: prettyPhone(phone) }) }}</a>
                    </div>
                </div>
            </div>
        </section>

        <footer class="ca-foot">
            <div class="ca-wrap ca-foot__in">
                <div class="ca-foot__top">
                    <div class="ca-foot__col">
                        <b class="ca-foot__name">{{ s.name }}</b>
                        <span v-if="s.address.line">{{ s.address.line }}</span>
                        <span v-if="phone">+91 {{ prettyPhone(phone) }}</span>
                    </div>
                    <div class="ca-foot__links">
                        <a v-if="s.socials.instagram" :href="s.socials.instagram" rel="noopener" target="_blank">Instagram</a>
                        <a v-if="s.socials.facebook" :href="s.socials.facebook" rel="noopener" target="_blank">Facebook</a>
                        <a v-if="s.socials.youtube" :href="s.socials.youtube" rel="noopener" target="_blank">YouTube</a>
                        <a v-if="s.feedback_url" :href="s.feedback_url">{{ t('rateUs') }}</a>
                        <span>{{ t('allRights', { year, name: s.name }) }}</span>
                        <a href="/" class="ca-made">{{ t('madeWith') }}</a>
                    </div>
                </div>
                <p class="ca-foot__note">{{ t('disclaimer') }}</p>
            </div>
        </footer>

        <div v-if="hasContact" class="ca-sticky ca-mob">
            <a v-if="s.contact.tel_link" :href="s.contact.tel_link" class="ca-btn ca-btn--line" @click="tap('call')">{{ t('callShort') }}</a>
            <a v-if="s.contact.whatsapp_link" :href="s.contact.whatsapp_link" class="ca-btn ca-btn--acc" @click="tap('whatsapp')">{{ t('bookShort') }}</a>
        </div>
    </div>
</template>

<style scoped>
.ca {
    --bg: #ffffff;
    --mint: #f4faf9;
    --mint2: #e6f4f1;
    --fg: #0b2a27;
    --body: #3a524e;
    --muted: #4b635f;
    --line: #dcebe8;
    --line2: #9cc9c2;
    --acc: #0f766e;
    --acc-dark: #0b4f49;
    --font: 'Plus Jakarta Sans', 'Noto Sans Devanagari', system-ui, sans-serif;
    --px: 56px;
    --sec: 96px;
    background: var(--bg);
    color: var(--fg);
    font: 400 16px/1.6 var(--font);
    min-height: 100vh;
    -webkit-font-smoothing: antialiased;
    --se-bg: #fff;
    --se-fg: var(--fg);
    --se-muted: var(--muted);
    --se-line: var(--line2);
    --se-acc: var(--acc);
    --se-acc-fg: #fff;
    --se-radius: 12px;
}
.ca a {
    color: inherit;
}
.ca p {
    margin: 0;
}
.ca-wrap {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 var(--px);
    box-sizing: border-box;
}
.ca-vh {
    position: absolute;
    width: 1px;
    height: 1px;
    overflow: hidden;
    clip: rect(0 0 0 0);
    white-space: nowrap;
}
.ca-muted {
    color: var(--body);
}
.ca-small {
    font-size: 13.5px;
    line-height: 1.4;
}
.ca-stack {
    display: flex;
    flex-direction: column;
    gap: 32px;
}
.ca-stack--sm {
    gap: 14px;
}
.ca-row {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: flex-end;
    gap: 12px;
}
.ca-row > span {
    font-size: 14.5px;
}
.ca-h1 {
    margin: 0;
    font: 800 clamp(40px, 4.6vw, 64px) / 1.06 var(--font);
    letter-spacing: -0.035em;
    text-wrap: balance;
}
.ca-h2 {
    margin: 0;
    font: 800 clamp(30px, 3vw, 42px) / 1.12 var(--font);
    letter-spacing: -0.03em;
    text-wrap: balance;
}
.ca-h3 {
    margin: 0;
    font: 700 18px/1.3 var(--font);
}

.ca-top {
    background: var(--acc);
    color: #fff;
}
.ca-top__in {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    gap: 6px 20px;
    padding-top: 9px;
    padding-bottom: 9px;
    font: 500 13.5px/1.4 var(--font);
}
.ca-top a {
    font-weight: 700;
    color: #fff;
}

/* header */
.ca-head {
    border-bottom: 1px solid var(--line);
    background: #fff;
    position: sticky;
    top: 0;
    z-index: 10;
}
.ca-head__in {
    display: flex;
    align-items: center;
    gap: 24px;
    padding-top: 16px;
    padding-bottom: 16px;
}
.ca-brand {
    display: flex;
    align-items: center;
    gap: 12px;
    text-decoration: none;
    min-width: 0;
}
.ca-logo {
    width: 40px;
    height: 40px;
    border-radius: 12px;
    object-fit: cover;
    flex-shrink: 0;
}
.ca-logo--mark {
    background: var(--mint2);
    color: var(--acc);
    display: grid;
    place-items: center;
}
.ca-brand__txt {
    display: flex;
    flex-direction: column;
    gap: 3px;
    min-width: 0;
}
.ca-brand__name {
    font: 700 17px/1.15 var(--font);
}
.ca-brand__sub {
    font: 500 12.5px/1.2 var(--font);
    color: var(--muted);
}
.ca-nav {
    display: flex;
    gap: 26px;
    margin-left: auto;
    font: 500 14.5px/1 var(--font);
}
.ca-nav a {
    text-decoration: none;
}
.ca-nav a:hover {
    color: var(--acc);
}
.ca-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 9px;
    height: 48px;
    padding: 0 20px;
    border-radius: 12px;
    text-decoration: none;
    font: 600 15px/1 var(--font);
    white-space: nowrap;
    box-sizing: border-box;
}
.ca-btn--lg {
    height: 54px;
    padding: 0 22px;
    border-radius: 14px;
    font-size: 16px;
}
.ca-btn--acc {
    background: var(--acc);
    color: #fff !important;
}
.ca-btn--acc:hover {
    background: var(--acc-dark);
}
.ca-btn--line {
    border: 1.5px solid var(--line2);
    color: var(--fg);
    background: #fff;
}
.ca-btn--line:hover {
    border-color: var(--acc);
}
.ca-menu {
    margin-left: auto;
    position: relative;
}
.ca-menu summary {
    list-style: none;
    width: 44px;
    height: 44px;
    border-radius: 12px;
    border: 1px solid var(--line);
    display: grid;
    place-items: center;
    cursor: pointer;
}
.ca-menu summary::-webkit-details-marker {
    display: none;
}
.ca-menu__list {
    position: absolute;
    right: 0;
    top: 52px;
    background: #fff;
    border: 1px solid var(--line);
    border-radius: 14px;
    padding: 6px;
    display: flex;
    flex-direction: column;
    min-width: 210px;
    box-shadow: 0 18px 40px rgba(11, 42, 39, 0.12);
}
.ca-menu__list a {
    padding: 13px 14px;
    border-radius: 10px;
    text-decoration: none;
    font-weight: 500;
}
.ca-menu__list a:hover {
    background: var(--mint);
}

/* hero */
.ca-hero {
    padding: 72px 0 88px;
    background: var(--mint);
}
.ca-hero__grid {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1.05fr);
    gap: 64px;
    align-items: center;
}
.ca-hero__copy {
    display: flex;
    flex-direction: column;
    gap: 22px;
}
.ca-pill {
    align-self: flex-start;
    font: 600 13px/1.3 var(--font);
    color: var(--acc);
    background: var(--mint2);
    padding: 8px 12px;
    border-radius: 99px;
}
.ca-lead {
    font-size: 17.5px;
    color: var(--body);
    max-width: 520px;
}
.ca-cta {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
}
.ca-offer {
    display: flex;
    gap: 12px;
    align-items: center;
    padding: 14px 16px;
    border-radius: 14px;
    background: #fff;
    border: 1px solid var(--line);
    font-size: 15px;
    line-height: 1.45;
}
.ca-offer__tag {
    flex-shrink: 0;
    background: var(--mint2);
    color: var(--acc);
    font: 700 12px/1 var(--font);
    padding: 7px 9px;
    border-radius: 99px;
}
.ca-rating {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 10px;
    font: 500 14px/1.3 var(--font);
    color: var(--muted);
}
.ca-stars {
    display: inline-flex;
    gap: 3px;
    color: #c5d9d5;
}
.ca-stars .on {
    color: var(--acc);
}
.ca-card {
    background: #fff;
    border: 1px solid var(--line);
    border-radius: 24px;
    padding: 26px;
    box-shadow: 0 18px 40px rgba(11, 42, 39, 0.06);
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: 22px;
    align-items: center;
}
.ca-card.pic {
    grid-template-columns: 200px minmax(0, 1fr);
}
.ca-card__img {
    width: 100%;
    aspect-ratio: 4 / 5;
    object-fit: cover;
    border-radius: 18px;
    display: block;
}
.ca-card__body {
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.ca-card__title {
    margin: 0;
    font: 700 24px/1.2 var(--font);
    letter-spacing: -0.01em;
}
.ca-card__sub {
    font: 500 15px/1.4 var(--font);
    color: var(--body);
}
.ca-checks {
    margin: 8px 0 0;
    padding: 0;
    list-style: none;
    display: flex;
    flex-direction: column;
    gap: 12px;
    font-size: 14.5px;
    line-height: 1.45;
}
.ca-checks li {
    display: flex;
    gap: 10px;
    align-items: flex-start;
}
.ca-checks svg {
    flex: none;
    margin-top: 3px;
    color: var(--acc);
}
.ca-checks__txt {
    display: flex;
    flex-direction: column;
    gap: 2px;
}
.ca-checks b {
    font-weight: 600;
}
.ca-checks .ca-muted {
    font-size: 13.5px;
}
.ca-card__addr {
    display: flex;
    gap: 10px;
    align-items: flex-start;
    margin-top: 6px;
    padding-top: 14px;
    border-top: 1px solid var(--line);
    font-size: 14.5px;
    line-height: 1.5;
}
.ca-card__addr svg {
    flex: none;
    margin-top: 2px;
    color: var(--acc);
}
.ca-tags {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-top: 6px;
}
.ca-tags span {
    font: 600 12.5px/1.2 var(--font);
    color: var(--acc-dark);
    background: var(--mint);
    border: 1px solid var(--line);
    padding: 7px 10px;
    border-radius: 99px;
}

/* sections */
.ca-sec {
    padding: var(--sec) 0;
}
.ca-sec--top {
    padding-top: 0;
}
.ca-mint {
    background: var(--mint);
}
.ca-intro {
    display: flex;
    flex-direction: column;
    gap: 10px;
    max-width: 640px;
}
.ca-grid3 {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 16px;
}
.ca-svc {
    border: 1px solid var(--line);
    border-radius: 18px;
    padding: 22px;
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.ca-svc p {
    font-size: 15px;
    line-height: 1.55;
}
.ca-svc__no {
    width: 40px;
    height: 40px;
    flex-shrink: 0;
    border-radius: 12px;
    background: var(--mint2);
    color: var(--acc);
    display: grid;
    place-items: center;
    font: 700 15px/1 var(--font);
}
.ca-svc__price {
    margin-top: auto;
    padding-top: 4px;
    font: 700 15px/1.3 var(--font);
    color: var(--acc);
}
.ca-two {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
    gap: 64px;
    align-items: start;
}
.ca-two.solo {
    grid-template-columns: minmax(0, 1fr);
    max-width: 760px;
    margin-left: auto;
    margin-right: auto;
}
.ca-status {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font: 600 15px/1.4 var(--font);
}
.ca-status i {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #16a34a;
}
.ca-status.closed i {
    background: #dc2626;
}
.ca-table {
    background: #fff;
    border: 1px solid var(--line);
    border-radius: 18px;
    overflow: hidden;
}
.ca-table__head,
.ca-table__row {
    display: grid;
    grid-template-columns: minmax(0, 0.8fr) minmax(0, 1.2fr);
    gap: 16px;
    padding: 15px 20px;
}
.ca-table__head {
    background: var(--mint2);
    font: 600 13.5px/1.3 var(--font);
    color: var(--acc-dark);
}
.ca-table__row {
    border-top: 1px solid var(--line);
    font-size: 15px;
    line-height: 1.4;
}
.ca-table__row span:first-child {
    font-weight: 600;
}
.ca-steps {
    list-style: none;
    margin: 0;
    padding: 0;
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
    gap: 24px;
}
.ca-steps li {
    display: flex;
    gap: 14px;
    align-items: flex-start;
}
.ca-steps li > div {
    display: flex;
    flex-direction: column;
    gap: 6px;
}
.ca-products {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 16px;
}
.ca-product {
    border: 1px solid var(--line);
    border-radius: 18px;
    overflow: hidden;
    display: flex;
    flex-direction: column;
}
.ca-product__img {
    aspect-ratio: 4 / 3;
    position: relative;
    background: var(--mint);
    color: #8fc0b8;
    display: grid;
    place-items: center;
}
.ca-product__img img {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
}
.ca-product__tag {
    position: absolute;
    left: 10px;
    top: 10px;
    background: var(--acc);
    color: #fff;
    font: 700 11.5px/1 var(--font);
    padding: 6px 8px;
    border-radius: 8px;
}
.ca-product__body {
    padding: 14px 16px 16px;
    display: flex;
    flex-direction: column;
    gap: 6px;
    flex: 1;
}
.ca-product__name {
    margin: 0;
    font: 600 15.5px/1.35 var(--font);
}
.ca-product__price {
    margin-top: auto;
    padding-top: 4px;
    font: 700 17px/1 var(--font);
}
.ca-product__price s {
    font-size: 13px;
    font-weight: 500;
    color: var(--muted);
}
.ca-photo {
    margin: 0;
    aspect-ratio: 4 / 3;
    border-radius: 18px;
    overflow: hidden;
    position: relative;
    background: var(--mint);
}
.ca-photo img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.ca-photo figcaption {
    position: absolute;
    left: 12px;
    bottom: 12px;
    font: 500 12.5px/1 var(--font);
    background: #fff;
    padding: 7px 10px;
    border-radius: 99px;
}
.ca-review {
    margin: 0;
    padding: 22px;
    border-radius: 18px;
    background: var(--mint);
    display: flex;
    flex-direction: column;
    gap: 14px;
}
.ca-review blockquote {
    margin: 0;
    font-size: 15.5px;
    line-height: 1.6;
}
.ca-review figcaption {
    margin-top: auto;
}
.ca-review b {
    color: var(--fg);
}
.ca-formcard {
    background: #fff;
    border: 1px solid var(--line);
    border-radius: 20px;
    padding: 24px;
}
.ca-faq {
    border: 1px solid var(--line);
    border-radius: 14px;
    padding: 16px 18px;
}
.ca-faq summary {
    font: 600 16px/1.4 var(--font);
    cursor: pointer;
}
.ca-faq p {
    margin-top: 10px;
    font-size: 15px;
}
.ca-map {
    border-radius: 20px;
    overflow: hidden;
    height: 340px;
    border: 1px solid var(--line);
}
.ca-addr {
    display: flex;
    flex-direction: column;
    gap: 4px;
    font-size: 15.5px;
    line-height: 1.5;
}
.ca-addr b {
    font-weight: 700;
}

/* footer */
.ca-foot {
    background: var(--fg);
    color: #c5d9d5;
    padding: 40px 0 48px;
    font-size: 14px;
}
.ca-foot__in {
    display: flex;
    flex-direction: column;
    gap: 20px;
}
.ca-foot__top {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    gap: 16px 40px;
}
.ca-foot__col {
    display: flex;
    flex-direction: column;
    gap: 4px;
}
.ca-foot__name {
    font: 700 17px/1.2 var(--font);
    color: #fff;
}
.ca-foot__links {
    display: flex;
    flex-wrap: wrap;
    gap: 10px 18px;
    align-items: flex-end;
}
.ca-foot__links a {
    color: #fff;
}
.ca-made {
    text-decoration: none;
    opacity: 0.75;
}
.ca-foot__note {
    padding-top: 16px;
    border-top: 1px solid #1e4a45;
    font-size: 13px;
    color: #a9c4bf;
}

.ca-sticky {
    position: sticky;
    bottom: 0;
    z-index: 10;
    display: grid;
    grid-auto-flow: column;
    grid-auto-columns: minmax(0, 1fr);
    gap: 10px;
    padding: 12px 16px calc(12px + env(safe-area-inset-bottom));
    background: #fff;
    border-top: 1px solid var(--line);
}
.ca-sticky .ca-btn {
    height: 50px;
}

.ca-mob {
    display: none;
}
@media (max-width: 760px) {
    .ca {
        --px: 20px;
        --sec: 64px;
    }
    .ca-desk {
        display: none !important;
    }
    .ca-mob {
        display: block;
    }
    .ca-sticky.ca-mob {
        display: grid;
    }
    .ca-hero {
        padding: 40px 0 56px;
    }
    .ca-hero__grid,
    .ca-two {
        grid-template-columns: minmax(0, 1fr);
        gap: 32px;
    }
    .ca-btn--lg {
        flex: 1 1 auto;
    }
    .ca-card {
        padding: 18px;
    }
    .ca-card.pic {
        grid-template-columns: minmax(0, 1fr);
    }
    .ca-card__img {
        aspect-ratio: 4 / 3;
    }
    .ca-grid3 {
        grid-template-columns: minmax(0, 1fr);
    }
    .ca-svc {
        display: grid;
        grid-template-columns: 40px minmax(0, 1fr);
        gap: 6px 14px;
        padding: 18px;
    }
    .ca-svc > :not(.ca-svc__no) {
        grid-column: 2;
    }
    .ca-svc__no {
        grid-row: span 3;
    }
    .ca-products {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }
    .ca-table__head,
    .ca-table__row {
        padding: 14px 16px;
    }
    .ca-formcard {
        padding: 18px;
    }
    .ca-map {
        height: 240px;
    }
    .ca-foot {
        padding-bottom: 28px;
    }
}
</style>
