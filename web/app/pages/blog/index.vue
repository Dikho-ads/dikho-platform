<script setup lang="ts">
// Public blog: short, practical guides for shop owners. The newest guide leads; the rest sit in a grid.
type Guide = { slug: string; topic: string; language: string; title: string; summary: string | null; reading_minutes: number; published_at: string | null };

const { t, locale } = useI18n();
const deva = computed(() => locale.value === 'hi' || locale.value === 'mr');

const { data, pending, error, refresh } = useApiData<{ data: Guide[] }>(() => `blog:${locale.value}`, 'blog');
const guides = computed(() => data.value?.data ?? []);
const lead = computed(() => guides.value[0] ?? null);
const rest = computed(() => guides.value.slice(1));

useHead(() => ({
    title: t('public.blog.title'),
    titleTemplate: 'Dikho · %s',
    meta: [
        { name: 'description', content: t('public.blog.sub') },
        { property: 'og:title', content: t('public.blog.title') },
        { property: 'og:description', content: t('public.blog.sub') },
        { property: 'og:type', content: 'website' },
    ],
}));
</script>

<template>
    <div class="bl" :class="{ deva }">
        <LandingHomeNav />

        <main>
            <section class="bl-in bl-top">
                <h1 class="bl-h1">{{ t('public.blog.title') }}</h1>
                <p class="bl-lead">{{ t('public.blog.sub') }}</p>
            </section>

            <section class="bl-in bl-list">
                <LoadState :pending="pending" :error="error" :empty="!guides.length" :rows="3" :empty-text="t('public.blog.empty')" @retry="refresh">
                    <NuxtLink v-if="lead" class="bl-lead-card" :to="`/blog/${lead.slug}`">
                        <BlogCover :topic="lead.topic" tall class="bl-lead-card__cover" />
                        <div class="bl-lead-card__body">
                            <span class="bl-topic" :class="`is-${lead.topic}`">{{ t(`public.blog.topic.${lead.topic}`) }}</span>
                            <h2 class="bl-lead-card__title" :lang="lead.language">{{ lead.title }}</h2>
                            <p v-if="lead.summary" class="bl-lead-card__sum" :lang="lead.language">{{ lead.summary }}</p>
                            <div class="bl-meta">
                                <span>{{ t('public.blog.minutes', { n: lead.reading_minutes }) }}</span>
                                <span v-if="lead.published_at" class="bl-meta__date"><ClientOnly>{{ day(lead.published_at) }}</ClientOnly></span>
                            </div>
                            <span class="bl-read">{{ t('public.blog.read') }}</span>
                        </div>
                    </NuxtLink>

                    <div v-if="rest.length" class="bl-grid">
                        <NuxtLink v-for="g in rest" :key="g.slug" class="bl-card" :to="`/blog/${g.slug}`">
                            <BlogCover :topic="g.topic" />
                            <span class="bl-topic" :class="`is-${g.topic}`">{{ t(`public.blog.topic.${g.topic}`) }}</span>
                            <h2 class="bl-card__title" :lang="g.language">{{ g.title }}</h2>
                            <p v-if="g.summary" class="bl-card__sum" :lang="g.language">{{ g.summary }}</p>
                            <span class="bl-meta">{{ t('public.blog.minutes', { n: g.reading_minutes }) }}</span>
                        </NuxtLink>
                    </div>
                </LoadState>
            </section>

            <LandingCtaBand class="bl-cta" :title="t('public.blog.cta.title')" :sub="t('public.blog.cta.sub')" />
        </main>

        <LandingHomeFoot />
    </div>
</template>

<style scoped>
.bl {
    min-height: 100vh;
    background: #fff;
    color: var(--ink);
    font: 400 16px/1.6 var(--f);
    overflow-x: clip;
    -webkit-font-smoothing: antialiased;
}
.bl-in {
    max-width: 1200px;
    margin-inline: auto;
    padding-inline: 24px;
}
.bl-top {
    padding-top: 72px;
    padding-bottom: 40px;
}
.bl-h1 {
    margin: 0;
    max-width: 760px;
    font: 700 clamp(38px, 5.4vw, 64px)/1.05 var(--fp);
    font-stretch: 98%;
    letter-spacing: -0.022em;
    text-wrap: balance;
}
.bl-lead {
    margin: 18px 0 0;
    max-width: 600px;
    font-size: 19px;
    line-height: 1.6;
    color: #475569;
    text-wrap: pretty;
}
.deva .bl-h1 {
    line-height: 1.2;
    font-stretch: 100%;
    letter-spacing: -0.01em;
}

.bl-list {
    padding-bottom: 96px;
}

/* the newest guide */
.bl-lead-card {
    display: grid;
    grid-template-columns: minmax(0, 1.15fr) minmax(0, 1fr);
    gap: 40px;
    align-items: stretch;
    padding: 14px;
    border-radius: 22px;
    background: #f6f8fc;
    color: inherit;
    text-decoration: none;
}
.bl-lead-card__cover {
    min-height: 320px;
}
.bl-lead-card__body {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    justify-content: center;
    gap: 14px;
    padding: 20px 26px 20px 0;
}
.bl-lead-card__title {
    margin: 0;
    font: 700 clamp(26px, 3vw, 36px)/1.15 var(--fp);
    letter-spacing: -0.015em;
    text-wrap: balance;
}
.bl-lead-card__sum {
    margin: 0;
    color: #475569;
    font-size: 17px;
    line-height: 1.6;
}
.bl-read {
    margin-top: 6px;
    display: inline-flex;
    align-items: center;
    height: 44px;
    padding: 0 18px;
    border-radius: 11px;
    background: var(--ink);
    color: #fff;
    font: 600 14.5px/1 var(--f);
}
.bl-lead-card:hover .bl-read {
    background: #1d3a8a;
}

/* the rest */
.bl-grid {
    margin-top: 40px;
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 40px 28px;
}
.bl-card {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 10px;
    color: inherit;
    text-decoration: none;
}
.bl-card .bcv {
    width: 100%;
    margin-bottom: 8px;
    transition: transform 0.25s var(--ease);
}
.bl-card:hover .bcv {
    transform: translateY(-3px);
}
.bl-card__title {
    margin: 0;
    font: 650 21px/1.3 var(--f);
    letter-spacing: -0.01em;
    text-wrap: balance;
}
.bl-card:hover .bl-card__title {
    text-decoration: underline;
    text-decoration-thickness: 2px;
    text-underline-offset: 4px;
}
.bl-card__sum {
    margin: 0;
    color: #475569;
    font-size: 15.5px;
    line-height: 1.6;
    display: -webkit-box;
    -webkit-line-clamp: 3;
    -webkit-box-orient: vertical;
    overflow: hidden;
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
.bl-meta {
    display: flex;
    gap: 14px;
    color: #64748b;
    font-size: 14px;
}
.bl-meta__date::before {
    content: '';
    display: inline-block;
    width: 4px;
    height: 4px;
    margin: 0 12px 3px 0;
    border-radius: 50%;
    background: #cbd5e1;
}

.bl-lead-card:focus-visible,
.bl-card:focus-visible {
    outline: 3px solid #1d3a8a;
    outline-offset: 4px;
    border-radius: 16px;
}

.bl-cta {
    margin-bottom: 96px;
}

@media (max-width: 1023px) {
    .bl-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}
@media (max-width: 767px) {
    .bl-top {
        padding-top: 44px;
        padding-bottom: 28px;
    }
    .bl-lead {
        font-size: 17px;
    }
    .bl-lead-card {
        grid-template-columns: 1fr;
        gap: 4px;
    }
    .bl-lead-card__cover {
        min-height: 200px;
    }
    .bl-lead-card__body {
        padding: 16px 10px 12px;
    }
    .bl-grid {
        grid-template-columns: 1fr;
        gap: 36px;
    }
    .bl-list {
        padding-bottom: 64px;
    }
    .bl-cta {
        margin-bottom: 64px;
    }
}
@media (max-width: 479px) {
    .bl-in {
        padding-inline: 14px;
    }
}
</style>
