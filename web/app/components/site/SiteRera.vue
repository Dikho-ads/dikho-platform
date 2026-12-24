<script setup lang="ts">
// A builder's or agent's RERA registrations: number, the project's page with its QR code, and the authority's website.
const props = defineProps<{ tone?: 'soft' | 'night' }>();
const { s, t } = useSitePage();
const host = (url: string) => url.replace(/^https?:\/\//, '').replace(/\/.*$/, '');
</script>

<template>
    <section v-if="s.legal.rera.length" id="rera" class="sx-sec sxh" :class="props.tone && `sx-${props.tone}`">
        <div class="sx-in">
            <div class="sx-head">
                <h2 class="sx-h2">{{ t('reraTitle') }}</h2>
                <p v-if="s.legal.rera_site">{{ t('reraNote') }} <a class="sx-link" :href="s.legal.rera_site" target="_blank" rel="noopener">{{ host(s.legal.rera_site) }}</a></p>
            </div>
            <ul>
                <li v-for="r in s.legal.rera" :key="r.number">
                    <img v-if="r.url" :src="`/qr?size=240&text=${encodeURIComponent(r.url)}`" :alt="t('reraQr', { name: r.name || r.number })" width="112" height="112" loading="lazy" />
                    <div>
                        <p v-if="r.name">{{ r.name }}</p>
                        <b>{{ r.number }}</b>
                        <a v-if="r.url" class="sx-link" :href="r.url" target="_blank" rel="noopener">{{ t('reraSee') }}</a>
                    </div>
                </li>
            </ul>
        </div>
    </section>
</template>

<style>
.sxh ul {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(min(100%, 370px), 1fr));
    gap: 18px;
}
.sxh li {
    display: flex;
    align-items: center;
    gap: 22px;
    padding: 20px;
    border-radius: var(--r);
    background: var(--paper);
}
.sxh li > div {
    display: grid;
    justify-items: start;
    gap: 4px;
    min-width: 0;
}
.sxh b {
    font-size: 21px;
    font-weight: 700;
    line-height: 1.3;
    color: var(--ink);
    overflow-wrap: anywhere;
}
</style>
