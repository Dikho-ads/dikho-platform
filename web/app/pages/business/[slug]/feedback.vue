<script setup lang="ts">
// Public review page: /business/{slug}/feedback (review QR at the counter, WhatsApp link, website). No login and no
// review gating: every rating gets the same thank-you, and Google is only an optional extra.
// It wears the business website's design (colours, fonts, corners) when the business has a website; otherwise
// Dikho's plain page with the business's logo and brand colour (GET public/sites/{slug}/feedback decides).
// Flow: tap a star → pick what stood out (or what went wrong) → optional words, name and number → send.
import { movedSlug, useSiteCopy, type SiteLang } from '~/utils/site';
import { dikhoTheme, themeVars } from '~/utils/site-themes';
import { resolveDesign } from '~/utils/site-designs';
import type { SiteStyle } from '~/utils/site-sections';

definePageMeta({ layout: false });

type Page = {
    slug: string;
    name: string;
    name_local: string | null;
    locale: SiteLang;
    logo_url: string | null;
    brand_color: string | null;
    google_review_url: string | null;
    type: { key: string; group: string; label: string };
    city: string | null;
    template: string | null;
    custom?: SiteStyle | null;
    site_url: string | null;
};

const route = useRoute();
const slug = computed(() => String(route.params.slug || ''));

let moved: string | null = null;
const { data: loaded } = await useAsyncData<Page | null>(
    () => `feedback-page:${slug.value}`,
    () =>
        ((import.meta.server ? useRequestFetch() : $fetch)(`/api/public/sites/${encodeURIComponent(slug.value)}/feedback`) as Promise<Page>).catch((e) => {
            moved = movedSlug(e);
            return null;
        }),
);
// An old address (printed on a review QR): open the same page at the new address.
if (moved) await navigateTo({ path: `/business/${moved}/feedback`, query: route.query }, { redirectCode: 301, replace: true });

// If the page cannot be loaded we still show a plain form, so a shop's QR never leads to a dead page.
const page = computed(() => loaded.value);
const lang = computed<SiteLang>(() => (page.value?.locale === 'hi' || page.value?.locale === 'mr' ? page.value.locale : 'en'));
const shopName = computed(() => (lang.value !== 'en' && page.value?.name_local) || page.value?.name || slug.value.replace(/-/g, ' '));
const theme = computed(() => (page.value?.template ? resolveDesign(page.value.template, page.value.custom).theme : null) ?? dikhoTheme(page.value?.brand_color));
const themed = computed(() => !!page.value?.template);

const EXTRA: Record<string, Record<SiteLang, string>> = {
    title: { en: 'How was your visit?', hi: 'आपका अनुभव कैसा रहा?', mr: 'तुमचा अनुभव कसा होता?' },
    sub: { en: 'Tap a star. It takes 10 seconds.', hi: 'एक स्टार दबाएँ। बस 10 सेकंड लगेंगे।', mr: 'एक तारा दाबा. फक्त १० सेकंद लागतील.' },
    star: { en: '{n} out of 5 stars', hi: '5 में से {n} स्टार', mr: '5 पैकी {n} तारे' },
    l1: { en: 'Poor', hi: 'बहुत खराब', mr: 'खूप वाईट' },
    l2: { en: 'Not good', hi: 'ठीक नहीं', mr: 'चांगलं नाही' },
    l3: { en: 'Okay', hi: 'ठीक-ठाक', mr: 'ठीक' },
    l4: { en: 'Good', hi: 'अच्छा', mr: 'चांगलं' },
    l5: { en: 'Loved it', hi: 'बहुत बढ़िया', mr: 'खूपच छान' },
    good: { en: 'What did you like?', hi: 'क्या अच्छा लगा?', mr: 'काय आवडलं?' },
    bad: { en: 'What went wrong?', hi: 'क्या ठीक नहीं था?', mr: 'काय चुकलं?' },
    g1: { en: 'Friendly staff', hi: 'अच्छा व्यवहार', mr: 'चांगली वागणूक' },
    g2: { en: 'Good quality', hi: 'अच्छी क्वालिटी', mr: 'चांगली क्वालिटी' },
    g3: { en: 'Fair price', hi: 'सही दाम', mr: 'योग्य दर' },
    g4: { en: 'Quick service', hi: 'जल्दी सेवा', mr: 'झटपट सेवा' },
    g5: { en: 'Clean place', hi: 'साफ़-सुथरी जगह', mr: 'स्वच्छ जागा' },
    b1: { en: 'Had to wait', hi: 'इंतज़ार करना पड़ा', mr: 'थांबावं लागलं' },
    b2: { en: 'Price too high', hi: 'दाम ज़्यादा', mr: 'दर जास्त' },
    b3: { en: 'Quality problem', hi: 'क्वालिटी में दिक्कत', mr: 'क्वालिटीत अडचण' },
    b4: { en: 'Staff behaviour', hi: 'स्टाफ़ का व्यवहार', mr: 'स्टाफची वागणूक' },
    b5: { en: 'Not clean', hi: 'साफ़ नहीं था', mr: 'स्वच्छ नव्हतं' },
    comment: { en: 'Anything else? (optional)', hi: 'कुछ और? (वैकल्पिक)', mr: 'आणखी काही? (ऐच्छिक)' },
    commentPh: { en: 'Write in any language', hi: 'किसी भी भाषा में लिखें', mr: 'कोणत्याही भाषेत लिहा' },
    fixTitle: { en: 'Sorry about that. Can we call you?', hi: 'माफ़ कीजिए। क्या हम आपको कॉल करें?', mr: 'माफ करा. आम्ही तुम्हाला कॉल करू का?' },
    fixText: { en: 'Leave your number and {name} will get back to you to set it right.', hi: 'अपना नंबर दें, {name} आपसे बात करके इसे ठीक करेगा।', mr: 'तुमचा नंबर द्या, {name} तुमच्याशी बोलून हे सुधारेल.' },
    name: { en: 'Your name (optional)', hi: 'आपका नाम (वैकल्पिक)', mr: 'तुमचं नाव (ऐच्छिक)' },
    phone: { en: 'Mobile number (optional)', hi: 'मोबाइल नंबर (वैकल्पिक)', mr: 'मोबाईल नंबर (ऐच्छिक)' },
    phoneHint: { en: 'Only if you want a reply.', hi: 'सिर्फ़ तब जब आप जवाब चाहते हों।', mr: 'उत्तर हवं असेल तरच.' },
    phoneBad: { en: 'Enter a 10-digit mobile number, or leave it empty.', hi: '10 अंकों का मोबाइल नंबर लिखें, या खाली छोड़ दें।', mr: '10 अंकी मोबाईल नंबर लिहा, किंवा रिकामं सोडा.' },
    pickStar: { en: 'Please tap a star first.', hi: 'पहले एक स्टार दबाएँ।', mr: 'आधी एक तारा दाबा.' },
    send: { en: 'Send my review', hi: 'रिव्यू भेजें', mr: 'रिव्ह्यू पाठवा' },
    sending: { en: 'Sending…', hi: 'भेज रहे हैं…', mr: 'पाठवत आहोत…' },
    failed: { en: 'That did not go through. Please try again.', hi: 'नहीं भेजा जा सका। फिर कोशिश करें।', mr: 'पाठवता आलं नाही. पुन्हा प्रयत्न करा.' },
    thanksTitle: { en: 'Thank you!', hi: 'धन्यवाद!', mr: 'धन्यवाद!' },
    thanksText: { en: '{name} reads every review. It helps them serve you better.', hi: '{name} हर रिव्यू पढ़ता है। इससे आपकी और बेहतर सेवा होती है।', mr: '{name} प्रत्येक रिव्ह्यू वाचतं. त्यामुळे तुमची अधिक चांगली सेवा होते.' },
    thanksFix: { en: 'We will call you soon.', hi: 'हम जल्द ही आपको कॉल करेंगे।', mr: 'आम्ही लवकरच तुम्हाला कॉल करू.' },
    googleTitle: { en: 'One more tap helps a lot', hi: 'एक और टैप से बहुत मदद होगी', mr: 'आणखी एक टॅप खूप मदत करेल' },
    googleText: { en: 'Post the same on Google so others can find {name}. Your words are copied: just paste them.', hi: 'यही Google पर भी लिखें ताकि दूसरे लोग {name} को ढूँढ सकें। आपके शब्द कॉपी हो गए हैं: बस पेस्ट करें।', mr: 'हेच Google वरही लिहा म्हणजे इतरांना {name} सापडेल. तुमचे शब्द कॉपी झाले आहेत: फक्त पेस्ट करा.' },
    google: { en: 'Post on Google', hi: 'Google पर लिखें', mr: 'Google वर लिहा' },
    visit: { en: 'See our website', hi: 'हमारी वेबसाइट देखें', mr: 'आमची वेबसाइट पाहा' },
};
const copy = computed(() => useSiteCopy({ locale: lang.value, name: shopName.value }, EXTRA));
const c = (k: string, p?: Record<string, string | number | null | undefined>) => copy.value(k, p);

const rating = ref(0);
const hover = ref(0);
const tags = ref<string[]>([]);
const comment = ref('');
const name = ref('');
const phone = ref('');
const trap = ref('');
const sending = ref(false);
const done = ref(false);
const error = ref('');
const googleUrl = ref<string | null>(null);
const shown = computed(() => hover.value || rating.value);
const happy = computed(() => rating.value >= 4);
const tagKeys = computed(() => (happy.value ? ['g1', 'g2', 'g3', 'g4', 'g5'] : ['b1', 'b2', 'b3', 'b4', 'b5']));

const phoneDigits = computed(() => phone.value.replace(/\D/g, '').slice(-10));
const phoneOk = computed(() => !phone.value.trim() || /^[6-9]\d{9}$/.test(phoneDigits.value));

function pick(n: number) {
    // switching between happy and unhappy clears tags that no longer fit
    if (rating.value && n >= 4 !== rating.value >= 4) tags.value = [];
    rating.value = n;
    error.value = '';
}
function onKey(e: KeyboardEvent) {
    if (e.key === 'ArrowRight' || e.key === 'ArrowUp') (e.preventDefault(), pick(Math.min(5, (rating.value || 0) + 1)));
    else if (e.key === 'ArrowLeft' || e.key === 'ArrowDown') (e.preventDefault(), pick(Math.max(1, (rating.value || 2) - 1)));
}
function toggle(key: string) {
    tags.value = tags.value.includes(key) ? tags.value.filter((k) => k !== key) : [...tags.value, key];
}
// What goes out: the chosen tags, then the customer's own words.
const words = computed(() => [tags.value.map((k) => c(k)).join(', '), comment.value.trim()].filter(Boolean).join('. '));

async function submit() {
    if (sending.value) return;
    if (!rating.value) return void (error.value = c('pickStar'));
    if (!phoneOk.value) return void (error.value = c('phoneBad'));
    sending.value = true;
    error.value = '';
    try {
        const res = await $fetch<{ ok: boolean; google_review_url?: string | null }>(`/api/public/sites/${encodeURIComponent(slug.value)}/feedback`, {
            method: 'POST',
            body: {
                rating: rating.value,
                comment: words.value || undefined,
                name: name.value.trim() || undefined,
                phone: phone.value.trim() ? phoneDigits.value : undefined,
                source: route.query.src === 'qr' ? 'qr' : 'website',
                website: trap.value,
            },
        });
        googleUrl.value = res.google_review_url || page.value?.google_review_url || null;
        done.value = true;
        await nextTick();
        document.getElementById('fb-done')?.focus();
    } catch (e: any) {
        error.value = e?.data?.errors?.phone?.[0] || c('failed');
    } finally {
        sending.value = false;
    }
}
// Opening Google: the customer's words go to the clipboard first, so they only paste.
function toGoogle() {
    if (words.value) void copyText(words.value);
}

const initial = computed(() => (shopName.value || '?').trim().charAt(0).toUpperCase());
const subline = computed(() => [page.value?.type.label, page.value?.city].filter(Boolean).join(' · '));

useHead(() => ({
    title: `${c('title')} · ${shopName.value}`,
    titleTemplate: '%s',
    htmlAttrs: { lang: lang.value === 'en' ? 'en-IN' : `${lang.value}-IN` },
    link: [
        { rel: 'stylesheet', href: page.value?.template ? resolveDesign(page.value.template, page.value.custom).fontHref : 'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Noto+Sans+Devanagari:wght@400;500;600;700&display=swap' },
        ...(page.value?.logo_url ? [{ rel: 'icon', href: page.value.logo_url }] : []),
    ],
    meta: [
        { name: 'robots', content: 'noindex' },
        { name: 'viewport', content: 'width=device-width, initial-scale=1' },
        { name: 'theme-color', content: theme.value.head },
    ],
    style: [{ innerHTML: `html,body{margin:0;padding:0;background:${theme.value.bg}}` }],
}));
</script>

<template>
    <div class="fb" :class="{ themed, caps: theme.caps, dark: theme.dark }" :style="themeVars(theme)" :lang="lang">
        <header class="fb__band">
            <div class="fb__brand">
                <img v-if="page?.logo_url" :src="page.logo_url" alt="" class="fb__logo" width="44" height="44" />
                <span v-else class="fb__logo fb__logo--t" aria-hidden="true">{{ initial }}</span>
                <span class="fb__who">
                    <b>{{ shopName }}</b>
                    <span v-if="subline">{{ subline }}</span>
                </span>
                <a v-if="page?.site_url && themed" :href="page.site_url" class="fb__site">{{ c('visit') }}</a>
            </div>
        </header>

        <main class="fb__main">
            <!-- Thank you: the same for every rating -->
            <section v-if="done" id="fb-done" class="fb__card fb__done" role="status" aria-live="polite" tabindex="-1">
                <span class="fb__tick" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M5 12.5l4.5 4.5L19 7.5" /></svg></span>
                <h1 class="fb__h">{{ c('thanksTitle') }}</h1>
                <p class="fb__p">{{ c('thanksText', { name: shopName }) }}</p>
                <p v-if="!happy && phoneDigits.length === 10" class="fb__p"><b>{{ c('thanksFix') }}</b></p>

                <div v-if="happy && googleUrl" class="fb__google">
                    <b class="fb__gt">{{ c('googleTitle') }}</b>
                    <p class="fb__p">{{ c('googleText', { name: shopName }) }}</p>
                    <a :href="googleUrl" target="_blank" rel="noopener" class="fb__btn" @click="toGoogle">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2.8l2.8 5.9 6.4.8-4.7 4.4 1.2 6.4L12 17.2l-5.7 3.1 1.2-6.4-4.7-4.4 6.4-.8z" /></svg>
                        {{ c('google') }}
                    </a>
                </div>
                <a v-if="page?.site_url" :href="page.site_url" class="fb__link">{{ c('visit') }} →</a>
            </section>

            <form v-else class="fb__card" novalidate @submit.prevent="submit">
                <h1 class="fb__h">{{ c('title') }}</h1>
                <p class="fb__p">{{ c('sub') }}</p>

                <div class="fb__stars" role="radiogroup" :aria-label="c('title')" @mouseleave="hover = 0" @keydown="onKey">
                    <button
                        v-for="n in 5"
                        :key="n"
                        type="button"
                        role="radio"
                        class="fb__star"
                        :class="{ on: n <= shown }"
                        :aria-checked="rating === n"
                        :aria-label="c('star', { n })"
                        :tabindex="rating === n || (!rating && n === 1) ? 0 : -1"
                        @click="pick(n)"
                        @mouseenter="hover = n"
                    >
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2.8l2.8 5.9 6.4.8-4.7 4.4 1.2 6.4L12 17.2l-5.7 3.1 1.2-6.4-4.7-4.4 6.4-.8z" /></svg>
                    </button>
                </div>
                <p class="fb__label" aria-live="polite">{{ shown ? c('l' + shown) : ' ' }}</p>

                <div v-if="rating" class="fb__more">
                    <fieldset class="fb__tags">
                        <legend>{{ happy ? c('good') : c('bad') }}</legend>
                        <button v-for="k in tagKeys" :key="k" type="button" class="fb__tag" :class="{ on: tags.includes(k) }" :aria-pressed="tags.includes(k)" @click="toggle(k)">
                            {{ c(k) }}
                        </button>
                    </fieldset>

                    <label class="fb__f">
                        <span>{{ c('comment') }}</span>
                        <textarea v-model="comment" rows="3" maxlength="900" :placeholder="c('commentPh')"></textarea>
                    </label>

                    <div class="fb__contact" :class="{ fix: !happy }">
                        <template v-if="!happy">
                            <b class="fb__gt">{{ c('fixTitle') }}</b>
                            <p class="fb__p">{{ c('fixText', { name: shopName }) }}</p>
                        </template>
                        <div class="fb__two">
                            <label class="fb__f">
                                <span>{{ c('name') }}</span>
                                <input v-model="name" type="text" maxlength="80" autocomplete="name" />
                            </label>
                            <label class="fb__f">
                                <span>{{ c('phone') }}</span>
                                <input v-model="phone" type="tel" inputmode="numeric" maxlength="14" autocomplete="tel-national" />
                            </label>
                        </div>
                        <small v-if="happy" class="fb__hint">{{ c('phoneHint') }}</small>
                    </div>
                </div>

                <!-- honeypot: people never see or fill this -->
                <div class="fb__trap" aria-hidden="true">
                    <label>Website <input v-model="trap" type="text" name="website" tabindex="-1" autocomplete="off" /></label>
                </div>

                <p v-if="error" class="fb__err" role="alert">{{ error }}</p>
                <button type="submit" class="fb__btn" :disabled="sending">{{ sending ? c('sending') : c('send') }}</button>
            </form>
        </main>
        <a href="/" class="fb__by">{{ c('madeWith') }}</a>
    </div>
</template>

<style scoped>
.fb { min-height: 100vh; display: flex; flex-direction: column; background: var(--t-bg); color: var(--t-ink); font: 400 16px/1.5 var(--t-body); }
.fb__band { background: var(--t-head); color: var(--t-on-head); }
.fb:not(.themed) .fb__band { border-bottom: 1px solid var(--t-line); }
.fb__brand { display: flex; align-items: center; gap: 12px; max-width: 560px; margin: 0 auto; padding: 14px 18px; }
.fb__logo { width: 44px; height: 44px; border-radius: min(var(--t-radius), 12px); object-fit: cover; flex-shrink: 0; background: #fff; }
.fb__logo--t { display: grid; place-items: center; background: var(--t-acc); color: var(--t-on-acc); font: 700 20px/1 var(--t-display); }
.fb.themed .fb__logo--t { background: var(--t-on-head); color: var(--t-head); }
.fb__who { display: flex; flex-direction: column; min-width: 0; flex: 1; }
.fb__who b { font: 700 17px/1.25 var(--t-display); }
.fb.caps .fb__who b { text-transform: uppercase; letter-spacing: 0.02em; }
.fb__who span { font-size: 13.5px; opacity: 0.75; }
.fb__site { color: inherit; font-size: 14px; font-weight: 600; text-decoration: underline; text-underline-offset: 3px; white-space: nowrap; }
.fb__main { flex: 1; width: 100%; max-width: 560px; margin: 0 auto; padding: 18px 16px 8px; box-sizing: border-box; }
.fb__card { background: var(--t-surface); border: 1px solid var(--t-line); border-radius: var(--t-radius); padding: 22px 20px 24px; }
.fb:not(.themed) .fb__card { border: 0; border-top: 5px solid var(--t-acc); box-shadow: 0 1px 2px rgba(15, 23, 42, 0.06), 0 12px 32px rgba(15, 23, 42, 0.08); border-radius: 22px; }
.fb__h { margin: 0; font: 700 26px/1.15 var(--t-display); letter-spacing: -0.01em; }
.fb.caps .fb__h { text-transform: uppercase; letter-spacing: 0.01em; font-size: 32px; }
.fb__p { margin: 8px 0 0; color: var(--t-muted); }
.fb__stars { display: flex; justify-content: space-between; gap: 6px; margin: 22px 0 4px; }
.fb__star { flex: 1; min-width: 0; height: 64px; display: grid; place-items: center; border: 1px solid var(--t-line); border-radius: min(var(--t-radius), 14px); background: transparent; cursor: pointer; padding: 0; -webkit-tap-highlight-color: transparent; }
.fb__star svg { width: 38px; height: 38px; fill: var(--t-line); stroke: none; transition: transform 0.12s; }
.fb__star.on { border-color: var(--t-star); }
.fb__star.on svg { fill: var(--t-star); }
.fb__star:active svg { transform: scale(0.9); }
.fb__star:focus-visible, .fb__tag:focus-visible, .fb__btn:focus-visible, .fb__link:focus-visible, .fb__site:focus-visible { outline: 3px solid var(--t-acc); outline-offset: 2px; }
.fb__label { margin: 6px 0 4px; min-height: 22px; text-align: center; font-weight: 600; }
.fb__more { display: flex; flex-direction: column; gap: 16px; margin-top: 12px; }
.fb__tags { border: 0; margin: 0; padding: 0; display: flex; flex-wrap: wrap; gap: 8px; }
.fb__tags legend { padding: 0; margin-bottom: 10px; font-weight: 600; font-size: 15px; }
.fb__tag { min-height: 44px; padding: 0 14px; border: 1.5px solid var(--t-line); border-radius: 999px; background: transparent; color: var(--t-ink); font: 500 15px/1 var(--t-body); cursor: pointer; }
.fb.caps .fb__tag, .fb:is(.themed) .fb__tag { border-radius: max(var(--t-radius), 2px); }
.fb__tag.on { background: var(--t-acc); border-color: var(--t-acc); color: var(--t-on-acc); }
.fb__f { display: block; }
.fb__f > span { display: block; margin-bottom: 6px; font-size: 14.5px; font-weight: 600; }
.fb__f input, .fb__f textarea { width: 100%; box-sizing: border-box; min-height: 50px; padding: 12px 14px; border: 1px solid var(--t-line); border-radius: min(var(--t-radius), 12px); font: 400 16px/1.4 var(--t-body); color: var(--t-ink); background: var(--t-surface); }
.fb.dark .fb__f input, .fb.dark .fb__f textarea { background: color-mix(in srgb, var(--t-bg) 70%, var(--t-surface)); }
.fb__f textarea { resize: vertical; min-height: 88px; }
.fb__f input:focus, .fb__f textarea:focus { outline: 0; border-color: var(--t-acc); box-shadow: 0 0 0 3px color-mix(in srgb, var(--t-acc) 25%, transparent); }
.fb__contact { display: flex; flex-direction: column; gap: 10px; }
.fb__contact.fix { padding: 14px; border-radius: min(var(--t-radius), 14px); border: 1.5px dashed var(--t-acc); }
.fb__two { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; align-items: end; }
.fb__hint { color: var(--t-muted); font-size: 13px; margin-top: -4px; }
.fb__gt { font: 700 18px/1.3 var(--t-display); }
.fb.caps .fb__gt { text-transform: uppercase; }
.fb__trap { position: absolute; left: -9999px; width: 1px; height: 1px; overflow: hidden; }
.fb__err { margin: 14px 0 0; padding: 12px 14px; border-radius: 12px; background: #fef2f2; color: #b91c1c; font-size: 15px; }
.fb__btn { display: flex; align-items: center; justify-content: center; gap: 8px; width: 100%; box-sizing: border-box; min-height: 54px; margin-top: 18px; padding: 0 20px; border: 0; border-radius: min(var(--t-radius), 14px); background: var(--t-acc); color: var(--t-on-acc); font: 700 17px/1 var(--t-display); cursor: pointer; text-decoration: none; }
.fb.caps .fb__btn { text-transform: uppercase; letter-spacing: 0.03em; }
.fb__btn svg { width: 20px; height: 20px; fill: currentColor; }
.fb__btn:disabled { opacity: 0.65; cursor: default; }
.fb__done { text-align: center; outline: none; }
.fb__tick { display: grid; place-items: center; width: 64px; height: 64px; margin: 4px auto 16px; border-radius: 50%; background: color-mix(in srgb, var(--t-acc) 16%, transparent); }
.fb__tick svg { width: 34px; height: 34px; fill: none; stroke: var(--t-acc); stroke-width: 2.6; stroke-linecap: round; stroke-linejoin: round; }
.fb.dark .fb__tick svg { stroke: var(--t-star); }
.fb__google { margin-top: 22px; padding: 18px; border-radius: min(var(--t-radius), 16px); background: color-mix(in srgb, var(--t-star) 12%, transparent); text-align: left; }
.fb__google .fb__btn { margin-top: 14px; }
.fb__link { display: inline-block; margin-top: 18px; color: var(--t-ink); font-weight: 600; }
.fb__by { display: block; text-align: center; margin: 12px 0 20px; font-size: 13px; color: var(--t-muted); text-decoration: none; }
@media (max-width: 380px) { .fb__two { grid-template-columns: 1fr; } }
@media (min-width: 700px) { .fb__main { padding-top: 36px; } .fb__card { padding: 30px 32px 32px; } .fb__h { font-size: 30px; } .fb.caps .fb__h { font-size: 38px; } }
@media (prefers-reduced-motion: reduce) { .fb__star svg { transition: none; } }
</style>
