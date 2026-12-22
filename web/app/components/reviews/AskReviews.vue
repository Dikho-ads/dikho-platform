<script setup lang="ts">
// "Ask for reviews": the feedback link with the three ways to use it. WhatsApp it to a customer, copy it, or print the QR
// for the counter. The message that goes out is in the shop's own language.
const props = defineProps<{ feedbackUrl: string; qrUrl?: string | null; googleUrl?: string | null; shopName: string; lang: 'en' | 'hi' | 'mr' }>();
const { t } = useI18n();
const toast = useToast();

const SHARE: Record<'en' | 'hi' | 'mr', string> = {
    en: 'Thank you for visiting {shop}! Please tell us how we did, it takes 10 seconds: {url}',
    hi: '{shop} आने के लिए धन्यवाद! कृपया बताइए हमारी सेवा कैसी रही, बस 10 सेकंड लगेंगे: {url}',
    mr: '{shop} ला भेट दिल्याबद्दल धन्यवाद! आमची सेवा कशी वाटली ते सांगा, फक्त 10 सेकंद लागतील: {url}',
};

const origin = ref('');
onMounted(() => (origin.value = window.location.origin));
const link = computed(() => (/^https?:/.test(props.feedbackUrl) ? props.feedbackUrl : origin.value + props.feedbackUrl));
const qrSrc = computed(() => (link.value ? `/qr?text=${encodeURIComponent(link.value + '?src=qr')}&size=360` : ''));
const qrOpen = ref(false);
const waHref = computed(() => `https://wa.me/?text=${encodeURIComponent(SHARE[props.lang].replace('{shop}', props.shopName).replace('{url}', link.value))}`);

async function copy() {
    if (await copyText(link.value)) toast.ok(t('reviews.ask.copied'));
    else toast.info(link.value);
}
</script>

<template>
    <section class="ar o-card">
        <div class="ar__main">
            <h2 class="o-h2">{{ t('reviews.ask.title') }}</h2>
            <p class="o-text">{{ t('reviews.ask.text') }}</p>
            <div class="ar__link" :title="link">{{ link }}</div>
            <div class="ar__btns">
                <a :href="waHref" target="_blank" rel="noopener" class="btn xl ar__wa">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20l1.3-3.9A8 8 0 1 1 8 19z" /></svg>
                    {{ t('reviews.ask.share') }}
                </a>
                <button type="button" class="btn xl soft" @click="copy">{{ t('reviews.ask.copy') }}</button>
            </div>
            <p class="o-small ar__g">{{ googleUrl ? t('reviews.ask.google') : t('reviews.ask.noGoogle') }}</p>
        </div>
        <button v-if="qrSrc" type="button" class="ar__qr" :aria-label="t('reviews.ask.qrOpen')" @click="qrOpen = true">
            <img :src="qrSrc" width="148" height="148" :alt="t('reviews.ask.qrAlt')" />
            <span class="o-small">{{ t('reviews.ask.qrText') }}</span>
            <b>{{ t('reviews.ask.qrOpen') }}</b>
        </button>
        <QrSheet
            :open="qrOpen"
            :link="link"
            :title="t('reviews.qr.title')"
            :name="props.shopName"
            :hint="t('reviews.qr.hint')"
            :alt="t('reviews.ask.qrAlt')"
            :file-name="`${props.shopName}-review-qr`"
            @close="qrOpen = false"
        />
    </section>
</template>

<style scoped>
.ar { display: flex; gap: 24px; align-items: center; padding: 22px; }
.ar__main { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 10px; }
.ar__main :is(h2, p) { margin: 0; }
.ar__link { padding: 12px 14px; border-radius: 12px; background: var(--sunk); font: 500 14.5px/1.3 var(--f); color: var(--ink-2); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.ar__btns { display: flex; flex-wrap: wrap; gap: 10px; }
.ar__wa { background: #25d366; color: #052e16; border: 0; gap: 10px; }
.ar__wa svg { width: 20px; height: 20px; fill: none; stroke: currentColor; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }
.ar__qr { display: flex; flex-direction: column; align-items: center; gap: 6px; width: 172px; flex-shrink: 0; text-align: center; text-decoration: none; color: var(--ink); background: none; border: 0; padding: 0; font: inherit; cursor: pointer; border-radius: 14px; }
.ar__qr:focus-visible { outline: 2px solid var(--ink); outline-offset: 4px; }
.ar__qr img { border-radius: 12px; border: 1px solid var(--line-2); padding: 6px; background: #fff; }
.ar__qr b { font: 600 13.5px/1 var(--f); text-decoration: underline; }
@media (max-width: 699px) {
    .ar { flex-direction: column; align-items: stretch; padding: 18px; }
    .ar__btns .btn { flex: 1 1 100%; }
    .ar__qr { width: auto; flex-direction: row; text-align: left; gap: 14px; }
    .ar__qr img { width: 96px; height: 96px; }
    .ar__qr > span, .ar__qr > b { display: block; }
}
</style>
