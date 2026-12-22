<script setup lang="ts">
// Public feedback page: /business/{slug}/feedback (QR card, link, website). No login, no review gating:
// every rating gets the same thank-you, and a Google review link is only an optional extra.
import { movedSlug, useSiteCopy, type PublicSite, type SiteLang } from '~/utils/site';

definePageMeta({ layout: false });

const route = useRoute();
const slug = computed(() => String(route.params.slug || ''));

let moved: string | null = null;
const { data: loaded } = await useAsyncData<PublicSite | null>(
    () => `feedback-site:${slug.value}`,
    () =>
        ((import.meta.server ? useRequestFetch() : $fetch)(`/api/public/sites/${encodeURIComponent(slug.value)}`) as Promise<PublicSite>).catch((e) => {
            moved = movedSlug(e);
            return null;
        }),
);
// An old address (printed on a review QR): open the same page at the new address.
if (moved) await navigateTo({ path: `/business/${moved}/feedback`, query: route.query }, { redirectCode: 301, replace: true });

// If the site cannot be loaded we still show a plain form so the shop's QR never leads to a dead page.
const site = computed(() => loaded.value);
const lang = computed<SiteLang>(() => {
    const l = site.value?.locale;
    return l === 'hi' || l === 'mr' ? l : 'en';
});
const shopName = computed(() => (lang.value !== 'en' && site.value?.name_local) || site.value?.name || slug.value.replace(/-/g, ' '));

const EXTRA: Record<string, Record<SiteLang, string>> = {
    title: { en: 'How was your visit to {name}?', hi: '{name} में आपका अनुभव कैसा रहा?', mr: '{name} मधला तुमचा अनुभव कसा होता?' },
    sub: { en: 'Tap a star. It takes 10 seconds.', hi: 'एक स्टार दबाएँ। बस 10 सेकंड लगेंगे।', mr: 'एक तारा दाबा. फक्त १० सेकंद लागतील.' },
    star: { en: '{n} out of 5 stars', hi: '5 में से {n} स्टार', mr: '5 पैकी {n} तारे' },
    l1: { en: 'Poor', hi: 'बहुत खराब', mr: 'खूप वाईट' },
    l2: { en: 'Not good', hi: 'ठीक नहीं', mr: 'चांगलं नाही' },
    l3: { en: 'Okay', hi: 'ठीक-ठाक', mr: 'ठीक' },
    l4: { en: 'Good', hi: 'अच्छा', mr: 'चांगलं' },
    l5: { en: 'Loved it', hi: 'बहुत बढ़िया', mr: 'खूपच छान' },
    comment: { en: 'Tell us more (optional)', hi: 'थोड़ा और बताएँ (वैकल्पिक)', mr: 'थोडं अधिक सांगा (ऐच्छिक)' },
    commentPh: { en: 'What went well? What can we do better?', hi: 'क्या अच्छा लगा? हम क्या बेहतर कर सकते हैं?', mr: 'काय आवडलं? आम्ही काय सुधारू शकतो?' },
    name: { en: 'Your name (optional)', hi: 'आपका नाम (वैकल्पिक)', mr: 'तुमचं नाव (ऐच्छिक)' },
    phone: { en: 'Mobile number (optional)', hi: 'मोबाइल नंबर (वैकल्पिक)', mr: 'मोबाईल नंबर (ऐच्छिक)' },
    phoneHint: { en: 'Only if you want us to get back to you.', hi: 'सिर्फ़ तब जब आप चाहते हों कि हम जवाब दें।', mr: 'आम्ही उत्तर द्यावं असं वाटत असेल तरच.' },
    phoneBad: { en: 'Enter a 10-digit mobile number, or leave it empty.', hi: '10 अंकों का मोबाइल नंबर लिखें, या खाली छोड़ दें।', mr: '10 अंकी मोबाईल नंबर लिहा, किंवा रिकामं सोडा.' },
    pickStar: { en: 'Please tap a star first.', hi: 'पहले एक स्टार दबाएँ।', mr: 'आधी एक तारा दाबा.' },
    send: { en: 'Send my feedback', hi: 'फ़ीडबैक भेजें', mr: 'अभिप्राय पाठवा' },
    sending: { en: 'Sending…', hi: 'भेज रहे हैं…', mr: 'पाठवत आहोत…' },
    failed: { en: 'That did not go through. Please try again.', hi: 'नहीं भेजा जा सका। फिर कोशिश करें।', mr: 'पाठवता आलं नाही. पुन्हा प्रयत्न करा.' },
    thanksTitle: { en: 'Thank you!', hi: 'धन्यवाद!', mr: 'धन्यवाद!' },
    thanksText: { en: 'We read every message. It helps {name} serve you better.', hi: 'हम हर संदेश पढ़ते हैं। इससे {name} आपकी बेहतर सेवा कर पाता है।', mr: 'आम्ही प्रत्येक संदेश वाचतो. त्यामुळे {name} तुमची अधिक चांगली सेवा करू शकतं.' },
    google: { en: 'Also post on Google', hi: 'Google पर भी लिखें', mr: 'Google वरही लिहा' },
    googleHint: { en: 'Optional. It helps other people find us.', hi: 'वैकल्पिक। इससे और लोग हमें ढूँढ पाते हैं।', mr: 'ऐच्छिक. यामुळे इतरांना आम्ही सापडतो.' },
    visit: { en: 'Visit our website', hi: 'हमारी वेबसाइट देखें', mr: 'आमची वेबसाइट पहा' },
};
const copy = computed(() => useSiteCopy(site.value ?? { locale: 'en' }, EXTRA));
const c = (k: string, p?: Record<string, string | number | null | undefined>) => copy.value(k, p);

const rating = ref(0);
const hover = ref(0);
const comment = ref('');
const name = ref('');
const phone = ref('');
const trap = ref('');
const sending = ref(false);
const done = ref(false);
const error = ref('');
const googleUrl = ref<string | null>(null);
const shown = computed(() => hover.value || rating.value);

const phoneDigits = computed(() => phone.value.replace(/\D/g, '').slice(-10));
const phoneOk = computed(() => !phone.value.trim() || /^[6-9]\d{9}$/.test(phoneDigits.value));

function pick(n: number) {
    rating.value = n;
    error.value = '';
}
function onKey(e: KeyboardEvent) {
    if (e.key === 'ArrowRight' || e.key === 'ArrowUp') (e.preventDefault(), pick(Math.min(5, (rating.value || 0) + 1)));
    else if (e.key === 'ArrowLeft' || e.key === 'ArrowDown') (e.preventDefault(), pick(Math.max(1, (rating.value || 2) - 1)));
}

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
                comment: comment.value.trim() || undefined,
                name: name.value.trim() || undefined,
                phone: phone.value.trim() ? phoneDigits.value : undefined,
                source: route.query.src === 'qr' ? 'qr' : 'website',
                website: trap.value,
            },
        });
        googleUrl.value = res.google_review_url || site.value?.google_review_url || null;
        done.value = true;
    } catch (e: any) {
        error.value = e?.data?.errors?.phone?.[0] || c('failed');
    } finally {
        sending.value = false;
    }
}

// A little brand colour from the shop's website template; neutral dark when unknown.
const ACCENT: Record<string, string> = {
    rasoi: '#C2410C', dukaan: '#1D4ED8', circuit: '#0E7490', care: '#0F766E', glow: '#BE185D', counsel: '#1E3A8A', build: '#B45309',
    vidya: '#4338CA', stay: '#0F766E', garage: '#B91C1C', fit: '#15803D', kirana: '#15803D', krishi: '#4D7C0F', forge: '#334155',
};
const accent = computed(() => ACCENT[site.value?.template ?? ''] || '#0F172A');
const initial = computed(() => (shopName.value || '?').trim().charAt(0).toUpperCase());

useHead(() => ({
    title: `${c('title', { name: shopName.value })}`,
    titleTemplate: '%s',
    htmlAttrs: { lang: lang.value === 'en' ? 'en-IN' : `${lang.value}-IN` },
    meta: [
        { name: 'robots', content: 'noindex' },
        { name: 'viewport', content: 'width=device-width, initial-scale=1' },
        { name: 'theme-color', content: '#ffffff' },
    ],
    style: [{ innerHTML: 'html,body{margin:0;padding:0;background:#F1F5F9}' }],
}));
</script>

<template>
    <main class="fb" :style="{ '--ac': accent }" :lang="lang">
        <div class="fb__card">
            <header class="fb__head">
                <img v-if="site?.logo_url" :src="site.logo_url" :alt="shopName" class="fb__logo" />
                <span v-else class="fb__logo fb__logo--t" aria-hidden="true">{{ initial }}</span>
                <p class="fb__shop">{{ shopName }}</p>
            </header>

            <!-- Thank you: identical for every rating -->
            <section v-if="done" class="fb__done" role="status" aria-live="polite">
                <span class="fb__tick" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M5 12.5l4.5 4.5L19 7.5" /></svg></span>
                <h1 class="fb__h">{{ c('thanksTitle') }}</h1>
                <p class="fb__p">{{ c('thanksText', { name: shopName }) }}</p>
                <div v-if="rating >= 4 && googleUrl" class="fb__g">
                    <a :href="googleUrl" target="_blank" rel="noopener" class="fb__btn fb__btn--soft">{{ c('google') }}</a>
                    <p class="fb__hint">{{ c('googleHint') }}</p>
                </div>
            </section>

            <form v-else class="fb__form" novalidate @submit.prevent="submit">
                <h1 class="fb__h">{{ c('title', { name: shopName }) }}</h1>
                <p class="fb__p">{{ c('sub') }}</p>

                <div class="fb__stars" role="radiogroup" :aria-label="c('title', { name: shopName })" @mouseleave="hover = 0" @keydown="onKey">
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
                <p class="fb__label" aria-live="polite">{{ shown ? c('l' + shown) : ' ' }}</p>

                <label class="fb__f">
                    <span>{{ c('comment') }}</span>
                    <textarea v-model="comment" rows="3" maxlength="1000" :placeholder="c('commentPh')"></textarea>
                </label>
                <label class="fb__f">
                    <span>{{ c('name') }}</span>
                    <input v-model="name" type="text" maxlength="80" autocomplete="name" />
                </label>
                <label class="fb__f">
                    <span>{{ c('phone') }}</span>
                    <input v-model="phone" type="tel" inputmode="numeric" maxlength="14" autocomplete="tel-national" />
                    <small>{{ c('phoneHint') }}</small>
                </label>
                <!-- honeypot: people never see or fill this -->
                <div class="fb__trap" aria-hidden="true">
                    <label>Website <input v-model="trap" type="text" name="website" tabindex="-1" autocomplete="off" /></label>
                </div>

                <p v-if="error" class="fb__err" role="alert">{{ error }}</p>
                <button type="submit" class="fb__btn" :disabled="sending">{{ sending ? c('sending') : c('send') }}</button>
            </form>
        </div>
        <p class="fb__by">{{ c('madeWith') }}</p>
    </main>
</template>

<style scoped>
.fb { min-height: 100vh; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 14px; padding: 20px 16px 28px; background: #f1f5f9; color: #0f172a; font-family: 'Inter', 'Noto Sans Devanagari', system-ui, -apple-system, 'Segoe UI', sans-serif; }
.fb__card { width: 100%; max-width: 480px; background: #fff; border-radius: 22px; padding: 22px 20px 24px; box-shadow: 0 1px 2px rgba(15, 23, 42, .06), 0 12px 32px rgba(15, 23, 42, .08); border-top: 5px solid var(--ac); }
.fb__head { display: flex; align-items: center; gap: 12px; margin-bottom: 18px; }
.fb__logo { width: 48px; height: 48px; border-radius: 14px; object-fit: cover; flex-shrink: 0; }
.fb__logo--t { display: grid; place-items: center; background: var(--ac); color: #fff; font: 700 22px/1 inherit; }
.fb__shop { margin: 0; font-size: 17px; font-weight: 600; line-height: 1.25; }
.fb__h { margin: 0; font-size: 24px; line-height: 1.25; font-weight: 700; letter-spacing: -.01em; }
.fb__p { margin: 8px 0 0; font-size: 16px; line-height: 1.5; color: #475569; }
.fb__stars { display: flex; justify-content: space-between; gap: 6px; margin: 22px 0 4px; }
.fb__star { flex: 1; min-width: 0; height: 64px; display: grid; place-items: center; border: 0; border-radius: 14px; background: #f8fafc; cursor: pointer; padding: 0; -webkit-tap-highlight-color: transparent; }
.fb__star svg { width: 40px; height: 40px; fill: #e2e8f0; stroke: #cbd5e1; stroke-width: 1.2; stroke-linejoin: round; transition: transform .12s; }
.fb__star.on svg { fill: #f59e0b; stroke: #d97706; }
.fb__star:active svg { transform: scale(.9); }
.fb__star:focus-visible { outline: 3px solid var(--ac); outline-offset: 2px; }
.fb__label { margin: 4px 0 14px; min-height: 22px; text-align: center; font-size: 16px; font-weight: 600; color: #334155; }
.fb__f { display: block; margin-top: 14px; }
.fb__f > span { display: block; margin-bottom: 6px; font-size: 14.5px; font-weight: 600; color: #334155; }
.fb__f small { display: block; margin-top: 5px; font-size: 13px; color: #64748b; }
.fb__f input, .fb__f textarea { width: 100%; box-sizing: border-box; min-height: 52px; padding: 13px 14px; border: 1px solid #cbd5e1; border-radius: 12px; font: 400 16px/1.4 inherit; color: #0f172a; background: #fff; }
.fb__f textarea { resize: vertical; min-height: 96px; }
.fb__f input:focus, .fb__f textarea:focus { outline: 0; border-color: var(--ac); box-shadow: 0 0 0 4px color-mix(in srgb, var(--ac) 18%, transparent); }
.fb__trap { position: absolute; left: -9999px; width: 1px; height: 1px; overflow: hidden; }
.fb__err { margin: 14px 0 0; padding: 12px 14px; border-radius: 12px; background: #fef2f2; color: #b91c1c; font-size: 15px; }
.fb__btn { display: flex; align-items: center; justify-content: center; width: 100%; box-sizing: border-box; min-height: 54px; margin-top: 18px; padding: 0 20px; border: 0; border-radius: 14px; background: var(--ac); color: #fff; font: 600 17px/1 inherit; cursor: pointer; text-decoration: none; }
.fb__btn:disabled { opacity: .65; cursor: default; }
.fb__btn:focus-visible { outline: 3px solid #0f172a; outline-offset: 2px; }
.fb__btn--soft { background: #f1f5f9; color: #0f172a; border: 1px solid #cbd5e1; margin-top: 0; }
.fb__done { text-align: center; padding: 14px 0 6px; }
.fb__tick { display: grid; place-items: center; width: 64px; height: 64px; margin: 0 auto 16px; border-radius: 50%; background: #dcfce7; }
.fb__tick svg { width: 34px; height: 34px; fill: none; stroke: #15803d; stroke-width: 2.6; stroke-linecap: round; stroke-linejoin: round; }
.fb__g { margin-top: 24px; padding-top: 20px; border-top: 1px solid #e2e8f0; }
.fb__hint { margin: 8px 0 0; font-size: 13.5px; color: #64748b; }
.fb__by { margin: 0; font-size: 13px; color: #94a3b8; }
@media (min-width: 700px) { .fb__card { padding: 32px 36px 34px; } .fb__h { font-size: 28px; } }
</style>
