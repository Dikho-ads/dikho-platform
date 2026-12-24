<script setup lang="ts">
// A section the owner wrote: a title, words, and maybe a photo and a button. `look`: split (photo right), flip (photo left)
// or center (words in the middle, the photo wide under them).
import type { SectionChange } from '~/utils/site-sections';

const props = defineProps<{ section: SectionChange; look?: 'split' | 'flip' | 'center'; tone?: 'soft' | 'night' }>();
const { s, main, tap } = useSitePage();
const paragraphs = computed(() => (props.section.text ?? '').split(/\n+/).map((x) => x.trim()).filter(Boolean));
const pic = computed(() => (props.section.photo ? { src: props.section.photo, srcset: undefined, alt: props.section.title || s.value.name, own: true } : null));
const link = computed(() => {
    const to = props.section.link || 'main';
    if (!props.section.button) return null;
    if (to === 'main') return { href: main.value.href, kind: main.value.kind, out: false };
    return /^https?:\/\//.test(to) ? { href: to, kind: null, out: true } : { href: `#${to}`, kind: null, out: false };
});
</script>

<template>
    <section v-if="section.title || paragraphs.length || pic" :id="section.key" class="sx-sec sxz" :class="[look ?? 'split', tone && `sx-${tone}`, { bare: !pic }]">
        <div class="sx-in">
            <div class="sxz__txt">
                <h2 v-if="section.title" class="sx-h2">{{ section.title }}</h2>
                <p v-for="(p, i) in paragraphs" :key="i">{{ p }}</p>
                <a v-if="link" class="sx-btn" :href="link.href" :target="link.out ? '_blank' : undefined" :rel="link.out ? 'noopener' : undefined" @click="tap(link.kind)">{{ section.button }}</a>
            </div>
            <div v-if="pic" class="sxz__pic"><SitePhoto :photo="pic" /></div>
        </div>
    </section>
</template>

<style>
.sxz .sx-in {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1.05fr);
    align-items: center;
    gap: clamp(32px, 6vw, 96px);
}
.sxz.flip .sxz__pic {
    order: -1;
}
.sxz__txt p {
    max-width: 60ch;
    margin-top: 18px;
}
.sxz__txt .sx-btn {
    margin-top: 28px;
}
.sxz__pic {
    aspect-ratio: 5 / 4;
}
.sxz.center .sx-in,
.sxz.bare .sx-in {
    grid-template-columns: minmax(0, 1fr);
}
.sxz.center .sxz__txt {
    justify-self: center;
    text-align: center;
}
.sxz.center .sxz__txt p {
    margin-inline: auto;
}
.sxz.center .sxz__pic {
    aspect-ratio: 21 / 9;
}
@media (max-width: 899px) {
    .sxz .sx-in {
        grid-template-columns: minmax(0, 1fr);
    }
    .sxz.flip .sxz__pic {
        order: 0;
    }
    .sxz.center .sxz__pic {
        aspect-ratio: 5 / 4;
    }
}
</style>
