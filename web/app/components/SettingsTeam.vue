<script setup lang="ts">
// Settings › Team: GET team; the owner invites (POST team), changes a role (PATCH team/{id}) and
// removes people (DELETE team/{id}). Roles are fixed: owner, manager, staff (App\Models\ShopRole).
const emit = defineEmits<{ status: [[string, string]] }>();
const api = useApi();
const auth = useAuth();
const toast = useToast();
const { confirm } = useConfirm();
const { t, locale } = useI18n();

type Member = { id: number; name: string; phone: string | null; role: 'owner' | 'manager' | 'staff'; role_label: string | null; invited_at: string | null; joined_at: string | null; is_you: boolean };

const { data, pending, error, refresh } = useApiData<{ data: Member[] }>('team', 'team');
const members = computed(() => data.value?.data ?? []);
watch([members, locale], ([m]) => emit('status', ['st', t('settings.team.count', m.length)]), { immediate: true });

const roleName = (r: string) => t(`settings.team.roles.${r}`);
const roleDesc = (r: string) => t(`settings.team.roleDesc.${r}`);
const canManage = computed(() => auth.can('team'));

const phone = (p?: string | null) => (p && p.length === 10 ? p.slice(0, 5) + ' ' + p.slice(5) : p || '—');
const initials = (n: string) =>
    n
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((w) => w[0])
        .join('')
        .toUpperCase();

const form = reactive({ name: '', phone: '', role: 'staff' as 'manager' | 'staff' });
const errs = ref<Record<string, string | undefined>>({});
const busy = ref<number | 'invite' | null>(null);

async function invite() {
    errs.value = {};
    busy.value = 'invite';
    try {
        const res = await api<{ data: Member }>('team', { method: 'POST', body: { name: form.name.trim(), phone: form.phone.replace(/\D/g, '').slice(-10), role: form.role } });
        toast.ok(t('settings.team.addedToast', { name: res.data.name, role: roleName(res.data.role) }));
        form.name = '';
        form.phone = '';
        refresh();
    } catch (e) {
        const err = toApiError(e);
        if (Object.keys(err.errors).length) errs.value = { name: err.field('name'), phone: err.field('phone'), role: err.field('role') };
        else toast.error(err.message);
    } finally {
        busy.value = null;
    }
}

async function changeRole(m: Member, role: 'manager' | 'staff') {
    if (m.role === role) return;
    busy.value = m.id;
    try {
        await api(`team/${m.id}`, { method: 'PATCH', body: { role } });
        toast.ok(t('settings.team.roleChanged', { name: m.name, role: roleName(role) }));
        await refresh();
    } catch (e) {
        toast.error(toApiError(e).message);
    } finally {
        busy.value = null;
    }
}

async function remove(m: Member) {
    const ok = await confirm({ title: t('settings.team.removeConfirm.title', { name: m.name }), body: t('settings.team.removeConfirm.body'), confirm: t('settings.team.remove'), danger: true });
    if (!ok) return;
    busy.value = m.id;
    try {
        await api(`team/${m.id}`, { method: 'DELETE' });
        toast.ok(t('settings.team.removed', { name: m.name }));
        await refresh();
    } catch (e) {
        toast.error(toApiError(e).message);
    } finally {
        busy.value = null;
    }
}
</script>

<template>
    <div class="fade">
        <LoadState v-if="!data" :pending="pending" :error="error" :rows="3" @retry="refresh" />
        <div v-else class="tscroll">
            <table class="tbl">
                <thead>
                    <tr>
                        <th>{{ t('settings.team.colPerson') }}</th>
                        <th>{{ t('settings.team.colPhone') }}</th>
                        <th>{{ t('settings.team.colRole') }}</th>
                        <th>{{ t('settings.team.colCan') }}</th>
                        <th v-if="canManage"><span class="sr">{{ t('settings.team.colActions') }}</span></th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="m in members" :key="m.id" style="cursor: default">
                        <td>
                            <span style="display: inline-flex; gap: 10px; align-items: center">
                                <span class="av">{{ initials(m.name) }}</span>
                                <span style="display: flex; flex-direction: column; gap: 2px">
                                    <b style="font-weight: 500; white-space: nowrap">{{ m.is_you ? t('settings.team.you', { name: m.name }) : m.name }}</b>
                                    <span class="mono muted" style="font-size: 11px">{{ m.joined_at ? t('settings.team.joined', { date: day(m.joined_at) }) : m.invited_at ? t('settings.team.invitedOn', { date: day(m.invited_at) }) : '' }}</span>
                                </span>
                            </span>
                        </td>
                        <td class="mono" style="white-space: nowrap">{{ phone(m.phone) }}</td>
                        <td>
                            <span v-if="!canManage || m.role === 'owner'" :class="m.role === 'owner' ? 'tag dk' : m.joined_at ? 'tag' : 'tag acc'">
                                {{ m.joined_at ? roleName(m.role) : t('settings.team.invitedRole', { role: roleName(m.role) }) }}
                            </span>
                            <span v-else class="seg" role="group" :aria-label="t('settings.team.roleAria', { name: m.name })">
                                <button v-for="r in ['manager', 'staff'] as const" :key="r" type="button" :class="{ on: m.role === r }" :aria-pressed="m.role === r" :disabled="busy !== null" @click="changeRole(m, r)">{{ roleName(r) }}</button>
                            </span>
                        </td>
                        <td class="muted" style="min-width: 220px">{{ roleDesc(m.role) }}</td>
                        <td v-if="canManage" style="text-align: right">
                            <button v-if="m.role !== 'owner'" type="button" class="btn bg sm team__rm" :disabled="busy !== null" @click="remove(m)">{{ t('settings.team.remove') }}</button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <template v-if="canManage">
            <p v-if="auth.isFree" class="tx muted team__note">{{ t('settings.team.freeNote') }}</p>
            <form v-else class="invite" novalidate @submit.prevent="invite">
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
                    <span class="seg"><button v-for="r in ['manager', 'staff'] as const" :key="r" type="button" :class="form.role === r ? 'on' : ''" :aria-pressed="form.role === r" @click="form.role = r">{{ roleName(r) }}</button></span>
                    <span v-if="errs.role" class="err">{{ errs.role }}</span>
                </div>
                <button type="submit" class="btn bp" :disabled="busy !== null">{{ busy === 'invite' ? t('settings.team.adding') : t('settings.team.add') }}</button>
            </form>
            <p v-if="!auth.isFree" class="tx muted team__note">{{ t('settings.team.roleNote', { role: roleName(form.role), desc: roleDesc(form.role) }) }}</p>
        </template>
        <p v-else class="tx muted team__note">{{ t('settings.team.ownerOnly') }}</p>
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
.team__note {
    padding: 14px 22px 18px;
}
.team__rm {
    color: #b91c1c;
}
.sr {
    position: absolute;
    width: 1px;
    height: 1px;
    overflow: hidden;
    clip: rect(0 0 0 0);
}
@media (max-width: 640px) {
    .invite {
        padding: 14px 16px;
    }
}
</style>
