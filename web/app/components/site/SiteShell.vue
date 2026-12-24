<script setup lang="ts">
// The frame every design shares: colours and fonts, the offer line, header, footer and the phone's call bar.
defineProps<{ top?: 'bar' | 'center' | 'over' }>();
const { s, t, design, main, tap } = useSitePage();
</script>

<template>
    <div id="top" class="sx" :class="`sx--${design.base}`" :style="design.style" :lang="s.locale">
        <SiteTop :look="top" />
        <main><slot /></main>
        <SiteFoot />
        <div v-if="main.kind || s.contact.tel_link" class="sxs">
            <a v-if="s.contact.tel_link" class="sx-btn line" :href="s.contact.tel_link" @click="tap('call')"><SiteIcon name="phone" />{{ t('callShort') }}</a>
            <a v-if="main.kind !== 'call'" class="sx-btn" :href="main.href" @click="tap(main.kind)"><SiteIcon v-if="main.kind" name="whatsapp" />{{ main.kind ? t('ctaShort') : main.short }}</a>
        </div>
    </div>
</template>

<style src="~/assets/css/site.css"></style>
<style>
.sxs {
    display: none;
}
@media (max-width: 719px) {
    .sxs {
        position: fixed;
        z-index: 25;
        inset: auto 0 0;
        display: grid;
        grid-auto-flow: column;
        grid-auto-columns: 1fr;
        gap: 10px;
        padding: 9px 14px calc(9px + env(safe-area-inset-bottom));
        border-top: 1px solid var(--line);
        background: var(--paper);
    }
    .sxs .sx-btn {
        min-height: 48px;
        padding: 8px 12px;
    }
}
</style>
