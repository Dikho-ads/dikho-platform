<script setup lang="ts">
// Glow: salons, jewellers, boutiques, sweets. A tall photo on one side, calm type on the other, prices as a list.
import type { PublicSite } from '~/utils/site';

const props = defineProps<{ site: PublicSite }>();
const { s, show } = provideSitePage(() => props.site);
</script>

<template>
    <SiteShell top="center">
        <section class="sx-hero tpl-gl">
            <div class="tpl-gl__txt">
                <h1 class="sx-h1"><span class="sx-vh">{{ s.name }}: </span>{{ show.hero.big }}</h1>
                <p class="sx-hero__sub">{{ show.hero.small }}</p>
                <SiteActions />
                <SiteFacts />
            </div>
            <div class="tpl-gl__pic"><SitePhoto :photo="show.photos[0]" sizes="(max-width: 899px) 100vw, 54vw" eager /></div>
        </section>
        <SiteOffer />
        <SiteAbout look="statement" />
        <SiteGoods look="grid" ratio="4 / 5" />
        <SiteServices look="prices" tone="soft" :photo="1" />
        <SiteTrade />
        <SiteGallery />
        <SiteWhy :photo="2" />
        <SiteReviews look="quote" tone="night" />
        <SiteSteps />
        <SiteFaq />
        <SiteAsk tone="soft" />
        <SiteVisit />
    </SiteShell>
</template>

<style scoped>
.tpl-gl {
    display: grid;
    grid-template-columns: minmax(0, 46fr) minmax(0, 54fr);
    background: var(--soft);
}
.tpl-gl__txt {
    display: grid;
    align-content: center;
    justify-items: start;
    gap: 24px;
    padding-block: 64px;
    padding-inline: max(var(--gut), calc((100vw - var(--in)) / 2)) clamp(28px, 4vw, 72px);
}
.tpl-gl .sx-h1 {
    font-size: clamp(42px, 5.2vw, 78px);
}
.sx:is(:lang(hi), :lang(mr)) .tpl-gl .sx-h1 {
    font-size: clamp(34px, 4vw, 58px);
}
.tpl-gl__pic {
    height: clamp(520px, calc(100svh - 118px), 780px);
}
.tpl-gl__pic .sx-ph {
    border-radius: 0;
}
@media (max-width: 899px) {
    .tpl-gl {
        grid-template-columns: minmax(0, 1fr);
    }
    .tpl-gl__pic {
        order: -1;
        height: clamp(330px, 56svh, 520px);
    }
    .tpl-gl__txt {
        gap: 18px;
        padding: 34px var(--gut) 44px;
    }
}
</style>
