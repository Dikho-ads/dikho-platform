<script setup lang="ts">
// Vidya: coaching, tuition, schools, hostels. The classroom, then courses and fees, then how to join.
import type { PublicSite } from '~/utils/site';

const props = defineProps<{ site: PublicSite }>();
const { s, t, show, phone, tap } = provideSitePage(() => props.site);
</script>

<template>
    <SiteShell top="bar">
        <section class="sx-hero tpl-vi">
            <div class="sx-in">
                <div class="tpl-vi__top">
                    <h1 class="sx-h1"><span class="sx-vh">{{ s.name }}: </span>{{ show.hero.big }}</h1>
                    <div>
                        <p class="sx-hero__sub">{{ show.hero.small }}</p>
                        <SiteActions second="services" />
                    </div>
                </div>
                <div class="tpl-vi__pics">
                    <SitePhoto :photo="show.photos[0]" sizes="(max-width: 899px) 100vw, 66vw" eager />
                    <SitePhoto :photo="show.photos[1]" sizes="34vw" eager />
                </div>
                <dl class="tpl-vi__bar">
                    <div v-if="s.open_now"><dt>{{ t('hoursTitle') }}</dt><dd>{{ s.open_now.label }}</dd></div>
                    <div v-if="s.address.line"><dt>{{ t('visitTitle') }}</dt><dd>{{ s.address.line }}</dd></div>
                    <div v-if="s.contact.tel_link"><dt>{{ t('callPlace') }}</dt><dd><a :href="s.contact.tel_link" @click="tap('call')">{{ phone }}</a></dd></div>
                    <div v-if="s.rating"><dt>{{ t('reviews') }}</dt><dd>{{ s.rating.value }}, {{ t('ratingBy', { count: s.rating.count, source: s.rating.source }) }}</dd></div>
                </dl>
            </div>
        </section>
        <SiteOffer />
        <SiteServices look="index" tone="soft" />
        <SiteTrade />
        <SiteGoods look="grid" :cols="3" ratio="4 / 3" />
        <SiteAbout look="split" :photo="2" />
        <SiteWhy tone="night" />
        <SiteSteps />
        <SiteGallery />
        <SiteReviews tone="soft" />
        <SiteFaq />
        <SiteAsk :photo="3" />
        <SiteVisit />
    </SiteShell>
</template>

<style scoped>
.tpl-vi {
    padding-block: clamp(36px, 4.6vw, 72px) clamp(44px, 5vw, 76px);
}
.tpl-vi__top {
    display: grid;
    grid-template-columns: minmax(0, 7fr) minmax(0, 5fr);
    align-items: end;
    gap: 24px clamp(32px, 6vw, 96px);
}
.tpl-vi__top > div {
    display: grid;
    gap: 20px;
}
.tpl-vi .sx-h1 {
    font-size: clamp(38px, 4.9vw, 70px);
}
.sx:is(:lang(hi), :lang(mr)) .tpl-vi .sx-h1 {
    font-size: clamp(33px, 3.9vw, 54px);
}
.tpl-vi__pics {
    display: grid;
    grid-template: minmax(0, 1fr) / minmax(0, 2fr) minmax(0, 1fr);
    gap: clamp(10px, 1.2vw, 18px);
    height: clamp(300px, 36vw, 520px);
    margin-top: clamp(30px, 3.6vw, 52px);
}
.tpl-vi__bar {
    display: grid;
    grid-auto-flow: column;
    grid-auto-columns: minmax(0, 1fr);
    gap: 24px clamp(20px, 3vw, 44px);
    margin-top: 30px;
    font-size: 16px;
    line-height: 1.45;
}
.tpl-vi__bar dt {
    font-size: 14.5px;
    color: var(--muted);
}
.tpl-vi__bar dd {
    font-weight: 600;
    color: var(--ink);
}
@media (max-width: 899px) {
    .tpl-vi__top {
        grid-template-columns: minmax(0, 1fr);
    }
    .tpl-vi__pics {
        grid-template: minmax(0, 1fr) / minmax(0, 1fr);
        height: clamp(250px, 62vw, 420px);
    }
    .tpl-vi__pics .sx-ph + .sx-ph {
        display: none;
    }
    .tpl-vi__bar {
        grid-auto-flow: row;
        gap: 14px;
    }
    .tpl-vi__bar div {
        display: grid;
        grid-template-columns: 116px minmax(0, 1fr);
        gap: 12px;
    }
}
</style>
