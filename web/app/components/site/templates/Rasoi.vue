<script setup lang="ts">
// Rasoi: restaurants and cafés. The room or the food fills the first screen, then the kitchen's words, then a printed menu.
import type { PublicSite } from '~/utils/site';

const props = defineProps<{ site: PublicSite }>();
const { s, show } = provideSitePage(() => props.site);
</script>

<template>
    <SiteShell top="over">
        <section class="sx-hero sx-onphoto tpl-ra">
            <div class="sx-cover"><SitePhoto :photo="show.photos[0]" eager /></div>
            <div class="sx-in tpl-ra__in">
                <h1 class="sx-h1"><span class="sx-vh">{{ s.name }}: </span>{{ show.hero.big }}</h1>
                <div class="tpl-ra__foot">
                    <div>
                        <p class="sx-hero__sub">{{ show.hero.small }}</p>
                        <SiteFacts />
                    </div>
                    <SiteActions />
                </div>
            </div>
        </section>
        <SiteOffer />
        <SiteAbout look="split" :photo="1" />
        <SiteGoods look="menu" tone="soft" />
        <SiteServices look="rows" :photo="2" />
        <SiteTrade />
        <SiteGallery />
        <SiteReviews look="quote" tone="night" />
        <SiteWhy />
        <SiteSteps />
        <SiteFaq tone="soft" />
        <SiteAsk :photo="3" />
        <SiteVisit look="side" />
    </SiteShell>
</template>

<style scoped>
.tpl-ra {
    --scrim: linear-gradient(180deg, rgb(0 0 0 / 0.55), rgb(0 0 0 / 0.08) 32%, rgb(0 0 0 / 0.82));
}
.tpl-ra__in {
    display: flex;
    flex-direction: column;
    justify-content: flex-end;
    gap: 26px;
    min-height: clamp(580px, 100svh, 900px);
    padding-block: 150px 48px;
}
.tpl-ra .sx-h1 {
    max-width: 13ch;
    font-size: clamp(44px, 6.4vw, 94px);
}
.sx:is(:lang(hi), :lang(mr)) .tpl-ra .sx-h1 {
    font-size: clamp(36px, 4.8vw, 68px);
}
.tpl-ra__foot {
    display: flex;
    flex-wrap: wrap;
    align-items: end;
    justify-content: space-between;
    gap: 24px 48px;
    padding-top: 26px;
    border-top: 1px solid var(--line);
}
.tpl-ra__foot > div {
    display: grid;
    gap: 12px;
}
.tpl-ra__foot > .sx-acts {
    display: flex;
}
@media (max-width: 719px) {
    .tpl-ra__in {
        min-height: calc(100svh - 68px);
        padding-bottom: 28px;
    }
    .tpl-ra__foot > * {
        width: 100%;
    }
}
</style>
