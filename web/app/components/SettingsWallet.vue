<script setup lang="ts">
// Settings › Wallet: balance from the account, history from GET billing, add money with
// POST wallet/topup {amount_paise}. Recorded as a UPI payment; no gateway is wired yet.
const emit = defineEmits<{ status: [[string, string]] }>();
const api = useApi();
const auth = useAuth();
const toast = useToast();
const { confirm } = useConfirm();
const { t, locale } = useI18n();

const { data, pending, error, refresh } = useApiData<any>('billing', 'billing');
const wallet = computed(() => auth.account?.wallet_paise ?? 0);
const history = computed<any[]>(() => data.value?.wallet_history ?? []);
watch([wallet, locale], ([w]) => emit('status', ['st ok', t('settings.wallet.status', { amount: inr(w, { paise: w % 100 !== 0 }) })]), { immediate: true });

const REASON_KEYS = ['topup', 'meta_ad', 'whatsapp', 'sms', 'refund'];
const reasonLabel = (reason: string) => (REASON_KEYS.includes(reason) ? t(`settings.wallet.reasons.${reason}`) : reason);
const AMTS = [500, 1000, 2000];
const amount = ref<number | ''>(1000);
const fieldErr = ref('');
const busy = ref(false);

async function addMoney() {
    fieldErr.value = '';
    const rupees = Number(amount.value);
    if (!rupees || rupees < 100) return (fieldErr.value = t('settings.wallet.min'));
    if (rupees > 50000) return (fieldErr.value = t('settings.wallet.max'));
    const paise = Math.round(rupees * 100);
    const ok = await confirm({
        title: t('settings.wallet.confirmTitle', { amount: inr(paise) }),
        body: t('settings.upiNote'),
        cost: `${inr(wallet.value, { paise: true })} → ${inr(wallet.value + paise, { paise: true })}`,
        confirm: t('settings.wallet.confirm', { amount: inr(paise) }),
    });
    if (!ok) return;
    busy.value = true;
    try {
        const res = await api<any>('wallet/topup', { method: 'POST', body: { amount_paise: paise } });
        auth.set(res.account);
        toast.ok(t('settings.wallet.added', { amount: inr(paise) }));
        refresh();
    } catch (e: any) {
        if (e.field('amount_paise')) fieldErr.value = e.field('amount_paise');
        else toast.error(e.message);
    } finally {
        busy.value = false;
    }
}
</script>

<template>
    <div class="fade">
        <div class="srow">
            <span style="min-width: 0">
                <span class="lm">{{ t('settings.wallet.title') }}</span>
                <span style="display: block; font: 600 40px/1.1 var(--f); letter-spacing: -0.04em; margin-top: 6px">{{ inr(wallet, { paise: wallet % 100 !== 0 }) }}</span>
                <span class="tx muted">{{ t('settings.wallet.hint') }}</span>
            </span>
            <form style="display: flex; flex-direction: column; gap: 8px; align-items: flex-end" novalidate @submit.prevent="addMoney">
                <span style="display: inline-flex; flex-wrap: wrap; gap: 8px; align-items: center; justify-content: flex-end">
                    <span class="seg" role="group" :aria-label="t('settings.wallet.amountAria')">
                        <button v-for="a in AMTS" :key="a" type="button" :class="amount === a ? 'on' : ''" @click="amount = a">{{ rupees(a) }}</button>
                    </span>
                    <label class="iw amt">
                        <span class="rs" aria-hidden="true">₹</span>
                        <input v-model.number="amount" class="in" type="number" min="100" max="50000" step="1" inputmode="numeric" :aria-label="t('settings.wallet.amountInput')" />
                    </label>
                    <button type="submit" class="btn bp" :disabled="busy">{{ busy ? t('settings.wallet.adding') : t('settings.wallet.add') }}</button>
                </span>
                <span v-if="fieldErr" class="err">{{ fieldErr }}</span>
            </form>
        </div>
        <div class="srow" style="grid-template-columns: minmax(0, 1fr); background: #fffbeb">
            <span class="tx" style="color: #8a5300">{{ t('settings.wallet.gatewayNote') }}</span>
        </div>
        <LoadState v-if="!data" :pending="pending" :error="error" :rows="4" @retry="refresh" />
        <p v-else-if="!history.length" class="tx muted" style="padding: 18px 22px">{{ t('settings.wallet.empty') }}</p>
        <div v-else class="tscroll">
            <table class="tbl">
                <thead>
                    <tr><th>{{ t('settings.wallet.colDate') }}</th><th>{{ t('settings.wallet.colWhat') }}</th><th>{{ t('settings.wallet.colDetail') }}</th><th style="text-align: right">{{ t('settings.wallet.colAmount') }}</th><th style="text-align: right">{{ t('settings.wallet.colBalance') }}</th></tr>
                </thead>
                <tbody>
                    <tr v-for="row in history" :key="row.id" style="cursor: default">
                        <td class="mono" style="white-space: nowrap">{{ day(row.created_at).toUpperCase() }}</td>
                        <td>{{ reasonLabel(row.reason) }}</td>
                        <td class="muted">{{ row.description }}{{ row.reference ? ' · ' + row.reference : '' }}</td>
                        <td class="mono" style="text-align: right; white-space: nowrap">{{ (row.amount_paise > 0 ? '+ ' : '− ') + inr(Math.abs(row.amount_paise), { paise: row.amount_paise % 100 !== 0 }) }}</td>
                        <td class="mono muted" style="text-align: right; white-space: nowrap">{{ inr(row.balance_after_paise, { paise: row.balance_after_paise % 100 !== 0 }) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>

<style scoped>
.amt {
    position: relative;
    display: inline-flex;
    align-items: center;
    width: 110px;
}
.amt .in {
    height: 36px;
    padding-left: 24px;
}
.rs {
    position: absolute;
    left: 10px;
    color: #64748b;
    font-size: 13.5px;
    pointer-events: none;
}
@media (max-width: 640px) {
    form {
        align-items: flex-start !important;
    }
    form > span {
        justify-content: flex-start !important;
    }
}
</style>
