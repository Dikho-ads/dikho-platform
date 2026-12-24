<script setup lang="ts">
// One guide. The body arrives as safe HTML (the API turns markdown into HTML and strips raw HTML).
// Where a language has no text yet, the API falls back to English and says so in body_language.
type Guide = {
    slug: string;
    topic: string;
    language: string;
    title: string;
    summary: string | null;
    reading_minutes: number;
    published_at: string | null;
    body_html: string;
    body_language: string;
};
type GuideCard = Omit<Guide, 'body_html' | 'body_language'>;

const { t, locale } = useI18n();
const route = useRoute();
const api = useApi();
const slug = computed(() => String(route.params.slug));
const deva = computed(() => locale.value === 'hi' || locale.value === 'mr');

const { data, pending, error, refresh } = await useAsyncData<{ data: Guide } | null>(
    () => `blog:${slug.value}:${locale.value}`,
    () =>
        api<{ data: Guide }>(`blog/${encodeURIComponent(slug.value)}`).catch((e: ApiError) => {
            if (e.status === 404) return null;
            throw e;
        }),
);
const guide = computed(() => data.value?.data ?? null);
const missing = computed(() => !pending.value && !error.value && !guide.value);
if (import.meta.server && missing.value) {
    setResponseStatus(useRequestEvent()!, 404);
}

const { data: all } = useApiData<{ data: GuideCard[] }>(() => `blog:${locale.value}`, 'blog', { lazy: true });
const more = computed(() => (all.value?.data ?? []).filter((g) => g.slug !== slug.value).slice(0, 3));
const inEnglish = computed(() => !!guide.value && guide.value.body_language !== locale.value && locale.value !== 'en');

useHead(() => {
    const g = guide.value;
    if (!g) return { title: t('public.blog.notFound'), titleTemplate: 'Dikho · %s', meta: [{ name: 'robots', content: 'noindex' }] };
    return {
        title: g.title,
        titleTemplate: '%s · Dikho',
        meta: [
            { name: 'description', content: g.summary ?? '' },
            { property: 'og:type', content: 'article' },
            { property: 'og:title', content: g.title },
            { property: 'og:description', content: g.summary ?? '' },
            ...(g.published_at ? [{ property: 'article:published_time', content: g.published_at }] : []),
        ],
    };
});
</script>

<template>
    <div class="ba" :class="{ deva }">
        <LandingHomeNav />

        <main>
            <div v-if="pending && !guide" class="ba-in ba-wait"><LoadState :pending="true" :rows="6" /></div>

            <div v-else-if="error" class="ba-in ba-wait"><LoadState :error="error" @retry="refresh" /></div>

            <section v-else-if="missing" class="ba-in ba-none">
                <h1 class="ba-h1">{{ t('public.blog.notFound') }}</h1>
                <NuxtLink class="ba-btn" to="/blog">{{ t('public.blog.all') }}</NuxtLink>
            </section>

            <article v-else-if="guide" class="ba-in">
                <header class="ba-head">
                    <NuxtLink class="ba-back" to="/blog">
                        <svg width="16" height="16" viewBox="0 0 16 16" aria-hidden="true"><path d="M10 3 5 8l5 5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" /></svg>
                        {{ t('public.blog.all') }}
                    </NuxtLink>
                    <span class="bl-topic" :class="`is-${guide.topic}`">{{ t(`public.blog.topic.${guide.topic}`) }}</span>
                    <h1 class="ba-h1" :lang="guide.language">{{ guide.title }}</h1>
                    <p v-if="guide.summary" class="ba-sum" :lang="guide.language">{{ guide.summary }}</p>
                    <div class="ba-meta">
                        <span>{{ t('public.blog.minutes', { n: guide.reading_minutes }) }}</span>
                        <span v-if="guide.published_at" class="ba-meta__date"><ClientOnly>{{ day(guide.published_at) }}</ClientOnly></span>
                    </div>
                </header>

                <BlogCover :topic="guide.topic" class="ba-cover" />

                <p v-if="inEnglish" class="ba-note" role="note">{{ t('public.blog.inEnglish') }}</p>
                <!-- eslint-disable-next-line vue/no-v-html -- server-rendered markdown with raw HTML stripped -->
                <div class="ba-body" :lang="guide.body_language" v-html="guide.body_html"></div>
            </article>

            <LandingCtaBand class="ba-cta" :title="t('public.blog.cta.title')" :sub="t('public.blog.cta.sub')" />

            <section v-if="more.length" class="ba-in ba-more">
                <h2 class="ba-more__title">{{ t('public.blog.more') }}</h2>
                <div class="ba-more__grid">
                    <NuxtLink v-for="g in more" :key="g.slug" class="ba-more__card" :to="`/blog/${g.slug}`">
                        <BlogCover :topic="g.topic" />
                        <span class="ba-more__name" :lang="g.language">{{ g.title }}</span>
                        <span class="ba-more__min">{{ t('public.blog.minutes', { n: g.reading_minutes }) }}</span>
                    </NuxtLink>
                </div>
            </section>
        </main>

        <LandingHomeFoot />
    </div>
</template>

<style scoped>
.ba {
    min-height: 100vh;
    background: #fff;
    color: var(--ink);
    font: 400 16px/1.6 var(--f);
    overflow-x: clip;
    -webkit-font-smoothing: antialiased;
}
.ba-in {
    max-width: 760px;
    margin-inline: auto;
    padding-inline: 24px;
}
.ba-wait {
    padding-top: 64px;
    padding-bottom: 64px;
}
.ba-none {
    padding-top: 96px;
    padding-bottom: 96px;
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 24px;
}

.ba-head {
    padding-top: 40px;
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 16px;
}
.ba-back {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    margin-bottom: 18px;
    color: #475569;
    font: 500 14.5px/1 var(--f);
    text-decoration: none;
}
.ba-back:hover {
    color: var(--ink);
}
.ba-h1 {
    margin: 0;
    font: 700 clamp(32px, 4.6vw, 50px)/1.1 var(--fp);
    font-stretch: 98%;
    letter-spacing: -0.02em;
    text-wrap: balance;
}
.deva .ba-h1 {
    line-height: 1.25;
    font-stretch: 100%;
    letter-spacing: -0.01em;
}
.ba-sum {
    margin: 0;
    font-size: 19.5px;
    line-height: 1.6;
    color: #475569;
    text-wrap: pretty;
}
.ba-meta {
    display: flex;
    gap: 12px;
    color: #64748b;
    font-size: 14.5px;
}
.ba-meta__date::before {
    content: '';
    display: inline-block;
    width: 4px;
    height: 4px;
    margin: 0 12px 3px 0;
    border-radius: 50%;
    background: #cbd5e1;
}
.ba-cover {
    margin: 36px 0 8px;
    aspect-ratio: 21 / 9;
    border-radius: 18px;
}
.ba-note {
    margin: 28px 0 0;
    padding: 12px 16px;
    border-radius: 12px;
    background: #fff5d9;
    color: #7a4b00;
    font-size: 15px;
}

/* the guide text */
.ba-body {
    padding: 12px 0 80px;
    font-size: 18px;
    line-height: 1.75;
    color: #1e293b;
}
.deva .ba-body {
    font-size: 18.5px;
    line-height: 1.85;
}
.ba-body :deep(h2) {
    margin: 48px 0 12px;
    font: 700 27px/1.25 var(--fp);
    letter-spacing: -0.012em;
    color: var(--ink);
    text-wrap: balance;
}
.ba-body :deep(h3) {
    margin: 32px 0 8px;
    font: 650 20px/1.35 var(--f);
    color: var(--ink);
}
.ba-body :deep(p) {
    margin: 0 0 18px;
}
.ba-body :deep(ul),
.ba-body :deep(ol) {
    margin: 0 0 20px;
    padding-left: 1.35em;
}
.ba-body :deep(ul) {
    list-style: disc;
}
.ba-body :deep(ol) {
    list-style: decimal;
}
.ba-body :deep(li) {
    margin: 0 0 8px;
    padding-left: 4px;
}
.ba-body :deep(li::marker) {
    color: #1d3a8a;
    font-weight: 600;
}
.ba-body :deep(strong) {
    font-weight: 650;
    color: var(--ink);
}
.ba-body :deep(a) {
    color: #1d3a8a;
    text-decoration: underline;
    text-decoration-thickness: 1.5px;
    text-underline-offset: 3px;
}
.ba-body :deep(blockquote) {
    margin: 26px 0;
    padding: 4px 0 4px 20px;
    border-left: 4px solid #ffd23f;
    color: #334155;
    font-size: 19px;
}
.ba-body :deep(blockquote p:last-child) {
    margin-bottom: 0;
}
.ba-body :deep(code) {
    padding: 2px 6px;
    border-radius: 6px;
    background: #f1f5f9;
    font: 500 0.88em/1 var(--fm);
}
.ba-body :deep(hr) {
    margin: 40px 0;
    border: 0;
    border-top: 1px solid #e2e8f0;
}

.bl-topic {
    display: inline-flex;
    align-items: center;
    height: 26px;
    padding: 0 10px;
    border-radius: 999px;
    font: 600 12.5px/1 var(--f);
    background: #eef1f6;
    color: #334155;
}
.bl-topic.is-google {
    background: #e4ecfb;
    color: #1d3a8a;
}
.bl-topic.is-whatsapp {
    background: #dcf3e4;
    color: #0f6a33;
}
.bl-topic.is-reviews {
    background: #fdf0c8;
    color: #7a4b00;
}
.bl-topic.is-festivals {
    background: #fde6c4;
    color: #8a4300;
}

.ba-btn {
    display: inline-flex;
    align-items: center;
    height: 46px;
    padding: 0 20px;
    border-radius: 11px;
    background: var(--ink);
    color: #fff;
    font: 600 15px/1 var(--f);
    text-decoration: none;
}

.ba-cta {
    margin-bottom: 80px;
}
.ba-more {
    max-width: 1200px;
    padding-bottom: 96px;
}
.ba-more__title {
    margin: 0 0 24px;
    font: 700 28px/1.2 var(--fp);
    letter-spacing: -0.012em;
}
.ba-more__grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 28px;
}
.ba-more__card {
    display: flex;
    flex-direction: column;
    gap: 8px;
    color: inherit;
    text-decoration: none;
}
.ba-more__card .bcv {
    margin-bottom: 6px;
}
.ba-more__name {
    font: 650 18px/1.35 var(--f);
    text-wrap: balance;
}
.ba-more__card:hover .ba-more__name {
    text-decoration: underline;
    text-underline-offset: 4px;
}
.ba-more__min {
    color: #64748b;
    font-size: 14px;
}
.ba-more__card:focus-visible,
.ba-back:focus-visible,
.ba-btn:focus-visible {
    outline: 3px solid #1d3a8a;
    outline-offset: 4px;
    border-radius: 10px;
}

@media (max-width: 899px) {
    .ba-more__grid {
        grid-template-columns: 1fr 1fr;
    }
    .ba-more__card:nth-child(3) {
        display: none;
    }
}
@media (max-width: 599px) {
    .ba-in {
        padding-inline: 16px;
    }
    .ba-head {
        padding-top: 24px;
    }
    .ba-sum {
        font-size: 17.5px;
    }
    .ba-cover {
        aspect-ratio: 16 / 9;
        margin-top: 28px;
    }
    .ba-body {
        font-size: 17px;
        padding-bottom: 56px;
    }
    .deva .ba-body {
        font-size: 17.5px;
    }
    .ba-body :deep(h2) {
        font-size: 23px;
        margin-top: 40px;
    }
    .ba-more__grid {
        grid-template-columns: 1fr;
    }
    .ba-more__card:nth-child(3) {
        display: flex;
    }
    .ba-cta {
        margin-bottom: 56px;
    }
}
</style>
