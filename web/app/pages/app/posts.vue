<script setup lang="ts">
// Posts: one place for social posts and stories. Ready to share (finished picture), Coming up
// (planned by date, festivals included) and Shared. Data: GET content, GET occasions;
// actions: POST content/{id}/design (make the picture, free), content/{id}/publish (marks it
// shared; charges a planned piece's credits if not charged yet), content/{id}/skip (refunds).
definePageMeta({ layout: 'app', title: 'common.nav.posts' });

const { t, locale } = useI18n();
const api = useApi();
const auth = useAuth();
const toast = useToast();
const { confirm } = useConfirm();

// Social pieces only: messages, SMS, flyers and ads live in their own tools.
const SOCIAL = ['post', 'status', 'carousel', 'reel', 'google_post'];
const ACTIVE = ['draft', 'ready', 'approved', 'scheduled'];

const { data, pending, error, refresh } = useApiData<any>('posts-content', 'content', { query: () => ({ type: SOCIAL.join(','), limit: 500 }) });
const { data: occData } = useApiData<any>('posts-occasions', 'occasions', { lazy: true });

const items = ref<any[]>([]);
watch(
    () => data.value?.data,
    (v) => (items.value = v ? [...v] : []),
    { immediate: true },
);
function replace(item: any) {
    items.value = items.value.map((x) => (x.id === item.id ? { ...x, ...item } : x));
}

// Filter chips.
const filter = ref<'all' | 'post' | 'story'>('all');
const isStory = (it: any) => it.type === 'status';
const shown = computed(() => items.value.filter((it) => filter.value === 'all' || (filter.value === 'story' ? isStory(it) : !isStory(it))));

const startOfToday = () => {
    const d = new Date();
    d.setHours(0, 0, 0, 0);
    return d.getTime();
};
const dayKey = (v: string | null) => (v ? isoDate(new Date(v)) : '');
const past = (it: any) => !!it.scheduled_at && new Date(it.scheduled_at).getTime() < startOfToday();

const ready = computed(() =>
    shown.value
        .filter((it) => ACTIVE.includes(it.status) && ((it.design?.status === 'ready' && it.design?.url) || (it.design?.status === 'making' && !past(it))))
        .sort((a, b) => String(a.scheduled_at || '').localeCompare(String(b.scheduled_at || ''))),
);
const readyIds = computed(() => new Set(ready.value.map((x) => x.id)));
const upcoming = computed(() => shown.value.filter((it) => ACTIVE.includes(it.status) && !readyIds.value.has(it.id) && !past(it)));
const older = computed(() =>
    shown.value
        .filter((it) => ACTIVE.includes(it.status) && !readyIds.value.has(it.id) && past(it))
        .sort((a, b) => String(b.scheduled_at).localeCompare(String(a.scheduled_at))),
);
const shared = computed(() => shown.value.filter((it) => it.status === 'posted').sort((a, b) => String(b.posted_at || '').localeCompare(String(a.posted_at || ''))));
const sharedLimit = ref(8);

// Festivals coming in the next 30 days that have nothing planned yet.
const festivals = computed<any[]>(() => {
    const planned = new Set(items.value.filter((x) => x.occasion?.id).map((x) => x.occasion.id));
    return (occData.value?.data || [])
        .filter((o: any) => o.kind !== 'season' && o.days_away >= 0 && o.days_away <= 30 && !planned.has(o.id))
        .map((o: any) => ({ ...o, label: o['name_' + locale.value] || o.name, when: o.starts_on + 'T09:00:00' }));
});

// Coming up grouped by day, festivals placed on their day.
const groups = computed(() => {
    const map = new Map<string, { key: string; label: string; posts: any[]; fests: any[] }>();
    const add = (key: string) => {
        if (!map.has(key)) map.set(key, { key, label: key ? dayLabel(key) : t('posts.noDate'), posts: [], fests: [] });
        return map.get(key)!;
    };
    for (const it of upcoming.value) add(dayKey(it.scheduled_at)).posts.push(it);
    for (const f of festivals.value) add(f.starts_on).fests.push(f);
    return [...map.values()].sort((a, b) => (a.key || '9999').localeCompare(b.key || '9999'));
});
// Show the next few days first; the rest opens on request.
const dayLimit = ref(5);
const visibleGroups = computed(() => groups.value.slice(0, dayLimit.value));
function dayLabel(key: string) {
    const d = new Date(key + 'T00:00:00');
    const days = Math.round((d.getTime() - startOfToday()) / 86400000);
    if (days === 0) return t('posts.today');
    if (days === 1) return t('posts.tomorrow');
    return d.toLocaleDateString(dateLocale(), { weekday: 'long', day: 'numeric', month: 'short' });
}
const upcomingCount = computed(() => upcoming.value.length + festivals.value.length);

// Credits a piece will use when it is shared (planned pieces are charged when they go out).
const usesCredits = (it: any) => (it.status === 'draft' && it.source !== 'manual' ? it.credits || 0 : 0);

// Busy state per item.
const busy = ref<Record<number, boolean>>({});
function moneyError(e: any) {
    if (e.code === 'insufficient_credits') toast.error(e.message, { label: t('posts.topUp'), run: () => navigateTo('/app/settings?tab=billing') });
    else toast.error(e.message);
}

async function makePicture(it: any) {
    busy.value = { ...busy.value, [it.id]: true };
    try {
        const res = await api<any>(`content/${it.id}/design`, { method: 'POST' });
        replace(res.item);
        toast.info(t('posts.pictureStarted'));
    } catch (e: any) {
        toast.error(e.message);
    } finally {
        busy.value = { ...busy.value, [it.id]: false };
    }
}

async function skip(it: any) {
    const ok = await confirm({ title: t('posts.skipConfirm.title'), body: t('posts.skipConfirm.body'), confirm: t('posts.skipConfirm.ok') });
    if (!ok) return;
    busy.value = { ...busy.value, [it.id]: true };
    try {
        const res = await api<any>(`content/${it.id}/skip`, { method: 'POST' });
        auth.set(res.account);
        replace(res.item);
        toast.ok(t('posts.skipped'));
    } catch (e: any) {
        toast.error(e.message);
    } finally {
        busy.value = { ...busy.value, [it.id]: false };
    }
}

// Share sheet.
const sharing = ref<any>(null);
async function onShared(channel: string) {
    const it = sharing.value;
    sharing.value = null;
    if (!it || it.status === 'posted') return;
    const ch = channel === 'whatsapp_chat' ? 'broadcast' : channel;
    try {
        const res = await api<any>(`content/${it.id}/publish`, { method: 'POST', body: { channels: [ch] } });
        auth.set(res.account);
        replace(res.item);
        toast.ok(t('posts.markedShared'), { label: t('posts.undo'), run: () => undo(res.item) });
    } catch (e: any) {
        moneyError(e);
    }
}
async function undo(it: any) {
    try {
        const res = await api<any>(`content/${it.id}/unpublish`, { method: 'POST' });
        auth.set(res.account);
        replace(res.item);
    } catch (e: any) {
        toast.error(e.message);
    }
}

// While pictures are being made, check every few seconds.
let timer: ReturnType<typeof setTimeout> | null = null;
const makingIds = computed(() => items.value.filter((x) => x.design?.status === 'making' && !past(x)).map((x) => x.id));
function poll() {
    if (timer) clearTimeout(timer);
    timer = null;
    if (!import.meta.client || !makingIds.value.length) return;
    timer = setTimeout(async () => {
        for (const id of makingIds.value) {
            try {
                const res = await api<any>(`content/${id}`);
                if (res.data.design?.status !== 'making') {
                    replace(res.data);
                    if (res.data.design?.status === 'ready') toast.ok(t('posts.pictureReady'));
                    else toast.error(t('posts.pictureFailed'));
                }
            } catch {
                // the next round tries again
            }
        }
        poll();
    }, 5000);
}
watch(() => makingIds.value.join(','), poll, { immediate: true });
onBeforeUnmount(() => timer && clearTimeout(timer));

const nothing = computed(() => !pending.value && !items.value.length);
</script>

<template>
    <div class="o-page wide">
        <div class="o-head">
            <div class="grow">
                <h1 class="o-title">{{ t('posts.title') }}</h1>
                <p class="o-sub">{{ t('posts.sub') }}</p>
            </div>
            <div class="o-actions">
                <NuxtLink class="btn bp xl" to="/app/create">
                    <svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"></path></svg>{{ t('posts.makeNew') }}
                </NuxtLink>
            </div>
        </div>

        <div class="o-tabs" role="group" :aria-label="t('posts.filterAria')">
            <button v-for="f in (['all', 'post', 'story'] as const)" :key="f" type="button" class="o-tab" :class="{ on: filter === f }" :aria-pressed="filter === f" @click="filter = f">{{ t(`posts.filter.${f}`) }}</button>
        </div>

        <LoadState v-if="error" :error="error" @retry="refresh" />
        <div v-else-if="pending && !items.length" class="o-grid ps-grid">
            <div v-for="n in 4" :key="n" class="o-skel" style="aspect-ratio: 4 / 6"></div>
        </div>

        <div v-else-if="nothing" class="o-card o-empty">
            <span class="o-bub acc"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h16v14H4zM4 15l4.5-4.5L13 15l2.5-2.5L20 17M15 8.5h.01"></path></svg></span>
            <p class="o-h3">{{ t('posts.empty.title') }}</p>
            <p class="o-small">{{ t('posts.empty.sub') }}</p>
            <NuxtLink class="btn bp xl" to="/app/create">{{ t('posts.makeNew') }}</NuxtLink>
        </div>

        <template v-else>
            <!-- Ready to share -->
            <section class="o-sec" aria-labelledby="ps-ready">
                <div class="o-sec__head">
                    <h2 id="ps-ready" class="o-h2">{{ t('posts.ready.title') }} <span v-if="ready.length" class="o-count acc">{{ ready.length }}</span></h2>
                </div>
                <div v-if="ready.length" class="o-grid ps-grid">
                    <PostsPostTile v-for="it in ready" :key="it.id" :item="it" mode="ready" :busy="busy[it.id]" @share="sharing = it" @skip="skip(it)" />
                </div>
                <div v-else class="o-card pad ps-none">
                    <span class="o-bub"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h16v14H4zM4 15l4.5-4.5L13 15l2.5-2.5L20 17"></path></svg></span>
                    <p class="o-text">{{ upcoming.length ? t('posts.ready.noneHint') : t('posts.ready.none') }}</p>
                </div>
            </section>

            <!-- Coming up -->
            <section class="o-sec" aria-labelledby="ps-up">
                <div class="o-sec__head">
                    <h2 id="ps-up" class="o-h2">{{ t('posts.upcoming.title') }} <span v-if="upcomingCount" class="o-count mute">{{ upcomingCount }}</span></h2>
                    <NuxtLink class="btn bg md" to="/app/studio/plan">{{ t('posts.upcoming.plan') }}</NuxtLink>
                </div>
                <p v-if="!groups.length" class="o-small">{{ t('posts.upcoming.none') }}</p>
                <div v-for="g in visibleGroups" :key="g.key" class="ps-day">
                    <h3 class="o-label ps-day__head">{{ g.label }}</h3>
                    <div class="o-grid ps-grid">
                        <article v-for="f in g.fests" :key="'f' + f.id" class="o-card acc ps-fest">
                            <span class="o-bub amber lg"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 21V4M5 4h11l-2 4 2 4H5"></path></svg></span>
                            <span class="o-label">{{ t('posts.fest.label') }}</span>
                            <p class="o-h3">{{ f.label }}</p>
                            <p class="o-small">{{ f.days_away === 0 ? t('posts.fest.today') : t('posts.fest.inDays', { n: f.days_away }) }}</p>
                            <NuxtLink class="btn bp md" style="margin-top: auto; justify-content: center" :to="{ path: '/app/create', query: { about: 'festival', occasion_id: f.id } }">{{ t('posts.fest.make') }}</NuxtLink>
                        </article>
                        <PostsPostTile v-for="it in g.posts" :key="it.id" :item="it" mode="upcoming" :busy="busy[it.id]" @picture="makePicture(it)" @share="sharing = it" @skip="skip(it)" />
                    </div>
                </div>

                <button v-if="groups.length > dayLimit" type="button" class="btn bs md" style="align-self: center" @click="dayLimit += 7">{{ t('posts.upcoming.more', { n: groups.length - dayLimit }) }}</button>

                <details v-if="older.length" class="o-card ps-older">
                    <summary class="ps-older__sum">
                        <span class="o-item__main"><span class="o-item__title">{{ t('posts.older.title', { n: older.length }) }}</span><span class="o-item__sub">{{ t('posts.older.sub') }}</span></span>
                        <svg class="o-chev" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9l6 6 6-6"></path></svg>
                    </summary>
                    <div class="o-list">
                        <div v-for="it in older" :key="it.id" class="o-item">
                            <PostCard :item="it" image ratio="1:1" style="font-size: 3.6px; width: 52px; flex-shrink: 0" />
                            <span class="o-item__main">
                                <span class="o-item__title" :lang="it.language">{{ it.hook }}</span>
                                <span class="o-item__sub">{{ day(it.scheduled_at) }} · {{ isStory(it) ? t('posts.kind.story') : t('posts.kind.post') }}</span>
                            </span>
                            <span class="o-item__side">
                                <NuxtLink class="btn soft md" :to="`/app/studio/editor?id=${it.id}`">{{ t('posts.use') }}</NuxtLink>
                                <button type="button" class="btn bg md" :disabled="busy[it.id]" @click="skip(it)">{{ t('posts.skip') }}</button>
                            </span>
                        </div>
                    </div>
                </details>
            </section>

            <!-- Shared -->
            <section class="o-sec" aria-labelledby="ps-shared">
                <div class="o-sec__head">
                    <h2 id="ps-shared" class="o-h2">{{ t('posts.shared.title') }} <span v-if="shared.length" class="o-count mute">{{ shared.length }}</span></h2>
                </div>
                <p v-if="!shared.length" class="o-small">{{ t('posts.shared.none') }}</p>
                <div v-else class="o-grid ps-grid">
                    <PostsPostTile v-for="it in shared.slice(0, sharedLimit)" :key="it.id" :item="it" mode="shared" @share="sharing = it" />
                </div>
                <button v-if="shared.length > sharedLimit" type="button" class="btn bs md" style="align-self: center" @click="sharedLimit += 12">{{ t('posts.shared.more', { n: shared.length - sharedLimit }) }}</button>
            </section>
        </template>

        <PostsShareSheet v-if="sharing" :item="sharing" :uses="usesCredits(sharing)" @close="sharing = null" @shared="onShared" />
    </div>
</template>

<style scoped>
.ps-grid {
    grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
}
.o-h2 {
    display: inline-flex;
    align-items: center;
    gap: 8px;
}
.ps-none {
    display: flex;
    align-items: center;
    gap: 14px;
}
.ps-day {
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.ps-day + .ps-day {
    margin-top: 6px;
}
.ps-day__head {
    font-size: 14px;
    color: var(--ink-2);
    margin: 0;
}
.ps-fest {
    padding: 18px;
    display: flex;
    flex-direction: column;
    gap: 8px;
    min-height: 260px;
}
.ps-older {
    overflow: hidden;
}
.ps-older__sum {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 14px 20px;
    min-height: 64px;
    cursor: pointer;
    list-style: none;
}
.ps-older__sum::-webkit-details-marker {
    display: none;
}
.ps-older[open] .ps-older__sum {
    border-bottom: 1px solid var(--line);
}
.ps-older[open] .ps-older__sum .o-chev {
    transform: rotate(180deg);
}
.ps-older .o-item:first-child {
    border-top: 0;
}
@media (max-width: 599px) {
    .ps-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }
    .ps-fest {
        padding: 14px;
        min-height: 0;
    }
    .ps-older .o-item {
        flex-wrap: wrap;
    }
    .ps-older .o-item__side {
        width: 100%;
        padding-left: 66px;
    }
    .ps-older .o-item__side .btn {
        flex: 1;
        justify-content: center;
    }
    .ps-older__sum {
        padding: 14px 16px;
    }
}
</style>
