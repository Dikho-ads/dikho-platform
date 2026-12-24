<script setup lang="ts">
// Public blog: short, practical guides for shop owners. The newest guide opens the page; the others are
// listed by what an owner wants to improve. Only topics that have a guide can be picked.
type Guide = { slug: string; topic: string; language: string; title: string; summary: string | null; reading_minutes: number; published_at: string | null };

const { t, locale } = useI18n();
const deva = computed(() => locale.value === 'hi' || locale.value === 'mr');

const { data, pending, error, refresh } = useApiData<{ data: Guide[] }>(() => `blog:${locale.value}`, 'blog');
const guides = computed(() => data.value?.data ?? []);
const lead = computed(() => guides.value[0] ?? null);
const topics = computed(() => [...new Set(guides.value.map((g) => g.topic))]);
const goal = ref('all');
const shown = computed(() => (goal.value === 'all' ? guides.value.slice(1) : guides.value.filter((g) => g.topic === goal.value)));

useHead(() => ({
    title: t('public.blog.title'),
    titleTemplate: 'Dikho · %s',
    meta: [
        { name: 'description', content: t('public.blog.sub') },
        { property: 'og:title', content: t('public.blog.title') },
        { property: 'og:description', content: t('public.blog.sub') },
        { property: 'og:type', content: 'website' },
        { name: 'theme-color', content: '#0D1333' },
    ],
}));
</script>

<template>
    <div class="bl dk-ui" :class="{ deva }">
        <LandingHomeNav />

        <main>
            <section class="bl-top" :class="{ alone: !lead }">
                <div class="dk-in">
                    <header class="bl-head">
                        <h1 class="dk-h1">{{ t('public.blog.title') }}</h1>
                        <p class="dk-lead">{{ t('public.blog.sub') }}</p>
                    </header>

                    <NuxtLink v-if="lead" class="bl-lead" :to="`/blog/${lead.slug}`">
                        <BlogCover :topic="lead.topic" tall class="bl-lead__pic" />
                        <span class="bl-lead__txt">
                            <span class="bl-lead__goal">{{ t(`public.blog.goal.${lead.topic}`) }}</span>
                            <b :lang="lead.language">{{ lead.title }}</b>
                            <span v-if="lead.summary" class="bl-lead__sum" :lang="lead.language">{{ lead.summary }}</span>
                            <span class="bl-lead__go">
                                <span class="dk-btn mari">{{ t('public.blog.read') }}</span>
                                {{ t('public.blog.minutes', { n: lead.reading_minutes }) }}
                            </span>
                        </span>
                    </NuxtLink>
                </div>
            </section>

            <section class="dk-in bl-list">
                <LoadState :pending="pending" :error="error" :empty="!guides.length" :rows="3" :empty-text="t('public.blog.empty')" @retry="refresh">
                    <div v-if="topics.length > 1" class="bl-pick">
                        <h2 id="bl-pick" class="dk-h2">{{ t('public.blog.pick') }}</h2>
                        <div class="bl-goals" role="group" aria-labelledby="bl-pick">
                            <button v-for="g in ['all', ...topics]" :key="g" type="button" :class="{ on: goal === g }" :aria-pressed="goal === g" @click="goal = g">{{ t(`public.blog.goal.${g}`) }}</button>
                        </div>
                    </div>
                    <ul class="bl-rows" aria-live="polite">
                        <li v-for="g in shown" :key="g.slug"><BlogRow :guide="g" /></li>
                    </ul>
                </LoadState>
            </section>

            <LandingCtaBand :title="t('public.blog.cta.title')" :sub="t('public.blog.cta.sub')" />
        </main>

        <LandingHomeFoot />
    </div>
</template>

<style src="~/assets/css/landing.css"></style>
<style scoped>
.bl {
    min-height: 100vh;
    background: #fff;
    color: var(--ink);
    font: 400 16px/1.6 var(--f);
    overflow-x: clip;
    -webkit-font-smoothing: antialiased;
}
/* night at the top; the newest guide stands out of it into the page */
.bl-top {
    --out: 96px;
    padding: 72px 0 0;
    background: linear-gradient(180deg, var(--night), #141b4a calc(100% - var(--out)), transparent calc(100% - var(--out)));
    color: #fff;
}
.bl-top.alone {
    --out: 0px;
    padding-bottom: 72px;
}
.bl-head {
    display: grid;
    grid-template-columns: minmax(0, 1.35fr) minmax(0, 1fr);
    align-items: end;
    gap: 20px 72px;
}
.bl-head .dk-h1 {
    max-width: 14ch;
}
.deva .bl-head .dk-h1 {
    max-width: 18ch;
}
.bl-head .dk-lead {
    max-width: 44ch;
    color: #c3cae6;
}
.bl-lead {
    display: grid;
    grid-template-columns: minmax(0, 1.32fr) minmax(0, 1fr);
    margin-top: 52px;
    border-radius: 24px;
    background: #fff;
    box-shadow: 0 44px 70px -44px rgba(13, 19, 51, 0.75);
    color: var(--ink);
    text-decoration: none;
    overflow: hidden;
}
.bl .bl-lead__pic {
    border-radius: 0;
    min-height: 450px;
}
.bl-lead__txt {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    justify-content: center;
    gap: 14px;
    padding: 40px 52px;
}
.bl-lead__goal {
    font: 500 16px/1.4 var(--f);
    color: var(--ink-3);
}
.bl-lead b {
    font: 650 clamp(32px, 3.6vw, 52px) / 1.03 var(--fp);
    font-stretch: 88%;
    letter-spacing: -0.018em;
    text-wrap: balance;
}
.deva .bl-lead b {
    font-size: clamp(28px, 2.9vw, 40px);
    line-height: 1.26;
    letter-spacing: 0;
}
.bl-lead__sum {
    font: 400 17.5px/1.58 var(--f);
    color: var(--ink-2);
}
.bl-lead__go {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 12px 20px;
    margin-top: 12px;
    font: 400 15px/1.4 var(--f);
    color: var(--ink-3);
}
.bl-lead:hover .dk-btn {
    background: var(--mari-hi);
}
.bl-lead:focus-visible {
    outline: 3px solid var(--mari);
    outline-offset: 4px;
}

.bl-list {
    padding-top: 84px;
    padding-bottom: 92px;
}
.bl-pick {
    display: grid;
    gap: 24px;
    margin-bottom: 36px;
}
.bl-goals {
    display: flex;
    flex-wrap: wrap;
    gap: 9px;
}
.bl-goals button {
    height: 46px;
    padding: 0 19px;
    border: 0;
    border-radius: 12px;
    background: none;
    box-shadow: inset 0 0 0 1px #cfd6e8;
    color: var(--ink-2);
    font: 500 15.5px/1 var(--f);
    white-space: nowrap;
    cursor: pointer;
    transition:
        background 0.18s,
        color 0.18s,
        box-shadow 0.18s;
}
.bl-goals button:hover {
    box-shadow: inset 0 0 0 1.5px var(--ink-3);
    color: var(--ink);
}
.bl-goals button.on {
    background: var(--night);
    box-shadow: none;
    color: #fff;
}
.bl-goals button:focus-visible {
    outline: 2px solid var(--ink);
    outline-offset: 3px;
}
.bl-rows {
    margin: 0;
    padding: 0;
    list-style: none;
}
.bl-rows li:last-child {
    border-bottom: 1px solid var(--p-line);
}

@media (max-width: 899px) {
    .bl-top {
        padding-top: 44px;
    }
    .bl-head {
        grid-template-columns: minmax(0, 1fr);
    }
    .bl-lead {
        grid-template-columns: minmax(0, 1fr);
        margin-top: 34px;
    }
    .bl .bl-lead .bl-lead__pic {
        height: auto;
        min-height: 0;
        aspect-ratio: 16 / 10;
    }
    .bl-lead__txt {
        padding: 26px 24px 28px;
        gap: 10px;
    }
    .bl-list {
        padding-top: 56px;
        padding-bottom: 56px;
    }
    .bl-goals {
        flex-wrap: nowrap;
        margin: 0 calc(var(--gut) * -1);
        padding: 2px var(--gut);
        overflow-x: auto;
        scrollbar-width: none;
    }
    .bl-goals::-webkit-scrollbar {
        display: none;
    }
    .bl-goals button {
        flex: none;
    }
    .bl-pick {
        margin-bottom: 22px;
    }
}
</style>
