<script setup lang="ts">
// About the business. `look`: statement (the words large, alone) or split (beside a photo). Years and brands sit under it.
import type { SitePhotoView } from '~/utils/site-photos';

const props = defineProps<{ look?: 'statement' | 'split'; photo?: number | SitePhotoView; tone?: 'soft' | 'night' }>();
const { s, t, pic: photoOf } = useSitePage();
/** The title is for screen readers unless the owner wrote one. */
const titled = computed(() => s.value.custom?.sections?.some((x) => x.key === 'about' && x.title));
/** The first sentence is the statement; the rest reads as text. */
const parts = computed(() => {
    const text = s.value.about?.trim() ?? '';
    const cut = text.search(/[.!?।](\s|$)/);
    return cut > 0 && cut < 190 ? [text.slice(0, cut + 1), text.slice(cut + 1).trim()] : [text, ''];
});
const pic = computed(() => photoOf(props.photo ?? 1));
</script>

<template>
    <section v-if="s.about" id="about" class="sx-sec sxa" :class="[props.look ?? 'statement', props.tone && `sx-${props.tone}`]">
        <div class="sx-in">
            <div class="sxa__txt">
                <h2 :class="titled ? 'sx-h2' : 'sx-vh'">{{ t('aboutTitle') }}</h2>
                <p class="sxa__say">{{ parts[0] }}</p>
                <p v-if="parts[1]">{{ parts[1] }}</p>
                <p v-if="s.since_year" class="sxa__since">{{ t('sinceLine', { year: s.since_year }) }}</p>
                <p v-if="s.brands.length" class="sxa__brands"><span>{{ t('brandsTitle') }}</span>{{ s.brands.join(', ') }}</p>
            </div>
            <div v-if="props.look === 'split' && pic" class="sxa__pic"><SitePhoto :photo="pic" sizes="(max-width: 899px) 100vw, 50vw" /></div>
        </div>
    </section>
</template>

<style>
.sxa__txt {
    display: grid;
    gap: 20px;
}
.sxa__say {
    font-family: var(--head);
    font-size: clamp(24px, 2.7vw, 38px);
    font-weight: var(--say-weight, 500);
    line-height: 1.3;
    letter-spacing: -0.008em;
    color: var(--ink);
    text-wrap: pretty;
}
.sxa__since {
    color: var(--muted);
}
.sxa__brands {
    padding-top: 18px;
    border-top: 1px solid var(--line);
    font-weight: 600;
    color: var(--ink);
}
.sxa__brands span {
    display: block;
    font-weight: 400;
    color: var(--muted);
}
.sxa.statement .sxa__txt {
    max-width: 920px;
}
.sxa.statement .sxa__txt > p:not(.sxa__say) {
    max-width: 66ch;
}
.sxa.split .sx-in {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1.05fr);
    align-items: center;
    gap: clamp(32px, 6vw, 96px);
}
.sxa.split .sxa__say {
    font-size: clamp(23px, 2.2vw, 31px);
}
.sxa__pic {
    aspect-ratio: 6 / 5;
}
@media (max-width: 899px) {
    .sxa.split .sx-in {
        grid-template-columns: minmax(0, 1fr);
    }
}
</style>
