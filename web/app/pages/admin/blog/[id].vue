<script setup lang="ts">
// Admin: write or edit one guide. /admin/blog/new creates; /admin/blog/{id} edits.
// English is required; Hindi and Marathi are optional (readers get English where they are empty).
definePageMeta({ layout: false });

type Lang = 'en' | 'hi' | 'mr';
type Texts = Record<Lang, string>;
type Post = {
    id: number;
    slug: string;
    topic: string;
    title: Texts;
    summary: Texts;
    body: Texts;
    reading_minutes: number;
    status: 'draft' | 'published';
    published_at: string | null;
    updated_at: string | null;
};

const LANGS: { code: Lang; name: string }[] = [
    { code: 'en', name: 'English' },
    { code: 'hi', name: 'हिन्दी' },
    { code: 'mr', name: 'मराठी' },
];
const TOPICS = ['google', 'whatsapp', 'reviews', 'festivals', 'marketing', 'general'];

const { t } = useI18n();
const route = useRoute();
const auth = useAuth();
const api = useApi();
const toast = useToast();
const { confirm } = useConfirm();

const id = computed(() => String(route.params.id));
const isNew = computed(() => id.value === 'new');
const isAdmin = computed(() => !!auth.user?.is_admin);

const empty = (): Texts => ({ en: '', hi: '', mr: '' });
const form = reactive({ slug: '', topic: 'general', reading_minutes: '' as string | number, title: empty(), summary: empty(), body: empty() });
const post = ref<Post | null>(null);
const slugTouched = ref(false);
const snapshot = () => JSON.stringify(form);
const saved = ref(snapshot());
const dirty = computed(() => snapshot() !== saved.value);

function fill(p: Post) {
    post.value = p;
    form.slug = p.slug;
    form.topic = p.topic;
    form.reading_minutes = p.reading_minutes;
    form.title = { ...p.title };
    form.summary = { ...p.summary };
    form.body = { ...p.body };
    slugTouched.value = true;
    saved.value = snapshot();
}

const { data, pending, error, refresh } = await useAsyncData<Post | null>(
    () => `admin-blog:${id.value}`,
    async () => (isNew.value ? null : (await api<{ data: Post }>(`admin/blog-posts/${encodeURIComponent(id.value)}`)).data),
    { immediate: isAdmin.value },
);
// Fill the form from the loaded guide on the server and in the browser alike, so both render the same.
watch(
    data,
    (p) => {
        if (p) fill(p);
    },
    { immediate: true },
);

useHead(() => ({
    title: isNew.value ? t('public.admin.new') : post.value?.title.en || t('public.admin.title'),
    titleTemplate: 'Dikho · %s',
    meta: [{ name: 'robots', content: 'noindex' }],
}));

// A new guide's web address follows its English title until someone types their own.
const slugify = (s: string) =>
    s
        .toLowerCase()
        .normalize('NFKD')
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '')
        .slice(0, 80)
        .replace(/-+$/, '');
watch(
    () => form.title.en,
    (title) => {
        if (isNew.value && !slugTouched.value) form.slug = slugify(title);
    },
);

const lang = ref<Lang>('en');
const mode = ref<'write' | 'preview'>('write');
const previewHtml = ref('');
const previewBusy = ref(false);
async function loadPreview() {
    previewBusy.value = true;
    try {
        previewHtml.value = (await api<{ html: string }>('admin/blog-posts/preview', { method: 'POST', body: { markdown: form.body[lang.value] } })).html;
    } catch (e) {
        toast.error(toApiError(e).message);
        mode.value = 'write';
    } finally {
        previewBusy.value = false;
    }
}
watch([mode, lang], () => {
    if (mode.value === 'preview') loadPreview();
});

const busy = ref<'' | 'save' | 'status' | 'delete'>('');
const fail = ref<ApiError | null>(null);
const fieldError = (name: string) => fail.value?.field(name);

async function save(status?: 'draft' | 'published') {
    busy.value = status ? 'status' : 'save';
    fail.value = null;
    const body = {
        slug: form.slug.trim(),
        topic: form.topic,
        reading_minutes: form.reading_minutes === '' || form.reading_minutes === null ? null : Number(form.reading_minutes),
        title: form.title,
        summary: form.summary,
        body: form.body,
        ...(status ? { status } : {}),
    };
    try {
        if (isNew.value) {
            const res = await api<{ data: Post }>('admin/blog-posts', { method: 'POST', body });
            fill(res.data);
            toast.ok(status === 'published' ? t('public.admin.nowPublished') : t('public.admin.saved'));
            await navigateTo(`/admin/blog/${res.data.id}`, { replace: true });
            return;
        }
        const wasPublished = post.value?.status === 'published';
        const res = await api<{ data: Post }>(`admin/blog-posts/${post.value!.id}`, { method: 'PATCH', body });
        fill(res.data);
        if (status && (status === 'published') !== wasPublished) {
            toast.ok(status === 'published' ? t('public.admin.nowPublished') : t('public.admin.nowDraft'));
        } else {
            toast.ok(t('public.admin.saved'));
        }
    } catch (e) {
        fail.value = toApiError(e);
        if (fieldError('title.en') || fieldError('body.en')) lang.value = 'en';
        toast.error(fail.value.message);
    } finally {
        busy.value = '';
    }
}

async function remove() {
    if (!post.value) return;
    const ok = await confirm({ title: t('public.admin.confirmDelete.title'), body: t('public.admin.confirmDelete.body'), confirm: t('public.admin.delete'), danger: true });
    if (!ok) return;
    busy.value = 'delete';
    try {
        await api(`admin/blog-posts/${post.value.id}`, { method: 'DELETE' });
        saved.value = snapshot();
        toast.ok(t('public.admin.deleted'));
        await navigateTo('/admin/blog');
    } catch (e) {
        toast.error(toApiError(e).message);
    } finally {
        busy.value = '';
    }
}

// Unsaved text is easy to lose in a long guide, so leaving asks first.
onBeforeRouteLeave(async () => {
    if (!dirty.value || busy.value) return true;
    return await confirm({ title: t('public.admin.leave.title'), body: t('public.admin.leave.body'), confirm: t('public.admin.leave.confirm'), danger: true });
});
function onUnload(e: BeforeUnloadEvent) {
    if (dirty.value) e.preventDefault();
}
onMounted(() => window.addEventListener('beforeunload', onUnload));
onBeforeUnmount(() => window.removeEventListener('beforeunload', onUnload));

const published = computed(() => post.value?.status === 'published');
const hasText = (l: Lang) => !!(form.title[l] || form.body[l]);
</script>

<template>
    <AdminShell>
        <LoadState v-if="!isNew" :pending="pending && !post" :error="error" :rows="6" @retry="refresh" />

        <form v-if="isNew || post" class="abe" @submit.prevent="save()">
            <div class="abe__top">
                <NuxtLink class="abe__back" to="/admin/blog">
                    <svg width="16" height="16" viewBox="0 0 16 16" aria-hidden="true"><path d="M10 3 5 8l5 5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" /></svg>
                    {{ t('public.admin.title') }}
                </NuxtLink>
                <span v-if="post" class="tag" :class="published ? 'acc' : 'ghost'">{{ t(`public.admin.status.${post.status}`) }}</span>
                <span class="abe__sp"></span>
                <button v-if="post" type="button" class="btn bg abe__del" :disabled="!!busy" @click="remove">{{ t('public.admin.delete') }}</button>
                <button type="submit" class="btn bs" :disabled="!!busy || (!isNew && !dirty)">{{ isNew ? t('public.admin.save') : t('public.admin.saveChanges') }}</button>
                <button type="button" class="btn bp" :disabled="!!busy" @click="save(published ? 'draft' : 'published')">
                    {{ published ? t('public.admin.unpublish') : t('public.admin.publish') }}
                </button>
            </div>

            <div class="abe__grid">
                <section class="abe__card abe__content">
                    <div class="tabs abe__tabs" role="tablist">
                        <button v-for="l in LANGS" :key="l.code" type="button" role="tab" :class="{ on: lang === l.code }" :aria-selected="lang === l.code" :lang="l.code" @click="lang = l.code">
                            <span class="abe__dot" :class="{ on: hasText(l.code) }" aria-hidden="true"></span>{{ l.name }}
                        </button>
                    </div>
                    <p class="hint abe__lnote">{{ lang === 'en' ? t('public.admin.f.required') : t('public.admin.f.fallback') }}</p>

                    <div class="fld">
                        <label class="lab" for="b-title">{{ t('public.admin.f.title') }}</label>
                        <input id="b-title" v-model="form.title[lang]" class="in lg" maxlength="160" :lang="lang" :required="lang === 'en'" />
                        <span v-if="lang === 'en' && fieldError('title.en')" class="err">{{ fieldError('title.en') }}</span>
                    </div>

                    <div class="fld">
                        <label class="lab" for="b-sum">{{ t('public.admin.f.summary') }}</label>
                        <textarea id="b-sum" v-model="form.summary[lang]" class="in abe__ta abe__ta--sum" maxlength="300" rows="2" :lang="lang"></textarea>
                    </div>

                    <div class="fld">
                        <div class="abe__bodyhead">
                            <label class="lab" for="b-body">{{ t('public.admin.f.body') }}</label>
                            <div class="seg" role="group">
                                <button type="button" :class="{ on: mode === 'write' }" :aria-pressed="mode === 'write'" @click="mode = 'write'">{{ t('public.admin.write') }}</button>
                                <button type="button" :class="{ on: mode === 'preview' }" :aria-pressed="mode === 'preview'" @click="mode = 'preview'">{{ t('public.admin.preview') }}</button>
                            </div>
                        </div>
                        <textarea v-show="mode === 'write'" id="b-body" v-model="form.body[lang]" class="in abe__ta abe__ta--body" maxlength="30000" :lang="lang"></textarea>
                        <div v-if="mode === 'preview'" class="abe__preview" :lang="lang" :aria-busy="previewBusy">
                            <!-- eslint-disable-next-line vue/no-v-html -- HTML from our preview endpoint, raw HTML stripped -->
                            <div v-if="!previewBusy" class="abe__prose" v-html="previewHtml"></div>
                            <LoadState v-else :pending="true" :rows="5" />
                        </div>
                        <span class="hint">{{ t('public.admin.f.bodyHint') }}</span>
                        <span v-if="lang === 'en' && fieldError('body.en')" class="err">{{ fieldError('body.en') }}</span>
                    </div>
                </section>

                <aside class="abe__card abe__side">
                    <div class="fld">
                        <label class="lab" for="b-slug">{{ t('public.admin.f.slug') }}</label>
                        <div class="abe__slug">
                            <span>/blog/</span>
                            <input id="b-slug" v-model="form.slug" class="in" maxlength="120" pattern="[a-z0-9]+(-[a-z0-9]+)*" required spellcheck="false" autocapitalize="off" @input="slugTouched = true" />
                        </div>
                        <span v-if="fieldError('slug')" class="err">{{ fieldError('slug') }}</span>
                        <span v-else class="hint">{{ t('public.admin.f.slugHint') }}</span>
                    </div>

                    <div class="fld">
                        <label class="lab" for="b-topic">{{ t('public.admin.f.topic') }}</label>
                        <select id="b-topic" v-model="form.topic" class="in">
                            <option v-for="tp in TOPICS" :key="tp" :value="tp">{{ t(`public.blog.topic.${tp}`) }}</option>
                        </select>
                    </div>

                    <BlogCover :topic="form.topic" />

                    <div class="fld">
                        <label class="lab" for="b-min">{{ t('public.admin.f.minutes') }}</label>
                        <input id="b-min" v-model="form.reading_minutes" class="in" type="number" min="1" max="60" inputmode="numeric" />
                        <span v-if="fieldError('reading_minutes')" class="err">{{ fieldError('reading_minutes') }}</span>
                        <span v-else class="hint">{{ t('public.admin.f.minutesHint') }}</span>
                    </div>

                    <NuxtLink v-if="published && post && !dirty" class="btn bs abe__open" :to="`/blog/${post.slug}`" target="_blank">{{ t('public.admin.open') }}</NuxtLink>
                </aside>
            </div>
        </form>
    </AdminShell>
</template>

<style scoped>
.abe__top {
    position: sticky;
    top: 57px;
    z-index: 10;
    display: flex;
    align-items: center;
    gap: 8px;
    margin: -28px -24px 20px;
    padding: 12px 24px;
    background: rgba(248, 250, 252, 0.94);
    backdrop-filter: blur(6px);
    border-bottom: 1px solid var(--line);
}
.abe__back {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    margin-right: 6px;
    color: var(--ink-2);
    font: 500 13.5px/1 var(--f);
    text-decoration: none;
}
.abe__back:hover {
    color: var(--ink);
}
.abe__sp {
    flex: 1;
}
.abe__del {
    color: #b91c1c;
}
.abe__grid {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 300px;
    gap: 20px;
    align-items: start;
}
.abe__card {
    display: flex;
    flex-direction: column;
    gap: 18px;
    padding: 20px;
    border: 1px solid var(--line);
    border-radius: 14px;
    background: #fff;
}
.abe__side {
    position: sticky;
    top: 124px;
}
.abe__tabs {
    margin: -6px -4px 0;
}
.abe__dot {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    box-shadow: inset 0 0 0 1.5px var(--ink-4);
}
.abe__dot.on {
    background: var(--ok);
    box-shadow: none;
}
.abe__lnote {
    margin: -8px 0 0;
}
.abe__ta {
    height: auto;
    padding: 10px 12px;
    line-height: 1.6;
    resize: vertical;
}
.abe__ta--sum {
    min-height: 64px;
}
.abe__ta--body {
    min-height: 460px;
    font-size: 15px;
    line-height: 1.7;
}
.abe__bodyhead {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
}
.abe__preview {
    min-height: 460px;
    padding: 6px 18px;
    border: 1px solid var(--line-2);
    border-radius: 8px;
    background: var(--bg);
}
.abe__prose {
    font-size: 16.5px;
    line-height: 1.75;
    color: #1e293b;
}
.abe__prose :deep(h2) {
    margin: 28px 0 8px;
    font: 700 22px/1.3 var(--fp);
    color: var(--ink);
}
.abe__prose :deep(h3) {
    margin: 22px 0 6px;
    font: 650 18px/1.35 var(--f);
}
.abe__prose :deep(p),
.abe__prose :deep(ul),
.abe__prose :deep(ol) {
    margin: 0 0 14px;
}
.abe__prose :deep(ul),
.abe__prose :deep(ol) {
    padding-left: 1.35em;
}
.abe__prose :deep(ul) {
    list-style: disc;
}
.abe__prose :deep(ol) {
    list-style: decimal;
}
.abe__prose :deep(blockquote) {
    margin: 18px 0;
    padding-left: 16px;
    border-left: 4px solid #ffd23f;
}
.abe__prose :deep(a) {
    color: #1d3a8a;
}
.abe__slug {
    display: flex;
    align-items: center;
    border: 1px solid var(--line-2);
    border-radius: 8px;
    background: var(--card);
}
.abe__slug:focus-within {
    border-color: var(--ink);
    box-shadow: 0 0 0 3px rgba(15, 23, 42, 0.07);
}
.abe__slug span {
    padding-left: 12px;
    color: var(--ink-3);
    font: 400 13px/1 var(--fm);
}
.abe__slug .in {
    border: 0;
    padding-left: 2px;
    box-shadow: none;
    font-family: var(--fm);
    font-size: 13px;
}
.abe__open {
    align-self: flex-start;
}
@media (max-width: 899px) {
    .abe__grid {
        grid-template-columns: 1fr;
    }
    .abe__side {
        position: static;
        order: -1;
    }
}
@media (max-width: 639px) {
    .abe__top {
        top: 0;
        margin: -20px -14px 16px;
        padding: 10px 14px;
        flex-wrap: wrap;
    }
    .abe__top .abe__sp {
        flex-basis: 100%;
        height: 0;
    }
    .abe__ta--body,
    .abe__preview {
        min-height: 360px;
    }
}
</style>
