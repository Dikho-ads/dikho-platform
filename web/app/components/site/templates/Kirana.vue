<script setup lang="ts">
// Kirana: grocery & daily needs (design canvas t12). Warm cream, green and amber, Figtree.
import { prettyPhone, stars, trackTap, useSiteCopy, type PublicSite } from '~/utils/site';

const props = defineProps<{ site: PublicSite }>();
const s = computed(() => props.site);

const t = useSiteCopy(props.site, {
    sendList: { en: 'Send your list on WhatsApp', hi: 'WhatsApp पर अपनी लिस्ट भेजें', mr: 'WhatsApp वर तुमची यादी पाठवा' },
    sendListShort: { en: 'Send list', hi: 'लिस्ट भेजें', mr: 'यादी पाठवा' },
    orderWa: { en: 'Order on WhatsApp', hi: 'WhatsApp पर ऑर्डर करें', mr: 'WhatsApp वर ऑर्डर करा' },
    howTitle: { en: 'How ordering works', hi: 'ऑर्डर कैसे होता है', mr: 'ऑर्डर कसा होतो' },
    offersTitle: { en: 'This week’s offers', hi: 'इस हफ़्ते के ऑफ़र', mr: 'या आठवड्याच्या ऑफर' },
    whileStocks: { en: 'while stocks last', hi: 'स्टॉक रहने तक', mr: 'स्टॉक असेपर्यंत' },
    mrp: { en: 'MRP {mrp}', hi: 'MRP {mrp}', mr: 'MRP {mrp}' },
    shopTitle: { en: 'Everything for the house', hi: 'घर का सारा सामान', mr: 'घरासाठी सगळं काही' },
    moreTitle: { en: 'More from the shelves', hi: 'और भी सामान', mr: 'आणखी सामान' },
    brandsTitle: { en: 'Brands on our shelves', hi: 'हमारी दुकान के ब्रांड', mr: 'आमच्या दुकानातले ब्रँड' },
    deliveryTitle: { en: 'Home delivery', hi: 'घर तक डिलीवरी', mr: 'घरपोच डिलिव्हरी' },
    deliveryText: { en: 'Send your list and we will pack it and bring it to your door. Pay by UPI or cash on delivery.', hi: 'अपनी लिस्ट भेजें, हम पैक करके घर तक पहुँचाएँगे। UPI या कैश से भुगतान करें।', mr: 'तुमची यादी पाठवा, आम्ही पॅक करून घरी पोहोचवू. UPI किंवा रोख पैसे द्या.' },
    navOffers: { en: 'Offers', hi: 'ऑफ़र', mr: 'ऑफर' },
    navShop: { en: 'Categories', hi: 'सामान', mr: 'सामान' },
    navDelivery: { en: 'Delivery', hi: 'डिलीवरी', mr: 'डिलिव्हरी' },
    navVisit: { en: 'Store', hi: 'दुकान', mr: 'दुकान' },
    visitTitle: { en: 'Visit the store', hi: 'दुकान पर आएँ', mr: 'दुकानात या' },
    items: { en: '{a}, {b} and more', hi: '{a}, {b} और बहुत कुछ', mr: '{a}, {b} आणि बरंच काही' },
    oneItem: { en: '{a}', hi: '{a}', mr: '{a}' },
});

const TILES = ['#F6EBD3', '#FDF0D0', '#EEF5FB', '#E5F2E6', '#FBE9C9', '#F1ECF7', '#E6EEF8', '#FCE9DF'];
const place = computed(() => [s.value.address.area, s.value.address.city].filter(Boolean).join(', '));
const eyebrow = computed(() => [s.value.type.label, s.value.address.city].filter(Boolean).join(' · '));
const phone = computed(() => s.value.contact.phone || s.value.contact.whatsapp);
const hasContact = computed(() => !!(s.value.contact.tel_link || s.value.contact.whatsapp_link));
const offerItems = computed(() => s.value.products.filter((p) => p.mrp || p.offer));
const shelfItems = computed(() => (offerItems.value.length ? s.value.products.filter((p) => !p.mrp && !p.offer) : s.value.products));
const cats = computed(() => {
    const map = new Map<string, string[]>();
    for (const p of s.value.products) if (p.category) map.set(p.category, [...(map.get(p.category) ?? []), p.name]);
    return [...map.entries()].map(([name, names], i) => ({
        name,
        text: names.length > 1 ? t('items', { a: names[0], b: names[1] }) : t('oneItem', { a: names[0] }),
        bg: TILES[i % TILES.length],
    }));
});
const tileBg = (i: number) => TILES[i % TILES.length];
const year = new Date().getFullYear();
const tap = (kind: 'call' | 'whatsapp' | 'directions') => trackTap(s.value.slug, kind);
</script>

<template>
    <div class="ki">
        <div v-if="s.offer || s.open_now" class="ki-top">
            <template v-if="s.offer"><b>{{ s.offer.title }}</b><template v-if="s.offer.detail"> · {{ s.offer.detail }}</template><template v-if="s.offer.ends_on"> · {{ t('offerTill', { date: s.offer.ends_on }) }}</template></template>
            <template v-else-if="s.open_now">{{ s.open_now.label }}</template>
        </div>

        <header class="ki-head">
            <div class="ki-wrap ki-head__in">
                <a href="#top" class="ki-brand">
                    <img v-if="s.logo_url" :src="s.logo_url" :alt="''" class="ki-logo" width="42" height="42" />
                    <span v-else class="ki-logo ki-logo--mark" aria-hidden="true">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 5h2l2 10h10l2-7H7"></path><circle cx="9.5" cy="19" r="1.3"></circle><circle cx="17" cy="19" r="1.3"></circle></svg>
                    </span>
                    <span class="ki-brand__txt">
                        <span class="ki-brand__name">{{ s.name }}</span>
                        <span v-if="eyebrow" class="ki-brand__sub">{{ eyebrow }}</span>
                    </span>
                </a>
                <nav class="ki-nav ki-desk" aria-label="Sections">
                    <a v-if="offerItems.length" href="#offers">{{ t('navOffers') }}</a>
                    <a v-if="cats.length" href="#shop">{{ t('navShop') }}</a>
                    <a v-if="s.services.length" href="#delivery">{{ t('navDelivery') }}</a>
                    <a href="#visit">{{ t('navVisit') }}</a>
                </nav>
                <a v-if="s.contact.whatsapp_link" :href="s.contact.whatsapp_link" class="ki-btn ki-btn--acc ki-desk" @click="tap('whatsapp')">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4a8 8 0 0 0-6.9 12L4 20l4.1-1.1A8 8 0 1 0 12 4Z"></path></svg>
                    {{ t('orderWa') }}
                </a>
                <details class="ki-menu ki-mob">
                    <summary :aria-label="t('openMenu')">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"></path></svg>
                    </summary>
                    <nav class="ki-menu__list">
                        <a v-if="offerItems.length" href="#offers">{{ t('navOffers') }}</a>
                        <a v-if="cats.length" href="#shop">{{ t('navShop') }}</a>
                        <a v-if="s.services.length" href="#delivery">{{ t('navDelivery') }}</a>
                        <a href="#visit">{{ t('navVisit') }}</a>
                        <a href="#enquire">{{ t('enquireTitle') }}</a>
                    </nav>
                </details>
            </div>
        </header>

        <section id="top" class="ki-hero">
            <div class="ki-wrap ki-hero__grid" :class="{ solo: !s.steps.length }">
                <div class="ki-hero__copy">
                    <h1 class="ki-h1">
                        <template v-if="s.tagline"><span class="ki-vh">{{ s.name }}: </span>{{ s.tagline }}</template>
                        <template v-else>{{ s.name }}</template>
                    </h1>
                    <p v-if="s.about" class="ki-lead">{{ s.about }}</p>
                    <div class="ki-cta">
                        <a v-if="s.contact.whatsapp_link" :href="s.contact.whatsapp_link" class="ki-btn ki-btn--acc ki-btn--lg" @click="tap('whatsapp')">{{ t('sendList') }}</a>
                        <a v-if="s.contact.tel_link" :href="s.contact.tel_link" class="ki-btn ki-btn--line ki-btn--lg" @click="tap('call')">{{ t('callNumber', { phone: prettyPhone(phone) }) }}</a>
                    </div>
                </div>
                <div v-if="s.steps.length" class="ki-card">
                    <h2 class="ki-h3">{{ t('howTitle') }}</h2>
                    <ol class="ki-how">
                        <li v-for="(st, i) in s.steps" :key="i">
                            <span class="ki-how__no">{{ i + 1 }}</span>
                            <span class="ki-how__txt">
                                <b>{{ st.title }}</b>
                                <span class="ki-soft">{{ st.text }}</span>
                            </span>
                        </li>
                    </ol>
                </div>
            </div>
        </section>

        <div v-if="s.brands.length" class="ki-brands">
            <div class="ki-wrap ki-brands__in">
                <span class="ki-soft ki-small">{{ t('brandsTitle') }}</span>
                <span v-for="b in s.brands" :key="b" class="ki-brands__b">{{ b }}</span>
            </div>
        </div>

        <section v-if="offerItems.length" id="offers" class="ki-sec ki-sec--sun">
            <div class="ki-wrap ki-stack">
                <div class="ki-row">
                    <h2 class="ki-h2">{{ t('offersTitle') }}</h2>
                    <span v-if="s.offer?.ends_on" class="ki-sunnote">{{ t('offerTill', { date: s.offer.ends_on }) }} · {{ t('whileStocks') }}</span>
                </div>
                <div class="ki-products">
                    <article v-for="(p, i) in offerItems" :key="p.id" class="ki-product">
                        <div class="ki-product__img" :style="p.image_url ? undefined : { background: tileBg(i) }">
                            <img v-if="p.image_url" :src="p.image_url" :alt="p.name" loading="lazy" />
                            <span v-else class="ki-product__ph" aria-hidden="true">{{ p.name.slice(0, 1) }}</span>
                            <span v-if="p.offer" class="ki-product__tag">{{ p.offer }}</span>
                        </div>
                        <h3 class="ki-product__name">{{ p.name }}</h3>
                        <p v-if="p.description" class="ki-soft ki-small">{{ p.description }}</p>
                        <div v-if="p.price" class="ki-product__price">
                            <span>{{ p.price }}</span>
                            <s v-if="p.mrp" class="ki-soft">{{ t('mrp', { mrp: p.mrp }) }}</s>
                        </div>
                    </article>
                </div>
            </div>
        </section>

        <section v-if="cats.length || shelfItems.length" id="shop" class="ki-sec">
            <div class="ki-wrap ki-stack">
                <h2 class="ki-h2">{{ t('shopTitle') }}</h2>
                <div v-if="cats.length" class="ki-cats">
                    <div v-for="c in cats" :key="c.name" class="ki-cat" :style="{ background: c.bg }">
                        <h3 class="ki-cat__name">{{ c.name }}</h3>
                        <span class="ki-cat__txt">{{ c.text }}</span>
                    </div>
                </div>
                <template v-if="shelfItems.length">
                    <h3 v-if="cats.length" class="ki-h3 ki-more">{{ t('moreTitle') }}</h3>
                    <div class="ki-products ki-products--plain">
                        <article v-for="(p, i) in shelfItems" :key="p.id" class="ki-product">
                            <div class="ki-product__img" :style="p.image_url ? undefined : { background: tileBg(i + 3) }">
                                <img v-if="p.image_url" :src="p.image_url" :alt="p.name" loading="lazy" />
                                <span v-else class="ki-product__ph" aria-hidden="true">{{ p.name.slice(0, 1) }}</span>
                            </div>
                            <span v-if="p.category" class="ki-soft ki-small">{{ p.category }}</span>
                            <h3 class="ki-product__name">{{ p.name }}</h3>
                            <p v-if="p.description" class="ki-soft ki-small">{{ p.description }}</p>
                            <div v-if="p.price" class="ki-product__price"><span>{{ p.price }}</span></div>
                        </article>
                    </div>
                </template>
            </div>
        </section>

        <section v-if="s.services.length" id="delivery" class="ki-sec ki-sec--green">
            <div class="ki-wrap ki-two">
                <div class="ki-stack ki-stack--s">
                    <h2 class="ki-h2">{{ t('deliveryTitle') }}</h2>
                    <p class="ki-green__p">{{ t('deliveryText') }}</p>
                    <a v-if="s.contact.whatsapp_link" :href="s.contact.whatsapp_link" class="ki-btn ki-btn--amber ki-btn--lg ki-self" @click="tap('whatsapp')">{{ t('sendList') }}</a>
                </div>
                <div class="ki-del">
                    <div v-for="row in s.services" :key="row.name" class="ki-del__c">
                        <span class="ki-del__k">{{ row.name }}</span>
                        <span v-if="row.detail" class="ki-del__v">{{ row.detail }}</span>
                        <span v-if="row.price" class="ki-del__p">{{ row.price }}</span>
                    </div>
                </div>
            </div>
        </section>

        <section v-if="s.highlights.length" class="ki-sec">
            <div class="ki-wrap ki-stack">
                <h2 class="ki-h2">{{ t('whyUs') }}</h2>
                <div class="ki-grid3">
                    <div v-for="h in s.highlights" :key="h.title" class="ki-hl">
                        <h3 class="ki-h3">{{ h.title }}</h3>
                        <p class="ki-soft">{{ h.text }}</p>
                    </div>
                </div>
            </div>
        </section>

        <section v-if="s.gallery.length >= 3" class="ki-sec ki-sec--sun">
            <div class="ki-wrap ki-stack">
                <h2 class="ki-h2">{{ t('gallery') }}</h2>
                <div class="ki-gallery">
                    <figure v-for="(g, i) in s.gallery" :key="i">
                        <img :src="g.url" :alt="g.caption || s.name" loading="lazy" />
                    </figure>
                </div>
            </div>
        </section>

        <section v-if="s.reviews.length" class="ki-sec">
            <div class="ki-wrap ki-stack">
                <div class="ki-row">
                    <h2 class="ki-h2">{{ t('reviews') }}</h2>
                    <span v-if="s.rating" class="ki-soft ki-strong">{{ t('reviewsOn', { value: s.rating.value, source: s.rating.source, count: s.rating.count }) }}</span>
                </div>
                <div class="ki-grid3">
                    <figure v-for="(r, i) in s.reviews" :key="i" class="ki-review">
                        <div class="ki-stars" role="img" :aria-label="`${r.rating}/5`">
                            <svg v-for="(on, k) in stars(r.rating)" :key="k" width="15" height="15" viewBox="0 0 24 24" :class="{ on }" aria-hidden="true"><path fill="currentColor" d="M12 3.5l2.6 5.4 5.9.8-4.3 4.1 1 5.8L12 16.9 6.8 19.6l1-5.8L3.5 9.7l5.9-.8z"></path></svg>
                        </div>
                        <blockquote>“{{ r.text }}”</blockquote>
                        <figcaption class="ki-soft ki-small"><b>{{ r.name }}</b> · {{ r.when }} · {{ r.source }}</figcaption>
                    </figure>
                </div>
            </div>
        </section>

        <section id="enquire" class="ki-sec ki-sec--sun">
            <div class="ki-wrap ki-enq">
                <div class="ki-stack ki-stack--s">
                    <h2 class="ki-h2">{{ t('enquireTitle') }}</h2>
                    <p class="ki-soft">{{ s.enquiry_prompt || t('enquireText') }}</p>
                </div>
                <SiteEnquiry :site="s" :t="t" class="ki-enq__form" />
            </div>
        </section>

        <section id="visit" class="ki-sec">
            <div class="ki-wrap ki-two" :class="{ solo: !s.faqs.length }">
                <div class="ki-stack ki-stack--s">
                    <h2 class="ki-h2">{{ t('visitTitle') }}</h2>
                    <div v-if="s.address.lat && s.address.lng" class="ki-map">
                        <SiteMap :lat="s.address.lat" :lng="s.address.lng" :label="`${s.name}, ${place}`" />
                    </div>
                    <span v-if="s.address.line" class="ki-addr">
                        <b>{{ s.address.line }}</b>
                        <span v-if="s.address.landmark" class="ki-soft">{{ t('landmark') }}: {{ s.address.landmark }}</span>
                    </span>
                    <a v-if="s.address.directions_url" :href="s.address.directions_url" class="ki-btn ki-btn--acc ki-self" target="_blank" rel="noopener" @click="tap('directions')">{{ t('directions') }}</a>
                    <div v-if="s.hours.length" class="ki-hours">
                        <div v-for="h in s.hours" :key="h.days" class="ki-hours__row">
                            <span class="ki-soft">{{ h.days }}</span><span>{{ h.time }}</span>
                        </div>
                    </div>
                </div>
                <div v-if="s.faqs.length" class="ki-stack ki-stack--s">
                    <h2 class="ki-h2">{{ t('faqs') }}</h2>
                    <div class="ki-faqs">
                        <details v-for="(f, i) in s.faqs" :key="i" class="ki-faq" :open="i === 0">
                            <summary>{{ f.q }}</summary>
                            <p class="ki-soft">{{ f.a }}</p>
                        </details>
                    </div>
                </div>
            </div>
        </section>

        <footer class="ki-foot">
            <div class="ki-wrap ki-foot__in">
                <span>
                    <b>{{ s.name }}</b>
                    <template v-if="s.address.line"> · {{ s.address.line }}</template>
                    <template v-if="phone"> · +91 {{ prettyPhone(phone) }}</template>
                </span>
                <span class="ki-foot__links">
                    <a v-if="s.socials.instagram" :href="s.socials.instagram" rel="noopener" target="_blank">Instagram</a>
                    <a v-if="s.socials.facebook" :href="s.socials.facebook" rel="noopener" target="_blank">Facebook</a>
                    <a v-if="s.socials.youtube" :href="s.socials.youtube" rel="noopener" target="_blank">YouTube</a>
                    <a v-if="s.feedback_url" :href="s.feedback_url">{{ t('rateUs') }}</a>
                    <span>{{ t('allRights', { year, name: s.name }) }}</span>
                    <a href="/" class="ki-made">{{ t('madeWith') }}</a>
                </span>
            </div>
        </footer>

        <div v-if="hasContact" class="ki-sticky ki-mob">
            <a v-if="s.contact.tel_link" :href="s.contact.tel_link" class="ki-btn ki-btn--line" @click="tap('call')">{{ t('call') }}</a>
            <a v-if="s.contact.whatsapp_link" :href="s.contact.whatsapp_link" class="ki-btn ki-btn--acc" @click="tap('whatsapp')">{{ t('sendListShort') }}</a>
        </div>
    </div>
</template>

<style scoped>
.ki {
    --bg: #fffdf5;
    --fg: #1a2e1f;
    --soft: #4d5e52;
    --line: #ece6d3;
    --line2: #c9d7c9;
    --green: #166534;
    --amber: #f59e0b;
    --sun: #fef3c7;
    --px: 56px;
    --sec: 88px;
    background: var(--bg);
    color: var(--fg);
    font: 400 16px/1.6 Figtree, 'Noto Sans Devanagari', system-ui, sans-serif;
    min-height: 100vh;
    -webkit-font-smoothing: antialiased;
    --se-bg: #ffffff;
    --se-fg: var(--fg);
    --se-muted: var(--soft);
    --se-line: var(--line2);
    --se-acc: var(--green);
    --se-acc-fg: #ffffff;
    --se-radius: 12px;
}
.ki a {
    color: inherit;
}
.ki p {
    margin: 0;
}
.ki-wrap {
    max-width: 1240px;
    margin: 0 auto;
    padding: 0 var(--px);
    box-sizing: border-box;
}
.ki-vh {
    position: absolute;
    width: 1px;
    height: 1px;
    overflow: hidden;
    clip: rect(0 0 0 0);
    white-space: nowrap;
}
.ki-soft {
    color: var(--soft);
}
.ki-strong {
    font-weight: 600;
    font-size: 14.5px;
}
.ki-small {
    font-size: 13.5px;
    line-height: 1.4;
}
.ki-self {
    align-self: flex-start;
}
.ki-stack {
    display: flex;
    flex-direction: column;
    gap: 28px;
}
.ki-stack--s {
    gap: 16px;
}
.ki-row {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: flex-end;
    gap: 12px;
}
.ki-h1 {
    margin: 0;
    font: 800 clamp(38px, 4.6vw, 66px) / 1.04 Figtree, 'Noto Sans Devanagari', sans-serif;
    letter-spacing: -0.035em;
    text-wrap: balance;
    overflow-wrap: anywhere;
}
.ki-h2 {
    margin: 0;
    font: 800 clamp(28px, 3.2vw, 42px) / 1.1 Figtree, 'Noto Sans Devanagari', sans-serif;
    letter-spacing: -0.03em;
}
.ki-h3 {
    margin: 0;
    font: 800 20px/1.25 Figtree, 'Noto Sans Devanagari', sans-serif;
}
.ki-sunnote {
    font-weight: 600;
    font-size: 14.5px;
    color: #78350f;
}

/* top strip and header */
.ki-top {
    background: var(--green);
    color: #fff;
    text-align: center;
    padding: 10px 20px;
    font: 600 14px/1.45 Figtree, 'Noto Sans Devanagari', sans-serif;
}
.ki-head {
    border-bottom: 1px solid var(--line);
    background: #fff;
    position: sticky;
    top: 0;
    z-index: 10;
}
.ki-head__in {
    display: flex;
    align-items: center;
    gap: 24px;
    padding-top: 14px;
    padding-bottom: 14px;
}
.ki-brand {
    display: flex;
    align-items: center;
    gap: 10px;
    text-decoration: none;
    min-width: 0;
}
.ki-brand__txt {
    display: flex;
    flex-direction: column;
    gap: 3px;
    min-width: 0;
}
.ki-brand__name {
    font: 800 19px/1.15 Figtree, 'Noto Sans Devanagari', sans-serif;
}
.ki-brand__sub {
    font: 500 12.5px/1.2 Figtree, 'Noto Sans Devanagari', sans-serif;
    color: var(--soft);
}
.ki-logo {
    width: 42px;
    height: 42px;
    border-radius: 50%;
    object-fit: cover;
    flex-shrink: 0;
}
.ki-logo--mark {
    background: var(--amber);
    color: var(--fg);
    display: grid;
    place-items: center;
}
.ki-nav {
    display: flex;
    gap: 24px;
    margin-left: auto;
    font: 600 14.5px/1 Figtree, 'Noto Sans Devanagari', sans-serif;
}
.ki-nav a {
    text-decoration: none;
}
.ki-nav a:hover {
    color: var(--green);
}
.ki-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    height: 46px;
    padding: 0 18px;
    border-radius: 12px;
    text-decoration: none;
    font: 700 14.5px/1.2 Figtree, 'Noto Sans Devanagari', sans-serif;
    text-align: center;
}
.ki-btn--lg {
    height: 56px;
    padding: 0 24px;
    border-radius: 14px;
    font-size: 16px;
}
.ki-btn--acc {
    background: var(--green);
    color: #fff !important;
}
.ki-btn--acc:hover {
    background: #14532d;
}
.ki-btn--amber {
    background: var(--amber);
    color: var(--fg) !important;
}
.ki-btn--line {
    border: 1.5px solid var(--line2);
    color: var(--fg);
}
.ki-btn--line:hover {
    border-color: var(--green);
}
.ki-menu {
    margin-left: auto;
    position: relative;
}
.ki-menu summary {
    list-style: none;
    width: 44px;
    height: 44px;
    border-radius: 12px;
    border: 1px solid var(--line);
    background: #fff;
    display: grid;
    place-items: center;
    cursor: pointer;
}
.ki-menu summary::-webkit-details-marker {
    display: none;
}
.ki-menu__list {
    position: absolute;
    right: 0;
    top: 52px;
    background: #fff;
    border: 1px solid var(--line);
    border-radius: 12px;
    padding: 6px;
    display: flex;
    flex-direction: column;
    min-width: 200px;
    box-shadow: 0 10px 30px rgba(26, 46, 31, 0.12);
}
.ki-menu__list a {
    padding: 12px 14px;
    border-radius: 8px;
    text-decoration: none;
    font-weight: 600;
}
.ki-menu__list a:hover {
    background: var(--sun);
}

/* hero */
.ki-hero {
    padding: 72px 0 88px;
}
.ki-hero__grid {
    display: grid;
    grid-template-columns: minmax(0, 1.25fr) minmax(0, 1fr);
    gap: 64px;
    align-items: center;
}
.ki-hero__grid.solo {
    grid-template-columns: minmax(0, 1fr);
    max-width: 900px;
}
.ki-hero__copy {
    display: flex;
    flex-direction: column;
    gap: 22px;
}
.ki-lead {
    font-size: 17.5px;
    color: #3e4f43;
    max-width: 540px;
}
.ki-cta {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
}
.ki-card {
    background: #fff;
    border: 1px solid var(--line);
    border-radius: 22px;
    padding: 28px;
    display: flex;
    flex-direction: column;
    gap: 18px;
}
.ki-how {
    margin: 0;
    padding: 0;
    list-style: none;
    display: flex;
    flex-direction: column;
    gap: 16px;
}
.ki-how li {
    display: grid;
    grid-template-columns: 40px minmax(0, 1fr);
    gap: 14px;
    align-items: start;
}
.ki-how__no {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: var(--sun);
    color: #92400e;
    display: grid;
    place-items: center;
    font: 800 16px/1 Figtree, sans-serif;
}
.ki-how__txt {
    display: flex;
    flex-direction: column;
    gap: 4px;
    font-size: 14.5px;
    line-height: 1.5;
}
.ki-how__txt b {
    font-size: 16px;
    line-height: 1.3;
}

/* brands */
.ki-brands {
    background: #fff;
    border-top: 1px solid var(--line);
    border-bottom: 1px solid var(--line);
}
.ki-brands__in {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 10px 28px;
    padding-top: 18px;
    padding-bottom: 18px;
}
.ki-brands__b {
    font: 700 16px/1 Figtree, sans-serif;
    color: #3e4f43;
}

/* sections */
.ki-sec {
    padding: var(--sec) 0;
}
.ki-sec--sun {
    background: var(--sun);
}
.ki-sec--green {
    background: var(--green);
    color: #fff;
}
.ki-products {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 14px;
}
.ki-product {
    background: #fff;
    border-radius: 18px;
    padding: 12px;
    display: flex;
    flex-direction: column;
    gap: 8px;
}
.ki-products--plain .ki-product {
    border: 1px solid var(--line);
}
.ki-product__img {
    aspect-ratio: 1;
    border-radius: 12px;
    position: relative;
    overflow: hidden;
}
.ki-product__img img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.ki-product__ph {
    position: absolute;
    inset: 0;
    display: grid;
    place-items: center;
    font: 800 60px/1 Figtree, 'Noto Sans Devanagari', sans-serif;
    color: rgba(26, 46, 31, 0.16);
}
.ki-product__tag {
    position: absolute;
    left: 8px;
    top: 8px;
    background: var(--green);
    color: #fff;
    font: 700 12px/1 Figtree, 'Noto Sans Devanagari', sans-serif;
    padding: 6px 8px;
    border-radius: 8px;
    max-width: calc(100% - 16px);
}
.ki-product__name {
    margin: 0;
    font: 600 15px/1.3 Figtree, 'Noto Sans Devanagari', sans-serif;
}
.ki-product__price {
    margin-top: auto;
    display: flex;
    flex-wrap: wrap;
    align-items: baseline;
    gap: 2px 8px;
}
.ki-product__price span {
    font: 800 19px/1.2 Figtree, sans-serif;
}
.ki-product__price s {
    font-size: 13.5px;
    font-weight: 500;
}
.ki-cats {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 12px;
}
.ki-cat {
    border-radius: 18px;
    padding: 18px;
    min-height: 140px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    gap: 8px;
}
.ki-cat__name {
    margin: 0;
    font: 800 18px/1.25 Figtree, 'Noto Sans Devanagari', sans-serif;
}
.ki-cat__txt {
    font-size: 13.5px;
    line-height: 1.4;
    color: #3e4f43;
}
.ki-more {
    margin-top: 12px;
}
.ki-two {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
    gap: 64px;
}
.ki-two.solo {
    grid-template-columns: minmax(0, 1fr);
    max-width: 760px;
}
.ki-green__p {
    font-size: 16.5px;
    color: #d7ead9;
}
.ki-del {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 12px;
    align-content: start;
}
.ki-del__c {
    border: 1px solid #2e7d4a;
    border-radius: 16px;
    padding: 18px;
    display: flex;
    flex-direction: column;
    gap: 6px;
    min-width: 0;
}
.ki-del__k {
    font: 600 13px/1.3 Figtree, 'Noto Sans Devanagari', sans-serif;
    color: #bbddc2;
}
.ki-del__v {
    font: 700 16.5px/1.4 Figtree, 'Noto Sans Devanagari', sans-serif;
}
.ki-del__p {
    font: 700 15px/1.3 Figtree, sans-serif;
    color: #fcd34d;
}
.ki-grid3 {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 16px;
}
.ki-hl {
    padding: 22px;
    border-radius: 18px;
    background: #fff;
    border: 1px solid var(--line);
    display: flex;
    flex-direction: column;
    gap: 8px;
}
.ki-gallery {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
    gap: 12px;
}
.ki-gallery figure {
    margin: 0;
    aspect-ratio: 4 / 3;
    border-radius: 16px;
    overflow: hidden;
}
.ki-gallery img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.ki-review {
    margin: 0;
    padding: 22px;
    border-radius: 18px;
    background: #fff;
    border: 1px solid var(--line);
    display: flex;
    flex-direction: column;
    gap: 14px;
}
.ki-review blockquote {
    margin: 0;
    font-size: 15.5px;
    line-height: 1.55;
}
.ki-review figcaption {
    margin-top: auto;
}
.ki-review b {
    color: var(--fg);
}
.ki-stars {
    display: flex;
    gap: 3px;
    color: #e5dfc9;
}
.ki-stars .on {
    color: #d97706;
}
.ki-enq {
    display: grid;
    grid-template-columns: minmax(0, 0.8fr) minmax(0, 1.2fr);
    gap: 64px;
    align-items: start;
}
.ki-map {
    height: 300px;
    border-radius: 20px;
    overflow: hidden;
    border: 1px solid var(--line);
}
.ki-addr {
    display: flex;
    flex-direction: column;
    gap: 4px;
    font-size: 15.5px;
}
.ki-hours__row {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    padding: 11px 0;
    border-bottom: 1px solid var(--line);
    font-size: 15px;
}
.ki-faqs {
    display: flex;
    flex-direction: column;
    gap: 12px;
}
.ki-faq {
    background: #fff;
    border: 1px solid var(--line);
    border-radius: 14px;
    padding: 16px 18px;
}
.ki-faq summary {
    font: 700 15.5px/1.4 Figtree, 'Noto Sans Devanagari', sans-serif;
    cursor: pointer;
}
.ki-faq p {
    margin-top: 10px;
    font-size: 15px;
    line-height: 1.6;
}

/* footer */
.ki-foot {
    background: var(--fg);
    color: #c9d7c9;
    padding: 32px 0 44px;
    font-size: 14px;
}
.ki-foot b {
    color: #fff;
}
.ki-foot__in {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    gap: 12px 32px;
}
.ki-foot__links {
    display: flex;
    flex-wrap: wrap;
    gap: 8px 18px;
}
.ki-foot__links a {
    color: #fff;
}
.ki-made {
    text-decoration: none;
    opacity: 0.75;
}

.ki-sticky {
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
.ki-sticky .ki-btn {
    height: 50px;
    font-size: 15px;
}

.ki-mob {
    display: none;
}
@media (max-width: 760px) {
    .ki {
        --px: 20px;
        --sec: 64px;
    }
    .ki-desk {
        display: none !important;
    }
    .ki-mob {
        display: block;
    }
    .ki-sticky.ki-mob {
        display: grid;
    }
    .ki-hero {
        padding: 40px 0 56px;
    }
    .ki-hero__grid,
    .ki-two,
    .ki-enq {
        grid-template-columns: minmax(0, 1fr);
        gap: 28px;
    }
    .ki-h1 {
        font-size: 36px;
    }
    .ki-card {
        padding: 20px;
    }
    .ki-products,
    .ki-cats {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }
    .ki-cat {
        min-height: 110px;
    }
    .ki-grid3,
    .ki-del {
        grid-template-columns: minmax(0, 1fr);
    }
    .ki-map {
        height: 220px;
    }
    .ki-cta .ki-btn {
        flex: 1 1 100%;
    }
    .ki-foot {
        padding-bottom: 28px;
    }
}
</style>
