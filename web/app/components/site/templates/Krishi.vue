<script setup lang="ts">
// Krishi: agriculture & farming (design canvas t13). Wheat-cream, leaf green and soil brown; Hind + Martel,
// both Devanagari fonts. Devanagari-first: on an English site every heading carries a Marathi/Hindi line.
import { prettyPhone, stars, trackTap, useSiteCopy, type PublicSite, type SiteLang } from '~/utils/site';

const props = defineProps<{ site: PublicSite }>();
const s = computed(() => props.site);

const WORDS: Record<string, Record<SiteLang, string>> = {
    navProducts: { en: 'Products', hi: 'सामान', mr: 'उत्पादने' },
    navServices: { en: 'Services', hi: 'सेवाएँ', mr: 'सेवा' },
    navVisit: { en: 'Shop', hi: 'दुकान', mr: 'दुकान' },
    askStock: { en: 'Ask for stock & price', hi: 'स्टॉक और दाम पूछें', mr: 'स्टॉक आणि भाव विचारा' },
    callShop: { en: 'Call the shop', hi: 'दुकान पर कॉल करें', mr: 'दुकानात फोन करा' },
    productsTitle: { en: 'What we stock', hi: 'हमारे यहाँ क्या मिलता है', mr: 'आमच्याकडे काय मिळतं' },
    servicesTitle: { en: 'Services for farmers', hi: 'किसानों के लिए सेवाएँ', mr: 'शेतकऱ्यांसाठी सेवा' },
    whyTitle: { en: 'Why farmers trust us', hi: 'किसान हम पर भरोसा क्यों करते हैं', mr: 'शेतकरी आमच्यावर विश्वास का ठेवतात' },
    stepsTitle: { en: 'How it works', hi: 'कैसे होता है', mr: 'कसं होतं' },
    brandsTitle: { en: 'Companies we sell', hi: 'हम इन कंपनियों का माल रखते हैं', mr: 'आम्ही या कंपन्यांचा माल ठेवतो' },
    reviewsTitle: { en: 'Farmers’ reviews', hi: 'किसानों के रिव्यू', mr: 'शेतकऱ्यांचे अनुभव' },
    photosTitle: { en: 'Photos', hi: 'फ़ोटो', mr: 'फोटो' },
    visitTitle: { en: 'Visit the shop', hi: 'दुकान पर आएँ', mr: 'दुकानात या' },
    faqTitle: { en: 'Questions', hi: 'सवाल-जवाब', mr: 'प्रश्नोत्तरे' },
    todayTitle: { en: 'Shop timings', hi: 'दुकान का समय', mr: 'दुकानाची वेळ' },
    sinceLine: { en: 'Farmers’ trusted partner since {year}', hi: '{year} से किसानों का भरोसेमंद साथी', mr: '{year} पासून शेतकऱ्यांचा विश्वासू साथी' },
    callLocal: { en: 'Call', hi: 'फ़ोन', mr: 'फोन' },
};
const t = useSiteCopy(props.site, WORDS);

/** The second language line under each heading: only on an English site, in the shop's own Indian language. */
const localLang = computed<SiteLang>(() => (s.value.languages.find((l) => l !== 'en') as SiteLang) || 'mr');
const sub = (key: string) => (s.value.locale === 'en' ? WORDS[key]?.[localLang.value] : null);
const subFor = (key: string, params: Record<string, string | number> = {}) => {
    if (s.value.locale !== 'en') return null;
    let text = WORDS[key]?.[localLang.value] ?? '';
    for (const [k, v] of Object.entries(params)) text = text.replaceAll(`{${k}}`, String(v));
    return text;
};

const place = computed(() => [s.value.address.area, s.value.address.city].filter(Boolean).join(', '));
const brandSub = computed(() => s.value.name_local || [s.value.type.label, s.value.address.city].filter(Boolean).join(' · '));
const phone = computed(() => s.value.contact.phone || s.value.contact.whatsapp);
const hasContact = computed(() => !!(s.value.contact.tel_link || s.value.contact.whatsapp_link));
const hoursCard = computed(() => !s.value.cover_url && s.value.hours.length > 0);
const hasSide = computed(() => !!(s.value.cover_url || s.value.offer || hoursCard.value));
const year = new Date().getFullYear();
const tap = (kind: 'call' | 'whatsapp' | 'directions') => trackTap(s.value.slug, kind);
</script>

<template>
    <div class="kr">
        <header class="kr-head">
            <div class="kr-wrap kr-head__in">
                <a href="#top" class="kr-brand">
                    <img v-if="s.logo_url" :src="s.logo_url" alt="" class="kr-logo" width="40" height="40" />
                    <svg v-else class="kr-logo" width="40" height="40" viewBox="0 0 40 40" aria-hidden="true"><circle cx="20" cy="20" r="19" fill="#F4EEDC"></circle><path d="M20 31V14M20 20c-5 0-8-3-8-7 5 0 8 3 8 7zM20 17c5 0 8-3 8-7-5 0-8 3-8 7z" fill="#3F6212" stroke="#3F6212" stroke-width="1.5" stroke-linejoin="round"></path></svg>
                    <span class="kr-brand__txt">
                        <span class="kr-brand__name">{{ s.name }}</span>
                        <span class="kr-brand__sub" :lang="s.name_local ? localLang : undefined">{{ brandSub }}</span>
                    </span>
                </a>
                <nav class="kr-nav kr-desk" aria-label="Sections">
                    <a v-if="s.products.length" href="#products">{{ t('navProducts') }}</a>
                    <a v-if="s.services.length" href="#services">{{ t('navServices') }}</a>
                    <a href="#visit">{{ t('navVisit') }}</a>
                </nav>
                <a v-if="s.contact.tel_link" :href="s.contact.tel_link" class="kr-btn kr-btn--cream kr-desk" @click="tap('call')">{{ t('callNumber', { phone: prettyPhone(phone) }) }}</a>
                <details class="kr-menu kr-mob">
                    <summary :aria-label="t('openMenu')">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"></path></svg>
                    </summary>
                    <nav class="kr-menu__list">
                        <a v-if="s.products.length" href="#products">{{ t('navProducts') }}</a>
                        <a v-if="s.services.length" href="#services">{{ t('navServices') }}</a>
                        <a href="#visit">{{ t('navVisit') }}</a>
                        <a href="#enquire">{{ t('enquireTitle') }}</a>
                    </nav>
                </details>
            </div>
        </header>

        <section id="top" class="kr-hero">
            <div class="kr-wrap kr-hero__grid" :class="{ solo: !hasSide }">
                <div class="kr-hero__copy">
                    <p v-if="s.since_year" class="kr-kicker" :lang="s.locale === 'en' ? localLang : undefined">{{ s.locale === 'en' ? subFor('sinceLine', { year: s.since_year }) : t('sinceLine', { year: s.since_year }) }}</p>
                    <p v-else class="kr-kicker">{{ [s.type.label, place].filter(Boolean).join(' · ') }}</p>
                    <h1 class="kr-h1">
                        <template v-if="s.tagline"><span class="kr-vh">{{ s.name }}: </span>{{ s.tagline }}</template>
                        <template v-else>{{ s.name }}</template>
                    </h1>
                    <p v-if="s.about" class="kr-lead">{{ s.about }}</p>
                    <div class="kr-cta">
                        <a v-if="s.contact.whatsapp_link" :href="s.contact.whatsapp_link" class="kr-btn kr-btn--acc kr-btn--lg" @click="tap('whatsapp')">
                            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4a8 8 0 0 0-6.9 12L4 20l4.1-1.1A8 8 0 1 0 12 4Z"></path></svg>
                            {{ t('askStock') }}
                        </a>
                        <a v-if="s.contact.tel_link" :href="s.contact.tel_link" class="kr-btn kr-btn--line kr-btn--lg" @click="tap('call')">{{ t('callShop') }}</a>
                    </div>
                </div>
                <div v-if="hasSide" class="kr-hero__side">
                    <img v-if="s.cover_url" :src="s.cover_url" :alt="s.name" class="kr-hero__img" />
                    <div v-if="s.offer" class="kr-offer">
                        <span class="kr-offer__tag">{{ t('offer') }}<template v-if="s.offer.ends_on"> · {{ t('offerTill', { date: s.offer.ends_on }) }}</template></span>
                        <b>{{ s.offer.title }}</b>
                        <span v-if="s.offer.detail" class="kr-offer__detail">{{ s.offer.detail }}</span>
                    </div>
                    <div v-if="hoursCard" class="kr-today">
                        <div class="kr-today__head">
                            <b>{{ t('todayTitle') }}</b>
                            <span v-if="s.open_now" class="kr-status" :class="{ closed: !s.open_now.open }"><i></i>{{ s.open_now.label }}</span>
                        </div>
                        <div v-for="h in s.hours" :key="h.days" class="kr-today__row">
                            <span>{{ h.days }}</span><b>{{ h.time }}</b>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section v-if="s.products.length" id="products" class="kr-sec kr-sec--paper">
            <div class="kr-wrap kr-stack">
                <div class="kr-title">
                    <h2 class="kr-h2">{{ t('productsTitle') }}</h2>
                    <span v-if="sub('productsTitle')" :lang="localLang">{{ sub('productsTitle') }}</span>
                </div>
                <div class="kr-grid3">
                    <article v-for="p in s.products" :key="p.id" class="kr-card kr-product">
                        <div v-if="p.image_url" class="kr-product__img">
                            <img :src="p.image_url" :alt="p.name" loading="lazy" />
                        </div>
                        <div class="kr-product__head">
                            <span v-if="!p.image_url" class="kr-product__icon" aria-hidden="true">
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21V9"></path><path d="M12 13c-4 0-6.5-2.5-6.5-6 4 0 6.5 2.5 6.5 6z"></path><path d="M12 10c4 0 6.5-2.5 6.5-6-4 0-6.5 2.5-6.5 6z"></path></svg>
                            </span>
                            <h3 class="kr-h3">{{ p.name }}</h3>
                            <span v-if="p.category" class="kr-product__cat">{{ p.category }}</span>
                        </div>
                        <p v-if="p.description" class="kr-body">{{ p.description }}</p>
                        <div v-if="p.price || p.offer" class="kr-product__foot">
                            <span v-if="p.price" class="kr-product__price">{{ p.price }} <s v-if="p.mrp">{{ p.mrp }}</s></span>
                            <span v-if="p.offer" class="kr-pill">{{ p.offer }}</span>
                        </div>
                    </article>
                </div>
            </div>
        </section>

        <section v-if="s.highlights.length" class="kr-sec">
            <div class="kr-wrap kr-stack">
                <div class="kr-title">
                    <h2 class="kr-h2">{{ t('whyTitle') }}</h2>
                    <span v-if="sub('whyTitle')" :lang="localLang">{{ sub('whyTitle') }}</span>
                </div>
                <div class="kr-grid3">
                    <div v-for="(h, i) in s.highlights" :key="h.title" class="kr-season" :class="`c${i % 3}`">
                        <h3 class="kr-season__h">{{ h.title }}</h3>
                        <p>{{ h.text }}</p>
                    </div>
                </div>
            </div>
        </section>

        <section v-if="s.services.length" id="services" class="kr-sec kr-sec--green">
            <div class="kr-wrap kr-side">
                <div class="kr-title">
                    <h2 class="kr-h2">{{ t('servicesTitle') }}</h2>
                    <span v-if="sub('servicesTitle')" :lang="localLang">{{ sub('servicesTitle') }}</span>
                </div>
                <div class="kr-svc">
                    <div v-for="row in s.services" :key="row.name" class="kr-svc__item">
                        <div class="kr-svc__top">
                            <h3 class="kr-h3">{{ row.name }}</h3>
                            <span v-if="row.price" class="kr-svc__price">{{ row.price }}</span>
                        </div>
                        <p v-if="row.detail">{{ row.detail }}</p>
                    </div>
                </div>
            </div>
        </section>

        <section v-if="s.steps.length" class="kr-sec">
            <div class="kr-wrap kr-stack">
                <div class="kr-title">
                    <h2 class="kr-h2">{{ t('stepsTitle') }}</h2>
                    <span v-if="sub('stepsTitle')" :lang="localLang">{{ sub('stepsTitle') }}</span>
                </div>
                <ol class="kr-steps">
                    <li v-for="(st, i) in s.steps" :key="i" class="kr-step">
                        <span class="kr-step__no">{{ i + 1 }}</span>
                        <div>
                            <h3 class="kr-h3">{{ st.title }}</h3>
                            <p class="kr-body">{{ st.text }}</p>
                        </div>
                    </li>
                </ol>
            </div>
        </section>

        <section v-if="s.brands.length" class="kr-brands">
            <div class="kr-wrap kr-brands__in">
                <h2 class="kr-brands__h">{{ t('brandsTitle') }}</h2>
                <span v-for="b in s.brands" :key="b" class="kr-brands__b">{{ b }}</span>
            </div>
        </section>

        <section v-if="s.gallery.length >= 3" class="kr-sec">
            <div class="kr-wrap kr-stack">
                <h2 class="kr-h2">{{ t('photosTitle') }}</h2>
                <div class="kr-gallery">
                    <figure v-for="(g, i) in s.gallery" :key="i">
                        <img :src="g.url" :alt="g.caption || s.name" loading="lazy" />
                        <figcaption v-if="g.caption">{{ g.caption }}</figcaption>
                    </figure>
                </div>
            </div>
        </section>

        <section v-if="s.reviews.length" class="kr-sec" :class="{ 'kr-sec--tight': s.gallery.length >= 3 || (s.steps.length && !s.brands.length) }">
            <div class="kr-wrap kr-stack">
                <div class="kr-row">
                    <div class="kr-title">
                        <h2 class="kr-h2">{{ t('reviewsTitle') }}</h2>
                        <span v-if="sub('reviewsTitle')" :lang="localLang">{{ sub('reviewsTitle') }}</span>
                    </div>
                    <span v-if="s.rating" class="kr-soft">{{ t('reviewsOn', { value: s.rating.value, source: s.rating.source, count: s.rating.count }) }}</span>
                </div>
                <div class="kr-grid3">
                    <figure v-for="(r, i) in s.reviews" :key="i" class="kr-card kr-review">
                        <div class="kr-stars" role="img" :aria-label="`${r.rating}/5`">
                            <svg v-for="(on, k) in stars(r.rating)" :key="k" width="15" height="15" viewBox="0 0 24 24" :class="{ on }" aria-hidden="true"><path fill="currentColor" d="M12 3.5l2.6 5.4 5.9.8-4.3 4.1 1 5.8L12 16.9 6.8 19.6l1-5.8L3.5 9.7l5.9-.8z"></path></svg>
                        </div>
                        <blockquote>“{{ r.text }}”</blockquote>
                        <figcaption class="kr-soft"><b>{{ r.name }}</b> · {{ r.source }} · {{ r.when }}</figcaption>
                    </figure>
                </div>
            </div>
        </section>

        <section id="enquire" class="kr-sec kr-sec--paper">
            <div class="kr-wrap kr-enq">
                <div class="kr-title kr-enq__copy">
                    <h2 class="kr-h2">{{ t('enquireTitle') }}</h2>
                    <span v-if="sub('enquireTitle')" :lang="localLang">{{ sub('enquireTitle') }}</span>
                    <p class="kr-body">{{ t('enquireText') }}</p>
                </div>
                <SiteEnquiry :site="s" :t="t" />
            </div>
        </section>

        <section id="visit" class="kr-sec">
            <div class="kr-wrap kr-visit" :class="{ solo: !s.faqs.length }">
                <div class="kr-stack kr-stack--sm">
                    <div class="kr-title">
                        <h2 class="kr-h2">{{ t('visitTitle') }}</h2>
                        <span v-if="sub('visitTitle')" :lang="localLang">{{ sub('visitTitle') }}</span>
                    </div>
                    <div v-if="s.address.lat && s.address.lng" class="kr-map">
                        <SiteMap :lat="s.address.lat" :lng="s.address.lng" :label="`${s.name}, ${place}`" />
                    </div>
                    <span class="kr-addr">
                        <b>{{ s.address.line }}</b>
                        <span v-if="s.address.landmark" class="kr-soft">{{ t('landmark') }}: {{ s.address.landmark }}</span>
                    </span>
                    <a v-if="s.address.directions_url" :href="s.address.directions_url" class="kr-btn kr-btn--acc kr-self" target="_blank" rel="noopener" @click="tap('directions')">{{ t('directions') }}</a>
                    <div v-if="s.hours.length">
                        <div v-for="h in s.hours" :key="h.days" class="kr-hours__row">
                            <span class="kr-soft">{{ h.days }}</span><span>{{ h.time }}</span>
                        </div>
                    </div>
                </div>
                <div v-if="s.faqs.length" class="kr-stack kr-stack--sm">
                    <h2 class="kr-h2">{{ t('faqTitle') }}</h2>
                    <details v-for="(f, i) in s.faqs" :key="i" class="kr-faq" :open="i === 0">
                        <summary>{{ f.q }}</summary>
                        <p class="kr-body">{{ f.a }}</p>
                    </details>
                </div>
            </div>
        </section>

        <footer class="kr-foot">
            <div class="kr-wrap kr-foot__in">
                <span>
                    <b class="kr-foot__name">{{ s.name }}</b>
                    <template v-if="s.name_local"> ({{ s.name_local }})</template>
                    <template v-if="s.address.line"> · {{ s.address.line }}</template>
                    <template v-if="phone"> · +91 {{ prettyPhone(phone) }}</template>
                </span>
                <span class="kr-foot__links">
                    <a v-if="s.socials.instagram" :href="s.socials.instagram" rel="noopener" target="_blank">Instagram</a>
                    <a v-if="s.socials.facebook" :href="s.socials.facebook" rel="noopener" target="_blank">Facebook</a>
                    <a v-if="s.socials.youtube" :href="s.socials.youtube" rel="noopener" target="_blank">YouTube</a>
                    <a v-if="s.feedback_url" :href="s.feedback_url">{{ t('rateUs') }}</a>
                    <span>{{ t('allRights', { year, name: s.name }) }}</span>
                    <a href="/" class="kr-made">{{ t('madeWith') }}</a>
                </span>
            </div>
        </footer>

        <div v-if="hasContact" class="kr-sticky kr-mob">
            <a v-if="s.contact.tel_link" :href="s.contact.tel_link" class="kr-btn kr-btn--line" @click="tap('call')">
                {{ t('call') }}<span v-if="s.locale === 'en'" :lang="localLang" class="kr-sticky__local">· {{ WORDS.callLocal![localLang] }}</span>
            </a>
            <a v-if="s.contact.whatsapp_link" :href="s.contact.whatsapp_link" class="kr-btn kr-btn--acc" @click="tap('whatsapp')">{{ t('whatsapp') }}</a>
        </div>
    </div>
</template>

<style scoped>
.kr {
    --bg: #f4eedc;
    --paper: #fffdf6;
    --fg: #2a2215;
    --body: #4a402c;
    --soft: #5e5442;
    --line: #e4dac0;
    --line2: #8a7a55;
    --acc: #3f6212;
    --acc-line: #5c7f2c;
    --soil: #5b3a1e;
    --sand: #e2c99a;
    --px: 56px;
    --sec: 88px;
    --head: Martel, Hind, 'Noto Sans Devanagari', serif;
    background: var(--bg);
    color: var(--fg);
    font: 400 17px/1.6 Hind, 'Noto Sans Devanagari', system-ui, sans-serif;
    min-height: 100vh;
    -webkit-font-smoothing: antialiased;
    --se-bg: #ffffff;
    --se-fg: var(--fg);
    --se-muted: var(--soft);
    --se-line: #d9cda8;
    --se-acc: var(--acc);
    --se-acc-fg: #ffffff;
    --se-radius: 10px;
}
.kr a {
    color: inherit;
}
.kr p {
    margin: 0;
}
.kr-wrap {
    max-width: 1240px;
    margin: 0 auto;
    padding: 0 var(--px);
    box-sizing: border-box;
}
.kr-vh {
    position: absolute;
    width: 1px;
    height: 1px;
    overflow: hidden;
    clip: rect(0 0 0 0);
    white-space: nowrap;
}
.kr-soft {
    color: var(--soft);
    font-size: 15px;
}
.kr-body {
    color: var(--body);
    font-size: 16px;
    line-height: 1.6;
}
.kr-stack {
    display: flex;
    flex-direction: column;
    gap: 30px;
}
.kr-stack--sm {
    gap: 16px;
}
.kr-row {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: flex-end;
    gap: 12px 16px;
}
.kr-h1 {
    margin: 0;
    font: 800 clamp(34px, 4vw, 56px) / 1.18 var(--head);
    letter-spacing: -0.01em;
    text-wrap: balance;
}
.kr-h2 {
    margin: 0;
    font: 800 clamp(28px, 2.7vw, 38px) / 1.25 var(--head);
}
.kr-h3 {
    margin: 0;
    font: 700 19px/1.3 Hind, 'Noto Sans Devanagari', sans-serif;
}
.kr-title {
    display: flex;
    flex-direction: column;
    gap: 4px;
}
.kr-title > span {
    font-weight: 500;
    font-size: 16px;
    line-height: 1.4;
    color: var(--soft);
}

/* header */
.kr-head {
    background: var(--acc);
    color: #fff;
    position: sticky;
    top: 0;
    z-index: 10;
}
.kr-head__in {
    display: flex;
    align-items: center;
    gap: 24px;
    padding-top: 12px;
    padding-bottom: 12px;
}
.kr-brand {
    display: flex;
    align-items: center;
    gap: 12px;
    text-decoration: none;
    min-width: 0;
}
.kr-logo {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    object-fit: cover;
    flex-shrink: 0;
}
.kr-brand__txt {
    display: flex;
    flex-direction: column;
    gap: 1px;
    min-width: 0;
}
.kr-brand__name {
    font-weight: 700;
    font-size: 19px;
    line-height: 1.15;
}
.kr-brand__sub {
    font-weight: 500;
    font-size: 13.5px;
    line-height: 1.25;
    color: #dde8c9;
}
.kr-nav {
    display: flex;
    gap: 24px;
    margin-left: auto;
    font-weight: 500;
    font-size: 16px;
}
.kr-nav a {
    color: #fff;
    text-decoration: none;
}
.kr-nav a:hover {
    text-decoration: underline;
    text-underline-offset: 4px;
}
.kr-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 9px;
    height: 48px;
    padding: 0 20px;
    border-radius: 10px;
    text-decoration: none;
    font: 600 16px/1 Hind, 'Noto Sans Devanagari', sans-serif;
    white-space: nowrap;
}
.kr-btn--lg {
    height: 56px;
    padding: 0 24px;
    font-size: 17px;
}
.kr-btn--acc {
    background: var(--acc);
    color: #fff !important;
}
.kr-btn--acc:hover {
    background: #4d7716;
}
.kr-btn--line {
    border: 1.5px solid var(--line2);
    color: var(--fg);
}
.kr-btn--line:hover {
    background: rgba(138, 122, 85, 0.1);
}
.kr-btn--cream {
    background: var(--bg);
    color: var(--fg) !important;
}
.kr-self {
    align-self: flex-start;
}
.kr-menu {
    margin-left: auto;
    position: relative;
}
.kr-menu summary {
    list-style: none;
    width: 44px;
    height: 44px;
    border-radius: 8px;
    border: 1px solid var(--acc-line);
    display: grid;
    place-items: center;
    cursor: pointer;
}
.kr-menu summary::-webkit-details-marker {
    display: none;
}
.kr-menu__list {
    position: absolute;
    right: 0;
    top: 52px;
    background: var(--paper);
    color: var(--fg);
    border: 1px solid var(--line);
    border-radius: 12px;
    padding: 6px;
    display: flex;
    flex-direction: column;
    min-width: 220px;
    box-shadow: 0 12px 30px rgba(42, 34, 21, 0.15);
}
.kr-menu__list a {
    padding: 12px 14px;
    border-radius: 8px;
    text-decoration: none;
    font-weight: 500;
}
.kr-menu__list a:hover {
    background: var(--bg);
}

/* hero */
.kr-hero {
    padding: 72px 0 88px;
}
.kr-hero__grid {
    display: grid;
    grid-template-columns: minmax(0, 1.2fr) minmax(0, 1fr);
    gap: 64px;
    align-items: center;
}
.kr-hero__grid.solo {
    grid-template-columns: minmax(0, 1fr);
    max-width: 860px;
}
.kr-hero__copy {
    display: flex;
    flex-direction: column;
    gap: 20px;
}
.kr-kicker {
    font-weight: 600;
    font-size: 17px;
    line-height: 1.4;
    color: var(--acc);
}
.kr-lead {
    font-size: 18px;
    color: var(--body);
    max-width: 560px;
}
.kr-cta {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
}
.kr-hero__side {
    display: flex;
    flex-direction: column;
    gap: 14px;
}
.kr-hero__img {
    width: 100%;
    height: 320px;
    object-fit: cover;
    border-radius: 16px;
    display: block;
}
.kr-offer {
    background: var(--soil);
    color: var(--bg);
    border-radius: 14px;
    padding: 20px 22px;
    display: flex;
    flex-direction: column;
    gap: 6px;
}
.kr-offer__tag {
    font-weight: 600;
    font-size: 13.5px;
    line-height: 1.2;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    color: var(--sand);
}
.kr-offer b {
    font-weight: 600;
    font-size: 19px;
    line-height: 1.4;
}
.kr-offer__detail {
    font-size: 15.5px;
    line-height: 1.45;
    color: var(--sand);
}
.kr-today {
    background: var(--paper);
    border: 1px solid var(--line);
    border-radius: 16px;
    padding: 20px 22px;
    display: flex;
    flex-direction: column;
}
.kr-today__head {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: center;
    gap: 8px 12px;
    padding-bottom: 10px;
}
.kr-today__head b {
    font: 800 20px/1.3 var(--head);
}
.kr-status {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    font-weight: 600;
    font-size: 14px;
    line-height: 1;
    padding: 7px 11px;
    border-radius: 99px;
    background: #e8f0d8;
    color: var(--acc);
}
.kr-status i {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: currentColor;
}
.kr-status.closed {
    background: #f7e3dc;
    color: #9a3412;
}
.kr-today__row {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    padding: 11px 0;
    border-top: 1px solid var(--line);
    font-size: 16px;
}
.kr-today__row span {
    color: var(--soft);
}
.kr-today__row b {
    font-weight: 600;
    text-align: right;
}

/* sections */
.kr-sec {
    padding: var(--sec) 0;
}
.kr-sec--tight {
    padding-top: 0;
}
.kr-sec--paper {
    background: var(--paper);
}
.kr-sec--green {
    background: var(--acc);
    color: #fff;
}
.kr-sec--green .kr-title > span {
    color: #dde8c9;
}
.kr-grid3 {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 14px;
}
.kr-card {
    border: 1px solid var(--line);
    border-radius: 16px;
    background: #fff;
}
.kr-product {
    padding: 22px;
    display: flex;
    flex-direction: column;
    gap: 10px;
    overflow: hidden;
}
.kr-product__img {
    margin: -22px -22px 4px;
    aspect-ratio: 16 / 10;
}
.kr-product__img img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.kr-product__head {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px 12px;
}
.kr-product__head .kr-h3 {
    flex: 1;
    min-width: 0;
}
.kr-product__icon {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: #e8f0d8;
    color: var(--acc);
    display: grid;
    place-items: center;
    flex-shrink: 0;
}
.kr-product:nth-child(3n + 2) .kr-product__icon {
    background: #f1e4c8;
    color: var(--soil);
}
.kr-product__cat {
    font-weight: 500;
    font-size: 15px;
    color: var(--acc);
}
.kr-product__foot {
    margin-top: auto;
    padding-top: 10px;
    border-top: 1px dashed var(--line);
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
}
.kr-product__price {
    font-weight: 700;
    font-size: 18px;
}
.kr-product__price s {
    font-weight: 400;
    font-size: 14px;
    color: var(--soft);
}
.kr-pill {
    font-weight: 600;
    font-size: 13px;
    line-height: 1;
    padding: 7px 10px;
    border-radius: 99px;
    background: var(--soil);
    color: var(--bg);
}
.kr-season {
    border-radius: 16px;
    padding: 24px;
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.kr-season.c0 {
    background: var(--acc);
    color: #fff;
}
.kr-season.c1 {
    background: var(--soil);
    color: var(--bg);
}
.kr-season.c2 {
    background: var(--sand);
    color: var(--fg);
}
.kr-season__h {
    margin: 0;
    font: 800 22px/1.3 var(--head);
}
.kr-season p {
    font-size: 16px;
    line-height: 1.55;
    opacity: 0.92;
}
.kr-side {
    display: grid;
    grid-template-columns: 320px minmax(0, 1fr);
    gap: 64px;
}
.kr-svc {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0 28px;
}
.kr-svc__item {
    padding: 20px 0;
    border-top: 1px solid var(--acc-line);
    display: flex;
    flex-direction: column;
    gap: 6px;
}
.kr-svc__top {
    display: flex;
    justify-content: space-between;
    align-items: baseline;
    gap: 12px;
}
.kr-svc__price {
    font-weight: 600;
    font-size: 16px;
    color: #f4eedc;
    white-space: nowrap;
}
.kr-svc__item p {
    font-size: 16px;
    line-height: 1.55;
    color: #e4edd6;
}
.kr-steps {
    margin: 0;
    padding: 0;
    list-style: none;
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
    gap: 14px;
}
.kr-step {
    display: flex;
    gap: 16px;
    align-items: flex-start;
    padding: 20px;
    border-radius: 16px;
    background: var(--paper);
    border: 1px solid var(--line);
}
.kr-step > div {
    display: flex;
    flex-direction: column;
    gap: 6px;
}
.kr-step__no {
    width: 44px;
    height: 44px;
    border-radius: 50%;
    flex-shrink: 0;
    display: grid;
    place-items: center;
    background: var(--acc);
    color: #fff;
    font: 800 20px/1 var(--head);
}
.kr-brands {
    border-top: 1px solid var(--line);
    border-bottom: 1px solid var(--line);
    background: var(--paper);
}
.kr-brands__in {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 10px;
    padding-top: 22px;
    padding-bottom: 22px;
}
.kr-brands__h {
    margin: 0 10px 0 0;
    font-weight: 600;
    font-size: 15px;
    color: var(--soft);
}
.kr-brands__b {
    font-weight: 600;
    font-size: 15px;
    line-height: 1;
    padding: 9px 13px;
    border-radius: 99px;
    border: 1px solid var(--line);
    background: #fff;
}
.kr-gallery {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
    gap: 12px;
}
.kr-gallery figure {
    margin: 0;
    aspect-ratio: 4 / 3;
    border-radius: 16px;
    overflow: hidden;
    position: relative;
}
.kr-gallery img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.kr-gallery figcaption {
    position: absolute;
    left: 12px;
    bottom: 12px;
    font-size: 13px;
    line-height: 1;
    background: var(--bg);
    padding: 7px 10px;
    border-radius: 99px;
}
.kr-review {
    margin: 0;
    padding: 22px;
    background: var(--paper);
    display: flex;
    flex-direction: column;
    gap: 12px;
}
.kr-review blockquote {
    margin: 0;
    font-size: 16.5px;
    line-height: 1.6;
}
.kr-review figcaption {
    margin-top: auto;
    font-size: 14px;
}
.kr-review b {
    color: var(--fg);
    font-weight: 600;
}
.kr-stars {
    display: flex;
    gap: 3px;
    color: #d9cda8;
}
.kr-stars .on {
    color: #b7791f;
}
.kr-enq {
    display: grid;
    grid-template-columns: minmax(0, 0.8fr) minmax(0, 1.2fr);
    gap: 64px;
    align-items: start;
}
.kr-enq__copy {
    gap: 8px;
}
.kr-enq__copy .kr-body {
    margin-top: 6px;
}
.kr-visit {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
    gap: 64px;
}
.kr-visit.solo {
    grid-template-columns: minmax(0, 1fr);
    max-width: 820px;
}
.kr-map {
    height: 300px;
    border-radius: 16px;
    overflow: hidden;
    border: 1px solid var(--line);
}
.kr-addr {
    display: flex;
    flex-direction: column;
    gap: 4px;
    font-size: 16px;
    line-height: 1.5;
}
.kr-addr b {
    font-weight: 600;
}
.kr-hours__row {
    display: flex;
    justify-content: space-between;
    gap: 16px;
    padding: 11px 0;
    border-bottom: 1px solid var(--line);
    font-size: 16px;
}
.kr-faq {
    background: var(--paper);
    border: 1px solid var(--line);
    border-radius: 12px;
    padding: 16px 18px;
}
.kr-faq summary {
    font-weight: 600;
    font-size: 16.5px;
    line-height: 1.4;
    cursor: pointer;
}
.kr-faq summary::marker {
    color: var(--acc);
}
.kr-faq p {
    margin-top: 10px;
    font-size: 15.5px;
}

.kr-foot {
    background: var(--fg);
    color: #d9cda8;
    padding: 32px 0 40px;
    font-size: 14.5px;
    line-height: 1.6;
}
.kr-foot__in {
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.kr-foot__name {
    color: #fff;
}
.kr-foot__links {
    display: flex;
    flex-wrap: wrap;
    gap: 8px 18px;
}
.kr-foot__links a {
    color: #fff;
}
.kr-made {
    text-decoration: none;
    opacity: 0.75;
}

.kr-sticky {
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
.kr-sticky .kr-btn {
    height: 52px;
}
.kr-sticky__local {
    margin-left: -3px;
}

.kr-mob {
    display: none;
}
@media (max-width: 1000px) {
    .kr-grid3 {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .kr-side {
        grid-template-columns: minmax(0, 1fr);
        gap: 24px;
    }
}
@media (max-width: 760px) {
    .kr {
        --px: 20px;
        --sec: 64px;
    }
    .kr-desk {
        display: none !important;
    }
    .kr-mob {
        display: block;
    }
    .kr-sticky.kr-mob {
        display: grid;
    }
    .kr-brand__name {
        font-size: 17px;
    }
    .kr-hero {
        padding: 36px 0 56px;
    }
    .kr-hero__grid,
    .kr-visit,
    .kr-enq {
        grid-template-columns: minmax(0, 1fr);
        gap: 28px;
    }
    .kr-hero__img {
        height: 220px;
    }
    .kr-grid3,
    .kr-svc {
        grid-template-columns: minmax(0, 1fr);
    }
    .kr-map {
        height: 220px;
    }
    .kr-foot {
        padding-bottom: 28px;
    }
}
</style>
