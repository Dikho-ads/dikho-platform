<script setup lang="ts">
// Settings › Connections: GET connections, link (PATCH connections/{provider} {account}) and
// unlink ({disconnect:true}). Linking only records the account; the provider's own sign-in
// finishes it later, so a fresh link shows as "Waiting for sign-in" (status pending).
const emit = defineEmits<{ status: [[string, string]] }>();
const api = useApi();
const toast = useToast();
const { confirm } = useConfirm();
const { t, locale } = useI18n();

const { data, pending, error, refresh } = useApiData<{ data: any[] }>('connections', 'connections');
const list = computed(() => data.value?.data ?? []);
watch(
    [list, locale],
    ([l]) => {
        if (l.length) emit('status', ['st ok', t('settings.channels.status', { n: l.filter((c) => c.status === 'connected').length, total: l.length })]);
    },
    { immediate: true },
);

const MARKS: Record<string, string> = { whatsapp: 'WA', instagram: 'IG', facebook: 'FB', google: 'GB', meta_ads: 'AD', upi: 'UPI' };
const SAMPLE: Record<string, string> = { whatsapp: '+91 98200 00147', instagram: '@yourshop', upi: 'yourname@upi' };
const P = computed<Record<string, { m: string; n: string; d: string; ph: string }>>(() =>
    Object.fromEntries(
        Object.entries(MARKS).map(([key, m]) => [
            key,
            { m, n: t(`settings.channels.providers.${key}.name`), d: t(`settings.channels.providers.${key}.desc`), ph: SAMPLE[key] ?? t(`settings.channels.providers.${key}.placeholder`) },
        ]),
    ),
);
const ST = computed<Record<string, [string, string]>>(() => ({
    connected: ['st ok', t('settings.channels.connected')],
    pending: ['st warn', t('settings.channels.pending')],
    not_linked: ['st', t('settings.channels.notLinked')],
}));

// useAsyncData data is a shallow ref in Nuxt 4: replace the row so the list re-renders.
function put(row: any) {
    data.value = { data: list.value.map((x) => (x.provider === row.provider ? row : x)) };
}

const editing = ref<string | null>(null);
const account = ref('');
const busy = ref<string | null>(null);
const fieldErr = ref('');

function startLink(c: any) {
    editing.value = c.provider;
    account.value = c.account ?? '';
    fieldErr.value = '';
}
async function link(c: any) {
    busy.value = c.provider;
    fieldErr.value = '';
    try {
        const res = await api<{ data: any }>(`connections/${c.provider}`, { method: 'PATCH', body: { account: account.value.trim() || null } });
        put(res.data);
        editing.value = null;
        toast.ok(t('settings.channels.savedToast', { name: P.value[c.provider]?.n ?? c.provider }));
    } catch (e: any) {
        if (e.field('account')) fieldErr.value = e.field('account');
        else toast.error(e.message);
    } finally {
        busy.value = null;
    }
}
async function unlink(c: any) {
    const name = P.value[c.provider]?.n ?? c.provider;
    const ok = await confirm({ title: t('settings.channels.unlinkTitle', { name }), body: t('settings.channels.unlinkBody', { name }), confirm: t('settings.channels.unlink'), danger: true });
    if (!ok) return;
    busy.value = c.provider;
    try {
        const res = await api<{ data: any }>(`connections/${c.provider}`, { method: 'PATCH', body: { disconnect: true } });
        put(res.data);
        toast.ok(t('settings.channels.unlinked', { name }));
    } catch (e: any) {
        toast.error(e.message);
    } finally {
        busy.value = null;
    }
}
</script>

<template>
    <div class="fade">
        <LoadState v-if="!data" :pending="pending" :error="error" :rows="5" @retry="refresh" />
        <p v-else-if="!list.length" class="tx muted" style="padding: 18px 22px">{{ t('settings.channels.empty') }}</p>
        <template v-else>
            <div v-for="c in list" :key="c.provider" class="srow">
                <span style="display: flex; gap: 12px; align-items: center; min-width: 0">
                    <span :class="c.status === 'connected' ? 'mt' : 'mt lt'">{{ P[c.provider]?.m || c.provider.slice(0, 2).toUpperCase() }}</span>
                    <span style="min-width: 0; flex: 1">
                        <span class="h-sm" style="display: block">{{ P[c.provider]?.n || c.provider }}</span>
                        <span class="mono muted" style="overflow-wrap: anywhere">{{ c.account ? c.account : P[c.provider]?.d }}{{ c.status === 'connected' && c.connected_at ? ' · ' + t('settings.channels.since', { date: day(c.connected_at) }) : '' }}</span>
                        <form v-if="editing === c.provider" class="lk fade" novalidate @submit.prevent="link(c)">
                            <input v-model="account" class="in" :placeholder="P[c.provider]?.ph" maxlength="120" :aria-label="t('settings.channels.accountAria', { name: P[c.provider]?.n || c.provider })" autofocus />
                            <button type="submit" class="btn bp sm" :disabled="busy === c.provider">{{ busy === c.provider ? t('settings.channels.saving') : t('settings.channels.save') }}</button>
                            <button type="button" class="btn bg sm" @click="editing = null">{{ t('settings.channels.cancel') }}</button>
                            <span v-if="fieldErr" class="err" style="flex-basis: 100%">{{ fieldErr }}</span>
                        </form>
                    </span>
                </span>
                <span style="display: inline-flex; gap: 12px; align-items: center">
                    <span :class="ST[c.status]?.[0] || 'st'">{{ ST[c.status]?.[1] || c.status }}</span>
                    <button v-if="c.status === 'not_linked'" type="button" class="btn bp sm" :disabled="editing === c.provider" @click="startLink(c)">{{ t('settings.channels.connect') }}</button>
                    <button v-else type="button" class="btn bs sm" :disabled="busy === c.provider" @click="unlink(c)">{{ t('settings.channels.unlink') }}</button>
                </span>
            </div>
            <p class="tx muted" style="padding: 14px 22px 18px">{{ t('settings.channels.note') }}</p>
        </template>
    </div>
</template>

<style scoped>
.lk {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    align-items: center;
    margin-top: 10px;
}
.lk .in {
    height: 32px;
    flex: 1 1 180px;
    min-width: 0;
}
</style>
