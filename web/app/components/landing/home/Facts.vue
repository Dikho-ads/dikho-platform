<script setup lang="ts">
// Plain facts about Dikho at the foot of the hero. No customer counts: things anyone can check.
const { t } = useI18n();
const facts = computed(() => [
    { n: '79', t: t('public.home.facts.kinds') },
    { n: '3', t: t('public.home.facts.langs') },
    { n: '₹0', t: t('public.home.facts.free') },
    { n: '1', t: t('public.home.facts.one') },
]);
</script>

<template>
    <dl class="dkt" :aria-label="t('public.home.facts.label')">
        <div v-for="f in facts" :key="f.n">
            <dt>{{ f.n }}</dt>
            <dd>{{ f.t }}</dd>
        </div>
    </dl>
</template>

<style scoped>
.dkt {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 0 28px;
    margin: 0;
    padding: 26px 0 64px;
    border-top: 1px solid rgba(255, 255, 255, 0.16);
}
.dkt > div {
    display: flex;
    align-items: baseline;
    gap: 16px;
}
.dkt dt {
    font: 650 50px/1 var(--fp);
    font-stretch: 88%;
    letter-spacing: -0.02em;
    color: #fff;
}
.dkt dd {
    margin: 0;
    max-width: 24ch;
    font: 400 15px/1.45 var(--f);
    color: #bcc4e2;
}
@media (max-width: 1099px) {
    .dkt {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        row-gap: 26px;
    }
}
@media (max-width: 699px) {
    .dkt {
        gap: 24px 18px;
        padding: 26px 0 52px;
    }
    .dkt > div {
        display: block;
    }
    .dkt dt {
        font-size: 38px;
    }
    .dkt dd {
        margin-top: 6px;
        font-size: 14px;
    }
}
</style>
