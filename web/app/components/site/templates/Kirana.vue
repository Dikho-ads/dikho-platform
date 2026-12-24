<script setup lang="ts">
// Kirana: daily shops, bakeries, tiffin, dairies. What is on the shelf comes first: a wide photo, then the goods themselves.
import type { PublicSite } from '~/utils/site';

const props = defineProps<{ site: PublicSite }>();
const { s, show } = provideSitePage(() => props.site);
</script>

<template>
    <SiteShell top="bar">
        <section class="sx-hero tpl-ki">
            <div class="sx-in">
                <div class="tpl-ki__box">
                    <SitePhoto :photo="show.photos[0]" sizes="(max-width: 899px) 100vw, 1280px" eager />
                    <div class="tpl-ki__txt">
                        <h1 class="sx-h1"><span class="sx-vh">{{ s.name }}: </span>{{ show.hero.big }}</h1>
                        <p class="sx-hero__sub">{{ show.hero.small }}</p>
                        <SiteActions />
                        <SiteFacts />
                    </div>
                </div>
            </div>
        </section>
        <SiteOffer />
        <SiteGoods look="grid" />
        <SiteServices look="rows" tone="soft" :photo="1" />
        <SiteTrade />
        <SiteSteps />
        <SiteAbout look="split" :photo="2" tone="soft" />
        <SiteWhy />
        <SiteGallery />
        <SiteReviews tone="soft" />
        <SiteFaq />
        <SiteAsk tone="soft" />
        <SiteVisit />
    </SiteShell>
</template>

<style scoped>
.tpl-ki {
    padding-block: clamp(16px, 2vw, 28px) clamp(44px, 5vw, 76px);
}
.tpl-ki__box {
    position: relative;
    display: grid;
    align-items: center;
    min-height: clamp(520px, 46vw, 640px);
    border-radius: var(--r);
    overflow: hidden;
}
.tpl-ki__box > .sx-ph {
    position: absolute;
    inset: 0;
}
.tpl-ki__txt {
    position: relative;
    display: grid;
    justify-items: start;
    gap: 20px;
    width: min(520px, 100% - 72px);
    margin: 36px;
    padding: clamp(28px, 3vw, 46px);
    border-radius: var(--r);
    background: var(--paper);
}
.tpl-ki .sx-h1 {
    font-size: clamp(36px, 3.9vw, 56px);
}
.sx:is(:lang(hi), :lang(mr)) .tpl-ki .sx-h1 {
    font-size: clamp(31px, 3.2vw, 45px);
}
@media (max-width: 899px) {
    .tpl-ki {
        padding-top: 0;
    }
    .tpl-ki .sx-in {
        padding-inline: 0;
    }
    .tpl-ki__box {
        min-height: 0;
        border-radius: 0;
    }
    .tpl-ki__box > .sx-ph {
        position: static;
        height: clamp(280px, 74vw, 460px);
        border-radius: 0;
    }
    .tpl-ki__txt {
        width: calc(100% - 28px);
        margin: -52px 14px 0;
        padding: 26px 22px 6px;
        gap: 16px;
    }
}
</style>
