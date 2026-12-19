<script setup lang="ts">
definePageMeta({ layout: 'app', title: 'common.nav.results' });

const route = useRoute();
const router = useRouter();
const { t } = useI18n();

const RANGE_KEYS = ['week', 'last_week', 'month'] as const;
const RANGES = computed(() =>
    RANGE_KEYS.map((key) => ({ key, n: t(`home.results.range.${key}`), vs: t(key === 'month' ? 'home.results.vsMonth' : 'home.results.vsWeek') })),
);
// Dikho runs no ads for now, so ad spend is not a headline number.
const KPI_KEYS = ['views', 'chats', 'calls', 'qr_scans', 'offer_codes'];
const ANGLES = ['offer', 'trust', 'local', 'newness', 'festival', 'tip'];
const angleLabel = (angle: string | null) => (angle && ANGLES.includes(angle) ? t(`home.results.angle.${angle}`) : angle || '—');
const shade = ['#F1F5F9', '#CBD5E1', '#94A3B8', '#475569', '#0F172A'];

const rangeKey = computed(() => {
    const r = route.query.range;
    return RANGE_KEYS.some((x) => x === r) ? (r as string) : 'week';
});
const range = computed(() => RANGES.value.find((x) => x.key === rangeKey.value)!);

const { data, pending, error, refresh } = useApiData<any>('results', 'results', { query: () => ({ range: rangeKey.value }), watch: [rangeKey] });

function pick(key: string) {
    if (key === rangeKey.value) return;
    router.replace({ query: { ...route.query, range: key === 'week' ? undefined : key } });
}

// Count-up on load and on each range change.
const p = ref(1);
let raf = 0;
function animate() {
    if (!import.meta.client) return;
    cancelAnimationFrame(raf);
    const t0 = performance.now();
    p.value = 0;
    const tick = (t: number) => {
        p.value = Math.min(1, (t - t0) / 900);
        if (p.value < 1) raf = requestAnimationFrame(tick);
    };
    raf = requestAnimationFrame(tick);
}
onMounted(animate);
watch(data, animate);
onBeforeUnmount(() => cancelAnimationFrame(raf));
const e = computed(() => 1 - Math.pow(1 - p.value, 3));

const rangeLabel = computed(() => {
    const r = data.value?.range;
    if (!r) return '';
    const a = new Date(r.from + 'T00:00:00');
    const b = new Date(r.to + 'T00:00:00');
    const sameMonth = a.getMonth() === b.getMonth();
    return (sameMonth ? a.getDate() + ' – ' + day(b) : day(a) + ' – ' + day(b)).toUpperCase();
});

const kpis = computed(() =>
    KPI_KEYS.map((k) => {
        const total = data.value?.totals?.[k];
        const v = total ? Math.round(total.value * e.value) : null;
        const s = total && total.change != null ? pct(total.change) + ' ' + range.value.vs : total && total.previous === 0 ? t('home.results.noneBefore') : '—';
        return { l: t(`home.kpi.${k}`), v: v == null ? '—' : k === 'ad_spend_paise' ? inr(v) : num(v), s };
    }),
);

// ---- chart: chats (solid) and calls (dashed) per day ----
const days = computed<any[]>(() => data.value?.per_day ?? []);
const n = computed(() => days.value.length);
const dense = computed(() => n.value > 10);
const lab = (d: string, i: number) => (dense.value ? (i % 5 === 0 || i === n.value - 1 ? day(d) : '') : weekday(d));
const max = computed(() => Math.max(3, ...days.value.map((x) => Math.max(x.chats, x.calls))) * 1.15);
const X = (i: number) => (n.value > 1 ? 70 + i * (660 / (n.value - 1)) : 400);
const Y = (v: number) => 220 - (v / max.value) * 196;
const path = (arr: number[]) => arr.map((v, i) => (i ? 'L' : 'M') + X(i).toFixed(1) + ' ' + Y(v).toFixed(1)).join(' ');
const hov = ref(-1);
const hv = computed(() => (hov.value >= 0 && hov.value < n.value ? hov.value : Math.max(0, n.value - 1)));
const step = computed(() => (n.value > 1 ? 660 / (n.value - 1) : 660));
const grid = computed(() =>
    [0, 1, 2, 3].map((i) => {
        const v = Math.round((max.value / 3) * i);
        return { y: Y(v), ty: Y(v) + 4, v };
    }),
);
const chatPath = computed(() => path(days.value.map((x) => x.chats)));
const callPath = computed(() => path(days.value.map((x) => x.calls)));
const pts = computed(() =>
    days.value.map((x, i) => ({
        k: x.date,
        x: X(i),
        y: Y(x.chats),
        n: lab(x.date, i),
        r: i === hv.value ? 6 : dense.value ? 2.5 : 4,
        f: i === hv.value ? '#F2A007' : '#fff',
        gl: i === hv.value ? '#CBD5E1' : 'transparent',
        dl: 0.9 + Math.min(i, 10) * 0.08 + 's',
        rx: X(i) - step.value / 2,
        rw: step.value,
    })),
);
const tipX = computed(() => {
    const frac = X(hv.value) / 760;
    return frac > 0.7 ? `calc(${(frac * 100).toFixed(1)}% - 150px)` : `calc(${(frac * 100).toFixed(1)}% + 20px)`;
});
const tip = computed(() => {
    const x = days.value[hv.value];
    return x ? { n: eyebrowDate(x.date), c: x.chats, k: x.calls, v: x.views } : null;
});
const aria = computed(() => t('home.results.perDay.aria', { list: days.value.map((x) => day(x.date) + ' ' + x.chats).join(', ') }));

// ---- chats by weekday (stands in for the old reply heat map; the API has no hour-of-day data) ----
const byWeekday = computed(() => {
    const names = Array.from({ length: 7 }, (_, i) => weekday(new Date(2024, 0, 1 + i)));
    const sums = names.map(() => 0);
    days.value.forEach((x) => {
        const w = (new Date(x.date + 'T00:00:00').getDay() + 6) % 7;
        sums[w] += x.chats;
    });
    const top = Math.max(1, ...sums);
    return names.map((nm, i) => ({ nm, v: sums[i], bg: sums[i] === top && top > 0 ? '#F2A007' : shade[Math.min(4, Math.ceil((sums[i] / top) * 4))] }));
});

// ---- channels ----
const chans = computed(() => {
    const rows = (data.value?.per_channel ?? []).filter((c: any) => c.chats || c.views || c.qr_scans);
    const top = Math.max(1, ...rows.map((c: any) => c.chats));
    return rows
        .slice()
        .sort((a: any, b: any) => b.chats - a.chats || b.views - a.views)
        .map((c: any, i: number) => ({ n: CHANNEL_LABEL[c.channel] || c.channel, v: c.chats, views: c.views, w: (c.chats / top) * 100 + '%', dl: 0.3 + i * 0.08 + 's', qr: c.qr_scans, calls: c.calls }));
});

// ---- ad money, win-back, top ----
const ads = computed(() => data.value?.ads);
const costPerChat = computed(() => data.value?.insights?.cost_per_chat_paise ?? (ads.value?.chats ? Math.round(ads.value.spend_paise / ads.value.chats) : null));
const adChange = computed(() => data.value?.totals?.ad_spend_paise?.change);
const wb = computed(() => data.value?.win_back ?? { sent: 0, replies: 0, cost_paise: 0 });
const wbCells = computed(() => {
    const sent = wb.value.sent;
    const cells = Math.min(sent, 30);
    if (!cells) return [];
    const on = Math.round((wb.value.replies / sent) * cells);
    return Array.from({ length: cells }, (_, i) => ({ c: i < on ? '#0F172A' : '#E2E8F0', d: 0.4 + Math.min(i, 14) * 0.04 + 's' }));
});
const top = computed<any[]>(() => data.value?.top ?? []);
const where = (piece: any) => (piece.channels || []).map((c: string) => CHANNEL_LABEL[c] || c).join(', ') || '—';
const insights = computed(() => data.value?.insights ?? {});
// AI insights from dikho-backend, already in the visitor's language.
const aiBlocks = computed<any[]>(() => ['shop', 'market'].map((kind) => data.value?.ai_insights?.[kind]).filter((block) => block?.items?.length));
const TREND: Record<string, string> = { up: '↑', down: '↓', flat: '→' };
const bestLine = computed(() =>
    [
        insights.value.best_day ? t('home.results.hook.bestDay', { day: insights.value.best_day }) : '',
        insights.value.best_time ? t('home.results.hook.bestTime', { time: insights.value.best_time }) : '',
    ]
        .filter(Boolean)
        .join(' · '),
);
const replyRate = computed(() => {
    const pctReplied = Math.round((wb.value.replies / wb.value.sent) * 100);
    return wb.value.sent > 30 ? t('home.results.winback.rateBlocks', { pct: pctReplied, n: Math.round(wb.value.sent / 30) }) : t('home.results.winback.rate', { pct: pctReplied });
});

function exportCsv() {
    const rows = [['date', 'views', 'chats', 'calls', 'qr_scans'], ...days.value.map((x) => [x.date, x.views, x.chats, x.calls, x.qr_scans])];
    const blob = new Blob([rows.map((r) => r.join(',')).join('\n')], { type: 'text/csv' });
    const a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = `results-${data.value?.range?.from}-to-${data.value?.range?.to}.csv`;
    a.click();
    setTimeout(() => URL.revokeObjectURL(a.href), 1000);
}
</script>

<template>
    <div class="wrap">
        <div class="rise" style="display: flex; flex-wrap: wrap; align-items: flex-end; gap: 12px">
            <div style="display: flex; flex-direction: column; gap: 8px; flex: 1 1 360px">
                <span class="eyb"><b>{{ t('home.results.eyebrow') }}</b>·<span>{{ rangeLabel || range.n.toUpperCase() }}</span></span>
                <h1 class="h-lg">{{ t('home.results.title') }}</h1>
                <p class="ts muted">{{ t('home.results.lead') }}</p>
            </div>
            <div class="seg" role="group" :aria-label="t('home.results.period')">
                <button v-for="x in RANGES" :key="x.key" type="button" :class="rangeKey === x.key ? 'on' : ''" :aria-pressed="rangeKey === x.key" @click="pick(x.key)">{{ x.n }}</button>
            </div>
            <button type="button" class="btn bs" :disabled="!days.length" @click="exportCsv">
                <svg class="i s" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4v12M7 11l5 5 5-5M4 16v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3"></path></svg>{{ t('home.results.export') }}
            </button>
        </div>

        <div v-if="!data" class="panel">
            <LoadState :pending="pending" :error="error" :rows="6" @retry="refresh" />
        </div>

        <template v-else>
            <p v-if="error" class="err">{{ t('home.results.couldNotRefresh', { message: error.message }) }} <button type="button" class="btn bg sm" @click="() => refresh()">{{ t('common.load.retry') }}</button></p>
            <div class="strip rise d1" :style="{ opacity: pending ? 0.6 : 1, transition: 'opacity .15s' }">
                <div v-for="k in kpis" :key="k.l"><span class="lm">{{ k.l }}</span><span class="num">{{ k.v }}</span><span class="tx muted">{{ k.s }}</span></div>
            </div>

            <section v-if="aiBlocks.length" class="panel rise d2">
                <div class="ph"><span class="eyb"><b>AI</b>·<span>{{ t('home.results.ai.head') }}</span></span></div>
                <div class="pb ai-grid">
                    <div v-for="block in aiBlocks" :key="block.kind" style="display: flex; flex-direction: column; gap: 12px; min-width: 0">
                        <span class="lm">{{ t(`home.results.ai.${block.kind}`) }}</span>
                        <p v-if="block.headline" class="h-md">{{ block.headline }}</p>
                        <div v-for="(x, i) in block.items" :key="i" class="ai-item">
                            <span class="ts" style="font-weight: 500">
                                {{ x.title }}<span v-if="x.trend" class="mono muted" :title="t(`home.results.ai.trend.${x.trend}`)" :aria-label="t(`home.results.ai.trend.${x.trend}`)"> {{ TREND[x.trend] }}</span>
                            </span>
                            <span v-if="x.body" class="tx muted">{{ x.body }}</span>
                            <span v-if="x.action" class="st ok" style="font-size: 12.5px">{{ x.action }}</span>
                            <span v-if="x.sources?.length" class="tx muted">
                                {{ t('home.results.ai.sources') }}
                                <template v-for="(s, j) in x.sources" :key="s.url"><template v-if="j">, </template><a class="lnk" :href="s.url" target="_blank" rel="noopener noreferrer">{{ s.title }}</a></template>
                            </span>
                        </div>
                    </div>
                </div>
            </section>

            <div style="display: flex; flex-wrap: wrap; gap: 20px; align-items: stretch">
                <section class="panel rise d2" style="flex: 2 1 560px; min-width: 0">
                    <div class="ph">
                        <span class="eyb"><b>01</b>·<span>{{ t('home.results.perDay.head') }}</span></span><span class="sp"></span>
                        <span style="display: inline-flex; gap: 14px" class="tx muted">
                            <span style="display: inline-flex; gap: 6px; align-items: center"><span style="width: 16px; height: 2px; background: #0f172a"></span>{{ t('home.kpi.chats') }}</span>
                            <span style="display: inline-flex; gap: 6px; align-items: center"><span style="width: 16px; border-top: 2px dashed #94a3b8"></span>{{ t('home.kpi.calls') }}</span>
                        </span>
                    </div>
                    <div v-if="!days.length" class="pb tx muted">{{ t('home.results.perDay.none') }}</div>
                    <div v-else class="pb" style="position: relative" @mouseleave="hov = -1">
                        <svg :key="rangeKey" viewBox="0 0 760 250" width="100%" role="img" :aria-label="aria" style="display: block; overflow: visible">
                            <g v-for="g in grid" :key="g.v"><line x1="40" x2="750" :y1="g.y" :y2="g.y" stroke="#E2E8F0"></line><text x="30" :y="g.ty" text-anchor="end" font-family="Geist Mono" font-size="11" fill="#94A3B8">{{ g.v }}</text></g>
                            <path class="draw" style="--len: 1400" :d="callPath" fill="none" stroke="#94A3B8" stroke-width="1.8" stroke-dasharray="5 5"></path>
                            <path class="draw" style="--len: 1400" :d="chatPath" fill="none" stroke="#0F172A" stroke-width="2.2" stroke-linejoin="round"></path>
                            <g v-for="(pt, i) in pts" :key="pt.k">
                                <line :x1="pt.x" :x2="pt.x" y1="16" y2="220" :stroke="pt.gl"></line>
                                <circle :cx="pt.x" :cy="pt.y" :r="pt.r" :fill="pt.f" stroke="#0F172A" stroke-width="2" class="fade" :style="`animation-delay: ${pt.dl}`"></circle>
                                <text :x="pt.x" y="242" text-anchor="middle" font-family="Geist Mono" font-size="11" fill="#64748B">{{ pt.n }}</text>
                                <rect :x="pt.rx" y="10" :width="pt.rw" height="215" fill="transparent" @mouseenter="hov = i" @click="hov = i"></rect>
                            </g>
                        </svg>
                        <div
                            v-if="tip"
                            class="panel"
                            :style="`position: absolute; top: 18px; left: ${tipX}; padding: 8px 12px; box-shadow: 0 8px 20px rgba(15,23,42,.08); transition: left .25s var(--ease); pointer-events: none; white-space: nowrap`"
                        >
                            <span class="mono" style="display: block; color: #64748b">{{ tip.n }}</span><i18n-t keypath="home.results.perDay.tip" tag="span" class="ts" scope="global"><template #chats><b>{{ tip.c }}</b></template><template #calls><b>{{ tip.k }}</b></template></i18n-t>
                        </div>
                    </div>
                </section>
                <section style="flex: 1 1 300px; min-width: 0; display: flex; flex-direction: column; gap: 20px">
                    <div class="panel rise d3">
                        <div class="ph"><span class="eyb"><b>02</b>·<span>{{ t('home.results.hook.head') }}</span></span><span class="sp"></span><span v-if="data.posted != null" class="mono muted">{{ t('home.results.hook.posted', { n: num(data.posted) }) }}</span></div>
                        <div class="pb" style="display: flex; flex-direction: column; gap: 12px">
                            <template v-if="insights.best_hook">
                                <p class="h-md">“{{ insights.best_hook }}”</p>
                                <p class="tx muted">{{ bestLine }}</p>
                                <NuxtLink class="btn bp sm" to="/app/create" style="align-self: flex-start"><svg class="i s" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 11a8 8 0 1 0-2.3 5.7M20 4v7h-7"></path></svg>{{ t('home.results.hook.repeat') }}</NuxtLink>
                            </template>
                            <template v-else>
                                <p class="tx muted">{{ t('home.results.hook.notEnough') }}</p>
                                <NuxtLink class="btn bs sm" to="/app/create" style="align-self: flex-start">{{ t('home.results.hook.makePost') }}</NuxtLink>
                            </template>
                        </div>
                    </div>
                    <div class="panel rise d4">
                        <div class="ph"><span class="eyb"><b>03</b>·<span>{{ t('home.results.reply.head') }}</span></span><span class="sp"></span><span v-if="insights.best_time" class="mono muted">{{ t('home.results.reply.best', { time: insights.best_time }) }}</span></div>
                        <div class="pb" style="display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); gap: 4px; align-items: center">
                            <span v-for="w in byWeekday" :key="w.nm" class="mono" style="font-size: 10.5px; color: #94a3b8; text-align: center">{{ w.nm }}</span>
                            <span v-for="w in byWeekday" :key="'c' + w.nm" class="hm" :style="`background: ${w.bg}`" :title="t('home.results.reply.cellTitle', { day: w.nm, n: w.v })"></span>
                            <span v-for="w in byWeekday" :key="'v' + w.nm" class="mono" style="font-size: 11px; text-align: center">{{ w.v }}</span>
                        </div>
                        <p class="tx muted" style="padding: 0 18px 16px">{{ t('home.results.reply.note') }}</p>
                    </div>
                </section>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(min(300px, 100%), 1fr)); gap: 20px">
                <section class="panel rise d4">
                    <div class="ph"><span class="eyb"><b>04</b>·<span>{{ t('home.results.channels.head') }}</span></span><span class="sp"></span><span class="mono muted" style="font-size: 11px">{{ t('home.results.channels.cols') }}</span></div>
                    <div class="pb" style="display: flex; flex-direction: column; gap: 12px">
                        <p v-if="!chans.length" class="tx muted">{{ t('home.results.channels.none') }}</p>
                        <div v-for="x in chans" :key="x.n" class="chrow" :title="t('home.results.channels.rowTitle', { channel: x.n, chats: x.v, calls: x.calls, qr: x.qr, views: x.views })">
                            <span class="ts">{{ x.n }}</span>
                            <span class="bar-t" style="height: 8px"><i :style="`width: ${x.w}; animation-delay: ${x.dl}`"></i></span>
                            <span class="mono" style="text-align: right">{{ x.v }}</span>
                            <span class="mono muted" style="text-align: right; font-size: 11px">{{ num(x.views) }}</span>
                        </div>
                    </div>
                </section>
                <!-- Ads: only for businesses that ran ads before Dikho stopped offering them. -->
                <section v-if="ads?.spend_paise" class="panel rise d5">
                    <div class="ph">
                        <span class="eyb"><b>05</b>·<span>{{ t('home.results.ads.head') }}</span></span><span class="sp"></span>
                        <span :class="ads?.spend_paise ? 'st ok' : 'st'">{{ ads?.spend_paise ? t('home.results.ads.spent') : t('home.results.ads.noAds') }}</span>
                    </div>
                    <div class="pb receipt">
                        <div class="ln"><span class="muted">{{ t('home.results.ads.spentPeriod') }}</span><span>{{ inr(ads?.spend_paise ?? 0) }}</span></div>
                        <div class="ln"><span class="muted">{{ t('home.results.ads.chatsFromAd') }}</span><span>{{ num(ads?.chats ?? 0) }}</span></div>
                        <div class="ln"><span class="muted">{{ t('home.results.ads.spend', { vs: range.vs }) }}</span><span>{{ adChange == null ? '—' : pct(adChange) }}</span></div>
                        <div class="ln tot"><span>{{ t('home.results.ads.costPerChat') }}</span><span>{{ costPerChat ? inr(costPerChat) : '—' }}</span></div>
                    </div>
                </section>
                <section class="panel rise d6">
                    <div class="ph"><span class="eyb"><b>06</b>·<span>{{ t('home.results.winback.head') }}</span></span><span class="sp"></span><span v-if="wb.cost_paise" class="mono muted">{{ inr(wb.cost_paise, { paise: true }) }}</span></div>
                    <div v-if="wb.sent" class="pb" style="display: flex; flex-direction: column; gap: 10px">
                        <i18n-t keypath="home.results.winback.replied" tag="p" class="muted" scope="global">
                            <template #replies><span class="num" style="color: #0f172a">{{ num(wb.replies) }}</span></template>
                            <template #sent>{{ num(wb.sent) }}</template>
                        </i18n-t>
                        <div :style="`display: grid; grid-template-columns: repeat(${wbCells.length}, minmax(0, 1fr)); gap: 3px`">
                            <span v-for="(w, i) in wbCells" :key="i" class="gy" :style="`height: 22px; border-radius: 3px; background: ${w.c}; animation-delay: ${w.d}`"></span>
                        </div>
                        <p class="tx muted">{{ replyRate }}</p>
                    </div>
                    <div v-else class="pb" style="display: flex; flex-direction: column; gap: 10px; align-items: flex-start">
                        <p class="tx muted">{{ t('home.results.winback.none') }}</p>
                        <NuxtLink class="btn bs sm" to="/app/customers?stage=lapsed">{{ t('home.results.winback.seeLapsed') }}</NuxtLink>
                    </div>
                </section>
            </div>

            <section class="panel rise d6" style="overflow: hidden">
                <div class="ph"><span class="eyb"><b>07</b>·<span>{{ t('home.results.top.head', { range: range.n.toLowerCase() }) }}</span></span></div>
                <div v-if="!top.length" class="pb" style="display: flex; flex-direction: column; gap: 10px; align-items: flex-start">
                    <p class="tx muted">{{ t('home.results.top.none') }}</p>
                    <NuxtLink class="btn bs sm" to="/app/studio/auto">{{ t('home.results.top.seeReady') }}</NuxtLink>
                </div>
                <div v-else class="tscroll">
                    <table class="tbl">
                        <thead>
                            <tr>
                                <th>{{ t('home.results.top.piece') }}</th>
                                <th>{{ t('home.results.top.where') }}</th>
                                <th>{{ t('home.results.top.angle') }}</th>
                                <th style="text-align: right">{{ t('home.results.top.views') }}</th>
                                <th style="text-align: right">{{ t('home.results.top.chats') }}</th>
                                <th style="text-align: right">{{ t('home.results.top.calls') }}</th>
                                <th style="text-align: right">{{ t('home.results.top.qr') }}</th>
                                <th style="text-align: right">{{ t('home.results.top.trust') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="piece in top" :key="piece.id" style="cursor: default">
                                <td>
                                    <span style="display: inline-flex; gap: 8px; align-items: center">
                                        <span :class="'ty ' + typeDot(piece.type)" :title="piece.type_label"></span>
                                        <span style="display: flex; flex-direction: column; gap: 2px; min-width: 0">
                                            <b style="font-weight: 500">{{ piece.hook || piece.title }}</b><span class="mono muted" style="font-size: 11px">{{ piece.type_label }}{{ piece.posted_at ? ' · ' + day(piece.posted_at) : '' }}</span>
                                        </span>
                                    </span>
                                </td>
                                <td class="muted">{{ where(piece) }}</td>
                                <td>{{ angleLabel(piece.angle) }}</td>
                                <td class="mono" style="text-align: right">{{ num(piece.metrics?.views) }}</td>
                                <td class="mono" style="text-align: right">{{ num(piece.metrics?.chats) }}</td>
                                <td class="mono" style="text-align: right">{{ num(piece.metrics?.calls) }}</td>
                                <td class="mono" style="text-align: right">{{ num(piece.metrics?.qr_scans) }}</td>
                                <td class="mono" style="text-align: right">{{ piece.trust_score ?? '—' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </template>
    </div>
</template>

<style scoped>
.hm {
    aspect-ratio: 1.6;
    border-radius: 5px;
    transition: transform 0.2s var(--ease);
}
.hm:hover {
    transform: scale(1.08);
}
.ai-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(min(300px, 100%), 1fr));
    gap: 24px;
}
.ai-item {
    display: flex;
    flex-direction: column;
    gap: 4px;
    padding-top: 10px;
    border-top: 1px solid #e2e8f0;
}
.chrow {
    display: grid;
    grid-template-columns: 130px minmax(0, 1fr) 30px 44px;
    gap: 10px;
    align-items: center;
}
@media (max-width: 420px) {
    .chrow {
        grid-template-columns: 104px minmax(0, 1fr) 26px 40px;
        gap: 8px;
    }
}
</style>
