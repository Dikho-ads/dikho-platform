<script setup lang="ts">
// The business's good points, as plain columns. With `photo` they stand beside a picture.
import type { SitePhotoView } from '~/utils/site-photos';

const props = defineProps<{ photo?: number | SitePhotoView; tone?: 'soft' | 'night' }>();
const { s, t, pic: photoOf } = useSitePage();
const pic = computed(() => photoOf(props.photo));
</script>

<template>
    <section v-if="s.highlights.length" class="sx-sec sxw" :class="[props.tone && `sx-${props.tone}`, { pic }]">
        <div class="sx-in">
            <div v-if="pic" class="sxw__pic"><SitePhoto :photo="pic" sizes="(max-width: 899px) 100vw, 46vw" /></div>
            <div>
                <h2 class="sx-h2">{{ t('whyTitle') }}</h2>
                <ul :style="{ '--n': s.highlights.length === 4 && !pic ? 4 : Math.min(3, s.highlights.length) }">
                    <li v-for="h in s.highlights" :key="h.title"><h3>{{ h.title }}</h3><p>{{ h.text }}</p></li>
                </ul>
            </div>
        </div>
    </section>
</template>

<style>
.sxw ul {
    display: grid;
    grid-template-columns: repeat(var(--n), minmax(0, 1fr));
    gap: 30px clamp(24px, 3vw, 48px);
    margin-top: clamp(28px, 3.2vw, 46px);
}
.sxw li {
    padding-top: 18px;
    border-top: 1px solid color-mix(in srgb, var(--ink) 55%, transparent);
}
.sxw h3 {
    font-size: 20px;
}
.sxw p {
    margin-top: 7px;
    font-size: 16px;
    line-height: 1.55;
    color: var(--muted);
}
.sxw.pic .sx-in {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
    align-items: center;
    gap: clamp(32px, 6vw, 96px);
}
.sxw.pic ul {
    grid-template-columns: repeat(2, minmax(0, 1fr));
}
.sxw__pic {
    aspect-ratio: 1.08;
}
@media (max-width: 899px) {
    .sxw.pic .sx-in {
        grid-template-columns: minmax(0, 1fr);
    }
    .sxw ul,
    .sxw.pic ul {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .sxw__pic {
        aspect-ratio: 3 / 2;
    }
}
@media (max-width: 559px) {
    .sxw ul,
    .sxw.pic ul {
        grid-template-columns: minmax(0, 1fr);
        gap: 22px;
    }
}
</style>
