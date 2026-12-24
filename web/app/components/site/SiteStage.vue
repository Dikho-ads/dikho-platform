<script setup lang="ts">
// The big picture at the top of a business website: the owner's photos, or a scene drawn for the kind of business.
// Each template gives it its own frame (class and size); `max` is how many photos that frame can hold.
import type { SiteStageView } from '~/utils/site-show';

const props = withDefaults(defineProps<{ view: SiteStageView; name: string; max?: number }>(), { max: 3 });
const photos = computed(() => (props.view.mode === 'photo' ? props.view.photos.slice(0, props.max < 3 || props.view.photos.length < 3 ? 1 : 3) : []));
</script>

<template>
    <div v-if="view.mode === 'scene'" class="ss ss--scene">
        <img :src="view.url" alt="" width="720" height="560" fetchpriority="high" />
        <slot />
    </div>
    <div v-else class="ss ss--photo" :class="`ss--n${photos.length}`">
        <img v-for="(p, i) in photos" :key="p.url" :src="p.url" :alt="p.caption || name" :fetchpriority="i ? undefined : 'high'" />
        <slot />
    </div>
</template>

<!-- Not scoped: templates style the frame. Two or three classes, to stand above their own img rules. -->
<style>
.ss {
    position: relative;
    overflow: hidden;
    min-width: 0;
}
.ss.ss--scene {
    display: grid;
    grid-template: minmax(0, 1fr) / minmax(0, 1fr);
    place-items: center;
}
.ss.ss--scene > img {
    display: block;
    width: 100%;
    height: 100%;
    object-fit: contain;
}
.ss.ss--photo {
    display: grid;
    gap: 8px;
}
.ss.ss--photo > img {
    display: block;
    width: 100%;
    height: 100%;
    min-height: 0;
    object-fit: cover;
}
.ss.ss--n3 {
    grid-template: 2fr 1fr / 1fr 1fr;
}
.ss.ss--n3 > img:first-child {
    grid-column: 1 / -1;
}
</style>
