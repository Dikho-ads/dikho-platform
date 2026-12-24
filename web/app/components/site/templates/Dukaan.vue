<script setup lang="ts">
// Dukaan: clothes, shoes, supermarkets, print shops. A shop window: one wide photo, the words on a plain card in its corner.
import type { PublicSite } from '~/utils/site';

const props = defineProps<{ site: PublicSite }>();
const { s, show } = provideSitePage(() => props.site);
</script>

<template>
    <SiteShell top="center">
        <section class="sx-hero tpl-du">
            <div class="tpl-du__pic"><SitePhoto :photo="show.photos[0]" eager /></div>
            <div class="sx-in">
                <div class="tpl-du__txt">
                    <h1 class="sx-h1"><span class="sx-vh">{{ s.name }}: </span>{{ show.hero.big }}</h1>
                    <p class="sx-hero__sub">{{ show.hero.small }}</p>
                    <SiteActions />
                    <SiteFacts />
                </div>
            </div>
        </section>
        <SiteOffer />
        <SiteGoods look="grid" ratio="4 / 5" />
        <SiteAbout look="statement" tone="soft" />
        <SiteServices look="cards" />
        <SiteTrade />
        <SiteWhy :photo="1" />
        <SiteGallery />
        <SiteReviews tone="soft" />
        <SiteSteps />
        <SiteFaq />
        <SiteAsk tone="soft" />
        <SiteVisit look="side" />
    </SiteShell>
</template>

<style scoped>
.tpl-du {
    margin-bottom: clamp(44px, 5vw, 76px);
}
.tpl-du__pic {
    height: clamp(420px, 47vw, 720px);
}
.tpl-du__pic .sx-ph {
    border-radius: 0;
}
.tpl-du__txt {
    position: relative;
    display: grid;
    grid-template-columns: minmax(0, 1.2fr) minmax(0, 1fr);
    align-items: end;
    gap: 16px clamp(28px, 5vw, 80px);
    margin-top: clamp(-150px, -10vw, -90px);
    padding: clamp(28px, 3.4vw, 52px) clamp(28px, 3.4vw, 52px) 0 0;
    background: var(--paper);
}
.tpl-du__txt .sx-h1 {
    grid-row: 1 / 4;
    align-self: start;
    font-size: clamp(40px, 5.3vw, 80px);
}
.sx:is(:lang(hi), :lang(mr)) .tpl-du__txt .sx-h1 {
    font-size: clamp(33px, 4.1vw, 58px);
}
@media (max-width: 899px) {
    .tpl-du__pic {
        height: clamp(340px, 60svh, 560px);
    }
    .tpl-du__txt {
        grid-template-columns: minmax(0, 1fr);
        margin-top: -56px;
        margin-left: calc(var(--gut) * -1);
        padding: 26px 26px 0 var(--gut);
    }
    .tpl-du__txt .sx-h1 {
        grid-row: auto;
    }
}
</style>
