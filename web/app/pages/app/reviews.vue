<script setup lang="ts">
// Reviews: every rating customers left (website form, QR card), good or bad. Average on top, a card to ask for more
// reviews, then the list with three filters. Low ratings can get a private note and be marked handled; the owner
// only chooses what shows on the website, the list here always keeps everything.
definePageMeta({ layout: 'app', title: 'common.nav.reviews' });

type Filter = 'all' | 'attention' | 'new';
type ListRes = { data: any[]; meta: { current_page: number; last_page: number; total: number }; summary: { count: number; average: number; last_30d: number; unresolved: number } };
type Links = { feedback_url: string; google_review_url: string | null; qr_url: string };

const { t } = useI18n();
const api = useApi();
const auth = useAuth();
const toast = useToast();

const filter = ref<Filter>('all');
const items = ref<any[]>([]);
const summary = ref<ListRes['summary'] | null>(null);
const page = ref(1);
const lastPage = ref(1);
const loading = ref(true);
const failed = ref(false);
const more = ref(false);

async function load(p = 1) {
    if (p === 1) loading.value = true;
    else more.value = true;
    failed.value = false;
    try {
        const res = await api<ListRes>('feedback', { query: { per_page: 100, page: p } });
        items.value = p === 1 ? res.data : [...items.value, ...res.data];
        summary.value = res.summary;
        page.value = res.meta.current_page;
        lastPage.value = res.meta.last_page;
    } catch {
        failed.value = true;
    } finally {
        loading.value = false;
        more.value = false;
    }
}
const { data: links } = useAsyncData<Links | null>('reviews:links', () => api<Links>('feedback/links').catch(() => null), { lazy: true, server: false });
onMounted(() => load());

const lang = computed(() => {
    const l = auth.shop?.languages?.[0];
    return (l === 'hi' || l === 'mr' ? l : 'en') as 'en' | 'hi' | 'mr';
});
const shopName = computed(() => {
    const s: any = auth.shop;
    return (lang.value !== 'en' && s?.name_local) || s?.name || '';
});

const weekAgo = () => Date.now() - 7 * 86400000;
const shown = computed(() => {
    if (filter.value === 'attention') return items.value.filter((i) => i.rating <= 3 && !i.resolved_at);
    if (filter.value === 'new') return items.value.filter((i) => new Date(i.created_at).getTime() >= weekAgo());
    return items.value;
});
const attention = computed(() => summary.value?.unresolved ?? 0);
const newCount = computed(() => items.value.filter((i) => new Date(i.created_at).getTime() >= weekAgo()).length);
const average = computed(() => summary.value?.average ?? 0);

const WA: Record<'en' | 'hi' | 'mr', string> = {
    en: 'Namaste {name} ji, {shop} se baat kar rahe hain. Aapka feedback mila, shukriya! Hum aapki baat sunna chahte hain.',
    hi: 'नमस्ते {name} जी, {shop} से बात कर रहे हैं। आपका फ़ीडबैक मिला, धन्यवाद! हम आपकी बात सुनना चाहते हैं।',
    mr: 'नमस्कार {name}, {shop} मधून बोलतोय. तुमचा अभिप्राय मिळाला, धन्यवाद! आम्हाला तुमचं म्हणणं ऐकायचं आहे.',
};
function waFor(i: any): string | null {
    const raw = i.phone || null;
    const p = raw ? String(raw).replace(/\D/g, '').slice(-10) : '';
    if (p.length !== 10) return null;
    const first = (i.name || i.customer?.name || '').trim().split(/\s+/)[0] || '';
    return `https://wa.me/91${p}?text=${encodeURIComponent(WA[lang.value].replace('{name}', first).replace('{shop}', shopName.value).replace(/\s+,/, ','))}`;
}

async function patch(id: number, body: Record<string, any>) {
    try {
        const res = await api<{ data: any }>(`feedback/${id}`, { method: 'PATCH', body });
        const row = (res as any).data ?? res;
        items.value = items.value.map((i) => (i.id === id ? { ...i, ...row } : i));
        if ('reply' in body) toast.ok(t('reviews.reply.saved'));
    } catch {
        toast.error(t('reviews.saveFailed'));
    }
}
// keep the "needs attention" number right after a change
watch(items, () => {
    if (summary.value && items.value.length === summary.value.count) summary.value.unresolved = items.value.filter((i) => i.rating <= 3 && !i.resolved_at).length;
});

const empty = computed(() => ({
    all: ['title', 'text'],
    attention: ['attentionTitle', 'attentionText'],
    new: ['newTitle', 'newText'],
})[filter.value]);
</script>

<template>
    <div class="o-page rv">
        <header class="o-head">
            <div class="grow">
                <h1 class="o-title">{{ t('reviews.title') }}</h1>
                <p class="o-sub">{{ t('reviews.sub') }}</p>
            </div>
        </header>

        <div v-if="failed" class="o-card o-empty">
            <p class="o-text">{{ t('reviews.loadFailed') }}</p>
            <button type="button" class="btn lg bp" @click="load()">{{ t('reviews.retry') }}</button>
        </div>

        <template v-else>
            <section v-if="summary && summary.count" class="o-card rv__avg">
                <div class="rv__num">
                    <b>{{ average.toFixed(1) }}</b>
                    <span class="o-small">{{ t('reviews.avg.outOf') }}</span>
                </div>
                <div class="rv__meta">
                    <ReviewsReviewStars :rating="average" :size="26" />
                    <span class="o-text">{{ summary.count === 1 ? t('reviews.avg.countOne') : t('reviews.avg.count', { count: summary.count }) }}</span>
                    <span class="o-small">{{ t('reviews.avg.recent', { n: summary.last_30d }) }}</span>
                </div>
            </section>

            <button v-if="attention > 0 && filter !== 'attention'" type="button" class="rv__alert" @click="filter = 'attention'">
                <span>{{ attention === 1 ? t('reviews.attentionBannerOne') : t('reviews.attentionBanner', { n: attention }) }}</span>
                <b>{{ t('reviews.attentionShow') }}</b>
            </button>

            <ReviewsAskReviews
                v-if="links"
                :feedback-url="links.feedback_url"
                :google-url="links.google_review_url"
                :shop-name="shopName"
                :lang="lang"
            />

            <div class="o-tabs" role="tablist">
                <button v-for="f in (['all', 'attention', 'new'] as Filter[])" :key="f" type="button" role="tab" class="o-tab" :class="{ on: filter === f }" :aria-selected="filter === f" @click="filter = f">
                    {{ t(`reviews.filter.${f}`) }}
                    <span v-if="f === 'attention' && attention" class="o-count" :class="filter === f ? 'mute' : ''">{{ attention }}</span>
                    <span v-else-if="f === 'new' && newCount" class="o-count mute">{{ newCount }}</span>
                </button>
            </div>

            <div v-if="loading" class="o-card"><div class="rv__skel" v-for="n in 3" :key="n"></div></div>
            <div v-else-if="!shown.length" class="o-card o-empty">
                <h3 class="o-h3">{{ t(`reviews.empty.${empty![0]}`) }}</h3>
                <p class="o-text">{{ t(`reviews.empty.${empty![1]}`) }}</p>
            </div>
            <div v-else class="o-card rv__list" role="list">
                <ReviewsReviewCard v-for="i in shown" :key="i.id" :item="i" :wa-href="waFor(i)" @patch="patch" />
                <div v-if="page < lastPage" class="rv__more">
                    <button type="button" class="btn lg bs" :disabled="more" @click="load(page + 1)">{{ t('reviews.more') }}</button>
                </div>
            </div>
            <p class="o-small rv__hint">{{ t('reviews.showHint') }}</p>
        </template>
    </div>
</template>

<style scoped>
.rv { display: flex; flex-direction: column; gap: 16px; }
.rv__avg { display: flex; align-items: center; gap: 24px; padding: 20px 24px; }
.rv__num { display: flex; flex-direction: column; align-items: center; min-width: 84px; }
.rv__num b { font: 700 52px/1 var(--fp); letter-spacing: -.03em; font-variant-numeric: tabular-nums; }
.rv__meta { display: flex; flex-direction: column; gap: 4px; }
.rv__alert { display: flex; align-items: center; justify-content: space-between; gap: 12px; min-height: 52px; padding: 10px 18px; border: 1px solid #fcd9b0; background: #fff7ed; color: #9a3412; border-radius: var(--o-r-sm); font: 600 15px/1.3 var(--f); cursor: pointer; text-align: left; }
.rv__alert b { white-space: nowrap; text-decoration: underline; }
.rv__list { padding: 0; overflow: hidden; }
.rv__more { padding: 16px; display: flex; justify-content: center; border-top: 1px solid var(--line); }
.rv__skel { height: 96px; margin: 16px; border-radius: 12px; background: var(--sunk); }
.rv__hint { text-align: center; }
@media (max-width: 899px) {
    .rv__list { margin: 0 -16px; border-radius: 0; border-left: 0; border-right: 0; }
    .rv__avg { padding: 16px; gap: 16px; }
}
</style>
