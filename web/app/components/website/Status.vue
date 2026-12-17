<script setup lang="ts">
// Top of the Website page: is the site live, the link, and the big share actions (WhatsApp, copy,
// QR, open). Publishing and hiding the site go through a confirm.
const props = defineProps<{
    published: boolean;
    url: string;
    shopName: string;
    shopLang: string;
    views: number | null;
    busy: boolean;
}>();
const emit = defineEmits<{ publish: []; unpublish: []; preview: [] }>();
const { t } = useI18n();
const toast = useToast();

// The WhatsApp message goes to the owner's customers, so it is written in the shop's own language
// (its first language), not the language the owner reads this screen in.
const SHARE_TEXT: Record<string, (name: string, url: string) => string> = {
    en: (n, u) => `Hello! ${n} now has its own website. See our products, timings and location, and message us directly:\n${u}`,
    hi: (n, u) => `नमस्ते! ${n} की अपनी वेबसाइट अब तैयार है। हमारे प्रोडक्ट, टाइमिंग और पता देखें, और सीधे मैसेज करें:\n${u}`,
    mr: (n, u) => `नमस्कार! ${n} ची स्वतःची वेबसाइट आता तयार आहे. आमची उत्पादने, वेळा आणि पत्ता पाहा, आणि थेट मेसेज करा:\n${u}`,
};
const shareText = computed(() => (SHARE_TEXT[props.shopLang] ?? SHARE_TEXT.en)!(props.shopName, props.url));
const waLink = computed(() => `https://wa.me/?text=${encodeURIComponent(shareText.value)}`);
const shortUrl = computed(() => props.url.replace(/^https?:\/\//, ''));

async function copy() {
    try {
        await navigator.clipboard.writeText(props.url);
        toast.ok(t('website.status.copied'));
    } catch {
        toast.info(props.url);
    }
}

const qrOpen = ref(false);
const qrSrc = computed(() => `/qr?text=${encodeURIComponent(props.url + (props.url.includes('?') ? '&' : '?') + 'src=qr')}&size=480`);

const ICON = {
    wa: 'M4 20l1.3-3.9A8 8 0 1 1 8 19zM9 9.5c0 3 2.5 5.5 5.5 5.5l1-1.5-2-1-1 .8c-1-.4-1.8-1.2-2.2-2.2l.8-1-1-2L9 9.5z',
    copy: 'M9 9h10v10H9zM5 15V5h10',
    qr: 'M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h2v2h-2zM18 18h2v2h-2zM14 18h2v2h-2zM18 14h2v2h-2z',
    open: 'M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5',
    eye: 'M2.5 12S6 5 12 5s9.5 7 9.5 7-3.5 7-9.5 7-9.5-7-9.5-7zM12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6z',
    globe: 'M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18z',
};
</script>

<template>
    <section class="o-card wst" :class="props.published ? 'live' : 'draft'">
        <div class="wst__top">
            <span class="o-bub lg" :class="props.published ? 'green' : 'amber'">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path :d="ICON.globe" /></svg>
            </span>
            <div class="wst__txt">
                <h2 class="o-h2">{{ props.published ? t('website.status.live') : t('website.status.notLive') }}</h2>
                <a v-if="props.published" class="wst__link" :href="props.url" target="_blank" rel="noopener">{{ shortUrl }}</a>
                <p v-else class="o-small">{{ t('website.status.notLiveHint') }}</p>
                <p v-if="props.published && props.views != null" class="o-small">{{ t('website.status.views', { n: props.views }, props.views) }}</p>
            </div>
            <button v-if="!props.published" type="button" class="btn ba xl wst__pub" :disabled="props.busy" @click="emit('publish')">
                {{ props.busy ? t('website.edit.saving') : t('website.status.publish') }}
            </button>
        </div>

        <div class="wst__acts" :class="{ dim: !props.published }">
            <a class="btn wa xl" :href="waLink" target="_blank" rel="noopener" :aria-disabled="!props.published" :tabindex="props.published ? 0 : -1">
                <svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path :d="ICON.wa" /></svg>{{ t('website.status.shareWa') }}
            </a>
            <button type="button" class="btn soft xl" @click="copy">
                <svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path :d="ICON.copy" /></svg>{{ t('website.status.copy') }}
            </button>
            <button type="button" class="btn soft xl" @click="qrOpen = true">
                <svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path :d="ICON.qr" /></svg>{{ t('website.status.qr') }}
            </button>
            <a class="btn soft xl" :href="props.url" target="_blank" rel="noopener">
                <svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path :d="ICON.open" /></svg>{{ t('website.status.open') }}
            </a>
            <button type="button" class="btn bs xl wst__prev" @click="emit('preview')">
                <svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path :d="ICON.eye" /></svg>{{ t('website.status.preview') }}
            </button>
        </div>
        <p v-if="!props.published" class="o-small wst__note">{{ t('website.status.shareAfter') }}</p>

        <div v-if="props.published" class="wst__foot">
            <span class="o-small">{{ t('website.status.hideHint') }}</span>
            <button type="button" class="btn bg md" :disabled="props.busy" @click="emit('unpublish')">{{ t('website.status.unpublish') }}</button>
        </div>

        <Teleport to="body">
            <div v-if="qrOpen" class="o-sheet-bg" @click.self="qrOpen = false">
                <div class="o-sheet" role="dialog" aria-modal="true" :aria-label="t('website.qr.title')">
                    <div class="o-sheet__head">
                        <b class="o-h3" style="flex: 1">{{ t('website.qr.title') }}</b>
                        <button type="button" class="btn bg ib lg" :aria-label="t('website.qr.close')" @click="qrOpen = false">
                            <svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" /></svg>
                        </button>
                    </div>
                    <div class="o-sheet__body qr">
                        <img :src="qrSrc" :alt="t('website.qr.alt', { name: props.shopName })" width="280" height="280" />
                        <b class="o-h3">{{ props.shopName }}</b>
                        <span class="o-small">{{ shortUrl }}</span>
                        <p class="o-text">{{ t('website.qr.hint') }}</p>
                        <p v-if="!props.published" class="o-banner amber">{{ t('website.qr.notLive') }}</p>
                    </div>
                    <div class="o-sheet__foot">
                        <a class="btn bs xl" :href="qrSrc" :download="`${props.shopName}-qr.svg`">{{ t('website.qr.download') }}</a>
                        <button type="button" class="btn bp xl" @click="qrOpen = false">{{ t('website.qr.done') }}</button>
                    </div>
                </div>
            </div>
        </Teleport>
    </section>
</template>

<style scoped>
.wst { padding: 20px; display: flex; flex-direction: column; gap: 16px; }
.wst.live { border-color: #bbf7d0; background: linear-gradient(135deg, #f0fdf4, #fff 60%); }
.wst.draft { border-color: #fde68a; background: linear-gradient(135deg, #fffbeb, #fff 60%); }
.wst__top { display: flex; align-items: center; gap: 16px; flex-wrap: wrap; }
.wst__txt { flex: 1 1 220px; min-width: 0; display: flex; flex-direction: column; gap: 4px; }
.wst__link { font: 600 16px/1.3 var(--f); color: var(--o-green); text-decoration: none; word-break: break-all; }
.wst__link:hover { text-decoration: underline; }
.wst__acts { display: flex; flex-wrap: wrap; gap: 10px; }
.wst__acts.dim .btn.wa { opacity: .45; pointer-events: none; }
.wst__acts .i { width: 20px; height: 20px; }
.wst__note { margin-top: -6px; }
.wst__prev { display: none; }
.wst__foot { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; padding-top: 12px; border-top: 1px solid var(--line); }
.qr { align-items: center; text-align: center; }
.qr img { width: min(280px, 70vw); height: auto; aspect-ratio: 1; border: 1px solid var(--line); border-radius: 16px; padding: 10px; background: #fff; }
.qr .o-banner { width: 100%; }
@media (max-width: 899px) {
    .wst { padding: 16px; }
    .wst__pub { width: 100%; }
    .wst__acts { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .wst__acts .btn { padding: 0 10px; font-size: 15px; min-height: 48px; min-width: 0; white-space: normal; text-align: center; line-height: 1.2; }
    .wst__acts .btn.wa { grid-column: 1 / -1; }
    .wst__prev { display: inline-flex; }
    .wst__foot .btn { height: 48px; }
}
</style>
