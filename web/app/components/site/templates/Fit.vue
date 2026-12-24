<script setup lang="ts">
// Fit: gyms, academies, studios. One photo edge to edge, one line across the foot of it, and a dark page.
import type { PublicSite } from '~/utils/site';

const props = defineProps<{ site: PublicSite }>();
const { s, show } = provideSitePage(() => props.site);
</script>

<template>
    <SiteShell top="over">
        <section class="sx-hero sx-onphoto tpl-fi">
            <div class="sx-cover"><SitePhoto :photo="show.photos[0]" eager /></div>
            <div class="sx-in tpl-fi__in">
                <h1 class="sx-h1"><span class="sx-vh">{{ s.name }}: </span>{{ show.hero.big }}</h1>
                <div class="tpl-fi__foot">
                    <p class="sx-hero__sub">{{ show.hero.small }}</p>
                    <SiteFacts />
                    <SiteActions second="services" />
                </div>
            </div>
        </section>
        <SiteOffer />
        <SiteAbout look="split" :photo="1" />
        <SiteServices look="cards" tone="soft" />
        <SiteTrade />
        <SiteGoods look="grid" />
        <SiteWhy :photo="2" />
        <SiteGallery />
        <SiteSteps tone="soft" />
        <SiteReviews look="quote" />
        <SiteFaq tone="soft" />
        <SiteAsk :photo="3" />
        <SiteVisit look="side" />
    </SiteShell>
</template>

<style scoped>
.tpl-fi {
    --scrim: linear-gradient(180deg, rgb(0 0 0 / 0.5), rgb(0 0 0 / 0.1) 36%, var(--paper) 100%);
}
.tpl-fi__in {
    display: flex;
    flex-direction: column;
    justify-content: flex-end;
    gap: clamp(22px, 2.6vw, 36px);
    min-height: clamp(600px, 100svh, 920px);
    padding-block: 150px clamp(30px, 4vw, 56px);
}
.tpl-fi .sx-h1 {
    max-width: 15ch;
    font-size: clamp(54px, 9.4vw, 148px);
    font-weight: 500;
    line-height: 0.92;
    letter-spacing: -0.01em;
}
.sx:is(:lang(hi), :lang(mr)) .tpl-fi .sx-h1 {
    font-size: clamp(40px, 6vw, 86px);
    line-height: 1.24;
}
.tpl-fi__foot {
    display: grid;
    grid-template-columns: minmax(0, 1fr) auto auto;
    align-items: center;
    gap: 18px 48px;
}
@media (max-width: 1099px) {
    .tpl-fi__foot {
        grid-template-columns: minmax(0, 1fr);
        justify-items: start;
    }
}
@media (max-width: 719px) {
    .tpl-fi__in {
        min-height: calc(100svh - 68px);
    }
    .tpl-fi__foot .sx-acts {
        width: 100%;
    }
}
</style>
