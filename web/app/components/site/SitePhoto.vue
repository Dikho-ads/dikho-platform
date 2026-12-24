<script setup lang="ts">
// A photo on a business website: the owner's own, or a licensed stand-in (site-photos.ts). Stand-ins are decoration, so they
// have no alt text and never claim to show this business.
import type { SitePhotoView } from '~/utils/site-photos';

const props = defineProps<{ photo: SitePhotoView | null | undefined; sizes?: string; eager?: boolean }>();
</script>

<template>
    <img
        v-if="props.photo"
        class="sx-ph"
        :src="props.photo.src"
        :srcset="props.photo.srcset"
        :sizes="props.photo.srcset ? (props.sizes ?? '100vw') : undefined"
        :alt="props.photo.alt"
        :style="props.photo.focus ? { objectPosition: props.photo.focus } : undefined"
        :loading="props.eager ? 'eager' : 'lazy'"
        :fetchpriority="props.eager ? 'high' : undefined"
        decoding="async"
    />
</template>
