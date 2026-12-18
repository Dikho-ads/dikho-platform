<script setup lang="ts">
// Admin: every blog guide, drafts included, newest change first.
definePageMeta({ layout: false });

type Row = {
    id: number;
    slug: string;
    topic: string;
    title: Record<'en' | 'hi' | 'mr', string>;
    status: 'draft' | 'published';
    published_at: string | null;
    updated_at: string | null;
};

const { t } = useI18n();
const auth = useAuth();
useHead(() => ({ title: t('public.admin.title'), titleTemplate: 'Dikho · %s', meta: [{ name: 'robots', content: 'noindex' }] }));

const api = useApi();
const { data, pending, error, refresh } = useAsyncData<{ data: Row[] }>('admin-blog', () => api<{ data: Row[] }>('admin/blog-posts'), {
    immediate: !!auth.user?.is_admin,
});
const rows = computed(() => data.value?.data ?? []);
</script>

<template>
    <AdminShell>
        <div class="abl__head">
            <h1 class="h-lg">{{ t('public.admin.title') }}</h1>
            <NuxtLink class="btn bp" to="/admin/blog/new">{{ t('public.admin.new') }}</NuxtLink>
        </div>

        <LoadState :pending="pending" :error="error" :empty="!rows.length" :rows="5" :empty-text="t('public.admin.empty')" @retry="refresh">
            <ul class="abl__list">
                <li v-for="r in rows" :key="r.id">
                    <NuxtLink class="abl__row" :to="`/admin/blog/${r.id}`">
                        <BlogCover :topic="r.topic" class="abl__thumb" />
                        <span class="abl__main">
                            <b class="abl__title">{{ r.title.en }}</b>
                            <span class="abl__slug">/blog/{{ r.slug }}</span>
                        </span>
                        <span class="abl__langs">
                            <span v-for="l in ['en', 'hi', 'mr']" :key="l" class="abl__lang" :class="{ on: r.title[l as 'en'] }">{{ l.toUpperCase() }}</span>
                        </span>
                        <span class="tag" :class="r.status === 'published' ? 'acc' : 'ghost'">{{ t(`public.admin.status.${r.status}`) }}</span>
                        <span v-if="r.updated_at" class="abl__date">{{ t('public.admin.updated', { date: day(r.updated_at) }) }}</span>
                    </NuxtLink>
                </li>
            </ul>
        </LoadState>
    </AdminShell>
</template>

<style scoped>
.abl__head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    margin-bottom: 20px;
}
.abl__list {
    margin: 0;
    padding: 0;
    list-style: none;
    border: 1px solid var(--line);
    border-radius: 14px;
    background: #fff;
    overflow: hidden;
}
.abl__list li + li {
    border-top: 1px solid var(--line);
}
.abl__row {
    display: grid;
    grid-template-columns: 88px minmax(0, 1fr) auto auto 150px;
    align-items: center;
    gap: 18px;
    padding: 12px 16px;
    color: inherit;
    text-decoration: none;
}
.abl__row:hover {
    background: var(--bg);
}
.abl__row:focus-visible {
    outline: 2px solid var(--ink);
    outline-offset: -2px;
}
.abl__thumb {
    border-radius: 8px;
}
.abl__main {
    display: flex;
    flex-direction: column;
    gap: 3px;
    min-width: 0;
}
.abl__title {
    font: 600 15px/1.35 var(--f);
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.abl__slug {
    color: var(--ink-3);
    font: 400 12.5px/1.3 var(--fm);
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.abl__langs {
    display: flex;
    gap: 4px;
}
.abl__lang {
    padding: 3px 6px;
    border-radius: 5px;
    font: 500 11px/1 var(--fm);
    color: var(--ink-4);
    background: var(--sunk);
    text-decoration: line-through;
}
.abl__lang.on {
    color: var(--ink);
    background: #e4ecfb;
    text-decoration: none;
}
.abl__date {
    color: var(--ink-3);
    font-size: 12.5px;
    text-align: right;
}
@media (max-width: 767px) {
    .abl__row {
        grid-template-columns: 64px minmax(0, 1fr) auto;
        gap: 12px;
    }
    .abl__langs,
    .abl__date {
        display: none;
    }
}
</style>
