<script setup lang="ts">
// Fit: fitness & sports (design canvas t11). Near-black with an electric-lime accent, Anton + Inter.
import { prettyPhone, stars, trackTap, useSiteCopy, type PublicSite } from '~/utils/site';

const props = defineProps<{ site: PublicSite }>();
const s = computed(() => props.site);

const t = useSiteCopy(props.site, {
    navPlans: { en: 'Membership', hi: 'मेंबरशिप', mr: 'मेंबरशिप' },
    navShop: { en: 'Shop', hi: 'दुकान', mr: 'दुकान' },
    navReviews: { en: 'Reviews', hi: 'रिव्यू', mr: 'रिव्ह्यू' },
    navVisit: { en: 'Visit', hi: 'पता', mr: 'पत्ता' },
    trial: { en: 'Book a free trial', hi: 'फ़्री ट्रायल बुक करें', mr: 'मोफत ट्रायल बुक करा' },
    trialShort: { en: 'Free trial', hi: 'फ़्री ट्रायल', mr: 'मोफत ट्रायल' },
    seePlans: { en: 'See membership', hi: 'मेंबरशिप देखें', mr: 'मेंबरशिप पाहा' },
    plansTitle: { en: 'Membership', hi: 'मेंबरशिप', mr: 'मेंबरशिप' },
    plansNote: { en: 'Ask us about the plan that suits you.', hi: 'आपके लिए सही प्लान हमसे पूछें।', mr: 'तुमच्यासाठी योग्य प्लॅन आम्हाला विचारा.' },
    shopTitle: { en: 'Gear & supplements', hi: 'सामान और सप्लीमेंट', mr: 'साहित्य आणि सप्लिमेंट्स' },
    stepsTitle: { en: 'How to start', hi: 'शुरुआत कैसे करें', mr: 'सुरुवात कशी करायची' },
    whyTitle: { en: 'Why train here', hi: 'यहाँ क्यों ट्रेन करें', mr: 'इथे का ट्रेनिंग घ्यावी' },
    reviewsTitle: { en: 'Members say', hi: 'मेंबर्स क्या कहते हैं', mr: 'मेंबर्स काय म्हणतात' },
    visitTitle: { en: 'Find us', hi: 'हम यहाँ हैं', mr: 'आम्ही इथे आहोत' },
    faqTitle: { en: 'FAQs', hi: 'सवाल-जवाब', mr: 'प्रश्नोत्तरे' },
    sinceBig: { en: 'Since {year}', hi: '{year} से', mr: '{year} पासून' },
    yearsSmall: { en: '{n} years of training people', hi: '{n} साल से ट्रेनिंग दे रहे हैं', mr: '{n} वर्षे ट्रेनिंग देत आहोत' },
    sinceSmall: { en: 'Training people here', hi: 'यहीं ट्रेनिंग दे रहे हैं', mr: 'इथेच ट्रेनिंग देत आहोत' },
    ratingSmall: { en: 'on {source} · {count} reviews', hi: '{source} पर · {count} रिव्यू', mr: '{source} वर · {count} रिव्ह्यू' },
});

const place = computed(() => [s.value.address.area, s.value.address.city].filter(Boolean).join(', '));
const phone = computed(() => s.value.contact.phone || s.value.contact.whatsapp);
const hasContact = computed(() => !!(s.value.contact.tel_link || s.value.contact.whatsapp_link));

/** Hero tiles from real data only: the cover photo, the founding year, the rating. Two at most. */
const tiles = computed(() => {
    const out: { kind: 'photo' | 'stat'; big?: string; small?: string }[] = [];
    if (s.value.cover_url) out.push({ kind: 'photo' });
    if (s.value.since_year)
        out.push({ kind: 'stat', big: t('sinceBig', { year: s.value.since_year }), small: s.value.years ? t('yearsSmall', { n: s.value.years }) : t('sinceSmall') });
    if (s.value.rating) out.push({ kind: 'stat', big: `${s.value.rating.value} ★`, small: t('ratingSmall', { source: s.value.rating.source, count: s.value.rating.count }) });
    return out.slice(0, 2);
});

/** "₹3,900 per quarter" -> big amount + the rest; plan details split on " · " into a tick list. */
function splitPrice(price: string | null) {
    if (!price) return null;
    const m = price.match(/₹\s?[\d,]+(?:\.\d+)?/);
    if (!m) return { big: price, rest: '', plain: true };
    return { big: m[0], rest: price.replace(m[0], '').replace(/\s+/g, ' ').trim().replace(/^[·,–-]\s*/, ''), plain: false };
}
const ticks = (detail: string | null) => (detail ? detail.split(/\s+·\s+|\n/).map((x) => x.trim()).filter(Boolean) : []);
const pad = (i: number) => String(i + 1).padStart(2, '0');
const year = new Date().getFullYear();
const tap = (kind: 'call' | 'whatsapp' | 'directions') => trackTap(s.value.slug, kind);
</script>

<template>
    <div class="fi">
        <header class="fi-head">
            <div class="fi-wrap fi-head__in">
                <a href="#top" class="fi-brand">
                    <img v-if="s.logo_url" :src="s.logo_url" alt="" class="fi-logo" width="36" height="36" />
                    <span class="fi-brand__name">{{ s.name }}<span class="fi-dot">.</span></span>
                </a>
                <nav class="fi-nav fi-desk" aria-label="Sections">
                    <a v-if="s.services.length" href="#plans">{{ t('navPlans') }}</a>
                    <a v-if="s.products.length" href="#shop">{{ t('navShop') }}</a>
                    <a v-if="s.reviews.length" href="#reviews">{{ t('navReviews') }}</a>
                    <a href="#visit">{{ t('navVisit') }}</a>
                </nav>
                <a v-if="s.contact.whatsapp_link" :href="s.contact.whatsapp_link" class="fi-btn fi-btn--acc fi-desk" @click="tap('whatsapp')">{{ t('trialShort') }}</a>
                <a v-else-if="s.contact.tel_link" :href="s.contact.tel_link" class="fi-btn fi-btn--acc fi-desk" @click="tap('call')">{{ t('callNumber', { phone: prettyPhone(phone) }) }}</a>
                <details class="fi-menu fi-mob">
                    <summary :aria-label="t('openMenu')">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"></path></svg>
                    </summary>
                    <nav class="fi-menu__list">
                        <a v-if="s.services.length" href="#plans">{{ t('navPlans') }}</a>
                        <a v-if="s.products.length" href="#shop">{{ t('navShop') }}</a>
                        <a v-if="s.reviews.length" href="#reviews">{{ t('navReviews') }}</a>
                        <a href="#visit">{{ t('navVisit') }}</a>
                        <a href="#enquire">{{ t('enquireTitle') }}</a>
                    </nav>
                </details>
            </div>
        </header>

        <section id="top" class="fi-hero">
            <div class="fi-wrap fi-hero__in">
                <p class="fi-eyebrow">{{ [s.type.label, place].filter(Boolean).join(' · ') }}</p>
                <h1 class="fi-h1">
                    <template v-if="s.tagline"><span class="fi-vh">{{ s.name }}: </span>{{ s.tagline }}</template>
                    <template v-else>{{ s.name }}</template>
                </h1>
                <div class="fi-hero__grid" :class="{ solo: !tiles.length }">
                    <div class="fi-hero__copy">
                        <p v-if="s.about" class="fi-lead">{{ s.about }}</p>
                        <div class="fi-cta">
                            <a v-if="s.contact.whatsapp_link" :href="s.contact.whatsapp_link" class="fi-btn fi-btn--acc fi-btn--lg" @click="tap('whatsapp')">{{ t('trial') }}</a>
                            <a v-if="s.services.length" href="#plans" class="fi-btn fi-btn--line fi-btn--lg">{{ t('seePlans') }}</a>
                        </div>
                        <div v-if="s.brands.length" class="fi-chips">
                            <span v-for="b in s.brands" :key="b">{{ b }}</span>
                        </div>
                        <div v-if="s.offer" class="fi-offer">
                            <span class="fi-offer__tag">{{ t('offer') }}</span>
                            <span><b>{{ s.offer.title }}</b><template v-if="s.offer.detail"> · {{ s.offer.detail }}</template></span>
                            <span v-if="s.offer.ends_on" class="fi-muted">{{ t('offerTill', { date: s.offer.ends_on }) }}</span>
                        </div>
                    </div>
                    <div v-if="tiles.length" class="fi-tiles" :class="{ one: tiles.length === 1 }">
                        <div v-for="(tile, i) in tiles" :key="i" class="fi-tile" :class="{ lime: i === 1 || tiles.length === 1, photo: tile.kind === 'photo' }">
                            <img v-if="tile.kind === 'photo'" :src="s.cover_url!" :alt="s.name" />
                            <template v-else>
                                <b>{{ tile.big }}</b>
                                <span>{{ tile.small }}</span>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section v-if="s.services.length" id="plans" class="fi-sec fi-sec--light">
            <div class="fi-wrap fi-stack">
                <div class="fi-row">
                    <h2 class="fi-h2">{{ t('plansTitle') }}</h2>
                    <span class="fi-note">{{ t('plansNote') }}</span>
                </div>
                <div class="fi-plans">
                    <div v-for="row in s.services" :key="row.name" class="fi-plan">
                        <h3 class="fi-plan__name">{{ row.name }}</h3>
                        <template v-if="splitPrice(row.price)">
                            <span class="fi-plan__price" :class="{ plain: splitPrice(row.price)!.plain }">{{ splitPrice(row.price)!.big }}</span>
                            <span v-if="splitPrice(row.price)!.rest" class="fi-plan__per">{{ splitPrice(row.price)!.rest }}</span>
                        </template>
                        <ul v-if="ticks(row.detail).length" class="fi-plan__inc">
                            <li v-for="x in ticks(row.detail)" :key="x">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"></path></svg>
                                {{ x }}
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </section>

        <section v-if="s.highlights.length" class="fi-sec">
            <div class="fi-wrap fi-stack">
                <h2 class="fi-h2">{{ t('whyTitle') }}</h2>
                <div class="fi-grid3">
                    <div v-for="(h, i) in s.highlights" :key="h.title" class="fi-hl">
                        <span class="fi-hl__no">{{ pad(i) }}</span>
                        <h3 class="fi-h3">{{ h.title }}</h3>
                        <p class="fi-muted">{{ h.text }}</p>
                    </div>
                </div>
            </div>
        </section>

        <section v-if="s.steps.length" class="fi-sec" :class="{ 'fi-sec--tight': s.highlights.length }">
            <div class="fi-wrap fi-stack">
                <h2 class="fi-h2">{{ t('stepsTitle') }}</h2>
                <ol class="fi-steps">
                    <li v-for="(st, i) in s.steps" :key="i" class="fi-step">
                        <span class="fi-step__no">{{ i + 1 }}</span>
                        <h3 class="fi-h3">{{ st.title }}</h3>
                        <p class="fi-muted">{{ st.text }}</p>
                    </li>
                </ol>
            </div>
        </section>

        <section v-if="s.products.length" id="shop" class="fi-sec" :class="{ 'fi-sec--tight': s.highlights.length || s.steps.length }">
            <div class="fi-wrap fi-stack">
                <h2 class="fi-h2">{{ t('shopTitle') }}</h2>
                <div class="fi-products">
                    <article v-for="p in s.products" :key="p.id" class="fi-product">
                        <div class="fi-product__img">
                            <img v-if="p.image_url" :src="p.image_url" :alt="p.name" loading="lazy" />
                            <span v-else class="fi-product__ph" aria-hidden="true">{{ p.name.slice(0, 1) }}</span>
                            <span v-if="p.offer" class="fi-product__tag">{{ p.offer }}</span>
                        </div>
                        <div class="fi-product__body">
                            <span v-if="p.category" class="fi-muted fi-small">{{ p.category }}</span>
                            <h3 class="fi-product__name">{{ p.name }}</h3>
                            <p v-if="p.description" class="fi-muted fi-small">{{ p.description }}</p>
                            <span v-if="p.price" class="fi-product__price">{{ p.price }} <s v-if="p.mrp" class="fi-muted">{{ p.mrp }}</s></span>
                        </div>
                    </article>
                </div>
            </div>
        </section>

        <section v-if="s.gallery.length >= 3" class="fi-sec fi-sec--tight">
            <div class="fi-wrap fi-stack">
                <h2 class="fi-h2">{{ t('gallery') }}</h2>
                <div class="fi-gallery">
                    <figure v-for="(g, i) in s.gallery" :key="i">
                        <img :src="g.url" :alt="g.caption || s.name" loading="lazy" />
                        <figcaption v-if="g.caption">{{ g.caption }}</figcaption>
                    </figure>
                </div>
            </div>
        </section>

        <section v-if="s.reviews.length" id="reviews" class="fi-sec fi-sec--lime">
            <div class="fi-wrap fi-stack">
                <div class="fi-row">
                    <h2 class="fi-h2">{{ t('reviewsTitle') }}</h2>
                    <span v-if="s.rating" class="fi-rating">{{ t('reviewsOn', { value: s.rating.value, source: s.rating.source, count: s.rating.count }) }}</span>
                </div>
                <div class="fi-grid3">
                    <figure v-for="(r, i) in s.reviews" :key="i" class="fi-review">
                        <div class="fi-stars" role="img" :aria-label="`${r.rating}/5`">
                            <svg v-for="(on, k) in stars(r.rating)" :key="k" width="15" height="15" viewBox="0 0 24 24" :class="{ on }" aria-hidden="true"><path fill="currentColor" d="M12 3.5l2.6 5.4 5.9.8-4.3 4.1 1 5.8L12 16.9 6.8 19.6l1-5.8L3.5 9.7l5.9-.8z"></path></svg>
                        </div>
                        <blockquote>“{{ r.text }}”</blockquote>
                        <figcaption class="fi-muted fi-small"><b>{{ r.name }}</b> · {{ r.source }} · {{ r.when }}</figcaption>
                    </figure>
                </div>
            </div>
        </section>

        <section id="enquire" class="fi-sec fi-sec--alt">
            <div class="fi-wrap fi-enq">
                <div class="fi-stack fi-stack--sm">
                    <h2 class="fi-h2">{{ t('enquireTitle') }}</h2>
                    <p class="fi-muted">{{ t('enquireText') }}</p>
                </div>
                <SiteEnquiry :site="s" :t="t" />
            </div>
        </section>

        <section id="visit" class="fi-sec">
            <div class="fi-wrap fi-visit" :class="{ solo: !s.faqs.length }">
                <div class="fi-stack fi-stack--sm">
                    <h2 class="fi-h2">{{ t('visitTitle') }}</h2>
                    <div v-if="s.address.lat && s.address.lng" class="fi-map">
                        <SiteMap :lat="s.address.lat" :lng="s.address.lng" :label="`${s.name}, ${place}`" />
                    </div>
                    <span class="fi-addr">
                        <b>{{ s.address.line }}</b>
                        <span v-if="s.address.landmark" class="fi-muted">{{ t('landmark') }}: {{ s.address.landmark }}</span>
                    </span>
                    <a v-if="s.address.directions_url" :href="s.address.directions_url" class="fi-btn fi-btn--acc fi-self" target="_blank" rel="noopener" @click="tap('directions')">{{ t('directions') }}</a>
                    <div v-if="s.hours.length">
                        <div v-for="h in s.hours" :key="h.days" class="fi-hours__row">
                            <span class="fi-muted">{{ h.days }}</span><span>{{ h.time }}</span>
                        </div>
                    </div>
                </div>
                <div v-if="s.faqs.length" class="fi-stack fi-stack--sm">
                    <h2 class="fi-h2">{{ t('faqTitle') }}</h2>
                    <div>
                        <details v-for="(f, i) in s.faqs" :key="i" class="fi-faq" :open="i === 0">
                            <summary>{{ f.q }}</summary>
                            <p class="fi-muted">{{ f.a }}</p>
                        </details>
                    </div>
                </div>
            </div>
        </section>

        <footer class="fi-foot">
            <div class="fi-wrap fi-foot__in">
                <span>
                    <b class="fi-foot__name">{{ s.name }}</b>
                    <template v-if="s.address.line"> · {{ s.address.line }}</template>
                    <template v-if="phone"> · +91 {{ prettyPhone(phone) }}</template>
                </span>
                <span class="fi-foot__links">
                    <a v-if="s.socials.instagram" :href="s.socials.instagram" rel="noopener" target="_blank">Instagram</a>
                    <a v-if="s.socials.facebook" :href="s.socials.facebook" rel="noopener" target="_blank">Facebook</a>
                    <a v-if="s.socials.youtube" :href="s.socials.youtube" rel="noopener" target="_blank">YouTube</a>
                    <a v-if="s.feedback_url" :href="s.feedback_url">{{ t('rateUs') }}</a>
                    <span>{{ t('allRights', { year, name: s.name }) }}</span>
                    <a href="/" class="fi-made">{{ t('madeWith') }}</a>
                </span>
            </div>
        </footer>

        <div v-if="hasContact" class="fi-sticky fi-mob">
            <a v-if="s.contact.tel_link" :href="s.contact.tel_link" class="fi-btn fi-btn--line" @click="tap('call')">{{ t('call') }}</a>
            <a v-if="s.contact.whatsapp_link" :href="s.contact.whatsapp_link" class="fi-btn fi-btn--acc" @click="tap('whatsapp')">{{ t('trialShort') }}</a>
        </div>
    </div>
</template>

<style scoped>
.fi {
    --bg: #0a0a0a;
    --bg2: #141414;
    --fg: #ffffff;
    --fg2: #d4d4d4;
    --muted: #a3a3a3;
    --body: #c7c7c7;
    --line: #262626;
    --line2: #3a3a3a;
    --acc: #c6f432;
    --px: 56px;
    --sec: 96px;
    --disp: Anton, 'Noto Sans Devanagari', Impact, sans-serif;
    background: var(--bg);
    color: var(--fg);
    font: 400 16px/1.6 Inter, 'Noto Sans Devanagari', system-ui, sans-serif;
    min-height: 100vh;
    -webkit-font-smoothing: antialiased;
    --se-bg: var(--bg);
    --se-fg: var(--fg);
    --se-muted: var(--muted);
    --se-line: var(--line2);
    --se-acc: var(--acc);
    --se-acc-fg: var(--bg);
    --se-radius: 14px;
}
.fi a {
    color: inherit;
}
.fi p {
    margin: 0;
}
.fi-wrap {
    max-width: 1280px;
    margin: 0 auto;
    padding: 0 var(--px);
    box-sizing: border-box;
}
.fi-vh {
    position: absolute;
    width: 1px;
    height: 1px;
    overflow: hidden;
    clip: rect(0 0 0 0);
    white-space: nowrap;
}
.fi-muted {
    color: var(--muted);
}
.fi-small {
    font-size: 13px;
    line-height: 1.35;
}
.fi-stack {
    display: flex;
    flex-direction: column;
    gap: 32px;
}
.fi-stack--sm {
    gap: 18px;
}
.fi-row {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: flex-end;
    gap: 12px 16px;
}
.fi-h1 {
    margin: 0;
    font: 400 clamp(60px, 9.6vw, 140px) / 0.9 var(--disp);
    text-transform: uppercase;
    letter-spacing: 0.005em;
    text-wrap: balance;
    max-width: 1100px;
}
.fi-h2 {
    margin: 0;
    font: 400 clamp(42px, 4.8vw, 68px) / 0.98 var(--disp);
    text-transform: uppercase;
}
.fi-h3 {
    margin: 0;
    font: 700 18px/1.25 Inter, 'Noto Sans Devanagari', sans-serif;
}

.fi-head {
    border-bottom: 1px solid var(--line);
    background: var(--bg);
    position: sticky;
    top: 0;
    z-index: 10;
}
.fi-head__in {
    display: flex;
    align-items: center;
    gap: 24px;
    padding-top: 14px;
    padding-bottom: 14px;
}
.fi-brand {
    display: flex;
    align-items: center;
    gap: 10px;
    text-decoration: none;
    min-width: 0;
}
.fi-brand__name {
    font: 400 25px/1.05 var(--disp);
    text-transform: uppercase;
    letter-spacing: 0.03em;
}
.fi-dot {
    color: var(--acc);
}
.fi-logo {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    object-fit: cover;
    flex-shrink: 0;
}
.fi-nav {
    display: flex;
    gap: 26px;
    margin-left: auto;
    font-weight: 500;
    font-size: 14.5px;
}
.fi-nav a {
    color: var(--fg2);
    text-decoration: none;
}
.fi-nav a:hover {
    color: var(--acc);
}
.fi-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 9px;
    height: 46px;
    padding: 0 20px;
    border-radius: 99px;
    text-decoration: none;
    font: 700 14.5px/1 Inter, 'Noto Sans Devanagari', sans-serif;
    white-space: nowrap;
}
.fi-btn--lg {
    height: 56px;
    padding: 0 26px;
    font-size: 16px;
}
.fi-btn--acc {
    background: var(--acc);
    color: var(--bg) !important;
}
.fi-btn--acc:hover {
    background: #d4fb5a;
}
.fi-btn--line {
    border: 1.5px solid var(--line2);
    color: var(--fg);
    font-weight: 600;
}
.fi-btn--line:hover {
    border-color: var(--acc);
}
.fi-self {
    align-self: flex-start;
}
.fi-menu {
    margin-left: auto;
    position: relative;
}
.fi-menu summary {
    list-style: none;
    width: 44px;
    height: 44px;
    border-radius: 99px;
    border: 1px solid #333;
    display: grid;
    place-items: center;
    cursor: pointer;
}
.fi-menu summary::-webkit-details-marker {
    display: none;
}
.fi-menu__list {
    position: absolute;
    right: 0;
    top: 52px;
    background: var(--bg2);
    border: 1px solid var(--line);
    border-radius: 16px;
    padding: 6px;
    display: flex;
    flex-direction: column;
    min-width: 210px;
}
.fi-menu__list a {
    padding: 12px 14px;
    border-radius: 10px;
    text-decoration: none;
    font-weight: 500;
}
.fi-menu__list a:hover {
    background: var(--line);
}

/* hero */
.fi-hero {
    padding: 64px 0 96px;
}
.fi-hero__in {
    display: flex;
    flex-direction: column;
    gap: 28px;
}
.fi-eyebrow {
    font-weight: 600;
    font-size: 14px;
    color: var(--acc);
}
.fi-hero__grid {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
    gap: 64px;
    align-items: end;
}
.fi-hero__grid.solo {
    grid-template-columns: minmax(0, 1fr);
    max-width: 720px;
}
.fi-hero__copy {
    display: flex;
    flex-direction: column;
    gap: 22px;
}
.fi-lead {
    font-size: 17.5px;
    color: var(--body);
    max-width: 520px;
}
.fi-cta {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
}
.fi-chips {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}
.fi-chips span {
    font-weight: 600;
    font-size: 13px;
    line-height: 1;
    border: 1px solid #333;
    border-radius: 99px;
    padding: 9px 13px;
    color: #e5e5e5;
}
.fi-offer {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px 12px;
    padding: 14px 18px;
    border-radius: 18px;
    background: var(--bg2);
    border: 1px solid var(--line2);
    font-size: 15px;
}
.fi-offer__tag {
    background: var(--acc);
    color: var(--bg);
    font: 700 11.5px/1 Inter, sans-serif;
    padding: 6px 9px;
    border-radius: 99px;
    text-transform: uppercase;
}
.fi-tiles {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
    gap: 12px;
    height: 380px;
}
.fi-tiles.one {
    grid-template-columns: minmax(0, 1fr);
    height: 300px;
}
.fi-tile {
    border-radius: 20px;
    background: #1c1c1c;
    overflow: hidden;
    padding: 24px;
    display: flex;
    flex-direction: column;
    justify-content: flex-end;
    gap: 10px;
}
.fi-tile.photo {
    padding: 0;
}
.fi-tile img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.fi-tile.lime {
    background: var(--acc);
    color: var(--bg);
}
.fi-tiles:not(.one) .fi-tile.lime {
    margin-top: 40px;
}
.fi-tile b {
    font: 400 clamp(40px, 4.4vw, 64px) / 0.95 var(--disp);
    text-transform: uppercase;
    font-weight: 400;
}
.fi-tile span {
    font-weight: 600;
    font-size: 14.5px;
    line-height: 1.35;
    opacity: 0.85;
}

/* sections */
.fi-sec {
    padding: var(--sec) 0;
}
.fi-sec--tight {
    padding-top: 0;
}
.fi-sec--light {
    background: #fff;
    color: var(--bg);
}
.fi-sec--alt {
    background: var(--bg2);
    border-top: 1px solid var(--line);
    border-bottom: 1px solid var(--line);
}
.fi-sec--lime {
    background: var(--acc);
    color: var(--bg);
}
.fi-note {
    font-weight: 500;
    font-size: 14.5px;
    line-height: 1.4;
    color: #525252;
}
.fi-plans {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
    gap: 14px;
}
.fi-plan {
    border-radius: 20px;
    padding: 24px;
    display: flex;
    flex-direction: column;
    gap: 12px;
    border: 1.5px solid #e5e5e5;
    background: #fff;
    transition: border-color 0.15s;
}
.fi-plan:hover {
    border-color: var(--bg);
}
.fi-plan__name {
    margin: 0;
    font: 700 17px/1.25 Inter, 'Noto Sans Devanagari', sans-serif;
}
.fi-plan__price {
    font: 400 44px/1 var(--disp);
}
.fi-plan__price.plain {
    font-size: 30px;
}
.fi-plan__per {
    font-weight: 500;
    font-size: 13.5px;
    line-height: 1.3;
    color: #525252;
    margin-top: -4px;
}
.fi-plan__inc {
    margin: 6px 0 0;
    padding: 14px 0 0;
    border-top: 1px solid #ececec;
    list-style: none;
    display: flex;
    flex-direction: column;
    gap: 8px;
    font-size: 14.5px;
    line-height: 1.4;
}
.fi-plan__inc li {
    display: flex;
    gap: 8px;
}
.fi-plan__inc svg {
    flex: none;
    margin-top: 2px;
    color: #4d7c0f;
}
.fi-grid3 {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 16px;
}
.fi-hl {
    padding: 24px;
    border-radius: 20px;
    background: var(--bg2);
    border: 1px solid var(--line);
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.fi-hl__no {
    font: 400 40px/1 var(--disp);
    color: var(--acc);
}
.fi-hl p,
.fi-step p {
    font-size: 15px;
    line-height: 1.55;
}
.fi-steps {
    margin: 0;
    padding: 0;
    list-style: none;
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 16px;
    counter-reset: none;
}
.fi-step {
    display: flex;
    flex-direction: column;
    gap: 10px;
    padding-top: 18px;
    border-top: 2px solid var(--acc);
}
.fi-step__no {
    font: 400 56px/1 var(--disp);
    color: var(--fg);
}
.fi-products {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 14px;
}
.fi-product {
    background: var(--bg2);
    border: 1px solid var(--line);
    border-radius: 20px;
    overflow: hidden;
    display: flex;
    flex-direction: column;
}
.fi-product__img {
    aspect-ratio: 1;
    position: relative;
    background: #1c1c1c;
}
.fi-product__img img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.fi-product__ph {
    position: absolute;
    inset: 12px;
    border-radius: 14px;
    display: grid;
    place-items: center;
    font: 400 84px/1 var(--disp);
    text-transform: uppercase;
    color: var(--bg);
    background: var(--acc);
}
.fi-product:nth-child(even) .fi-product__ph {
    background: #262626;
    color: var(--acc);
}
.fi-product__tag {
    position: absolute;
    left: 20px;
    top: 20px;
    background: var(--bg);
    color: var(--acc);
    font: 700 11.5px/1 Inter, sans-serif;
    padding: 6px 9px;
    border-radius: 99px;
}
.fi-product__body {
    padding: 4px 16px 16px;
    display: flex;
    flex-direction: column;
    gap: 6px;
    flex: 1;
}
.fi-product__name {
    margin: 0;
    font: 600 15.5px/1.3 Inter, 'Noto Sans Devanagari', sans-serif;
}
.fi-product__price {
    margin-top: auto;
    padding-top: 6px;
    font: 400 24px/1 var(--disp);
}
.fi-product__price s {
    font: 500 13px Inter, sans-serif;
}
.fi-gallery {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
    gap: 12px;
}
.fi-gallery figure {
    margin: 0;
    aspect-ratio: 4 / 3;
    border-radius: 20px;
    overflow: hidden;
    position: relative;
}
.fi-gallery img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.fi-gallery figcaption {
    position: absolute;
    left: 12px;
    bottom: 12px;
    font-size: 12px;
    line-height: 1;
    background: var(--bg);
    padding: 7px 10px;
    border-radius: 99px;
}
.fi-rating {
    font-weight: 600;
    font-size: 14.5px;
}
.fi-review {
    margin: 0;
    padding: 22px;
    border-radius: 20px;
    background: var(--bg);
    color: var(--fg);
    display: flex;
    flex-direction: column;
    gap: 14px;
}
.fi-review blockquote {
    margin: 0;
    font-size: 16px;
    line-height: 1.55;
}
.fi-review figcaption {
    margin-top: auto;
}
.fi-review b {
    color: var(--fg);
    font-weight: 600;
}
.fi-stars {
    display: flex;
    gap: 3px;
    color: var(--line2);
}
.fi-stars .on {
    color: var(--acc);
}
.fi-enq {
    display: grid;
    grid-template-columns: minmax(0, 0.8fr) minmax(0, 1.2fr);
    gap: 64px;
    align-items: start;
}
.fi-visit {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
    gap: 64px;
}
.fi-visit.solo {
    grid-template-columns: minmax(0, 1fr);
    max-width: 820px;
}
.fi-map {
    height: 300px;
    border-radius: 20px;
    overflow: hidden;
}
.fi-addr {
    display: flex;
    flex-direction: column;
    gap: 4px;
    font-size: 15.5px;
    line-height: 1.5;
}
.fi-addr b {
    font-weight: 600;
}
.fi-hours__row {
    display: flex;
    justify-content: space-between;
    gap: 16px;
    padding: 12px 0;
    border-bottom: 1px solid var(--line);
    font-size: 15px;
}
.fi-faq {
    border-bottom: 1px solid var(--line);
    padding: 16px 0;
}
.fi-faq summary {
    font-weight: 600;
    font-size: 16px;
    line-height: 1.4;
    cursor: pointer;
}
.fi-faq summary::marker {
    color: var(--acc);
}
.fi-faq p {
    margin-top: 10px;
    font-size: 15px;
    color: var(--body);
}

.fi-foot {
    border-top: 1px solid var(--line);
    padding: 32px 0 44px;
    font-size: 14px;
    line-height: 1.6;
    color: var(--muted);
}
.fi-foot__in {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    gap: 12px 32px;
}
.fi-foot__name {
    color: var(--fg);
}
.fi-foot__links {
    display: flex;
    flex-wrap: wrap;
    gap: 8px 18px;
}
.fi-foot__links a {
    color: var(--fg);
}
.fi-made {
    text-decoration: none;
    opacity: 0.7;
}

.fi-sticky {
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
.fi-sticky .fi-btn {
    height: 50px;
    font-size: 15px;
}

.fi-mob {
    display: none;
}
@media (max-width: 1000px) {
    .fi-products {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}
@media (max-width: 760px) {
    .fi {
        --px: 20px;
        --sec: 64px;
    }
    .fi-desk {
        display: none !important;
    }
    .fi-mob {
        display: block;
    }
    .fi-sticky.fi-mob {
        display: grid;
    }
    .fi-hero {
        padding: 40px 0 56px;
    }
    .fi-hero__grid,
    .fi-visit,
    .fi-enq {
        grid-template-columns: minmax(0, 1fr);
        gap: 28px;
    }
    .fi-tiles {
        height: 240px;
    }
    .fi-tiles.one {
        height: 180px;
    }
    .fi-tile {
        padding: 18px;
    }
    .fi-tiles:not(.one) .fi-tile.lime {
        margin-top: 28px;
    }
    .fi-grid3 {
        grid-template-columns: minmax(0, 1fr);
    }
    .fi-products {
        gap: 10px;
    }
    .fi-product__ph {
        font-size: 60px;
    }
    .fi-product__body {
        padding: 2px 12px 12px;
    }
    .fi-map {
        height: 220px;
    }
    .fi-foot {
        padding-bottom: 28px;
    }
}
</style>
