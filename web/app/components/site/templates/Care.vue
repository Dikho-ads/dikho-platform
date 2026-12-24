<script setup lang="ts">
// Care: clinics, pharmacies, spas and yoga. Calm and roomy. The first screen answers what a patient asks: what is it, can I trust it, is it open now.
import { prettyPhone, stars, trackTap, useSiteCopy, type PublicSite } from '~/utils/site';
import type { SiteWordKey } from '~/utils/site-words';

const props = defineProps<{ site: PublicSite }>();
const s = computed(() => props.site);
const show = useSiteShow(() => props.site);

/** Words that depend on the kind of business (site-words.ts): this design only styles them. */
const FROM_TYPE: Record<string, SiteWordKey> = {
    navServices: 'servicesNav',
    navTimings: 'hoursNav',
    navLocation: 'visitNav',
    book: 'ctaHead',
    bookWhatsapp: 'cta',
    bookShort: 'ctaShort',
    callShort: 'callShort',
    servicesTitle: 'servicesTitle',
    timingsTitle: 'hoursTitle',
    stepsTitle: 'stepsTitle',
    productsTitle: 'productsTitle',
    photosTitle: 'photosTitle',
    reviewsTitle: 'reviewsTitle',
    faqTitle: 'faqTitle',
    visitTitle: 'visitTitle',
};
const t = useSiteCopy(props.site, {
    disclaimer: {
        en: 'This website is for clinic information only and isn’t medical advice. In an emergency, go to the nearest hospital.',
        hi: 'यह वेबसाइट सिर्फ़ क्लिनिक की जानकारी के लिए है, यह डॉक्टरी सलाह नहीं है। इमरजेंसी में नज़दीकी अस्पताल जाएँ।',
        mr: 'ही वेबसाइट फक्त दवाखान्याच्या माहितीसाठी आहे, हा वैद्यकीय सल्ला नाही. आपत्कालीन स्थितीत जवळच्या रुग्णालयात जा.',
    },
}, FROM_TYPE);

const place = computed(() => [s.value.address.area, s.value.address.city].filter(Boolean).join(', '));
const subline = computed(() => [s.value.type.label, place.value].filter(Boolean).join(' · '));
const phone = computed(() => s.value.contact.phone || s.value.contact.whatsapp);
const hasContact = computed(() => !!(s.value.contact.tel_link || s.value.contact.whatsapp_link));
const year = new Date().getFullYear();
const tap = (kind: 'call' | 'whatsapp' | 'directions') => trackTap(s.value.slug, kind);
const hasMap = computed(() => !!(s.value.address.lat && s.value.address.lng));
</script>

<template>
    <div class="ca" :style="show.vars" :lang="s.locale">
        <header class="ca-head">
            <div class="ca-wrap ca-head__in">
                <a href="#top" class="ca-brand">
                    <img v-if="s.logo_url" :src="s.logo_url" alt="" class="ca-logo" width="40" height="40" />
                    <span v-else class="ca-logo ca-logo--mark" aria-hidden="true">
                        <b v-if="s.type.group !== 'health'">{{ s.name.trim().charAt(0).toUpperCase() }}</b>
                        <svg v-else width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M12 5v14M5 12h14"></path></svg>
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
                    <h1 class="ca-h1"><span class="ca-vh">{{ s.name }}: </span>{{ show.hero.big }} <small>{{ show.hero.small }}</small></h1>
                    <SiteFacts :site="s" :t="t" />
                    <div class="ca-cta">
                        <a v-if="s.contact.whatsapp_link" :href="s.contact.whatsapp_link" class="ca-btn ca-btn--acc ca-btn--lg" @click="tap('whatsapp')"><svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4a8 8 0 0 0-6.9 12L4 20l4.1-1.1A8 8 0 1 0 12 4Z"></path></svg>{{ t('bookWhatsapp') }}</a>
                        <a v-if="s.contact.tel_link" :href="s.contact.tel_link" class="ca-btn ca-btn--line ca-btn--lg" @click="tap('call')">{{ t('callNumber', { phone: prettyPhone(phone) }) }}</a>
                    </div>
                </div>
                <div class="ca-view">
                    <SiteStage :view="show.stage" :name="s.name" :max="1" class="ca-stage" />
                    <div v-if="s.hours.length" id="timings" class="ca-hours">
                        <h2 class="ca-hours__t">{{ t('timingsTitle') }}</h2>
                        <div v-for="h in s.hours" :key="h.days" class="ca-hours__row"><span>{{ h.days }}</span><b>{{ h.time }}</b></div>
                    </div>
                </div>
            </div>
        </section>

        <div v-if="s.offer" class="ca-wrap ca-offer">
            <SiteOffer :site="s" :t="t" />
        </div>

        <section v-if="s.services.length" id="services" class="ca-sec">
            <div class="ca-wrap ca-stack">
                <h2 class="ca-h2">{{ t('servicesTitle') }}</h2>
                <SiteServices :items="s.services" :arts="show.services" look="tiles" />
            </div>
        </section>

        <section v-if="s.products.length" class="ca-sec" :class="{ 'ca-sec--top': s.services.length }">
            <div class="ca-wrap ca-stack">
                <h2 class="ca-h2">{{ t('productsTitle') }}</h2>
                <div class="ca-products">
                    <article v-for="(p, i) in s.products" :key="p.id" class="ca-product">
                        <div class="ca-product__img">
                            <SiteArt :photo="p.image_url" :art="show.products[i]!" :name="p.name" />
                            <span v-if="p.offer" class="ca-product__tag">{{ p.offer }}</span>
                        </div>
                        <div class="ca-product__body">
                            <h3 class="ca-product__name">{{ p.name }}</h3>
                            <p v-if="p.description" class="ca-muted ca-small">{{ p.description }}</p>
                            <span v-if="p.price" class="ca-product__price">{{ p.price }} <s v-if="p.mrp">{{ p.mrp }}</s></span>
                        </div>
                    </article>
                </div>
            </div>
        </section>

        <section v-if="s.reviews.length" class="ca-sec ca-mint">
            <div class="ca-wrap ca-stack">
                <div class="ca-row">
                    <h2 class="ca-h2">{{ t('reviewsTitle') }}</h2>
                    <span v-if="s.rating" class="ca-muted">{{ t('reviewsOn', { value: s.rating.value, source: s.rating.source, count: s.rating.count }) }}</span>
                </div>
                <div class="ca-grid3 sk-rail">
                    <figure v-for="(r, i) in s.reviews" :key="i" class="ca-review">
                        <div class="ca-stars" role="img" :aria-label="`${r.rating}/5`">
                            <svg v-for="(on, k) in stars(r.rating)" :key="k" width="18" height="18" viewBox="0 0 24 24" :class="{ on }" aria-hidden="true"><path fill="currentColor" d="M12 3.5l2.6 5.4 5.9.8-4.3 4.1 1 5.8L12 16.9 6.8 19.6l1-5.8L3.5 9.7l5.9-.8z"></path></svg>
                        </div>
                        <blockquote>{{ r.text }}</blockquote>
                        <figcaption class="ca-muted ca-small"><b>{{ r.name }}</b> · {{ r.source }} · {{ r.when }}</figcaption>
                    </figure>
                </div>
            </div>
        </section>

        <section v-if="s.highlights.length || s.about" id="about" class="ca-sec">
            <div class="ca-wrap ca-about" :class="{ solo: !s.highlights.length }">
                <div class="ca-about__copy">
                    <h2 class="ca-h2">{{ s.highlights.length ? t('whyUs') : t('aboutTitle') }}</h2>
                    <p v-if="s.about">{{ s.about }}</p>
                    <div v-if="s.brands.length" class="ca-tags">
                        <span v-for="b in s.brands" :key="b">{{ b }}</span>
                    </div>
                </div>
                <SiteTicks v-if="s.highlights.length" :items="s.highlights" />
            </div>
        </section>

        <section v-if="s.gallery.length >= 3" class="ca-sec ca-sec--top">
            <div class="ca-wrap ca-stack">
                <h2 class="ca-h2">{{ t('photosTitle') }}</h2>
                <div class="ca-grid3 sk-rail">
                    <figure v-for="(g, i) in s.gallery" :key="i" class="ca-photo">
                        <img :src="g.url" :alt="g.caption || s.name" loading="lazy" />
                        <figcaption v-if="g.caption">{{ g.caption }}</figcaption>
                    </figure>
                </div>
            </div>
        </section>

        <section v-if="s.steps.length" class="ca-sec ca-sec--top">
            <div class="ca-wrap ca-stack">
                <h2 class="ca-h2">{{ t('stepsTitle') }}</h2>
                <ol class="ca-steps sk-rail">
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
                    <details v-for="(f, i) in s.faqs" :key="i" class="ca-faq">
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
                <p v-if="s.type.group === 'health'" class="ca-foot__note">{{ t('disclaimer') }}</p>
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
    --tint-ink: #c5d9d5;
    --ph-ink: #8fc0b8;
    --foot-line: #1e4a45;
    --foot-muted: #a9c4bf;
    --px: 56px;
    --sec: 84px;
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
    /* shared parts (SiteOffer, SiteServices, SiteTicks) */
    --sk-head: var(--font);
    --sk-price: var(--acc);
    --sv-radius: 28px;
    --so-bg: var(--acc-dark);
    --so-fg: #fff;
    --so-tag: #fff;
    --so-tag-fg: var(--acc-dark);
    --so-radius: 20px;
    --st-mark: var(--acc);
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
    font: 800 clamp(44px, 5.8vw, 80px) / 1.02 var(--font);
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
    min-height: 48px;
    padding: 0 20px;
    border-radius: 12px;
    text-decoration: none;
    font: 600 15px/1 var(--font);
    white-space: nowrap;
    box-sizing: border-box;
}
.ca-btn--lg {
    min-height: 54px;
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

/* hero: one calm picture, and the timings beside it */
.ca-hero {
    padding: 56px 0 88px;
    background: var(--mint);
    overflow: hidden;
}
.ca-hero__grid {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1.05fr);
    gap: 56px;
    align-items: center;
}
.ca-hero__copy {
    display: flex;
    flex-direction: column;
    gap: 28px;
}
.ca-h1 small {
    display: block;
    margin-top: 20px;
    font: 500 18.5px/1.45 var(--font);
    letter-spacing: 0;
    color: var(--body);
}
.ca-cta {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
}
.ca-view {
    position: relative;
    padding-bottom: 44px;
}
.ca-stage {
    height: 520px;
    border-radius: 44px;
}
.ca-stage.ss--scene {
    padding: 40px 40px 96px;
    box-sizing: border-box;
    background: radial-gradient(circle at 50% 42%, #fff 0 32%, transparent 32.3%), var(--mint2);
}
.ca-hours {
    position: absolute;
    left: -28px;
    bottom: 0;
    min-width: 300px;
    max-width: calc(100% - 20px);
    box-sizing: border-box;
    padding: 20px 24px;
    background: #fff;
    border-radius: 24px;
    box-shadow: 0 24px 50px -16px color-mix(in srgb, var(--acc-dark) 34%, transparent);
}
.ca-hours__t {
    margin: 0 0 8px;
    font: 700 17px/1.3 var(--font);
}
.ca-hours__row {
    display: flex;
    justify-content: space-between;
    gap: 20px;
    padding: 6px 0;
    font-size: 15px;
    line-height: 1.4;
}
.ca-hours__row span {
    color: var(--muted);
}
.ca-hours__row b {
    font-weight: 700;
    text-align: right;
}
.ca-offer {
    padding-top: 40px;
}
.ca-tags {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}
.ca-tags span {
    font: 600 14px/1.2 var(--font);
    color: var(--acc-dark);
    background: var(--mint2);
    padding: 9px 13px;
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
.ca-grid3 {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 16px;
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
    gap: 32px 20px;
}
.ca-product {
    display: flex;
    flex-direction: column;
    gap: 14px;
}
.ca-product__img {
    aspect-ratio: 1;
    position: relative;
    overflow: hidden;
    border-radius: 28px;
    background: var(--mint);
}
.ca-product__img img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.ca-product__tag {
    position: absolute;
    left: 14px;
    top: 14px;
    background: var(--acc);
    color: #fff;
    font: 700 13px/1 var(--font);
    padding: 8px 11px;
    border-radius: 99px;
}
.ca-product__body {
    display: flex;
    flex-direction: column;
    gap: 5px;
}
.ca-product__name {
    margin: 0;
    font: 700 17px/1.3 var(--font);
}
.ca-product__price {
    font: 800 20px/1.2 var(--font);
    color: var(--acc);
}
.ca-product__price s {
    font-size: 14px;
    font-weight: 500;
    color: var(--muted);
}
.ca-about {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1.1fr);
    gap: 40px 72px;
    align-items: start;
}
.ca-about.solo {
    grid-template-columns: minmax(0, 760px);
}
.ca-about__copy {
    display: flex;
    flex-direction: column;
    gap: 18px;
}
.ca-about__copy p {
    font-size: 17px;
    line-height: 1.6;
    opacity: 0.85;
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
.ca-stars {
    display: inline-flex;
    gap: 3px;
    color: var(--tint-ink);
}
.ca-stars .on {
    color: #f5a524;
}

.ca-review {
    margin: 0;
    padding: 26px;
    border-radius: 28px;
    background: #fff;
    display: flex;
    flex-direction: column;
    gap: 14px;
}
.ca-review blockquote {
    margin: 0;
    font-size: 18px;
    line-height: 1.5;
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
    color: var(--tint-ink);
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
    border-top: 1px solid var(--foot-line);
    font-size: 13px;
    color: var(--foot-muted);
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
    min-height: 50px;
}

.ca-mob {
    display: none;
}
/* Tablets: the section links move into the menu, so the name and the main button keep their room. */
@media (max-width: 1023px) {
    .ca-hero__grid {
        gap: 32px;
    }
    .ca-hours {
        left: -12px;
        min-width: 0;
    }
    .ca-stage {
        height: 440px;
    }
    .ca {
        --px: 32px;
    }
    .ca-nav.ca-desk {
        display: none !important;
    }
    .ca-menu.ca-mob {
        display: block;
    }
    .ca-hero__grid {
        grid-template-columns: minmax(0, 1fr);
        gap: 40px;
    }
}
@media (max-width: 760px) {
    .ca-btn {
        white-space: normal;
        text-align: center;
        line-height: 1.2;
    }
    .ca {
        --px: 20px;
        --sec: 48px;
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
    .ca-hero__grid,
    .ca-two {
        grid-template-columns: minmax(0, 1fr);
        gap: 32px;
    }
    .ca-btn--lg {
        flex: 1 1 auto;
    }
    .ca-grid3 {
        grid-template-columns: minmax(0, 1fr);
    }
    .ca-svc__no {
        grid-row: span 3;
    }
    .ca-products {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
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
    .ca-hero {
        padding: 28px 0 44px;
    }
    .ca-hero__grid,
    .ca-about {
        grid-template-columns: minmax(0, 1fr);
        gap: 24px;
    }
    .ca-hero__copy {
        gap: 16px;
    }
    .ca-h1 small {
        margin-top: 12px;
        font-size: 16px;
    }
    /* the bar at the bottom of the screen has the same buttons */
    .ca-hero .ca-cta {
        display: none;
    }
    .ca-view {
        padding-bottom: 0;
    }
    .ca-stage {
        height: auto;
        aspect-ratio: 1.24;
        border-radius: 30px;
    }
    .ca-stage.ss--scene {
        padding: 20px 22px 40px;
    }
    .ca-hours {
        position: relative;
        left: 0;
        max-width: none;
        margin: -26px 12px 0;
        padding: 16px 20px;
    }
    .ca-products {
        gap: 24px 12px;
    }
    .ca-product__img {
        border-radius: 22px;
    }
}
</style>
