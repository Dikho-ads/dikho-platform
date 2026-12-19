<script setup lang="ts">
// New post in two steps: 1) what it is about (offer, new product, festival wish, thank you, or
// "just tell us", by voice where the browser can listen) → 2) post or story + language → Make.
// POST content writes the words (spends the format's credits) and returns 3 wordings; then
// POST content/{id}/design asks dikho-backend for the finished picture (free), polled until ready.
// Query: ?about=offer|product|festival|thanks|free, ?type=post|status, ?occasion_id, ?product_id.
definePageMeta({ layout: 'app', title: 'common.nav.tabCreate' });

const auth = useAuth();
const api = useApi();
const toast = useToast();
const { confirm } = useConfirm();
const route = useRoute();
const { t, locale } = useI18n();

const { data: studio, error: studioError, refresh: refreshStudio } = useApiData<any>('studio', 'studio');
const { data: occData } = useApiData<any>('create-occasions', 'occasions', { lazy: true });
const { data: shopData } = useApiData<any>('create-shop', 'shop', { lazy: true });

const formats = computed<any[]>(() => studio.value?.formats || []);
const languages = computed<any[]>(() => studio.value?.languages || Object.entries(LANG_LABEL).map(([code, label]) => ({ code, label })));
const today = isoDate();
const occasions = computed<any[]>(() =>
    (occData.value?.data || []).filter((o: any) => (o.ends_on || o.starts_on) >= today && o.days_away <= 60).map((o: any) => ({ ...o, label: o['name_' + locale.value] || o.name })),
);
const products = computed<any[]>(() => shopData.value?.data?.products || []);

// ---------- Step 1: what is it about ----------
type About = 'offer' | 'product' | 'festival' | 'thanks' | 'free';
const ABOUT: { id: About; icon: string; cls: string; angle: string | null }[] = [
    { id: 'offer', icon: 'M20.6 13.4l-7.2 7.2a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8zM7.5 7.5h.01', cls: 'acc', angle: 'offer' },
    { id: 'product', icon: 'M21 8l-9-5-9 5v8l9 5 9-5zM3 8l9 5 9-5M12 13v8', cls: 'blue', angle: 'newness' },
    { id: 'festival', icon: 'M5 21V4M5 4h11l-2 4 2 4H5', cls: 'amber', angle: 'festival' },
    { id: 'thanks', icon: 'M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10z', cls: 'rose', angle: 'trust' },
    { id: 'free', icon: 'M12 3a3 3 0 0 1 3 3v5a3 3 0 0 1-6 0V6a3 3 0 0 1 3-3zM5 11a7 7 0 0 0 14 0M12 18v3', cls: 'violet', angle: null },
];
const qAbout = String(route.query.about || '');
const about = ref<About | ''>((ABOUT.some((a) => a.id === qAbout) ? qAbout : route.query.occasion_id ? 'festival' : route.query.product_id ? 'product' : '') as About | '');
const text = ref('');
const offer = ref('');
const occasionId = ref<string>(route.query.occasion_id ? String(route.query.occasion_id) : '');
const productId = ref<string>(route.query.product_id ? String(route.query.product_id) : '');
watch(productId, (id) => {
    const p = products.value.find((x) => String(x.id) === id);
    if (about.value === 'offer' && p?.offer && !offer.value) offer.value = p.offer;
});
// Pick the nearest festival when none is chosen yet.
watch(
    [about, occasions],
    () => {
        if (about.value === 'festival' && !occasionId.value && occasions.value.length) {
            const next = occasions.value.filter((o) => o.kind !== 'season')[0] || occasions.value[0];
            occasionId.value = String(next.id);
        }
    },
    { immediate: true },
);

const step1Error = computed(() => {
    if (!about.value) return t('create.err.pick');
    if (about.value === 'offer' && !offer.value.trim()) return t('create.err.offer');
    if (about.value === 'festival' && !occasionId.value) return t('create.err.festival');
    if (about.value === 'product' && !productId.value && !text.value.trim()) return t('create.err.product');
    if (about.value === 'free' && text.value.trim().length < 3) return t('create.err.free');
    return '';
});
const showErr = ref(false);
const step = ref<1 | 2 | 3>(1);
function next() {
    showErr.value = true;
    if (step1Error.value) return;
    showErr.value = false;
    step.value = 2;
    if (import.meta.client) window.scrollTo({ top: 0, behavior: 'smooth' });
}
function choose(id: About) {
    about.value = id;
    showErr.value = false;
}

// Voice: the browser listens and writes the words into the box (Chrome / Android).
const canListen = ref(false);
const listening = ref(false);
let recog: any = null;
onMounted(() => {
    canListen.value = !!((window as any).SpeechRecognition || (window as any).webkitSpeechRecognition);
});
function listen() {
    const SR = (window as any).SpeechRecognition || (window as any).webkitSpeechRecognition;
    if (!SR) return;
    if (listening.value) {
        recog?.stop();
        return;
    }
    recog = new SR();
    recog.lang = { en: 'en-IN', hi: 'hi-IN', mr: 'mr-IN' }[lang.value] || 'en-IN';
    recog.interimResults = false;
    recog.maxAlternatives = 1;
    recog.onresult = (e: any) => {
        const said = Array.from(e.results as ArrayLike<any>).map((r: any) => r[0].transcript).join(' ').trim();
        if (said) text.value = (text.value ? text.value.trim() + ' ' : '') + said;
    };
    recog.onerror = (e: any) => {
        if (e.error === 'not-allowed') toast.error(t('create.voice.blocked'));
        else if (e.error !== 'aborted' && e.error !== 'no-speech') toast.error(t('create.voice.failed'));
    };
    recog.onend = () => (listening.value = false);
    listening.value = true;
    recog.start();
}
onBeforeUnmount(() => recog?.abort?.());

// ---------- Step 2: post or story ----------
const fmt = ref<'post' | 'status'>(route.query.type === 'status' ? 'status' : 'post');
const format = computed(() => formats.value.find((f) => f.type === fmt.value));
const lang = ref<string>(auth.shop?.languages?.[0] || 'en');
const cost = computed(() => format.value?.credits ?? 0);
const left = computed(() => auth.account?.credits?.left ?? 0);

// ---------- Make ----------
const making = ref(false);
const item = ref<any>(null);
const variants = ref<any[]>([]);
const picked = ref(0);
const fieldErr = ref('');

function moneyError(e: any) {
    if (e.code === 'insufficient_credits') toast.error(e.message, { label: t('create.topUp'), run: () => navigateTo('/app/settings?tab=billing') });
    else toast.error(e.message);
}

function body() {
    const a = ABOUT.find((x) => x.id === about.value)!;
    const b: Record<string, any> = { type: fmt.value, language: lang.value };
    if (a.angle) b.angle = a.angle;
    const words = text.value.trim();
    const product = products.value.find((x) => String(x.id) === productId.value);
    if (about.value === 'offer') {
        b.offer = offer.value.trim().slice(0, 120);
        if (product) b.product_id = product.id;
        b.brief = words || offer.value.trim();
    } else if (about.value === 'product') {
        if (product) b.product_id = product.id;
        b.brief = words || t('create.newProductBrief', { name: product?.name || '' });
    } else if (about.value === 'festival') {
        b.occasion_id = Number(occasionId.value);
        const o = occasions.value.find((x) => String(x.id) === occasionId.value);
        b.brief = words || t('create.festivalBrief', { name: o?.label || '' });
    } else if (about.value === 'thanks') {
        b.brief = words || t('create.thanksBrief');
    } else {
        b.brief = words;
    }
    if (b.brief) b.brief = String(b.brief).slice(0, 500);
    return b;
}

async function make() {
    if (!format.value || making.value) return;
    const ok = await confirm({
        title: t(fmt.value === 'status' ? 'create.confirm.titleStory' : 'create.confirm.titlePost'),
        body: t('create.confirm.body'),
        cost: t('create.confirm.cost', { cost: cost.value, left: Math.max(0, left.value - cost.value) }),
        confirm: t('create.confirm.ok'),
    });
    if (!ok) return;
    making.value = true;
    fieldErr.value = '';
    try {
        const res = await api<any>('content', { method: 'POST', body: body() });
        auth.set(res.account);
        item.value = res.item;
        variants.value = res.variants || [];
        picked.value = 0;
        step.value = 3;
        if (import.meta.client) window.scrollTo({ top: 0, behavior: 'smooth' });
        await makePicture();
    } catch (e: any) {
        const errs = e.errors || {};
        fieldErr.value = Object.values(errs).flat()[0] as string || '';
        moneyError(e);
    } finally {
        making.value = false;
    }
}

// The finished picture (dikho-backend). Free; polled while it is being made.
const pictureError = ref('');
const slow = ref(false);
async function makePicture() {
    if (!item.value?.design?.available) return;
    pictureError.value = '';
    slow.value = false;
    try {
        const res = await api<any>(`content/${item.value.id}/design`, { method: 'POST' });
        item.value = res.item;
    } catch (e: any) {
        pictureError.value = e.message || t('create.result.pictureFailed');
    }
}
let pollTimer: ReturnType<typeof setTimeout> | null = null;
let pollStarted = 0;
function poll() {
    if (pollTimer) clearTimeout(pollTimer);
    pollTimer = null;
    if (!import.meta.client || item.value?.design?.status !== 'making') return;
    if (!pollStarted) pollStarted = Date.now();
    const id = item.value.id;
    pollTimer = setTimeout(async () => {
        try {
            const res = await api<any>(`content/${id}`);
            if (item.value?.id !== id) return;
            item.value = res.data;
            if (res.data.design?.status === 'ready') toast.ok(t('create.result.pictureReady'));
            if (res.data.design?.status === 'failed') pictureError.value = t('create.result.pictureFailed');
        } catch {
            // the next round tries again
        }
        if (Date.now() - pollStarted > 4 * 60 * 1000) slow.value = true;
        poll();
    }, 4000);
}
watch(
    () => item.value?.design?.status,
    (s) => {
        if (s !== 'making') pollStarted = 0;
        poll();
    },
    { immediate: true },
);
onBeforeUnmount(() => pollTimer && clearTimeout(pollTimer));

const design = computed(() => item.value?.design || {});
const choices = computed<any[]>(() => design.value.meta?.choices || []);
const choosing = ref(false);
async function chooseDesign(designId: string) {
    if (!item.value || choosing.value) return;
    choosing.value = true;
    try {
        const res = await api<any>(`content/${item.value.id}/design/select`, { method: 'POST', body: { design_id: designId } });
        item.value = res.item;
    } catch (e: any) {
        toast.error(e.message);
    } finally {
        choosing.value = false;
    }
}
const pictureMaking = computed(() => design.value.status === 'making');
const pictureReady = computed(() => design.value.status === 'ready' && !!design.value.url);
const caption = computed(() => {
    const copy = design.value.meta?.post_copy;
    if (copy?.caption) {
        const tags = (copy.hashtags || []).filter((h: string) => !copy.caption.includes(h)).join(' ');
        return tags ? `${copy.caption}\n\n${tags}` : copy.caption;
    }
    return item.value?.caption || '';
});

// Other wordings (free). Changing words re-makes the picture so they match.
const switching = ref(false);
async function pick(i: number) {
    if (!item.value || i === picked.value || switching.value || pictureMaking.value) return;
    const v = variants.value[i];
    switching.value = true;
    try {
        const res = await api<any>(`content/${item.value.id}`, { method: 'PATCH', body: { hook: v.hook, subline: v.subline, caption: v.caption, cta: v.cta, terms: v.terms } });
        item.value = res.data;
        picked.value = i;
        if (item.value.design?.available && item.value.design?.status) await makePicture();
    } catch (e: any) {
        toast.error(e.message);
    } finally {
        switching.value = false;
    }
}

// Share (marks it shared, with undo).
const sharing = ref(false);
async function onShared(channel: string) {
    sharing.value = false;
    if (!item.value || item.value.status === 'posted') return;
    try {
        const res = await api<any>(`content/${item.value.id}/publish`, { method: 'POST', body: { channels: [channel === 'whatsapp_chat' ? 'broadcast' : channel] } });
        auth.set(res.account);
        item.value = res.item;
        toast.ok(t('create.result.shared'), { label: t('create.result.undo'), run: undo });
    } catch (e: any) {
        moneyError(e);
    }
}
async function undo() {
    if (!item.value) return;
    try {
        const res = await api<any>(`content/${item.value.id}/unpublish`, { method: 'POST' });
        auth.set(res.account);
        item.value = res.item;
    } catch (e: any) {
        toast.error(e.message);
    }
}

function again() {
    item.value = null;
    variants.value = [];
    picked.value = 0;
    text.value = '';
    offer.value = '';
    pictureError.value = '';
    about.value = '';
    step.value = 1;
}
</script>

<template>
    <LoadState v-if="studioError" :error="studioError" @retry="refreshStudio" />
    <div v-else class="o-page narrow">
        <!-- Step 1 -->
        <template v-if="step === 1">
            <div class="o-head">
                <div class="grow">
                    <span class="o-label">{{ t('create.stepOf', { n: 1 }) }}</span>
                    <h1 class="o-title">{{ t('create.s1.title') }}</h1>
                    <p class="o-sub">{{ t('create.s1.sub') }}</p>
                </div>
            </div>

            <div class="o-choices cr-about" role="radiogroup" :aria-label="t('create.s1.title')">
                <button v-for="a in ABOUT" :key="a.id" type="button" class="o-choice" :class="{ on: about === a.id }" role="radio" :aria-checked="about === a.id" @click="choose(a.id)">
                    <span class="o-bub" :class="a.cls"><svg viewBox="0 0 24 24" aria-hidden="true"><path :d="a.icon"></path></svg></span>
                    <span style="display: flex; flex-direction: column; gap: 2px; min-width: 0">
                        <span>{{ t(`create.about.${a.id}`) }}</span>
                        <span class="o-small" style="font-weight: 400">{{ t(`create.about.${a.id}Sub`) }}</span>
                    </span>
                </button>
            </div>

            <div v-if="about" class="o-card pad o-form fade">
                <template v-if="about === 'offer'">
                    <label class="o-field"><span>{{ t('create.f.offer') }}</span><input v-model="offer" class="o-input" maxlength="120" :placeholder="t('create.f.offerPh')" /></label>
                    <label v-if="products.length" class="o-field"><span>{{ t('create.f.productOptional') }}</span>
                        <select v-model="productId" class="o-input"><option value="">{{ t('create.f.anyProduct') }}</option><option v-for="p in products" :key="p.id" :value="String(p.id)">{{ p.name }}</option></select>
                    </label>
                </template>
                <template v-else-if="about === 'product'">
                    <label v-if="products.length" class="o-field"><span>{{ t('create.f.product') }}</span>
                        <select v-model="productId" class="o-input"><option value="">{{ t('create.f.pickProduct') }}</option><option v-for="p in products" :key="p.id" :value="String(p.id)">{{ p.name }}</option></select>
                    </label>
                </template>
                <template v-else-if="about === 'festival'">
                    <label class="o-field"><span>{{ t('create.f.festival') }}</span>
                        <select v-model="occasionId" class="o-input">
                            <option value="" disabled>{{ t('create.f.pickFestival') }}</option>
                            <option v-for="o in occasions" :key="o.id" :value="String(o.id)">{{ o.label }} · {{ o.days_away <= 0 ? t('create.f.now') : day(o.starts_on) }}</option>
                        </select>
                    </label>
                    <p v-if="!occasions.length" class="o-small">{{ t('create.f.noFestival') }}</p>
                </template>

                <label class="o-field">
                    <span>{{ t(`create.f.text.${about}`) }}</span>
                    <div class="cr-say">
                        <textarea v-model="text" class="o-input" maxlength="500" :rows="about === 'free' ? 4 : 2" :placeholder="t(`create.f.textPh.${about}`)"></textarea>
                        <button v-if="canListen" type="button" class="btn md cr-mic" :class="listening ? 'bp' : 'soft'" :aria-pressed="listening" :aria-label="listening ? t('create.voice.stop') : t('create.voice.start')" @click="listen">
                            <svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3a3 3 0 0 1 3 3v5a3 3 0 0 1-6 0V6a3 3 0 0 1 3-3zM5 11a7 7 0 0 0 14 0M12 18v3"></path></svg>{{ listening ? t('create.voice.listening') : t('create.voice.start') }}
                        </button>
                    </div>
                    <span v-if="canListen" class="o-small hint">{{ t('create.voice.hint') }}</span>
                </label>
            </div>

            <p v-if="showErr && step1Error" class="o-banner amber" role="alert">{{ step1Error }}</p>
            <div class="cr-foot">
                <button type="button" class="btn bp xl" :disabled="!about" @click="next">{{ t('create.next') }}<svg class="i s" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"></path></svg></button>
            </div>
        </template>

        <!-- Step 2 -->
        <template v-else-if="step === 2">
            <div class="o-head">
                <div class="grow">
                    <span class="o-label">{{ t('create.stepOf', { n: 2 }) }}</span>
                    <h1 class="o-title">{{ t('create.s2.title') }}</h1>
                    <p class="o-sub">{{ t('create.s2.sub') }}</p>
                </div>
            </div>

            <div class="cr-fmt" role="radiogroup" :aria-label="t('create.s2.title')">
                <button v-for="f in (['post', 'status'] as const)" :key="f" type="button" class="o-choice cr-fmt__opt" :class="{ on: fmt === f }" role="radio" :aria-checked="fmt === f" @click="fmt = f">
                    <span class="cr-shape" :class="f" aria-hidden="true"><i></i></span>
                    <span class="o-h3">{{ t(`create.fmt.${f}`) }}</span>
                    <span class="o-small" style="font-weight: 400">{{ t(`create.fmt.${f}Sub`) }}</span>
                </button>
            </div>

            <div class="o-field">
                <span>{{ t('create.language') }}</span>
                <div class="o-tabs" role="group" :aria-label="t('create.language')">
                    <button v-for="l in languages" :key="l.code" type="button" class="o-tab" :class="{ on: lang === l.code }" :lang="l.code" :aria-pressed="lang === l.code" @click="lang = l.code">{{ l.label }}</button>
                </div>
            </div>

            <p v-if="fieldErr" class="o-banner amber" role="alert">{{ fieldErr }}</p>
            <div class="cr-foot">
                <button type="button" class="btn bg xl" :disabled="making" @click="step = 1">{{ t('create.back') }}</button>
                <button type="button" class="btn bp xl cr-make" :disabled="making || !format" @click="make">
                    <span v-if="making" class="cr-spin" aria-hidden="true"></span>{{ making ? t('create.making') : t('create.make') }}
                </button>
            </div>
            <p class="o-small cr-cost">{{ t('create.cost', { n: cost, left: num(left) }) }}</p>
        </template>

        <!-- Result -->
        <template v-else-if="item">
            <div class="o-head">
                <div class="grow">
                    <h1 class="o-title">{{ item.status === 'posted' ? t('create.result.sharedTitle') : t('create.result.title') }}</h1>
                    <p class="o-sub">{{ pictureMaking ? t('create.result.makingSub') : t('create.result.sub') }}</p>
                </div>
            </div>

            <div class="cr-result">
                <div class="cr-pic" :class="{ story: item.type === 'status' }">
                    <PostCard :item="item" image style="width: 100%; font-size: 11px" />
                    <span v-if="pictureMaking" class="cr-making" role="status"><span class="cr-spin lg" aria-hidden="true"></span>{{ t('create.result.making') }}<span class="o-small" style="color: #e2e8f0">{{ slow ? t('create.result.slow') : t('create.result.makingHint') }}</span></span>
                </div>
                <div class="cr-side">
                    <p v-if="pictureError" class="o-banner amber" role="alert">
                        <span class="grow">{{ t('create.result.pictureFailed') }}</span>
                        <button type="button" class="btn bs md" @click="makePicture">{{ t('create.result.tryAgain') }}</button>
                    </p>
                    <div v-if="choices.length > 1 && item.status !== 'posted' && !pictureMaking" class="o-sec">
                        <span class="o-label">{{ t('studio.editor.design.choose') }}</span>
                        <PostsDesignChoices :choices="choices" :busy="choosing" @pick="chooseDesign" />
                    </div>
                    <div v-if="caption" class="o-card pad cr-cap">
                        <span class="o-label">{{ t('create.result.words') }}</span>
                        <p class="o-text" :lang="item.language">{{ caption }}</p>
                    </div>
                    <button v-if="item.status !== 'posted'" type="button" class="btn wa xl" :disabled="pictureMaking" @click="sharing = true">
                        <svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 12v7a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-7M12 15V3M7 8l5-5 5 5"></path></svg>{{ pictureMaking ? t('create.result.waitShare') : t('create.result.share') }}
                    </button>
                    <div class="o-actions">
                        <NuxtLink class="btn bs md" :to="`/app/studio/editor?id=${item.id}`">{{ t('create.result.edit') }}</NuxtLink>
                        <NuxtLink class="btn bg md" to="/app/posts">{{ t('create.result.allPosts') }}</NuxtLink>
                        <button type="button" class="btn bg md" @click="again">{{ t('create.result.again') }}</button>
                    </div>

                    <div v-if="variants.length > 1 && item.status !== 'posted'" class="o-sec">
                        <span class="o-label">{{ t('create.result.other') }}</span>
                        <div class="o-card o-list">
                            <button v-for="(v, i) in variants" :key="v.key || i" type="button" class="o-item" :disabled="switching || pictureMaking" :aria-pressed="picked === i" @click="pick(i)">
                                <span class="cr-radio" :class="{ on: picked === i }" aria-hidden="true"></span>
                                <span class="o-item__main"><span class="o-item__title" :lang="item.language" style="white-space: normal">{{ v.hook }}</span><span v-if="v.subline" class="o-item__sub" :lang="item.language">{{ v.subline }}</span></span>
                            </button>
                        </div>
                        <span class="o-small">{{ pictureMaking ? t('create.result.otherWait') : t('create.result.otherHint') }}</span>
                    </div>
                </div>
            </div>
            <PostsShareSheet v-if="sharing" :item="item" @close="sharing = false" @shared="onShared" />
        </template>
    </div>
</template>

<style scoped>
.cr-about {
    grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
}
.cr-about .o-choice {
    min-height: 76px;
}
.cr-say {
    display: flex;
    flex-direction: column;
    gap: 8px;
}
.cr-say textarea {
    min-height: 0;
}
.cr-mic {
    align-self: flex-start;
    gap: 8px;
}
.cr-foot {
    display: flex;
    gap: 10px;
    justify-content: flex-end;
}
.cr-cost {
    text-align: right;
    margin-top: -12px;
}
.cr-fmt {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 12px;
}
.cr-fmt__opt {
    flex-direction: column;
    align-items: flex-start;
    gap: 6px;
    padding: 18px;
}
.cr-shape {
    height: 96px;
    display: flex;
    align-items: flex-end;
    margin-bottom: 6px;
}
.cr-shape i {
    display: block;
    border-radius: 8px;
    background: linear-gradient(160deg, var(--shop), #2b4fae);
    box-shadow: inset 0 -14px 0 rgba(255, 255, 255, 0.9);
}
.cr-shape.post i {
    width: 77px;
    height: 96px;
}
.cr-shape.status i {
    width: 54px;
    height: 96px;
}
.cr-spin {
    width: 18px;
    height: 18px;
    border-radius: 50%;
    border: 2.5px solid rgba(255, 255, 255, 0.35);
    border-top-color: #fff;
    animation: cr-spin 0.9s linear infinite;
    display: inline-block;
}
.cr-spin.lg {
    width: 30px;
    height: 30px;
    border-width: 3px;
}
@keyframes cr-spin {
    to {
        transform: rotate(360deg);
    }
}
.cr-result {
    display: grid;
    grid-template-columns: minmax(0, 320px) minmax(0, 1fr);
    gap: 24px;
    align-items: start;
}
.cr-pic {
    position: relative;
}
.cr-pic.story {
    max-width: 260px;
}
.cr-making {
    position: absolute;
    inset: 0;
    border-radius: 0.9em;
    background: rgba(15, 23, 42, 0.6);
    color: #fff;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 10px;
    padding: 20px;
    text-align: center;
    font: 600 16px/1.3 var(--f);
}
.cr-side {
    display: flex;
    flex-direction: column;
    gap: 14px;
    min-width: 0;
}
.cr-side > .btn.xl {
    justify-content: center;
}
.cr-cap .o-text {
    white-space: pre-line;
    margin-top: 6px;
}
.cr-radio {
    width: 22px;
    height: 22px;
    border-radius: 50%;
    border: 2px solid var(--line-2);
    flex-shrink: 0;
}
.cr-radio.on {
    border: 7px solid var(--ink);
}
.o-item:disabled {
    opacity: 0.6;
    cursor: default;
}
@media (max-width: 699px) {
    .cr-result {
        grid-template-columns: minmax(0, 1fr);
    }
    .cr-pic {
        max-width: 300px;
        margin: 0 auto;
        width: 100%;
    }
    .cr-pic.story {
        max-width: 230px;
    }
    .cr-foot .btn {
        flex: 1;
        justify-content: center;
    }
    .cr-cost {
        text-align: center;
    }
    .cr-about {
        grid-template-columns: minmax(0, 1fr);
    }
}
</style>
