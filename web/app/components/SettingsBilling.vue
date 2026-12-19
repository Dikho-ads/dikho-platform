<script setup lang="ts">
// Settings › Plan & credits (owner only): GET billing (package, period, credit history), change
// package (POST billing/package), buy a credit pack (POST credits/topup, paid plans only). Credit
// costs per format and per message come from GET studio. Free shows its free posts instead of
// credits. No payment gateway is wired yet, so nothing is actually charged.
const emit = defineEmits<{ status: [[string, string]] }>();
const api = useApi();
const auth = useAuth();
const toast = useToast();
const { confirm } = useConfirm();
const { t, locale } = useI18n();

const { data, pending, error, refresh } = useApiData<any>('billing', 'billing');
const { data: studio, error: studioErr } = useApiData<any>('studio', 'studio', { lazy: true });

const sub = computed(() => data.value?.subscription);
const pkg = computed(() => auth.account?.package);
const credits = computed(() => auth.account?.credits);
const packages = computed<any[]>(() => data.value?.packages ?? []);
const nextPkg = computed(() => packages.value.find((p) => p.id === sub.value?.next_package_id));
const current = computed(() => packages.value.find((p) => p.id === (sub.value?.package_id ?? pkg.value?.id)));
const packs = computed<any[]>(() => data.value?.credit_packs ?? []);
const history = computed<any[]>(() => data.value?.credit_history ?? []);
const formats = computed<any[]>(() => (studio.value?.formats ?? []).slice().sort((a: any, b: any) => a.credits - b.credits));
const messageCredits = computed<Record<string, number>>(() => studio.value?.message_credits ?? {});
const isFree = computed(() => auth.isFree);
const freePosts = computed(() => auth.account?.plan?.free_posts ?? null);
// Free cannot be picked when another of the owner's businesses already uses it.
const freeTaken = computed(() => !!data.value?.free_taken);
const unavailable = (p: any) => p.price_paise === 0 && freeTaken.value && p.id !== current.value?.id;

const STATUS_KEYS = ['active', 'cancelled', 'past_due'];
watch(
    [sub, pkg, locale],
    () => {
        if (!pkg.value) return;
        const active = sub.value?.status === 'active' || !sub.value;
        const status = active ? 'active' : (sub.value?.status ?? '');
        const label = STATUS_KEYS.includes(status) ? t(`settings.billing.statuses.${status}`) : status;
        emit('status', [active ? 'st ok live' : 'st warn', t('settings.billing.statusLine', { status: label, name: pkg.value.name })]);
    },
    { immediate: true },
);

const ticks = computed(() => {
    const on = Math.round(((credits.value?.percent_left ?? 0) / 100) * 50);
    return Array.from({ length: 50 }, (_, i) => ({ c: i < on ? 'on' : '', d: (0.1 + i * 0.012).toFixed(3) + 's' }));
});

// ---- change package ----
const showPlans = ref(auth.isFree);
const busy = ref<string | null>(null);
async function pickPlan(p: any) {
    if (!current.value || p.id === current.value.id || unavailable(p)) return;
    const up = p.price_paise > current.value.price_paise;
    const end = sub.value?.period_end ? day(sub.value.period_end) : t('settings.billing.renewal');
    const added = num(p.credits - current.value.credits);
    const price = inr(p.price_paise);
    const ok = await confirm(
        up
            ? {
                  title: t('settings.billing.upTitle', { name: p.name }),
                  body: t('settings.billing.upBody', { n: added, date: end, price }),
                  cost: t('settings.billing.upCost', { price, n: num(p.credits) }),
                  confirm: t('settings.billing.upgradeNow'),
              }
            : {
                  title: t('settings.billing.downTitle', { name: p.name }),
                  body: t('settings.billing.downBody', { current: current.value.name, date: end, n: num(p.credits) }),
                  cost: t('settings.billing.downCost', { price, date: end }),
                  confirm: t('settings.billing.downConfirm', { date: end }),
              },
    );
    if (!ok) return;
    busy.value = 'plan';
    try {
        const res = await api<any>('billing/package', { method: 'POST', body: { package_id: p.id } });
        data.value = res;
        auth.set(res.account);
        showPlans.value = false;
        toast.ok(up ? t('settings.billing.upToast', { name: p.name, n: added }) : t('settings.billing.downToast', { name: p.name, date: end }));
    } catch (e: any) {
        toast.error(e.message);
    } finally {
        busy.value = null;
    }
}

// ---- credit packs ----
const packIdx = ref(0);
const pack = computed(() => packs.value[packIdx.value]);
async function buy() {
    const p = pack.value;
    if (!p) return;
    const ok = await confirm({
        title: t('settings.billing.buyTitle', { n: num(p.credits) }),
        body: t('settings.upiNote'),
        cost: t('settings.billing.buyCost', { price: inr(p.price_paise), n: num(p.credits), from: credits.value?.left ?? 0, to: (credits.value?.left ?? 0) + p.credits }),
        confirm: t('settings.billing.buyPrice', { price: inr(p.price_paise) }),
    });
    if (!ok) return;
    busy.value = 'pack';
    try {
        const res = await api<any>('credits/topup', { method: 'POST', body: { credits: p.credits } });
        auth.set(res.account);
        toast.ok(t('settings.billing.buyToast', { n: num(p.credits), price: inr(p.price_paise) }));
        refresh();
    } catch (e: any) {
        toast.error(e.message);
    } finally {
        busy.value = null;
    }
}
</script>

<template>
    <div class="fade">
        <LoadState v-if="!data" :pending="pending" :error="error" :rows="6" @retry="refresh" />
        <template v-else>
            <div class="srow">
                <span style="display: flex; gap: 12px; align-items: center; min-width: 0">
                    <span class="mt">{{ (pkg?.name || '').slice(0, 2).toUpperCase() }}</span>
                    <span style="min-width: 0">
                        <span class="h-sm" style="display: block">{{ pkg?.name }}<template v-if="pkg?.price_paise"> · {{ t('settings.billing.perMonth', { price: inr(pkg.price_paise) }) }}</template></span>
                        <span class="tx muted">
                            {{ isFree ? t('settings.billing.freePostsLeft', { n: freePosts?.left ?? 0, total: freePosts?.total ?? 7 }) : t('settings.billing.creditsMonth', { n: num(pkg?.credits) }) }}<template v-if="sub && !isFree"> · {{ t('settings.billing.thisPeriod', { start: day(sub.period_start), end: day(sub.period_end) }) }} · {{ sub.autopay ? t('settings.billing.autopay') : t('settings.billing.renews', { date: day(sub.period_end) }) }}</template>
                        </span>
                        <span v-if="nextPkg" class="tx" style="display: block; color: #8a5300">{{ t('settings.billing.movesTo', { name: nextPkg.name, date: day(sub.period_end) }) }}</span>
                    </span>
                </span>
                <button type="button" class="btn bs sm" :aria-expanded="showPlans" @click="showPlans = !showPlans">{{ t('settings.billing.changePlan') }}</button>
            </div>
            <div v-if="showPlans" class="srow fade" style="grid-template-columns: minmax(0, 1fr)">
                <div class="plans">
                    <button
                        v-for="p in packages"
                        :key="p.id"
                        type="button"
                        :class="'plan' + (p.id === current?.id ? ' on' : '')"
                        :disabled="p.id === current?.id || busy === 'plan' || unavailable(p)"
                        @click="pickPlan(p)"
                    >
                        <span style="display: flex; justify-content: space-between; gap: 8px"><b>{{ p.name }}</b><span class="mono">{{ p.price_paise ? inr(p.price_paise) : t('settings.billing.free') }}</span></span>
                        <span class="tx muted">{{ p.blurb }}<template v-if="p.credits"> · {{ t('settings.billing.credits', { n: num(p.credits) }) }}</template></span>
                        <span class="tx" style="font-weight: 500">
                            {{ p.id === current?.id ? t('settings.billing.yourPlan') : unavailable(p) ? t('settings.billing.freeTaken') : p.price_paise > (current?.price_paise ?? 0) ? t('settings.billing.upgradeNow') : t('settings.billing.switchAtRenewal') }}
                        </span>
                    </button>
                </div>
                <span class="tx muted">{{ sub ? t('settings.billing.plansNoteOn', { date: day(sub.period_end) }) : t('settings.billing.plansNote') }}</span>
            </div>
            <div v-if="isFree && freePosts" class="srow">
                <span style="display: flex; flex-direction: column; gap: 6px; min-width: 0">
                    <span class="h-sm">{{ t('settings.billing.freePostsLeft', { n: freePosts.left, total: freePosts.total }) }}</span>
                    <span class="tx muted">{{ t('settings.billing.freeExplain') }}</span>
                </span>
            </div>
            <div v-if="!isFree" class="srow">
                <span style="display: flex; flex-direction: column; gap: 10px; min-width: 0">
                    <span><span class="h-sm">{{ t('settings.billing.creditsLeft', { n: num(credits?.left) }) }}</span><span class="tx muted">{{ ' ' + t('settings.billing.ofTotal', { total: num(credits?.total), date: credits ? day(credits.resets_on) : '' }) }}</span></span>
                    <span class="ticks" style="max-width: 560px"><i v-for="(k, i) in ticks" :key="i" :class="k.c" :style="{ animationDelay: k.d }"></i></span>
                </span>
                <span class="mono muted">{{ t('settings.billing.used', { n: num(credits?.used) }) }}</span>
            </div>
            <div v-if="!isFree" class="srow">
                <span>
                    <span class="h-sm" style="display: block">{{ t('settings.billing.topUp') }}</span>
                    <span class="tx muted">{{ pack ? t('settings.billing.topUpPack', { n: num(pack.credits), price: inr(pack.price_paise) }) : t('settings.billing.topUpHint') }}</span>
                </span>
                <span style="display: inline-flex; flex-wrap: wrap; gap: 8px; align-items: center">
                    <span class="seg" role="group" :aria-label="t('settings.billing.packsAria')">
                        <button v-for="(p, i) in packs" :key="p.credits" type="button" :class="packIdx === i ? 'on' : ''" @click="packIdx = i">{{ t('settings.billing.cr', { n: p.credits }) }}</button>
                    </span>
                    <button type="button" class="btn bp sm" :disabled="!pack || busy === 'pack'" @click="buy">{{ busy === 'pack' ? t('settings.billing.buying') : t('settings.billing.buyPrice', { price: pack ? inr(pack.price_paise) : '' }) }}</button>
                </span>
            </div>
            <div class="srow" style="grid-template-columns: minmax(0, 1fr); background: #fffbeb">
                <span class="tx" style="color: #8a5300">{{ t('settings.billing.gatewayNote') }}</span>
            </div>
            <div style="padding: 16px 22px 22px; display: flex; flex-direction: column; gap: 10px">
                <span class="lm">{{ t('settings.billing.costsTitle') }}</span>
                <LoadState v-if="!studio && !studioErr" pending :rows="3" />
                <p v-else-if="studioErr" class="tx muted">{{ t('settings.billing.priceListFailed') }}</p>
                <div v-else style="display: grid; grid-template-columns: repeat(auto-fit, minmax(min(260px, 100%), 1fr)); column-gap: 28px" class="receipt">
                    <div v-for="f in formats" :key="f.type" class="ln" style="border-bottom: 1px dashed #e2e8f0"><span>{{ f.label }}</span><span>{{ f.credits ? t('settings.billing.cr', { n: f.credits }) : t('settings.billing.freeLower') }}</span></div>
                    <div v-for="(n, ch) in messageCredits" :key="ch" class="ln" style="border-bottom: 1px dashed #e2e8f0">
                        <span>{{ t(`settings.billing.perPerson.${ch}`) }}</span><span>{{ t('settings.billing.cr', { n }) }}</span>
                    </div>
                </div>
                <p class="tx muted">{{ t('settings.billing.messagesNote') }}</p>
            </div>
            <div style="border-top: 1px solid #e2e8f0">
                <div style="padding: 14px 22px 6px"><span class="lm">{{ t('settings.billing.history') }}</span></div>
                <p v-if="!history.length" class="tx muted" style="padding: 0 22px 18px">{{ t('settings.billing.noHistory') }}</p>
                <div v-else class="tscroll">
                    <table class="tbl">
                        <thead>
                            <tr><th>{{ t('settings.billing.colDate') }}</th><th>{{ t('settings.billing.colWhat') }}</th><th style="text-align: right">{{ t('settings.billing.colCredits') }}</th><th style="text-align: right">{{ t('settings.billing.colLeft') }}</th></tr>
                        </thead>
                        <tbody>
                            <tr v-for="h in history" :key="h.id" style="cursor: default">
                                <td class="mono" style="white-space: nowrap">{{ day(h.created_at).toUpperCase() }}</td>
                                <td>{{ h.description }}</td>
                                <td class="mono" style="text-align: right; white-space: nowrap">{{ h.delta > 0 ? '+ ' + h.delta : '− ' + Math.abs(h.delta) }}</td>
                                <td class="mono muted" style="text-align: right">{{ num(h.balance_after) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </template>
    </div>
</template>

<style scoped>
.plans {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(min(200px, 100%), 1fr));
    gap: 10px;
}
.plan {
    display: flex;
    flex-direction: column;
    gap: 6px;
    padding: 12px;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    background: #fff;
    text-align: left;
    cursor: pointer;
    font: inherit;
    color: inherit;
    transition: border-color 0.15s, transform 0.2s var(--ease);
}
.plan:hover:not(:disabled) {
    border-color: #0f172a;
    transform: translateY(-1px);
}
.plan.on {
    border-color: #0f172a;
    box-shadow: inset 0 0 0 1px #0f172a;
    cursor: default;
}
.plan:disabled:not(.on) {
    opacity: 0.6;
}
</style>
