<script setup lang="ts">
// The running offer, as one quiet line under the first screen.
const { s, t } = useSitePage();
</script>

<template>
    <component :is="s.offer.url ? 'a' : 'div'" v-if="s.offer" class="sxo" :href="s.offer.url || undefined">
        <span class="sx-in">
            <b>{{ s.offer.title }}</b>
            <span v-if="s.offer.detail">{{ s.offer.detail }}</span>
            <span v-if="s.offer.ends_on" class="sxo__till">{{ t('offerTill', { date: s.offer.ends_on }) }}</span>
        </span>
    </component>
</template>

<style>
.sxo {
    display: block;
    background: var(--acc);
    font-size: 16px;
    line-height: 1.4;
}
.sx .sxo {
    color: var(--on-acc);
}
.sxo .sx-in {
    display: flex;
    flex-wrap: wrap;
    align-items: baseline;
    gap: 2px 18px;
    padding-block: 15px;
}
.sxo b {
    font-size: 18px;
}
.sxo__till {
    margin-left: auto;
    text-decoration: underline;
    text-underline-offset: 4px;
}
@media (max-width: 719px) {
    .sxo__till {
        margin-left: 0;
    }
}
</style>
