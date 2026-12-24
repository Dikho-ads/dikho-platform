<script setup lang="ts">
// The facts that make a visitor trust a shop in one look: open now, stars, years. Only what is true for this business.
import type { PublicSite, SiteCopy } from '~/utils/site';

defineProps<{ site: PublicSite; t: SiteCopy }>();
</script>

<template>
    <ul v-if="site.open_now || site.rating || site.years" class="sf">
        <li v-if="site.rating" class="sf__rate">
            <svg width="17" height="17" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 2.600l2.900 5.900 6.500.9-4.700 4.600 1.100 6.500L12 17.400l-5.800 3.100 1.100-6.500L2.600 9.400l6.500-.9z" /></svg>
            <b>{{ site.rating.value }}</b>
            <span>{{ t('ratingBy', { count: site.rating.count, source: site.rating.source }) }}</span>
        </li>
        <li v-if="site.open_now" class="sf__open" :class="{ shut: !site.open_now.open }"><i aria-hidden="true"></i>{{ site.open_now.label }}</li>
        <li v-if="site.years && site.years > 1" class="sf__years">{{ t('years', { n: site.years }) }}</li>
    </ul>
</template>

<style>
.sf {
    list-style: none;
    margin: 0;
    padding: 0;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 10px 20px;
    font-size: 15px;
    line-height: 1.3;
}
.sf li {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    margin: 0;
}
.sf__rate svg {
    color: var(--sf-star, #f5a524);
    flex: none;
}
.sf__rate b {
    font-weight: 700;
    font-size: 17px;
}
.sf__rate span,
.sf__years {
    opacity: 0.92;
}
.sf__open i {
    width: 9px;
    height: 9px;
    border-radius: 50%;
    background: #22a559;
    box-shadow: 0 0 0 4px rgb(34 165 89 / 0.2);
    flex: none;
}
.sf__open.shut i {
    background: #e0523f;
    box-shadow: 0 0 0 4px rgb(224 82 63 / 0.2);
}
.sf__open {
    font-weight: 600;
}
@media (max-width: 760px) {
    .sf {
        gap: 8px 14px;
        font-size: 14px;
    }
}

/* ---- shared by every template; it lives here because every template shows the facts ---- */
.sk-vh {
    position: absolute;
    width: 1px;
    height: 1px;
    overflow: hidden;
    clip-path: inset(50%);
    white-space: nowrap;
}
/* Hindi and Marathi letters have marks above and below: big headings need more room between lines than English ones. */
:is([lang='hi'], [lang='mr'])[lang][lang] h1 {
    line-height: 1.16;
    letter-spacing: 0;
}
:is([lang='hi'], [lang='mr'])[lang][lang] :is(h2, h3) {
    line-height: 1.25;
    letter-spacing: 0;
}
/* A row to swipe on phones; a normal grid above that. */
@media (max-width: 760px) {
    .sk-rail.sk-rail.sk-rail {
        display: flex;
        gap: 12px;
        overflow-x: auto;
        overscroll-behavior-x: contain;
        scroll-snap-type: x mandatory;
        margin-inline: calc(var(--px, 20px) * -1);
        padding-inline: var(--px, 20px);
        scroll-padding-inline: var(--px, 20px);
        scrollbar-width: none;
    }
    .sk-rail.sk-rail::-webkit-scrollbar {
        display: none;
    }
    .sk-rail.sk-rail.sk-rail > * {
        flex: 0 0 min(78%, 320px);
        scroll-snap-align: start;
        box-sizing: border-box;
    }
    .sk-rail.sk-rail.sk-rail > :only-child {
        flex-basis: 100%;
    }
}
</style>
