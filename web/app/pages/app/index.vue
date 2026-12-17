<script setup lang="ts">
// Home: what the owner should do today (GET today), then a short look at the website, new
// enquiries, reviews and this week's posts. Real data only; empty cards invite the next step.
definePageMeta({ layout: 'app', title: 'common.nav.home' });

type Todo = { key: string; kind: string; title: string; detail: string; count: number; action: { label: string; to: string }; tone: 'urgent' | 'normal' | 'done' };
type Today = {
    greeting_name: string;
    date: string;
    todo: Todo[];
    week: { enquiries: number; calls: number; chats: number; views: number; new_contacts: number };
    site: { url: string; published: boolean; views_7d: number };
    next_occasion: { name: string; date: string; days: number } | null;
};

const auth = useAuth();
const api = useApi();
const toast = useToast();
const { t, locale } = useI18n();
const origin = useRequestURL().origin;

const { data, pending, error, refresh } = useApiData<Today>('home-today', 'today', { watch: [locale] });

// The side cards load on their own so the to-do list shows first; each fails quietly.
const enq = useApiData<any>('home-enquiries', 'enquiries', { query: () => ({ status: 'new', per_page: 5 }), lazy: true, watch: [locale] });
const fb = useApiData<any>('home-feedback', 'feedback', { query: () => ({ per_page: 5 }), lazy: true });
const weekFrom = isoDate();
const weekTo = isoDate(new Date(Date.now() + 6 * 864e5));
const posts = useApiData<any>('home-week-posts', 'content', { query: () => ({ from: weekFrom, to: weekTo, limit: 30 }), lazy: true });

const shop = computed(() => auth.shop);
const name = computed(() => data.value?.greeting_name || auth.user?.first_name || '');
const dateLine = computed(() => {
    const d = data.value?.date ? new Date(data.value.date + 'T12:00:00') : new Date();
    return d.toLocaleDateString(dateLocale(), { weekday: 'long', day: 'numeric', month: 'long' });
});

// ---------- what to do today ----------
const ICON: Record<string, string> = {
    chat: 'M4 20l1.3-3.9A8 8 0 1 1 8 19z',
    phone: 'M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2',
    share: 'M18 8a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM6 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM18 22a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM8.6 13.5l6.8 4M15.4 6.5l-6.8 4',
    gift: 'M4 11h16v10H4zM3 7h18v4H3zM12 7v14M12 7c-1.5-3-5-3.5-5-1.2C7 7 9 7 12 7zM12 7c1.5-3 5-3.5 5-1.2C17 7 15 7 12 7z',
    flag: 'M5 21V4M5 4h11l-2 4 2 4H5',
    star: 'M12 3.5l2.6 5.4 5.9.8-4.3 4.1 1 5.8L12 16.9 6.8 19.6l1-5.8L3.5 9.7l5.9-.8z',
    globe: 'M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18z',
    calendar: 'M4 5h16v16H4zM4 10h16M8 3v4M16 3v4',
    check: 'M5 12.5l4.5 4.5L19 7.5',
    plus: 'M12 5v14M5 12h14',
    open: 'M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5',
    copy: 'M9 9h11v11H9zM5 15H4V4h11v1',
    arrow: 'M9 5l7 7-7 7',
};
const KIND: Record<string, { icon: string; color: string }> = {
    enquiries_new: { icon: 'chat', color: 'wa' },
    follow_ups: { icon: 'phone', color: 'blue' },
    posts_ready: { icon: 'share', color: 'acc' },
    birthdays: { icon: 'gift', color: 'rose' },
    festival: { icon: 'flag', color: 'amber' },
    feedback_low: { icon: 'star', color: 'rose' },
    site_incomplete: { icon: 'globe', color: 'violet' },
    plan_month: { icon: 'calendar', color: 'blue' },
    ask_reviews: { icon: 'star', color: 'green' },
};

const newEnquiries = computed<any[]>(() => enq.data.value?.data || []);
const fbSummary = computed(() => fb.data.value?.summary || null);

const todos = computed<Todo[]>(() => {
    const list = [...(data.value?.todo || [])];
    // A gentle extra when the day is light: ask happy customers for a review (from real feedback counts).
    const open = list.filter((x) => x.tone !== 'done').length;
    if (data.value && fbSummary.value && fbSummary.value.last_30d < 3 && !list.some((x) => x.kind === 'feedback_low') && open < 4) {
        list.push({
            key: 'ask_reviews',
            kind: 'ask_reviews',
            title: t('home.today.askReviews.title'),
            detail: t('home.today.askReviews.detail'),
            count: 0,
            action: { label: t('home.today.askReviews.action'), to: '/app/reviews' },
            tone: 'normal',
        });
    }
    return list;
});
const openTodos = computed(() => todos.value.filter((x) => x.tone !== 'done'));
const urgent = computed(() => todos.value.filter((x) => x.tone === 'urgent').length);
const status = computed(() => {
    if (!data.value) return pending.value ? t('home.today.status.loading') : '';
    if (urgent.value) return t('home.today.status.urgent', { n: urgent.value }, urgent.value);
    if (openTodos.value.length) return t('home.today.status.open', { n: openTodos.value.length }, openTodos.value.length);
    return t('home.today.status.allDone');
});

const SHOWN = 4;
const showAll = ref(false);
const visibleTodos = computed(() => (showAll.value ? todos.value : todos.value.slice(0, SHOWN)));

// One new enquiry: the card's button opens WhatsApp straight to that person.
const singleEnquiry = (x: Todo) => (x.kind === 'enquiries_new' && x.count === 1 && newEnquiries.value[0]?.whatsapp_link ? newEnquiries.value[0] : null);
const btnClass = (x: Todo) => (x.tone === 'done' ? 'bs' : x.kind === 'enquiries_new' ? 'wa' : x.tone === 'urgent' ? 'bp' : 'soft');

async function setEnquiry(e: any, status: 'replied' | 'new') {
    try {
        await api(`enquiries/${e.id}`, { method: 'PATCH', body: { status } });
        await Promise.all([refresh(), enq.refresh()]);
        if (status === 'replied') toast.ok(t('home.today.replied', { name: e.name }), { label: t('home.today.undo'), run: () => setEnquiry(e, 'new') });
    } catch (err: any) {
        toast.error(err.message);
    }
}
function replied(e: any) {
    // The chat opens in a new tab; mark the enquiry as answered so it leaves the list.
    setTimeout(() => setEnquiry(e, 'replied'), 400);
}

// ---------- website ----------
const site = computed(() => data.value?.site);
const siteLink = computed(() => (site.value?.url ? origin + site.value.url : ''));
const siteShort = computed(() => siteLink.value.replace(/^https?:\/\//, ''));
const taps = computed(() => (data.value ? data.value.week.calls + data.value.week.chats : 0));
const shareWa = computed(() => 'https://wa.me/?text=' + encodeURIComponent(t('home.today.site.shareText', { name: shop.value?.name || '', url: siteLink.value })));
async function copyLink() {
    try {
        await navigator.clipboard.writeText(siteLink.value);
        toast.ok(t('home.today.site.copied'));
    } catch {
        toast.info(siteLink.value);
    }
}

// ---------- reviews ----------
const reviews = computed<any[]>(() => (fb.data.value?.data || []).slice(0, 2));
const starRow = (r: number) => [1, 2, 3, 4, 5].map((i) => i <= Math.round(r));

// ---------- this week's posts ----------
const weekPosts = computed<any[]>(() => (posts.data.value?.data || []).filter((x: any) => x.status !== 'skipped'));
const nextPost = computed(() => {
    const now = Date.now();
    return weekPosts.value.find((x) => x.status !== 'posted' && new Date(x.scheduled_at).getTime() >= now - 12 * 36e5) || weekPosts.value[0] || null;
});
const POST_PILL: Record<string, string> = { draft: 'amber', ready: 'green', approved: 'blue', scheduled: 'blue', posted: 'green' };
const postWhen = (v: string) => {
    const d = new Date(v);
    const isToday = isoDate(d) === isoDate();
    return (isToday ? t('home.today.post.today') : d.toLocaleDateString(dateLocale(), { weekday: 'long' })) + ' · ' + time(d);
};
const occasion = computed(() => {
    const o = data.value?.next_occasion;
    if (!o || o.days > 30) return '';
    if (o.days <= 0) return t('home.today.post.occasionToday', { name: o.name });
    if (o.days === 1) return t('home.today.post.occasionTomorrow', { name: o.name });
    return t('home.today.post.occasionSoon', { name: o.name, n: o.days });
});
</script>

<template>
    <div class="o-page wide hm">
        <header class="hm-head rise">
            <span class="hm-shop">
                <span class="hm-shop__mark">{{ shop?.initials }}</span>
                <span>{{ shop?.name }}</span>
                <span class="hm-dot" aria-hidden="true"></span>
                <span>{{ dateLine }}</span>
            </span>
            <h1 class="o-title">{{ t('home.today.hello', { name }) }}</h1>
            <p class="o-sub" :class="{ 'hm-urgent': urgent }">{{ status }}</p>
        </header>

        <div v-if="error && !data" class="o-card pad hm-error" role="alert">
            <span class="o-bub rose"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 8v5M12 16.5h.01M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18z"></path></svg></span>
            <p class="o-text grow">{{ t('home.today.failed') }}</p>
            <button type="button" class="btn md bs" @click="refresh()">{{ t('common.load.retry') }}</button>
        </div>

        <div v-else class="hm-cols">
            <div class="hm-col">
                <!-- What to do today -->
                <section class="o-sec rise d1" :aria-label="t('home.today.todoHead')">
                    <div class="o-sec__head"><h2 class="o-h2">{{ t('home.today.todoHead') }}</h2></div>

                    <template v-if="pending && !data">
                        <div v-for="i in 3" :key="i" class="o-card td"><span class="o-skel" style="width: 42px; height: 42px"></span><span class="grow" style="display: flex; flex-direction: column; gap: 8px"><span class="o-skel" style="height: 16px; width: 55%"></span><span class="o-skel" style="height: 12px; width: 80%"></span></span></div>
                    </template>

                    <div v-else-if="!todos.length" class="o-card o-empty">
                        <span class="o-bub green"><svg viewBox="0 0 24 24" aria-hidden="true"><path :d="ICON.check"></path></svg></span>
                        <h3 class="o-h3">{{ t('home.today.allClear.title') }}</h3>
                        <p class="o-small">{{ t('home.today.allClear.text') }}</p>
                        <NuxtLink class="btn xl bp" to="/app/create"><svg class="i s" viewBox="0 0 24 24" aria-hidden="true"><path :d="ICON.plus"></path></svg>{{ t('home.today.allClear.action') }}</NuxtLink>
                    </div>

                    <template v-else>
                        <article v-for="x in visibleTodos" :key="x.key" class="o-card td" :class="['tone-' + x.tone, 'k-' + (KIND[x.kind]?.color || 'slate')]">
                            <span class="o-bub" :class="x.tone === 'done' ? 'green' : KIND[x.kind]?.color">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path :d="ICON[x.tone === 'done' ? 'check' : KIND[x.kind]?.icon || 'arrow']"></path></svg>
                            </span>
                            <div class="td__main">
                                <span v-if="x.tone === 'urgent'" class="o-pill rose dot td__now">{{ t('home.today.nowTag') }}</span>
                                <h3 class="o-h3">{{ x.title }}</h3>
                                <p v-if="x.detail" class="o-small">{{ x.detail }}</p>
                            </div>
                            <a v-if="singleEnquiry(x)" class="btn xl wa td__btn" :href="singleEnquiry(x).whatsapp_link" target="_blank" rel="noopener" @click="replied(singleEnquiry(x))">
                                <svg class="i s" viewBox="0 0 24 24" aria-hidden="true"><path :d="ICON.chat"></path></svg>{{ t('home.today.replyWa') }}
                            </a>
                            <NuxtLink v-else class="btn xl td__btn" :class="btnClass(x)" :to="x.action.to">{{ x.action.label }}</NuxtLink>
                        </article>
                        <button v-if="todos.length > SHOWN" type="button" class="btn md bg hm-more" @click="showAll = !showAll">
                            {{ showAll ? t('home.today.showLess') : t('home.today.showMore', { n: todos.length - SHOWN }) }}
                        </button>
                    </template>
                </section>

                <!-- This week's posts -->
                <section class="o-card hc rise d3">
                    <div class="hc__head">
                        <span class="o-bub sm acc"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h16v14H4zM4 15l4.5-4.5L13 15l2.5-2.5L20 17M15 9h.01"></path></svg></span>
                        <h2 class="o-h3 grow">{{ t('home.today.post.head') }}</h2>
                        <span v-if="weekPosts.length" class="o-small">{{ t('home.today.post.count', { n: weekPosts.length }) }}</span>
                    </div>
                    <div v-if="posts.pending.value && !posts.data.value" class="hc__body"><span class="o-skel" style="height: 120px"></span></div>
                    <div v-else-if="nextPost" class="hc__body hp">
                        <NuxtLink class="hp__card" :to="`/app/studio/editor?id=${nextPost.id}`" :aria-label="nextPost.hook || nextPost.title">
                            <PostCard :item="nextPost" ratio="4:5" short style="font-size: 6.2px" />
                        </NuxtLink>
                        <div class="hp__main">
                            <span class="o-pill dot" :class="POST_PILL[nextPost.status]">{{ t('home.today.post.status.' + nextPost.status) }}</span>
                            <p class="o-h3 hp__hook" :lang="nextPost.language">{{ nextPost.hook || nextPost.title }}</p>
                            <p class="o-small">{{ nextPost.type_label }} · {{ postWhen(nextPost.scheduled_at) }}</p>
                            <p v-if="occasion" class="o-small hp__occ">
                                <svg viewBox="0 0 24 24" aria-hidden="true" class="i s"><path :d="ICON.flag"></path></svg>{{ occasion }}
                            </p>
                            <NuxtLink class="btn md soft hp__btn" to="/app/posts">{{ t('home.today.post.see') }}<svg class="i s arr" viewBox="0 0 24 24" aria-hidden="true"><path :d="ICON.arrow"></path></svg></NuxtLink>
                        </div>
                    </div>
                    <div v-else class="hc__body hc__empty">
                        <p class="o-text"><b>{{ t('home.today.post.emptyTitle') }}</b></p>
                        <p class="o-small">{{ occasion ? occasion + ' · ' : '' }}{{ t('home.today.post.emptyText') }}</p>
                        <NuxtLink class="btn md bp" to="/app/create"><svg class="i s" viewBox="0 0 24 24" aria-hidden="true"><path :d="ICON.plus"></path></svg>{{ t('home.today.post.make') }}</NuxtLink>
                    </div>
                </section>
            </div>

            <div class="hm-col">
                <!-- Website -->
                <section class="o-card hc rise d2">
                    <div class="hc__head">
                        <span class="o-bub sm violet"><svg viewBox="0 0 24 24" aria-hidden="true"><path :d="ICON.globe"></path></svg></span>
                        <h2 class="o-h3 grow">{{ t('home.today.site.head') }}</h2>
                        <span v-if="site" class="o-pill dot" :class="site.published ? 'green' : 'amber'">{{ site.published ? t('home.today.site.live') : t('home.today.site.notLive') }}</span>
                    </div>
                    <div v-if="!site" class="hc__body"><span class="o-skel" style="height: 64px"></span></div>
                    <div v-else-if="site.published" class="hc__body">
                        <a class="hs__url" :href="site.url" target="_blank" rel="noopener">{{ siteShort }}<svg class="i s" viewBox="0 0 24 24" aria-hidden="true"><path :d="ICON.open"></path></svg></a>
                        <div v-if="site.views_7d || taps" class="hs__stats">
                            <div><b>{{ num(site.views_7d) }}</b><span>{{ t('home.today.site.visits') }}</span></div>
                            <div><b>{{ num(taps) }}</b><span>{{ t('home.today.site.taps') }}</span></div>
                        </div>
                        <p v-else class="o-small">{{ t('home.today.site.noVisits') }}</p>
                        <div class="o-actions">
                            <a class="btn md wa grow" :href="shareWa" target="_blank" rel="noopener"><svg class="i s" viewBox="0 0 24 24" aria-hidden="true"><path :d="ICON.chat"></path></svg>{{ t('home.today.site.share') }}</a>
                            <button type="button" class="btn md soft ib-md" :aria-label="t('home.today.site.copy')" :title="t('home.today.site.copy')" @click="copyLink"><svg class="i s" viewBox="0 0 24 24" aria-hidden="true"><path :d="ICON.copy"></path></svg></button>
                        </div>
                    </div>
                    <div v-else class="hc__body">
                        <p class="o-small">{{ t('home.today.site.notLiveText') }}</p>
                        <NuxtLink class="btn md bp" to="/app/website" style="align-self: flex-start">{{ t('home.today.site.finish') }}<svg class="i s arr" viewBox="0 0 24 24" aria-hidden="true"><path :d="ICON.arrow"></path></svg></NuxtLink>
                    </div>
                </section>

                <!-- New enquiries -->
                <section class="o-card hc rise d3">
                    <div class="hc__head">
                        <span class="o-bub sm wa"><svg viewBox="0 0 24 24" aria-hidden="true"><path :d="ICON.chat"></path></svg></span>
                        <h2 class="o-h3 grow">{{ t('home.today.enq.head') }}</h2>
                        <span v-if="newEnquiries.length" class="o-count">{{ enq.data.value?.summary?.new ?? newEnquiries.length }}</span>
                    </div>
                    <div v-if="enq.pending.value && !enq.data.value" class="hc__body"><span class="o-skel" style="height: 48px"></span></div>
                    <div v-else-if="enq.error.value" class="hc__body hc__empty">
                        <p class="o-small">{{ t('home.today.enq.failed') }}</p>
                        <button type="button" class="btn md soft" @click="enq.refresh()">{{ t('common.load.retry') }}</button>
                    </div>
                    <div v-else-if="newEnquiries.length" class="o-list">
                        <div v-for="e in newEnquiries.slice(0, 3)" :key="e.id" class="o-item he">
                            <span class="o-av sm">{{ (e.name || '?').trim().charAt(0).toUpperCase() }}</span>
                            <div class="o-item__main">
                                <span class="o-item__title">{{ e.name }}</span>
                                <span class="o-item__sub">{{ e.message || e.product?.name || t('home.today.enq.noMessage') }} · {{ relative(e.created_at) }}</span>
                            </div>
                            <a v-if="e.whatsapp_link" class="btn wa-soft he__wa" :href="e.whatsapp_link" target="_blank" rel="noopener" :aria-label="t('home.today.enq.replyTo', { name: e.name })" :title="t('home.today.enq.replyTo', { name: e.name })" @click="replied(e)">
                                <svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path :d="ICON.chat"></path></svg>
                            </a>
                        </div>
                        <NuxtLink class="hc__foot" to="/app/customers?tab=enquiries">{{ t('home.today.enq.all') }}<svg class="o-chev" viewBox="0 0 24 24" aria-hidden="true"><path :d="ICON.arrow"></path></svg></NuxtLink>
                    </div>
                    <div v-else class="hc__body hc__empty">
                        <p class="o-text"><b>{{ t('home.today.enq.emptyTitle') }}</b></p>
                        <p class="o-small">{{ data?.week?.enquiries ? t('home.today.enq.weekDone', { n: data.week.enquiries }, data.week.enquiries) : t('home.today.enq.emptyText') }}</p>
                    </div>
                </section>

                <!-- Reviews -->
                <section class="o-card hc rise d4">
                    <div class="hc__head">
                        <span class="o-bub sm amber"><svg viewBox="0 0 24 24" aria-hidden="true"><path :d="ICON.star"></path></svg></span>
                        <h2 class="o-h3 grow">{{ t('home.today.rev.head') }}</h2>
                        <span v-if="fbSummary?.count" class="hr__avg"><b>{{ Number(fbSummary.average).toFixed(1) }}</b><svg viewBox="0 0 24 24" aria-hidden="true"><path :d="ICON.star"></path></svg><span class="o-small">{{ t('home.today.rev.count', { n: fbSummary.count }, fbSummary.count) }}</span></span>
                    </div>
                    <div v-if="fb.pending.value && !fb.data.value" class="hc__body"><span class="o-skel" style="height: 48px"></span></div>
                    <div v-else-if="reviews.length" class="o-list">
                        <div v-for="r in reviews" :key="r.id" class="o-item hr">
                            <div class="o-item__main">
                                <span class="hr__stars" :aria-label="t('home.today.rev.stars', { n: r.rating })">
                                    <svg v-for="(on, i) in starRow(r.rating)" :key="i" viewBox="0 0 24 24" :class="{ on }" aria-hidden="true"><path :d="ICON.star"></path></svg>
                                </span>
                                <span class="o-item__sub hr__text">{{ r.comment ? '“' + r.comment + '”' : t('home.today.rev.noComment') }}</span>
                                <span class="o-small">{{ r.name || r.customer?.name || t('home.today.rev.someone') }} · {{ relative(r.created_at) }}</span>
                            </div>
                        </div>
                        <NuxtLink class="hc__foot" to="/app/reviews">{{ t('home.today.rev.all') }}<svg class="o-chev" viewBox="0 0 24 24" aria-hidden="true"><path :d="ICON.arrow"></path></svg></NuxtLink>
                    </div>
                    <div v-else class="hc__body hc__empty">
                        <p class="o-text"><b>{{ t('home.today.rev.emptyTitle') }}</b></p>
                        <p class="o-small">{{ t('home.today.rev.emptyText') }}</p>
                        <NuxtLink class="btn md soft" to="/app/reviews">{{ t('home.today.rev.action') }}</NuxtLink>
                    </div>
                </section>
            </div>
        </div>
    </div>
</template>

<style scoped>
.hm-head {
    display: flex;
    flex-direction: column;
    gap: 8px;
}
.hm-shop {
    display: inline-flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
    font: 500 14px/1.3 var(--f);
    color: var(--ink-3);
}
.hm-shop__mark {
    width: 26px;
    height: 26px;
    border-radius: 8px;
    background: var(--ink);
    color: #fff;
    display: grid;
    place-items: center;
    font: 600 11px/1 var(--f);
}
.hm-shop > span:nth-child(2) {
    color: var(--ink-2);
    font-weight: 600;
}
.hm-dot {
    width: 4px;
    height: 4px;
    border-radius: 50%;
    background: var(--ink-4);
}
.hm-urgent {
    color: var(--o-rose);
    font-weight: 500;
}
.hm-error {
    display: flex;
    align-items: center;
    gap: 14px;
    flex-wrap: wrap;
}

.hm-cols {
    display: grid;
    grid-template-columns: minmax(0, 1.55fr) minmax(300px, 1fr);
    gap: 22px;
    align-items: start;
}
.hm-col {
    display: flex;
    flex-direction: column;
    gap: 22px;
    min-width: 0;
}

/* to-do cards */
.td {
    display: flex;
    align-items: center;
    gap: 16px;
    padding: 18px 20px;
    position: relative;
    overflow: hidden;
}
.td.tone-urgent::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    width: 4px;
    background: var(--o-rose);
}
.td.tone-done {
    background: #fbfdfb;
}
.td__main {
    flex: 1;
    min-width: 0;
    display: flex;
    flex-direction: column;
    gap: 4px;
    align-items: flex-start;
}
.td__now {
    height: 22px;
    font-size: 11.5px;
    margin-bottom: 2px;
}
.td__main .o-small {
    overflow-wrap: anywhere;
}
.td__btn {
    flex-shrink: 0;
    min-width: 150px;
}
.hm-more {
    align-self: flex-start;
}

/* small cards */
.hc {
    display: flex;
    flex-direction: column;
}
.hc__head {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 16px 20px 4px;
}
.hc__body {
    padding: 12px 20px 20px;
    display: flex;
    flex-direction: column;
    gap: 12px;
}
.hc__empty {
    align-items: flex-start;
    gap: 8px;
}
.hc__empty .btn {
    margin-top: 6px;
}
.hc > .o-list {
    margin-top: 8px;
}
.hc__foot {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    min-height: 48px;
    padding: 0 20px;
    border-top: 1px solid var(--line);
    font: 600 14px/1 var(--f);
    color: var(--ink-2);
    text-decoration: none;
}
.hc__foot:hover {
    background: #fafbfc;
    color: var(--ink);
}
.ib-md {
    width: 44px;
    padding: 0;
    flex-shrink: 0;
}
.o-actions .grow {
    flex: 1;
}

/* website */
.hs__url {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font: 500 14px/1.35 var(--f);
    color: var(--o-blue);
    text-decoration: none;
    overflow-wrap: anywhere;
}
.hs__url:hover {
    text-decoration: underline;
}
.hs__stats {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 10px;
}
.hs__stats > div {
    background: var(--o-slate-bg);
    border-radius: 12px;
    padding: 12px 14px;
    display: flex;
    flex-direction: column;
    gap: 4px;
}
.hs__stats b {
    font: 650 24px/1 var(--fp);
    color: var(--ink);
    font-variant-numeric: tabular-nums;
}
.hs__stats span {
    font: 500 12.5px/1.3 var(--f);
    color: var(--ink-3);
}

/* enquiries */
.he {
    min-height: 64px;
    padding: 10px 20px;
}
.he__wa {
    width: 44px;
    height: 44px;
    padding: 0;
    border-radius: 12px;
    flex-shrink: 0;
}

/* reviews */
.hr__avg {
    display: inline-flex;
    align-items: center;
    gap: 4px;
}
.hr__avg b {
    font: 650 16px/1 var(--f);
}
.hr__avg svg {
    width: 15px;
    height: 15px;
    fill: #f2a007;
    stroke: #f2a007;
    margin-right: 4px;
}
.hr {
    padding: 12px 20px;
}
.hr__stars {
    display: inline-flex;
    gap: 2px;
}
.hr__stars svg {
    width: 15px;
    height: 15px;
    fill: var(--line);
    stroke: none;
}
.hr__stars svg.on {
    fill: #f2a007;
}
.hr__text {
    color: var(--ink-2);
}

/* this week's post */
.hp {
    flex-direction: row;
    align-items: flex-start;
    gap: 16px;
}
.hp__card {
    flex: 0 0 120px;
    width: 120px;
    display: block;
    border-radius: 10px;
    box-shadow: 0 6px 18px rgba(15, 23, 42, 0.12);
    transition: transform 0.2s var(--ease);
}
.hp__card:hover {
    transform: translateY(-2px);
}
.hp__main {
    flex: 1;
    min-width: 0;
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 8px;
}
.hp__hook {
    display: -webkit-box;
    -webkit-line-clamp: 3;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
.hp__occ {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    color: var(--o-amber);
    font-weight: 500;
}
.hp__btn {
    margin-top: 4px;
}

@media (max-width: 1099px) {
    .hm-cols {
        grid-template-columns: minmax(0, 1fr);
    }
}
@media (max-width: 599px) {
    .td {
        flex-wrap: wrap;
        padding: 16px;
        gap: 12px 14px;
        align-items: flex-start;
    }
    .td__btn {
        width: 100%;
        min-width: 0;
    }
    .hc__head {
        padding: 14px 16px 2px;
    }
    .hc__body {
        padding: 12px 16px 16px;
    }
    .he,
    .hr {
        padding-left: 16px;
        padding-right: 16px;
    }
    .hc__foot {
        padding: 0 16px;
    }
    .hp__card {
        flex-basis: 104px;
        width: 104px;
    }
}
</style>
