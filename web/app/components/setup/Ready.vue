<script setup lang="ts">
// Setup step 4 (after setup/complete): a live phone-size preview of the website made for the
// business type (GET site → preview_url) and what happens next. Without a preview (site API not
// ready) it shows a clean colour tile with the design name instead.
const props = defineProps<{ shopName: string; typeLabel: string; icon?: string | null; templateName: string; phone: string }>();

const { t } = useI18n();
const api = useApi();
const site = ref<{ preview_url?: string; url?: string; template?: string } | null>(null);
const loaded = ref(false);
const frameReady = ref(false);
onMounted(async () => {
    try {
        const res = await api<{ data: any; preview_url?: string }>('site');
        site.value = { preview_url: res.preview_url ?? res.data?.preview_url, url: res.data?.url, template: res.data?.template };
    } catch {
        site.value = null;
    } finally {
        loaded.value = true;
    }
});
const initial = computed(() => (props.shopName.trim()[0] ?? 'D').toUpperCase());
const next = computed(() => [
    { icon: 'M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18z', tone: 'blue', t: t('setup.ready.siteT'), d: t('setup.ready.siteD', { name: props.templateName, type: props.typeLabel }) },
    { icon: 'M4 5a1 1 0 0 1 1-1h14a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1zM4 15l4.5-4.5L13 15l2.5-2.5L20 17M15 8.5h.01', tone: 'amber', t: t('setup.ready.postsT'), d: t('setup.ready.postsD', { type: props.typeLabel }) },
    { icon: 'M4 20l1.3-3.9A8 8 0 1 1 8 19z', tone: 'wa', t: t('setup.ready.leadsT'), d: props.phone ? t('setup.ready.leadsD', { phone: props.phone }) : t('setup.ready.leadsNoPhone') },
]);
</script>

<template>
    <div class="rd">
        <div class="rd-phone" :aria-label="t('setup.ready.previewAria')">
            <div class="rd-screen">
                <iframe v-if="site?.preview_url" :src="site.preview_url" :title="t('setup.ready.previewAria')" loading="lazy" tabindex="-1" :class="{ on: frameReady }" @load="frameReady = true"></iframe>
                <div v-if="!site?.preview_url || !frameReady" class="rd-tile">
                    <span v-if="!loaded || (site?.preview_url && !frameReady)" class="o-skel rd-skel"></span>
                    <template v-else>
                        <span class="rd-init">{{ initial }}</span>
                        <span class="rd-name">{{ shopName }}</span>
                        <span class="rd-type">{{ typeLabel }}</span>
                    </template>
                </div>
            </div>
            <span class="rd-cap">{{ t('setup.ready.design', { name: templateName }) }}</span>
        </div>

        <div class="rd-side">
            <div class="o-card">
                <div class="o-list">
                    <div v-for="x in next" :key="x.t" class="o-item">
                        <span :class="'o-bub sm ' + x.tone" aria-hidden="true"><svg viewBox="0 0 24 24"><path :d="x.icon"></path></svg></span>
                        <span class="o-item__main"><span class="o-item__title">{{ x.t }}</span><span class="o-item__sub rd-sub">{{ x.d }}</span></span>
                    </div>
                </div>
            </div>
            <p class="o-small">{{ t('setup.ready.publishNote') }}</p>
        </div>
    </div>
</template>

<style scoped>
.rd {
    width: 100%;
    display: grid;
    grid-template-columns: 260px minmax(0, 1fr);
    gap: 24px;
    align-items: start;
}
.rd-phone {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 10px;
}
.rd-screen {
    position: relative;
    width: 252px;
    height: 470px;
    border-radius: 30px;
    border: 8px solid var(--ink);
    overflow: hidden;
    background: var(--card);
    box-shadow: var(--o-shadow-lg);
}
/* The site renders at phone width (390px) and is scaled down to fit the frame. */
.rd-screen iframe {
    position: absolute;
    top: 0;
    left: 0;
    width: 390px;
    height: 700px;
    border: 0;
    transform: scale(0.6052);
    transform-origin: 0 0;
    pointer-events: none;
    opacity: 0;
    transition: opacity 0.3s;
}
.rd-screen iframe.on {
    opacity: 1;
}
.rd-tile {
    position: absolute;
    inset: 0;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 20px;
    text-align: center;
    background: linear-gradient(160deg, #fff8e6, #fff 60%);
}
.rd-skel {
    position: absolute;
    inset: 12px;
}
.rd-init {
    width: 72px;
    height: 72px;
    border-radius: 20px;
    background: var(--ink);
    color: #fff;
    display: grid;
    place-items: center;
    font: 650 32px/1 var(--fp);
}
.rd-name {
    font: 650 19px/1.2 var(--fp);
    color: var(--ink);
    overflow-wrap: anywhere;
}
.rd-type {
    font: 500 13.5px/1.3 var(--f);
    color: var(--ink-3);
}
.rd-cap {
    font: 500 13.5px/1.3 var(--f);
    color: var(--ink-3);
}
.rd-side {
    display: flex;
    flex-direction: column;
    gap: 12px;
    min-width: 0;
}
.rd-sub {
    -webkit-line-clamp: 4;
}
@media (max-width: 720px) {
    .rd {
        grid-template-columns: minmax(0, 1fr);
    }
}
</style>
