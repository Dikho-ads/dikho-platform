<script setup lang="ts">
// Vidya: coaching classes, tuition, schools and skill institutes (design canvas t08).
// Deep blue with a bright yellow accent, Lexend throughout. Highlights render as big result cards
// (a mark like "98.2%" or a short point), opening hours as the timings card in the hero.
import { prettyPhone, stars, trackTap, useSiteCopy, type PublicSite } from '~/utils/site';
import type { SiteWordKey } from '~/utils/site-words';

const props = defineProps<{ site: PublicSite }>();
const s = computed(() => props.site);

/** Words that depend on the kind of business (site-words.ts): this design only styles them. */
const FROM_TYPE: Record<string, SiteWordKey> = {
    admission: 'ctaHead',
    askAdmission: 'cta',
    callOffice: 'callPlace',
    weTeach: 'brandsTitle',
    coursesTitle: 'servicesTitle',
    coursesNote: 'servicesNote',
    materialTitle: 'productsTitle',
    stepsTitle: 'stepsTitle',
    whyTitle: 'whyTitle',
    reviewsTitle: 'reviewsTitle',
    faqTitle: 'faqTitle',
    navCourses: 'servicesNav',
    navWhy: 'whyNav',
    navVisit: 'visitNav',
    gallery: 'photosTitle',
    visit: 'visitTitle',
};
const t = useSiteCopy(props.site, {
    timings: { en: 'Timings', hi: 'समय', mr: 'वेळा' },
}, FROM_TYPE);

const place = computed(() => [s.value.address.area, s.value.address.city].filter(Boolean).join(', '));
const phone = computed(() => s.value.contact.phone || s.value.contact.whatsapp);
const hasContact = computed(() => !!(s.value.contact.tel_link || s.value.contact.whatsapp_link));
const hasMap = computed(() => !!(s.value.address.lat && s.value.address.lng));
const initial = computed(() => s.value.name.trim().slice(0, 1).toUpperCase());
/** Short marks such as "98.2%" or "25 max" get the big number style; longer titles a heading size. */
const isMark = (title: string) => title.length <= 9;
const year = new Date().getFullYear();
const tap = (kind: 'call' | 'whatsapp' | 'directions') => trackTap(s.value.slug, kind);
</script>

<template>
    <div class="vd">
        <header class="vd-head">
            <div class="vd-wrap vd-head__in">
                <a href="#top" class="vd-brand">
                    <img v-if="s.logo_url" :src="s.logo_url" alt="" class="vd-logo" width="40" height="40" />
                    <span v-else class="vd-logo vd-logo--mark" aria-hidden="true">{{ initial }}</span>
                    <span class="vd-brand__txt">
                        <span class="vd-brand__name">{{ s.name }}</span>
                        <span v-if="place" class="vd-brand__sub">{{ place }}</span>
                    </span>
                </a>
                <nav class="vd-nav vd-desk" aria-label="Sections">
                    <a v-if="s.services.length" href="#courses">{{ t('navCourses') }}</a>
                    <a v-if="s.highlights.length" href="#results">{{ t('navWhy') }}</a>
                    <a href="#visit">{{ t('navVisit') }}</a>
                </nav>
                <a v-if="s.contact.whatsapp_link" :href="s.contact.whatsapp_link" class="vd-btn vd-btn--blue vd-desk" @click="tap('whatsapp')">{{ t('admission') }}</a>
                <details class="vd-menu vd-mob">
                    <summary :aria-label="t('openMenu')">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"></path></svg>
                    </summary>
                    <nav class="vd-menu__list">
                        <a v-if="s.services.length" href="#courses">{{ t('navCourses') }}</a>
                        <a v-if="s.highlights.length" href="#results">{{ t('navWhy') }}</a>
                        <a href="#enquire">{{ t('enquireTitle') }}</a>
                        <a href="#visit">{{ t('navVisit') }}</a>
                    </nav>
                </details>
            </div>
        </header>

        <section id="top" class="vd-hero">
            <span class="vd-hero__deco" aria-hidden="true">A+</span>
            <div class="vd-wrap vd-hero__grid" :class="{ solo: !s.hours.length }">
                <div class="vd-hero__copy">
                    <span class="vd-pill">{{ s.offer ? s.offer.title : s.type.label }}</span>
                    <h1 class="vd-h1">
                        <template v-if="s.tagline"><span class="vd-vh">{{ s.name }}: </span>{{ s.tagline }}</template>
                        <template v-else>{{ s.name }}</template>
                    </h1>
                    <p v-if="s.about" class="vd-lead">{{ s.about }}</p>
                    <p v-if="s.offer && (s.offer.detail || s.offer.ends_on)" class="vd-hero__offer">
                        <template v-if="s.offer.detail">{{ s.offer.detail }}</template>
                        <template v-if="s.offer.detail && s.offer.ends_on"> · </template>
                        <template v-if="s.offer.ends_on">{{ t('offerTill', { date: s.offer.ends_on }) }}</template>
                    </p>
                    <div v-if="hasContact" class="vd-cta">
                        <a v-if="s.contact.whatsapp_link" :href="s.contact.whatsapp_link" class="vd-btn vd-btn--yellow vd-btn--lg" @click="tap('whatsapp')">{{ t('askAdmission') }}</a>
                        <a v-if="s.contact.tel_link" :href="s.contact.tel_link" class="vd-btn vd-btn--ghost vd-btn--lg" @click="tap('call')">{{ t('callOffice') }}</a>
                    </div>
                </div>
                <div v-if="s.hours.length" class="vd-card">
                    <div class="vd-card__head">
                        <span class="vd-card__title">{{ t('timings') }}</span>
                        <span v-if="s.open_now" class="vd-status" :class="{ closed: !s.open_now.open }"><i></i>{{ s.open_now.label }}</span>
                    </div>
                    <div v-for="h in s.hours" :key="h.days" class="vd-card__row">
                        <span>{{ h.days }}</span><span>{{ h.time }}</span>
                    </div>
                </div>
            </div>
        </section>

        <div v-if="s.brands.length" class="vd-brands">
            <div class="vd-wrap vd-brands__in">
                <span class="vd-brands__k">{{ t('weTeach') }}</span>
                <span v-for="b in s.brands" :key="b" class="vd-chip">{{ b }}</span>
            </div>
        </div>

        <section v-if="s.services.length" id="courses" class="vd-sec">
            <div class="vd-wrap vd-stack">
                <div class="vd-row">
                    <h2 class="vd-h2">{{ t('coursesTitle') }}</h2>
                    <span v-if="s.services.some((x) => x.price)" class="vd-muted">{{ t('coursesNote') }}</span>
                </div>
                <div class="vd-courses">
                    <article v-for="c in s.services" :key="c.name" class="vd-course">
                        <h3 class="vd-h3">{{ c.name }}</h3>
                        <p v-if="c.detail" class="vd-muted">{{ c.detail }}</p>
                        <div v-if="c.price" class="vd-course__fee"><b>{{ c.price }}</b></div>
                    </article>
                </div>
            </div>
        </section>

        <section v-if="s.highlights.length" id="results" class="vd-sec" :class="{ 'vd-sec--tint': !s.services.length }">
            <div class="vd-wrap vd-stack">
                <h2 class="vd-h2">{{ t('whyTitle') }}</h2>
                <div class="vd-results">
                    <div v-for="(h, i) in s.highlights" :key="h.title" class="vd-result" :class="{ first: i === 0 }">
                        <span class="vd-result__t" :class="{ mark: isMark(h.title) }">{{ h.title }}</span>
                        <span v-if="h.text" class="vd-result__x">{{ h.text }}</span>
                    </div>
                </div>
            </div>
        </section>

        <section v-if="s.steps.length" class="vd-sec vd-sec--tint">
            <div class="vd-wrap vd-stack">
                <h2 class="vd-h2">{{ t('stepsTitle') }}</h2>
                <ol class="vd-steps">
                    <li v-for="(st, i) in s.steps" :key="i">
                        <span class="vd-steps__no">{{ i + 1 }}</span>
                        <h3 class="vd-h3 vd-h3--sm">{{ st.title }}</h3>
                        <p class="vd-muted">{{ st.text }}</p>
                    </li>
                </ol>
            </div>
        </section>

        <section v-if="s.products.length" class="vd-sec">
            <div class="vd-wrap vd-stack">
                <h2 class="vd-h2">{{ t('materialTitle') }}</h2>
                <div class="vd-products">
                    <article v-for="(p, i) in s.products" :key="p.id" class="vd-product">
                        <div class="vd-product__img">
                            <img v-if="p.image_url" :src="p.image_url" :alt="p.name" loading="lazy" />
                            <span v-else class="vd-product__ph" :class="'c' + (i % 3)" aria-hidden="true">
                                <b v-if="s.type.group !== 'education'" class="vd-product__ini">{{ p.name.trim().charAt(0) }}</b>
                                <svg v-else width="44" height="44" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M4 5.5A1.5 1.5 0 0 1 5.5 4H11v15H5.5A1.5 1.5 0 0 0 4 20.5z"></path><path d="M20 5.5A1.5 1.5 0 0 0 18.5 4H13v15h5.5a1.5 1.5 0 0 1 1.5 1.5z"></path></svg>
                            </span>
                            <span v-if="p.offer" class="vd-product__tag">{{ p.offer }}</span>
                        </div>
                        <div class="vd-product__body">
                            <span v-if="p.category" class="vd-muted vd-small">{{ p.category }}</span>
                            <h3 class="vd-product__name">{{ p.name }}</h3>
                            <p v-if="p.description" class="vd-muted vd-small">{{ p.description }}</p>
                            <span v-if="p.price" class="vd-product__price">{{ p.price }} <s v-if="p.mrp" class="vd-muted">{{ p.mrp }}</s></span>
                        </div>
                    </article>
                </div>
            </div>
        </section>

        <section v-if="s.gallery.length >= 3" class="vd-sec">
            <div class="vd-wrap vd-stack">
                <h2 class="vd-h2">{{ t('gallery') }}</h2>
                <div class="vd-gallery">
                    <figure v-for="(g, i) in s.gallery" :key="i">
                        <img :src="g.url" :alt="g.caption || s.name" loading="lazy" />
                    </figure>
                </div>
            </div>
        </section>

        <section v-if="s.reviews.length" class="vd-sec vd-sec--navy">
            <div class="vd-wrap vd-stack">
                <div class="vd-row">
                    <h2 class="vd-h2">{{ t('reviewsTitle') }}</h2>
                    <span v-if="s.rating" class="vd-onnavy">{{ t('reviewsOn', { value: s.rating.value, source: s.rating.source, count: s.rating.count }) }}</span>
                </div>
                <div class="vd-reviews">
                    <figure v-for="(r, i) in s.reviews" :key="i" class="vd-review">
                        <div class="vd-stars" role="img" :aria-label="`${r.rating}/5`">
                            <svg v-for="(on, k) in stars(r.rating)" :key="k" width="15" height="15" viewBox="0 0 24 24" :class="{ on }" aria-hidden="true"><path fill="currentColor" d="M12 3.5l2.6 5.4 5.9.8-4.3 4.1 1 5.8L12 16.9 6.8 19.6l1-5.8L3.5 9.7l5.9-.8z"></path></svg>
                        </div>
                        <blockquote>“{{ r.text }}”</blockquote>
                        <figcaption><b>{{ r.name }}</b> · {{ r.source }} · {{ r.when }}</figcaption>
                    </figure>
                </div>
            </div>
        </section>

        <section id="enquire" class="vd-sec" :class="{ 'vd-sec--tint': !s.reviews.length }">
            <div class="vd-wrap vd-enq">
                <div class="vd-stack vd-stack--tight">
                    <h2 class="vd-h2">{{ t('enquireTitle') }}</h2>
                    <p class="vd-muted">{{ t('enquireText') }}</p>
                </div>
                <div class="vd-enq__form">
                    <SiteEnquiry :site="s" :t="t" />
                </div>
            </div>
        </section>

        <section id="visit" class="vd-sec">
            <div class="vd-wrap vd-visit" :class="{ solo: !s.faqs.length }">
                <div v-if="s.faqs.length" class="vd-stack vd-stack--tight">
                    <h2 class="vd-h2">{{ t('faqTitle') }}</h2>
                    <div class="vd-faqs">
                        <details v-for="(f, i) in s.faqs" :key="i" class="vd-faq" :open="i === 0">
                            <summary>{{ f.q }}</summary>
                            <p class="vd-muted">{{ f.a }}</p>
                        </details>
                    </div>
                </div>
                <div class="vd-stack vd-stack--tight">
                    <h2 v-if="!s.faqs.length" class="vd-h2">{{ t('visit') }}</h2>
                    <div v-if="hasMap" class="vd-map">
                        <SiteMap :lat="s.address.lat!" :lng="s.address.lng!" :label="`${s.name}, ${place}`" />
                    </div>
                    <div class="vd-addr">
                        <b>{{ s.address.line }}</b>
                        <span v-if="s.address.landmark" class="vd-muted">{{ t('landmark') }}: {{ s.address.landmark }}</span>
                    </div>
                    <div class="vd-cta">
                        <a v-if="s.address.directions_url" :href="s.address.directions_url" class="vd-btn vd-btn--blue" target="_blank" rel="noopener" @click="tap('directions')">{{ t('directions') }}</a>
                        <a v-if="s.contact.tel_link" :href="s.contact.tel_link" class="vd-btn vd-btn--line" @click="tap('call')">{{ t('callNumber', { phone: prettyPhone(phone) }) }}</a>
                    </div>
                </div>
            </div>
        </section>

        <footer class="vd-foot">
            <div class="vd-wrap vd-foot__in">
                <span><b>{{ s.name }}</b><template v-if="s.address.line"> · {{ s.address.line }}</template><template v-if="phone"> · +91 {{ prettyPhone(phone) }}</template></span>
                <span class="vd-foot__links">
                    <a v-if="s.socials.instagram" :href="s.socials.instagram" rel="noopener" target="_blank">Instagram</a>
                    <a v-if="s.socials.facebook" :href="s.socials.facebook" rel="noopener" target="_blank">Facebook</a>
                    <a v-if="s.socials.youtube" :href="s.socials.youtube" rel="noopener" target="_blank">YouTube</a>
                    <a v-if="s.feedback_url" :href="s.feedback_url">{{ t('rateUs') }}</a>
                    <span>{{ t('allRights', { year, name: s.name }) }}</span>
                    <a href="/" class="vd-made">{{ t('madeWith') }}</a>
                </span>
            </div>
        </footer>

        <div v-if="hasContact" class="vd-sticky vd-mob">
            <a v-if="s.contact.tel_link" :href="s.contact.tel_link" class="vd-btn vd-btn--line" @click="tap('call')">{{ t('call') }}</a>
            <a v-if="s.contact.whatsapp_link" :href="s.contact.whatsapp_link" class="vd-btn vd-btn--yellow" @click="tap('whatsapp')">{{ t('admission') }}</a>
        </div>
    </div>
</template>

<style scoped>
.vd {
    --blue: #1e3a8a;
    --blue2: #22429a;
    --navy: #0f1e4a;
    --navy2: #182b66;
    --yellow: #facc15;
    --ink: #0f1e4a;
    --muted: #475489;
    --tint: #eef2ff;
    --line: #e0e7ff;
    --line2: #c7d2fe;
    --blue-hover: #2547a4;
    --yellow-hover: #fde047;
    --blue-line: #5671c2;
    --on-blue: #dbe4ff;
    --yellow-pale: #fef3c7;
    --yellow-ink: #a16207;
    --blue-pale: #dbe4ff;
    --navy-line: #33478a;
    --px: 56px;
    --sec: 96px;
    --gap: 64px;
    --font: Lexend, 'Noto Sans Devanagari', system-ui, sans-serif;
    background: #fff;
    color: var(--ink);
    font: 400 16px/1.6 var(--font);
    min-height: 100vh;
    -webkit-font-smoothing: antialiased;
    --se-bg: #fff;
    --se-fg: var(--ink);
    --se-muted: var(--muted);
    --se-line: var(--line2);
    --se-acc: var(--blue);
    --se-acc-fg: #fff;
    --se-radius: 12px;
}
.vd a {
    color: inherit;
}
.vd p {
    margin: 0;
}
.vd-wrap {
    max-width: 1240px;
    margin: 0 auto;
    padding: 0 var(--px);
    box-sizing: border-box;
}
.vd-vh {
    position: absolute;
    width: 1px;
    height: 1px;
    overflow: hidden;
    clip: rect(0 0 0 0);
    white-space: nowrap;
}
.vd-muted {
    color: var(--muted);
}
.vd-small {
    font-size: 13.5px;
    line-height: 1.4;
}
.vd-stack {
    display: flex;
    flex-direction: column;
    gap: 32px;
}
.vd-stack--tight {
    gap: 16px;
}
.vd-row {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: flex-end;
    gap: 12px 24px;
}
.vd-h1 {
    margin: 0;
    font: 700 clamp(38px, 4.8vw, 62px) / 1.06 var(--font);
    letter-spacing: -0.035em;
    text-wrap: balance;
    overflow-wrap: break-word;
}
.vd-h2 {
    margin: 0;
    font: 700 clamp(30px, 3.2vw, 42px) / 1.12 var(--font);
    letter-spacing: -0.03em;
}
.vd-h3 {
    margin: 0;
    font: 600 21px/1.25 var(--font);
    letter-spacing: -0.01em;
}
.vd-h3--sm {
    font-size: 18px;
}

/* header */
.vd-head {
    background: #fff;
    border-bottom: 1px solid var(--line);
    position: sticky;
    top: 0;
    z-index: 10;
}
.vd-head__in {
    display: flex;
    align-items: center;
    gap: 24px;
    padding-top: 14px;
    padding-bottom: 14px;
}
.vd-brand {
    display: flex;
    align-items: center;
    gap: 10px;
    text-decoration: none;
    min-width: 0;
}
.vd-logo {
    width: 40px;
    height: 40px;
    border-radius: 10px;
    object-fit: cover;
    flex-shrink: 0;
}
.vd-logo--mark {
    background: var(--yellow);
    color: var(--blue);
    display: grid;
    place-items: center;
    font: 700 19px/1 var(--font);
}
.vd-brand__txt {
    display: flex;
    flex-direction: column;
    gap: 4px;
    min-width: 0;
}
.vd-brand__name {
    font: 700 18px/1.1 var(--font);
}
.vd-brand__sub {
    font: 400 12.5px/1.2 var(--font);
    color: var(--muted);
}
.vd-nav {
    display: flex;
    gap: 26px;
    margin-left: auto;
    font: 500 14.5px/1 var(--font);
}
.vd-nav a {
    text-decoration: none;
}
.vd-nav a:hover {
    color: var(--blue);
}
.vd-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 48px;
    padding: 0 20px;
    border-radius: 12px;
    text-decoration: none;
    font: 600 15px/1.15 var(--font);
    text-align: center;
    box-sizing: border-box;
}
.vd-btn--lg {
    min-height: 54px;
    padding: 0 22px;
    font-size: 16px;
}
.vd-btn--blue {
    background: var(--blue);
    color: #fff !important;
}
.vd-btn--blue:hover {
    background: var(--blue-hover);
}
.vd-btn--yellow {
    background: var(--yellow);
    color: var(--navy) !important;
}
.vd-btn--yellow:hover {
    background: var(--yellow-hover);
}
.vd-btn--ghost {
    border: 1.5px solid var(--blue-line);
    color: #fff !important;
}
.vd-btn--ghost:hover {
    border-color: #fff;
}
.vd-btn--line {
    border: 1.5px solid var(--line2);
    color: var(--ink);
    background: #fff;
}
.vd-menu {
    margin-left: auto;
    position: relative;
}
.vd-menu summary {
    list-style: none;
    width: 44px;
    height: 44px;
    border-radius: 10px;
    border: 1px solid var(--line);
    display: grid;
    place-items: center;
    cursor: pointer;
}
.vd-menu summary::-webkit-details-marker {
    display: none;
}
.vd-menu__list {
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
    box-shadow: 0 14px 36px rgba(15, 30, 74, 0.14);
}
.vd-menu__list a {
    padding: 13px 14px;
    border-radius: 10px;
    text-decoration: none;
}
.vd-menu__list a:hover {
    background: var(--tint);
}

/* hero */
.vd-hero {
    position: relative;
    overflow: hidden;
    background: var(--blue);
    color: #fff;
    padding: 80px 0 96px;
}
.vd-hero__deco {
    position: absolute;
    right: -30px;
    top: -60px;
    font: 700 440px/1 Lexend, sans-serif;
    letter-spacing: -0.06em;
    color: var(--blue2);
    pointer-events: none;
    user-select: none;
}
.vd-hero__grid {
    position: relative;
    display: grid;
    grid-template-columns: minmax(0, 1.4fr) minmax(0, 1fr);
    gap: var(--gap);
    align-items: center;
}
.vd-hero__grid.solo {
    grid-template-columns: minmax(0, 1fr);
    max-width: 880px;
    margin-left: 0;
}
.vd-hero__copy {
    display: flex;
    flex-direction: column;
    gap: 22px;
}
.vd-pill {
    align-self: flex-start;
    background: var(--yellow);
    color: var(--navy);
    font: 600 13px/1.2 var(--font);
    padding: 8px 12px;
    border-radius: 99px;
}
.vd-lead {
    font-size: 17.5px;
    line-height: 1.6;
    color: var(--on-blue);
    max-width: 560px;
}
.vd-hero__offer {
    font-size: 15px;
    color: var(--yellow);
}
.vd-cta {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
}
.vd-card {
    background: #fff;
    color: var(--ink);
    border-radius: 18px;
    padding: 26px;
    display: flex;
    flex-direction: column;
}
.vd-card__head {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: center;
    gap: 8px 12px;
    padding-bottom: 12px;
}
.vd-card__title {
    font: 600 13px/1.2 var(--font);
    color: var(--blue);
    letter-spacing: 0.06em;
    text-transform: uppercase;
}
.vd-card__row {
    display: flex;
    justify-content: space-between;
    gap: 14px;
    padding: 13px 0;
    border-top: 1px solid var(--line);
    font-size: 15px;
    line-height: 1.35;
}
.vd-card__row span:first-child {
    font-weight: 500;
}
.vd-card__row span:last-child {
    color: var(--muted);
    text-align: right;
}
.vd-status {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    font: 500 13px/1.2 var(--font);
    color: var(--muted);
}
.vd-status i {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #16a34a;
}
.vd-status.closed i {
    background: #dc2626;
}

/* brands */
.vd-brands {
    border-bottom: 1px solid var(--line);
}
.vd-brands__in {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 10px;
    padding-top: 20px;
    padding-bottom: 20px;
}
.vd-brands__k {
    font: 500 14px/1.2 var(--font);
    color: var(--muted);
    margin-right: 8px;
}
.vd-chip {
    background: var(--tint);
    color: var(--blue);
    font: 600 13.5px/1.2 var(--font);
    padding: 8px 12px;
    border-radius: 99px;
}

/* sections */
.vd-sec {
    padding: var(--sec) 0;
}
.vd-sec--tint {
    background: var(--tint);
}
.vd-sec--navy {
    background: var(--navy);
    color: #fff;
}
.vd-onnavy {
    color: var(--line2);
}
.vd-courses {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
}
.vd-course {
    border: 1.5px solid var(--line);
    border-radius: 18px;
    padding: 24px;
    display: flex;
    flex-direction: column;
    gap: 12px;
}
.vd-course p {
    font-size: 15px;
}
.vd-course__fee {
    margin-top: auto;
    padding-top: 12px;
    border-top: 1px solid var(--line);
    font-size: 15px;
}
.vd-course__fee b {
    font-weight: 600;
}
.vd-results {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 14px;
}
.vd-result {
    border-radius: 18px;
    background: var(--tint);
    padding: 22px;
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.vd-sec--tint .vd-result {
    background: #fff;
}
.vd-result.first {
    background: var(--yellow);
}
.vd-result__t {
    font: 600 19px/1.25 var(--font);
}
.vd-result__t.mark {
    font: 700 40px/1 var(--font);
    letter-spacing: -0.03em;
}
.vd-result__x {
    font-size: 14.5px;
    line-height: 1.45;
    color: var(--muted);
}
.vd-result.first .vd-result__x {
    color: var(--navy);
}
.vd-steps {
    margin: 0;
    padding: 0;
    list-style: none;
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 16px;
}
.vd-steps li {
    background: #fff;
    border-radius: 18px;
    padding: 22px;
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.vd-steps li p {
    font-size: 15px;
}
.vd-steps__no {
    width: 38px;
    height: 38px;
    border-radius: 50%;
    background: var(--yellow);
    display: grid;
    place-items: center;
    font: 700 17px/1 var(--font);
}
.vd-products {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 16px;
}
.vd-product {
    border: 1.5px solid var(--line);
    border-radius: 18px;
    overflow: hidden;
    display: flex;
    flex-direction: column;
}
.vd-product__img {
    aspect-ratio: 4 / 3;
    position: relative;
    background: var(--tint);
}
.vd-product__img img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.vd-product__ini {
    font-size: 36px;
    line-height: 1;
}
.vd-product__ph {
    position: absolute;
    inset: 0;
    display: grid;
    place-items: center;
    color: var(--blue);
    background: var(--tint);
}
.vd-product__ph.c1 {
    background: var(--yellow-pale);
    color: var(--yellow-ink);
}
.vd-product__ph.c2 {
    background: var(--blue-pale);
}
.vd-product__tag {
    position: absolute;
    left: 10px;
    top: 10px;
    background: var(--yellow);
    color: var(--navy);
    font: 600 12px/1.2 var(--font);
    padding: 6px 9px;
    border-radius: 99px;
}
.vd-product__body {
    padding: 16px;
    display: flex;
    flex-direction: column;
    gap: 6px;
    flex: 1;
}
.vd-product__name {
    margin: 0;
    font: 600 16px/1.3 var(--font);
}
.vd-product__price {
    margin-top: auto;
    padding-top: 6px;
    font: 700 17px/1 var(--font);
}
.vd-product__price s {
    font-size: 13px;
    font-weight: 400;
}
.vd-gallery {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
    gap: 12px;
}
.vd-gallery figure {
    margin: 0;
    aspect-ratio: 4 / 3;
    border-radius: 18px;
    overflow: hidden;
}
.vd-gallery img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.vd-reviews {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 16px;
}
.vd-review {
    margin: 0;
    border-radius: 18px;
    background: var(--navy2);
    padding: 22px;
    display: flex;
    flex-direction: column;
    gap: 14px;
}
.vd-review blockquote {
    margin: 0;
    font-size: 15.5px;
    line-height: 1.6;
}
.vd-review figcaption {
    margin-top: auto;
    font-size: 13.5px;
    line-height: 1.35;
    color: var(--line2);
}
.vd-review b {
    color: #fff;
    font-weight: 600;
}
.vd-stars {
    display: flex;
    gap: 3px;
    color: var(--navy-line);
}
.vd-stars .on {
    color: var(--yellow);
}
.vd-enq {
    display: grid;
    grid-template-columns: minmax(0, 0.8fr) minmax(0, 1.2fr);
    gap: var(--gap);
    align-items: start;
}
.vd-enq__form {
    background: #fff;
    border: 1.5px solid var(--line);
    border-radius: 18px;
    padding: 24px;
}
.vd-visit {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: var(--gap);
}
.vd-visit.solo {
    grid-template-columns: minmax(0, 1fr);
    max-width: 760px;
    margin-left: 0;
}
.vd-faqs {
    display: flex;
    flex-direction: column;
    gap: 12px;
}
.vd-faq {
    border: 1.5px solid var(--line);
    border-radius: 14px;
    padding: 16px 18px;
}
.vd-faq summary {
    font: 600 15.5px/1.4 var(--font);
    cursor: pointer;
}
.vd-faq p {
    margin-top: 10px;
    font-size: 15px;
}
.vd-map {
    border-radius: 18px;
    overflow: hidden;
    height: 320px;
    background: var(--tint);
}
.vd-addr {
    display: flex;
    flex-direction: column;
    gap: 4px;
    font-size: 15.5px;
}
.vd-addr b {
    font-weight: 600;
}

/* footer */
.vd-foot {
    background: var(--blue);
    color: var(--on-blue);
    padding: 36px 0 44px;
    font-size: 14px;
    line-height: 1.6;
}
.vd-foot__in {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    gap: 12px 32px;
}
.vd-foot b {
    color: #fff;
}
.vd-foot__links {
    display: flex;
    flex-wrap: wrap;
    gap: 6px 18px;
}
.vd-foot__links a {
    color: #fff;
}
.vd-foot .vd-made {
    color: var(--on-blue);
    text-decoration: none;
}

.vd-sticky {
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
.vd-sticky .vd-btn {
    min-height: 50px;
}

.vd-mob {
    display: none;
}
/* Tablets: the section links move into the menu, so the name and the main button keep their room. */
@media (max-width: 1023px) {
    .vd {
        --px: 32px;
    }
    .vd-nav.vd-desk {
        display: none !important;
    }
    .vd-menu.vd-mob {
        display: block;
    }
}
@media (max-width: 760px) {
    .vd-btn {
        white-space: normal;
        text-align: center;
        line-height: 1.2;
    }
    .vd {
        --px: 20px;
        --sec: 64px;
        --gap: 32px;
    }
    .vd-desk {
        display: none !important;
    }
    .vd-mob {
        display: block;
    }
    .vd-sticky.vd-mob {
        display: grid;
    }
    .vd-hero {
        padding: 44px 0 56px;
    }
    .vd-hero__deco {
        font-size: 220px;
        right: -20px;
        top: -30px;
    }
    .vd-h1 {
        font-size: 36px;
    }
    .vd-h2 {
        font-size: 30px;
    }
    .vd-hero__grid,
    .vd-enq,
    .vd-visit {
        grid-template-columns: minmax(0, 1fr);
    }
    .vd-cta .vd-btn {
        flex: 1 1 100%;
    }
    .vd-card {
        padding: 20px;
    }
    .vd-card__row {
        flex-direction: column;
        gap: 2px;
    }
    .vd-card__row span:last-child {
        text-align: left;
    }
    .vd-courses,
    .vd-reviews {
        grid-template-columns: minmax(0, 1fr);
    }
    .vd-course {
        padding: 20px;
    }
    .vd-results,
    .vd-products {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }
    .vd-result {
        padding: 18px;
    }
    .vd-result__t.mark {
        font-size: 32px;
    }
    .vd-result__t {
        font-size: 17px;
    }
    .vd-product__body {
        padding: 12px;
    }
    .vd-enq__form {
        padding: 18px;
    }
    .vd-map {
        height: 220px;
    }
    .vd-foot {
        padding-bottom: 28px;
    }
}
</style>
