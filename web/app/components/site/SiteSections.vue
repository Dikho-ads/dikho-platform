<script setup lang="ts">
// Every section under the first screen: the layout's own list with the owner's changes (utils/site-sections.ts).
import About from './SiteAbout.vue';
import Ask from './SiteAsk.vue';
import Faq from './SiteFaq.vue';
import Gallery from './SiteGallery.vue';
import Goods from './SiteGoods.vue';
import Own from './SiteOwn.vue';
import Reviews from './SiteReviews.vue';
import Services from './SiteServices.vue';
import Steps from './SiteSteps.vue';
import Trade from './SiteTrade.vue';
import Visit from './SiteVisit.vue';
import Why from './SiteWhy.vue';

const PARTS: Record<string, Component> = { about: About, products: Goods, services: Services, trade: Trade, why: Why, photos: Gallery, steps: Steps, reviews: Reviews, faq: Faq, ask: Ask, visit: Visit };
const { sections } = useSitePage();
/** only what is set: a part keeps its own default for the rest */
const only = (props: object) => Object.fromEntries(Object.entries(props).filter(([, v]) => v !== undefined));
</script>

<template>
    <SiteOffer />
    <template v-for="x in sections" :key="x.key">
        <Own v-if="x.own" v-bind="only(x.props)" :section="x.own" />
        <component :is="PARTS[x.key]" v-else v-bind="only(x.props)" />
    </template>
</template>
