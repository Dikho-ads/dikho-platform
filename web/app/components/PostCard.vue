<script setup lang="ts">
// A ContentItem drawn as a clean post tile: the words on the shop's colour, shop name footer.
// Never shows a placeholder photo: a real photo (item.photo_url) or the finished design
// (item.design.url, when `image` is set) is used if there is one; otherwise a clean tile.
// Used by Home, Create, Posts and the Editor. Spans only, so it can sit inside a button.
// <PostCard :item="item" style="font-size: 9.4px" />  ·  <PostCard :item="item" image />
const props = withDefaults(
    defineProps<{
        item: any;
        tag?: string;
        ratio?: string | null;
        photo?: 'top' | 'bottom' | 'none' | null;
        sub?: boolean;
        termsAs?: 'terms' | 'pr';
        foot?: string | null;
        footWa?: boolean;
        short?: boolean;
        /** Show the finished design image instead of the drawn tile when it is ready. */
        image?: boolean;
    }>(),
    { tag: 'div', ratio: null, photo: null, sub: false, termsAs: 'terms', foot: null, footWa: false, short: false, image: false },
);

const auth = useAuth();
const shop = computed(() => auth.shop);

const RATIO_CLASS: Record<string, string> = { '4:5': 'r45', '9:16': 'r916', '1:1': 'r11' };
const RATIO_STYLE: Record<string, string> = { '4:3': '4 / 3', A5: '148 / 210', '16:9': '16 / 9' };
const THEME_CLASS: Record<string, string> = { brand: '', light: 'w', dark: 'k', festive: 'y' };

const r = computed(() => props.ratio || props.item?.ratio || '4:5');
const cls = computed(() => ['pst', 'pc', RATIO_CLASS[r.value] || '', THEME_CLASS[props.item?.theme] ?? ''].filter(Boolean).join(' '));
const aspect = computed(() => (RATIO_STYLE[r.value] ? { aspectRatio: RATIO_STYLE[r.value] } : {}));

// The finished design, when asked for and ready.
const imgFailed = ref(false);
const designUrl = computed(() => (props.image && props.item?.design?.status === 'ready' && props.item?.design?.url && !imgFailed.value ? props.item.design.url : null));
watch(() => props.item?.design?.url, () => (imgFailed.value = false));

// A real photo only; no photo means a clean tile with the words centred.
const photoFailed = ref(false);
const photoUrl = computed(() => (props.item?.photo_url && !photoFailed.value ? props.item.photo_url : null));
const where = computed(() => {
    if (!photoUrl.value) return 'none';
    return props.photo || (props.item?.angle === 'trust' || r.value === '9:16' ? 'top' : 'bottom');
});
const lang = computed(() => props.item?.language || 'en');
const footText = computed(() => {
    if (props.foot != null) return props.foot;
    const s = shop.value;
    if (props.item?.angle === 'trust' && s?.rating) return `★ ${s.rating}` + (s.reviews_count ? ` · ${num(s.reviews_count)}` : '');
    if (props.item?.angle === 'local' && s?.area) return s.area;
    return s?.whatsapp ? 'WhatsApp' : '';
});
</script>

<template>
    <component :is="tag" v-if="designUrl" class="pst pc pc-img" :class="RATIO_CLASS[r] || ''" :style="aspect">
        <slot name="over" />
        <img :src="designUrl" :alt="item?.hook || ''" loading="lazy" @error="imgFailed = true" />
    </component>
    <component :is="tag" v-else :class="cls" :style="aspect">
        <slot name="over" />
        <span v-if="where === 'top'" class="pc-photo"><img :src="photoUrl!" alt="" loading="lazy" @error="photoFailed = true" /></span>
        <span class="pad" :class="where === 'none' ? 'pc-centre' : where === 'bottom' ? 'pc-end' : ''">
            <span v-if="where === 'none'" class="pc-mark" aria-hidden="true"></span>
            <slot name="before" />
            <span class="hk" :lang="lang">{{ item?.hook }}</span>
            <span v-if="sub && item?.subline && !short" class="sub" :lang="lang">{{ item.subline }}</span>
            <span v-if="item?.terms" :class="termsAs" :lang="lang">{{ item.terms }}</span>
            <slot name="after" />
        </span>
        <span v-if="where === 'bottom'" class="pc-photo" style="flex: 0 0 26%"><img :src="photoUrl!" alt="" loading="lazy" @error="photoFailed = true" /></span>
        <span class="ft"><b>{{ short ? shop?.short_name || shop?.name : shop?.name }}</b><span v-if="footText" :class="footWa ? 'wa' : ''">{{ footText }}</span></span>
    </component>
</template>

<style scoped>
.pc {
    border-radius: 0.9em;
    isolation: isolate;
}
.pc::before {
    /* A soft light in the corner so a words-only tile still looks finished. */
    content: '';
    position: absolute;
    z-index: -1;
    width: 120%;
    aspect-ratio: 1;
    right: -55%;
    top: -45%;
    border-radius: 50%;
    background: radial-gradient(closest-side, rgba(255, 255, 255, 0.16), rgba(255, 255, 255, 0));
    pointer-events: none;
}
.pc.y::before,
.pc.w::before {
    background: radial-gradient(closest-side, rgba(29, 58, 138, 0.1), rgba(29, 58, 138, 0));
}
.pc-img {
    background: var(--sunk, #f1f5f9);
}
.pc-img::before {
    display: none;
}
.pc-img img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.pc-photo {
    flex: 1;
    min-height: 0;
    display: block;
    overflow: hidden;
}
.pc-photo img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.pc-centre {
    flex: 1;
    justify-content: center;
}
.pc-end {
    flex: 1;
    justify-content: flex-end;
}
.pc-mark {
    width: 2.2em;
    height: 0.32em;
    border-radius: 99em;
    background: var(--shop-2);
    margin-bottom: 0.2em;
}
.pst .ft b {
    min-width: 0;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.pst .ft > span {
    flex-shrink: 0;
}
.pst .hk {
    overflow-wrap: anywhere;
}
</style>
