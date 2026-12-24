<script setup lang="ts">
// Build: builders, repairs, fabrication. The site itself fills the first screen, with the enquiry form on it.
import type { PublicSite } from '~/utils/site';

const props = defineProps<{ site: PublicSite }>();
const { s, t, show, asks } = provideSitePage(() => props.site);
</script>

<template>
    <SiteShell top="over">
        <section class="sx-hero tpl-bu">
            <div class="sx-cover"><SitePhoto :photo="show.photos[0]" eager /></div>
            <div class="sx-in tpl-bu__in">
                <div class="tpl-bu__txt sx-onphoto">
                    <h1 class="sx-h1"><span class="sx-vh">{{ s.name }}: </span>{{ show.hero.big }}</h1>
                    <p class="sx-hero__sub">{{ show.hero.small }}</p>
                    <SiteFacts />
                    <SiteActions second="call" />
                </div>
                <div v-if="asks" class="tpl-bu__form">
                    <h2>{{ t('enquireBand') }}</h2>
                    <SiteEnquiry :site="s" :t="t" compact />
                </div>
            </div>
        </section>
        <SiteOffer />
        <SiteAbout look="split" :photo="1" />
        <SiteGoods look="grid" :cols="3" ratio="4 / 3" />
        <SiteServices look="cards" tone="soft" />
        <SiteTrade />
        <SiteWhy tone="night" />
        <SiteGallery />
        <SiteSteps />
        <SiteReviews />
        <SiteFaq tone="soft" />
        <SiteAsk :photo="2" />
        <SiteVisit look="side" />
    </SiteShell>
</template>

<style scoped>
.tpl-bu {
    --scrim: linear-gradient(90deg, rgb(0 0 0 / 0.78), rgb(0 0 0 / 0.42) 62%, rgb(0 0 0 / 0.3));
}
.tpl-bu__in {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 410px);
    align-items: center;
    gap: clamp(36px, 6vw, 110px);
    min-height: clamp(620px, 96svh, 860px);
    padding-block: 130px 70px;
}
.tpl-bu__txt {
    display: grid;
    justify-items: start;
    gap: 24px;
}
.tpl-bu .sx-h1 {
    font-size: clamp(46px, 6vw, 92px);
    line-height: 1;
}
.sx:is(:lang(hi), :lang(mr)) .tpl-bu .sx-h1 {
    font-size: clamp(36px, 4.6vw, 64px);
    line-height: 1.26;
}
.tpl-bu__form {
    padding: 30px;
    border-radius: var(--r);
    background: var(--paper);
}
.tpl-bu__form h2 {
    margin-bottom: 20px;
    font-size: 26px;
}
@media (max-width: 999px) {
    .tpl-bu__in {
        grid-template-columns: minmax(0, 1fr);
        align-content: end;
        min-height: calc(100svh - 68px);
        padding-block: 130px 34px;
    }
    .tpl-bu {
        --scrim: linear-gradient(180deg, rgb(0 0 0 / 0.55), rgb(0 0 0 / 0.2) 30%, rgb(0 0 0 / 0.84));
    }
    /* on a phone the form waits lower down; the buttons do the work here */
    .tpl-bu__form {
        display: none;
    }
}
</style>
