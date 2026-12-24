<script setup lang="ts">
// The running offer, right under the first screen. The template sets the colours: --so-bg, --so-fg, --so-tag, --so-tag-fg.
import type { PublicSite, SiteCopy } from '~/utils/site';

defineProps<{ site: PublicSite; t: SiteCopy }>();
</script>

<template>
    <component :is="site.offer.url ? 'a' : 'div'" v-if="site.offer" :href="site.offer.url || undefined" class="so">
        <span class="so__tag">{{ t('offer') }}</span>
        <b>{{ site.offer.title }}</b>
        <span v-if="site.offer.detail">{{ site.offer.detail }}</span>
        <span v-if="site.offer.ends_on" class="so__till">{{ t('offerTill', { date: site.offer.ends_on }) }}</span>
    </component>
</template>

<style>
.so.so {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 6px 14px;
    padding: 18px 22px;
    border-radius: var(--so-radius, 14px);
    background: var(--so-bg);
    color: var(--so-fg);
    text-decoration: none;
    font-size: 16px;
    line-height: 1.35;
}
.so b {
    font-family: var(--sk-head, inherit);
    font-size: 20px;
    font-weight: 700;
    line-height: 1.2;
}
.so .so__tag {
    background: var(--so-tag);
    color: var(--so-tag-fg);
    font-size: 13px;
    line-height: 1;
    font-weight: 700;
    padding: 7px 10px;
    border-radius: calc(var(--so-radius, 14px) / 2);
}
.so .so__till {
    margin-left: auto;
    font-weight: 600;
}
@media (max-width: 760px) {
    .so .so__till {
        margin-left: 0;
    }
}
</style>
