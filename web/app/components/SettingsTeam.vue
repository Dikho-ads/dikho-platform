<script setup lang="ts">
// Settings › Team: GET team, invite by name + phone + role with POST team (owner only).
const emit = defineEmits<{ status: [[string, string]] }>();
const api = useApi();
const auth = useAuth();
const toast = useToast();
const { t, locale } = useI18n();

const { data, pending, error, refresh } = useApiData<{ data: any[] }>('team', 'team');
const members = computed(() => data.value?.data ?? []);
watch([members, locale], ([m]) => emit('status', ['st', t('settings.team.count', m.length)]), { immediate: true });

const ROLES = computed<Record<string, [string, string]>>(() =>
    Object.fromEntries(['owner', 'manager', 'staff'].map((r) => [r, [t(`settings.team.roles.${r}`), t(`settings.team.roleDesc.${r}`)]])),
);
const PERM_KEYS = ['approve', 'post', 'customers'];
const isOwner = computed(() => auth.user?.role === 'owner');

const phone = (p?: string | null) => (p && p.length === 10 ? p.slice(0, 5) + ' ' + p.slice(5) : p || '—');
const initials = (n: string) =>
    n
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((w) => w[0])
        .join('')
        .toUpperCase();
const rows = computed(() =>
    members.value.map((m) => {
        const you = m.role === 'owner' ? isOwner.value : m.phone && m.phone === auth.user?.phone;
        const roles = ROLES.value;
        const can = m.role === 'owner' ? roles.owner![1] : (m.permissions || []).map((p: string) => (PERM_KEYS.includes(p) ? t(`settings.team.perms.${p}`) : p)).join(', ') || roles[m.role]?.[1] || '—';
        const role = roles[m.role]?.[0] || m.role;
        return {
            id: m.id,
            n: you ? t('settings.team.you', { name: m.name }) : m.name,
            ini: initials(m.name),
            ph: phone(m.phone),
            r: m.joined_at ? role : t('settings.team.invitedRole', { role }),
            tc: m.role === 'owner' ? 'tag dk' : m.joined_at ? 'tag' : 'tag acc',
            can: can.charAt(0).toUpperCase() + can.slice(1),
            when: m.joined_at ? t('settings.team.joined', { date: day(m.joined_at) }) : m.invited_at ? t('settings.team.invitedOn', { date: day(m.invited_at) }) : '',
        };
    }),
);

const form = reactive({ name: '', phone: '', role: 'staff' });
const errs = ref<Record<string, string | undefined>>({});
const busy = ref(false);
async function invite() {
    errs.value = {};
    busy.value = true;
    try {
        const res = await api<{ data: any }>('team', { method: 'POST', body: { name: form.name.trim(), phone: form.phone.replace(/\D/g, '').slice(-10), role: form.role } });
        toast.ok(t('settings.team.addedToast', { name: res.data.name, role: ROLES.value[res.data.role]?.[0] ?? res.data.role }));
        form.name = '';
        form.phone = '';
        refresh();
    } catch (e: any) {
        if (Object.keys(e.errors || {}).length) errs.value = { name: e.field('name'), phone: e.field('phone'), role: e.field('role') };
        else toast.error(e.message);
    } finally {
        busy.value = false;
    }
}
</script>

<template>
    <div class="fade">
        <LoadState v-if="!data" :pending="pending" :error="error" :rows="3" @retry="refresh" />
        <div v-else class="tscroll">
            <table class="tbl">
                <thead>
                    <tr><th>{{ t('settings.team.colPerson') }}</th><th>{{ t('settings.team.colPhone') }}</th><th>{{ t('settings.team.colRole') }}</th><th>{{ t('settings.team.colCan') }}</th></tr>
                </thead>
                <tbody>
                    <tr v-for="m in rows" :key="m.id" style="cursor: default">
                        <td>
                            <span style="display: inline-flex; gap: 10px; align-items: center">
                                <span class="av">{{ m.ini }}</span>
                                <span style="display: flex; flex-direction: column; gap: 2px"><b style="font-weight: 500; white-space: nowrap">{{ m.n }}</b><span class="mono muted" style="font-size: 11px">{{ m.when }}</span></span>
                            </span>
                        </td>
                        <td class="mono" style="white-space: nowrap">{{ m.ph }}</td>
                        <td><span :class="m.tc">{{ m.r }}</span></td>
                        <td class="muted" style="min-width: 200px">{{ m.can }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <form v-if="isOwner" class="invite" novalidate @submit.prevent="invite">
            <div class="fld" style="flex: 1 1 200px">
                <label class="lab" for="tn">{{ t('settings.team.name') }}</label><input id="tn" v-model="form.name" class="in" maxlength="80" autocomplete="off" />
                <span v-if="errs.name" class="err">{{ errs.name }}</span>
            </div>
            <div class="fld" style="flex: 1 1 180px">
                <label class="lab" for="tp">{{ t('settings.team.mobile') }}</label><input id="tp" v-model="form.phone" class="in" inputmode="numeric" maxlength="14" placeholder="98200 00147" />
                <span v-if="errs.phone" class="err">{{ errs.phone }}</span>
            </div>
            <div class="fld">
                <span class="lab">{{ t('settings.team.colRole') }}</span>
                <span class="seg"><button v-for="r in ['manager', 'staff']" :key="r" type="button" :class="form.role === r ? 'on' : ''" @click="form.role = r">{{ ROLES[r][0] }}</button></span>
                <span v-if="errs.role" class="err">{{ errs.role }}</span>
            </div>
            <button type="submit" class="btn bp" :disabled="busy">{{ busy ? t('settings.team.adding') : t('settings.team.add') }}</button>
        </form>
        <p class="tx muted" style="padding: 0 22px 18px">
            <template v-if="isOwner">{{ t('settings.team.roleNote', { role: ROLES[form.role]?.[0], desc: ROLES[form.role]?.[1] }) }}</template>
            <template v-else>{{ t('settings.team.ownerOnly') }}</template>
        </p>
    </div>
</template>

<style scoped>
.invite {
    padding: 18px 22px;
    border-top: 1px solid #e2e8f0;
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    align-items: flex-end;
}
@media (max-width: 640px) {
    .invite {
        padding: 14px 16px;
    }
}
</style>
