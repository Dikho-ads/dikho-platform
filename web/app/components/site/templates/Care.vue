<script setup lang="ts">
// Care: clinics, dentists, pharmacies, opticians, spas. Clear and quiet: what it is, when it is open, how to book.
import type { PublicSite } from '~/utils/site';

const props = defineProps<{ site: PublicSite }>();
const { s, t, show, phone, tap } = provideSitePage(() => props.site);
</script>

<template>
    <SiteShell top="bar">
        <section class="sx-hero tpl-ca">
            <div class="sx-in tpl-ca__in">
                <div class="tpl-ca__txt">
                    <h1 class="sx-h1"><span class="sx-vh">{{ s.name }}: </span>{{ show.hero.big }}</h1>
                    <p class="sx-hero__sub">{{ show.hero.small }}</p>
                    <SiteActions second="services" />
                    <SiteFacts />
                </div>
                <div class="tpl-ca__pic">
                    <SitePhoto :photo="show.photos[0]" sizes="(max-width: 899px) 100vw, 52vw" eager />
                    <div v-if="s.hours.length || s.contact.tel_link" class="tpl-ca__card">
                        <h2>{{ t('hoursTitle') }}</h2>
                        <dl><div v-for="h in s.hours.slice(0, 3)" :key="h.days"><dt>{{ h.days }}</dt><dd>{{ h.time }}</dd></div></dl>
                        <a v-if="s.contact.tel_link" :href="s.contact.tel_link" @click="tap('call')"><SiteIcon name="phone" />{{ phone }}</a>
                    </div>
                </div>
            </div>
        </section>
        <SiteOffer />
        <SiteServices look="cards" />
        <SiteTrade tone="soft" />
        <SiteGoods look="grid" />
        <SiteAbout look="split" :photo="1" />
        <SiteWhy tone="soft" />
        <SiteGallery />
        <SiteSteps />
        <SiteReviews />
        <SiteFaq />
        <SiteAsk tone="soft" />
        <SiteVisit />
    </SiteShell>
</template>

<style scoped>
.tpl-ca {
    padding-block: clamp(20px, 2.6vw, 40px) var(--sec);
}
.tpl-ca__in {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1.14fr);
    align-items: center;
    gap: clamp(32px, 5vw, 80px);
}
.tpl-ca__txt {
    display: grid;
    justify-items: start;
    gap: 22px;
}
.tpl-ca .sx-h1 {
    font-size: clamp(38px, 4.5vw, 64px);
}
.sx:is(:lang(hi), :lang(mr)) .tpl-ca .sx-h1 {
    font-size: clamp(33px, 3.7vw, 52px);
}
.tpl-ca__pic {
    position: relative;
    height: clamp(460px, 44vw, 620px);
}
.tpl-ca__card {
    position: absolute;
    right: 24px;
    bottom: 24px;
    display: grid;
    gap: 10px;
    width: min(330px, calc(100% - 48px));
    padding: 22px 24px;
    border-radius: var(--r);
    background: var(--paper);
    box-shadow: 0 16px 44px -18px rgb(0 0 0 / 0.4);
    font-size: 15.5px;
    line-height: 1.45;
}
.tpl-ca__card h2 {
    font-size: 19px;
}
.tpl-ca__card dl div {
    display: flex;
    justify-content: space-between;
    gap: 14px;
    padding-block: 7px;
    border-top: 1px solid var(--line);
}
.tpl-ca__card dt {
    color: var(--muted);
}
.tpl-ca__card dd {
    text-align: right;
    color: var(--ink);
}
.tpl-ca__card a {
    display: inline-flex;
    align-items: center;
    gap: 9px;
    font-size: 19px;
    font-weight: 600;
    color: var(--acc-ink);
}
@media (max-width: 899px) {
    .tpl-ca__in {
        grid-template-columns: minmax(0, 1fr);
    }
    .tpl-ca__txt {
        gap: 18px;
        padding-top: 14px;
    }
    .tpl-ca__pic {
        display: grid;
        height: auto;
    }
    .tpl-ca__pic .sx-ph {
        height: clamp(260px, 64vw, 440px);
    }
    .tpl-ca__card {
        position: relative;
        right: auto;
        bottom: auto;
        width: calc(100% - 28px);
        margin: -44px 14px 0;
    }
}
</style>
