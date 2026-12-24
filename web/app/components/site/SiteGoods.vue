<script setup lang="ts">
// Products. `look`: menu (names and prices in columns, the way a restaurant prints it, with a few photos on top) or grid
// (a photo of each). With few photos a grid would be full of holes, so it becomes a list.
import type { PublicSite } from '~/utils/site';

const props = withDefaults(defineProps<{ look?: 'menu' | 'grid'; tone?: 'soft' | 'night'; cols?: 3 | 4; ratio?: string }>(), { cols: 4, ratio: '1' });
const { s, t, show, main, tap } = useSitePage();
type Product = PublicSite['products'][number];
const rows = computed(() => s.value.products.map((p, i) => ({ p, pic: show.value.products[i] ?? null })));
const pictured = computed(() => rows.value.filter((r) => r.pic).length);
/** a printed menu needs a few dishes; a short one shows better as pictures */
const menu = computed(() => props.look === 'menu' && rows.value.length > 6);
const grid = computed(() => !menu.value && pictured.value >= Math.max(2, rows.value.length * 0.6));
const feature = computed(() => (menu.value ? rows.value.filter((r) => r.pic).slice(0, 4) : []));
const groups = computed(() => {
    const by = new Map<string, typeof rows.value>();
    for (const r of rows.value) by.set(r.p.category?.trim() || '', [...(by.get(r.p.category?.trim() || '') ?? []), r]);
    return [...by].map(([title, items]) => ({ title, items }));
});
/** Sample photos of other makes stand in for products; customers are told so. */
const sample = computed(() => (grid.value ? rows.value : feature.value).some((r) => r.pic && !r.pic.own));
const LABELS = ['net_quantity', 'unit_price', 'maker', 'origin', 'best_before'] as const;
const label = (p: Product) => LABELS.flatMap((k) => (p.label?.[k] ? [{ k, v: p.label[k]! }] : []));
/** MRP is what the law calls the price of a packed product: the printed one, or the only price there is. */
const packed = (p: Product) => p.label || p.mrp;
</script>

<template>
    <section v-if="rows.length" id="products" class="sx-sec sxg" :class="props.tone && `sx-${props.tone}`">
        <div class="sx-in">
            <div class="sx-head">
                <h2 class="sx-h2">{{ t('productsTitle') }}</h2>
                <p>{{ t('productsNote') }}</p>
            </div>

            <ul v-if="feature.length > 1" class="sxg__top sx-rail" :style="{ '--n': feature.length }">
                <li v-for="r in feature" :key="r.p.id">
                    <span class="sxg__pic"><SitePhoto :photo="r.pic" sizes="(max-width: 719px) 78vw, 25vw" /></span>
                    <b>{{ r.p.name }}</b><span v-if="r.p.price">{{ r.p.price }}</span>
                </li>
            </ul>

            <ul v-if="grid" class="sxg__grid" :style="{ '--n': Math.min(props.cols, Math.max(2, rows.length)), '--ratio': props.ratio }">
                <li v-for="r in rows" :key="r.p.id">
                    <span v-if="r.pic" class="sxg__pic"><SitePhoto :photo="r.pic" sizes="(max-width: 719px) 50vw, 25vw" /></span>
                    <h3 :class="{ sxg__plain: !r.pic }">{{ r.p.name }}</h3>
                    <p v-if="r.p.description">{{ r.p.description }}</p>
                    <p v-if="r.p.price" class="sxg__price"><b>{{ r.p.price }}</b> <s v-if="r.p.mrp">{{ r.p.mrp }}</s><small v-if="packed(r.p)">{{ t('allTaxes') }}</small></p>
                    <p v-if="r.p.offer" class="sxg__offer">{{ r.p.offer }}</p>
                    <dl v-if="label(r.p).length"><div v-for="x in label(r.p)" :key="x.k"><dt>{{ t(x.k) }}</dt><dd>{{ x.v }}</dd></div></dl>
                </li>
            </ul>

            <div v-else class="sxg__menu" :class="{ one: groups.length === 1 }">
                <div v-for="g in groups" :key="g.title" class="sxg__group">
                    <h3 v-if="g.title">{{ g.title }}</h3>
                    <ul>
                        <li v-for="r in g.items" :key="r.p.id">
                            <div class="sxg__row"><b>{{ r.p.name }}</b><i aria-hidden="true"></i><span v-if="r.p.price">{{ r.p.price }} <s v-if="r.p.mrp">{{ r.p.mrp }}</s></span></div>
                            <p v-if="r.p.description">{{ r.p.description }}</p>
                            <p v-if="r.p.offer" class="sxg__offer">{{ r.p.offer }}</p>
                            <dl v-if="label(r.p).length"><div v-for="x in label(r.p)" :key="x.k"><dt>{{ t(x.k) }}</dt><dd>{{ x.v }}</dd></div></dl>
                        </li>
                    </ul>
                </div>
            </div>
            <p v-if="s.legal?.fssai || sample" class="sxg__law">
                <span v-if="s.legal?.fssai">{{ t(s.legal.fssai.startsWith('2') ? 'fssaiReg' : 'fssaiLic') }} <b>{{ s.legal.fssai }}</b></span>
                <span v-if="sample">{{ t('samplePhotos') }}</span>
            </p>
            <p class="sxg__more"><a class="sx-btn line" :href="main.href" @click="tap(main.kind)"><SiteIcon v-if="main.kind === 'whatsapp'" name="whatsapp" />{{ main.text }}</a></p>
        </div>
    </section>
</template>

<style>
.sxg__law {
    display: flex;
    flex-wrap: wrap;
    gap: 4px 26px;
    margin-top: 30px;
    font-size: 14.5px;
    color: var(--muted);
}
.sxg__law b {
    font-weight: 600;
    color: var(--ink);
}
.sxg__pic {
    display: block;
    aspect-ratio: var(--ratio, 1);
    border-radius: var(--r);
    background: var(--soft);
    overflow: hidden;
}
.sx-sec.sx-soft .sxg__pic {
    background: color-mix(in srgb, var(--ink) 7%, var(--soft));
}
/* no photo yet: the name itself fills the tile */
.sxg__grid .sxg__plain {
    display: grid;
    place-items: center;
    aspect-ratio: var(--ratio, 1);
    margin: 0 0 12px;
    padding: 18px;
    border: 1px solid var(--line);
    border-radius: var(--r);
    font-family: var(--head);
    font-size: clamp(20px, 1.9vw, 27px);
    font-weight: var(--hw);
    text-align: center;
}
.sxg__pic .sx-ph {
    transition: transform 0.5s;
}
.sxg li:hover .sxg__pic .sx-ph {
    transform: scale(1.03);
}
.sxg__grid,
.sxg__top {
    display: grid;
    grid-template-columns: repeat(var(--n), minmax(0, 1fr));
    gap: clamp(30px, 3.4vw, 48px) clamp(14px, 1.9vw, 28px);
}
.sxg__grid h3 {
    margin-top: 14px;
    font-family: var(--body);
    font-size: 17px;
    font-weight: 600;
    text-transform: none;
}
.sxg__grid p {
    margin-top: 3px;
    font-size: 15px;
    line-height: 1.5;
    color: var(--muted);
}
.sxg__grid .sxg__price {
    font-size: 17px;
    color: var(--ink);
}
.sxg__price b {
    font-weight: 600;
}
.sxg s {
    color: var(--muted);
}
.sxg__price small {
    display: block;
    font-size: 13px;
    color: var(--muted);
}
.sxg .sxg__offer {
    font-weight: 600;
    color: var(--acc-ink);
}
.sxg dl {
    margin-top: 8px;
    font-size: 13.5px;
    line-height: 1.5;
}
.sxg dl div {
    display: flex;
    gap: 6px;
}
.sxg dt {
    flex: none;
    color: var(--muted);
}
.sxg__top {
    margin-bottom: clamp(40px, 5vw, 72px);
    --ratio: 4 / 5;
}
.sxg__top li {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    gap: 2px 12px;
    color: var(--ink);
}
.sxg__top .sxg__pic {
    flex: 0 0 100%;
    margin-bottom: 10px;
}
.sxg__menu {
    columns: 2;
    column-gap: clamp(40px, 7vw, 112px);
}
.sxg__group {
    break-inside: avoid;
    margin-bottom: 40px;
}
.sxg__menu.one .sxg__group {
    break-inside: auto;
    margin: 0;
}
.sxg__group h3 {
    margin-bottom: 8px;
    font-size: 24px;
}
.sxg__menu li {
    break-inside: avoid;
    padding-block: 14px;
}
.sxg__menu li p {
    max-width: 48ch;
    font-size: 15.5px;
    line-height: 1.5;
    color: var(--muted);
}
.sxg__row {
    display: flex;
    align-items: baseline;
    gap: 10px;
    font-size: 18px;
    line-height: 1.35;
    color: var(--ink);
}
.sxg__row b {
    font-weight: 600;
}
.sxg__row i {
    flex: 1;
    min-width: 18px;
    border-bottom: 1px solid var(--line);
}
.sxg__row span {
    white-space: nowrap;
}
.sxg__more {
    margin-top: clamp(30px, 3.4vw, 48px);
}
@media (max-width: 999px) {
    .sxg__grid {
        grid-template-columns: repeat(min(var(--n), 3), minmax(0, 1fr));
    }
}
@media (max-width: 719px) {
    .sxg__grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .sxg__menu {
        columns: 1;
    }
    .sxg__group {
        margin-bottom: 28px;
    }
}
</style>
