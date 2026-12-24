<script setup lang="ts">
// Forge: makers, suppliers, solar, electronics. Square and exact: the product on one side, the facts in ruled cells under it.
import type { PublicSite } from '~/utils/site';

const props = defineProps<{ site: PublicSite }>();
const { s, t, show, phone, tap } = provideSitePage(() => props.site);
</script>

<template>
    <SiteShell top="bar">
        <section class="sx-hero tpl-fo">
            <div class="sx-in tpl-fo__in">
                <div class="tpl-fo__txt">
                    <h1 class="sx-h1"><span class="sx-vh">{{ s.name }}: </span>{{ show.hero.big }}</h1>
                    <p class="sx-hero__sub">{{ show.hero.small }}</p>
                    <SiteActions />
                </div>
                <div class="tpl-fo__pic"><SitePhoto :photo="show.photos[0]" sizes="(max-width: 899px) 100vw, 58vw" eager /></div>
            </div>
            <dl class="sx-in tpl-fo__cells">
                <div v-if="s.since_year"><dt>{{ t('aboutNav') }}</dt><dd>{{ t('sinceShort', { year: s.since_year }) }}</dd></div>
                <div v-if="s.open_now"><dt>{{ t('hoursTitle') }}</dt><dd>{{ s.open_now.label }}</dd></div>
                <div v-if="s.rating"><dt>{{ t('ratingBy', { count: s.rating.count, source: s.rating.source }) }}</dt><dd>{{ s.rating.value }} / 5</dd></div>
                <div v-if="s.contact.tel_link"><dt>{{ t('callPlace') }}</dt><dd><a :href="s.contact.tel_link" @click="tap('call')">{{ phone }}</a></dd></div>
            </dl>
        </section>
        <SiteOffer />
        <SiteGoods look="grid" ratio="4 / 3" />
        <SiteServices look="cards" tone="soft" />
        <SiteTrade />
        <SiteAbout look="split" :photo="1" />
        <SiteSteps tone="night" />
        <SiteWhy />
        <SiteGallery />
        <SiteReviews tone="soft" />
        <SiteFaq />
        <SiteAsk :photo="2" />
        <SiteVisit look="side" />
    </SiteShell>
</template>

<style scoped>
.tpl-fo {
    margin-bottom: var(--sec);
    border-bottom: 1px solid var(--line);
}
.tpl-fo__in {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1.3fr);
    gap: 0;
}
.tpl-fo__txt {
    display: grid;
    align-content: center;
    justify-items: start;
    gap: 24px;
    padding: clamp(32px, 4vw, 64px) clamp(28px, 4vw, 64px) clamp(32px, 4vw, 64px) 0;
}
.tpl-fo .sx-h1 {
    font-size: clamp(38px, 4.5vw, 66px);
}
.sx:is(:lang(hi), :lang(mr)) .tpl-fo .sx-h1 {
    font-size: clamp(32px, 3.6vw, 50px);
}
.tpl-fo__pic {
    height: clamp(460px, 42vw, 600px);
    margin-right: calc(min(0px, (100vw - var(--in) - 2 * var(--gut)) / -2) - var(--gut));
}
.tpl-fo {
    overflow: clip;
}
.tpl-fo__cells {
    display: grid;
    grid-auto-flow: column;
    grid-auto-columns: minmax(0, 1fr);
}
.tpl-fo__cells div {
    padding: 22px 20px;
    border-left: 1px solid var(--line);
}
.tpl-fo__cells div:first-child {
    padding-left: 0;
    border: 0;
}
.tpl-fo__cells dt {
    font-size: 14.5px;
    line-height: 1.4;
    color: var(--muted);
}
.tpl-fo__cells dd {
    font-size: 19px;
    font-weight: 600;
    line-height: 1.4;
    color: var(--ink);
}
@media (max-width: 899px) {
    .tpl-fo__in {
        grid-template-columns: minmax(0, 1fr);
    }
    .tpl-fo__pic {
        order: -1;
        height: clamp(270px, 66vw, 440px);
        margin-inline: calc(var(--gut) * -1);
    }
    .tpl-fo__txt {
        gap: 18px;
        padding: 30px 0 34px;
    }
    .tpl-fo__cells {
        grid-auto-flow: row;
        grid-template-columns: 1fr 1fr;
        border-top: 1px solid var(--line);
    }
    .tpl-fo__cells div {
        padding: 14px 0;
        border: 0;
    }
}
</style>
