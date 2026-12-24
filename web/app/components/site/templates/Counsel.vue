<script setup lang="ts">
// Counsel: accountants, advocates, agents, labs. A photo that keeps to its half, plain words, services as a large index.
import type { PublicSite } from '~/utils/site';

const props = defineProps<{ site: PublicSite }>();
const { s, t, show } = provideSitePage(() => props.site);
</script>

<template>
    <SiteShell top="bar">
        <section class="sx-hero tpl-co">
            <div class="sx-in tpl-co__in">
                <div class="tpl-co__txt">
                    <h1 class="sx-h1"><span class="sx-vh">{{ s.name }}: </span>{{ show.hero.big }}</h1>
                    <p class="sx-hero__sub">{{ show.hero.small }}</p>
                    <SiteActions second="call" />
                </div>
                <div class="tpl-co__pic"><SitePhoto :photo="show.photos[0]" sizes="(max-width: 899px) 100vw, 56vw" eager /></div>
            </div>
            <div class="sx-in tpl-co__bar">
                <SiteFacts />
                <a v-if="s.services.length" class="sx-link" href="#services">{{ t('servicesSee') }}<SiteIcon name="arrow" :size="18" /></a>
            </div>
        </section>
        <SiteOffer />
        <SiteServices look="index" />
        <SiteTrade tone="soft" />
        <SiteGoods look="grid" :cols="3" ratio="4 / 3" />
        <SiteAbout look="split" :photo="1" tone="soft" />
        <SiteSteps />
        <SiteWhy tone="night" />
        <SiteGallery />
        <SiteReviews />
        <SiteFaq tone="soft" />
        <SiteAsk />
        <SiteVisit look="side" />
    </SiteShell>
</template>

<style scoped>
.tpl-co__in {
    display: grid;
    grid-template-columns: minmax(0, 5fr) minmax(0, 6fr);
    align-items: stretch;
    gap: clamp(32px, 5vw, 84px);
}
.tpl-co__txt {
    display: grid;
    align-content: center;
    justify-items: start;
    gap: 24px;
    padding-block: clamp(40px, 5vw, 84px);
}
.tpl-co .sx-h1 {
    font-size: clamp(38px, 4.7vw, 68px);
}
.sx:is(:lang(hi), :lang(mr)) .tpl-co .sx-h1 {
    font-size: clamp(33px, 3.7vw, 52px);
}
.tpl-co__pic {
    height: clamp(440px, 42vw, 600px);
    margin-right: calc(min(0px, (100vw - var(--in) - 2 * var(--gut)) / -2) - var(--gut));
}
.tpl-co__pic .sx-ph {
    border-radius: 0;
}
.tpl-co__bar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 12px 32px;
    padding-block: 24px;
}
.tpl-co {
    border-bottom: 1px solid var(--line);
    margin-bottom: var(--sec);
    overflow: clip;
}
@media (max-width: 899px) {
    .tpl-co__in {
        grid-template-columns: minmax(0, 1fr);
        gap: 0;
    }
    .tpl-co__txt {
        gap: 18px;
        padding-block: 34px;
    }
    .tpl-co__pic {
        order: -1;
        height: clamp(260px, 60vw, 420px);
        margin-inline: calc(var(--gut) * -1);
    }
    .tpl-co__bar .sx-link {
        display: none;
    }
}
</style>
