<script setup lang="ts">
// Dukaan: retail shops, clothing, footwear, jewellery, gifts, furniture, optical (design canvas t02).
// White and black with a coral accent, square corners, condensed uppercase Archivo.
import { prettyPhone, stars, trackTap, useSiteCopy, type PublicSite } from '~/utils/site';

const props = defineProps<{ site: PublicSite }>();
const s = computed(() => props.site);

const t = useSiteCopy(props.site, {
    navShop: { en: 'Shop', hi: 'सामान', mr: 'वस्तू' },
    navWhy: { en: 'Why us', hi: 'हम क्यों', mr: 'आम्हीच का' },
    navReviews: { en: 'Reviews', hi: 'रिव्यू', mr: 'रिव्ह्यू' },
    navStore: { en: 'Store', hi: 'दुकान', mr: 'दुकान' },
    whatsappShop: { en: 'WhatsApp the shop', hi: 'दुकान को WhatsApp करें', mr: 'दुकानाला WhatsApp करा' },
    seeStore: { en: 'See what’s in store', hi: 'दुकान में क्या है, देखें', mr: 'दुकानात काय आहे ते पाहा' },
    shopTitle: { en: 'In store now', hi: 'अभी दुकान में', mr: 'सध्या दुकानात' },
    shopNote: { en: 'Prices as marked in the shop · ask on WhatsApp for your size or colour', hi: 'दाम दुकान के हिसाब से · साइज़ या रंग WhatsApp पर पूछें', mr: 'किंमती दुकानात लिहिल्याप्रमाणे · साइज किंवा रंग WhatsApp वर विचारा' },
    all: { en: 'All', hi: 'सभी', mr: 'सगळे' },
    askItem: { en: 'Ask about this', hi: 'इसके बारे में पूछें', mr: 'याबद्दल विचारा' },
    askText: { en: 'Hi, is this available: {name}?', hi: 'नमस्ते, क्या यह मिलेगा: {name}?', mr: 'नमस्कार, हे मिळेल का: {name}?' },
    brandsTitle: { en: 'Brands we stock', hi: 'हमारे यहाँ के ब्रांड', mr: 'आमच्याकडचे ब्रँड' },
    servicesTitle: { en: 'Also at the shop', hi: 'दुकान पर ये सेवाएँ भी', mr: 'दुकानात या सेवाही' },
    whyTitleCity: { en: 'Why {city} shops here', hi: '{city} यहीं से क्यों खरीदता है', mr: '{city} इथेच का खरेदी करतं' },
    reviewsTitle: { en: 'Customer reviews', hi: 'ग्राहकों के रिव्यू', mr: 'ग्राहकांचे रिव्ह्यू' },
    visitTitle: { en: 'Visit the store', hi: 'दुकान पर आएँ', mr: 'दुकानात या' },
    callShop: { en: 'Call the shop', hi: 'दुकान पर कॉल करें', mr: 'दुकानात कॉल करा' },
    faqTitle: { en: 'Questions', hi: 'सवाल', mr: 'प्रश्न' },
});

const deva = computed(() => s.value.locale !== 'en');
const place = computed(() => [s.value.address.area, s.value.address.city].filter(Boolean).join(', '));
const subline = computed(() => [s.value.address.city || s.value.address.area, s.value.since_year ? t('since', { year: s.value.since_year }) : null].filter(Boolean).join(' · '));
const phone = computed(() => s.value.contact.phone || s.value.contact.whatsapp);
const hasContact = computed(() => !!(s.value.contact.tel_link || s.value.contact.whatsapp_link));
const year = new Date().getFullYear();
const tap = (kind: 'call' | 'whatsapp' | 'directions') => trackTap(s.value.slug, kind);

// Category chips filter the products in the browser; without JavaScript every product is shown.
const categories = computed(() => [...new Set(s.value.products.map((p) => p.category?.trim()).filter((c): c is string => !!c))]);
const active = ref<string | null>(null);
const shown = computed(() => (active.value ? s.value.products.filter((p) => p.category?.trim() === active.value) : s.value.products));

const photos = computed(() => [...(s.value.cover_url ? [{ url: s.value.cover_url, caption: null as string | null }] : []), ...s.value.gallery].slice(0, 4));
const heroTiles = computed(() => (photos.value.length ? [] : categories.value.length >= 4 ? categories.value.slice(0, 4) : []));
const solo = computed(() => !photos.value.length && !heroTiles.value.length);

const TINTS = ['#E7E5E4', '#D9C3A5', '#D6CFC7', '#E9D5CF', '#DCE3E8', '#E5E1EF', '#EADFD3'];
const tint = (i: number) => TINTS[i % TINTS.length];

function askLink(name: string): string | null {
    const link = s.value.contact.whatsapp_link;
    if (!link) return null;
    return `${link}${link.includes('?') ? '&' : '?'}text=${encodeURIComponent(t('askText', { name }))}`;
}
</script>

<template>
    <div class="du" :class="{ deva }">
        <div v-if="s.offer" class="du-offerbar">
            <b>{{ s.offer.title }}</b><template v-if="s.offer.detail"> · {{ s.offer.detail }}</template><template v-if="s.offer.ends_on"> · {{ t('offerTill', { date: s.offer.ends_on }) }}</template>
        </div>

        <header class="du-head">
            <div class="du-wrap du-head__in">
                <a href="#top" class="du-brand">
                    <img v-if="s.logo_url" :src="s.logo_url" alt="" class="du-logo" width="44" height="44" />
                    <span class="du-brand__txt">
                        <span class="du-brand__name">{{ s.name }}</span>
                        <span v-if="subline" class="du-brand__sub">{{ subline }}</span>
                    </span>
                </a>
                <nav class="du-nav du-desk" aria-label="Sections">
                    <a v-if="s.products.length" href="#shop">{{ t('navShop') }}</a>
                    <a v-if="s.highlights.length" href="#why">{{ t('navWhy') }}</a>
                    <a v-if="s.reviews.length" href="#reviews">{{ t('navReviews') }}</a>
                    <a href="#visit">{{ t('navStore') }}</a>
                </nav>
                <a v-if="s.contact.whatsapp_link" :href="s.contact.whatsapp_link" class="du-btn du-btn--ink du-desk" @click="tap('whatsapp')">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4a8 8 0 0 0-6.9 12L4 20l4.1-1.1A8 8 0 1 0 12 4Z"></path></svg>
                    {{ t('whatsappShop') }}
                </a>
                <details class="du-menu du-mob">
                    <summary :aria-label="t('openMenu')">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"></path></svg>
                    </summary>
                    <nav class="du-menu__list">
                        <a v-if="s.products.length" href="#shop">{{ t('navShop') }}</a>
                        <a v-if="s.highlights.length" href="#why">{{ t('navWhy') }}</a>
                        <a v-if="s.reviews.length" href="#reviews">{{ t('navReviews') }}</a>
                        <a href="#visit">{{ t('navStore') }}</a>
                        <a href="#enquire">{{ t('enquireTitle') }}</a>
                    </nav>
                </details>
            </div>
        </header>

        <section id="top" class="du-hero">
            <div class="du-wrap du-hero__grid" :class="{ solo }">
                <div class="du-hero__copy">
                    <p class="du-eyebrow">{{ [s.type.label, place].filter(Boolean).join(' · ') }}</p>
                    <h1 class="du-h1">
                        <template v-if="s.tagline"><span class="du-vh">{{ s.name }}: </span>{{ s.tagline }}</template>
                        <template v-else>{{ s.name }}</template>
                    </h1>
                    <p v-if="s.about" class="du-lead">{{ s.about }}</p>
                    <div class="du-cta">
                        <a v-if="s.products.length" href="#shop" class="du-btn du-btn--ink du-btn--lg">
                            {{ t('seeStore') }}
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"></path></svg>
                        </a>
                        <a v-else-if="s.contact.whatsapp_link" :href="s.contact.whatsapp_link" class="du-btn du-btn--ink du-btn--lg" @click="tap('whatsapp')">{{ t('whatsappShop') }}</a>
                        <a v-if="s.contact.tel_link" :href="s.contact.tel_link" class="du-btn du-btn--line du-btn--lg" @click="tap('call')">{{ t('callNumber', { phone: prettyPhone(phone) }) }}</a>
                    </div>
                    <div v-if="s.open_now || s.rating" class="du-meta">
                        <span v-if="s.open_now" class="du-status" :class="{ closed: !s.open_now.open }"><i></i>{{ s.open_now.label }}</span>
                        <span v-if="s.rating">{{ t('reviewsOn', { value: s.rating.value, source: s.rating.source, count: s.rating.count }) }}</span>
                    </div>
                </div>
                <div v-if="photos.length" class="du-pics" :class="{ one: photos.length < 4 }">
                    <figure v-for="(p, i) in photos.length < 4 ? photos.slice(0, 1) : photos" :key="i" class="du-pic">
                        <img :src="p.url" :alt="p.caption || s.name" :loading="i ? 'lazy' : undefined" />
                        <figcaption v-if="p.caption">{{ p.caption }}</figcaption>
                    </figure>
                </div>
                <div v-else-if="heroTiles.length" class="du-pics">
                    <a v-for="(c, i) in heroTiles" :key="c" href="#shop" class="du-tile" :style="{ background: tint(i) }" @click="active = c">
                        <span class="du-tile__name">{{ c }}</span>
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17L17 7M9 7h8v8"></path></svg>
                    </a>
                </div>
            </div>
        </section>

        <section v-if="s.products.length || s.brands.length" id="shop" class="du-sec du-grey">
            <div class="du-wrap du-stack">
                <template v-if="s.products.length">
                    <div class="du-row">
                        <h2 class="du-h2">{{ t('shopTitle') }}</h2>
                        <span class="du-muted">{{ t('shopNote') }}</span>
                    </div>
                    <div v-if="categories.length > 1" class="du-chips" role="group">
                        <button type="button" :class="{ on: !active }" :aria-pressed="!active" @click="active = null">{{ t('all') }}</button>
                        <button v-for="c in categories" :key="c" type="button" :class="{ on: active === c }" :aria-pressed="active === c" @click="active = c">{{ c }}</button>
                    </div>
                    <div class="du-products">
                        <article v-for="(p, i) in shown" :key="p.id" class="du-product">
                            <div class="du-product__img" :style="p.image_url ? undefined : { background: tint(i) }">
                                <img v-if="p.image_url" :src="p.image_url" :alt="p.name" loading="lazy" />
                                <span v-else class="du-product__ph" aria-hidden="true">{{ p.name.trim().charAt(0) }}</span>
                                <span v-if="p.offer" class="du-product__tag">{{ p.offer }}</span>
                            </div>
                            <div class="du-product__body">
                                <span v-if="p.category" class="du-product__cat">{{ p.category }}</span>
                                <h3 class="du-product__name">{{ p.name }}</h3>
                                <p v-if="p.description" class="du-muted du-small">{{ p.description }}</p>
                                <div v-if="p.price" class="du-product__price">
                                    <span>{{ p.price }}</span><s v-if="p.mrp">{{ p.mrp }}</s>
                                </div>
                                <a v-if="askLink(p.name)" :href="askLink(p.name)!" class="du-btn du-btn--line du-product__ask" @click="tap('whatsapp')">{{ t('askItem') }}</a>
                            </div>
                        </article>
                    </div>
                </template>
                <div v-if="s.brands.length" class="du-brands">
                    <span class="du-brands__label">{{ t('brandsTitle') }}</span>
                    <span v-for="b in s.brands" :key="b">{{ b }}</span>
                </div>
            </div>
        </section>

        <section v-if="s.services.length" class="du-sec">
            <div class="du-wrap du-split">
                <h2 class="du-h2">{{ t('servicesTitle') }}</h2>
                <div class="du-svc">
                    <div v-for="row in s.services" :key="row.name" class="du-svc__row">
                        <span class="du-svc__name">
                            <b>{{ row.name }}</b>
                            <span v-if="row.detail" class="du-muted">{{ row.detail }}</span>
                        </span>
                        <span v-if="row.price" class="du-svc__price">{{ row.price }}</span>
                    </div>
                </div>
            </div>
        </section>

        <section v-if="s.highlights.length" id="why" class="du-sec" :class="{ 'du-sec--top': s.services.length }">
            <div class="du-wrap du-split">
                <h2 class="du-h2">{{ s.address.city ? t('whyTitleCity', { city: s.address.city }) : t('whyUs') }}</h2>
                <div class="du-why">
                    <div v-for="(w, i) in s.highlights" :key="w.title" class="du-why__item">
                        <span class="du-why__no">{{ String(i + 1).padStart(2, '0') }}</span>
                        <h3 class="du-h3">{{ w.title }}</h3>
                        <p class="du-body">{{ w.text }}</p>
                    </div>
                </div>
            </div>
        </section>

        <section v-if="s.steps.length" class="du-sec du-grey">
            <div class="du-wrap du-stack">
                <h2 class="du-h2">{{ t('howItWorks') }}</h2>
                <ol class="du-steps">
                    <li v-for="(st, i) in s.steps" :key="i">
                        <span class="du-why__no">{{ String(i + 1).padStart(2, '0') }}</span>
                        <h3 class="du-h3">{{ st.title }}</h3>
                        <p class="du-body">{{ st.text }}</p>
                    </li>
                </ol>
            </div>
        </section>

        <section v-if="s.gallery.length >= 3" class="du-sec">
            <div class="du-wrap du-stack">
                <h2 class="du-h2">{{ t('gallery') }}</h2>
                <div class="du-gallery">
                    <figure v-for="(g, i) in s.gallery" :key="i" class="du-pic">
                        <img :src="g.url" :alt="g.caption || s.name" loading="lazy" />
                        <figcaption v-if="g.caption">{{ g.caption }}</figcaption>
                    </figure>
                </div>
            </div>
        </section>

        <section v-if="s.reviews.length" id="reviews" class="du-sec du-ink">
            <div class="du-wrap du-stack">
                <div class="du-row">
                    <h2 class="du-h2">{{ t('reviewsTitle') }}</h2>
                    <span v-if="s.rating" class="du-ink__muted">{{ t('reviewsOn', { value: s.rating.value, source: s.rating.source, count: s.rating.count }) }}</span>
                </div>
                <div class="du-grid3">
                    <figure v-for="(r, i) in s.reviews" :key="i" class="du-review">
                        <div class="du-stars" role="img" :aria-label="`${r.rating}/5`">
                            <svg v-for="(on, k) in stars(r.rating)" :key="k" width="16" height="16" viewBox="0 0 24 24" :class="{ on }" aria-hidden="true"><path fill="currentColor" d="M12 3.5l2.6 5.4 5.9.8-4.3 4.1 1 5.8L12 16.9 6.8 19.6l1-5.8L3.5 9.7l5.9-.8z"></path></svg>
                        </div>
                        <blockquote>“{{ r.text }}”</blockquote>
                        <figcaption class="du-ink__muted">{{ r.name }} · {{ r.source }} · {{ r.when }}</figcaption>
                    </figure>
                </div>
            </div>
        </section>

        <section id="enquire" class="du-sec">
            <div class="du-wrap du-split">
                <div class="du-stack du-stack--sm">
                    <h2 class="du-h2">{{ t('enquireTitle') }}</h2>
                    <p class="du-body">{{ t('enquireText') }}</p>
                </div>
                <SiteEnquiry :site="s" :t="t" />
            </div>
        </section>

        <section id="visit" class="du-sec du-sec--flush">
            <div class="du-wrap">
                <div class="du-visit" :class="{ solo: !(s.address.lat && s.address.lng) }">
                    <div v-if="s.address.lat && s.address.lng" class="du-map">
                        <SiteMap :lat="s.address.lat" :lng="s.address.lng" :label="`${s.name}, ${place}`" />
                    </div>
                    <div class="du-visit__card">
                        <h2 class="du-h2 du-h2--sm">{{ t('visitTitle') }}</h2>
                        <div v-if="s.address.line || s.address.landmark" class="du-addr">
                            <b v-if="s.address.line">{{ s.address.line }}</b>
                            <span v-if="s.address.landmark" class="du-muted">{{ t('landmark') }}: {{ s.address.landmark }}</span>
                        </div>
                        <div v-if="s.hours.length">
                            <div v-for="h in s.hours" :key="h.days" class="du-hours__row">
                                <span class="du-muted">{{ h.days }}</span><span>{{ h.time }}</span>
                            </div>
                        </div>
                        <div class="du-cta">
                            <a v-if="s.address.directions_url" :href="s.address.directions_url" class="du-btn du-btn--ink" target="_blank" rel="noopener" @click="tap('directions')">{{ t('directions') }}</a>
                            <a v-if="s.contact.tel_link" :href="s.contact.tel_link" class="du-btn du-btn--line" @click="tap('call')">{{ t('callShop') }}</a>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section v-if="s.faqs.length" class="du-sec">
            <div class="du-wrap du-split">
                <h2 class="du-h2">{{ t('faqTitle') }}</h2>
                <div>
                    <details v-for="(f, i) in s.faqs" :key="i" class="du-faq" :open="i === 0">
                        <summary>{{ f.q }}</summary>
                        <p class="du-body">{{ f.a }}</p>
                    </details>
                </div>
            </div>
        </section>
        <div v-else class="du-gap" aria-hidden="true"></div>

        <footer class="du-foot">
            <div class="du-wrap du-foot__in">
                <div class="du-foot__col">
                    <b class="du-foot__name">{{ s.name }}</b>
                    <span v-if="s.address.line">{{ s.address.line }}</span>
                    <span v-if="phone">+91 {{ prettyPhone(phone) }}</span>
                </div>
                <div class="du-foot__links">
                    <a v-if="s.socials.instagram" :href="s.socials.instagram" rel="noopener" target="_blank">Instagram</a>
                    <a v-if="s.socials.facebook" :href="s.socials.facebook" rel="noopener" target="_blank">Facebook</a>
                    <a v-if="s.socials.youtube" :href="s.socials.youtube" rel="noopener" target="_blank">YouTube</a>
                    <a v-if="s.feedback_url" :href="s.feedback_url">{{ t('rateUs') }}</a>
                    <span>{{ t('allRights', { year, name: s.name }) }}</span>
                    <a href="/" class="du-made">{{ t('madeWith') }}</a>
                </div>
            </div>
        </footer>

        <div v-if="hasContact" class="du-sticky du-mob">
            <a v-if="s.contact.tel_link" :href="s.contact.tel_link" class="du-sticky__call" @click="tap('call')">{{ t('call') }}</a>
            <a v-if="s.contact.whatsapp_link" :href="s.contact.whatsapp_link" class="du-sticky__wa" @click="tap('whatsapp')">{{ t('whatsapp') }}</a>
        </div>
    </div>
</template>

<style scoped>
.du {
    --bg: #ffffff;
    --grey: #f5f5f4;
    --ink: #111111;
    --body: #44403c;
    --muted: #57534e;
    --line: #e7e5e4;
    --line2: #d6d3d1;
    --acc: #e8553e;
    --font: Archivo, 'Noto Sans Devanagari', system-ui, sans-serif;
    --px: 56px;
    --sec: 96px;
    background: var(--bg);
    color: var(--ink);
    font: 400 16px/1.55 var(--font);
    min-height: 100vh;
    -webkit-font-smoothing: antialiased;
    --se-bg: #fff;
    --se-fg: var(--ink);
    --se-muted: var(--muted);
    --se-line: #a8a29e;
    --se-acc: var(--ink);
    --se-acc-fg: #fff;
    --se-radius: 0px;
}
.du a {
    color: inherit;
}
.du p {
    margin: 0;
}
.du-wrap {
    max-width: 1280px;
    margin: 0 auto;
    padding: 0 var(--px);
    box-sizing: border-box;
}
.du-vh {
    position: absolute;
    width: 1px;
    height: 1px;
    overflow: hidden;
    clip: rect(0 0 0 0);
    white-space: nowrap;
}
.du-muted {
    color: var(--muted);
}
.du-body {
    color: var(--body);
}
.du-small {
    font-size: 14px;
    line-height: 1.4;
}
.du-stack {
    display: flex;
    flex-direction: column;
    gap: 28px;
}
.du-stack--sm {
    gap: 14px;
}
.du-row {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: flex-end;
    gap: 12px 16px;
}
.du-row > span {
    font-size: 14.5px;
    line-height: 1.4;
}
.du-h1 {
    margin: 0;
    font: 800 clamp(56px, 7.8vw, 112px) / 0.9 var(--font);
    font-stretch: 70%;
    text-transform: uppercase;
    letter-spacing: -0.01em;
    text-wrap: balance;
}
.du-h2 {
    margin: 0;
    font: 800 clamp(40px, 4.4vw, 64px) / 0.95 var(--font);
    font-stretch: 75%;
    text-transform: uppercase;
    text-wrap: balance;
}
.du-h2--sm {
    font-size: clamp(36px, 3.4vw, 48px);
}
.deva .du-h2 {
    font-size: clamp(32px, 3.4vw, 48px);
    line-height: 1.15;
}
.du-h3 {
    margin: 0;
    font: 700 20px/1.25 var(--font);
}

.du-offerbar {
    background: var(--acc);
    color: var(--ink);
    text-align: center;
    padding: 10px 20px;
    font: 500 14px/1.4 var(--font);
}
.du-offerbar b {
    font-weight: 700;
}

/* header */
.du-head {
    border-bottom: 1px solid var(--line);
    background: var(--bg);
    position: sticky;
    top: 0;
    z-index: 10;
}
.du-head__in {
    display: flex;
    align-items: center;
    gap: 28px;
    padding-top: 18px;
    padding-bottom: 18px;
}
.du-brand {
    display: flex;
    align-items: center;
    gap: 12px;
    text-decoration: none;
    min-width: 0;
}
.du-logo {
    width: 44px;
    height: 44px;
    object-fit: cover;
    flex-shrink: 0;
}
.du-brand__txt {
    display: flex;
    flex-direction: column;
    gap: 4px;
    min-width: 0;
}
.du-brand__name {
    font: 800 24px/1 var(--font);
    font-stretch: 75%;
    letter-spacing: 0.01em;
    text-transform: uppercase;
}
.du-brand__sub {
    font: 500 11.5px/1.1 var(--font);
    letter-spacing: 0.14em;
    text-transform: uppercase;
    color: var(--muted);
}
.du-nav {
    display: flex;
    gap: 28px;
    margin-left: auto;
    font: 500 15px/1 var(--font);
}
.du-nav a {
    text-decoration: none;
}
.du-nav a:hover {
    text-decoration: underline;
    text-underline-offset: 5px;
}
.du-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 9px;
    height: 48px;
    padding: 0 20px;
    text-decoration: none;
    font: 600 15px/1 var(--font);
    white-space: nowrap;
    box-sizing: border-box;
}
.du-btn--lg {
    height: 54px;
    padding: 0 24px;
    font-size: 16px;
}
.du-btn--ink {
    background: var(--ink);
    color: #fff !important;
}
.du-btn--ink:hover {
    background: #333;
}
.du-btn--line {
    border: 1.5px solid var(--ink);
    color: var(--ink);
}
.du-btn--line:hover {
    background: var(--ink);
    color: #fff !important;
}
.du-menu {
    margin-left: auto;
    position: relative;
}
.du-menu summary {
    list-style: none;
    width: 44px;
    height: 44px;
    border: 1.5px solid var(--ink);
    display: grid;
    place-items: center;
    cursor: pointer;
    box-sizing: border-box;
}
.du-menu summary::-webkit-details-marker {
    display: none;
}
.du-menu__list {
    position: absolute;
    right: 0;
    top: 52px;
    background: #fff;
    border: 2px solid var(--ink);
    display: flex;
    flex-direction: column;
    min-width: 210px;
}
.du-menu__list a {
    padding: 14px 16px;
    text-decoration: none;
    font-weight: 600;
    border-bottom: 1px solid var(--line);
}
.du-menu__list a:last-child {
    border-bottom: 0;
}

/* hero */
.du-hero {
    padding: 72px 0 96px;
}
.du-hero__grid {
    display: grid;
    grid-template-columns: minmax(0, 1.15fr) minmax(0, 1fr);
    gap: 64px;
    align-items: end;
}
.du-hero__grid.solo {
    grid-template-columns: minmax(0, 1fr);
}
.du-hero__grid.solo .du-hero__copy {
    max-width: 960px;
}
.du-hero__copy {
    display: flex;
    flex-direction: column;
    gap: 24px;
}
.du-eyebrow {
    font: 600 12.5px/1.3 var(--font);
    letter-spacing: 0.12em;
    text-transform: uppercase;
    color: var(--acc);
}
.du-lead {
    font-size: 18px;
    color: var(--body);
    max-width: 540px;
}
.du-cta {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
}
.du-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 8px 24px;
    font: 500 14px/1.3 var(--font);
    color: var(--muted);
}
.du-status {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    color: var(--ink);
    font-weight: 600;
}
.du-status i {
    width: 8px;
    height: 8px;
    background: #16a34a;
}
.du-status.closed i {
    background: var(--acc);
}
.du-pics {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 10px;
}
.du-pics.one {
    grid-template-columns: minmax(0, 1fr);
}
.du-pics.one .du-pic {
    aspect-ratio: 5 / 4;
}
.du-pic {
    margin: 0;
    position: relative;
    aspect-ratio: 1;
    background: var(--grey);
    overflow: hidden;
}
.du-pic img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.du-pic figcaption {
    position: absolute;
    left: 10px;
    bottom: 10px;
    background: #fff;
    color: var(--ink);
    font: 600 12.5px/1 var(--font);
    padding: 7px 10px;
}
.du-tile {
    aspect-ratio: 1;
    padding: 20px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    align-items: flex-start;
    text-decoration: none;
    box-sizing: border-box;
    transition: transform 0.15s;
}
.du-tile:hover {
    transform: translateY(-3px);
}
.du-tile svg {
    align-self: flex-end;
}
.du-tile__name {
    font: 800 clamp(24px, 2.6vw, 38px) / 0.95 var(--font);
    font-stretch: 75%;
    text-transform: uppercase;
    overflow-wrap: anywhere;
}

/* sections */
.du-sec {
    padding: var(--sec) 0;
}
.du-sec--top {
    padding-top: 0;
}
.du-sec--flush {
    padding-top: 0;
}
.du-gap {
    height: var(--sec);
}
.du-grey {
    background: var(--grey);
}
.du-ink {
    background: var(--ink);
    color: #fff;
}
.du-ink__muted {
    color: #d6d3d1;
}
.du-chips {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}
.du-chips button {
    height: 44px;
    padding: 0 16px;
    border: 1.5px solid var(--line2);
    background: #fff;
    color: var(--ink);
    font: 600 14px/1 var(--font);
    cursor: pointer;
}
.du-chips button.on {
    background: var(--ink);
    border-color: var(--ink);
    color: #fff;
}
.du-products {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 16px;
}
.du-product {
    background: #fff;
    display: flex;
    flex-direction: column;
}
.du-product__img {
    aspect-ratio: 4 / 3;
    position: relative;
    overflow: hidden;
}
.du-product__img img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.du-product__ph {
    position: absolute;
    inset: 0;
    display: grid;
    place-items: center;
    font: 800 88px/1 var(--font);
    font-stretch: 70%;
    text-transform: uppercase;
    color: rgba(17, 17, 17, 0.14);
}
.du-product__tag {
    position: absolute;
    left: 10px;
    top: 10px;
    background: var(--acc);
    color: var(--ink);
    font: 700 11.5px/1 var(--font);
    letter-spacing: 0.06em;
    text-transform: uppercase;
    padding: 6px 8px;
}
.du-product__body {
    padding: 14px;
    display: flex;
    flex-direction: column;
    gap: 8px;
    flex: 1;
}
.du-product__cat {
    font: 500 12px/1.2 var(--font);
    letter-spacing: 0.08em;
    text-transform: uppercase;
    color: var(--muted);
}
.du-product__name {
    margin: 0;
    font: 600 16px/1.3 var(--font);
}
.du-product__price {
    display: flex;
    align-items: baseline;
    gap: 8px;
    margin-top: auto;
    padding-top: 2px;
}
.du-product__price span {
    font: 700 18px/1 var(--font);
}
.du-product__price s {
    font-size: 14px;
    color: #78716c;
}
.du-product__ask {
    height: 44px;
    font-size: 14px;
    margin-top: auto;
}
.du-product__price + .du-product__ask {
    margin-top: 4px;
}
.du-brands {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 10px 28px;
    padding-top: 8px;
    font: 600 15px/1.2 var(--font);
    color: var(--body);
}
.du-brands__label {
    font: 500 12.5px/1.2 var(--font);
    letter-spacing: 0.12em;
    text-transform: uppercase;
    color: var(--muted);
}

/* split sections */
.du-split {
    display: grid;
    grid-template-columns: 360px minmax(0, 1fr);
    gap: 64px;
    align-items: start;
}
.du-svc__row {
    display: flex;
    justify-content: space-between;
    align-items: baseline;
    gap: 16px;
    padding: 18px 0;
    border-top: 1.5px solid var(--ink);
}
.du-svc__name {
    display: flex;
    flex-direction: column;
    gap: 4px;
    font-size: 15px;
}
.du-svc__name b {
    font: 700 18px/1.3 var(--font);
}
.du-svc__price {
    font: 700 17px/1 var(--font);
    white-space: nowrap;
}
.du-why {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
}
.du-why__item {
    padding: 24px 24px 24px 0;
    border-top: 2px solid var(--ink);
    display: flex;
    flex-direction: column;
    gap: 8px;
}
.du-why__no {
    font: 700 14px/1 var(--font);
    color: var(--acc);
}
.du-steps {
    list-style: none;
    margin: 0;
    padding: 0;
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 0 24px;
}
.du-steps li {
    padding: 24px 0;
    border-top: 2px solid var(--ink);
    display: flex;
    flex-direction: column;
    gap: 8px;
}
.du-gallery {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 10px;
}

/* reviews */
.du-grid3 {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 28px;
}
.du-review {
    margin: 0;
    display: flex;
    flex-direction: column;
    gap: 14px;
    padding-top: 20px;
    border-top: 1px solid #44403c;
}
.du-review blockquote {
    margin: 0;
    font-size: 18px;
    line-height: 1.5;
}
.du-review figcaption {
    font-size: 14px;
}
.du-stars {
    display: flex;
    gap: 3px;
    color: var(--muted);
}
.du-stars .on {
    color: var(--acc);
}

/* visit */
.du-visit {
    display: grid;
    grid-template-columns: minmax(0, 1.3fr) minmax(0, 1fr);
    border: 2px solid var(--ink);
}
.du-visit.solo {
    grid-template-columns: minmax(0, 1fr);
}
.du-visit.solo .du-visit__card {
    border-left: 0;
    max-width: 720px;
}
.du-map {
    min-height: 460px;
    position: relative;
}
.du-map > * {
    position: absolute;
    inset: 0;
}
.du-visit__card {
    padding: 40px;
    display: flex;
    flex-direction: column;
    gap: 22px;
    border-left: 2px solid var(--ink);
}
.du-addr {
    display: flex;
    flex-direction: column;
    gap: 6px;
    font-size: 16px;
}
.du-addr b {
    font-weight: 600;
}
.du-hours__row {
    display: flex;
    justify-content: space-between;
    gap: 16px;
    padding: 11px 0;
    border-bottom: 1px solid var(--line);
    font-size: 15px;
}
.du-hours__row span:last-child {
    text-align: right;
}

/* faq */
.du-faq {
    border-top: 1.5px solid var(--ink);
    padding: 18px 0;
}
.du-faq summary {
    font: 600 17px/1.4 var(--font);
    cursor: pointer;
}
.du-faq p {
    margin-top: 10px;
    font-size: 15.5px;
}

/* footer */
.du-foot {
    background: var(--ink);
    color: #d6d3d1;
    padding: 40px 0 48px;
    font-size: 14.5px;
}
.du-foot__in {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    gap: 20px 40px;
}
.du-foot__col {
    display: flex;
    flex-direction: column;
    gap: 4px;
}
.du-foot__name {
    font: 800 22px/1 var(--font);
    font-stretch: 75%;
    text-transform: uppercase;
    color: #fff;
    margin-bottom: 4px;
}
.du-foot__links {
    display: flex;
    flex-wrap: wrap;
    gap: 10px 18px;
    align-items: flex-end;
}
.du-foot__links a {
    color: #fff;
}
.du-made {
    text-decoration: none;
    opacity: 0.75;
}

.du-sticky {
    position: sticky;
    bottom: 0;
    z-index: 10;
    display: grid;
    grid-auto-flow: column;
    grid-auto-columns: minmax(0, 1fr);
    background: #fff;
    border-top: 2px solid var(--ink);
    padding-bottom: env(safe-area-inset-bottom);
}
.du-sticky a {
    display: flex;
    align-items: center;
    justify-content: center;
    height: 56px;
    text-decoration: none;
    font: 700 15px/1 var(--font);
}
.du-sticky__call + .du-sticky__wa {
    border-left: 2px solid var(--ink);
}
.du-sticky__wa {
    background: var(--ink);
    color: #fff !important;
}

.du-mob {
    display: none;
}
@media (max-width: 760px) {
    .du {
        --px: 20px;
        --sec: 64px;
    }
    .du-desk {
        display: none !important;
    }
    .du-mob {
        display: block;
    }
    .du-sticky.du-mob {
        display: grid;
    }
    .du-hero {
        padding: 36px 0 56px;
    }
    .du-hero__grid,
    .du-split {
        grid-template-columns: minmax(0, 1fr);
        gap: 32px;
    }
    .du-brand__name {
        font-size: 21px;
    }
    .du-btn--lg {
        flex: 1 1 auto;
    }
    .du-products {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }
    .du-product__body {
        padding: 12px;
    }
    .du-product__ask {
        white-space: normal;
        text-align: center;
        line-height: 1.2;
        padding: 0 8px;
    }
    .du-chips {
        flex-wrap: nowrap;
        overflow-x: auto;
        margin: 0 calc(-1 * var(--px));
        padding: 0 var(--px) 4px;
        scrollbar-width: none;
    }
    .du-chips button {
        flex-shrink: 0;
    }
    .du-why,
    .du-grid3 {
        grid-template-columns: minmax(0, 1fr);
    }
    .du-gallery {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .du-visit {
        grid-template-columns: minmax(0, 1fr);
    }
    .du-map {
        min-height: 260px;
    }
    .du-visit__card {
        border-left: 0;
        border-top: 2px solid var(--ink);
        padding: 24px 20px;
    }
    .du-visit.solo .du-visit__card {
        border-top: 0;
    }
    .du-foot {
        padding-bottom: 28px;
    }
}
</style>
