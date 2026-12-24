<script setup lang="ts">
// How it works, in order.
const props = defineProps<{ tone?: 'soft' | 'night' }>();
const { s, t } = useSitePage();
</script>

<template>
    <section v-if="s.steps.length" class="sx-sec sxn" :class="props.tone && `sx-${props.tone}`">
        <div class="sx-in">
            <h2 class="sx-h2">{{ t('stepsTitle') }}</h2>
            <ol :style="{ '--n': Math.min(4, s.steps.length) }">
                <li v-for="(x, i) in s.steps" :key="x.title"><span>{{ i + 1 }}</span><h3>{{ x.title }}</h3><p>{{ x.text }}</p></li>
            </ol>
        </div>
    </section>
</template>

<style>
.sxn ol {
    display: grid;
    grid-template-columns: repeat(var(--n), minmax(0, 1fr));
    gap: 32px clamp(24px, 3vw, 48px);
    margin-top: clamp(28px, 3.2vw, 46px);
}
.sxn span {
    display: block;
    margin-bottom: 14px;
    font: var(--hw) 40px/1 var(--head);
    color: var(--acc-ink);
}
.sxn h3 {
    font-size: 20px;
}
.sxn p {
    margin-top: 6px;
    font-size: 16px;
    line-height: 1.55;
    color: var(--muted);
}
@media (max-width: 899px) {
    .sxn ol {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}
@media (max-width: 559px) {
    .sxn ol {
        grid-template-columns: minmax(0, 1fr);
        gap: 20px;
    }
    .sxn li {
        display: grid;
        grid-template-columns: 44px minmax(0, 1fr);
    }
    .sxn span {
        grid-row: 1 / 3;
        margin: 0;
        font-size: 30px;
    }
}
</style>
