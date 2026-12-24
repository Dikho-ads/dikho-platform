<script setup lang="ts">
// Stay: hotels and homestays, and other businesses that sell a place or a room (interiors, furniture, caterers, travel).
import type { PublicSite } from '~/utils/site';

const props = defineProps<{ site: PublicSite }>();
const { s, show } = provideSitePage(() => props.site);
/** a place to stay has its name in the middle and a booking bar; the others keep the words out of the picture's centre */
const stay = computed(() => s.value.type.group === 'hospitality' && s.value.type.key !== 'travel_agency');
</script>

<template>
    <SiteShell top="over">
        <section class="sx-hero sx-onphoto tpl-st" :class="{ stay }">
            <div class="sx-cover"><SitePhoto :photo="show.photos[0]" eager /></div>
            <div class="sx-in tpl-st__in">
                <h1 class="sx-h1"><span class="sx-vh">{{ s.name }}: </span>{{ show.hero.big }}</h1>
                <p class="sx-hero__sub">{{ show.hero.small }}</p>
                <SiteFacts />
                <SiteActions v-if="!stay" />
            </div>
        </section>
        <div v-if="stay" class="sx-in tpl-st-book">
            <SiteBooking />
        </div>
        <SiteOffer />
        <SiteAbout look="statement" />
        <SiteGoods look="grid" :cols="3" ratio="4 / 3" />
        <SiteServices look="rows" tone="soft" :photo="1" />
        <SiteTrade />
        <SiteGallery />
        <SiteWhy :photo="2" />
        <SiteReviews look="quote" tone="soft" />
        <SiteSteps />
        <SiteFaq />
        <SiteAsk :photo="3" />
        <SiteVisit />
    </SiteShell>
</template>

<style scoped>
.tpl-st {
    --scrim: linear-gradient(180deg, rgb(0 0 0 / 0.52), rgb(0 0 0 / 0.34) 45%, rgb(0 0 0 / 0.6));
}
.tpl-st:not(.stay) {
    --scrim: linear-gradient(180deg, rgb(0 0 0 / 0.5), rgb(0 0 0 / 0.04) 34%, rgb(0 0 0 / 0.8));
}
.tpl-st__in {
    display: grid;
    align-content: end;
    justify-items: start;
    gap: 20px;
    min-height: clamp(560px, 94svh, 880px);
    padding-block: 130px clamp(34px, 4.4vw, 64px);
}
.stay .tpl-st__in {
    align-content: center;
    justify-items: center;
    padding-bottom: 110px;
    text-align: center;
}
.tpl-st .sx-h1 {
    max-width: 16ch;
    font-size: clamp(42px, 6vw, 88px);
}
.sx:is(:lang(hi), :lang(mr)) .tpl-st .sx-h1 {
    font-size: clamp(34px, 4.6vw, 64px);
}
.stay :deep(.sxf) {
    justify-content: center;
}
.tpl-st :deep(.sx-acts) {
    margin-top: 6px;
}
.tpl-st-book {
    position: relative;
    z-index: 2;
    margin-top: -52px;
}
@media (max-width: 719px) {
    .tpl-st__in {
        min-height: calc(100svh - 68px);
    }
}
</style>
