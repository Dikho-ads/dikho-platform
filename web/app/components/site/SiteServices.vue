<script setup lang="ts">
// Services. `look`: rows (a photo that stays beside the list), cards (a photo of each), index (large names in two columns)
// or prices (a price list). Cards show only when every service has a photo; otherwise the index does.
import type { SitePhotoView } from '~/utils/site-photos';

const props = withDefaults(defineProps<{ look?: 'rows' | 'cards' | 'index' | 'prices'; tone?: 'soft' | 'night'; photo?: number | SitePhotoView }>(), { look: 'rows' });
const { s, t, show, main, tap, pic: photoOf } = useSitePage();
const rows = computed(() => {
    const pics = s.value.services.map((_, i) => show.value.services[i] ?? null);
    // a few still without one take the page's other sample photos
    if (props.look === 'cards' && show.value.standIn && pics.filter(Boolean).length >= Math.max(2, pics.length * 0.6)) {
        const used = new Set(pics.map((p) => p?.src));
        const spare = show.value.photos.slice(1).filter((p) => !used.has(p.src));
        pics.forEach((p, i) => (pics[i] = p ?? spare.shift() ?? null));
    }
    return s.value.services.map((x, i) => ({ ...x, pic: pics[i] ?? null }));
});
const shape = computed(() => (props.look === 'cards' && !(rows.value.length > 1 && rows.value.every((r) => r.pic)) ? 'index' : props.look));
const side = computed(() => (shape.value === 'rows' || shape.value === 'prices' ? photoOf(props.photo) : null));
</script>

<template>
    <section v-if="rows.length" id="services" class="sx-sec sxv" :class="[props.tone && `sx-${props.tone}`, shape, { bare: !side }]">
        <div class="sx-in">
            <div class="sx-head">
                <h2 class="sx-h2">{{ t('servicesTitle') }}</h2>
                <p>{{ t('servicesNote') }}</p>
            </div>
            <ul v-if="shape === 'cards'" class="sxv__cards sx-rail" :style="{ '--n': rows.length % 3 === 0 || rows.length > 4 ? 3 : Math.min(4, rows.length) }">
                <li v-for="r in rows" :key="r.name">
                    <span class="sxv__pic"><SitePhoto :photo="r.pic" sizes="(max-width: 719px) 78vw, 33vw" /></span>
                    <h3>{{ r.name }}</h3>
                    <p v-if="r.detail">{{ r.detail }}</p>
                    <b v-if="r.price">{{ r.price }}</b>
                </li>
            </ul>
            <div v-else class="sxv__body">
                <div v-if="side" class="sxv__side"><SitePhoto :photo="side" sizes="(max-width: 899px) 100vw, 42vw" /></div>
                <ul class="sxv__list">
                    <li v-for="r in rows" :key="r.name">
                        <h3>{{ r.name }}</h3>
                        <b v-if="r.price">{{ r.price }}</b>
                        <p v-if="r.detail">{{ r.detail }}</p>
                    </li>
                    <li class="sxv__ask"><a class="sx-link" :href="main.href" @click="tap(main.kind)">{{ main.text }}<SiteIcon name="arrow" :size="18" /></a></li>
                </ul>
            </div>
        </div>
    </section>
</template>

<style>
.sxv h3 {
    font-size: clamp(19px, 1.6vw, 23px);
}
.sxv p {
    color: var(--muted);
}
.sxv b {
    font-weight: 600;
    color: var(--ink);
}
.sxv__body {
    display: grid;
    grid-template-columns: minmax(0, 5fr) minmax(0, 6fr);
    gap: clamp(32px, 6vw, 96px);
    align-items: start;
}
.sxv.bare .sxv__body {
    grid-template-columns: minmax(0, 1fr);
}
.sxv__side {
    position: sticky;
    top: 108px;
    aspect-ratio: 5 / 5.6;
}
.sxv__list li {
    display: grid;
    grid-template-columns: minmax(0, 1fr) auto;
    gap: 5px 24px;
    padding-block: 21px;
    border-top: 1px solid var(--line);
}
.sxv__list li:nth-last-child(2) {
    border-bottom: 1px solid var(--line);
}
.sxv__list p {
    grid-column: 1;
    max-width: 52ch;
    font-size: 16px;
    line-height: 1.5;
}
.sxv__list .sxv__ask {
    border: 0;
    padding-top: 26px;
}
.sxv__cards {
    display: grid;
    grid-template-columns: repeat(var(--n), minmax(0, 1fr));
    gap: clamp(34px, 3.6vw, 52px) clamp(18px, 2.2vw, 32px);
}
.sxv__pic {
    display: block;
    aspect-ratio: 4 / 3;
    margin-bottom: 18px;
}
.sxv__cards p {
    margin-top: 6px;
    font-size: 16px;
    line-height: 1.55;
}
.sxv__cards b {
    display: block;
    margin-top: 8px;
}
.sxv.index .sxv__list {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    column-gap: clamp(32px, 6vw, 96px);
}
.sxv.index .sxv__body {
    grid-template-columns: minmax(0, 1fr);
}
.sxv.index h3 {
    font-size: clamp(21px, 2vw, 28px);
}
.sxv.index .sxv__list li:nth-last-child(2) {
    border-bottom: 0;
}
.sxv.index .sxv__ask {
    grid-column: 1 / -1;
}
@media (max-width: 899px) {
    .sxv__body {
        grid-template-columns: minmax(0, 1fr);
    }
    .sxv__side {
        position: static;
        aspect-ratio: 3 / 2;
    }
}
@media (max-width: 599px) {
    .sxv__side {
        display: none;
    }
}
@media (max-width: 719px) {
    .sxv.index .sxv__list {
        grid-template-columns: minmax(0, 1fr);
    }
}
</style>
