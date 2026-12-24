<script setup lang="ts">
// Krishi: farms, farm shops, nurseries, ayurveda. Words above, a wide view of the land below them.
import type { PublicSite } from '~/utils/site';

const props = defineProps<{ site: PublicSite }>();
const { s, t, show } = provideSitePage(() => props.site);
</script>

<template>
    <SiteShell top="center">
        <section class="sx-hero tpl-kr">
            <div class="sx-in tpl-kr__top">
                <h1 class="sx-h1"><span class="sx-vh">{{ s.name }}: </span>{{ show.hero.big }}</h1>
                <div>
                    <p class="sx-hero__sub">{{ show.hero.small }}</p>
                    <SiteActions />
                </div>
            </div>
            <div class="tpl-kr__view">
                <SitePhoto :photo="show.photos[0]" eager />
                <div class="tpl-kr__bar"><SiteFacts /><a v-if="s.address.directions_url" class="sx-link" href="#visit">{{ t('visitTitle') }}<SiteIcon name="arrow" :size="18" /></a></div>
            </div>
        </section>
        <SiteOffer />
        <SiteGoods look="grid" />
        <SiteAbout look="split" :photo="1" tone="soft" />
        <SiteServices look="cards" />
        <SiteTrade tone="soft" />
        <SiteWhy tone="night" />
        <SiteGallery />
        <SiteSteps />
        <SiteReviews tone="soft" />
        <SiteFaq />
        <SiteAsk :photo="2" />
        <SiteVisit />
    </SiteShell>
</template>

<style scoped>
.tpl-kr {
    padding-top: clamp(34px, 4.6vw, 72px);
    margin-bottom: var(--sec);
}
.tpl-kr__top {
    display: grid;
    grid-template-columns: minmax(0, 7fr) minmax(0, 5fr);
    align-items: end;
    gap: 22px clamp(32px, 6vw, 96px);
}
.tpl-kr__top > div {
    display: grid;
    gap: 20px;
}
.tpl-kr .sx-h1 {
    font-size: clamp(38px, 4.9vw, 72px);
}
.sx:is(:lang(hi), :lang(mr)) .tpl-kr .sx-h1 {
    font-size: clamp(33px, 3.9vw, 54px);
}
.tpl-kr__view {
    position: relative;
    height: clamp(340px, 39vw, 600px);
    margin-top: clamp(28px, 3.6vw, 54px);
}
.tpl-kr__view .sx-ph {
    border-radius: 0;
}
.tpl-kr__bar {
    position: absolute;
    left: 0;
    bottom: 0;
    display: flex;
    align-items: center;
    gap: 40px;
    padding: 20px 34px 0 max(var(--gut), calc((100vw - var(--in)) / 2));
    background: var(--paper);
}
@media (max-width: 899px) {
    .tpl-kr__top {
        grid-template-columns: minmax(0, 1fr);
    }
    .tpl-kr__view {
        height: auto;
    }
    .tpl-kr__view .sx-ph {
        height: clamp(270px, 68vw, 440px);
    }
    .tpl-kr__bar {
        position: static;
        padding: 18px var(--gut) 0;
    }
    .tpl-kr__bar .sx-link {
        display: none;
    }
    .tpl-kr {
        margin-bottom: 48px;
    }
}
</style>
