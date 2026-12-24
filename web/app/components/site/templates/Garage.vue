<script setup lang="ts">
// Garage: car and bike service, repairs, driving schools, tractors. The workshop in the dark, and the first rates on it.
import type { PublicSite } from '~/utils/site';

const props = defineProps<{ site: PublicSite }>();
const { s, t, show } = provideSitePage(() => props.site);
</script>

<template>
    <SiteShell top="over">
        <section class="sx-hero sx-onphoto tpl-ga">
            <div class="sx-cover"><SitePhoto :photo="show.photos[0]" eager /></div>
            <div class="sx-in tpl-ga__in">
                <div class="tpl-ga__txt">
                    <h1 class="sx-h1"><span class="sx-vh">{{ s.name }}: </span>{{ show.hero.big }}</h1>
                    <p class="sx-hero__sub">{{ show.hero.small }}</p>
                    <SiteActions second="call" />
                    <SiteFacts />
                </div>
                <ul v-if="s.services.length > 2" class="tpl-ga__jobs">
                    <li v-for="x in s.services.slice(0, 4)" :key="x.name"><a href="#services"><b>{{ x.name }}</b><span v-if="x.price">{{ x.price }}</span></a></li>
                </ul>
            </div>
        </section>
        <SiteOffer />
        <SiteServices look="prices" :photo="1" />
        <SiteTrade />
        <SiteGoods look="grid" tone="soft" />
        <SiteSteps tone="night" />
        <SiteAbout look="split" :photo="2" />
        <SiteWhy tone="soft" />
        <SiteGallery />
        <SiteReviews />
        <SiteFaq tone="soft" />
        <SiteAsk :photo="3" />
        <SiteVisit />
    </SiteShell>
</template>

<style scoped>
.tpl-ga {
    --scrim: linear-gradient(90deg, rgb(0 0 0 / 0.8), rgb(0 0 0 / 0.3) 70%), linear-gradient(180deg, rgb(0 0 0 / 0.4), transparent 30%, rgb(0 0 0 / 0.6));
}
.tpl-ga__in {
    display: grid;
    align-content: space-between;
    gap: 40px;
    min-height: clamp(600px, 100svh, 880px);
    padding-block: 150px 0;
}
.tpl-ga__txt {
    display: grid;
    align-self: center;
    justify-items: start;
    gap: 24px;
}
.tpl-ga .sx-h1 {
    max-width: 14ch;
    font-size: clamp(50px, 7.4vw, 112px);
    line-height: 0.96;
}
.sx:is(:lang(hi), :lang(mr)) .tpl-ga .sx-h1 {
    font-size: clamp(38px, 5vw, 70px);
    line-height: 1.26;
}
.tpl-ga__jobs {
    display: grid;
    grid-auto-flow: column;
    grid-auto-columns: minmax(0, 1fr);
    border-top: 1px solid var(--line);
}
.tpl-ga__jobs a {
    display: grid;
    gap: 2px;
    height: 100%;
    align-content: start;
    padding: 22px 20px 26px 0;
    font-size: 16px;
    line-height: 1.4;
}
.tpl-ga__jobs li + li a {
    padding-left: 20px;
    border-left: 1px solid var(--line);
}
.tpl-ga__jobs b {
    font-weight: 600;
    color: #fff;
}
@media (max-width: 899px) {
    .tpl-ga__in {
        min-height: calc(100svh - 68px);
        align-content: end;
        padding-block: 120px 30px;
    }
    .tpl-ga {
        --scrim: linear-gradient(180deg, rgb(0 0 0 / 0.55), rgb(0 0 0 / 0.15) 32%, rgb(0 0 0 / 0.86));
    }
    .tpl-ga__jobs {
        display: none;
    }
}
</style>
