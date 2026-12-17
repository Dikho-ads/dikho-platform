<script setup lang="ts">
// Customers: one contact list for leads and customers. Three plain tabs: new enquiries (the inbox from
// GET enquiries?status=new), people to follow up (call-back date due, or marked interested) and everyone
// (GET customers, searchable, "show more" paging). Each row has one-tap WhatsApp (a friendly message in the
// shop's language) and Call; both mark the person as talked to. The contact sheet, add form and import live
// in components/customers/.
definePageMeta({ layout: 'app', title: 'common.nav.customers' });

const route = useRoute();
const router = useRouter();
const api = useApi();
const auth = useAuth();
const toast = useToast();
const { t, te } = useI18n();

type Tab = 'enquiries' | 'follow' | 'all';
type ListRes = { data: any[]; meta: { current_page: number; last_page: number; total: number; per_page: number }; summary: any };
const PER_PAGE = 30;

// ---- WhatsApp text in the shop's own language (the message goes to the shop's customers) ----
const WA_TEXT: Record<'reply' | 'hello', Record<'en' | 'hi' | 'mr', string>> = {
    reply: {
        en: 'Namaste {name} ji, {shop} se baat kar rahe hain. Aapka message mila, shukriya! Bataiye, hum aapki kya madad kar sakte hain?',
        hi: 'नमस्ते {name} जी, {shop} से बात कर रहे हैं। आपका मैसेज मिला, धन्यवाद! बताइए, हम आपकी क्या मदद कर सकते हैं?',
        mr: 'नमस्कार {name}, {shop} मधून बोलतोय. तुमचा मेसेज मिळाला, धन्यवाद! सांगा, आम्ही तुमची काय मदत करू शकतो?',
    },
    hello: {
        en: 'Namaste {name} ji, {shop} se baat kar rahe hain. Kuch bhi chahiye ho toh zaroor bataiye.',
        hi: 'नमस्ते {name} जी, {shop} से बात कर रहे हैं। कुछ भी चाहिए हो तो ज़रूर बताइए।',
        mr: 'नमस्कार {name}, {shop} मधून बोलतोय. काहीही लागलं तर नक्की सांगा.',
    },
};
const shopLang = computed(() => {
    const l = auth.shop?.languages?.[0];
    return (l === 'hi' || l === 'mr' ? l : 'en') as 'en' | 'hi' | 'mr';
});
const shopName = computed(() => {
    const s: any = auth.shop;
    return (shopLang.value !== 'en' && s?.name_local) || s?.name || '';
});
const tenDigits = (p?: string | null) => (p ? p.replace(/\D/g, '').slice(-10) : '');
function waHref(person: { name?: string | null; phone?: string | null }, kind: 'reply' | 'hello' = 'hello') {
    const phone = tenDigits(person.phone);
    if (phone.length !== 10) return null;
    const first = (person.name || '').trim().split(/\s+/)[0] || '';
    const text = WA_TEXT[kind][shopLang.value].replace('{name}', first).replace('{shop}', shopName.value).replace(/\s+,/, ',');
    return `https://wa.me/91${phone}?text=${encodeURIComponent(text)}`;
}
const telHref = (person: { phone?: string | null }) => (tenDigits(person.phone).length === 10 ? `tel:+91${tenDigits(person.phone)}` : null);
const contactWa = (c: any) => waHref(c, c.status === 'new' || c.latest_enquiry ? 'reply' : 'hello');

// ---- URL state: ?tab=&q=&c= (c opens a contact) ----
const q = computed(() => (typeof route.query.q === 'string' ? route.query.q.trim() : ''));
function setQuery(patch: Record<string, string | number | null>) {
    const next: Record<string, any> = { ...route.query, ...patch };
    for (const k of Object.keys(next)) if (next[k] === '' || next[k] == null) delete next[k];
    router.replace({ query: next });
}

// ---- all contacts (also gives the counts) ----
const extra = ref<any[]>([]);
const morePage = ref(1);
const loadingMore = ref(false);
const {
    data: all,
    pending: allPending,
    error: allError,
    refresh: refreshAll,
} = await useAsyncData<ListRes>('contacts:all', () => api<ListRes>('customers', { query: { q: q.value || undefined, per_page: PER_PAGE } }), { watch: [q] });
watch(q, () => {
    extra.value = [];
    morePage.value = 1;
});
const summary = computed(() => all.value?.summary);
const allRows = computed(() => [...(all.value?.data ?? []), ...extra.value]);
const allTotal = computed(() => all.value?.meta?.total ?? 0);
const canMore = computed(() => !!all.value && morePage.value < (all.value.meta?.last_page ?? 1));
async function showMore() {
    loadingMore.value = true;
    try {
        const res = await api<ListRes>('customers', { query: { q: q.value || undefined, per_page: PER_PAGE, page: morePage.value + 1 } });
        const have = new Set(allRows.value.map((c) => c.id));
        extra.value = [...extra.value, ...res.data.filter((c) => !have.has(c.id))];
        morePage.value = res.meta.current_page;
    } catch (e: any) {
        toast.error(e.message);
    } finally {
        loadingMore.value = false;
    }
}

// ---- tab ----
const defaultTab = computed<Tab>(() => (q.value ? 'all' : summary.value?.enquiries_new ? 'enquiries' : summary.value?.follow_ups_today ? 'follow' : 'all'));
const tab = computed<Tab>(() => {
    const v = route.query.tab;
    return v === 'enquiries' || v === 'follow' || v === 'all' ? v : defaultTab.value;
});
function pickTab(v: Tab) {
    setQuery({ tab: v, q: v === 'all' ? q.value : null });
    search.value = v === 'all' ? search.value : '';
}

// ---- new enquiries ----
const {
    data: enq,
    pending: enqPending,
    error: enqError,
    refresh: refreshEnq,
} = useAsyncData<ListRes>('contacts:enquiries', () => api<ListRes>('enquiries', { query: { status: 'new', per_page: 50 } }), { lazy: true });
const enqRows = computed(() => enq.value?.data ?? []);
const enqCount = computed(() => enq.value?.summary?.new ?? summary.value?.enquiries_new ?? 0);

// ---- follow up: call-back due (today or earlier) first, then everyone marked interested ----
const {
    data: follow,
    pending: followPending,
    error: followError,
    refresh: refreshFollow,
} = useAsyncData<any[]>(
    'contacts:follow',
    async () => {
        const [due, interested] = await Promise.all([
            api<ListRes>('customers', { query: { follow_up: 'today', per_page: 100 } }),
            api<ListRes>('customers', { query: { status: 'interested', per_page: 100 } }),
        ]);
        const seen = new Set(due.data.map((c) => c.id));
        return [...due.data, ...interested.data.filter((c) => !seen.has(c.id))];
    },
    { lazy: true },
);
const followRows = computed(() => follow.value ?? []);
const followCount = computed(() => (follow.value ? follow.value.length : (summary.value?.follow_ups_today ?? 0) + (summary.value?.statuses?.interested ?? 0)));

const tabs = computed(() => [
    { v: 'enquiries' as Tab, label: t('customers.tabs.enquiries'), n: enqCount.value, hot: enqCount.value > 0 },
    { v: 'follow' as Tab, label: t('customers.tabs.follow'), n: followCount.value, hot: false },
    { v: 'all' as Tab, label: t('customers.tabs.all'), n: summary.value?.total ?? allTotal.value, hot: false },
]);

// ---- search (debounced into ?q=, always searches all contacts) ----
const search = ref(q.value);
let timer: ReturnType<typeof setTimeout> | undefined;
watch(search, (v) => {
    clearTimeout(timer);
    timer = setTimeout(() => {
        if (v.trim() !== q.value) setQuery({ q: v.trim() || null, tab: v.trim() ? 'all' : (route.query.tab as string) || null });
    }, 350);
});
watch(q, (v) => {
    if (v !== search.value.trim()) search.value = v;
});
onBeforeUnmount(() => clearTimeout(timer));

// ---- row text ----
const today = isoDate();
const sourceName = (s?: string | null, label?: string | null) => (s ? (te(`customers.source.${s}`) ? t(`customers.source.${s}`) : label || s) : '');
const when = (iso?: string | null) => (!iso ? '' : iso.slice(0, 10) === today ? time(iso) : day(iso));
function contactSub(c: any) {
    const from = sourceName(c.source, c.source_label);
    const last = c.last_contacted_at
        ? t('customers.row.talked', { when: relative(c.last_contacted_at) })
        : c.last_visit_on && c.status === 'won'
          ? t('customers.row.visited', { when: relative(c.last_visit_on) })
          : t('customers.row.notYet');
    return [from, last].filter(Boolean).join(' · ');
}
function followAlert(c: any) {
    if (!c.follow_up_on || c.status === 'won' || c.status === 'lost') return null;
    if (c.follow_up_on < today) return t('customers.row.overdue', { when: relative(c.follow_up_on) });
    return t('customers.row.followOn', { when: relative(c.follow_up_on) });
}
const enquirySnippet = (e: any) => e.message || (e.product ? t('customers.enquiry.about', { product: e.product.name }) : t('customers.enquiry.noMessage'));

// ---- keep every list in step after a change ----
function patchLocal(c: any) {
    const swap = (list: any[] | undefined | null) => list?.forEach((x, i) => x.id === c.id && list.splice(i, 1, { ...x, ...c }));
    swap(all.value?.data);
    swap(extra.value);
    swap(follow.value);
    enq.value?.data.forEach((e) => {
        if (e.customer?.id === c.id) e.customer = { ...e.customer, name: c.name, status: c.status };
    });
}

// One tap on WhatsApp / Call: the link opens; we note that the owner talked to them.
async function markContacted(c: any, via: 'whatsapp' | 'call') {
    patchLocal({ ...c, status: c.status === 'new' ? 'contacted' : c.status, last_contacted_at: new Date().toISOString() });
    try {
        const res = await api<{ data: any }>(`customers/${c.id}/contacted`, { method: 'POST', body: { via } });
        patchLocal(res.data ?? res);
    } catch {
        /* the chat already opened; the mark is a nice-to-have */
    }
}
async function enquiryReplied(e: any, via: 'whatsapp' | 'call') {
    if (e.status !== 'new') return;
    e.status = 'replied';
    try {
        await api(`enquiries/${e.id}`, { method: 'PATCH', body: { status: 'replied' } });
        if (e.customer) patchLocal({ id: e.customer.id, status: e.customer.status === 'new' ? 'contacted' : e.customer.status, last_contacted_at: new Date().toISOString() });
    } catch {
        e.status = 'new';
    }
    void via;
}
async function enquiryDone(e: any) {
    try {
        await api(`enquiries/${e.id}`, { method: 'PATCH', body: { status: 'closed' } });
        if (enq.value) enq.value.data = enq.value.data.filter((x) => x.id !== e.id);
        if (enq.value?.summary) enq.value.summary.new = Math.max(0, (enq.value.summary.new ?? 1) - 1);
        toast.ok(t('customers.enquiry.doneToast'));
    } catch (err: any) {
        toast.error(err.message);
    }
}

// ---- sheets ----
const openId = computed(() => (route.query.c ? Number(route.query.c) || null : null));
const open = (id: number | null | undefined) => id && setQuery({ c: id });
const closeSheet = () => setQuery({ c: null });
const openEnquiries = computed(() => (openId.value ? enqRows.value.filter((e) => e.customer?.id === openId.value) : []));
const adding = ref(false);
const importing = ref(false);
function added(c: any) {
    adding.value = false;
    refreshAll();
    if (c?.status === 'interested') refreshFollow();
    open(c?.id);
}
function imported() {
    importing.value = false;
    extra.value = [];
    morePage.value = 1;
    refreshAll();
    refreshFollow();
}
function sheetUpdated(c: any) {
    patchLocal(c);
    if (tab.value === 'follow' || c.follow_up_on || c.status === 'interested') refreshFollow();
}

const siteUrl = computed(() => (auth.shop as any)?.site_url || (auth.shop?.slug ? `/business/${auth.shop.slug}` : '/app/website'));
const emptyAll = computed(() => (q.value ? { title: t('customers.empty.searchTitle', { q: q.value }), text: t('customers.empty.searchText') } : { title: t('customers.empty.allTitle'), text: t('customers.empty.allText') }));
</script>

<template>
    <div class="o-page cu">
        <header class="o-head">
            <div class="grow">
                <h1 class="o-title">{{ t('customers.title') }}</h1>
                <p class="o-sub">{{ t('customers.sub') }}</p>
            </div>
            <div class="o-actions">
                <button type="button" class="btn xl soft" @click="importing = true">
                    <svg viewBox="0 0 24 24" class="cu__ic" aria-hidden="true"><path d="M12 4v12M7 11l5 5 5-5M4 20h16" /></svg>
                    {{ t('customers.importBtn') }}
                </button>
                <button type="button" class="btn xl bp" @click="adding = true">
                    <svg viewBox="0 0 24 24" class="cu__ic" aria-hidden="true"><path d="M12 5v14M5 12h14" /></svg>
                    {{ t('customers.addBtn') }}
                </button>
            </div>
        </header>

        <div class="cu__bar">
            <label class="cu__search">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M11 18a7 7 0 1 0 0-14 7 7 0 0 0 0 14zM20 20l-4-4" /></svg>
                <input v-model="search" type="search" :placeholder="t('customers.searchPh')" :aria-label="t('customers.searchPh')" enterkeyhint="search" />
                <button v-if="search" type="button" class="cu__clear" :aria-label="t('customers.clearSearch')" @click="search = ''">×</button>
            </label>
            <nav class="cu__tabs" role="tablist">
                <button v-for="x in tabs" :key="x.v" type="button" role="tab" class="cu__tab" :class="{ on: tab === x.v }" :aria-selected="tab === x.v" @click="pickTab(x.v)">
                    <span>{{ x.label }}</span>
                    <span v-if="x.n" class="o-count" :class="x.hot ? '' : 'mute'">{{ num(x.n) }}</span>
                </button>
            </nav>
        </div>

        <!-- New enquiries -->
        <section v-if="tab === 'enquiries'" class="o-card cu__list" role="list">
            <template v-if="enqPending && !enq">
                <div v-for="i in 3" :key="i" class="cu__sk"><span class="o-skel cu__skav"></span><span class="o-skel cu__skl"></span></div>
            </template>
            <div v-else-if="enqError" class="o-empty">
                <p class="o-h3">{{ t('customers.loadFailed') }}</p>
                <p class="o-small">{{ enqError.message }}</p>
                <button type="button" class="btn bs md" @click="() => refreshEnq()">{{ t('customers.retry') }}</button>
            </div>
            <div v-else-if="!enqRows.length" class="o-empty">
                <span class="o-bub wa"><svg viewBox="0 0 24 24"><path d="M4 20l1.3-3.9A8 8 0 1 1 8 19z" /></svg></span>
                <p class="o-h3">{{ t('customers.empty.enquiriesTitle') }}</p>
                <p class="o-small">{{ t('customers.empty.enquiriesText') }}</p>
                <a :href="siteUrl" target="_blank" rel="noopener" class="btn md bs">{{ t('customers.empty.openWebsite') }}</a>
            </div>
            <template v-else>
                <div v-for="e in enqRows" :key="e.id" class="cu__enq">
                    <CustomersContactRow
                        :name="e.customer?.name || e.name"
                        :status="e.status === 'new' ? 'new' : 'replied'"
                        :sub="sourceName(e.source, e.source_label)"
                        :snippet="enquirySnippet(e)"
                        :when="when(e.created_at)"
                        :fresh="e.status === 'new'"
                        :wa-href="waHref(e, 'reply')"
                        :tel-href="telHref(e)"
                        @open="open(e.customer?.id)"
                        @wa="enquiryReplied(e, 'whatsapp')"
                        @call="enquiryReplied(e, 'call')"
                    />
                    <button v-if="e.status !== 'new'" type="button" class="cu__done" @click="enquiryDone(e)">{{ t('customers.enquiry.done') }}</button>
                </div>
            </template>
        </section>

        <!-- Follow up -->
        <section v-else-if="tab === 'follow'" class="o-card cu__list" role="list">
            <template v-if="followPending && !follow">
                <div v-for="i in 3" :key="i" class="cu__sk"><span class="o-skel cu__skav"></span><span class="o-skel cu__skl"></span></div>
            </template>
            <div v-else-if="followError" class="o-empty">
                <p class="o-h3">{{ t('customers.loadFailed') }}</p>
                <button type="button" class="btn bs md" @click="() => refreshFollow()">{{ t('customers.retry') }}</button>
            </div>
            <div v-else-if="!followRows.length" class="o-empty">
                <span class="o-bub amber"><svg viewBox="0 0 24 24"><path d="M4 5h16v16H4zM4 10h16M8 3v4M16 3v4" /></svg></span>
                <p class="o-h3">{{ t('customers.empty.followTitle') }}</p>
                <p class="o-small">{{ t('customers.empty.followText') }}</p>
            </div>
            <template v-else>
                <CustomersContactRow
                    v-for="c in followRows"
                    :key="c.id"
                    :name="c.name"
                    :initials="c.initials"
                    :status="c.status"
                    :sub="contactSub(c)"
                    :snippet="c.interest"
                    :alert="followAlert(c)"
                    :opted-out="c.opted_out"
                    :wa-href="contactWa(c)"
                    :tel-href="telHref(c)"
                    @open="open(c.id)"
                    @wa="markContacted(c, 'whatsapp')"
                    @call="markContacted(c, 'call')"
                />
            </template>
        </section>

        <!-- All contacts -->
        <section v-else class="o-card cu__list" role="list">
            <template v-if="allPending && !all">
                <div v-for="i in 5" :key="i" class="cu__sk"><span class="o-skel cu__skav"></span><span class="o-skel cu__skl"></span></div>
            </template>
            <div v-else-if="allError" class="o-empty">
                <p class="o-h3">{{ t('customers.loadFailed') }}</p>
                <p class="o-small">{{ allError.message }}</p>
                <button type="button" class="btn bs md" @click="() => refreshAll()">{{ t('customers.retry') }}</button>
            </div>
            <div v-else-if="!allRows.length" class="o-empty">
                <span class="o-bub blue"><svg viewBox="0 0 24 24"><path d="M9 11.5a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7zM2.5 20c.8-3.6 3.4-5.5 6.5-5.5s5.7 1.9 6.5 5.5M16 4.6a3.5 3.5 0 0 1 0 6.8M18 14.8c1.9.6 3.1 2.4 3.5 5.2" /></svg></span>
                <p class="o-h3">{{ emptyAll.title }}</p>
                <p class="o-small">{{ emptyAll.text }}</p>
                <div v-if="!q" class="o-actions" style="justify-content: center">
                    <button type="button" class="btn md bp" @click="adding = true">{{ t('customers.addBtn') }}</button>
                    <button type="button" class="btn md bs" @click="importing = true">{{ t('customers.importBtn') }}</button>
                </div>
            </div>
            <template v-else>
                <CustomersContactRow
                    v-for="c in allRows"
                    :key="c.id"
                    :name="c.name"
                    :initials="c.initials"
                    :status="c.status"
                    :sub="contactSub(c)"
                    :snippet="c.interest"
                    :alert="followAlert(c)"
                    :opted-out="c.opted_out"
                    :wa-href="contactWa(c)"
                    :tel-href="telHref(c)"
                    @open="open(c.id)"
                    @wa="markContacted(c, 'whatsapp')"
                    @call="markContacted(c, 'call')"
                />
                <div class="cu__foot">
                    <span class="o-small">{{ t('customers.count', { shown: num(allRows.length), total: num(allTotal) }) }}</span>
                    <button v-if="canMore" type="button" class="btn md bs" :disabled="loadingMore" @click="showMore">{{ t('customers.more') }}</button>
                </div>
            </template>
        </section>

        <CustomersContactSheet
            v-if="openId"
            :id="openId"
            :wa-href="contactWa"
            :tel-href="telHref"
            :enquiries="openEnquiries"
            @close="closeSheet"
            @updated="sheetUpdated"
            @contacted="markContacted"
        />
        <CustomersAddContactSheet v-if="adding" @close="adding = false" @added="added" />
        <CustomersImportSheet v-if="importing" @close="importing = false" @imported="imported" />
    </div>
</template>

<style scoped>
.cu { max-width: 900px; }
.cu__ic { width: 20px; height: 20px; fill: none; stroke: currentColor; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }
.cu__bar { display: flex; flex-direction: column; gap: 12px; }
.cu__search { display: flex; align-items: center; gap: 10px; height: 52px; padding: 0 8px 0 16px; border: 1px solid var(--line-2); border-radius: 14px; background: var(--card); }
.cu__search:focus-within { border-color: var(--ink); box-shadow: 0 0 0 4px rgba(15, 23, 42, .08); }
.cu__search svg { width: 20px; height: 20px; fill: none; stroke: var(--ink-3); stroke-width: 2; stroke-linecap: round; flex-shrink: 0; }
.cu__search input { flex: 1; min-width: 0; border: 0; outline: 0; background: none; font: 400 16px/1 var(--f); color: var(--ink); height: 100%; }
.cu__search input::-webkit-search-cancel-button { display: none; }
.cu__clear { width: 40px; height: 40px; border: 0; border-radius: 10px; background: var(--sunk); color: var(--ink-2); font-size: 20px; cursor: pointer; }
.cu__tabs { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 4px; padding: 4px; border-radius: 14px; background: #e9edf2; }
.cu__tab { display: flex; align-items: center; justify-content: center; gap: 8px; min-height: 44px; padding: 6px 10px; border: 0; border-radius: 11px; background: none; color: var(--ink-2); font: 600 14.5px/1.2 var(--f); cursor: pointer; text-align: center; }
.cu__tab:hover { color: var(--ink); }
.cu__tab.on { background: var(--card); color: var(--ink); box-shadow: 0 1px 3px rgba(15, 23, 42, .12); }
.cu__tab .o-count { flex-shrink: 0; }
.cu__list { overflow: hidden; }
.cu__enq { position: relative; border-top: 1px solid var(--line); }
.cu__enq:first-child { border-top: 0; }
.cu__enq :deep(.cr) { border-top: 0; }
.cu__done { position: absolute; left: 80px; bottom: 6px; height: 28px; padding: 0 10px; border: 0; border-radius: 8px; background: var(--sunk); color: var(--ink-2); font: 600 12.5px/1 var(--f); cursor: pointer; }
.cu__enq:has(.cu__done) :deep(.cr__main) { padding-bottom: 40px; }
.cu__foot { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 14px 18px; border-top: 1px solid var(--line); }
.cu__sk { display: flex; align-items: center; gap: 14px; padding: 16px 18px; border-top: 1px solid var(--line); }
.cu__sk:first-child { border-top: 0; }
.cu__skav { width: 48px; height: 48px; border-radius: 50%; flex-shrink: 0; }
.cu__skl { height: 36px; flex: 1; }

@media (max-width: 899px) {
    .o-head .o-actions { flex-direction: row-reverse; }
    .cu__list { margin: 0 -16px; border-radius: 0; border-left: 0; border-right: 0; box-shadow: none; }
    .cu__tab { flex-direction: column; gap: 4px; font-size: 13.5px; padding: 6px 4px; }
    .cu__done { left: 68px; }
}
</style>
