<script setup lang="ts">
// Stay: hotels, trips, homes. A wide view first, as from a window seat, and the dates to ask for right on it.
import { prettyPhone, stars, trackTap, useSiteCopy, type PublicSite } from '~/utils/site';
import type { SiteWordKey } from '~/utils/site-words';

const props = defineProps<{ site: PublicSite }>();
const s = computed(() => props.site);
const show = useSiteShow(() => props.site);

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
    <div class="stay" :style="show.vars" :lang="s.locale">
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
            <div class="st-wrap st-hero__top">
                <h1 class="st-h1"><span class="sk-vh">{{ s.name }}: </span>{{ show.hero.big }}</h1>
                <div class="st-hero__say">
                    <p class="st-lead">{{ show.hero.small }}</p>
                    <SiteFacts :site="s" :t="t" class="st-facts" />
                    <div v-if="kind === 'other'" class="st-cta">
                        <a v-if="s.contact.whatsapp_link" :href="s.contact.whatsapp_link" class="st-btn st-btn--green" @click="tap('whatsapp')"><svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4a8 8 0 0 0-6.9 12L4 20l4.1-1.1A8 8 0 1 0 12 4Z"></path></svg>{{ t('checkAvail') }}</a>
                        <a v-else-if="s.contact.tel_link" :href="s.contact.tel_link" class="st-btn st-btn--green" @click="tap('call')">{{ t('callNumber', { phone: prettyPhone(phone) }) }}</a>
                    </div>
                </div>
            </div>
            <div class="st-view" :class="{ room: kind === 'other', ask: kind !== 'other' && s.contact.whatsapp_link }">
                <SiteStage :view="show.stage" :name="s.name" class="st-stage" />
                <form v-if="s.contact.whatsapp_link && kind !== 'other'" class="st-avail" :class="{ two: kind !== 'stay' }" @submit.prevent>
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
            </div>
        </section>

        <div v-if="s.offer" class="st-wrap st-offer">
            <SiteOffer :site="s" :t="t" />
        </div>

        <section v-if="s.products.length" id="rooms" class="st-sec st-sec--white">
            <div class="st-wrap st-stack">
                <h2 class="st-h2">{{ productsTitle }}</h2>
                <div class="st-rooms">
                    <article v-for="(p, i) in s.products" :key="p.id" class="st-room">
                        <div class="st-room__img">
                            <SiteArt :photo="p.image_url" :art="show.products[i]!" :name="p.name" />
                            <span v-if="p.offer" class="st-room__tag">{{ p.offer }}</span>
                        </div>
                        <h3 class="st-room__name">{{ p.name }}</h3>
                        <span v-if="p.price" class="st-room__price">{{ p.price }} <s v-if="p.mrp">{{ p.mrp }}</s></span>
                        <p v-if="p.description" class="st-room__txt">{{ p.description }}</p>
                    </article>
                </div>
            </div>
        </section>

        <section v-if="s.services.length" id="rates" class="st-sec" :class="{ 'st-sec--white': !s.products.length }">
            <div class="st-wrap st-stack">
                <h2 class="st-h2">{{ s.products.length ? t('ratesTitle') : productsTitle }}</h2>
                <SiteServices :items="s.services" :arts="show.services" />
                <p v-if="s.services.some((x) => x.price)" class="st-note">{{ t('ratesNote') }}</p>
            </div>
        </section>

        <section v-if="s.reviews.length" class="st-sec st-sec--green">
            <div class="st-wrap st-stack">
                <div class="st-row">
                    <h2 class="st-h2">{{ t('reviewsTitle') }}</h2>
                    <span v-if="s.rating" class="st-ongreen">{{ t('reviewsOn', { value: s.rating.value, source: s.rating.source, count: s.rating.count }) }}</span>
                </div>
                <div class="st-reviews sk-rail">
                    <figure v-for="(r, i) in s.reviews" :key="i" class="st-review">
                        <div class="st-stars" role="img" :aria-label="`${r.rating}/5`">
                            <svg v-for="(on, k) in stars(r.rating)" :key="k" width="14" height="14" viewBox="0 0 24 24" :class="{ on }" aria-hidden="true"><path fill="currentColor" d="M12 3.5l2.6 5.4 5.9.8-4.3 4.1 1 5.8L12 16.9 6.8 19.6l1-5.8L3.5 9.7l5.9-.8z"></path></svg>
                        </div>
                        <blockquote>{{ r.text }}</blockquote>
                        <figcaption>{{ r.name }} · {{ r.when }} · {{ r.source }}</figcaption>
                    </figure>
                </div>
            </div>
        </section>

        <section v-if="s.highlights.length || s.about" id="about" class="st-sec st-sec--white">
            <div class="st-wrap st-about" :class="{ solo: !s.highlights.length }">
                <div class="st-about__copy">
                    <h2 class="st-h2">{{ s.highlights.length ? datesKind ? t('atVenue') : t('atTitle') : t('aboutTitle') }}</h2>
                    <p v-if="s.about">{{ s.about }}</p>
                    <p v-if="s.brands.length" class="st-tags"><span v-for="b in s.brands" :key="b">{{ b }}</span></p>
                </div>
                <SiteTicks v-if="s.highlights.length" :items="s.highlights" />
            </div>
        </section>

        <section v-if="s.gallery.length >= 3" class="st-sec">
            <div class="st-wrap st-stack">
                <h2 class="st-h2">{{ t('gallery') }}</h2>
                <div class="st-gallery sk-rail">
                    <figure v-for="(g, i) in s.gallery" :key="i" :class="{ wide: i === 0 }">
                        <img :src="g.url" :alt="g.caption || s.name" loading="lazy" />
                        <figcaption v-if="g.caption">{{ g.caption }}</figcaption>
                    </figure>
                </div>
            </div>
        </section>

        <section v-if="s.steps.length" class="st-sec">
            <div class="st-wrap st-stack">
                <h2 class="st-h2">{{ t('stepsTitle') }}</h2>
                <ol class="st-steps sk-rail">
                    <li v-for="(st, i) in s.steps" :key="i">
                        <span class="st-steps__no">{{ i + 1 }}</span>
                        <h3 class="st-h3">{{ st.title }}</h3>
                        <p class="st-body">{{ st.text }}</p>
                    </li>
                </ol>
            </div>
        </section>

        <section id="enquire" class="st-sec st-sec--flushtop">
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
                    <details v-for="(f, i) in s.faqs" :key="i" class="st-faq">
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
    --sec: 84px;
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
    /* shared parts (SiteOffer, SiteServices, SiteTicks) */
    --sk-head: var(--serif);
    --sk-price: var(--terra-ink);
    --sv-radius: 8px;
    --sv-radius-s: 8px;
    --so-bg: var(--green);
    --so-fg: var(--bg);
    --so-tag: var(--bg);
    --so-tag-fg: var(--green);
    --so-radius: 8px;
    --st-mark: var(--green);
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
    font: 400 clamp(46px, 6.6vw, 98px) / 1 var(--serif);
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
    gap: 9px;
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

/* hero: a wide view under the words; sky and ground for a stay or a trip, wall and floor for a home */
.st-hero {
    padding: 52px 0 0;
}
.st-hero__top {
    display: grid;
    grid-template-columns: minmax(0, 1.5fr) minmax(0, 1fr);
    gap: 28px 64px;
    align-items: end;
    padding-bottom: 44px;
}
.st-hero__say {
    display: flex;
    flex-direction: column;
    gap: 18px;
    padding-bottom: 8px;
}
.st-lead {
    font: 500 19px/1.45 var(--sans);
    color: var(--ink2);
}
.st-facts {
    --sf-star: var(--terra);
}
.st-cta {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
}
.st-view {
    position: relative;
    background: radial-gradient(60% 74% at 12% 100%, var(--sage) 0 99%, transparent 100%) 0 100% / 100% 46% no-repeat, radial-gradient(70% 90% at 82% 100%, var(--sage-pale) 0 99%, transparent 100%) 0 100% / 100% 60% no-repeat, linear-gradient(color-mix(in srgb, var(--sage-pale) 45%, #fff), #fff);
}
.st-view.room {
    background: linear-gradient(var(--terra-pale) 76%, color-mix(in srgb, var(--terra) 50%, var(--green)) 76% calc(76% + 10px), color-mix(in srgb, var(--terra) 34%, #fff) 0);
}
.st-view.ask {
    margin-bottom: 48px;
}
.st-stage {
    height: min(520px, 58vh);
    min-height: 400px;
}
.st-stage.ss--scene {
    padding: 34px 20px 64px;
    box-sizing: border-box;
}
.st-view.room .st-stage.ss--scene {
    padding-bottom: 56px;
}
.st-stage.ss--n3 {
    grid-template: minmax(0, 1fr) / 2fr 1fr 1fr;
}
.st-stage.ss--n3 > :deep(img:first-child) {
    grid-column: auto;
}
.st-avail {
    position: absolute;
    left: 50%;
    bottom: 0;
    transform: translate(-50%, 50%);
    z-index: 1;
    width: min(880px, calc(100% - var(--px) * 2));
    box-sizing: border-box;
    padding: 18px;
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr)) auto;
    align-items: end;
    gap: 14px;
    background: var(--white);
    border-radius: 8px;
    box-shadow: 0 24px 50px -18px rgb(0 0 0 / 0.35);
}
.st-avail.two {
    grid-template-columns: repeat(2, minmax(0, 1fr)) auto;
}
.st-avail label {
    display: flex;
    flex-direction: column;
    gap: 6px;
    font: 600 14px/1.2 var(--sans);
    color: var(--muted);
    min-width: 0;
}
.st-avail input {
    height: 50px;
    border: 1px solid var(--line);
    border-radius: 4px;
    padding: 0 8px;
    font: 500 16px var(--sans);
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
    height: 50px;
    font-size: 15.5px;
    padding: 0 22px;
}
.st-offer {
    padding-top: 40px;
}
.st-tags {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}
.st-tags span {
    font: 500 14.5px/1.2 var(--sans);
    padding: 9px 13px;
    border: 1px solid var(--line);
    border-radius: 4px;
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
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 36px 18px;
}
.st-room {
    display: flex;
    flex-direction: column;
    gap: 5px;
    min-width: 0;
}
.st-room__img {
    position: relative;
    aspect-ratio: 1.1;
    overflow: hidden;
    margin-bottom: 10px;
    border-radius: 8px;
    background: var(--sa-1);
}
.st-room:nth-child(even) .st-room__img {
    background: var(--sa-2);
}
.st-room__img img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.st-room__tag {
    position: absolute;
    left: 12px;
    top: 12px;
    background: var(--white);
    color: var(--terra-ink);
    font: 700 14px/1.2 var(--sans);
    padding: 8px 11px;
    border-radius: 4px;
}
.st-room__name {
    margin: 0;
    font: 400 24px/1.2 var(--serif);
    color: var(--green);
}
.st-room__price {
    font: 700 20px/1.2 var(--sans);
}
.st-room__price s {
    font-size: 0.68em;
    font-weight: 400;
    opacity: 0.65;
}
.st-room__txt {
    font-size: 15px;
    line-height: 1.45;
    opacity: 0.78;
}
.st-about {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1.1fr);
    gap: 40px 72px;
    align-items: start;
}
.st-about.solo {
    grid-template-columns: minmax(0, 760px);
}
.st-about__copy {
    display: flex;
    flex-direction: column;
    gap: 18px;
}
.st-about__copy p {
    font-size: 17px;
    line-height: 1.6;
    opacity: 0.85;
}
.st-two {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: var(--gap);
}
.st-steps {
    margin: 0;
    padding: 0;
    list-style: none;
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
    gap: 28px;
}
.st-steps li {
    display: flex;
    flex-direction: column;
    gap: 8px;
    padding-top: 18px;
    border-top: 1px solid var(--sand);
}
.st-steps__no {
    font: 400 40px/1 var(--serif);
    color: var(--terra);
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
    .st-hero__top {
        gap: 24px 32px;
    }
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
        --sec: 48px;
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
    .st-two,
    .st-visit {
        grid-template-columns: minmax(0, 1fr);
    }
    .st-h2 {
        font-size: 32px;
    }
    .st-h2--sm {
        font-size: 28px;
    }
    .st-rooms,
    .st-reviews {
        grid-template-columns: minmax(0, 1fr);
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
    .st-hero {
        padding: 24px 0 0;
    }
    .st-hero__top {
        grid-template-columns: minmax(0, 1fr);
        gap: 14px;
        padding-bottom: 22px;
    }
    .st-hero__say {
        gap: 14px;
    }
    .st-lead {
        font-size: 16.5px;
    }
    /* the bar at the bottom of the screen has the same button */
    .st-hero .st-cta {
        display: none;
    }
    .st-stage {
        height: auto;
        min-height: 0;
        aspect-ratio: 1.24;
    }
    .st-stage.ss--scene {
        padding: 20px 18px 40px;
    }
    .st-view.room .st-stage.ss--scene {
        padding-bottom: 34px;
    }
    .st-view.ask .st-stage.ss--scene {
        padding-bottom: 60px;
    }
    .st-stage.ss--n3 {
        grid-template: 2fr 1fr / 1fr 1fr;
    }
    .st-stage.ss--n3 > :deep(img:first-child) {
        grid-column: 1 / -1;
    }
    .st-view.ask {
        margin-bottom: 0;
    }
    .st-avail,
    .st-avail.two {
        position: relative;
        left: 0;
        transform: none;
        width: auto;
        margin: -34px var(--px) 0;
        padding: 16px;
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .st-avail > :last-child {
        grid-column: 1 / -1;
    }
    .st-avail:not(.two) label:nth-child(3) {
        grid-column: 1 / -1;
    }
    .st-offer {
        padding-top: 28px;
    }
    .st-about {
        grid-template-columns: minmax(0, 1fr);
        gap: 28px;
    }
    .st-h1 {
        font-size: 46px;
    }
    .st-rooms {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 24px 12px;
    }
    .st-room__txt {
        display: none;
    }
    .st-room__name {
        font-size: 21px;
    }
}
</style>
