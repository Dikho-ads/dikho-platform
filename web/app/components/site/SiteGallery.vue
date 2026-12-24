<script setup lang="ts">
// The owner's own photos: one large, the rest around it. Never stand-ins, since it says "our photos".
const props = defineProps<{ tone?: 'soft' | 'night' }>();
const { s, t } = useSitePage();
const shots = computed(() => s.value.gallery.slice(0, 7));
</script>

<template>
    <section v-if="s.gallery.length >= 3" id="photos" class="sx-sec sxp" :class="props.tone && `sx-${props.tone}`">
        <div class="sx-in">
            <div class="sx-head"><h2 class="sx-h2">{{ t('photosTitle') }}</h2></div>
            <div class="sxp__set sx-rail" :class="`n${shots.length}`">
                <figure v-for="g in shots" :key="g.url"><img class="sx-ph" :src="g.url" :alt="g.caption || s.name" loading="lazy" decoding="async" /><figcaption v-if="g.caption">{{ g.caption }}</figcaption></figure>
            </div>
        </div>
    </section>
</template>

<style>
.sxp__set {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    grid-auto-rows: clamp(150px, 19vw, 270px);
    gap: clamp(8px, 1vw, 16px);
}
.sxp figure {
    position: relative;
}
.sxp figure:first-child {
    grid-column: span 2;
    grid-row: span 2;
}
.sxp .n3 figure:not(:first-child),
.sxp .n4 figure:nth-child(2),
.sxp .n6 figure:last-child {
    grid-column: span 2;
}
.sxp .n6 figure:last-child,
.sxp .n7 figure:last-child {
    grid-column: span 2;
}
.sxp .n6 figure:nth-child(5) {
    grid-column: 3 / 4;
}
.sxp .n6 {
    grid-template-columns: repeat(4, minmax(0, 1fr));
}
.sxp figcaption {
    position: absolute;
    inset: auto 0 0;
    padding: 34px 16px 12px;
    border-radius: 0 0 var(--r) var(--r);
    background: linear-gradient(transparent, rgb(0 0 0 / 0.62));
    color: #fff;
    font-size: 14.5px;
    line-height: 1.35;
}
@media (max-width: 719px) {
    .sxp figure {
        height: 300px;
    }
}
</style>
