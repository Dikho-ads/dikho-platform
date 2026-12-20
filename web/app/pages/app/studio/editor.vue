<script setup lang="ts">
// Editor: one content item (?id=). Words save with PATCH content/{id} (the trust check is redone
// on the server); size, look, language, photo and channels save as soon as they change.
// Without an id, a picker of the next drafts and ready pieces.
import { PHOTO_SLOTS } from '~/utils/photoSlots';

definePageMeta({ layout: 'app', title: 'common.nav.editor' });

const { t, te } = useI18n();
const auth = useAuth();
const api = useApi();
const toast = useToast();
const { confirm } = useConfirm();
const route = useRoute();

const id = computed(() => (route.query.id ? String(route.query.id) : ''));
const shop = computed(() => auth.shop);

// Picker (no id).
const today = isoDate();
const {
    data: list,
    pending: listPending,
    error: listError,
    refresh: refreshList,
} = useAsyncData<any>('editor-picker', () => (id.value ? Promise.resolve(null) : api('content', { query: { status: 'draft,ready', from: today, limit: 20 } })), { watch: [id] });

// The item.
const { data, pending, error, refresh } = await useAsyncData<any>(() => `content-${id.value || 'none'}`, () => (id.value ? api(`content/${id.value}`) : Promise.resolve(null)), {
    watch: [id],
});
const it = ref<any>(null);
// A missing piece reads better than the server's model message.
const loadError = computed(() => (error.value ? (error.value as any).status === 404 || (error.value as any).statusCode === 404 ? { message: t('studio.editor.gone') } : error.value : null));

const label = (prefix: string, key: string) => (key && te(`${prefix}.${key}`) ? t(`${prefix}.${key}`) : key);
const stageLabel = (stage: string) => (stage && te(`studio.stage.${stage}.label`) ? t(`studio.stage.${stage}.label`) : stage);
const STATUS_CLS: Record<string, string> = { draft: 'st', ready: 'st acc', approved: 'st ok', scheduled: 'st ok', posted: 'st ok live', skipped: 'st warn' };
const lc = computed(() => it.value?.language || 'en');

// Simple: the quick editor (words, quick changes, the post's texts and photos, Ask Dikho, other looks, versions).
// Advanced: the post's design in Creative Studio's own editor — everything on it can be moved and changed, live.
const adv = ref(false);
onMounted(() => {
    try {
        adv.value = localStorage.getItem('dikho.editor.mode') === 'advanced';
        advSeen.value = adv.value;
    } catch {
        // storage blocked: start in Simple
    }
});
// Both editors stay open behind the switch, so nothing typed or changed in one is lost when going to the other.
const advSeen = ref(false);
async function setMode(advanced: boolean) {
    if (advanced === adv.value) return;
    if (advanced && dirty.value && !(await save(true))) return;
    adv.value = advanced;
    if (advanced) advSeen.value = true;
    try {
        localStorage.setItem('dikho.editor.mode', advanced ? 'advanced' : 'simple');
    } catch {
        // not remembered
    }
}
const advancedRef = ref<any>(null);
const levels = computed(() => [t('studio.editor.simple'), t('studio.editor.advanced')]);

// Words.
const FIELDS = ['title', 'hook', 'subline', 'terms', 'cta', 'caption'] as const;
const form = reactive<Record<string, string>>({ title: '', hook: '', subline: '', terms: '', cta: '', caption: '' });
const formErr = ref<Record<string, string>>({});
function resetForm() {
    for (const f of FIELDS) form[f] = it.value?.[f] || '';
    formErr.value = {};
}
const dirty = computed(() => !!it.value && FIELDS.some((f) => (form[f] || '') !== (it.value[f] || '')));
const locked = computed(() => it.value?.status === 'posted');
const saving = ref(false);
const log = ref<string[]>([]);
const addLog = (m: string) => (log.value = [m, ...log.value].slice(0, 3));

watch(
    () => data.value?.data,
    (v) => {
        if (v && id.value) {
            it.value = v;
            resetForm();
        }
    },
    { immediate: true },
);

async function save(quiet = false) {
    if (!it.value || !dirty.value) return true;
    saving.value = true;
    formErr.value = {};
    const body: Record<string, any> = {};
    for (const f of FIELDS) if ((form[f] || '') !== (it.value[f] || '')) body[f] = form[f];
    try {
        const res = await api<any>(`content/${it.value.id}`, { method: 'PATCH', body });
        it.value = res.data;
        resetForm();
        if (!quiet) toast.ok(t('studio.editor.savedTrust', { n: res.data.trust_score }));
        return true;
    } catch (e: any) {
        formErr.value = Object.fromEntries(Object.keys(e.errors || {}).map((f) => [f, e.field(f)]));
        toast.error(e.message);
        return false;
    } finally {
        saving.value = false;
    }
}

// Settings that save straight away.
const patching = ref('');
async function patch(body: Record<string, any>, label: string) {
    if (!it.value) return;
    const prev = { ...it.value };
    it.value = { ...it.value, ...body };
    patching.value = Object.keys(body)[0];
    try {
        const res = await api<any>(`content/${it.value.id}`, { method: 'PATCH', body });
        // Keep unsaved words while taking the fresh trust check and settings.
        it.value = res.data;
        addLog(label);
    } catch (e: any) {
        it.value = prev;
        toast.error(e.message);
    } finally {
        patching.value = '';
    }
}

const THEMES = computed(() => ['brand', 'light', 'dark', 'festive'].map((key) => [key, t(`studio.editor.theme.${key}`)]));
const languages = Object.entries(LANG_LABEL);

const photoOptions = computed(() => {
    const cat = shop.value?.category;
    const keys = Object.keys(PHOTO_SLOTS).filter((k) => cat && k.startsWith(cat + '-'));
    if (it.value?.occasion?.slug) keys.push(`occasion-${it.value.occasion.slug}`);
    if (it.value?.photo_slot && !keys.includes(it.value.photo_slot)) keys.unshift(it.value.photo_slot);
    return keys.map((k) => ({ k, t: PHOTO_SLOTS[k]?.title || (k.startsWith('occasion-') ? t('studio.editor.photoOccasion', { name: it.value?.occasion?.name || k.slice(9).replace(/-/g, ' ') }) : k.replace(/-/g, ' ')) }));
});

// Quick changes: plain edits made from the shop's own details.
const append = (base: string, extra: string) => (base ? `${base} · ${extra}` : extra);
const cmds = computed(() => {
    const s = shop.value || {};
    const out: { key: string; n: string; on: boolean; run: () => void }[] = [];
    if (s.landmark) {
        const on = (form.terms || '').includes(s.landmark);
        out.push({
            key: 'landmark',
            n: t('studio.editor.cmd.landmark'),
            on,
            run: () => {
                form.terms = on ? form.terms.replace(` · ${s.landmark}`, '').replace(s.landmark, '').trim() : append(form.terms, s.landmark);
                addLog(on ? t('studio.editor.log.landmarkRemoved') : t('studio.editor.log.landmarkAdded'));
            },
        });
    }
    if (s.area) {
        const on = [form.hook, form.subline, form.terms].some((x) => (x || '').includes(s.area));
        out.push({
            key: 'area',
            n: t('studio.editor.cmd.area', { area: s.area }),
            on,
            run: () => {
                if (on) return;
                form.terms = append(form.terms, s.area);
                addLog(t('studio.editor.log.areaAdded'));
            },
        });
    }
    if (s.whatsapp) {
        const on = (form.cta || '').includes(s.whatsapp);
        out.push({
            key: 'whatsapp',
            n: t('studio.editor.cmd.whatsapp'),
            on,
            run: () => {
                if (on) return;
                form.cta = `WhatsApp ${s.whatsapp}`;
                addLog(t('studio.editor.log.whatsapp'));
            },
        });
    }
    const festive = it.value?.theme === 'festive';
    out.push({ key: 'festive', n: t('studio.editor.cmd.festive'), on: festive, run: () => patch({ theme: festive ? 'brand' : 'festive' }, festive ? t('studio.editor.log.festiveOff') : t('studio.editor.log.festiveOn')) });
    return out;
});

// Preview.
const RATIO_W: Record<string, string> = { '4:5': '340px', '9:16': '250px', '1:1': '320px', '4:3': '380px', A5: '300px' };
const RATIO_DIM: Record<string, string> = { '4:5': '1080 × 1350', '9:16': '1080 × 1920', '1:1': '1080 × 1080', '4:3': '1200 × 900', A5: 'A5 · 148 × 210 mm' };
const preview = computed(() => ({ ...(it.value || {}), ...form }));
const kind = computed(() => {
    const t = it.value?.type;
    if (t === 'whatsapp') return 'whatsapp';
    if (t === 'sms') return 'sms';
    if (t === 'google_post') return 'google';
    if (t === 'ad') return 'ad';
    return 'poster';
});
const caps = computed(() => {
    const it2 = it.value;
    if (!it2) return '';
    const dim = RATIO_DIM[it2.ratio] || it2.ratio;
    const ch = (it2.channels || []).map((c: string) => CHANNEL_LABEL[c] || c).join(', ');
    const extra = te(`studio.editor.caps.${it2.type}`) ? ' · ' + t(`studio.editor.caps.${it2.type}`) : '';
    return `${it2.type_label} · ${kind.value === 'sms' ? t('studio.editor.caps.text') : dim}${extra}${ch ? ' · ' + ch : ''}`;
});
const beads = Array.from({ length: 16 }, (_, i) => {
    const x = 10 + i * 21.3;
    const y = 2 + 12 * (1 - Math.pow((x - 170) / 170, 2)) + 6;
    return { x: x.toFixed(1), y: y.toFixed(1), leaf: `M${x - 5} ${y - 6}l5 -5 5 5z` };
});
const msgDate = computed(() => {
    const v = it.value?.scheduled_at;
    if (!v) return '';
    return `${eyebrowDate(v)} · ${time(v)}`;
});
const smsBody = computed(() => form.caption || [form.hook, form.terms].filter(Boolean).join(' · '));
const smsCount = computed(() => {
    const dev = /[ऀ-ॿ]/.test(smsBody.value);
    const per = dev ? 70 : 160;
    const n = smsBody.value.length;
    return `${n} / ${per}${dev ? ' · Unicode' : ''} · ${Math.max(1, Math.ceil(n / per))} SMS`;
});
const bodyLabel = computed(() => (it.value?.type === 'sms' ? t('studio.editor.body.sms') : it.value?.type === 'whatsapp' ? t('studio.editor.body.message') : t('studio.editor.body.caption')));
const hashtags = computed(() => [...new Set((form.caption || '').match(/#[\p{L}\p{N}_]+/gu) || [])]);

// Where & when.
const CHANNELS = [
    { id: 'whatsapp_status', m: 'WA' },
    { id: 'instagram', m: 'IG' },
    { id: 'facebook', m: 'FB' },
    { id: 'google', m: 'GB' },
    { id: 'broadcast', m: 'WB' },
];
const chans = computed(() => {
    const on = it.value?.channels || [];
    // Show the usual four, plus any of the paid ones this piece already uses.
    return CHANNELS.filter((c) => c.id !== 'broadcast' || on.includes(c.id)).map((c) => ({ ...c, n: t(`studio.editor.channel.${c.id}`), sw: 'sw' + (on.includes(c.id) ? ' on' : '') }));
});
function toggleCh(cid: string) {
    const on: string[] = it.value?.channels || [];
    const next = on.includes(cid) ? on.filter((x) => x !== cid) : on.concat(cid);
    patch({ channels: next }, t(on.includes(cid) ? 'studio.editor.log.channelOff' : 'studio.editor.log.channelOn', { channel: CHANNEL_LABEL[cid] || cid }));
}

const toLocalInput = (v: string | Date) => {
    const d = new Date(v);
    return `${isoDate(d)}T${String(d.getHours()).padStart(2, '0')}:${String(d.getMinutes()).padStart(2, '0')}`;
};
const at = ref('');
watch(
    () => it.value?.scheduled_at,
    (v) => {
        at.value = v ? toLocalInput(v) : '';
    },
    { immediate: true },
);

const credits = computed(() => auth.account?.credits);
// Plan pieces are paid for when the plan is approved and manual ones when made, so only other
// drafts with a price charge now.
const due = computed(() => (it.value && it.value.credits > 0 && it.value.source !== 'manual' && ['draft', 'ready'].includes(it.value.status) ? it.value.credits : 0));
const costLine = computed(() => t('studio.editor.costLine', { n: due.value, left: (credits.value?.left ?? 0) - due.value }));
const busy = ref('');
const actErr = ref('');

function moneyError(e: any) {
    if (e.code === 'insufficient_credits') toast.error(e.message, { label: t('studio.editor.topUp'), run: () => navigateTo('/app/settings?tab=billing') });
    else toast.error(e.message);
}

// The picture is made only when the post is final: before it is posted or scheduled.
const { finalize, needsFinal } = useFinalPicture();
async function makeFinal(action = ''): Promise<boolean> {
    if (!it.value || (!needsFinal(it.value) && design.value.status !== 'making')) return true;
    busy.value = `final:${action}`;
    try {
        // the post shows the steps while its picture is made
        const item = await finalize(it.value, (x) => it.value && x && (it.value = { ...it.value, design: x.design }));
        it.value = { ...it.value, design: item.design };
        return true;
    } catch (e: any) {
        toast.error(e.message || t('studio.editor.final.failed'));
        return false;
    } finally {
        busy.value = '';
    }
}

async function run(action: 'approve' | 'schedule' | 'publish', body?: any) {
    if (!it.value) return;
    actErr.value = '';
    if (dirty.value && !(await save(true))) return;
    if (action !== 'approve' && !(await makeFinal(action))) return;
    if (due.value) {
        const ok = await confirm({
            title: t(`studio.editor.confirm.${action}Title`, { title: it.value.title }),
            body: t('studio.editor.confirm.body'),
            cost: costLine.value,
            confirm: t(`studio.editor.confirm.${action}`),
        });
        if (!ok) return;
    }
    busy.value = action;
    try {
        const { __retried, ...sent } = body || {};
        const res = await api<any>(`content/${it.value.id}/${action}`, { method: 'POST', body: body ? sent : undefined });
        auth.set(res.account);
        it.value = res.item;
        resetForm();
        if (action === 'publish') toast.ok(t('studio.editor.postedTo', { channels: (res.item.channels || []).map((c: string) => CHANNEL_LABEL[c] || c).join(', ') }), { label: t('studio.editor.undo'), run: unpublish });
        else if (res.item.status === 'scheduled') toast.ok(t('studio.editor.scheduledAt', { date: day(res.item.scheduled_at), time: time(res.item.scheduled_at).toLowerCase() }));
        else toast.ok(t('studio.status.approved'));
        refreshNuxtData('editor-picker');
    } catch (e: any) {
        if (e.code === 'design_not_final' && !body?.__retried) {
            busy.value = '';
            if (await makeFinal(action)) return run(action, { ...(body || {}), __retried: true });
            return;
        }
        actErr.value = e.field?.('scheduled_at') || e.field?.('status') || '';
        moneyError(e);
    } finally {
        busy.value = '';
    }
}

// The API keeps the wall-clock time of what it is sent, so send local time with its offset
// (e.g. 2026-11-27T19:30:00+05:30), not UTC.
const withOffset = (d: Date) => {
    const off = -d.getTimezoneOffset();
    const p = (n: number) => String(Math.floor(Math.abs(n))).padStart(2, '0');
    return `${isoDate(d)}T${p(d.getHours())}:${p(d.getMinutes())}:00${off >= 0 ? '+' : '-'}${p(off / 60)}:${p(off % 60)}`;
};
function schedule() {
    if (!at.value) {
        actErr.value = t('studio.editor.pickTime');
        return;
    }
    run('schedule', { scheduled_at: withOffset(new Date(at.value)) });
}

async function unpublish() {
    if (!it.value) return;
    try {
        const res = await api<any>(`content/${it.value.id}/unpublish`, { method: 'POST' });
        auth.set(res.account);
        it.value = res.item;
        resetForm();
        toast.info(t('studio.editor.undone'));
    } catch (e: any) {
        toast.error(e.message);
    }
}

async function skip() {
    if (!it.value) return;
    const ok = await confirm({ title: t('studio.editor.confirm.skipTitle', { title: it.value.title }), body: t('studio.editor.confirm.skipBody'), confirm: t('studio.editor.confirm.skip'), danger: true });
    if (!ok) return;
    busy.value = 'skip';
    try {
        const res = await api<any>(`content/${it.value.id}/skip`, { method: 'POST' });
        auth.set(res.account);
        it.value = res.item;
        toast.ok(t('studio.status.skipped'));
        refreshNuxtData('editor-picker');
    } catch (e: any) {
        toast.error(e.message);
    } finally {
        busy.value = '';
    }
}

const canUndo = computed(() => it.value?.status === 'posted' && it.value.posted_at && Date.now() - new Date(it.value.posted_at).getTime() < 15 * 60 * 1000);
const open = computed(() => it.value && ['draft', 'ready', 'approved', 'scheduled'].includes(it.value.status));
const primary = computed(() => {
    const s = it.value?.status;
    if (s === 'draft' || s === 'ready') return { label: due.value ? t('studio.editor.approveCr', { n: due.value }) : t('studio.editor.confirm.approve'), run: () => run('approve') };
    if (s === 'approved' || s === 'scheduled') return { label: t('studio.editor.postNow'), run: () => run('publish', { channels: it.value.channels }) };
    return null;
});
const statusText = computed(() => {
    const v = it.value;
    if (!v) return '';
    if (v.status === 'posted') return v.posted_at ? t('studio.editor.postedWhen', { when: relative(v.posted_at), time: time(v.posted_at).toLowerCase() }) : t('studio.status.posted');
    if (v.status === 'scheduled' && v.scheduled_at) return t('studio.editor.scheduledAt', { date: day(v.scheduled_at), time: time(v.scheduled_at).toLowerCase() });
    if (v.status === 'skipped') return t('studio.status.skipped');
    const state = t(`studio.status.${v.status === 'approved' || v.status === 'ready' ? v.status : 'draft'}`);
    return v.scheduled_at ? t('studio.editor.planned', { status: state, date: day(v.scheduled_at), time: time(v.scheduled_at).toLowerCase() }) : state;
});

// Trust check.
const checks = computed<any[]>(() => it.value?.trust_checks || []);

// The finished post (made on Creative Studio through dikho-backend). Opening a post that has none starts it;
// while it is made, the preview shows each step live (MakingProgress), then the finished post.
const design = computed<any>(() => it.value?.design || {});
const showDesign = ref(true);
const liveData = ref<Record<string, any> | null>(null);
const takeDesign = (d: any) => {
    if (it.value) it.value = { ...it.value, design: d };
    if (d?.status !== 'ready') liveData.value = null;
};
// The caption (and hashtags) are written a little after the post is ready: pick them up when they arrive.
let copyTimer: ReturnType<typeof setTimeout> | null = null;
const stopCopyWatch = () => {
    if (copyTimer) clearTimeout(copyTimer);
    copyTimer = null;
};
watch(
    () => [it.value?.id, design.value.status, design.value.meta?.post_copy ? 1 : 0, design.value.meta?.ready_at],
    () => {
        stopCopyWatch();
        const item = it.value;
        if (!import.meta.client || !item || design.value.status !== 'ready' || design.value.meta?.post_copy) return;
        const readyAt = Date.parse(design.value.meta?.ready_at || '');
        if (!readyAt || Date.now() - readyAt > 120000) return;
        let tries = 0;
        const poll = async () => {
            tries += 1;
            try {
                const res = await api<any>(`content/${item.id}`);
                if (it.value?.id === item.id && res.data?.design?.meta?.post_copy) {
                    it.value = { ...it.value, design: res.data.design };
                    return;
                }
            } catch {
                // try again
            }
            if (tries < 20) copyTimer = setTimeout(poll, 4000);
        };
        copyTimer = setTimeout(poll, 3000);
    },
    { immediate: true },
);
onBeforeUnmount(stopCopyWatch);

function onMade(item: any) {
    if (item && it.value && item.id === it.value.id) it.value = { ...it.value, design: item.design };
    liveData.value = null;
    if (item?.design?.status === 'ready') toast.ok(t('studio.editor.design.readyToast'));
    else if (item?.design?.status === 'failed') toast.error(t('studio.editor.design.failedToast'));
}

// Opening a post without a design makes it (once per visit).
const autoMade = new Set<number>();
watch(
    () => [it.value?.id, design.value.available, design.value.status],
    async () => {
        const item = it.value;
        if (!import.meta.client || !item || autoMade.has(item.id) || locked.value) return;
        if (!design.value.available || design.value.status || !['draft', 'ready', 'approved', 'scheduled'].includes(item.status)) return;
        autoMade.add(item.id);
        try {
            const res = await api<any>(`content/${item.id}/design`, { method: 'POST', body: { photo_ids: item.design?.meta?.photo_ids || [] } });
            if (it.value?.id === item.id) takeDesign(res.item.design);
        } catch (e: any) {
            if (e.code !== 'design_limit') toast.error(e.message);
        }
    },
    { immediate: true },
);

function useCaption(text: string) {
    form.caption = text.slice(0, 2200);
    addLog(t('studio.editor.design.captionUsed'));
}

// Leaving with unsaved words.
onBeforeRouteLeave(() => {
    if (dirty.value && import.meta.client && !window.confirm(t('studio.editor.leave'))) return false;
});
onBeforeRouteUpdate(() => {
    if (dirty.value && import.meta.client && !window.confirm(t('studio.editor.leave'))) return false;
});

const pickerItems = computed<any[]>(() => list.value?.data || []);
const pickDate = (v: string | null) => (v ? (weekday(v) + ' ' + new Date(v).getDate()).toUpperCase() : '—');
</script>

<template>
    <!-- Picker -->
    <div v-if="!id" class="wrap" style="max-width: 1000px">
        <div class="rise" style="display: flex; flex-wrap: wrap; align-items: flex-end; gap: 12px">
            <div style="display: flex; flex-direction: column; gap: 8px; flex: 1 1 320px; min-width: 0">
                <span class="eyb"><b>{{ t('studio.editor.eyebrow') }}</b>·<span>{{ t('studio.editor.nextUp', { date: eyebrowDate(new Date()) }) }}</span></span>
                <h1 class="h-lg">{{ t('studio.editor.pickTitle') }}</h1>
                <p class="ts muted">{{ t('studio.editor.pickText') }}</p>
            </div>
            <NuxtLink class="btn bp" to="/app/create"><svg class="i s" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"></path></svg>{{ t('studio.editor.createNew') }}</NuxtLink>
        </div>
        <section class="panel rise d1">
            <LoadState :pending="listPending && !list" :error="listError" :empty="!pickerItems.length" :rows="6" :empty-text="t('studio.editor.pickEmpty')" :empty-hint="t('studio.editor.pickEmptyHint')" @retry="refreshList">
                <template #empty><NuxtLink class="btn bp sm" to="/app/create">{{ t('studio.editor.createPost') }}</NuxtLink></template>
                <NuxtLink v-for="x in pickerItems" :key="x.id" class="pk" :to="{ path: '/app/studio/editor', query: { id: x.id } }">
                    <span class="mono muted">{{ pickDate(x.scheduled_at) }}</span>
                    <span :class="['ty', typeDot(x.type)]"></span>
                    <span style="min-width: 0">
                        <span class="ts" style="font-weight: 500; display: block">{{ x.title }}<span v-if="!String(x.title).includes(x.type_label)" class="tx muted"> · {{ x.type_label }}</span></span>
                        <span class="tx muted pk-hook" :lang="x.language">{{ x.hook }}</span>
                    </span>
                    <span class="pk-tags"><span class="tag">{{ x.language_label }}</span><span :class="STATUS_CLS[x.status] || 'st'">{{ label('studio.status', x.status) }}</span></span>
                </NuxtLink>
            </LoadState>
        </section>
    </div>

    <!-- One item -->
    <div v-else class="wrap" style="max-width: 1400px">
        <template v-if="!it || error">
            <LoadState :pending="pending && !it" :error="loadError" :rows="8" @retry="refresh" />
            <NuxtLink v-if="error" class="btn bs sm" to="/app/studio/editor" style="align-self: flex-start">{{ t('studio.editor.pickAnotherPiece') }}</NuxtLink>
        </template>
        <template v-else>
            <div class="rise" style="display: flex; flex-wrap: wrap; align-items: flex-end; gap: 12px">
                <div style="display: flex; flex-direction: column; gap: 8px; flex: 1 1 420px; min-width: 0">
                    <span class="eyb"><b>{{ it.type_label?.toUpperCase() }}</b>·<span>{{ [it.occasion?.name, stageLabel(it.stage), label('studio.editor.source', it.source)].filter(Boolean).join(' · ').toUpperCase() }}</span></span>
                    <h1 class="h-lg" :lang="lc" style="overflow-wrap: anywhere">{{ form.hook || t('studio.editor.untitled') }}</h1>
                    <span style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap"><span :class="STATUS_CLS[it.status] || 'st'">{{ statusText }}</span><NuxtLink class="lnk tx" to="/app/studio/editor">{{ t('studio.editor.pickAnother') }}</NuxtLink></span>
                </div>
                <div class="seg" role="group" :aria-label="t('studio.editor.detailLevel')">
                    <button v-for="(n, i) in levels" :key="i" type="button" :class="(adv ? 1 : 0) === i ? 'on' : ''" :aria-pressed="(adv ? 1 : 0) === i" @click="setMode(i === 1)">{{ n }}</button>
                </div>
                <button type="button" class="btn bs" :disabled="!dirty || saving" @click="save()">{{ saving ? t('studio.saving') : dirty ? t('studio.editor.save') : t('studio.editor.saved') }}</button>
                <button v-if="primary" type="button" class="btn bp" :disabled="!!busy" @click="primary.run">{{ busy.startsWith('final:') ? t('studio.editor.final.making') : busy === 'approve' || busy === 'publish' ? t('studio.editor.working') : primary.label }}</button>
                <button v-else-if="canUndo" type="button" class="btn bs" @click="unpublish">{{ t('studio.editor.undoPost') }}</button>
            </div>

            <!-- No size switch: a design comes from a template of a fixed size (the post type decides the format). -->
            <!-- Advanced: Creative Studio's editor, live -->
            <div v-if="advSeen" class="rise d2" :class="{ 'adv-off': !adv }" :aria-hidden="!adv" style="display: flex; flex-direction: column; gap: 14px">
                <!-- The Simple side shows the steps while a post is being made (and takes the result). -->
                <p v-if="design.status === 'making'" class="tx muted">{{ t('studio.editor.progress.title.make') }}…</p>
                <PostsAdvancedEditor v-else-if="design.status === 'ready' || (design.status === 'failed' && design.url)" ref="advancedRef" :key="`adv-ed-${it.id}-${design.meta?.revision || 0}-${design.meta?.edited_at || ''}-${design.meta?.design_id || ''}`" :item="it" :locked="locked" @design="takeDesign" />
                <section v-else class="panel"><div class="pb" style="display: flex; flex-direction: column; gap: 10px">
                    <p class="tx">{{ design.available ? t('studio.editor.adv.noPost') : t('studio.editor.adv.notVisual') }}</p>
                    <button type="button" class="btn bs sm" style="align-self: flex-start" @click="setMode(false)">{{ t('studio.editor.adv.toSimple') }}</button>
                </div></section>
                <p class="hint">{{ t('studio.editor.adv.simpleNote') }}</p>
            </div>

            <div v-show="!adv" style="display: flex; flex-wrap: wrap; gap: 20px; align-items: flex-start">
                <aside class="panel rise d2 ed-left">
                    <div class="ph"><span class="eyb"><b>01</b>·<span>{{ t('studio.editor.quickHead') }}</span></span></div>
                    <div class="pb" style="display: flex; flex-direction: column; gap: 16px">
                        <span class="tx muted">{{ t('studio.editor.quickHint') }}</span>
                        <div class="chips">
                            <button v-for="c in cmds" :key="c.key" type="button" :class="'chip cmd' + (c.on ? ' on' : '')" :disabled="locked && c.key !== 'festive'" @click="c.run">{{ c.n }}</button>
                        </div>
                        <div v-if="log.length" style="display: flex; flex-direction: column; gap: 6px">
                            <span v-for="(g, i) in log" :key="g + i" class="st ok fade" style="font-size: 12.5px">{{ g }}</span>
                        </div>
                        <div class="fld">
                            <span class="lm">{{ t('studio.editor.language') }}</span>
                            <div class="seg full">
                                <button v-for="[code, n] in languages" :key="code" type="button" :lang="code" :class="it.language === code ? 'on' : ''" @click="it.language !== code && patch({ language: code }, t('studio.editor.log.language', { lang: n }))">{{ n }}</button>
                            </div>
                            <span class="hint">{{ t('studio.editor.languageHint') }}</span>
                        </div>
                        <div class="fld">
                            <span class="lm">{{ t('studio.editor.look') }}</span>
                            <div class="seg full">
                                <button v-for="[key, n] in THEMES" :key="key" type="button" :class="it.theme === key ? 'on' : ''" @click="it.theme !== key && patch({ theme: key }, t('studio.editor.log.look', { look: n }))">{{ n }}</button>
                            </div>
                        </div>
                        <div class="fld">
                            <label class="lm" for="ed-photo">{{ t('studio.editor.photo') }}</label>
                            <select id="ed-photo" class="in" :value="it.photo_slot || ''" @change="patch({ photo_slot: ($event.target as HTMLSelectElement).value || null }, t('studio.editor.log.photo'))">
                                <option v-for="p in photoOptions" :key="p.k" :value="p.k">{{ p.t }}</option>
                            </select>
                        </div>
                        <div class="receipt" style="border-top: 1px dashed #cbd5e1; padding-top: 6px">
                            <div v-if="it.subline" class="ln"><span class="muted">{{ t('studio.editor.meta.offer') }}</span><span :lang="lc">{{ it.subline }}</span></div>
                            <div v-if="it.product" class="ln"><span class="muted">{{ t('studio.editor.meta.product') }}</span><span>{{ it.product.name }}</span></div>
                            <div v-if="it.occasion" class="ln"><span class="muted">{{ t('studio.editor.meta.occasion') }}</span><span>{{ it.occasion.name }}</span></div>
                            <div class="ln"><span class="muted">{{ t('studio.editor.meta.angle') }}</span><span>{{ label('studio.editor.angle', it.angle) || '—' }}</span></div>
                            <div class="ln"><span class="muted">{{ t('studio.editor.meta.stage') }}</span><span>{{ stageLabel(it.stage) || '—' }}</span></div>
                            <div class="ln"><span class="muted">{{ t('studio.editor.meta.credits') }}</span><span>{{ due ? t('studio.editor.crWhenApproved', { n: due }) : it.credits ? t('studio.editor.paid') : t('studio.free') }}</span></div>
                        </div>
                    </div>
                </aside>

                <section style="flex: 2.1 1 480px; min-width: 0; display: flex; flex-direction: column; gap: 12px">
                    <div class="stage dots rise d3" style="background-color: #f8fafc">
                        <!-- The post being made: every step, live -->
                        <div v-if="design.status === 'making'" class="dz making fade" :style="{ width: RATIO_W[it.ratio] || '320px' }">
                            <img v-if="design.url" :src="design.url" :alt="t('studio.editor.design.alt', { title: it.title })" class="dim-img" />
                            <PostsMakingProgress :key="`${it.id}-${design.meta?.requested_at || ''}`" :item-id="it.id" :pending="design.meta?.pending || 'make'" class="dz-progress" @done="onMade" />
                        </div>
                        <!-- The post as it is: the live design (HTML), with what the owner types on it at once. Its picture is
                             made only when the post is final (posting, scheduling, downloading, sharing). -->
                        <div v-else-if="showDesign && design.status === 'ready'" class="dz fade" :style="{ width: RATIO_W[it.ratio] || '320px' }">
                            <PostsLiveCanvas :key="`live-${it.id}-${design.meta?.design_id || ''}-${design.meta?.edited_at || design.meta?.revision || 0}`" :item-id="it.id" mode="view" :data="liveData" :width="design.meta?.width || 1080" :height="design.meta?.height || 1350" />
                            <span v-if="design.meta?.stale" class="tx muted live-note">{{ t('studio.editor.final.changed') }}</span>
                        </div>
                        <!-- Finished post -->
                        <div v-else-if="showDesign && design.url" class="dz fade" :style="{ width: RATIO_W[it.ratio] || '320px' }">
                            <img :src="design.url" :alt="t('studio.editor.design.alt', { title: it.title })" />
                        </div>
                        <template v-else>
                        <!-- Poster / status / reel / carousel / print -->
                        <div v-if="kind === 'poster'" style="position: relative; max-width: 100%" :style="{ width: RATIO_W[it.ratio] || '320px' }">
                            <PostCard :item="preview" :sub="true" terms-as="terms" :foot-wa="true" :photo="it.type === 'reel' ? 'top' : null" :class="it.type === 'reel' ? 'k' : ''" style="width: 100%; font-size: 12px; box-shadow: 0 24px 48px -28px rgba(15, 23, 42, 0.45)">
                                <template #over>
                                    <svg v-if="it.theme === 'festive'" class="toran fade" viewBox="0 0 340 22" preserveAspectRatio="none" aria-hidden="true">
                                        <path d="M0 2 Q170 14 340 2" stroke="#1D3A8A" stroke-width="1.5" fill="none"></path>
                                        <g v-for="(b, i) in beads" :key="i"><path :d="b.leaf" fill="#1D3A8A"></path><circle :cx="b.x" :cy="b.y" r="4.2" fill="#E8820C"></circle></g>
                                    </svg>
                                    <span v-if="it.occasion" class="badge" :style="{ top: it.theme === 'festive' ? '2.2em' : '.8em' }">{{ it.occasion.name }}</span>
                                    <span v-else-if="it.type === 'carousel'" class="badge">1 / 5</span>
                                </template>
                            </PostCard>
                        </div>

                        <!-- WhatsApp offer -->
                        <div v-else-if="kind === 'whatsapp'" class="phone">
                            <div class="scr2" style="height: 470px">
                                <div style="display: flex; gap: 8px; align-items: center; padding: 10px 12px; background: #fff; border-bottom: 1px solid #e2e8f0">
                                    <span class="mt sm">{{ shop?.initials }}</span>
                                    <span><span class="ts" style="font-weight: 600; display: block; line-height: 1.1">{{ shop?.name }}</span><span class="tx muted">{{ t('studio.editor.preview.business') }}</span></span>
                                </div>
                                <div style="padding: 12px; display: flex; flex-direction: column; gap: 8px; flex: 1; overflow-y: auto">
                                    <span v-if="msgDate" class="mono" style="align-self: center; font-size: 10px; color: #64748b">{{ msgDate }}</span>
                                    <div class="msg">
                                        <PostCard :item="preview" :short="true" style="width: 100%; font-size: 5.4px; border-radius: 0" />
                                        <p style="padding: 8px 10px; white-space: pre-line" :lang="lc">{{ form.caption || form.subline }}</p>
                                        <span v-if="form.cta" class="mbtn" :lang="lc">{{ form.cta }}</span><span class="mbtn" style="color: #64748b">{{ t('studio.editor.preview.stopOffers') }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- SMS -->
                        <div v-else-if="kind === 'sms'" class="phone">
                            <div class="scr2" style="height: 380px">
                                <div style="padding: 10px 12px; background: #fff; border-bottom: 1px solid #e2e8f0"><span class="mono" style="font-weight: 500">{{ shop?.short_name || shop?.name }}</span></div>
                                <div style="padding: 14px 12px; display: flex; flex-direction: column; gap: 8px">
                                    <div class="msg" style="padding: 9px 11px; background: #e2e8f0; border: 0; white-space: pre-line" :lang="lc">{{ smsBody }}</div>
                                    <span class="mono" style="font-size: 10.5px; color: #64748b">{{ smsCount }}</span>
                                </div>
                            </div>
                        </div>

                        <!-- Google Business post -->
                        <div v-else-if="kind === 'google'" class="panel" style="width: 380px; max-width: 100%; overflow: hidden; box-shadow: 0 20px 40px -24px rgba(15, 23, 42, 0.3)">
                            <div style="display: flex; gap: 10px; align-items: center; padding: 12px 14px">
                                <span class="mt sm">{{ shop?.initials }}</span>
                                <span style="min-width: 0"><span class="ts" style="font-weight: 600; display: block">{{ shop?.name }}</span><span class="tx muted">{{ [shop?.category_label, [shop?.area, shop?.city].filter(Boolean).join(', '), shop?.rating ? '★ ' + shop.rating : ''].filter(Boolean).join(' · ') }}</span></span>
                            </div>
                            <PostCard :item="preview" ratio="4:3" photo="none" terms-as="pr" style="border-radius: 0; font-size: 9px" />
                            <div style="padding: 12px 14px; display: flex; flex-direction: column; gap: 10px">
                                <span v-if="form.terms" class="tag" style="align-self: flex-start" :lang="lc">{{ t('studio.editor.preview.offer') }} · {{ form.terms }}</span>
                                <p class="ts" style="white-space: pre-line" :lang="lc">{{ form.caption || form.subline }}</p>
                                <span v-if="form.cta" class="btn bs sm" style="align-self: flex-start" :lang="lc">{{ form.cta }}</span>
                            </div>
                        </div>

                        <!-- Meta ad -->
                        <div v-else class="panel" style="width: 320px; max-width: 100%; overflow: hidden">
                            <div style="display: flex; gap: 10px; align-items: center; padding: 10px 12px">
                                <span class="mt sm">{{ shop?.initials }}</span>
                                <span style="min-width: 0"><span class="ts" style="font-weight: 600; display: block">{{ shop?.name }}</span><span class="tx muted">{{ shop?.area ? t('studio.editor.preview.sponsoredNear', { area: shop.area }) : t('studio.editor.preview.sponsored') }}</span></span>
                            </div>
                            <p class="ts" style="padding: 0 12px 10px; white-space: pre-line" :lang="lc">{{ form.caption || form.subline }}</p>
                            <PostCard :item="preview" style="border-radius: 0; font-size: 8.5px" />
                            <div style="display: flex; align-items: center; padding: 10px 12px; gap: 8px; background: #f8fafc">
                                <span class="grow" style="min-width: 0"><span class="ts" style="font-weight: 600; display: block" :lang="lc">{{ form.subline || form.hook }}</span><span class="tx muted">{{ shop?.name }}{{ shop?.city ? ' · ' + shop.city : '' }}</span></span>
                                <span class="btn bs sm">{{ t('studio.editor.preview.sendMessage') }}</span>
                            </div>
                        </div>
                        </template>
                    </div>
                    <p class="tx muted" style="text-align: center">{{ caps }}</p>

                    <PostsDesignStudio
                        v-if="design.available || design.status"
                        v-model:show="showDesign"
                        class="rise d3"
                        :item="it"
                        :locked="locked"
                        :prepare="() => save(true)"
                        @design="takeDesign"
                        @caption="useCaption"
                        @live="liveData = $event"
                    />
                </section>

                <aside style="flex: 1.1 1 290px; min-width: 0; display: flex; flex-direction: column; gap: 16px" class="rise d4">
                    <section class="panel">
                        <div class="ph"><span class="eyb"><b>02</b>·<span>{{ t('studio.editor.wordsHead') }}</span></span><span class="sp"></span><span class="tag">{{ it.type_label?.toUpperCase() }}</span></div>
                        <div class="pb" style="display: flex; flex-direction: column; gap: 12px">
                            <p v-if="locked" class="tx muted">{{ t('studio.editor.locked') }}</p>
                            <div class="fld"><label class="lab" for="ed-hk">{{ t('studio.editor.field.hook') }}</label><input id="ed-hk" v-model="form.hook" class="in" maxlength="160" :lang="lc" :disabled="locked" /><span v-if="formErr.hook" class="hint" style="color: #b91c1c">{{ formErr.hook }}</span></div>
                            <div class="fld"><label class="lab" for="ed-sub">{{ t('studio.editor.field.subline') }}</label><input id="ed-sub" v-model="form.subline" class="in" maxlength="200" :lang="lc" :disabled="locked" /><span v-if="formErr.subline" class="hint" style="color: #b91c1c">{{ formErr.subline }}</span></div>
                            <div class="fld"><label class="lab" for="ed-terms">{{ t('studio.editor.field.terms') }}</label><input id="ed-terms" v-model="form.terms" class="in" maxlength="160" :lang="lc" :disabled="locked" /><span v-if="formErr.terms" class="hint" style="color: #b91c1c">{{ formErr.terms }}</span></div>
                            <div class="fld">
                                <label class="lab" for="ed-bd">{{ bodyLabel }}</label>
                                <textarea id="ed-bd" v-model="form.caption" class="in" maxlength="2200" style="height: 92px; padding: 9px 11px; line-height: 1.45; resize: vertical; font-size: 13px" :lang="lc" :disabled="locked"></textarea>
                                <span v-if="formErr.caption" class="hint" style="color: #b91c1c">{{ formErr.caption }}</span>
                                <span v-if="it.type === 'sms'" class="hint mono">{{ smsCount }}</span>
                            </div>
                            <div class="fld"><label class="lab" for="ed-cta">{{ t('studio.editor.field.cta') }}</label><input id="ed-cta" v-model="form.cta" class="in" maxlength="80" :lang="lc" list="ed-cta-list" /><datalist id="ed-cta-list"><option value="WhatsApp karo"></option><option value="Call karo"></option><option value="Dukaan ka raasta"></option><option value="Offer dekho"></option></datalist><span v-if="formErr.cta" class="hint" style="color: #b91c1c">{{ formErr.cta }}</span></div>
                            <template v-if="true">
                                <div class="fld fade"><label class="lab" for="ed-title">{{ t('studio.editor.field.title') }}</label><input id="ed-title" v-model="form.title" class="in" maxlength="120" /><span v-if="formErr.title" class="hint" style="color: #b91c1c">{{ formErr.title }}</span></div>
                                <div v-if="hashtags.length" class="fld fade"><span class="lab">{{ t('studio.editor.field.hashtags') }}</span><div class="chips"><span v-for="h in hashtags" :key="h" class="chip">{{ h }}</span></div></div>
                            </template>
                            <div style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap">
                                <button type="button" class="btn bs sm" :disabled="!dirty || saving" @click="save()">{{ saving ? t('studio.saving') : t('studio.editor.saveWords') }}</button>
                                <button v-if="dirty" type="button" class="btn bg sm" @click="resetForm">{{ t('studio.editor.discard') }}</button>
                                <span v-if="dirty" class="tx muted">{{ t('studio.editor.unsaved') }}</span>
                            </div>
                        </div>
                    </section>

                    <section class="panel">
                        <div class="ph"><span class="eyb"><b>03</b>·<span>{{ t('studio.editor.whereHead') }}</span></span><span class="sp"></span><span :class="STATUS_CLS[it.status] || 'st'">{{ label('studio.status', it.status) }}</span></div>
                        <button v-for="c in chans" :key="c.id" type="button" class="row" style="padding: 9px 12px" role="switch" :aria-checked="it.channels?.includes(c.id)" :disabled="!open || patching === 'channels'" @click="toggleCh(c.id)">
                            <span class="mt sm lt">{{ c.m }}</span><span class="grow ts" style="font-weight: 500">{{ c.n }}</span><span :class="c.sw"></span>
                        </button>
                        <div v-if="open" class="pb" style="display: flex; flex-direction: column; gap: 10px">
                            <label class="fld"><span class="lab">{{ t('studio.editor.goesOutAt') }}</span><input v-model="at" type="datetime-local" class="in" /></label>
                            <span v-if="actErr" class="tx" style="color: #b91c1c" role="alert">{{ actErr }}</span>
                            <div style="display: flex; gap: 8px; flex-wrap: wrap">
                                <button type="button" class="btn bp sm" :disabled="!!busy" @click="schedule">{{ busy === 'final:schedule' ? t('studio.editor.final.making') : busy === 'schedule' ? t('studio.editor.scheduling') : t('studio.editor.confirm.schedule') }}</button>
                                <button type="button" class="btn bs sm" :disabled="!!busy" @click="run('publish', { channels: it.channels })">{{ busy === 'final:publish' ? t('studio.editor.final.making') : busy === 'publish' ? t('studio.editor.posting') : t('studio.editor.postNow') }}</button>
                                <span class="sp"></span>
                                <button type="button" class="btn bg sm" :disabled="!!busy" @click="skip">{{ busy === 'skip' ? t('studio.editor.skipping') : t('studio.auto.skip') }}</button>
                            </div>
                            <span v-if="due" class="tx muted">{{ t('studio.editor.dueNote', { n: due }) }}</span>
                        </div>
                        <div v-else class="pb" style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap">
                            <span class="tx muted">{{ statusText }}.</span>
                            <button v-if="canUndo" type="button" class="btn bs sm" @click="unpublish">{{ t('studio.editor.undoPost') }}</button>
                            <NuxtLink v-if="it.status === 'posted'" class="btn bg sm" to="/app/results">{{ t('studio.editor.seeResults') }}</NuxtLink>
                        </div>
                    </section>

                    <section class="panel">
                        <div class="ph"><span class="eyb"><b>04</b>·<span>{{ t('studio.editor.trustHead') }}</span></span><span class="sp"></span><span class="mono">{{ it.trust_score }} / 100</span></div>
                        <div class="pb" style="display: flex; flex-direction: column; gap: 7px">
                            <template v-for="c in checks" :key="c.key">
                                <span :class="c.ok ? 'st ok' : 'st warn'">{{ c.label }}</span>
                                <span v-if="!c.ok" class="tx muted" style="margin: -3px 0 3px">{{ c.tip }}</span>
                            </template>
                            <span v-if="dirty" class="tx muted">{{ t('studio.editor.recheck') }}</span>
                        </div>
                    </section>
                </aside>
            </div>
        </template>
    </div>
</template>

<style scoped>
.live-note {
    display: block;
    margin-top: 6px;
    text-align: center;
    font-size: 12px;
}
/* The hidden editor keeps its size (so its canvas stays fitted) but takes no room and cannot be reached. */
.adv-off {
    position: absolute;
    left: 0;
    right: 0;
    height: 0;
    overflow: hidden;
    visibility: hidden;
    pointer-events: none;
}
.ed-left {
    flex: 1 1 260px;
    max-width: 300px;
    min-width: 0;
}
@media (max-width: 899px) {
    .ed-left {
        max-width: none;
    }
}
.stage {
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    min-height: 560px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 16px;
    padding: 24px;
}
.phone {
    width: 290px;
    max-width: 100%;
    border: 1px solid #cbd5e1;
    border-radius: 28px;
    background: #fff;
    padding: 10px;
    box-shadow: 0 20px 40px -24px rgba(15, 23, 42, 0.3);
}
.scr2 {
    border-radius: 20px;
    background: #f1f5f9;
    overflow: hidden;
    display: flex;
    flex-direction: column;
}
.msg {
    align-self: flex-start;
    max-width: 88%;
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 4px 14px 14px 14px;
    overflow: hidden;
    font-size: 13px;
    line-height: 19px;
}
.mbtn {
    display: block;
    text-align: center;
    padding: 8px;
    border-top: 1px solid #e2e8f0;
    font-weight: 500;
    font-size: 13px;
    color: #1d4ed8;
}
.toran {
    position: absolute;
    left: 0;
    right: 0;
    top: 0;
    height: 22px;
    z-index: 2;
    width: 100%;
}
.cmd {
    transition: all 0.15s;
}
.dz {
    position: relative;
    max-width: 100%;
}
.dz img {
    display: block;
    width: 100%;
    height: auto;
    border-radius: 6px;
    box-shadow: 0 24px 48px -28px rgba(15, 23, 42, 0.45);
}
.dz.making {
    min-width: min(100%, 340px);
}
.dz .dim-img {
    opacity: 0.25;
    filter: grayscale(0.6);
}
.dz.making .dz-progress {
    position: relative;
}
.dz.making img + .dz-progress {
    position: absolute;
    left: 12px;
    right: 12px;
    top: 50%;
    transform: translateY(-50%);
}
.pk {
    display: grid;
    grid-template-columns: 58px 12px minmax(0, 1fr) auto;
    gap: 10px;
    align-items: center;
    padding: 12px 18px;
    border-bottom: 1px solid #e2e8f0;
    color: #0f172a;
    text-decoration: none;
    transition: background 0.15s;
}
.pk:last-child {
    border-bottom: 0;
}
.pk:hover {
    background: #f8fafc;
}
.pk-hook {
    display: block;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.pk-tags {
    display: flex;
    gap: 6px;
    align-items: center;
}
@media (max-width: 599px) {
    .stage {
        min-height: 0;
        padding: 16px;
    }
    .pk {
        grid-template-columns: 48px 10px minmax(0, 1fr);
        padding: 12px 14px;
    }
    .pk-tags {
        grid-column: 3;
    }
}
</style>
