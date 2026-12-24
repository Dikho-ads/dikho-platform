<script setup lang="ts">
// Top of the Website page: is the site live, its link, and what to do with it (share, QR, open, hide).
// Publishing and hiding the site go through a confirm.
const props = defineProps<{
    published: boolean;
    url: string;
    shopName: string;
    shopLang: string;
    views: number | null;
    busy: boolean;
}>();
const emit = defineEmits<{ publish: []; unpublish: [] }>();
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
    if (await copyText(props.url)) toast.ok(t('website.status.copied'));
    else toast.info(props.url);
}

const qrOpen = ref(false);

const ICON = {
    wa: 'M4 20l1.3-3.9A8 8 0 1 1 8 19zM9 9.5c0 3 2.5 5.5 5.5 5.5l1-1.5-2-1-1 .8c-1-.4-1.8-1.2-2.2-2.2l.8-1-1-2L9 9.5z',
    copy: 'M9 9h10v10H9zM5 15V5h10',
    qr: 'M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h2v2h-2zM18 18h2v2h-2zM14 18h2v2h-2zM18 14h2v2h-2z',
    open: 'M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5',
};
</script>

<template>
    <section class="wst" :class="props.published ? 'live' : 'draft'">
        <div class="wst__who">
            <p class="wst__state"><i aria-hidden="true"></i>{{ props.published ? t('website.status.live') : t('website.status.notLive') }}<span v-if="props.published && props.views != null">{{ t('website.status.views', { n: props.views }, props.views) }}</span></p>
            <div v-if="props.published" class="wst__url">
                <a :href="props.url" target="_blank" rel="noopener">{{ shortUrl }}</a>
                <button type="button" :aria-label="t('website.status.copy')" :title="t('website.status.copy')" @click="copy"><svg viewBox="0 0 24 24" aria-hidden="true"><path :d="ICON.copy" /></svg></button>
            </div>
            <p v-else class="o-small">{{ t('website.status.notLiveHint') }}</p>
        </div>
        <div class="wst__acts">
            <template v-if="props.published">
                <button type="button" class="btn bg xl wst__hide" :disabled="props.busy" @click="emit('unpublish')">{{ t('website.status.unpublish') }}</button>
                <button type="button" class="btn bs xl" @click="qrOpen = true"><svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path :d="ICON.qr" /></svg>{{ t('website.status.qr') }}</button>
                <a class="btn bs xl" :href="props.url" target="_blank" rel="noopener"><svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path :d="ICON.open" /></svg>{{ t('website.status.open') }}</a>
                <a class="btn wa xl" :href="waLink" target="_blank" rel="noopener"><svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path :d="ICON.wa" /></svg>{{ t('website.status.shareWa') }}</a>
            </template>
            <button v-else type="button" class="btn ba xl" :disabled="props.busy" @click="emit('publish')">{{ props.busy ? t('website.edit.saving') : t('website.status.publish') }}</button>
        </div>
        <QrSheet
            :open="qrOpen"
            :link="props.url"
            :title="t('website.qr.title')"
            :name="props.shopName"
            :hint="t('website.qr.hint')"
            :alt="t('website.qr.alt', { name: props.shopName })"
            :warning="props.published ? null : t('website.qr.notLive')"
            :file-name="`${props.shopName}-qr`"
            @close="qrOpen = false"
        />
    </section>
</template>

<style scoped>
.wst { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 14px 24px; padding: 16px 20px 16px 22px; border: 1px solid var(--line); border-radius: 18px; background: var(--card); box-shadow: var(--o-shadow); }
.wst.draft { border-color: #fcd34d; background: #fffbeb; }
.wst__who { min-width: 0; display: grid; gap: 5px; }
.wst__state { display: flex; flex-wrap: wrap; align-items: center; gap: 4px 9px; margin: 0; font: 600 14px/1.3 var(--f); color: var(--o-green); }
.draft .wst__state { font: 650 18px/1.3 var(--fp); color: var(--ink); }
.wst__state i { width: 9px; height: 9px; border-radius: 50%; background: currentColor; }
.live .wst__state i { box-shadow: 0 0 0 4px #dcfce7; }
.draft .wst__state i { background: #f59e0b; }
.wst__state span { font: 400 13.5px/1.3 var(--f); color: var(--ink-3); }
.wst__url { display: flex; align-items: center; gap: 4px; min-width: 0; }
.wst__url a { min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font: 650 19px/1.3 var(--fp); letter-spacing: -.01em; color: var(--ink); text-decoration: none; }
.wst__url a:hover { text-decoration: underline; text-underline-offset: 3px; }
.wst__url button { flex: none; display: grid; place-items: center; width: 40px; height: 40px; border: 0; border-radius: 10px; background: none; color: var(--ink-3); cursor: pointer; }
.wst__url button:hover { background: var(--sunk); color: var(--ink); }
.wst__url svg { width: 20px; fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linejoin: round; stroke-linecap: round; }
.wst__acts { display: flex; flex-wrap: wrap; gap: 10px; }
.wst__acts .i { width: 19px; height: 19px; }
@media (min-width: 900px) {
    .wst { flex-wrap: nowrap; }
    .wst__who { flex: 1 1 0; }
    .wst__acts { flex: none; }
    .wst__acts { gap: 8px; }
    .wst__acts .btn { height: 44px; min-height: 44px; padding: 0 14px; font-size: 14.5px; }
}
@media (max-width: 899px) {
    .wst { padding: 16px; }
    .wst__who { width: 100%; }
    .wst__url a { font-size: 17px; }
    .wst__acts { display: grid; grid-template-columns: 1fr 1fr; width: 100%; }
    .wst__acts .btn { min-width: 0; padding: 0 10px; }
    .wst__acts .wa { grid-column: 1 / -1; order: -1; }
    .wst__acts .ba { grid-column: 1 / -1; }
    .wst__hide { grid-column: 1 / -1; order: 1; height: 40px !important; }
}
</style>
