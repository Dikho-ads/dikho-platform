<script setup lang="ts">
// Reviews. `look`: quote (one large, two beside it) or cards. Clinics and advocates never get here: SiteRules leaves
// reviews out for them.
import { stars } from '~/utils/site';

const props = defineProps<{ look?: 'quote' | 'cards'; tone?: 'soft' | 'night' }>();
const { s, t } = useSitePage();
</script>

<template>
    <section v-if="s.reviews.length" id="reviews" class="sx-sec sxr" :class="[props.tone && `sx-${props.tone}`, props.look ?? 'cards', `n${Math.min(3, s.reviews.length)}`]">
        <div class="sx-in">
            <div class="sx-head">
                <h2 class="sx-h2">{{ t('reviewsTitle') }}</h2>
                <p v-if="s.rating"><b>{{ s.rating.value }}</b> {{ t('ratingBy', { count: s.rating.count, source: s.rating.source }) }}<template v-if="s.google_review_url"><br /><a class="sx-link" :href="s.google_review_url" target="_blank" rel="noopener">{{ t('writeReview') }}</a></template></p>
            </div>
            <div class="sxr__set sx-rail">
                <figure v-for="(r, i) in s.reviews.slice(0, 6)" :key="i">
                    <span class="sxr__stars" role="img" :aria-label="`${r.rating}/5`"><svg v-for="(on, k) in stars(r.rating)" :key="k" width="17" height="17" viewBox="0 0 24 24" :class="{ on }" aria-hidden="true"><path fill="currentColor" d="M12 2.600l2.900 5.900 6.500.9-4.700 4.600 1.100 6.500L12 17.400l-5.800 3.100 1.100-6.500L2.600 9.400l6.500-.9z" /></svg></span>
                    <blockquote>{{ r.text }}</blockquote>
                    <figcaption><b>{{ r.name }}</b><span>{{ r.when }}</span></figcaption>
                </figure>
            </div>
        </div>
    </section>
</template>

<style>
.sxr .sx-head b {
    font-size: 22px;
    font-weight: 700;
    color: var(--ink);
}
.sxr__set {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: clamp(20px, 2.4vw, 36px);
}
.sxr.n1 .sxr__set {
    grid-template-columns: minmax(0, 1fr);
}
.sxr.n2 .sxr__set {
    grid-template-columns: repeat(2, minmax(0, 1fr));
}
.sxr figure {
    display: flex;
    flex-direction: column;
    gap: 14px;
    padding: 28px 0 0;
    border-top: 1px solid color-mix(in srgb, var(--ink) 55%, transparent);
}
.sxr__stars {
    display: flex;
    gap: 2px;
    color: var(--line);
}
.sxr__stars .on {
    color: var(--ink);
}
.sxr blockquote {
    font-size: 18px;
    line-height: 1.55;
    color: var(--ink);
    text-wrap: pretty;
}
.sxr figcaption {
    display: flex;
    flex-wrap: wrap;
    gap: 2px 12px;
    margin-top: auto;
    font-size: 15px;
    color: var(--muted);
}
.sxr figcaption b {
    font-weight: 600;
    color: var(--ink);
}
@media (min-width: 900px) {
    .sxr.quote:not(.n1) .sxr__set {
        grid-template-columns: minmax(0, 1.7fr) minmax(0, 1fr);
        grid-template-rows: auto auto;
        column-gap: clamp(36px, 6vw, 96px);
    }
    .sxr.quote figure:first-child {
        grid-row: 1 / 3;
        justify-content: flex-start;
    }
    .sxr.quote figure:first-child blockquote {
        font-family: var(--head);
        font-size: clamp(26px, 2.9vw, 42px);
        line-height: 1.28;
    }
    .sxr.quote figure:first-child figcaption {
        margin-top: 10px;
    }
    .sxr.quote figure:nth-child(n + 4) {
        display: none;
    }
}
</style>
