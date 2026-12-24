<script setup lang="ts">
// Rasoi: food & sweets. A dark room and one big plate: the dish does the talking, then a menu with a picture of every item.
import { prettyPhone, stars, trackTap, useSiteCopy, type PublicSite } from '~/utils/site';
import type { SiteWordKey } from '~/utils/site-words';

const props = defineProps<{ site: PublicSite }>();
const s = computed(() => props.site);
const show = useSiteShow(() => props.site);

/** Words that depend on the kind of business (site-words.ts): this design only styles them. */
const FROM_TYPE: Record<string, SiteWordKey> = {
    navMenu: 'productsNav',
    navPhotos: 'photosNav',
    navVisit: 'visitNav',
    order: 'cta',
    orderShort: 'ctaShort',
    menuTitle: 'productsTitle',
    menuNote: 'productsNote',
    menuAll: 'productsTitle',
    alsoTitle: 'servicesTitle',
    whyTitle: 'whyTitle',
    stepsTitle: 'stepsTitle',
    photosTitle: 'photosTitle',
    reviewsTitle: 'reviewsTitle',
    faqTitle: 'faqTitle',
    visitTitle: 'visitTitle',
};
const t = useSiteCopy(props.site, {
    navReviews: { en: 'Reviews', hi: 'रिव्यू', mr: 'रिव्ह्यू' },
    reviewsAvg: { en: '{value} average · {count} {source} reviews', hi: 'औसत {value} · {source} पर {count} रिव्यू', mr: 'सरासरी {value} · {source} वर {count} रिव्ह्यू' },
}, FROM_TYPE);

type MenuItem = { key: string; name: string; detail: string | null; price: string | null; mrp: string | null; tag: string | null; image: string | null; art: string };
type MenuGroup = { title: string | null; items: MenuItem[] };

// The menu is the product list grouped by category, then the services ("we also do") as the last group.
const groups = computed<MenuGroup[]>(() => {
    const out: MenuGroup[] = [];
    const byTitle = new Map<string, MenuGroup>();
    for (const [i, p] of s.value.products.entries()) {
        const title = p.category?.trim() || '';
        let g = byTitle.get(title);
        if (!g) {
            g = { title: title || null, items: [] };
            byTitle.set(title, g);
            out.push(g);
        }
        g.items.push({ key: `p${p.id}`, name: p.name, detail: p.description, price: p.price, mrp: p.mrp, tag: p.offer, image: p.image_url, art: show.products[i]! });
    }
    if (out.length > 1) for (const g of out) g.title ??= t('menuAll');
    if (s.value.services.length) {
        out.push({
            title: out.length ? t('alsoTitle') : null,
            items: s.value.services.map((x, i) => ({ key: `s${i}`, name: x.name, detail: x.detail, price: x.price, mrp: null, tag: null, image: null, art: show.services[i]! })),
        });
    }
    return out;
});
const menuCount = computed(() => groups.value.reduce((n, g) => n + g.items.length, 0));
const place = computed(() => [s.value.address.area, s.value.address.city].filter(Boolean).join(', '));
const phone = computed(() => s.value.contact.phone || s.value.contact.whatsapp);
const hasContact = computed(() => !!(s.value.contact.tel_link || s.value.contact.whatsapp_link));
const initial = computed(() => s.value.name.trim().charAt(0).toUpperCase());
const year = new Date().getFullYear();
const tap = (kind: 'call' | 'whatsapp' | 'directions') => trackTap(s.value.slug, kind);
</script>

<template>
    <div class="ra" :style="show.vars" :lang="s.locale">
        <header class="ra-head">
            <div class="ra-wrap ra-head__in">
                <a href="#top" class="ra-brand">
                    <img v-if="s.logo_url" :src="s.logo_url" alt="" class="ra-logo" width="38" height="38" />
                    <span v-else class="ra-logo ra-logo--mark" aria-hidden="true">{{ initial }}</span>
                    <span class="ra-brand__name">{{ s.name }}</span>
                </a>
                <nav class="ra-nav ra-desk" aria-label="Sections">
                    <a v-if="menuCount" href="#menu">{{ t('navMenu') }}</a>
                    <a v-if="s.gallery.length >= 3" href="#photos">{{ t('navPhotos') }}</a>
                    <a v-if="s.reviews.length" href="#reviews">{{ t('navReviews') }}</a>
                    <a href="#visit">{{ t('navVisit') }}</a>
                </nav>
                <a v-if="s.contact.tel_link" :href="s.contact.tel_link" class="ra-btn ra-btn--acc ra-desk" @click="tap('call')">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 4h3l2 5-2.5 1.5a11 11 0 0 0 6 6L15 14l5 2v3a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"></path></svg>
                    {{ t('callNumber', { phone: prettyPhone(phone) }) }}
                </a>
                <details class="ra-menu ra-mob">
                    <summary :aria-label="t('openMenu')">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"></path></svg>
                    </summary>
                    <nav class="ra-menu__list">
                        <a v-if="menuCount" href="#menu">{{ t('navMenu') }}</a>
                        <a v-if="s.gallery.length >= 3" href="#photos">{{ t('navPhotos') }}</a>
                        <a v-if="s.reviews.length" href="#reviews">{{ t('navReviews') }}</a>
                        <a href="#visit">{{ t('navVisit') }}</a>
                        <a href="#enquire">{{ t('enquireTitle') }}</a>
                    </nav>
                </details>
            </div>
        </header>

        <section id="top" class="ra-hero">
            <div class="ra-wrap ra-hero__grid">
                <SiteStage :view="show.stage" :name="s.name" :max="1" class="ra-dish" />
                <div class="ra-hero__copy">
                    <h1 class="ra-h1" :class="{ long: show.hero.long }"><span class="ra-vh">{{ s.name }}: </span>{{ show.hero.big }} <small>{{ show.hero.small }}</small></h1>
                    <SiteFacts :site="s" :t="t" class="ra-facts" />
                    <div class="ra-cta">
                        <a v-if="s.contact.whatsapp_link" :href="s.contact.whatsapp_link" class="ra-btn ra-btn--acc ra-btn--lg" @click="tap('whatsapp')">
                            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4a8 8 0 0 0-6.9 12L4 20l4.1-1.1A8 8 0 1 0 12 4Z"></path></svg>
                            {{ t('order') }}
                        </a>
                        <a v-if="menuCount" href="#menu" class="ra-btn ra-btn--line ra-btn--lg">{{ t('menuTitle') }}</a>
                    </div>
                </div>
            </div>
        </section>

        <div v-if="s.offer" class="ra-wrap ra-offer">
            <SiteOffer :site="s" :t="t" />
        </div>

        <section v-if="menuCount" id="menu" class="ra-sec ra-cream">
            <div class="ra-wrap ra-stack ra-stack--lg">
                <div class="ra-row">
                    <h2 class="ra-h2">{{ t('menuTitle') }}</h2>
                    <span v-if="s.contact.whatsapp_link" class="ra-cream__muted">{{ t('menuNote') }}</span>
                </div>
                <div class="ra-groups">
                    <div v-for="(g, gi) in groups" :key="gi" class="ra-group">
                        <h3 v-if="g.title" class="ra-group__title">{{ g.title }}</h3>
                        <div class="ra-group__items">
                            <article v-for="it in g.items" :key="it.key" class="ra-item">
                                <span class="ra-item__img"><SiteArt :photo="it.image" :art="it.art" :name="it.name" /></span>
                                <div class="ra-item__body">
                                    <component :is="g.title ? 'h4' : 'h3'" class="ra-item__name">{{ it.name }}</component>
                                    <span v-if="it.tag" class="ra-item__tag">{{ it.tag }}</span>
                                    <span v-if="it.detail" class="ra-item__detail">{{ it.detail }}</span>
                                    <span v-if="it.price" class="ra-item__price">{{ it.price }}<s v-if="it.mrp">{{ it.mrp }}</s></span>
                                </div>
                            </article>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section v-if="s.reviews.length" id="reviews" class="ra-sec">
            <div class="ra-wrap ra-stack">
                <div class="ra-row">
                    <h2 class="ra-h2">{{ t('reviewsTitle') }}</h2>
                    <span v-if="s.rating" class="ra-soft">{{ t('reviewsAvg', { value: s.rating.value, source: s.rating.source, count: s.rating.count }) }}</span>
                </div>
                <div class="ra-grid3 sk-rail">
                    <figure v-for="(r, i) in s.reviews" :key="i" class="ra-review">
                        <div class="ra-stars" role="img" :aria-label="`${r.rating}/5`">
                            <svg v-for="(on, k) in stars(r.rating)" :key="k" width="18" height="18" viewBox="0 0 24 24" :class="{ on }" aria-hidden="true"><path fill="currentColor" d="M12 3.5l2.6 5.4 5.9.8-4.3 4.1 1 5.8L12 16.9 6.8 19.6l1-5.8L3.5 9.7l5.9-.8z"></path></svg>
                        </div>
                        <blockquote>{{ r.text }}</blockquote>
                        <figcaption class="ra-soft ra-small"><b>{{ r.name }}</b> · {{ r.source }} · {{ r.when }}</figcaption>
                    </figure>
                </div>
            </div>
        </section>

        <section v-if="s.highlights.length || s.about" id="about" class="ra-sec ra-deep">
            <div class="ra-wrap ra-about" :class="{ solo: !s.highlights.length }">
                <div class="ra-about__copy">
                    <h2 class="ra-h2">{{ s.highlights.length ? t('whyTitle') : t('aboutTitle') }}</h2>
                    <p v-if="s.about">{{ s.about }}</p>
                    <div v-if="s.brands.length" class="ra-tags">
                        <span v-for="b in s.brands" :key="b">{{ b }}</span>
                    </div>
                </div>
                <SiteTicks v-if="s.highlights.length" :items="s.highlights" />
            </div>
        </section>

        <section v-if="s.gallery.length >= 3" id="photos" class="ra-sec">
            <div class="ra-wrap ra-stack">
                <h2 class="ra-h2">{{ t('photosTitle', { name: s.name }) }}</h2>
                <div class="ra-gallery">
                    <figure v-for="(g, i) in s.gallery" :key="i" class="ra-photo">
                        <img :src="g.url" :alt="g.caption || s.name" loading="lazy" />
                        <figcaption v-if="g.caption">{{ g.caption }}</figcaption>
                    </figure>
                </div>
            </div>
        </section>

        <section v-if="s.steps.length" class="ra-sec">
            <div class="ra-wrap ra-stack">
                <h2 class="ra-h2">{{ t('stepsTitle') }}</h2>
                <ol class="ra-steps sk-rail">
                    <li v-for="(st, i) in s.steps" :key="i" class="ra-step">
                        <span class="ra-step__no">{{ i + 1 }}</span>
                        <div>
                            <h3 class="ra-h3">{{ st.title }}</h3>
                            <p class="ra-soft">{{ st.text }}</p>
                        </div>
                    </li>
                </ol>
            </div>
        </section>

        <section id="enquire" class="ra-sec ra-cream">
            <div class="ra-wrap ra-enq">
                <div class="ra-stack ra-enq__copy">
                    <h2 class="ra-h2">{{ t('enquireTitle') }}</h2>
                    <p class="ra-cream__muted">{{ t('enquireText') }}</p>
                </div>
                <SiteEnquiry :site="s" :t="t" class="ra-enq__form" />
            </div>
        </section>

        <section id="visit" class="ra-sec">
            <div class="ra-wrap ra-visit" :class="{ solo: !(s.address.lat && s.address.lng) }">
                <div class="ra-stack ra-visit__info">
                    <h2 class="ra-h2">{{ t('visitTitle') }}</h2>
                    <div v-if="s.address.line || s.address.landmark" class="ra-addr">
                        <b v-if="s.address.line">{{ s.address.line }}</b>
                        <span v-if="s.address.landmark" class="ra-soft">{{ t('landmark') }}: {{ s.address.landmark }}</span>
                    </div>
                    <div v-if="s.hours.length" class="ra-hours">
                        <div v-for="h in s.hours" :key="h.days" class="ra-hours__row">
                            <span class="ra-soft">{{ h.days }}</span><span>{{ h.time }}</span>
                        </div>
                    </div>
                    <div class="ra-cta">
                        <a v-if="s.address.directions_url" :href="s.address.directions_url" class="ra-btn ra-btn--acc" target="_blank" rel="noopener" @click="tap('directions')">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3l9 9-9 9-9-9z"></path><path d="M10 14v-2.5h4.5M13 9.5l1.5 2-1.5 2"></path></svg>
                            {{ t('directions') }}
                        </a>
                        <a v-if="s.contact.tel_link" :href="s.contact.tel_link" class="ra-btn ra-btn--line" @click="tap('call')">{{ t('call') }}</a>
                    </div>
                </div>
                <div v-if="s.address.lat && s.address.lng" class="ra-map">
                    <SiteMap :lat="s.address.lat" :lng="s.address.lng" :label="`${s.name}, ${place}`" />
                </div>
            </div>
        </section>

        <section v-if="s.faqs.length" class="ra-sec ra-sec--tight">
            <div class="ra-wrap ra-narrow ra-stack">
                <h2 class="ra-h2">{{ t('faqTitle') }}</h2>
                <div>
                    <details v-for="(f, i) in s.faqs" :key="i" class="ra-faq">
                        <summary>{{ f.q }}</summary>
                        <p class="ra-soft">{{ f.a }}</p>
                    </details>
                </div>
            </div>
        </section>

        <footer class="ra-foot">
            <div class="ra-wrap ra-foot__in">
                <div class="ra-foot__col">
                    <b class="ra-foot__name">{{ s.name }}</b>
                    <span v-if="s.address.line">{{ s.address.line }}</span>
                    <span v-if="phone">+91 {{ prettyPhone(phone) }}</span>
                </div>
                <div class="ra-foot__links">
                    <a v-if="s.socials.instagram" :href="s.socials.instagram" rel="noopener" target="_blank">Instagram</a>
                    <a v-if="s.socials.facebook" :href="s.socials.facebook" rel="noopener" target="_blank">Facebook</a>
                    <a v-if="s.socials.youtube" :href="s.socials.youtube" rel="noopener" target="_blank">YouTube</a>
                    <a v-if="s.feedback_url" :href="s.feedback_url">{{ t('rateUs') }}</a>
                    <span>{{ t('allRights', { year, name: s.name }) }}</span>
                    <a href="/" class="ra-made">{{ t('madeWith') }}</a>
                </div>
            </div>
        </footer>

        <div v-if="hasContact" class="ra-sticky ra-mob">
            <a v-if="s.contact.tel_link" :href="s.contact.tel_link" class="ra-btn ra-btn--line" @click="tap('call')">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 4h3l2 5-2.5 1.5a11 11 0 0 0 6 6L15 14l5 2v3a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"></path></svg>
                {{ t('call') }}
            </a>
            <a v-if="s.contact.whatsapp_link" :href="s.contact.whatsapp_link" class="ra-btn ra-btn--acc" @click="tap('whatsapp')">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4a8 8 0 0 0-6.9 12L4 20l4.1-1.1A8 8 0 1 0 12 4Z"></path></svg>
                {{ t('orderShort') }}
            </a>
        </div>
    </div>
</template>

<style scoped>
.ra {
    --bg: #14231c;
    --bg2: #1b2e25;
    --bg3: #203a2f;
    --fg: #f4efe6;
    --fg2: #d9ded6;
    --soft: #b9c2b5;
    --line: #2a3f35;
    --line2: #4a6357;
    --acc: #e9b44c;
    --cream: #f4efe6;
    --ink: #14231c;
    --ink2: #4a5a50;
    --head: 'Bricolage Grotesque', 'Noto Sans Devanagari', system-ui, sans-serif;
    --acc-hover: #f0c264;
    --fg3: #c9d0c6;
    --acc-dim: #6b5a2e;
    --bg-veil: rgba(20, 35, 28, 0.78);
    --dots: #9aa59e;
    --fg-soft: #e5e9e2;
    --star-off: #3c5248;
    --body: Inter, 'Noto Sans Devanagari', system-ui, sans-serif;
    --px: 56px;
    --sec: 84px;
    background: var(--bg);
    color: var(--fg);
    font: 400 16px/1.6 var(--body);
    min-height: 100vh;
    -webkit-font-smoothing: antialiased;
    --se-bg: #fffaf1;
    --se-fg: var(--ink);
    --se-muted: var(--ink2);
    --se-line: #d8cfbf;
    --se-acc: var(--ink);
    --se-acc-fg: var(--cream);
    --se-radius: 14px;
    /* shared parts (SiteOffer, SiteServices, SiteTicks) */
    --sk-head: var(--head);
    --so-bg: var(--acc);
    --so-fg: var(--ink);
    --so-tag: var(--ink);
    --so-tag-fg: var(--acc);
    --so-radius: 20px;
    --st-mark: var(--acc);
    --st-on: var(--ink);
}
.ra a {
    color: inherit;
}
.ra p {
    margin: 0;
}
.ra-wrap {
    max-width: 1240px;
    margin: 0 auto;
    padding: 0 var(--px);
    box-sizing: border-box;
}
.ra-narrow {
    max-width: 880px;
}
.ra-vh {
    position: absolute;
    width: 1px;
    height: 1px;
    overflow: hidden;
    clip: rect(0 0 0 0);
    white-space: nowrap;
}
.ra-soft {
    color: var(--soft);
}
.ra-small {
    font-size: 13.5px;
    line-height: 1.35;
}
.ra-stack {
    display: flex;
    flex-direction: column;
    gap: 32px;
}
.ra-stack--lg {
    gap: 40px;
}
.ra-row {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: flex-end;
    gap: 12px 16px;
}
.ra-row > span {
    font-size: 14px;
    line-height: 1.4;
}
.ra-h1 {
    margin: 0;
    font: 800 clamp(46px, 6.6vw, 96px) / 0.98 var(--head);
    letter-spacing: -0.03em;
    text-wrap: balance;
}
.ra-h1.long {
    font-size: clamp(34px, 5.0vw, 72px);
}
.ra-h1 small {
    display: block;
    margin-top: 22px;
    font: 400 18px/1.45 var(--body);
    letter-spacing: 0;
    color: var(--fg3);
}

.ra-h2 {
    margin: 0;
    font: 800 clamp(34px, 3.8vw, 52px) / 1.02 var(--head);
    letter-spacing: -0.03em;
    text-wrap: balance;
}
.ra-h3 {
    margin: 0;
    font: 700 20px/1.25 var(--head);
    letter-spacing: -0.01em;
}

/* header */
.ra-head {
    border-bottom: 1px solid var(--line);
    background: var(--bg);
    position: sticky;
    top: 0;
    z-index: 10;
}
.ra-head__in {
    display: flex;
    align-items: center;
    gap: 24px;
    padding-top: 16px;
    padding-bottom: 16px;
}
.ra-brand {
    display: flex;
    align-items: center;
    gap: 10px;
    text-decoration: none;
    min-width: 0;
}
.ra-brand__name {
    font: 700 19px/1.15 var(--head);
    letter-spacing: -0.01em;
}
.ra-logo {
    width: 38px;
    height: 38px;
    border-radius: 50%;
    object-fit: cover;
    flex-shrink: 0;
}
.ra-logo--mark {
    background: var(--acc);
    color: var(--ink);
    display: grid;
    place-items: center;
    font: 800 18px/1 var(--head);
}
.ra-nav {
    display: flex;
    gap: 26px;
    margin-left: auto;
    font: 500 14.5px/1 var(--body);
}
.ra-nav a {
    color: var(--fg2);
    text-decoration: none;
}
.ra-nav a:hover {
    color: var(--fg);
}
.ra-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    min-height: 46px;
    padding: 0 20px;
    border-radius: 99px;
    text-decoration: none;
    font: 600 14.5px/1 var(--body);
    white-space: nowrap;
    box-sizing: border-box;
}
.ra-btn--lg {
    min-height: 52px;
    padding: 0 22px;
    font-size: 15.5px;
}
.ra-btn--acc {
    background: var(--acc);
    color: var(--ink) !important;
}
.ra-btn--acc:hover {
    background: var(--acc-hover);
}
.ra-btn--line {
    border: 1.5px solid var(--line2);
    color: var(--fg);
}
.ra-btn--line:hover {
    border-color: var(--soft);
}
.ra-menu {
    margin-left: auto;
    position: relative;
}
.ra-menu summary {
    list-style: none;
    width: 44px;
    height: 44px;
    border-radius: 12px;
    border: 1px solid var(--line);
    display: grid;
    place-items: center;
    cursor: pointer;
}
.ra-menu summary::-webkit-details-marker {
    display: none;
}
.ra-menu__list {
    position: absolute;
    right: 0;
    top: 52px;
    background: var(--bg2);
    border: 1px solid var(--line);
    border-radius: 14px;
    padding: 6px;
    display: flex;
    flex-direction: column;
    min-width: 210px;
    box-shadow: 0 16px 40px rgba(0, 0, 0, 0.35);
}
.ra-menu__list a {
    padding: 13px 14px;
    border-radius: 10px;
    text-decoration: none;
}
.ra-menu__list a:hover {
    background: var(--line);
}

/* hero: one big plate, half of it off the table */
.ra-hero {
    padding: 40px 0 72px;
    overflow: hidden;
}
.ra-hero__grid {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
    gap: 40px;
    align-items: center;
}
.ra-hero__copy {
    grid-area: 1 / 1;
    display: flex;
    flex-direction: column;
    gap: 28px;
    position: relative;
    z-index: 1;
}
.ra-dish {
    grid-area: 1 / 2;
    width: 118%;
    aspect-ratio: 1;
    border-radius: 50%;
    background: radial-gradient(circle, #fffdf8 0 56%, #efe4d2 56.4% 58%, #fff 58.4% 67%, #e9dcc7 67.4%);
    box-shadow: 0 50px 90px -20px rgb(0 0 0 / 0.55), 0 0 0 14px color-mix(in srgb, var(--acc) 16%, transparent);
}
.ra-dish.ss--scene {
    padding: 0 6% 4%;
    box-sizing: border-box;
}
.ra-dish.ss--photo {
    border: 14px solid #fff;
    box-sizing: border-box;
}
.ra-facts {
    --sf-star: var(--acc);
}
.ra-cta {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
}
.ra-offer {
    padding-bottom: 56px;
}
.ra-tags {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}
.ra-tags span {
    font: 500 14px/1 var(--body);
    padding: 9px 13px;
    border-radius: 99px;
    border: 1px solid var(--line2);
    color: var(--fg2);
}
.ra-photo {
    margin: 0;
    position: relative;
    overflow: hidden;
    border-radius: 22px;
    background: var(--bg3);
}
.ra-photo img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.ra-photo figcaption {
    position: absolute;
    left: 12px;
    bottom: 12px;
    font: 500 12px/1 var(--body);
    background: var(--bg-veil);
    color: var(--fg);
    padding: 7px 11px;
    border-radius: 99px;
}

/* sections */
.ra-sec {
    padding: var(--sec) 0;
}
.ra-cream {
    background: var(--cream);
    color: var(--ink);
}
.ra-cream__muted {
    color: var(--ink2);
}
.ra-deep {
    background: var(--bg2);
}

.ra-sec--tight {
    padding-top: 0;
}

/* menu */
.ra-groups {
    display: grid;
    gap: 52px;
}
.ra-group__title {
    margin: 0 0 24px;
    font: 700 26px/1.1 var(--head);
}
.ra-group__items {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(min(100%, 340px), 1fr));
    gap: 32px 40px;
}
.ra-item {
    display: flex;
    gap: 20px;
    align-items: center;
}
.ra-item__img {
    flex: none;
    width: 128px;
    height: 128px;
    border-radius: 50%;
    overflow: hidden;
    background: #fff;
    box-shadow: 0 10px 26px -10px rgb(60 30 10 / 0.35);
}
.ra-item__img img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.ra-item__body {
    min-width: 0;
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 5px;
}
.ra-item__name {
    margin: 0;
    font: 600 19px/1.25 var(--body);
}
.ra-item__tag {
    font: 700 12px/1 var(--body);
    padding: 5px 9px;
    border-radius: 99px;
    background: var(--acc);
    color: var(--ink);
}
.ra-item__price {
    font: 700 22px/1.1 var(--head);
}
.ra-item__price s {
    font: 500 14px/1 var(--body);
    color: var(--ink2);
    margin-left: 8px;
}
.ra-item__detail {
    font-size: 14.5px;
    line-height: 1.4;
    color: var(--ink2);
}

/* highlights, steps */
.ra-grid3 {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 16px;
}
.ra-about {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1.1fr);
    gap: 40px 72px;
    align-items: start;
}
.ra-about.solo {
    grid-template-columns: minmax(0, 760px);
}
.ra-about__copy {
    display: flex;
    flex-direction: column;
    gap: 18px;
}
.ra-about__copy p {
    font-size: 17px;
    line-height: 1.6;
    opacity: 0.85;
}

.ra-steps {
    list-style: none;
    margin: 0;
    padding: 0;
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 28px;
}
.ra-step {
    display: flex;
    gap: 16px;
    align-items: flex-start;
}
.ra-step > div {
    display: flex;
    flex-direction: column;
    gap: 6px;
}
.ra-step__no {
    flex-shrink: 0;
    width: 44px;
    height: 44px;
    border-radius: 50%;
    border: 1.5px solid var(--acc);
    color: var(--acc);
    display: grid;
    place-items: center;
    font: 800 18px/1 var(--head);
}

/* gallery */
.ra-gallery {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    grid-auto-rows: 230px;
    gap: 14px;
}
.ra-gallery .ra-photo {
    border-radius: 18px;
}
.ra-gallery .ra-photo:first-child {
    grid-column: span 2;
    grid-row: span 2;
}

/* reviews */
.ra-review {
    margin: 0;
    padding: 24px;
    border-radius: 18px;
    background: var(--bg2);
    border: 1px solid var(--line);
    display: flex;
    flex-direction: column;
    gap: 16px;
}
.ra-review blockquote {
    margin: 0;
    font-size: 18px;
    line-height: 1.5;
    color: var(--fg);
}
.ra-review figcaption {
    margin-top: auto;
}
.ra-review b {
    color: var(--fg);
    font-weight: 600;
}
.ra-stars {
    display: flex;
    gap: 3px;
    color: var(--star-off);
}
.ra-stars .on {
    color: var(--acc);
}

/* enquiry */
.ra-enq {
    display: grid;
    grid-template-columns: minmax(0, 0.85fr) minmax(0, 1.15fr);
    gap: 64px;
    align-items: start;
}
.ra-enq__copy {
    gap: 16px;
}

/* visit */
.ra-visit {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1.15fr);
    gap: 64px;
    align-items: stretch;
}
.ra-visit.solo {
    grid-template-columns: minmax(0, 1fr);
}
.ra-visit.solo .ra-visit__info {
    max-width: 760px;
}
.ra-visit__info {
    gap: 26px;
}
.ra-addr {
    display: flex;
    flex-direction: column;
    gap: 6px;
    font-size: 14.5px;
}
.ra-addr b {
    font-size: 16px;
    font-weight: 600;
    line-height: 1.4;
}
.ra-hours__row {
    display: flex;
    justify-content: space-between;
    gap: 16px;
    padding: 12px 0;
    border-bottom: 1px solid var(--line);
    font-size: 15px;
}
.ra-hours__row span:last-child {
    text-align: right;
}
.ra-map {
    border-radius: 22px;
    overflow: hidden;
    min-height: 440px;
    border: 1px solid var(--line);
}

/* faq */
.ra-faq {
    border-bottom: 1px solid var(--line);
    padding: 18px 0;
}
.ra-faq summary {
    font: 600 17px/1.4 var(--body);
    cursor: pointer;
}
.ra-faq p {
    margin-top: 10px;
    font-size: 15.5px;
    color: var(--fg3);
}

/* footer */
.ra-foot {
    border-top: 1px solid var(--line);
    padding: 40px 0 48px;
    font-size: 14px;
    color: var(--soft);
}
.ra-foot__in {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    gap: 20px 48px;
}
.ra-foot__col {
    display: flex;
    flex-direction: column;
    gap: 4px;
}
.ra-foot__name {
    font: 700 18px/1.2 var(--head);
    color: var(--fg);
}
.ra-foot__links {
    display: flex;
    flex-wrap: wrap;
    gap: 10px 18px;
    align-items: flex-end;
}
.ra-foot__links a {
    color: var(--fg2);
}
.ra-made {
    text-decoration: none;
    opacity: 0.75;
}

.ra-sticky {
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
.ra-sticky .ra-btn {
    min-height: 50px;
    border-radius: 14px;
    font-size: 15px;
}

.ra-mob {
    display: none;
}
/* Tablets: the section links move into the menu, so the name and the main button keep their room. */
@media (max-width: 1023px) {
    .ra {
        --px: 32px;
    }
    .ra-nav.ra-desk {
        display: none !important;
    }
    .ra-menu.ra-mob {
        display: block;
    }
}
@media (max-width: 760px) {
    .ra-btn {
        white-space: normal;
        text-align: center;
        line-height: 1.2;
    }
    .ra {
        --px: 20px;
        --sec: 48px;
    }
    .ra-desk {
        display: none !important;
    }
    .ra-mob {
        display: block;
    }
    .ra-sticky.ra-mob {
        display: grid;
    }
    .ra-hero__grid,
    .ra-visit,
    .ra-enq {
        grid-template-columns: minmax(0, 1fr);
        gap: 36px;
    }
    .ra-btn--lg {
        flex: 1 1 auto;
    }
    .ra-groups {
        grid-template-columns: minmax(0, 1fr);
        gap: 40px;
    }
    .ra-grid3 {
        grid-template-columns: minmax(0, 1fr);
    }
    .ra-gallery {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        grid-auto-rows: 150px;
        gap: 10px;
    }
    .ra-gallery .ra-photo:first-child {
        grid-row: auto;
    }
    .ra-map {
        min-height: 280px;
    }
    .ra-foot {
        padding-bottom: 28px;
    }
    .ra-hero {
        padding: 20px 0 40px;
    }
    /* on a phone the dish comes first */
    .ra-dish,
    .ra-hero__copy {
        grid-area: auto;
    }
    .ra-dish {
        width: min(82vw, 380px);
        justify-self: center;
    }
    .ra-dish.ss--photo {
        border-width: 9px;
    }
    .ra-hero__copy {
        gap: 18px;
    }
    .ra-hero__grid,
    .ra-about {
        grid-template-columns: minmax(0, 1fr);
        gap: 28px;
    }
    .ra-h1 small {
        margin-top: 12px;
        font-size: 16px;
    }
    /* the bar at the bottom of the screen has the same buttons */
    .ra-hero .ra-cta {
        display: none;
    }
    .ra-offer {
        padding-bottom: 36px;
    }
    .ra-group__items {
        gap: 22px;
    }
    .ra-item {
        gap: 16px;
    }
    .ra-item__img {
        width: 96px;
        height: 96px;
    }
    .ra-item__name {
        font-size: 17px;
    }
}
</style>
