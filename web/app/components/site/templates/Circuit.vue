<script setup lang="ts">
// Circuit: phones, computers, cars, technical courses. The product in low light, then a clean shelf.
import type { PublicSite } from '~/utils/site';

const props = defineProps<{ site: PublicSite }>();
const { s, show } = provideSitePage(() => props.site);
</script>

<template>
    <SiteShell top="over">
        <section class="sx-hero sx-onphoto tpl-ci">
            <div class="tpl-ci__pic"><SitePhoto :photo="show.photos[0]" sizes="(max-width: 899px) 100vw, 70vw" eager /></div>
            <div class="sx-in tpl-ci__in">
                <h1 class="sx-h1"><span class="sx-vh">{{ s.name }}: </span>{{ show.hero.big }}</h1>
                <p class="sx-hero__sub">{{ show.hero.small }}</p>
                <SiteActions />
                <SiteFacts />
            </div>
        </section>
        <SiteOffer />
        <SiteGoods look="grid" tone="soft" />
        <SiteServices look="index" />
        <SiteTrade />
        <SiteAbout look="split" :photo="1" tone="soft" />
        <SiteWhy />
        <SiteGallery />
        <SiteSteps tone="soft" />
        <SiteReviews />
        <SiteFaq tone="soft" />
        <SiteAsk :photo="2" />
        <SiteVisit />
    </SiteShell>
</template>

<style scoped>
.tpl-ci {
    background: var(--dark);
    overflow: clip;
}
.tpl-ci__pic {
    position: absolute;
    z-index: -1;
    inset: 0 0 0 30%;
}
.tpl-ci__pic .sx-ph {
    border-radius: 0;
}
.tpl-ci__pic::after {
    content: '';
    position: absolute;
    inset: 0;
    background: linear-gradient(90deg, var(--dark), color-mix(in srgb, var(--dark) 30%, transparent) 46%, transparent 78%), linear-gradient(180deg, color-mix(in srgb, var(--dark) 62%, transparent), transparent 26%);
}
.tpl-ci__in {
    display: grid;
    align-content: center;
    justify-items: start;
    gap: 24px;
    min-height: clamp(580px, 92svh, 820px);
    padding-block: 140px 80px;
}
.tpl-ci .sx-h1 {
    max-width: 11ch;
    font-size: clamp(44px, 6vw, 88px);
    line-height: 1.02;
}
.sx:is(:lang(hi), :lang(mr)) .tpl-ci .sx-h1 {
    max-width: 13ch;
    font-size: clamp(35px, 4.4vw, 62px);
    line-height: 1.28;
}
.tpl-ci .sx-hero__sub {
    max-width: 32ch;
}
@media (max-width: 899px) {
    .tpl-ci__pic {
        inset: 0 0 34%;
    }
    .tpl-ci__pic::after {
        background: linear-gradient(180deg, color-mix(in srgb, var(--dark) 70%, transparent), transparent 34%, var(--dark));
    }
    .tpl-ci__in {
        align-content: end;
        min-height: calc(100svh - 68px);
        padding-block: 130px 30px;
        gap: 18px;
    }
}
</style>
