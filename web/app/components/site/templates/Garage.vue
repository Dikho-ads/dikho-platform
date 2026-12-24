<script setup lang="ts">
// Garage: workshops, repairs, driving schools. The shutter is half up, the light is on, and the vehicle stands inside.
import { prettyPhone, stars, trackTap, useSiteCopy, type PublicSite } from '~/utils/site';
import type { SiteWordKey } from '~/utils/site-words';

const props = defineProps<{ site: PublicSite }>();
const s = computed(() => props.site);
const show = useSiteShow(() => props.site);

/** Words that depend on the kind of business (site-words.ts): this design only styles them. */
const FROM_TYPE: Record<string, SiteWordKey> = {
    navServices: 'servicesNav',
    navVisit: 'visitNav',
    book: 'cta',
    bookShort: 'ctaShort',
    servicesTitle: 'servicesTitle',
    servicesNote: 'servicesNote',
    productsTitle: 'productsTitle',
    stepsTitle: 'stepsTitle',
    photosTitle: 'photosTitle',
    visitTitle: 'visitTitle',
    faqTitle: 'faqTitle',
    whyUs: 'whyTitle',
    reviews: 'reviewsTitle',
};
const t = useSiteCopy(props.site, {
    navReviews: { en: 'Reviews', hi: 'रिव्यू', mr: 'रिव्ह्यू' },
}, FROM_TYPE);

const place = computed(() => [s.value.address.area, s.value.address.city].filter(Boolean).join(', '));
const sub = computed(() => [s.value.type.label, s.value.address.city].filter(Boolean).join(' · '));
const phone = computed(() => s.value.contact.phone || s.value.contact.whatsapp);
const hasContact = computed(() => !!(s.value.contact.tel_link || s.value.contact.whatsapp_link));
const year = new Date().getFullYear();
const tap = (kind: 'call' | 'whatsapp' | 'directions') => trackTap(s.value.slug, kind);
</script>

<template>
    <div class="ga" :style="show.vars" :lang="s.locale">
        <div class="ga-hazard" aria-hidden="true"></div>

        <header class="ga-head">
            <div class="ga-wrap ga-head__in">
                <a href="#top" class="ga-brand">
                    <img v-if="s.logo_url" :src="s.logo_url" alt="" class="ga-logo" width="42" height="42" />
                    <span v-else class="ga-logo ga-logo--mark" aria-hidden="true">
                        <b v-if="s.type.group !== 'auto'">{{ s.name.trim().charAt(0).toUpperCase() }}</b>
                        <svg v-else width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.5 5.5a4 4 0 0 0-5 5L4 16l4 4 5.5-5.5a4 4 0 0 0 5-5l-2.5 2.5-2.5-.5-.5-2.5z"></path></svg>
                    </span>
                    <span class="ga-brand__txt">
                        <span class="ga-brand__name">{{ s.name }}</span>
                        <span class="ga-brand__sub">{{ sub }}</span>
                    </span>
                </a>
                <nav class="ga-nav ga-desk" aria-label="Sections">
                    <a v-if="s.services.length" href="#services">{{ t('navServices') }}</a>
                    <a v-if="s.reviews.length" href="#reviews">{{ t('navReviews') }}</a>
                    <a href="#visit">{{ t('navVisit') }}</a>
                </nav>
                <a v-if="s.contact.tel_link" :href="s.contact.tel_link" class="ga-btn ga-btn--acc ga-desk" @click="tap('call')">{{ t('callNumber', { phone: prettyPhone(phone) }) }}</a>
                <details class="ga-menu ga-mob">
                    <summary :aria-label="t('openMenu')">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"></path></svg>
                    </summary>
                    <nav class="ga-menu__list">
                        <a v-if="s.services.length" href="#services">{{ t('navServices') }}</a>
                        <a v-if="s.reviews.length" href="#reviews">{{ t('navReviews') }}</a>
                        <a href="#visit">{{ t('navVisit') }}</a>
                        <a href="#enquire">{{ t('enquireTitle') }}</a>
                    </nav>
                </details>
            </div>
        </header>

        <section id="top" class="ga-hero">
            <div class="ga-wrap ga-hero__grid">
                <div class="ga-hero__copy">
                    <h1 class="ga-h1" :class="{ long: show.hero.long }"><span class="sk-vh">{{ s.name }}: </span>{{ show.hero.big }} <small>{{ show.hero.small }}</small></h1>
                    <SiteFacts :site="s" :t="t" class="ga-facts" />
                    <div class="ga-cta">
                        <a v-if="s.contact.whatsapp_link" :href="s.contact.whatsapp_link" class="ga-btn ga-btn--acc ga-btn--lg" @click="tap('whatsapp')"><svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4a8 8 0 0 0-6.9 12L4 20l4.1-1.1A8 8 0 1 0 12 4Z"></path></svg>{{ t('book') }}</a>
                        <a v-if="s.contact.tel_link" :href="s.contact.tel_link" class="ga-btn ga-btn--line ga-btn--lg" @click="tap('call')">{{ t('callNumber', { phone: prettyPhone(phone) }) }}</a>
                    </div>
                </div>
                <div class="ga-bay">
                    <div class="ga-shutter" aria-hidden="true"></div>
                    <SiteStage :view="show.stage" :name="s.name" :max="1" class="ga-stage" />
                    <div class="ga-edge" aria-hidden="true"></div>
                </div>
            </div>
        </section>

        <div v-if="s.offer" class="ga-wrap ga-offer">
            <SiteOffer :site="s" :t="t" />
        </div>

        <section v-if="s.services.length" id="services" class="ga-sec ga-sec--light">
            <div class="ga-wrap ga-stack">
                <h2 class="ga-h2">{{ t('servicesTitle') }}</h2>
                <SiteServices :items="s.services" :arts="show.services" />
                <p v-if="s.services.some((x) => x.price)" class="ga-note">{{ t('servicesNote') }}</p>
            </div>
        </section>

        <section v-if="s.products.length" id="products" class="ga-sec">
            <div class="ga-wrap ga-stack">
                <h2 class="ga-h2">{{ t('productsTitle') }}</h2>
                <div class="ga-products">
                    <article v-for="(p, i) in s.products" :key="p.id" class="ga-product">
                        <div class="ga-product__img">
                            <SiteArt :photo="p.image_url" :art="show.products[i]!" :name="p.name" />
                            <span v-if="p.offer" class="ga-product__tag">{{ p.offer }}</span>
                        </div>
                        <h3 class="ga-product__name">{{ p.name }}</h3>
                        <span v-if="p.price" class="ga-product__price">{{ p.price }} <s v-if="p.mrp">{{ p.mrp }}</s></span>
                        <p v-if="p.description" class="ga-product__txt">{{ p.description }}</p>
                    </article>
                </div>
            </div>
        </section>

        <section v-if="s.reviews.length" id="reviews" class="ga-sec ga-sec--alt">
            <div class="ga-wrap ga-stack">
                <div class="ga-row">
                    <h2 class="ga-h2">{{ t('reviews') }}</h2>
                    <span v-if="s.rating" class="ga-muted">{{ t('reviewsOn', { value: s.rating.value, source: s.rating.source, count: s.rating.count }) }}</span>
                </div>
                <div class="ga-grid3 sk-rail">
                    <figure v-for="(r, i) in s.reviews" :key="i" class="ga-review">
                        <div class="ga-stars" role="img" :aria-label="`${r.rating}/5`">
                            <svg v-for="(on, k) in stars(r.rating)" :key="k" width="18" height="18" viewBox="0 0 24 24" :class="{ on }" aria-hidden="true"><path fill="currentColor" d="M12 3.5l2.6 5.4 5.9.8-4.3 4.1 1 5.8L12 16.9 6.8 19.6l1-5.8L3.5 9.7l5.9-.8z"></path></svg>
                        </div>
                        <blockquote>{{ r.text }}</blockquote>
                        <figcaption class="ga-muted ga-small"><b>{{ r.name }}</b> · {{ r.source }} · {{ r.when }}</figcaption>
                    </figure>
                </div>
            </div>
        </section>

        <section v-if="s.highlights.length || s.about" id="about" class="ga-sec">
            <div class="ga-wrap ga-about" :class="{ solo: !s.highlights.length }">
                <div class="ga-about__copy">
                    <h2 class="ga-h2">{{ s.highlights.length ? t('whyUs') : t('aboutTitle') }}</h2>
                    <p v-if="s.about">{{ s.about }}</p>
                    <div v-if="s.brands.length" class="ga-tags">
                        <span v-for="b in s.brands" :key="b">{{ b }}</span>
                    </div>
                </div>
                <SiteTicks v-if="s.highlights.length" :items="s.highlights" />
            </div>
        </section>

        <section v-if="s.gallery.length >= 3" class="ga-sec ga-sec--tight">
            <div class="ga-wrap ga-stack">
                <h2 class="ga-h2">{{ t('photosTitle') }}</h2>
                <div class="ga-gallery sk-rail">
                    <figure v-for="(g, i) in s.gallery" :key="i">
                        <img :src="g.url" :alt="g.caption || s.name" loading="lazy" />
                        <figcaption v-if="g.caption">{{ g.caption }}</figcaption>
                    </figure>
                </div>
            </div>
        </section>

        <section v-if="s.steps.length" class="ga-sec ga-sec--alt">
            <div class="ga-wrap ga-stack">
                <h2 class="ga-h2">{{ t('stepsTitle') }}</h2>
                <ol class="ga-steps sk-rail">
                    <li v-for="(st, i) in s.steps" :key="i" class="ga-step">
                        <span class="ga-step__no">{{ i + 1 }}</span>
                        <span class="ga-step__txt">
                            <h3 class="ga-h3">{{ st.title }}</h3>
                            <p class="ga-muted">{{ st.text }}</p>
                        </span>
                    </li>
                </ol>
            </div>
        </section>

        <section id="enquire" class="ga-sec ga-sec--light">
            <div class="ga-wrap ga-enq">
                <div class="ga-stack ga-enq__copy">
                    <h2 class="ga-h2">{{ t('enquireTitle') }}</h2>
                    <p class="ga-note">{{ t('enquireText') }}</p>
                </div>
                <SiteEnquiry :site="s" :t="t" class="ga-enq__form" />
            </div>
        </section>

        <section id="visit" class="ga-sec">
            <div class="ga-wrap ga-visit" :class="{ solo: !s.faqs.length }">
                <div class="ga-stack ga-stack--sm">
                    <h2 class="ga-h2">{{ t('visitTitle') }}</h2>
                    <div v-if="s.address.lat && s.address.lng" class="ga-map">
                        <SiteMap :lat="s.address.lat" :lng="s.address.lng" :label="`${s.name}, ${place}`" />
                    </div>
                    <div class="ga-row ga-row--center">
                        <span class="ga-addr">
                            <b>{{ s.address.line }}</b>
                            <span v-if="s.address.landmark" class="ga-muted">{{ t('landmark') }}: {{ s.address.landmark }}</span>
                        </span>
                        <a v-if="s.address.directions_url" :href="s.address.directions_url" class="ga-btn ga-btn--acc" target="_blank" rel="noopener" @click="tap('directions')">{{ t('directions') }}</a>
                    </div>
                    <div v-if="s.hours.length">
                        <div v-for="h in s.hours" :key="h.days" class="ga-hours__row">
                            <span class="ga-muted">{{ h.days }}</span><span>{{ h.time }}</span>
                        </div>
                    </div>
                </div>
                <div v-if="s.faqs.length" class="ga-stack ga-stack--sm">
                    <h2 class="ga-h2">{{ t('faqTitle') }}</h2>
                    <div>
                        <details v-for="(f, i) in s.faqs" :key="i" class="ga-faq">
                            <summary>{{ f.q }}</summary>
                            <p class="ga-muted">{{ f.a }}</p>
                        </details>
                    </div>
                </div>
            </div>
        </section>

        <footer class="ga-foot">
            <div class="ga-wrap ga-foot__in">
                <span>
                    <b class="ga-foot__name">{{ s.name }}</b>
                    <template v-if="s.address.line"> · {{ s.address.line }}</template>
                    <template v-if="phone"> · +91 {{ prettyPhone(phone) }}</template>
                </span>
                <span class="ga-foot__links">
                    <a v-if="s.socials.instagram" :href="s.socials.instagram" rel="noopener" target="_blank">Instagram</a>
                    <a v-if="s.socials.facebook" :href="s.socials.facebook" rel="noopener" target="_blank">Facebook</a>
                    <a v-if="s.socials.youtube" :href="s.socials.youtube" rel="noopener" target="_blank">YouTube</a>
                    <a v-if="s.feedback_url" :href="s.feedback_url">{{ t('rateUs') }}</a>
                    <span>{{ t('allRights', { year, name: s.name }) }}</span>
                    <a href="/" class="ga-made">{{ t('madeWith') }}</a>
                </span>
            </div>
        </footer>

        <div v-if="hasContact" class="ga-sticky ga-mob">
            <a v-if="s.contact.tel_link" :href="s.contact.tel_link" @click="tap('call')">{{ t('call') }}</a>
            <a v-if="s.contact.whatsapp_link" :href="s.contact.whatsapp_link" class="acc" @click="tap('whatsapp')">{{ t('bookShort') }}</a>
        </div>
    </div>
</template>

<style scoped>
.ga {
    --bg: #161616;
    --bg2: #1f1f1f;
    --fg: #f2f2f2;
    --fg2: #e0e0e0;
    --muted: #b3b3b3;
    --body: #c7c7c7;
    --line: #2e2e2e;
    --line2: #3a3a3a;
    --acc: #ffc400;
    --acc-hover: #ffd23f;
    --body: Saira, 'Noto Sans Devanagari', system-ui, sans-serif;
    --px: 56px;
    --sec: 84px;
    --cond: 'Saira Condensed', 'Noto Sans Devanagari', sans-serif;
    --body-font: Saira, 'Noto Sans Devanagari', system-ui, sans-serif;
    background: var(--bg);
    color: var(--fg);
    font: 400 16px/1.6 var(--body);
    min-height: 100vh;
    -webkit-font-smoothing: antialiased;
    --se-bg: #ffffff;
    --se-fg: #161616;
    --se-muted: #4d4d4d;
    --se-line: #c9c9c9;
    --se-acc: #161616;
    --se-acc-fg: var(--acc);
    --se-radius: 0px;
    /* shared parts (SiteOffer, SiteServices, SiteTicks) */
    --sv-radius: 0px;
    --sv-radius-s: 0px;
    --so-bg: var(--acc);
    --so-fg: var(--bg);
    --so-tag: var(--bg);
    --so-tag-fg: var(--acc);
    --so-radius: 0px;
    --st-mark: var(--acc);
    --st-on: var(--bg);
}
.ga a {
    color: inherit;
}
.ga p {
    margin: 0;
}
.ga-wrap {
    max-width: 1240px;
    margin: 0 auto;
    padding: 0 var(--px);
    box-sizing: border-box;
}
.ga-muted {
    color: var(--muted);
}
.ga-small {
    font-size: 13.5px;
    line-height: 1.4;
}
.ga-stack {
    display: flex;
    flex-direction: column;
    gap: 32px;
}
.ga-stack--sm {
    gap: 18px;
}
.ga-row {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: flex-end;
    gap: 12px 16px;
}
.ga-row--center {
    align-items: center;
}
.ga-h1 {
    margin: 0;
    font: 800 clamp(58px, 8vw, 118px) / 0.92 var(--cond);
    text-transform: uppercase;
    text-wrap: balance;
}
.ga-h1.long {
    font-size: clamp(44px, 6.1vw, 89px);
}
.ga-h1 small {
    display: block;
    margin-top: 22px;
    font: 500 18.5px/1.45 var(--body-font);
    letter-spacing: 0;
    text-transform: none;
    color: var(--fg2);
}
.ga-h2 {
    margin: 0;
    font: 800 clamp(38px, 4.2vw, 58px) / 0.98 var(--cond);
    text-transform: uppercase;
}
.ga-h3 {
    margin: 0;
    font: 700 21px/1.15 var(--cond);
    text-transform: uppercase;
}

.ga-hazard {
    height: 8px;
    background: repeating-linear-gradient(135deg, var(--acc) 0 14px, var(--bg) 14px 28px);
}
.ga-head {
    border-bottom: 1px solid var(--line);
    background: var(--bg);
    position: sticky;
    top: 0;
    z-index: 10;
}
.ga-head__in {
    display: flex;
    align-items: center;
    gap: 24px;
    padding-top: 14px;
    padding-bottom: 14px;
}
.ga-brand {
    display: flex;
    align-items: center;
    gap: 12px;
    text-decoration: none;
    min-width: 0;
}
.ga-brand__txt {
    display: flex;
    flex-direction: column;
    gap: 3px;
    min-width: 0;
}
.ga-brand__name {
    font: 800 22px/1 var(--cond);
    text-transform: uppercase;
    letter-spacing: 0.02em;
}
.ga-brand__sub {
    font-size: 12.5px;
    line-height: 1.2;
    color: var(--muted);
}
.ga-logo {
    width: 42px;
    height: 42px;
    object-fit: cover;
    flex-shrink: 0;
}
.ga-logo--mark {
    background: var(--acc);
    color: var(--bg);
    display: grid;
    place-items: center;
}
.ga-nav {
    display: flex;
    gap: 24px;
    margin-left: auto;
    font-weight: 500;
    font-size: 15px;
}
.ga-nav a {
    color: var(--fg2);
    text-decoration: none;
}
.ga-nav a:hover {
    color: var(--acc);
}
.ga-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 9px;
    min-height: 46px;
    padding: 0 20px;
    text-decoration: none;
    font: 700 15px/1 var(--body);
    white-space: nowrap;
}
.ga-btn--lg {
    min-height: 54px;
    padding: 0 24px;
    font-size: 16px;
}
.ga-btn--acc {
    background: var(--acc);
    color: var(--bg) !important;
}
.ga-btn--acc:hover {
    background: var(--acc-hover);
}
.ga-btn--line {
    border: 1.5px solid #4a4a4a;
    color: var(--fg);
    font-weight: 600;
}
.ga-btn--line:hover {
    border-color: var(--acc);
}
.ga-menu {
    margin-left: auto;
    position: relative;
}
.ga-menu summary {
    list-style: none;
    width: 44px;
    height: 44px;
    border: 1px solid var(--line2);
    display: grid;
    place-items: center;
    cursor: pointer;
}
.ga-menu summary::-webkit-details-marker {
    display: none;
}
.ga-menu__list {
    position: absolute;
    right: 0;
    top: 52px;
    background: var(--bg2);
    border: 1px solid var(--line2);
    border-top: 3px solid var(--acc);
    padding: 6px;
    display: flex;
    flex-direction: column;
    min-width: 210px;
}
.ga-menu__list a {
    padding: 12px 14px;
    text-decoration: none;
    font-weight: 500;
}
.ga-menu__list a:hover {
    background: var(--line);
}

/* hero: the bay, with its shutter half up and the light on */
.ga-hero {
    padding: 56px 0 72px;
}
.ga-hero__grid {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1.06fr);
    gap: 56px;
    align-items: center;
}
.ga-hero__copy {
    display: flex;
    flex-direction: column;
    gap: 28px;
}
.ga-facts {
    --sf-star: var(--acc);
}
.ga-cta {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
}
.ga-bay {
    position: relative;
    padding: 0 16px;
    background: #2b2b2b;
    box-shadow: 0 60px 120px -30px color-mix(in srgb, var(--acc) 40%, transparent);
}
.ga-shutter {
    position: relative;
    z-index: 1;
    height: 116px;
    background: linear-gradient(90deg, transparent calc(50% - 46px), #191919 0 calc(50% + 46px), transparent 0) 0 calc(100% - 9px) / 100% 7px no-repeat, repeating-linear-gradient(#5a5e64 0 3px, #44474c 3px 15px, #303236 15px 19px);
    box-shadow: 0 16px 22px -6px rgb(0 0 0 / 0.55);
}
.ga-stage {
    height: 420px;
}
.ga-stage.ss--scene {
    padding: 34px 30px 24px;
    box-sizing: border-box;
    background: radial-gradient(70% 60% at 50% 0, #fff 0, transparent 100%), linear-gradient(var(--sa-1) 74%, color-mix(in srgb, var(--sa-1) 72%, #8d929a) 74%);
}
.ga-stage.ss--scene > :deep(img) {
    object-position: 50% 100%;
}
.ga-edge {
    height: 18px;
    margin: 0 -16px;
    background: repeating-linear-gradient(-45deg, var(--acc) 0 18px, #161616 18px 36px);
}
.ga-offer {
    padding-bottom: 56px;
}
.ga-tags {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}
.ga-tags span {
    font-weight: 500;
    font-size: 14.5px;
    line-height: 1;
    color: var(--fg2);
    border: 1px solid var(--line2);
    padding: 9px 12px;
}

/* sections */
.ga-sec {
    padding: var(--sec) 0;
}
.ga-sec--tight {
    padding-top: 0;
}
.ga-sec--light {
    background: #f2f2f2;
    color: var(--bg);
}
.ga-sec--alt {
    background: var(--bg2);
    border-top: 1px solid var(--line);
    border-bottom: 1px solid var(--line);
}
.ga-note {
    font-weight: 500;
    font-size: 14.5px;
    line-height: 1.4;
    color: #4d4d4d;
}
.ga-products {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 36px 18px;
}
.ga-product {
    display: flex;
    flex-direction: column;
    gap: 5px;
    min-width: 0;
}
.ga-product__img {
    position: relative;
    aspect-ratio: 1;
    overflow: hidden;
    margin-bottom: 10px;
    background: var(--sa-3);
}
.ga-product:nth-child(even) .ga-product__img {
    background: var(--sa-2);
}
.ga-product__img img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.ga-product__tag {
    position: absolute;
    left: 12px;
    top: 12px;
    background: var(--acc);
    color: var(--bg);
    font-weight: 700;
    font-size: 14px;
    line-height: 1;
    padding: 8px 10px;
}
.ga-product__name {
    margin: 0;
    font-weight: 600;
    font-size: 17px;
    line-height: 1.3;
}
.ga-product__price {
    font: 800 28px/1 var(--cond);
    color: var(--acc);
}
.ga-product__price s {
    font-size: 0.68em;
    font-weight: 400;
    opacity: 0.65;
}
.ga-product__txt {
    font-size: 15px;
    line-height: 1.45;
    opacity: 0.78;
}
.ga-about {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1.1fr);
    gap: 40px 72px;
    align-items: start;
}
.ga-about.solo {
    grid-template-columns: minmax(0, 760px);
}
.ga-about__copy {
    display: flex;
    flex-direction: column;
    gap: 18px;
}
.ga-about__copy p {
    font-size: 17px;
    line-height: 1.6;
    opacity: 0.85;
}
.ga-steps {
    margin: 0;
    padding: 0;
    list-style: none;
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px 40px;
}
.ga-step {
    display: flex;
    gap: 18px;
    align-items: flex-start;
    padding: 18px 0;
    border-top: 1px solid var(--line2);
}
.ga-step__no {
    width: 48px;
    height: 48px;
    flex-shrink: 0;
    display: grid;
    place-items: center;
    background: var(--acc);
    color: var(--bg);
    font: 800 26px/1 var(--cond);
}
.ga-step__txt {
    display: flex;
    flex-direction: column;
    gap: 6px;
}
.ga-step__txt p {
    font-size: 15px;
    line-height: 1.55;
    color: var(--body);
}
.ga-gallery {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 8px;
}
.ga-gallery figure {
    margin: 0;
    aspect-ratio: 1;
    position: relative;
    overflow: hidden;
    background: #2a2a2a;
}
.ga-gallery img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.ga-gallery figcaption {
    position: absolute;
    left: 10px;
    bottom: 10px;
    font-size: 12px;
    line-height: 1;
    background: var(--bg);
    padding: 6px 9px;
}
.ga-grid3 {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 16px;
}
.ga-review {
    margin: 0;
    padding: 22px;
    background: var(--bg);
    border: 1px solid var(--line);
    display: flex;
    flex-direction: column;
    gap: 14px;
}
.ga-review blockquote {
    margin: 0;
    font-size: 18px;
    line-height: 1.5;
    color: var(--fg);
}
.ga-review figcaption {
    margin-top: auto;
}
.ga-review b {
    color: var(--fg);
    font-weight: 600;
}
.ga-stars {
    display: flex;
    gap: 3px;
    color: var(--line2);
}
.ga-stars .on {
    color: var(--acc);
}
.ga-enq {
    display: grid;
    grid-template-columns: minmax(0, 0.8fr) minmax(0, 1.2fr);
    gap: 64px;
    align-items: start;
}
.ga-enq__copy {
    gap: 16px;
}
.ga-visit {
    display: grid;
    grid-template-columns: minmax(0, 1.1fr) minmax(0, 1fr);
    gap: 64px;
}
.ga-visit.solo {
    grid-template-columns: minmax(0, 1fr);
    max-width: 820px;
}
.ga-map {
    height: 300px;
    overflow: hidden;
    border: 1px solid var(--line);
}
.ga-addr {
    display: flex;
    flex-direction: column;
    gap: 4px;
    font-size: 15.5px;
    line-height: 1.5;
}
.ga-addr b {
    font-weight: 600;
}
.ga-hours__row {
    display: flex;
    justify-content: space-between;
    gap: 16px;
    padding: 12px 0;
    border-bottom: 1px solid var(--line);
    font-size: 15.5px;
}
.ga-faq {
    border-bottom: 1px solid var(--line);
    padding: 16px 0;
}
.ga-faq summary {
    font-weight: 600;
    font-size: 16.5px;
    line-height: 1.4;
    cursor: pointer;
}
.ga-faq summary::marker {
    color: var(--acc);
}
.ga-faq p {
    margin-top: 10px;
    font-size: 15px;
    color: var(--body);
}

.ga-foot {
    border-top: 1px solid var(--line);
    padding: 32px 0 44px;
    font-size: 14px;
    line-height: 1.6;
    color: var(--muted);
}
.ga-foot__in {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    gap: 12px 32px;
}
.ga-foot__name {
    color: var(--fg);
}
.ga-foot__links {
    display: flex;
    flex-wrap: wrap;
    gap: 8px 18px;
}
.ga-foot__links a {
    color: var(--fg);
}
.ga-made {
    text-decoration: none;
    opacity: 0.7;
}

.ga-sticky {
    position: sticky;
    bottom: 0;
    z-index: 10;
    display: grid;
    grid-auto-flow: column;
    grid-auto-columns: minmax(0, 1fr);
    background: var(--bg);
    border-top: 1px solid var(--line);
    padding-bottom: env(safe-area-inset-bottom);
}
.ga-sticky a {
    display: flex;
    align-items: center;
    justify-content: center;
    height: 56px;
    text-decoration: none;
    font-weight: 700;
    font-size: 15px;
}
.ga-sticky a.acc {
    background: var(--acc);
    color: var(--bg);
}

.ga-mob {
    display: none;
}
@media (max-width: 1000px) {
    .ga-products {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}
/* Tablets: the section links move into the menu, so the name and the main button keep their room. */
@media (max-width: 1023px) {
    .ga-hero__grid {
        gap: 32px;
    }
    .ga-shutter {
        height: 78px;
    }
    .ga-stage {
        height: 320px;
    }
    .ga {
        --px: 32px;
    }
    .ga-nav.ga-desk {
        display: none !important;
    }
    .ga-menu.ga-mob {
        display: block;
    }
}
@media (max-width: 760px) {
    .ga-btn {
        white-space: normal;
        text-align: center;
        line-height: 1.2;
    }
    .ga {
        --px: 20px;
        --sec: 48px;
    }
    .ga-desk {
        display: none !important;
    }
    .ga-mob {
        display: block;
    }
    .ga-sticky.ga-mob {
        display: grid;
    }
    .ga-brand__name {
        font-size: 20px;
    }
    .ga-hero {
        padding: 40px 0 56px;
    }
    .ga-hero__grid,
    .ga-visit,
    .ga-enq {
        grid-template-columns: minmax(0, 1fr);
        gap: 32px;
    }
    .ga-steps,
    .ga-grid3 {
        grid-template-columns: minmax(0, 1fr);
    }
    .ga-products {
        gap: 10px;
    }
    .ga-gallery {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .ga-map {
        height: 220px;
    }
    .ga-foot {
        padding-bottom: 28px;
    }
    .ga-hero {
        padding: 26px 0 40px;
    }
    .ga-hero__grid,
    .ga-about {
        grid-template-columns: minmax(0, 1fr);
        gap: 26px;
    }
    .ga-hero__copy {
        gap: 16px;
    }
    .ga-h1 small {
        margin-top: 12px;
        font-size: 16px;
    }
    /* the bar at the bottom of the screen has the same buttons */
    .ga-hero .ga-cta {
        display: none;
    }
    .ga-bay {
        padding: 0 10px;
    }
    .ga-shutter {
        height: 58px;
    }
    .ga-stage {
        height: auto;
        aspect-ratio: 1.3;
    }
    .ga-stage.ss--scene {
        padding: 20px 14px 14px;
    }
    .ga-edge {
        height: 13px;
        margin: 0 -10px;
    }
    .ga-offer {
        padding-bottom: 36px;
    }
    .ga-products {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 24px 12px;
    }
    .ga-product__txt {
        display: none;
    }
}
</style>
