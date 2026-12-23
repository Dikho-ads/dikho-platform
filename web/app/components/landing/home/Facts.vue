<script setup lang="ts">
// Plain facts about Dikho. No customer counts: these are things anyone can check.
const { t } = useI18n();
const facts = computed(() => [
    { n: '79', t: t('public.home.facts.kinds') },
    { n: '3', t: t('public.home.facts.langs') },
    { n: '₹0', t: t('public.home.facts.free') },
    { n: '1', t: t('public.home.facts.one') },
]);
</script>

<template>
    <section class="dkt" :aria-label="t('public.home.facts.label')">
        <dl class="dk-in dkt__facts">
            <div v-for="f in facts" :key="f.n">
                <dt>{{ f.n }}</dt>
                <dd>{{ f.t }}</dd>
            </div>
        </dl>
    </section>
</template>

<style scoped>
.dkt {
    background: var(--night);
    color: var(--n-text);
}
.dkt__facts {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    margin: 0 auto;
    padding-bottom: 72px;
}
.dkt__facts > div {
    padding: 34px 28px 0 0;
    border-top: 1px solid var(--n-line);
}
.dkt dt {
    font: 650 52px/1 var(--fp);
    font-stretch: 88%;
    letter-spacing: -0.02em;
    color: #fff;
}
.dkt dd {
    margin: 12px 0 0;
    max-width: 25ch;
    font: 400 15px/1.5 var(--f);
    color: var(--n-mute);
}
@media (max-width: 899px) {
    .dkt__facts {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        row-gap: 32px;
        padding-bottom: 56px;
    }
    .dkt__facts > div {
        padding-top: 24px;
    }
}
@media (max-width: 699px) {
    .dkt dt {
        font-size: 42px;
    }
    .dkt dd {
        font-size: 14px;
    }
}
</style>
