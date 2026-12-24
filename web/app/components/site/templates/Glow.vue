<script setup lang="ts">
// Glow: salons, jewellery, sweets, weddings. Three arched windows, everything centred, serif words: it should feel like an occasion.
import { prettyPhone, stars, trackTap, useSiteCopy, type PublicSite } from '~/utils/site';
import type { SiteWordKey } from '~/utils/site-words';

const props = defineProps<{ site: PublicSite }>();
const s = computed(() => props.site);
const show = useSiteShow(() => props.site);

/** Words that depend on the kind of business (site-words.ts): this design only styles them. */
const FROM_TYPE: Record<string, SiteWordKey> = {
    navServices: 'servicesNav',
    navPackages: 'productsNav',
    navWork: 'photosNav',
    navVisit: 'visitNav',
    book: 'ctaHead',
    bookWhatsapp: 'cta',
    bookShort: 'ctaShort',
    seePrices: 'servicesSee',
    servicesTitle: 'servicesTitle',
    packagesTitle: 'productsTitle',
    whyTitle: 'whyTitle',
    stepsTitle: 'stepsTitle',
    weUse: 'brandsTitle',
    workTitle: 'photosTitle',
    visitTitle: 'visitTitle',
    callStudio: 'callPlace',
    faqs: 'faqTitle',
    reviews: 'reviewsTitle',
};
const t = useSiteCopy(props.site, {}, FROM_TYPE);

const place = computed(() => [s.value.address.area, s.value.address.city].filter(Boolean).join(', '));
const phone = computed(() => s.value.contact.phone || s.value.contact.whatsapp);
const hasContact = computed(() => !!(s.value.contact.tel_link || s.value.contact.whatsapp_link));
const year = new Date().getFullYear();
const tap = (kind: 'call' | 'whatsapp' | 'directions') => trackTap(s.value.slug, kind);
const hasMap = computed(() => !!(s.value.address.lat && s.value.address.lng));

// Three arches: the owner's photos (the first in the middle), or the drawings of this kind of business.
const arches = computed(() => {
    const photos = show.stage.mode === 'photo' ? show.stage.photos : [];
    if (photos.length >= 3) return [photos[1]!, photos[0]!, photos[2]!].map((p) => ({ url: p.url, alt: p.caption || s.value.name, photo: true }));
    if (photos.length) return photos.slice(0, 1).map((p) => ({ url: p.url, alt: p.caption || s.value.name, photo: true }));
    return [show.trio[1]!, show.trio[0]!, show.trio[2]!].map((url) => ({ url, alt: '', photo: false }));
});

// Package details are written one per line (or separated by " · "); each becomes a bullet.
const bullets = (text: string | null) => (text ? text.split(/\n|\s·\s|;\s*/).map((x) => x.trim()).filter(Boolean) : []);
</script>

<template>
    <div class="gl" :style="show.vars" :lang="s.locale">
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

        <section id="top" class="gl-hero" :class="{ rich: s.products.length }">
            <div class="gl-wrap gl-hero__in">
                <h1 class="gl-h1"><span class="gl-vh">{{ s.name }}: </span>{{ show.hero.big }} <small>{{ show.hero.small }}</small></h1>
                <SiteFacts :site="s" :t="t" class="gl-facts" />
                <div class="gl-cta">
                    <a v-if="s.contact.whatsapp_link" :href="s.contact.whatsapp_link" class="gl-btn gl-btn--plum gl-btn--lg" @click="tap('whatsapp')">{{ t('bookWhatsapp') }}</a>
                    <a v-if="s.products.length" href="#packages" class="gl-btn gl-btn--line gl-btn--lg">{{ t('packagesTitle') }}</a>
                    <a v-else-if="s.services.length" href="#services" class="gl-btn gl-btn--line gl-btn--lg">{{ t('seePrices') }}</a>
                </div>
                <div class="gl-arches" :class="{ one: arches.length === 1 }">
                    <div v-for="a in arches" :key="a.url" class="gl-arch" :class="{ draw: !a.photo }"><img :src="a.url" :alt="a.alt" /></div>
                </div>
            </div>
        </section>

        <div v-if="s.offer" class="gl-wrap gl-offer">
            <SiteOffer :site="s" :t="t" />
        </div>

        <section v-if="s.products.length" id="packages" class="gl-sec gl-plum">
            <div class="gl-wrap gl-stack">
                <h2 class="gl-h2">{{ t('packagesTitle') }}</h2>
                <div class="gl-packs">
                    <article v-for="(p, i) in s.products" :key="p.id" class="gl-pack">
                        <div class="gl-pack__img">
                            <SiteArt :photo="p.image_url" :art="show.products[i]!" :name="p.name" />
                            <span v-if="p.offer" class="gl-pack__tag">{{ p.offer }}</span>
                        </div>
                        <h3 class="gl-pack__name">{{ p.name }}</h3>
                        <span v-if="p.price" class="gl-pack__price">{{ p.price }} <s v-if="p.mrp">{{ p.mrp }}</s></span>
                        <ul v-if="bullets(p.description).length" class="gl-pack__list">
                            <li v-for="(b, k) in bullets(p.description)" :key="k">{{ b }}</li>
                        </ul>
                    </article>
                </div>
            </div>
        </section>

        <section v-if="s.services.length" id="services" class="gl-sec gl-white">
            <div class="gl-wrap gl-stack">
                <h2 class="gl-h2">{{ t('servicesTitle') }}</h2>
                <SiteServices :items="s.services" :arts="show.services" />
                <div v-if="s.brands.length" class="gl-brands">
                    <span class="gl-brands__label">{{ t('weUse') }}</span>
                    <span v-for="b in s.brands" :key="b">{{ b }}</span>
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

        <section v-if="s.reviews.length" class="gl-sec gl-white">
            <div class="gl-wrap gl-stack">
                <h2 class="gl-h2 gl-center">{{ t('reviews') }}</h2>
                <div class="gl-grid3 sk-rail">
                    <figure v-for="(r, i) in s.reviews" :key="i" class="gl-quote">
                        <div class="gl-stars" role="img" :aria-label="`${r.rating}/5`">
                            <svg v-for="(on, k) in stars(r.rating)" :key="k" width="18" height="18" viewBox="0 0 24 24" :class="{ on }" aria-hidden="true"><path fill="currentColor" d="M12 3.5l2.6 5.4 5.9.8-4.3 4.1 1 5.8L12 16.9 6.8 19.6l1-5.8L3.5 9.7l5.9-.8z"></path></svg>
                        </div>
                        <blockquote>{{ r.text }}</blockquote>
                        <figcaption><b>{{ r.name }}</b> · {{ r.source }} · {{ r.when }}</figcaption>
                    </figure>
                </div>
            </div>
        </section>

        <section v-if="s.highlights.length || s.about" id="about" class="gl-sec">
            <div class="gl-wrap gl-about" :class="{ solo: !s.highlights.length }">
                <div class="gl-about__copy">
                    <h2 class="gl-h2">{{ s.highlights.length ? t('whyTitle') : t('aboutTitle') }}</h2>
                    <p v-if="s.about">{{ s.about }}</p>
                </div>
                <SiteTicks v-if="s.highlights.length" :items="s.highlights" />
            </div>
        </section>

        <section v-if="s.gallery.length >= 3" id="work" class="gl-sec gl-sec--top">
            <div class="gl-wrap gl-stack">
                <h2 class="gl-h2">{{ t('workTitle') }}</h2>
                <div class="gl-gallery sk-rail">
                    <figure v-for="(g, i) in s.gallery" :key="i" class="gl-photo">
                        <img :src="g.url" :alt="g.caption || s.name" loading="lazy" />
                        <figcaption v-if="g.caption">{{ g.caption }}</figcaption>
                    </figure>
                </div>
            </div>
        </section>

        <section v-if="s.steps.length" class="gl-sec gl-sec--top">
            <div class="gl-wrap gl-stack">
                <h2 class="gl-h2 gl-center">{{ t('stepsTitle') }}</h2>
                <ol class="gl-steps sk-rail">
                    <li v-for="(st, i) in s.steps" :key="i">
                        <span class="gl-steps__no">{{ i + 1 }}</span>
                        <h3 class="gl-h3">{{ st.title }}</h3>
                        <p class="gl-muted">{{ st.text }}</p>
                    </li>
                </ol>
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
                        <details v-for="(f, i) in s.faqs" :key="i" class="gl-faq">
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
    --bronze-wash: rgba(185, 138, 94, 0.1);
    --line3: #d9c2ba;
    --bg-hi: #fffaf8;
    --on-plum: #e3cfd8;
    --on-plum2: #efdfe6;
    --bg-hi2: #fbf4f1;
    --bg3: #efdcd5;
    --px: 56px;
    --sec: 88px;
    background: var(--bg);
    color: var(--fg);
    font: 400 16px/1.6 var(--sans);
    min-height: 100vh;
    -webkit-font-smoothing: antialiased;
    --se-bg: var(--bg-hi);
    --se-fg: var(--fg);
    --se-muted: var(--muted);
    --se-line: var(--line3);
    --se-acc: var(--plum);
    --se-acc-fg: var(--bg);
    --se-radius: 14px;
    /* shared parts (SiteOffer, SiteServices, SiteTicks) */
    --sk-head: var(--serif);
    --sk-price: var(--bronze);
    --sv-radius: 60px 60px 16px 16px;
    --sv-radius-s: 40px 40px 12px 12px;
    --so-bg: var(--plum);
    --so-fg: var(--bg);
    --so-tag: var(--gold);
    --so-tag-fg: var(--fg);
    --so-radius: 20px;
    --st-mark: var(--bronze);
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
.gl-h1 {
    margin: 0;
    font: 500 clamp(48px, 6.6vw, 98px) / 1.02 var(--serif);
    letter-spacing: -0.02em;
    color: var(--plum);
    max-width: 1040px;
    text-wrap: balance;
}
.gl-h1 small {
    display: block;
    margin-top: 18px;
    font: 500 18.5px/1.45 var(--sans);
    letter-spacing: 0;
    color: var(--body);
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
    min-height: 48px;
    padding: 0 22px;
    border-radius: 99px;
    text-decoration: none;
    font: 600 15px/1 var(--sans);
    white-space: nowrap;
    box-sizing: border-box;
}
.gl-btn--lg {
    min-height: 54px;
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
    background: var(--bronze-wash);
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
    border: 1px solid var(--line3);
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
    background: var(--bg-hi);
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

/* hero: three arched windows */
.gl-hero {
    overflow: hidden;
    padding: 44px 0 0;
    background: linear-gradient(var(--bg) calc(100% - 110px), #fff 0);
}
.gl-hero.rich {
    background: linear-gradient(var(--bg) calc(100% - 110px), var(--plum) 0);
}
.gl-hero__in {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 24px;
    text-align: center;
}
.gl-facts {
    justify-content: center;
    --sf-star: var(--bronze);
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
.gl-arches {
    width: 100%;
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1.36fr) minmax(0, 1fr);
    align-items: end;
    gap: 20px;
    margin-top: 20px;
}
.gl-arches.one {
    grid-template-columns: minmax(0, 620px);
    justify-content: center;
}
.gl-arch {
    height: 370px;
    border-radius: 999px 999px 20px 20px;
    overflow: hidden;
    background: var(--sa-2);
}
.gl-arch:nth-child(2),
.gl-arches.one .gl-arch {
    height: 480px;
    background: var(--plum);
}
.gl-arch img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.gl-arch.draw img {
    object-fit: contain;
    object-position: 50% 100%;
    padding: 26% 13% 10%;
    box-sizing: border-box;
}
.gl-arch.draw:nth-child(2) {
    background: radial-gradient(circle at 50% 54%, #fff 0, var(--sa-1) 72%);
    box-shadow: inset 0 0 0 10px #fff, 0 0 0 2px var(--bronze);
}
.gl-offer {
    padding-top: 48px;
}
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
.gl-packs {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 36px 22px;
}
.gl-pack {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 6px;
    text-align: center;
    max-width: 380px;
}
.gl-pack__img {
    position: relative;
    width: 100%;
    aspect-ratio: 0.92;
    border-radius: 999px 999px 18px 18px;
    overflow: hidden;
    background: var(--bg-hi);
    margin-bottom: 14px;
}
.gl-pack__img img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.gl-pack__tag {
    position: absolute;
    left: 50%;
    bottom: 14px;
    transform: translateX(-50%);
    white-space: nowrap;
    background: var(--plum);
    color: var(--bg);
    font: 600 13px/1 var(--sans);
    padding: 8px 13px;
    border-radius: 99px;
}
.gl-pack__name {
    margin: 0;
    font: 500 23px/1.2 var(--serif);
}
.gl-pack__price {
    font: 600 20px/1.2 var(--sans);
    color: color-mix(in srgb, var(--gold) 50%, #fff);
}
.gl-pack__price s {
    font-size: 15px;
    font-weight: 400;
    opacity: 0.7;
}
.gl-pack__list {
    margin: 6px 0 0;
    padding: 0;
    list-style: none;
    display: grid;
    gap: 4px;
    font-size: 15px;
    line-height: 1.45;
    color: var(--on-plum2);
}
.gl-grid3 {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 20px;
}
.gl-about {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1.1fr);
    gap: 40px 72px;
    align-items: start;
}
.gl-about.solo {
    grid-template-columns: minmax(0, 760px);
}
.gl-about__copy {
    display: flex;
    flex-direction: column;
    gap: 18px;
}
.gl-about__copy p {
    font-size: 17px;
    line-height: 1.6;
    opacity: 0.85;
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
.gl-quote {
    margin: 0;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 16px;
    text-align: center;
    padding: 30px 26px;
    border-radius: 24px;
    background: var(--bg-hi2);
}
.gl-quote blockquote {
    margin: 0;
    font: 500 22px/1.42 var(--serif);
    color: var(--plum);
}
.gl-quote figcaption {
    margin-top: auto;
    font: 500 14px/1.4 var(--sans);
    color: var(--muted);
}
.gl-quote b {
    color: var(--fg);
}
.gl-stars {
    display: inline-flex;
    gap: 3px;
    color: var(--line);
}
.gl-stars .on {
    color: var(--bronze);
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
    background: var(--bg3);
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
    opacity: 0.9;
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
    min-height: 50px;
}

.gl-mob {
    display: none;
}
/* Tablets: the section links move into the menu, so the name and the main button keep their room. */
@media (max-width: 1023px) {
    .gl {
        --px: 32px;
    }
    .gl-nav.gl-desk {
        display: none !important;
    }
    .gl-menu.gl-mob {
        display: block;
    }
}
@media (max-width: 760px) {
    .gl-btn {
        white-space: normal;
        text-align: center;
        line-height: 1.2;
    }
    .gl {
        --px: 20px;
        --sec: 48px;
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
    .gl-btn--lg {
        flex: 1 1 auto;
    }
    .gl-offer {
        border-radius: 18px;
    }
    .gl-arch figcaption {
        display: none;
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
    .gl-hero {
        padding: 22px 0 0;
        background: linear-gradient(var(--bg) calc(100% - 60px), #fff 0);
    }
    .gl-hero.rich {
        background: linear-gradient(var(--bg) calc(100% - 60px), var(--plum) 0);
    }
    .gl-hero__in {
        gap: 16px;
    }
    .gl-h1 small {
        margin-top: 12px;
        font-size: 16px;
    }
    /* the bar at the bottom of the screen has the same buttons */
    .gl-hero .gl-cta {
        display: none;
    }
    .gl-arches {
        width: calc(100% + 60px);
        margin: 8px -30px 0;
        grid-template-columns: minmax(0, 1fr) minmax(0, 2fr) minmax(0, 1fr);
        gap: 10px;
    }
    .gl-arch {
        height: 190px;
    }
    .gl-arch:nth-child(2) {
        height: 290px;
    }
    .gl-arch.draw:nth-child(2) {
        box-shadow: inset 0 0 0 7px #fff, 0 0 0 2px var(--bronze);
    }
    .gl-arches.one {
        grid-template-columns: minmax(0, 1fr);
        width: 100%;
        margin: 8px 0 0;
    }
    .gl-arches.one .gl-arch {
        height: 350px;
    }
    .gl-packs {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 26px 14px;
    }
    .gl-pack__name {
        font-size: 19px;
    }
    .gl-about {
        grid-template-columns: minmax(0, 1fr);
        gap: 28px;
    }
}
</style>
