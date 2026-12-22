<script setup lang="ts">
// Stay: hotels, homestays, hostels, wedding halls and travels (design canvas t09).
// Warm parchment, forest green and terracotta, Marcellus + Karla. The hero form writes a WhatsApp
// message with the dates and guests (a plain WhatsApp link without JavaScript).
import { prettyPhone, stars, trackTap, useSiteCopy, type PublicSite } from '~/utils/site';
import type { SiteWordKey } from '~/utils/site-words';

const props = defineProps<{ site: PublicSite }>();
const s = computed(() => props.site);

/** Words that depend on the kind of business (site-words.ts): this design only styles them. */
const FROM_TYPE: Record<string, SiteWordKey> = {
    checkAvail: 'cta',
    checkRooms: 'ctaShort',
    roomsTitle: 'productsTitle',
    ratesTitle: 'servicesTitle',
    ratesNote: 'servicesNote',
    atTitle: 'whyTitle',
    stepsTitle: 'stepsTitle',
    reviewsTitle: 'reviewsTitle',
    gettingHere: 'visitTitle',
    navRooms: 'productsNav',
    navRates: 'servicesNav',
    navLocation: 'visitNav',
    gallery: 'photosTitle',
    faqs: 'faqTitle',
};
const t = useSiteCopy(props.site, {
    checkIn: { en: 'Check-in', hi: 'चेक-इन', mr: 'चेक-इन' },
    checkOut: { en: 'Check-out', hi: 'चेक-आउट', mr: 'चेक-आउट' },
    eventDate: { en: 'Date', hi: 'तारीख़', mr: 'तारीख' },
    guests: { en: 'Guests', hi: 'मेहमान', mr: 'पाहुणे' },
    people: { en: 'People', hi: 'लोग', mr: 'लोक' },
    askDates: { en: 'Ask for dates', hi: 'तारीख़ पूछें', mr: 'तारीख विचारा' },
    msgStay: {
        en: 'Hello, I would like to book a stay from {from} to {to} for {n} guests. Is a room available?',
        hi: 'नमस्ते, मुझे {from} से {to} तक {n} लोगों के लिए कमरा चाहिए। क्या कमरा उपलब्ध है?',
        mr: 'नमस्कार, मला {from} ते {to} या काळात {n} जणांसाठी खोली हवी आहे. खोली उपलब्ध आहे का?',
    },
    msgDate: {
        en: 'Hello, I would like to ask about {date} for {n} people. Is it available?',
        hi: 'नमस्ते, मुझे {date} के लिए {n} लोगों की जानकारी चाहिए। क्या उपलब्ध है?',
        mr: 'नमस्कार, मला {date} साठी {n} जणांबद्दल विचारायचं आहे. उपलब्ध आहे का?',
    },
    hallsTitle: { en: 'Halls & lawns', hi: 'हॉल और लॉन', mr: 'हॉल आणि लॉन' },
    toursTitle: { en: 'Tours & trips', hi: 'टूर और यात्राएँ', mr: 'टूर आणि सहली' },
    atVenue: { en: 'What you get', hi: 'क्या-क्या मिलता है', mr: 'काय काय मिळतं' },
    navHalls: { en: 'Halls', hi: 'हॉल', mr: 'हॉल' },
    navTours: { en: 'Tours', hi: 'टूर', mr: 'टूर' },
}, FROM_TYPE);

type Kind = 'stay' | 'hall' | 'travel' | 'other';
// Dates and guests only make sense for stays, halls and trips; any other business gets a plain WhatsApp button.
const kind = computed<Kind>(() => (s.value.type.group !== 'hospitality' ? 'other' : s.value.type.key === 'banquet' ? 'hall' : s.value.type.key === 'travel_agency' ? 'travel' : 'stay'));
const productsTitle = computed(() => t(kind.value === 'hall' ? 'hallsTitle' : kind.value === 'travel' ? 'toursTitle' : 'roomsTitle'));
const productsNav = computed(() => t(kind.value === 'hall' ? 'navHalls' : kind.value === 'travel' ? 'navTours' : 'navRooms'));
const datesKind = computed(() => kind.value === 'hall' || kind.value === 'travel');
const place = computed(() => [s.value.address.area, s.value.address.city].filter(Boolean).join(', '));
const sub = computed(() => [s.value.type.label, s.value.address.city].filter(Boolean).join(' · '));
const phone = computed(() => s.value.contact.phone || s.value.contact.whatsapp);
const hasContact = computed(() => !!(s.value.contact.tel_link || s.value.contact.whatsapp_link));
const hasMap = computed(() => !!(s.value.address.lat && s.value.address.lng));

// Availability: the link carries the visitor's dates as a ready WhatsApp message.
const form = reactive({ from: '', to: '', n: 2 });
const nice = (d: string) => (d ? new Date(d + 'T00:00:00').toLocaleDateString(s.value.locale === 'en' ? 'en-IN' : `${s.value.locale}-IN`, { day: 'numeric', month: 'short' }) : '…');
const waLink = computed(() => {
    const base = s.value.contact.whatsapp_link;
    if (!base) return null;
    if (!form.from || kind.value === 'other') return base;
    const text = kind.value === 'stay' ? t('msgStay', { from: nice(form.from), to: nice(form.to), n: form.n }) : t('msgDate', { date: nice(form.from), n: form.n });
    return `${base}${base.includes('?') ? '&' : '?'}text=${encodeURIComponent(text)}`;
});
const year = new Date().getFullYear();
const tap = (k: 'call' | 'whatsapp' | 'directions') => trackTap(s.value.slug, k);
</script>

<template>
    <div class="stay">
        <header class="st-head">
            <div class="st-wrap st-head__in">
                <a href="#top" class="st-brand">
                    <img v-if="s.logo_url" :src="s.logo_url" alt="" class="st-logo" width="42" height="42" />
                    <span class="st-brand__txt">
                        <span class="st-brand__name">{{ s.name }}</span>
                        <span class="st-brand__sub">{{ sub }}</span>
                    </span>
                </a>
                <nav class="st-nav st-desk" aria-label="Sections">
                    <a v-if="s.products.length" href="#rooms">{{ productsNav }}</a>
                    <a v-if="s.services.length" href="#rates">{{ t('navRates') }}</a>
                    <a href="#visit">{{ t('navLocation') }}</a>
                </nav>
                <a v-if="s.contact.tel_link" :href="s.contact.tel_link" class="st-btn st-btn--line st-desk" @click="tap('call')">+91 {{ prettyPhone(phone) }}</a>
                <details class="st-menu st-mob">
                    <summary :aria-label="t('openMenu')">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"></path></svg>
                    </summary>
                    <nav class="st-menu__list">
                        <a v-if="s.products.length" href="#rooms">{{ productsNav }}</a>
                        <a v-if="s.services.length" href="#rates">{{ t('navRates') }}</a>
                        <a href="#enquire">{{ t('enquireTitle') }}</a>
                        <a href="#visit">{{ t('navLocation') }}</a>
                    </nav>
                </details>
            </div>
        </header>

        <section id="top" class="st-hero">
            <div class="st-wrap st-hero__grid" :class="{ solo: !s.cover_url && kind === 'other' }">
                <div v-if="s.cover_url || kind !== 'other'" class="st-hero__media">
                    <img v-if="s.cover_url" :src="s.cover_url" :alt="s.name" fetchpriority="high" />
                    <svg v-else-if="s.type.group === 'hospitality'" class="st-hero__art" viewBox="0 0 600 600" preserveAspectRatio="xMidYMax slice" aria-hidden="true">
                        <defs>
                            <linearGradient id="st-sky" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0" style="stop-color: var(--sand-light)"></stop>
                                <stop offset="0.55" style="stop-color: var(--sand)"></stop>
                                <stop offset="1" style="stop-color: var(--terra)"></stop>
                            </linearGradient>
                        </defs>
                        <rect width="600" height="600" fill="url(#st-sky)"></rect>
                        <circle cx="420" cy="300" r="46" opacity="0.85" style="fill: var(--bg)"></circle>
                        <path d="M0 360 C80 300 140 330 210 290 S340 240 420 300 S540 320 600 280 V600 H0Z" style="fill: var(--sage)"></path>
                        <path d="M0 420 C90 380 170 410 250 370 S400 340 470 390 S560 400 600 380 V600 H0Z" style="fill: var(--green-mid)"></path>
                        <path d="M0 490 C120 450 220 480 320 450 S500 440 600 470 V600 H0Z" style="fill: var(--green)"></path>
                    </svg>
                    <span v-if="s.open_now" class="st-hero__badge" :class="{ closed: !s.open_now.open }"><i></i>{{ s.open_now.label }}</span>
                </div>
                <div class="st-hero__copy">
                    <span v-if="s.offer" class="st-offer"><a v-if="s.offer.url" :href="s.offer.url" style="color: inherit; text-decoration: underline; text-underline-offset: 3px"><b>{{ s.offer.title }}</b></a><b v-else>{{ s.offer.title }}</b><template v-if="s.offer.detail"> · {{ s.offer.detail }}</template><template v-if="s.offer.ends_on"> · {{ t('offerTill', { date: s.offer.ends_on }) }}</template></span>
                    <h1 class="st-h1">
                        <template v-if="s.tagline"><span class="st-vh">{{ s.name }}: </span>{{ s.tagline }}</template>
                        <template v-else>{{ s.name }}</template>
                    </h1>
                    <p v-if="s.about" class="st-lead">{{ s.about }}</p>
                    <a v-if="s.contact.whatsapp_link && kind === 'other'" :href="s.contact.whatsapp_link" class="st-btn st-btn--green st-self" @click="tap('whatsapp')">{{ t('checkAvail') }}</a>
                    <form v-else-if="s.contact.whatsapp_link" class="st-avail" :class="{ two: kind !== 'stay' }" @submit.prevent>
                        <label>
                            <span>{{ kind === 'stay' ? t('checkIn') : t('eventDate') }}</span>
                            <input v-model="form.from" type="date" />
                        </label>
                        <label v-if="kind === 'stay'">
                            <span>{{ t('checkOut') }}</span>
                            <input v-model="form.to" type="date" :min="form.from || undefined" />
                        </label>
                        <label>
                            <span>{{ kind === 'stay' ? t('guests') : t('people') }}</span>
                            <input v-model.number="form.n" type="number" min="1" max="999" inputmode="numeric" />
                        </label>
                        <a :href="waLink!" class="st-btn st-btn--green st-avail__go" @click="tap('whatsapp')">{{ t('checkAvail') }}</a>
                    </form>
                    <a v-else-if="s.contact.tel_link" :href="s.contact.tel_link" class="st-btn st-btn--green st-self" @click="tap('call')">{{ t('callNumber', { phone: prettyPhone(phone) }) }}</a>
                    <p v-if="s.brands.length" class="st-facts">
                        <template v-for="(b, i) in s.brands" :key="b"><span v-if="i" aria-hidden="true"> · </span>{{ b }}</template>
                    </p>
                </div>
            </div>
        </section>

        <section v-if="s.products.length" id="rooms" class="st-sec st-sec--white">
            <div class="st-wrap st-stack">
                <h2 class="st-h2">{{ productsTitle }}</h2>
                <div class="st-rooms">
                    <article v-for="(p, i) in s.products" :key="p.id" class="st-room">
                        <div class="st-room__img">
                            <img v-if="p.image_url" :src="p.image_url" :alt="p.name" loading="lazy" />
                            <span v-else class="st-room__ph" :class="'c' + (i % 3)" aria-hidden="true">
                                <b v-if="kind === 'other'" class="st-room__ini">{{ p.name.trim().charAt(0) }}</b>
                                <svg v-else width="56" height="56" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"><path d="M3 18v-6.5A1.5 1.5 0 0 1 4.5 10h15a1.5 1.5 0 0 1 1.5 1.5V18M3 15h18M3 18v2M21 18v2M5 10V6.5A1.5 1.5 0 0 1 6.5 5h11A1.5 1.5 0 0 1 19 6.5V10"></path><path d="M7.5 10V8.5h3.5V10M13 10V8.5h3.5V10"></path></svg>
                            </span>
                            <span v-if="p.offer" class="st-room__tag">{{ p.offer }}</span>
                        </div>
                        <div class="st-room__head">
                            <h3 class="st-h3">{{ p.name }}</h3>
                            <span v-if="p.price" class="st-room__price">{{ p.price }} <s v-if="p.mrp">{{ p.mrp }}</s></span>
                        </div>
                        <p v-if="p.description" class="st-body">{{ p.description }}</p>
                        <div v-if="p.category" class="st-chips"><span class="st-chip">{{ p.category }}</span></div>
                    </article>
                </div>
            </div>
        </section>

        <section v-if="s.services.length" id="rates" class="st-sec" :class="{ 'st-sec--white': !s.products.length }">
            <div class="st-wrap st-stack">
                <div class="st-row">
                    <h2 class="st-h2">{{ s.products.length ? t('ratesTitle') : productsTitle }}</h2>
                    <span v-if="s.services.some((x) => x.price)" class="st-muted">{{ t('ratesNote') }}</span>
                </div>
                <div class="st-rates">
                    <div v-for="r in s.services" :key="r.name" class="st-rate">
                        <div class="st-rate__head">
                            <h3 class="st-h3">{{ r.name }}</h3>
                            <span v-if="r.price" class="st-room__price">{{ r.price }}</span>
                        </div>
                        <p v-if="r.detail" class="st-body">{{ r.detail }}</p>
                    </div>
                </div>
            </div>
        </section>

        <section v-if="s.highlights.length || s.steps.length" class="st-sec" :class="{ 'st-sec--white': s.services.length && !s.products.length }">
            <div class="st-wrap st-two" :class="{ solo: !(s.highlights.length && s.steps.length) }">
                <div v-if="s.highlights.length" class="st-stack st-stack--tight">
                    <h2 class="st-h2">{{ datesKind ? t('atVenue') : t('atTitle') }}</h2>
                    <div class="st-facil" :class="{ text: s.highlights.some((h) => h.text) }">
                        <div v-for="h in s.highlights" :key="h.title" class="st-facil__item">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="stroke: var(--terra)"><path d="M5 12.5l4.5 4.5L19 7.5"></path></svg>
                            <span class="st-facil__txt">
                                <b>{{ h.title }}</b>
                                <span v-if="h.text" class="st-muted">{{ h.text }}</span>
                            </span>
                        </div>
                    </div>
                </div>
                <div v-if="s.steps.length" class="st-stack st-stack--tight">
                    <h2 class="st-h2">{{ t('stepsTitle') }}</h2>
                    <dl class="st-dl">
                        <div v-for="(st, i) in s.steps" :key="i">
                            <dt><span class="st-dl__no">{{ i + 1 }}.</span> {{ st.title }}</dt>
                            <dd>{{ st.text }}</dd>
                        </div>
                    </dl>
                </div>
            </div>
        </section>

        <section v-if="s.gallery.length >= 3" class="st-sec st-sec--flushtop">
            <div class="st-wrap st-stack">
                <h2 class="st-h2">{{ t('gallery') }}</h2>
                <div class="st-gallery">
                    <figure v-for="(g, i) in s.gallery" :key="i" :class="{ wide: i === 0 }">
                        <img :src="g.url" :alt="g.caption || s.name" loading="lazy" />
                        <figcaption v-if="g.caption">{{ g.caption }}</figcaption>
                    </figure>
                </div>
            </div>
        </section>

        <section v-if="s.reviews.length" class="st-sec st-sec--green">
            <div class="st-wrap st-stack">
                <div class="st-row">
                    <h2 class="st-h2">{{ t('reviewsTitle') }}</h2>
                    <span v-if="s.rating" class="st-ongreen">{{ t('reviewsOn', { value: s.rating.value, source: s.rating.source, count: s.rating.count }) }}</span>
                </div>
                <div class="st-reviews">
                    <figure v-for="(r, i) in s.reviews" :key="i" class="st-review">
                        <div class="st-stars" role="img" :aria-label="`${r.rating}/5`">
                            <svg v-for="(on, k) in stars(r.rating)" :key="k" width="14" height="14" viewBox="0 0 24 24" :class="{ on }" aria-hidden="true"><path fill="currentColor" d="M12 3.5l2.6 5.4 5.9.8-4.3 4.1 1 5.8L12 16.9 6.8 19.6l1-5.8L3.5 9.7l5.9-.8z"></path></svg>
                        </div>
                        <blockquote>“{{ r.text }}”</blockquote>
                        <figcaption>{{ r.name }} · {{ r.when }} · {{ r.source }}</figcaption>
                    </figure>
                </div>
            </div>
        </section>

        <section id="enquire" class="st-sec">
            <div class="st-wrap st-two">
                <div class="st-stack st-stack--tight">
                    <h2 class="st-h2">{{ t('enquireTitle') }}</h2>
                    <p class="st-body">{{ t('enquireText') }}</p>
                </div>
                <div class="st-enq">
                    <SiteEnquiry :site="s" :t="t" />
                </div>
            </div>
        </section>

        <section v-if="s.faqs.length" class="st-sec st-sec--flushtop">
            <div class="st-wrap st-two">
                <h2 class="st-h2">{{ t('faqs') }}</h2>
                <div>
                    <details v-for="(f, i) in s.faqs" :key="i" class="st-faq" :open="i === 0">
                        <summary>{{ f.q }}</summary>
                        <p class="st-body">{{ f.a }}</p>
                    </details>
                </div>
            </div>
        </section>

        <section id="visit" class="st-sec st-sec--flushtop">
            <div class="st-wrap">
                <div class="st-visit" :class="{ solo: !hasMap }">
                    <div v-if="hasMap" class="st-map">
                        <SiteMap :lat="s.address.lat!" :lng="s.address.lng!" :label="`${s.name}, ${place}`" />
                    </div>
                    <div class="st-visit__info">
                        <h2 class="st-h2 st-h2--sm">{{ t('gettingHere') }}</h2>
                        <span v-if="s.address.line" class="st-addr">
                            <b>{{ s.address.line }}</b>
                            <span v-if="s.address.landmark" class="st-muted">{{ t('landmark') }}: {{ s.address.landmark }}</span>
                        </span>
                        <div v-if="s.hours.length">
                            <div v-for="h in s.hours" :key="h.days" class="st-hours__row">
                                <span class="st-muted">{{ h.days }}</span><span>{{ h.time }}</span>
                            </div>
                        </div>
                        <a v-if="s.address.directions_url" :href="s.address.directions_url" class="st-btn st-btn--green st-self" target="_blank" rel="noopener" @click="tap('directions')">{{ t('directions') }}</a>
                    </div>
                </div>
            </div>
        </section>

        <footer class="st-foot">
            <div class="st-wrap st-foot__in">
                <span><b>{{ s.name }}</b><template v-if="s.address.line"> · {{ s.address.line }}</template><template v-if="phone"> · +91 {{ prettyPhone(phone) }}</template></span>
                <span class="st-foot__links">
                    <a v-if="s.socials.instagram" :href="s.socials.instagram" rel="noopener" target="_blank">Instagram</a>
                    <a v-if="s.socials.facebook" :href="s.socials.facebook" rel="noopener" target="_blank">Facebook</a>
                    <a v-if="s.socials.youtube" :href="s.socials.youtube" rel="noopener" target="_blank">YouTube</a>
                    <a v-if="s.feedback_url" :href="s.feedback_url">{{ t('rateUs') }}</a>
                    <span>{{ t('allRights', { year, name: s.name }) }}</span>
                    <a href="/" class="st-made">{{ t('madeWith') }}</a>
                </span>
            </div>
        </footer>

        <div v-if="hasContact" class="st-sticky st-mob">
            <a v-if="s.contact.tel_link" :href="s.contact.tel_link" class="st-btn st-btn--line" @click="tap('call')">{{ t('call') }}</a>
            <a v-if="s.contact.whatsapp_link" :href="waLink!" class="st-btn st-btn--green" @click="tap('whatsapp')">{{ datesKind ? t('askDates') : t('checkRooms') }}</a>
        </div>
    </div>
</template>

<style scoped>
.stay {
    --bg: #f3ede2;
    --white: #ffffff;
    --field: #fbf8f3;
    --green: #1f3a2e;
    --ink: #1f2a24;
    --ink2: #3e4a43;
    --muted: #5e6b63;
    --line: #ddd3c2;
    --terra: #b5643c;
    --green-hover: #2a4c3d;
    --sage: #8ea597;
    --on-green: #c9d3c8;
    --room-ph: #e8dcc6;
    --sage-pale: #d8e0d4;
    --terra-pale: #ecd8c8;
    --terra-ink: #8a4526;
    --green-line: #3d5a4c;
    --terra-light: #e0a179;
    --green-mid: #46634f;
    --sand: #cfb995;
    --sand-light: #e9dcc4;
    --px: 56px;
    --sec: 96px;
    --gap: 64px;
    --serif: Marcellus, 'Noto Sans Devanagari', Georgia, serif;
    --sans: Karla, 'Noto Sans Devanagari', system-ui, sans-serif;
    background: var(--bg);
    color: var(--ink);
    font: 400 16px/1.6 var(--sans);
    min-height: 100vh;
    -webkit-font-smoothing: antialiased;
    --se-bg: var(--field);
    --se-fg: var(--ink);
    --se-muted: var(--muted);
    --se-line: var(--line);
    --se-acc: var(--green);
    --se-acc-fg: var(--bg);
    --se-radius: 4px;
}
.stay a {
    color: inherit;
}
.stay p {
    margin: 0;
}
.st-wrap {
    max-width: 1280px;
    margin: 0 auto;
    padding: 0 var(--px);
    box-sizing: border-box;
}
.st-vh {
    position: absolute;
    width: 1px;
    height: 1px;
    overflow: hidden;
    clip: rect(0 0 0 0);
    white-space: nowrap;
}
.st-muted {
    color: var(--muted);
}
.st-body {
    font-size: 15.5px;
    line-height: 1.6;
    color: var(--ink2);
}
.st-stack {
    display: flex;
    flex-direction: column;
    gap: 32px;
}
.st-stack--tight {
    gap: 20px;
}
.st-row {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: flex-end;
    gap: 12px 24px;
}
.st-h1 {
    margin: 0;
    font: 400 clamp(40px, 4.6vw, 64px) / 1.06 var(--serif);
    color: var(--green);
    text-wrap: balance;
    overflow-wrap: break-word;
}
.st-h2 {
    margin: 0;
    font: 400 clamp(32px, 3.4vw, 46px) / 1.08 var(--serif);
    color: var(--green);
}
.st-h2--sm {
    font-size: 32px;
}
.st-h3 {
    margin: 0;
    font: 400 24px/1.15 var(--serif);
    color: var(--green);
}
.st-self {
    align-self: flex-start;
}

/* header */
.st-head {
    background: var(--bg);
    border-bottom: 1px solid var(--line);
    position: sticky;
    top: 0;
    z-index: 10;
}
.st-head__in {
    display: flex;
    align-items: center;
    gap: 28px;
    padding-top: 16px;
    padding-bottom: 16px;
}
.st-brand {
    display: flex;
    align-items: center;
    gap: 12px;
    text-decoration: none;
    min-width: 0;
    color: var(--green) !important;
}
.st-logo {
    width: 42px;
    height: 42px;
    border-radius: 4px;
    object-fit: cover;
    flex-shrink: 0;
}
.st-brand__txt {
    display: flex;
    flex-direction: column;
    gap: 5px;
    min-width: 0;
}
.st-brand__name {
    font: 400 24px/1.05 var(--serif);
    letter-spacing: 0.02em;
}
.st-brand__sub {
    font: 600 11px/1.3 var(--sans);
    letter-spacing: 0.18em;
    text-transform: uppercase;
    color: var(--muted);
}
.st-nav {
    display: flex;
    gap: 26px;
    margin-left: auto;
    font: 500 15px/1 var(--sans);
}
.st-nav a {
    text-decoration: none;
}
.st-nav a:hover {
    color: var(--terra);
}
.st-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 48px;
    padding: 0 20px;
    border-radius: 4px;
    text-decoration: none;
    font: 600 15px/1.15 var(--sans);
    text-align: center;
    box-sizing: border-box;
}
.st-btn--green {
    background: var(--green);
    color: var(--bg) !important;
}
.st-btn--green:hover {
    background: var(--green-hover);
}
.st-btn--line {
    border: 1px solid var(--green);
    color: var(--green) !important;
}
.st-btn--line:hover {
    background: rgba(31, 58, 46, 0.06);
}
.st-menu {
    margin-left: auto;
    position: relative;
}
.st-menu summary {
    list-style: none;
    width: 44px;
    height: 44px;
    border-radius: 4px;
    border: 1px solid var(--line);
    display: grid;
    place-items: center;
    cursor: pointer;
}
.st-menu summary::-webkit-details-marker {
    display: none;
}
.st-menu__list {
    position: absolute;
    right: 0;
    top: 52px;
    background: var(--white);
    border: 1px solid var(--line);
    border-radius: 6px;
    padding: 6px;
    display: flex;
    flex-direction: column;
    min-width: 210px;
    box-shadow: 0 14px 36px rgba(31, 42, 36, 0.12);
}
.st-menu__list a {
    padding: 13px 14px;
    border-radius: 4px;
    text-decoration: none;
}
.st-menu__list a:hover {
    background: var(--bg);
}

/* hero */
.st-hero {
    padding: 48px 0 96px;
}
.st-hero__grid.solo {
    grid-template-columns: minmax(0, 1fr);
}
.st-room__ini {
    font-size: 44px;
    font-weight: 500;
    line-height: 1;
}
.st-hero__grid {
    display: grid;
    grid-template-columns: minmax(0, 1.35fr) minmax(0, 1fr);
    gap: var(--gap);
    align-items: stretch;
}
.st-hero__media {
    position: relative;
    min-height: 600px;
    border-radius: 6px;
    overflow: hidden;
    background: var(--sage);
}
.st-hero__media img,
.st-hero__art {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.st-hero__badge {
    position: absolute;
    left: 16px;
    bottom: 16px;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font: 600 13px/1.2 var(--sans);
    background: var(--bg);
    color: var(--ink);
    padding: 8px 12px;
    border-radius: 3px;
}
.st-hero__badge i {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #3f8f5f;
}
.st-hero__badge.closed i {
    background: var(--terra);
}
.st-hero__copy {
    display: flex;
    flex-direction: column;
    gap: 22px;
    justify-content: center;
}
.st-offer {
    align-self: flex-start;
    font-size: 14.5px;
    line-height: 1.4;
    color: var(--terra);
    border-left: 2px solid var(--terra);
    padding-left: 12px;
}
.st-offer b {
    font-weight: 700;
}
.st-lead {
    font-size: 17px;
    line-height: 1.65;
    color: var(--ink2);
}
.st-avail {
    background: var(--white);
    border: 1px solid var(--line);
    border-radius: 6px;
    padding: 18px;
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 12px;
}
.st-avail.two {
    grid-template-columns: minmax(0, 1.4fr) minmax(0, 1fr);
}
.st-avail label {
    display: flex;
    flex-direction: column;
    gap: 6px;
    font: 600 12px/1.2 var(--sans);
    letter-spacing: 0.08em;
    text-transform: uppercase;
    color: var(--muted);
    min-width: 0;
}
.st-avail input {
    height: 46px;
    border: 1px solid var(--line);
    border-radius: 4px;
    padding: 0 8px;
    font: 500 14px var(--sans);
    letter-spacing: 0;
    text-transform: none;
    color: var(--ink);
    background: var(--field);
    width: 100%;
    box-sizing: border-box;
    min-width: 0;
}
.st-avail input:focus {
    outline: 2px solid var(--green);
    outline-offset: -1px;
}
.st-avail__go {
    grid-column: 1 / -1;
    height: 50px;
    font-size: 15.5px;
}
.st-facts {
    font: 500 14px/1.5 var(--sans);
    color: var(--muted);
}

/* sections */
.st-sec {
    padding: var(--sec) 0;
}
.st-sec--white {
    background: var(--white);
}
.st-sec--green {
    background: var(--green);
    color: var(--bg);
}
.st-sec--green .st-h2 {
    color: var(--bg);
}
.st-sec--flushtop {
    padding-top: 0;
}
.st-sec--white + .st-sec--flushtop,
.st-sec--green + .st-sec--flushtop {
    padding-top: var(--sec);
}
.st-ongreen {
    color: var(--on-green);
    font: 500 14.5px/1.3 var(--sans);
}
.st-rooms {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 32px 24px;
}
.st-room {
    display: flex;
    flex-direction: column;
    gap: 12px;
}
.st-room__img {
    aspect-ratio: 4 / 3;
    border-radius: 6px;
    overflow: hidden;
    position: relative;
    margin-bottom: 2px;
}
.st-room__img img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.st-room__ph {
    position: absolute;
    inset: 0;
    display: grid;
    place-items: center;
    color: var(--green);
    background: var(--room-ph);
}
.st-room__ph.c1 {
    background: var(--sage-pale);
}
.st-room__ph.c2 {
    background: var(--terra-pale);
    color: var(--terra-ink);
}
.st-room__tag {
    position: absolute;
    left: 12px;
    top: 12px;
    background: var(--bg);
    color: var(--terra);
    font: 700 12.5px/1.2 var(--sans);
    padding: 6px 9px;
    border-radius: 3px;
}
.st-room__head,
.st-rate__head {
    display: flex;
    justify-content: space-between;
    align-items: baseline;
    gap: 12px;
}
.st-room__price {
    font: 700 18px/1.2 var(--sans);
    white-space: nowrap;
}
.st-room__price s {
    font-size: 14px;
    font-weight: 400;
    color: var(--muted);
}
.st-chips {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
}
.st-chip {
    font: 500 13px/1 var(--sans);
    padding: 7px 10px;
    border: 1px solid var(--line);
    border-radius: 3px;
    color: var(--ink2);
}
.st-rates {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
    gap: 0 40px;
    border-top: 1px solid var(--line);
}
.st-rate {
    padding: 20px 0;
    border-bottom: 1px solid var(--line);
    display: flex;
    flex-direction: column;
    gap: 8px;
}
.st-rate .st-h3 {
    font-size: 22px;
}
.st-two {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: var(--gap);
}
.st-two.solo {
    grid-template-columns: minmax(0, 1fr);
}
.st-facil {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0 24px;
}
.st-two.solo .st-facil {
    grid-template-columns: repeat(4, minmax(0, 1fr));
}
.st-facil.text,
.st-two.solo .st-facil.text {
    grid-template-columns: repeat(2, minmax(0, 1fr));
}
.st-facil__item {
    display: flex;
    gap: 10px;
    align-items: baseline;
    padding: 13px 0;
    border-bottom: 1px solid var(--line);
}
.st-facil__item svg {
    flex: none;
    transform: translateY(2px);
}
.st-facil__txt {
    display: flex;
    flex-direction: column;
    gap: 2px;
}
.st-facil__txt b {
    font: 500 15.5px/1.3 var(--sans);
}
.st-facil__txt .st-muted {
    font-size: 14px;
    line-height: 1.45;
}
.st-dl {
    margin: 0;
    display: flex;
    flex-direction: column;
}
.st-dl > div {
    display: grid;
    grid-template-columns: 180px minmax(0, 1fr);
    gap: 16px;
    padding: 13px 0;
    border-bottom: 1px solid var(--line);
}
.st-dl dt {
    font: 600 14.5px/1.4 var(--sans);
}
.st-dl__no {
    color: var(--terra);
}
.st-dl dd {
    margin: 0;
    font-size: 15px;
    line-height: 1.5;
    color: var(--ink2);
}
.st-gallery {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    grid-auto-rows: 260px;
    gap: 10px;
}
.st-gallery figure {
    margin: 0;
    position: relative;
    border-radius: 6px;
    overflow: hidden;
}
.st-gallery figure.wide {
    grid-column: span 2;
}
.st-gallery img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.st-gallery figcaption {
    position: absolute;
    left: 10px;
    bottom: 10px;
    font: 500 12px/1.2 var(--sans);
    background: var(--bg);
    padding: 6px 9px;
    border-radius: 3px;
}
.st-reviews {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 28px;
}
.st-review {
    margin: 0;
    display: flex;
    flex-direction: column;
    gap: 14px;
    padding-top: 18px;
    border-top: 1px solid var(--green-line);
}
.st-review blockquote {
    margin: 0;
    font: 400 19px/1.5 var(--serif);
}
.st-review figcaption {
    margin-top: auto;
    font: 500 14px/1.3 var(--sans);
    color: var(--on-green);
}
.st-stars {
    display: flex;
    gap: 3px;
    color: var(--green-line);
}
.st-stars .on {
    color: var(--terra-light);
}
.st-enq {
    background: var(--white);
    border: 1px solid var(--line);
    border-radius: 6px;
    padding: 24px;
}
.st-faq {
    border-bottom: 1px solid var(--line);
    padding: 15px 0;
}
.st-faq:first-child {
    border-top: 1px solid var(--line);
}
.st-faq summary {
    font: 600 16px/1.4 var(--sans);
    cursor: pointer;
}
.st-faq p {
    margin-top: 8px;
}
.st-visit {
    display: grid;
    grid-template-columns: minmax(0, 1.4fr) minmax(0, 1fr);
    background: var(--white);
    border: 1px solid var(--line);
    border-radius: 6px;
    overflow: hidden;
}
.st-visit.solo {
    grid-template-columns: minmax(0, 1fr);
}
.st-map {
    min-height: 420px;
    background: #e8e0d0;
}
.st-visit__info {
    padding: 40px;
    display: flex;
    flex-direction: column;
    gap: 16px;
}
.st-addr {
    display: flex;
    flex-direction: column;
    gap: 2px;
    font-size: 15.5px;
    line-height: 1.55;
}
.st-addr b {
    font-weight: 600;
}
.st-hours__row {
    display: flex;
    justify-content: space-between;
    gap: 16px;
    padding: 10px 0;
    border-bottom: 1px solid var(--line);
    font-size: 15px;
}

/* footer */
.st-foot {
    border-top: 1px solid var(--line);
    padding: 36px 0 44px;
    font-size: 14px;
    line-height: 1.6;
    color: var(--ink2);
}
.st-foot__in {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    gap: 12px 32px;
}
.st-foot b {
    color: var(--green);
}
.st-foot__links {
    display: flex;
    flex-wrap: wrap;
    gap: 6px 18px;
}
.st-foot__links a {
    color: var(--green);
}
.st-foot .st-made {
    color: var(--muted);
    text-decoration: none;
}

.st-sticky {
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
.st-sticky .st-btn {
    min-height: 50px;
}

.st-mob {
    display: none;
}
/* Tablets: the section links move into the menu, so the name and the main button keep their room. */
@media (max-width: 1023px) {
    .stay {
        --px: 32px;
    }
    .st-nav.st-desk {
        display: none !important;
    }
    .st-menu.st-mob {
        display: block;
    }
    .st-rooms {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}
@media (max-width: 760px) {
    .st-btn {
        white-space: normal;
        text-align: center;
        line-height: 1.2;
    }
    .stay {
        --px: 20px;
        --sec: 64px;
        --gap: 28px;
    }
    .st-desk {
        display: none !important;
    }
    .st-mob {
        display: block;
    }
    .st-sticky.st-mob {
        display: grid;
    }
    .st-brand__name {
        font-size: 21px;
    }
    .st-hero {
        padding: 20px 0 56px;
    }
    .st-hero__grid,
    .st-two,
    .st-visit {
        grid-template-columns: minmax(0, 1fr);
    }
    .st-hero__media {
        min-height: 300px;
    }
    .st-h1 {
        font-size: 38px;
    }
    .st-h2 {
        font-size: 32px;
    }
    .st-h2--sm {
        font-size: 28px;
    }
    .st-avail {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        padding: 14px;
    }
    .st-avail.two {
        grid-template-columns: minmax(0, 1.4fr) minmax(0, 1fr);
    }
    .st-avail label:nth-child(3) {
        grid-column: 1 / -1;
    }
    .st-avail.two label:nth-child(3) {
        grid-column: auto;
    }
    .st-rooms,
    .st-reviews {
        grid-template-columns: minmax(0, 1fr);
    }
    .st-rates {
        grid-template-columns: minmax(0, 1fr);
    }
    .st-facil,
    .st-two.solo .st-facil {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 0 14px;
    }
    .st-facil.text,
    .st-two.solo .st-facil.text {
        grid-template-columns: minmax(0, 1fr);
    }
    .st-dl > div {
        grid-template-columns: minmax(0, 1fr);
        gap: 4px;
    }
    .st-gallery {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        grid-auto-rows: 150px;
    }
    .st-enq {
        padding: 18px;
    }
    .st-map {
        min-height: 260px;
    }
    .st-visit__info {
        padding: 24px 20px;
    }
    .st-foot {
        padding-bottom: 28px;
    }
}
</style>
