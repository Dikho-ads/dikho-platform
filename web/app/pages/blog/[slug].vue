<script setup lang="ts">
// One guide. The body arrives as safe HTML (the API turns markdown into HTML and strips raw HTML).
// Where a language has no text yet, the API falls back to English and says so in body_language.
// Two things are added to the body here: headings get an id, for the contents list beside the text, and
// a message in quotes becomes a chat bubble with a button to copy it, ready to send to a customer.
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

/** The body with ids on its headings and copyable messages, and the headings for the contents list. */
const text = computed(() => {
    const toc: { id: string; label: string }[] = [];
    const plain = (html: string) => html.replace(/<[^>]+>/g, '').replace(/&quot;/g, '"').replace(/&#0?39;/g, "'").replace(/&lt;/g, '<').replace(/&gt;/g, '>').replace(/&amp;/g, '&');
    const html = (guide.value?.body_html ?? '')
        .replace(/<h2>([\s\S]*?)<\/h2>/g, (_, inner: string) => {
            const id = `part-${toc.length + 1}`;
            toc.push({ id, label: plain(inner) });
            return `<h2 id="${id}">${inner}</h2>`;
        })
        .replace(/<em>(?:&quot;|["“])([\s\S]*?)(?:&quot;|["”])<\/em>/g, (_, say: string) => `<span class="say"><span>${say}</span><button type="button">${t('public.blog.copyMsg')}</button></span>`);
    return { html, toc };
});
async function onBody(e: MouseEvent) {
    const button = (e.target as HTMLElement).closest<HTMLButtonElement>('.say button');
    if (!button || !(await copyText(button.previousElementSibling?.textContent ?? ''))) return;
    button.textContent = t('public.blog.copied');
    setTimeout(() => (button.textContent = t('public.blog.copyMsg')), 1800);
}

// How far the reader is: the line under the bar, and the part marked in the contents list.
const body = ref<HTMLElement | null>(null);
const read = ref(0);
const part = ref('part-1');
let frame = 0;
function follow() {
    frame = 0;
    const el = body.value;
    if (!el) return;
    const box = el.getBoundingClientRect();
    // measured from where the text starts, so the line is empty until the reader scrolls
    const from = Math.min(window.innerHeight * 0.6, box.top + window.scrollY);
    read.value = Math.min(1, Math.max(0, (from - box.top) / box.height));
    const passed = [...el.querySelectorAll<HTMLElement>('h2[id]')].filter((h) => h.getBoundingClientRect().top < 170);
    part.value = passed.at(-1)?.id ?? 'part-1';
}
const onScroll = () => (frame ||= requestAnimationFrame(follow));
onMounted(() => {
    follow();
    window.addEventListener('scroll', onScroll, { passive: true });
});
onBeforeUnmount(() => {
    window.removeEventListener('scroll', onScroll);
    cancelAnimationFrame(frame);
});

const url = `${useRequestURL().origin}${route.path}`;
const whatsapp = computed(() => `https://wa.me/?text=${encodeURIComponent(`${guide.value?.title ?? ''}\n${url}`)}`);
const copied = ref(false);
async function copyLink() {
    if (!(await copyText(url))) return;
    copied.value = true;
    setTimeout(() => (copied.value = false), 1800);
}

useHead(() => {
    const g = guide.value;
    if (!g) return { title: t('public.blog.notFound'), titleTemplate: 'Dikho · %s', meta: [{ name: 'robots', content: 'noindex' }] };
    return {
        title: g.title,
        titleTemplate: '%s · Dikho',
        link: [{ rel: 'canonical', href: url }],
        meta: [
            { name: 'description', content: g.summary ?? '' },
            { property: 'og:type', content: 'article' },
            { property: 'og:title', content: g.title },
            { property: 'og:description', content: g.summary ?? '' },
            { name: 'theme-color', content: '#0D1333' },
            ...(g.published_at ? [{ property: 'article:published_time', content: g.published_at }] : []),
        ],
        script: [
            {
                type: 'application/ld+json',
                innerHTML: JSON.stringify({
                    '@context': 'https://schema.org',
                    '@type': 'BlogPosting',
                    headline: g.title,
                    description: g.summary ?? undefined,
                    inLanguage: g.body_language,
                    datePublished: g.published_at ?? undefined,
                    mainEntityOfPage: url,
                    author: { '@type': 'Organization', name: 'Dikho' },
                    publisher: { '@type': 'Organization', name: 'Dikho' },
                }).replace(/</g, '\\u003c'),
            },
        ],
    };
});
</script>

<template>
    <div class="ba dk-ui" :class="{ deva }">
        <LandingHomeNav />
        <i v-if="guide" class="ba-read" aria-hidden="true" :style="{ transform: `scaleX(${read})` }"></i>

        <main>
            <div v-if="pending && !guide" class="dk-in ba-wait"><LoadState :pending="true" :rows="6" /></div>

            <div v-else-if="error" class="dk-in ba-wait"><LoadState :error="error" @retry="refresh" /></div>

            <section v-else-if="missing" class="dk-in ba-none">
                <h1 class="dk-h1">{{ t('public.blog.notFound') }}</h1>
                <NuxtLink class="dk-btn ink" to="/blog">{{ t('public.blog.all') }}</NuxtLink>
            </section>

            <article v-else-if="guide">
                <header class="ba-head">
                    <div class="dk-in ba-head__in">
                        <div class="ba-head__txt">
                            <NuxtLink class="ba-back" to="/blog"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H6M11.500 6l-6 6 6 6" /></svg>{{ t('public.blog.all') }}</NuxtLink>
                            <h1 class="dk-h1" :lang="guide.language">{{ guide.title }}</h1>
                            <p v-if="guide.summary" class="dk-lead" :lang="guide.language">{{ guide.summary }}</p>
                            <p class="ba-meta">
                                <span class="ba-goal">{{ t(`public.blog.goal.${guide.topic}`) }}</span>
                                <span>{{ t('public.blog.minutes', { n: guide.reading_minutes }) }}</span>
                                <ClientOnly><span v-if="guide.published_at">{{ day(guide.published_at) }}</span></ClientOnly>
                            </p>
                        </div>
                        <BlogCover :topic="guide.topic" class="ba-cover" />
                    </div>
                </header>

                <div class="dk-in ba-main">
                    <aside class="ba-side">
                        <nav v-if="text.toc.length > 1" :aria-label="t('public.blog.toc')">
                            <h2>{{ t('public.blog.toc') }}</h2>
                            <a v-for="h in text.toc" :key="h.id" :href="`#${h.id}`" :class="{ on: part === h.id }" :aria-current="part === h.id ? 'location' : undefined" :lang="guide.body_language">{{ h.label }}</a>
                        </nav>
                    </aside>

                    <div class="ba-col">
                        <p v-if="inEnglish" class="ba-note" role="note">{{ t('public.blog.inEnglish') }}</p>
                        <!-- eslint-disable-next-line vue/no-v-html -- server-rendered markdown with raw HTML stripped -->
                        <div ref="body" class="ba-body" :lang="guide.body_language" @click="onBody" v-html="text.html"></div>

                        <div class="ba-share">
                            <h2>{{ t('public.blog.share') }}</h2>
                            <a class="dk-btn wa" :href="whatsapp" target="_blank" rel="noopener"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20l1.300-3.900A8 8 0 1 1 8 19z" /></svg>{{ t('public.blog.shareWa') }}</a>
                            <button type="button" class="dk-btn paper" @click="copyLink">{{ copied ? t('public.blog.copied') : t('public.blog.copyLink') }}</button>
                        </div>
                    </div>
                </div>
            </article>

            <section v-if="more.length" class="dk-in ba-more">
                <h2 class="dk-h2">{{ t('public.blog.next') }}</h2>
                <ul><li v-for="g in more" :key="g.slug"><BlogRow :guide="g" /></li></ul>
            </section>

            <LandingCtaBand :title="t('public.blog.cta.title')" :sub="t('public.blog.cta.sub')" />
        </main>

        <LandingHomeFoot />
    </div>
</template>

<style src="~/assets/css/landing.css"></style>
<style scoped>
.ba {
    min-height: 100vh;
    background: #fff;
    color: var(--ink);
    font: 400 16px/1.6 var(--f);
    overflow-x: clip;
    -webkit-font-smoothing: antialiased;
}
.ba svg {
    fill: none;
    stroke: currentColor;
    stroke-width: 2.1;
    stroke-linecap: round;
    stroke-linejoin: round;
}
.ba-read {
    position: fixed;
    z-index: 41;
    left: 0;
    right: 0;
    top: 69px;
    height: 3px;
    background: var(--mari);
    transform-origin: 0 0;
}
.ba-wait {
    padding-top: 64px;
    padding-bottom: 64px;
}
.ba-none {
    padding-top: 96px;
    padding-bottom: 96px;
}
.ba-none .dk-btn {
    margin-top: 28px;
}

.ba-head {
    background: linear-gradient(180deg, var(--night), #141b4a);
    color: #fff;
}
.ba-head__in {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 384px);
    align-items: end;
    gap: 32px 72px;
    padding-top: 30px;
}
.ba-head__txt {
    padding-bottom: 36px;
}
.ba-back {
    display: inline-flex;
    align-items: center;
    gap: 9px;
    margin-bottom: 12px;
    padding: 6px 0;
    border-radius: 6px;
    color: #c3cae6;
    font: 500 15.5px/1.2 var(--f);
    text-decoration: none;
}
.ba-back:hover {
    color: #fff;
}
.ba-back svg {
    width: 19px;
}
.ba-head .dk-h1 {
    font-size: clamp(30px, 3.2vw, 45px);
    line-height: 1.07;
}
.deva .ba-head .dk-h1.dk-h1 {
    font-size: clamp(27px, 2.7vw, 38px);
    line-height: 1.27;
}
.ba-head .dk-lead {
    max-width: 60ch;
    margin-top: 12px;
    font-size: 17px;
    line-height: 1.52;
    color: #c9d0ea;
}
.ba-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 6px 24px;
    margin: 14px 0 0;
    font: 400 15px/1.4 var(--f);
    color: #a9b1cf;
}
.ba-goal {
    font-weight: 600;
    color: var(--mari);
}
/* the cover stands out of the night into the page */
.ba .ba-cover {
    margin-bottom: -40px;
    border-radius: 18px;
    box-shadow: 0 28px 44px -28px rgba(13, 19, 51, 0.8);
}

.ba-main {
    display: grid;
    grid-template-columns: 262px minmax(0, 700px);
    gap: 40px clamp(48px, 7vw, 116px);
    padding-top: 60px;
    padding-bottom: 72px;
}
.ba-side nav {
    position: sticky;
    top: 108px;
    display: grid;
}
.ba-side h2 {
    margin: 0 0 12px;
    font: 600 16px/1.4 var(--f);
}
.ba-side a {
    padding: 9px 0 9px 16px;
    border-left: 2px solid var(--p-line);
    font: 400 15px/1.42 var(--f);
    color: var(--ink-3);
    text-decoration: none;
    transition: color 0.15s;
}
.ba-side a:hover {
    color: var(--ink);
}
.ba-side .on {
    border-color: var(--mari);
    font-weight: 600;
    color: var(--ink);
}
.ba-note {
    margin: 0 0 28px;
    padding: 13px 18px;
    border-radius: 12px;
    background: #fff3d3;
    color: #6d4600;
    font-size: 15.5px;
}

/* the guide text */
.ba-body {
    font: 400 17.5px/1.7 var(--f);
    color: #252d4d;
}
.deva .ba-body {
    line-height: 1.84;
}
.ba-body :deep(p) {
    margin: 0 0 18px;
}
/* the opening paragraph says why it matters */
.ba-body :deep(> p:first-child) {
    margin-bottom: 22px;
    font-size: 19.5px;
    line-height: 1.56;
    color: var(--ink);
}
.ba-body :deep(h2) {
    margin: 40px 0 10px;
    scroll-margin-top: 108px;
    font: 650 27px/1.16 var(--fp);
    font-stretch: 88%;
    letter-spacing: -0.012em;
    color: var(--ink);
    text-wrap: balance;
}
.deva .ba-body :deep(h2) {
    font-size: 24px;
    line-height: 1.36;
    letter-spacing: 0;
}
.ba-body :deep(h3) {
    margin: 32px 0 8px;
    font: 650 19px/1.35 var(--f);
    color: var(--ink);
}
.ba-body :deep(ul),
.ba-body :deep(ol) {
    margin: 0 0 22px;
    padding: 0;
    list-style: none;
}
.ba-body :deep(ol) {
    counter-reset: n;
}
.ba-body :deep(li) {
    position: relative;
    margin: 0;
    padding: 11px 0 11px 34px;
}
.ba-body :deep(li + li) {
    border-top: 1px solid #e8ecf5;
}
.ba-body :deep(ul > li::before) {
    content: '';
    position: absolute;
    left: 5px;
    top: 21px;
    width: 10px;
    height: 10px;
    border-radius: 50%;
    background: var(--mari);
}
.ba-body :deep(ol > li) {
    counter-increment: n;
}
.ba-body :deep(ol > li::before) {
    content: counter(n);
    position: absolute;
    left: 0;
    top: 13px;
    width: 26px;
    height: 26px;
    border-radius: 50%;
    background: var(--night);
    color: #fff;
    font: 600 14px/26px var(--f);
    text-align: center;
}
.ba-body :deep(strong) {
    font-weight: 650;
    color: var(--ink);
}
.ba-body :deep(em) {
    font-style: normal;
    font-weight: 600;
    color: var(--ink);
}
.ba-body :deep(a) {
    color: #1d43cf;
    text-decoration: underline;
    text-decoration-thickness: 1.5px;
    text-underline-offset: 3px;
}
.ba-body :deep(blockquote) {
    margin: 30px 0;
    padding: 22px 26px;
    border-radius: 16px;
    background: #fff3d3;
    color: #3a2c08;
}
.ba-body :deep(blockquote p:last-child) {
    margin-bottom: 0;
}
.ba-body :deep(code) {
    padding: 2px 6px;
    border-radius: 6px;
    background: var(--paper);
    font: 500 0.88em/1 var(--fm);
}
.ba-body :deep(hr) {
    margin: 44px 0;
    border: 0;
    border-top: 1px solid var(--p-line);
}
/* a message ready to send, as it will look in the chat */
.ba-body :deep(.say) {
    display: flow-root;
    max-width: 540px;
    margin: 12px 0 8px;
    padding: 15px 18px 10px;
    border-radius: 18px 18px 18px 4px;
    background: #dcf8d3;
    color: #12301c;
    font-size: 17px;
    line-height: 1.55;
}
.ba-body :deep(.say span) {
    display: block;
}
.ba-body :deep(.say button) {
    float: right;
    height: 40px;
    margin: 2px -8px 0 0;
    padding: 0 12px;
    border: 0;
    border-radius: 9px;
    background: none;
    color: #0c5a34;
    font: 600 14.5px/1 var(--f);
    cursor: pointer;
}
.ba-body :deep(.say button:hover) {
    background: rgba(12, 90, 52, 0.12);
}
.ba-body :deep(.say button:focus-visible) {
    outline: 2px solid #0c5a34;
    outline-offset: 1px;
}

.ba-share {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 12px;
    margin-top: 48px;
    padding-top: 30px;
    border-top: 1px solid var(--p-line);
}
.ba-share h2 {
    width: 100%;
    margin: 0 0 4px;
    font: 650 23px/1.2 var(--fp);
    font-stretch: 88%;
}
.ba-share .wa {
    background: #128043;
    color: #fff;
}
.ba-share .wa:hover {
    background: #0e6c38;
}
.ba-share svg {
    width: 21px;
}
.ba-more {
    padding-bottom: 72px;
}
.ba-more .dk-h2 {
    margin-bottom: 18px;
    font-size: clamp(24px, 2.1vw, 30px);
    line-height: 1.12;
}
.deva .ba-more .dk-h2.dk-h2 {
    font-size: clamp(22px, 1.9vw, 27px);
    line-height: 1.3;
}
.ba-more ul {
    margin: 0;
    padding: 0;
    list-style: none;
}
.ba-back:focus-visible,
.ba-side a:focus-visible,
.ba-share .dk-btn:focus-visible {
    outline: 2px solid var(--mari);
    outline-offset: 3px;
}

@media (max-width: 1099px) {
    .ba-head__in {
        grid-template-columns: minmax(0, 1fr) minmax(0, 290px);
        gap: 28px 36px;
    }
    /* short guides need no contents list on a small screen */
    .ba-side {
        display: none;
    }
    .ba-main {
        grid-template-columns: minmax(0, 700px);
        justify-content: center;
    }
}
@media (max-width: 799px) {
    .ba-head__in {
        grid-template-columns: minmax(0, 1fr) minmax(0, 250px);
        padding-top: 14px;
    }
    .ba-head__txt {
        padding-bottom: 24px;
    }
    .ba-back {
        margin-bottom: 4px;
    }
    .ba-main {
        padding-top: 70px;
        padding-bottom: 60px;
    }
    .ba-read {
        top: 71px;
    }
    .ba-body {
        font-size: 17px;
    }
    .ba-body :deep(> p:first-child) {
        font-size: 18.5px;
    }
    .ba-body :deep(h2) {
        margin-top: 34px;
        font-size: 25px;
    }
    .deva .ba-body :deep(h2) {
        font-size: 22.5px;
    }
    .ba-share .dk-btn {
        flex: 1 1 100%;
    }
    .ba-more {
        padding-bottom: 60px;
    }
}
@media (max-width: 639px) {
    .ba-head__in {
        grid-template-columns: minmax(0, 1fr);
        gap: 0;
    }
    .ba-head__txt {
        padding-bottom: 18px;
    }
    /* a lower picture on a phone, so the text starts on the first screen */
    .ba .ba-cover {
        aspect-ratio: 1.7;
    }
}
</style>
