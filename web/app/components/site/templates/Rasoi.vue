<script setup lang="ts">
// Rasoi: restaurants, cafés, sweet shops, bakeries and tiffin services (design canvas t01).
// Deep green with saffron, cream menu card, Bricolage Grotesque + Inter.
import { prettyPhone, stars, trackTap, useSiteCopy, type PublicSite } from '~/utils/site';

const props = defineProps<{ site: PublicSite }>();
const s = computed(() => props.site);

const t = useSiteCopy(props.site, {
    navMenu: { en: 'Menu', hi: 'मेन्यू', mr: 'मेनू' },
    navPhotos: { en: 'Photos', hi: 'फ़ोटो', mr: 'फोटो' },
    navReviews: { en: 'Reviews', hi: 'रिव्यू', mr: 'रिव्ह्यू' },
    navVisit: { en: 'Visit', hi: 'पता', mr: 'पत्ता' },
    order: { en: 'Order on WhatsApp', hi: 'WhatsApp पर ऑर्डर करें', mr: 'WhatsApp वर ऑर्डर करा' },
    orderShort: { en: 'Order', hi: 'ऑर्डर करें', mr: 'ऑर्डर करा' },
    seeMenu: { en: 'See the full menu', hi: 'पूरा मेन्यू देखें', mr: 'पूर्ण मेनू पाहा' },
    popular: { en: 'Popular here', hi: 'यहाँ के मशहूर', mr: 'इथले लोकप्रिय' },
    menuTitle: { en: 'On the menu', hi: 'मेन्यू में क्या है', mr: 'मेनूमध्ये काय आहे' },
    menuNote: { en: 'Ask on WhatsApp for today’s specials.', hi: 'आज की खास चीज़ें WhatsApp पर पूछें।', mr: 'आजचे खास पदार्थ WhatsApp वर विचारा.' },
    menuAll: { en: 'Our menu', hi: 'हमारा मेन्यू', mr: 'आमचा मेनू' },
    alsoTitle: { en: 'We also do', hi: 'हम ये भी करते हैं', mr: 'आम्ही हेही करतो' },
    whyTitle: { en: 'Why people keep coming back', hi: 'लोग बार-बार क्यों आते हैं', mr: 'लोक पुन्हा पुन्हा का येतात' },
    stepsTitle: { en: 'How to order', hi: 'ऑर्डर कैसे करें', mr: 'ऑर्डर कशी द्यायची' },
    photosTitle: { en: 'Inside {name}', hi: '{name} की झलक', mr: '{name} ची झलक' },
    reviewsTitle: { en: 'What customers say', hi: 'ग्राहक क्या कहते हैं', mr: 'ग्राहक काय म्हणतात' },
    reviewsAvg: { en: '{value} average · {count} {source} reviews', hi: 'औसत {value} · {source} पर {count} रिव्यू', mr: 'सरासरी {value} · {source} वर {count} रिव्ह्यू' },
    ratingShort: { en: '{value} on {source} · {count} reviews', hi: '{source} पर {value} · {count} रिव्यू', mr: '{source} वर {value} · {count} रिव्ह्यू' },
    faqTitle: { en: 'Good to know', hi: 'जानने लायक बातें', mr: 'हे माहीत असू द्या' },
    visitTitle: { en: 'Visit us', hi: 'हमसे मिलें', mr: 'आम्हाला भेट द्या' },
});

type MenuItem = { key: string; name: string; detail: string | null; price: string | null; mrp: string | null; tag: string | null; image: string | null };
type MenuGroup = { title: string | null; items: MenuItem[] };

// The menu is the product list grouped by category, then the services ("we also do") as the last group.
const groups = computed<MenuGroup[]>(() => {
    const out: MenuGroup[] = [];
    const byTitle = new Map<string, MenuGroup>();
    for (const p of s.value.products) {
        const title = p.category?.trim() || '';
        let g = byTitle.get(title);
        if (!g) {
            g = { title: title || null, items: [] };
            byTitle.set(title, g);
            out.push(g);
        }
        g.items.push({ key: `p${p.id}`, name: p.name, detail: p.description, price: p.price, mrp: p.mrp, tag: p.offer, image: p.image_url });
    }
    if (out.length > 1) for (const g of out) g.title ??= t('menuAll');
    if (s.value.services.length) {
        out.push({
            title: out.length ? t('alsoTitle') : null,
            items: s.value.services.map((x, i) => ({ key: `s${i}`, name: x.name, detail: x.detail, price: x.price, mrp: null, tag: null, image: null })),
        });
    }
    return out;
});
const menuCount = computed(() => groups.value.reduce((n, g) => n + g.items.length, 0));
const popular = computed(() => groups.value.flatMap((g) => g.items).slice(0, 4));

const photos = computed(() => {
    const list: { url: string; caption: string | null }[] = [];
    if (s.value.cover_url) list.push({ url: s.value.cover_url, caption: null });
    for (const g of s.value.gallery) if (list.length < 3) list.push(g);
    return list;
});

const place = computed(() => [s.value.address.area, s.value.address.city].filter(Boolean).join(', '));
const eyebrow = computed(() => [s.value.type.label, place.value].filter(Boolean).join(' · '));
const phone = computed(() => s.value.contact.phone || s.value.contact.whatsapp);
const hasContact = computed(() => !!(s.value.contact.tel_link || s.value.contact.whatsapp_link));
const initial = computed(() => s.value.name.trim().charAt(0).toUpperCase());
const year = new Date().getFullYear();
const tap = (kind: 'call' | 'whatsapp' | 'directions') => trackTap(s.value.slug, kind);
</script>

<template>
    <div class="ra">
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
            <div class="ra-wrap ra-hero__grid" :class="{ solo: !photos.length && !popular.length }">
                <div class="ra-hero__copy">
                    <p class="ra-eyebrow">{{ eyebrow }}</p>
                    <h1 class="ra-h1">
                        <template v-if="s.tagline"><span class="ra-vh">{{ s.name }}: </span>{{ s.tagline }}</template>
                        <template v-else>{{ s.name }}</template>
                    </h1>
                    <p v-if="s.about" class="ra-lead">{{ s.about }}</p>
                    <div class="ra-cta">
                        <a v-if="s.contact.whatsapp_link" :href="s.contact.whatsapp_link" class="ra-btn ra-btn--acc ra-btn--lg" @click="tap('whatsapp')">
                            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4a8 8 0 0 0-6.9 12L4 20l4.1-1.1A8 8 0 1 0 12 4Z"></path></svg>
                            {{ t('order') }}
                        </a>
                        <a v-if="s.contact.tel_link" :href="s.contact.tel_link" class="ra-btn ra-btn--line ra-btn--lg" @click="tap('call')">{{ t('callNumber', { phone: prettyPhone(phone) }) }}</a>
                    </div>
                    <div v-if="s.open_now || s.rating" class="ra-meta">
                        <span v-if="s.open_now" class="ra-status" :class="{ closed: !s.open_now.open }"><i></i><b>{{ s.open_now.label }}</b></span>
                        <span v-if="s.rating">{{ t('ratingShort', { value: s.rating.value, source: s.rating.source, count: s.rating.count }) }}</span>
                    </div>
                    <div v-if="s.brands.length" class="ra-tags">
                        <span v-for="b in s.brands" :key="b">{{ b }}</span>
                    </div>
                    <div v-if="s.offer" class="ra-offer">
                        <span class="ra-offer__tag">{{ t('offer') }}</span>
                        <span><b>{{ s.offer.title }}</b><template v-if="s.offer.detail"> · {{ s.offer.detail }}</template></span>
                        <span v-if="s.offer.ends_on" class="ra-soft">{{ t('offerTill', { date: s.offer.ends_on }) }}</span>
                    </div>
                </div>

                <div v-if="photos.length >= 3" class="ra-collage">
                    <figure class="ra-photo ra-collage__big">
                        <img :src="photos[0]!.url" :alt="photos[0]!.caption || s.name" />
                        <figcaption v-if="photos[0]!.caption">{{ photos[0]!.caption }}</figcaption>
                    </figure>
                    <div class="ra-collage__side">
                        <figure v-for="(p, i) in photos.slice(1, 3)" :key="i" class="ra-photo">
                            <img :src="p.url" :alt="p.caption || s.name" loading="lazy" />
                            <figcaption v-if="p.caption">{{ p.caption }}</figcaption>
                        </figure>
                    </div>
                </div>
                <figure v-else-if="photos.length" class="ra-photo ra-hero__one">
                    <img :src="photos[0]!.url" :alt="photos[0]!.caption || s.name" />
                    <figcaption v-if="photos[0]!.caption">{{ photos[0]!.caption }}</figcaption>
                </figure>
                <div v-else-if="popular.length" class="ra-card ra-desk">
                    <h2 class="ra-card__title">{{ t('popular') }}</h2>
                    <div v-for="it in popular" :key="it.key" class="ra-line">
                        <div class="ra-line__top">
                            <span class="ra-line__name">{{ it.name }}</span>
                            <span v-if="it.price" class="ra-line__dots" aria-hidden="true"></span>
                            <span v-if="it.price" class="ra-line__price">{{ it.price }}</span>
                        </div>
                        <span v-if="it.detail" class="ra-line__detail">{{ it.detail }}</span>
                    </div>
                    <a v-if="menuCount > popular.length" href="#menu" class="ra-card__more">
                        {{ t('seeMenu') }}
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"></path></svg>
                    </a>
                </div>
            </div>
        </section>

        <section v-if="menuCount" id="menu" class="ra-sec ra-cream">
            <div class="ra-wrap ra-stack ra-stack--lg">
                <div class="ra-row">
                    <h2 class="ra-h2">{{ t('menuTitle') }}</h2>
                    <span v-if="s.contact.whatsapp_link" class="ra-cream__muted">{{ t('menuNote') }}</span>
                </div>
                <div class="ra-groups" :class="{ single: groups.length === 1 }" :style="{ '--cols': Math.min(groups.length, 3) }">
                    <div v-for="(g, gi) in groups" :key="gi" class="ra-group">
                        <h3 v-if="g.title" class="ra-group__title">{{ g.title }}</h3>
                        <div class="ra-group__items">
                            <div v-for="it in g.items" :key="it.key" class="ra-item" :class="{ pic: it.image }">
                                <img v-if="it.image" :src="it.image" :alt="it.name" class="ra-item__img" loading="lazy" />
                                <div class="ra-item__body">
                                    <div class="ra-line__top">
                                        <span class="ra-item__name">{{ it.name }}<span v-if="it.tag" class="ra-item__tag">{{ it.tag }}</span></span>
                                        <span v-if="it.price" class="ra-line__dots ra-item__dots" aria-hidden="true"></span>
                                        <span v-if="it.price" class="ra-item__price"><s v-if="it.mrp">{{ it.mrp }}</s>{{ it.price }}</span>
                                    </div>
                                    <span v-if="it.detail" class="ra-item__detail">{{ it.detail }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section v-if="s.highlights.length" class="ra-sec">
            <div class="ra-wrap ra-stack">
                <h2 class="ra-h2">{{ t('whyTitle') }}</h2>
                <div class="ra-grid3">
                    <div v-for="h in s.highlights" :key="h.title" class="ra-hl">
                        <span class="ra-hl__mark" aria-hidden="true"></span>
                        <h3 class="ra-h3">{{ h.title }}</h3>
                        <p class="ra-soft">{{ h.text }}</p>
                    </div>
                </div>
            </div>
        </section>

        <section v-if="s.steps.length" class="ra-sec ra-sec--line">
            <div class="ra-wrap ra-stack">
                <h2 class="ra-h2">{{ t('stepsTitle') }}</h2>
                <ol class="ra-steps">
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

        <section v-if="s.gallery.length >= 3" id="photos" class="ra-sec ra-sec--line">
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

        <section v-if="s.reviews.length" id="reviews" class="ra-sec ra-sec--line">
            <div class="ra-wrap ra-stack">
                <div class="ra-row">
                    <h2 class="ra-h2">{{ t('reviewsTitle') }}</h2>
                    <span v-if="s.rating" class="ra-soft">{{ t('reviewsAvg', { value: s.rating.value, source: s.rating.source, count: s.rating.count }) }}</span>
                </div>
                <div class="ra-grid3">
                    <figure v-for="(r, i) in s.reviews" :key="i" class="ra-review">
                        <div class="ra-stars" role="img" :aria-label="`${r.rating}/5`">
                            <svg v-for="(on, k) in stars(r.rating)" :key="k" width="16" height="16" viewBox="0 0 24 24" :class="{ on }" aria-hidden="true"><path fill="currentColor" d="M12 3.5l2.6 5.4 5.9.8-4.3 4.1 1 5.8L12 16.9 6.8 19.6l1-5.8L3.5 9.7l5.9-.8z"></path></svg>
                        </div>
                        <blockquote>“{{ r.text }}”</blockquote>
                        <figcaption class="ra-soft ra-small"><b>{{ r.name }}</b> · {{ r.source }} · {{ r.when }}</figcaption>
                    </figure>
                </div>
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

        <section id="visit" class="ra-sec ra-deep">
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

        <section v-if="s.faqs.length" class="ra-sec">
            <div class="ra-wrap ra-narrow ra-stack">
                <h2 class="ra-h2">{{ t('faqTitle') }}</h2>
                <div>
                    <details v-for="(f, i) in s.faqs" :key="i" class="ra-faq" :open="i === 0">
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
    --px: 56px;
    --sec: 104px;
    background: var(--bg);
    color: var(--fg);
    font: 400 16px/1.6 Inter, 'Noto Sans Devanagari', system-ui, sans-serif;
    min-height: 100vh;
    -webkit-font-smoothing: antialiased;
    --se-bg: #fffaf1;
    --se-fg: var(--ink);
    --se-muted: var(--ink2);
    --se-line: #d8cfbf;
    --se-acc: var(--ink);
    --se-acc-fg: var(--cream);
    --se-radius: 14px;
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
    font: 800 clamp(44px, 6vw, 86px) / 0.98 var(--head);
    letter-spacing: -0.035em;
    text-wrap: balance;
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
    font: 500 14.5px/1 Inter, 'Noto Sans Devanagari', sans-serif;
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
    height: 46px;
    padding: 0 20px;
    border-radius: 99px;
    text-decoration: none;
    font: 600 14.5px/1 Inter, 'Noto Sans Devanagari', sans-serif;
    white-space: nowrap;
    box-sizing: border-box;
}
.ra-btn--lg {
    height: 52px;
    padding: 0 22px;
    font-size: 15.5px;
}
.ra-btn--acc {
    background: var(--acc);
    color: var(--ink) !important;
}
.ra-btn--acc:hover {
    background: #f0c264;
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

/* hero */
.ra-hero {
    padding: 72px 0 104px;
}
.ra-hero__grid {
    display: grid;
    grid-template-columns: minmax(0, 1.05fr) minmax(0, 1fr);
    gap: 64px;
    align-items: center;
}
.ra-hero__grid.solo {
    grid-template-columns: minmax(0, 1fr);
}
.ra-hero__grid.solo .ra-hero__copy {
    max-width: 900px;
}
.ra-hero__copy {
    display: flex;
    flex-direction: column;
    gap: 22px;
}
.ra-eyebrow {
    font: 500 13px/1.35 Inter, 'Noto Sans Devanagari', sans-serif;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    color: var(--acc);
}
.ra-lead {
    font-size: 17px;
    color: #c9d0c6;
    max-width: 520px;
}
.ra-cta {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
}
.ra-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 10px 22px;
    font: 500 14px/1.3 Inter, 'Noto Sans Devanagari', sans-serif;
    color: #c9d0c6;
}
.ra-status {
    display: inline-flex;
    align-items: center;
    gap: 8px;
}
.ra-status i {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #7bd389;
}
.ra-status.closed i {
    background: #f28b82;
}
.ra-status b {
    color: var(--fg);
    font-weight: 600;
}
.ra-tags {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}
.ra-tags span {
    font: 500 13px/1 Inter, 'Noto Sans Devanagari', sans-serif;
    padding: 8px 12px;
    border-radius: 99px;
    border: 1px solid var(--line2);
    color: var(--fg2);
}
.ra-offer {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px 12px;
    padding: 14px 16px;
    border-radius: 16px;
    background: var(--bg2);
    border: 1px dashed #6b5a2e;
    font-size: 15px;
    line-height: 1.45;
}
.ra-offer__tag {
    background: var(--acc);
    color: var(--ink);
    font: 700 12px/1 Inter, 'Noto Sans Devanagari', sans-serif;
    padding: 6px 9px;
    border-radius: 99px;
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
    font: 500 12px/1 Inter, 'Noto Sans Devanagari', sans-serif;
    background: rgba(20, 35, 28, 0.78);
    color: var(--fg);
    padding: 7px 11px;
    border-radius: 99px;
}
.ra-collage {
    display: grid;
    grid-template-columns: minmax(0, 1.4fr) minmax(0, 1fr);
    gap: 14px;
    height: 540px;
}
.ra-collage__side {
    display: grid;
    grid-template-rows: minmax(0, 1fr) minmax(0, 1fr);
    gap: 14px;
}
.ra-hero__one {
    height: 520px;
}
.ra-card {
    background: var(--cream);
    color: var(--ink);
    border-radius: 24px;
    padding: 30px 30px 26px;
    display: flex;
    flex-direction: column;
    gap: 18px;
    box-shadow: 0 30px 60px rgba(0, 0, 0, 0.25);
    transform: rotate(1deg);
}
.ra-card__title {
    margin: 0;
    padding-bottom: 12px;
    border-bottom: 2px solid var(--ink);
    font: 800 24px/1.1 var(--head);
    letter-spacing: -0.02em;
}
.ra-line {
    display: flex;
    flex-direction: column;
    gap: 4px;
}
.ra-line__top {
    display: flex;
    align-items: baseline;
    gap: 10px;
}
.ra-line__name {
    font: 600 16.5px/1.3 Inter, 'Noto Sans Devanagari', sans-serif;
}
.ra-line__dots {
    flex: 1;
    min-width: 16px;
    border-bottom: 1.5px dotted #9aa59e;
    transform: translateY(-4px);
}
.ra-line__price {
    font: 700 16.5px/1 Inter, sans-serif;
    white-space: nowrap;
}
.ra-line__detail {
    font-size: 14px;
    line-height: 1.45;
    color: var(--ink2);
}
.ra-card__more {
    align-self: flex-start;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    min-height: 44px;
    font: 600 15px/1 Inter, 'Noto Sans Devanagari', sans-serif;
    color: var(--ink) !important;
    text-underline-offset: 4px;
}

/* sections */
.ra-sec {
    padding: var(--sec) 0;
}
.ra-sec--line {
    border-top: 1px solid var(--line);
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

/* menu */
.ra-groups {
    display: grid;
    grid-template-columns: repeat(var(--cols, 3), minmax(0, 1fr));
    gap: 48px 40px;
}
.ra-group {
    display: flex;
    flex-direction: column;
    gap: 18px;
}
.ra-group__title {
    margin: 0;
    padding-bottom: 12px;
    border-bottom: 2px solid var(--ink);
    font: 700 22px/1.1 var(--head);
}
.ra-group__items {
    display: flex;
    flex-direction: column;
    gap: 18px;
}
.ra-groups.single .ra-group__items {
    display: block;
    columns: 2;
    column-gap: 56px;
}
.ra-groups.single .ra-item {
    break-inside: avoid;
    margin-bottom: 20px;
}
.ra-item {
    display: flex;
    gap: 14px;
    align-items: flex-start;
}
.ra-item__img {
    width: 64px;
    height: 64px;
    border-radius: 14px;
    object-fit: cover;
    flex-shrink: 0;
}
.ra-item__body {
    flex: 1;
    min-width: 0;
    display: flex;
    flex-direction: column;
    gap: 5px;
}
.ra-item__name {
    font: 600 16.5px/1.3 Inter, 'Noto Sans Devanagari', sans-serif;
}
.ra-item__tag {
    display: inline-block;
    margin-left: 8px;
    vertical-align: 2px;
    font: 700 11px/1 Inter, 'Noto Sans Devanagari', sans-serif;
    padding: 4px 7px;
    border-radius: 99px;
    background: var(--acc);
    color: var(--ink);
}
.ra-item__price {
    font: 700 16.5px/1 Inter, sans-serif;
    white-space: nowrap;
}
.ra-item__price s {
    font-weight: 500;
    font-size: 13.5px;
    color: var(--ink2);
    margin-right: 6px;
}
.ra-item__detail {
    font-size: 14px;
    line-height: 1.45;
    color: var(--ink2);
}

/* highlights, steps */
.ra-grid3 {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 16px;
}
.ra-hl {
    padding: 26px 24px;
    border-radius: 20px;
    background: var(--bg2);
    border: 1px solid var(--line);
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.ra-hl__mark {
    width: 28px;
    height: 4px;
    border-radius: 4px;
    background: var(--acc);
    margin-bottom: 6px;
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
    font-size: 16px;
    line-height: 1.55;
    color: #e5e9e2;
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
    color: #3c5248;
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
    font: 600 17px/1.4 Inter, 'Noto Sans Devanagari', sans-serif;
    cursor: pointer;
}
.ra-faq p {
    margin-top: 10px;
    font-size: 15.5px;
    color: #c9d0c6;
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
    height: 50px;
    border-radius: 14px;
    font-size: 15px;
}

.ra-mob {
    display: none;
}
@media (max-width: 760px) {
    .ra {
        --px: 20px;
        --sec: 64px;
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
    .ra-hero {
        padding: 40px 0 56px;
    }
    .ra-hero__grid,
    .ra-visit,
    .ra-enq {
        grid-template-columns: minmax(0, 1fr);
        gap: 36px;
    }
    .ra-collage {
        height: 320px;
    }
    .ra-hero__one {
        height: 300px;
    }
    .ra-card {
        transform: none;
        padding: 24px 20px 20px;
    }
    .ra-btn--lg {
        flex: 1 1 auto;
    }
    .ra-groups {
        grid-template-columns: minmax(0, 1fr);
        gap: 40px;
    }
    .ra-groups.single .ra-group__items {
        columns: 1;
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
}
</style>
