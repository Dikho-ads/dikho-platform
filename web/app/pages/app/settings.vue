<script setup lang="ts">
// Settings for the current business: one panel with tabs (?tab=shop|brand|billing|team|channels|account).
// Each tab is its own component that loads only its data: SettingsShop, SettingsBrand,
// SettingsBilling (owner only), SettingsTeam, SettingsChannels. The account tab (sign out) lives here.
// The dropdown at the top right says which business these settings belong to and opens another one's.
import type { Account } from '~/stores/auth';

definePageMeta({ layout: 'app', title: 'common.nav.settings' });

const route = useRoute();
const router = useRouter();
const auth = useAuth();
const { t } = useI18n();

const TABS = computed(() =>
    [
        { key: 'shop', n: t('settings.tabs.shop'), icon: 'M4 9.5V20h16V9.5M3 4h18l-1.5 5.5a2.6 2.6 0 0 1-5 0 2.6 2.6 0 0 1-5 0 2.6 2.6 0 0 1-5 0z' },
        { key: 'brand', n: t('settings.tabs.brand'), icon: 'M12 3a9 9 0 1 0 0 18c1.1 0 1.6-.8 1.6-1.6 0-1.3-1.2-1.6-1.2-2.8 0-1 .8-1.6 1.8-1.6h2.2A3.6 3.6 0 0 0 20 11.4C20 6.8 16.4 3 12 3zM7.5 12h.01M9.5 7.5h.01M14.5 7.5h.01' },
        auth.can('billing') ? { key: 'billing', n: t('settings.tabs.billing'), icon: 'M4 6h16v12H4zM4 10h16' } : null,
        { key: 'team', n: t('settings.tabs.team'), icon: 'M9 11.5a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7zM2.5 20c.8-3.6 3.4-5.5 6.5-5.5s5.7 1.9 6.5 5.5M16 4.6a3.5 3.5 0 0 1 0 6.8' },
        { key: 'channels', n: t('settings.tabs.channels'), icon: 'M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1' },
        { key: 'account', n: t('settings.tabs.account'), icon: 'M12 3l7.5 3v5.5c0 4.7-3.2 8.3-7.5 9.5-4.3-1.2-7.5-4.8-7.5-9.5V6z' },
    ].filter((x): x is { key: string; n: string; icon: string } => x !== null),
);

const tab = computed(() => {
    const key = route.query.tab;
    return TABS.value.some((x) => x.key === key) ? (key as string) : 'shop';
});
const current = computed(() => TABS.value.find((x) => x.key === tab.value)!);
function go(key: string) {
    router.replace({ query: { ...route.query, tab: key } });
}

// Each tab reports a short status for the bar above it.
const status = ref<[string, string]>(['st', '']);
const unsaved = ref(false);
watch(tab, () => {
    status.value = ['st', ''];
    unsaved.value = false;
});

// The API keeps one open business per account. If another browser tab opened a different one, this page
// must not save the old business's details into it: on coming back, show the settings of the open one.
async function checkBusiness() {
    if (document.visibilityState !== 'visible') return;
    const account = await useApi()<Account>('me').catch(() => null);
    if (account?.shop && auth.shop && account.shop.id !== auth.shop.id) await reloadNuxtApp({ path: route.fullPath, force: true });
}
onMounted(() => document.addEventListener('visibilitychange', checkBusiness));
onBeforeUnmount(() => document.removeEventListener('visibilitychange', checkBusiness));
const roleLabel = computed(() => (auth.user?.role ? t(`settings.team.roles.${auth.user.role}`) : auth.user?.role_label));
const accountStatus = computed<[string, string]>(() => ['st ok', roleLabel.value || t('settings.account.signedIn')]);

const signingOut = ref(false);
async function signOut() {
    signingOut.value = true;
    await auth.logout();
}
</script>

<template>
    <div class="wrap">
        <div class="rise shead">
            <div style="display: flex; flex-direction: column; gap: 8px">
                <span class="eyb"><b>{{ t('settings.eyebrow') }}</b>·<span>{{ (auth.shop?.name || '').toUpperCase() }}</span></span>
                <h1 class="h-lg">{{ t('common.nav.settings') }}</h1>
            </div>
            <div class="sfor">
                <span class="sfor__l">{{ t('settings.forBusiness') }}</span>
                <BusinessMenu page :unsaved="unsaved" />
            </div>
        </div>
        <div class="panel rise d1 sbox">
            <nav class="snav" :aria-label="t('settings.sectionsAria')">
                <button v-for="item in TABS" :key="item.key" type="button" :class="'stab' + (tab === item.key ? ' on' : '')" :aria-current="tab === item.key ? 'page' : undefined" @click="go(item.key)">
                    <svg class="i s" viewBox="0 0 24 24" aria-hidden="true"><path :d="item.icon"></path></svg>{{ item.n }}
                </button>
            </nav>
            <div style="flex: 999 1 520px; min-width: 0; display: flex; flex-direction: column">
                <div style="display: flex; align-items: center; gap: 12px; padding: 14px 22px; border-bottom: 1px solid #e2e8f0; background: #fff; flex-wrap: wrap">
                    <span class="h-sm">{{ current.n }}</span><span class="sp"></span>
                    <span v-if="tab === 'account'" :class="accountStatus[0]">{{ accountStatus[1] }}</span>
                    <ClientOnly v-else><span v-if="status[1]" :class="status[0]">{{ status[1] }}</span></ClientOnly>
                </div>

                <SettingsShop v-if="tab === 'shop'" @status="status = $event" @unsaved="unsaved = $event" />
                <SettingsBrand v-else-if="tab === 'brand'" @status="status = $event" @unsaved="unsaved = $event" />
                <SettingsBilling v-else-if="tab === 'billing'" @status="status = $event" />
                <SettingsTeam v-else-if="tab === 'team'" @status="status = $event" />
                <SettingsChannels v-else-if="tab === 'channels'" @status="status = $event" />
                <div v-else class="fade">
                    <div class="srow">
                        <span style="display: flex; gap: 12px; align-items: center; min-width: 0">
                            <span class="mt lt">{{ auth.user?.initials }}</span>
                            <span style="min-width: 0"><span class="h-sm" style="display: block">{{ auth.user?.name }}</span><span class="mono muted" style="overflow-wrap: anywhere">{{ auth.user?.email }}</span></span>
                        </span>
                        <span class="tag">{{ roleLabel || t('settings.account.member') }}</span>
                    </div>
                    <div class="srow">
                        <span><span class="h-sm" style="display: block">{{ t('settings.account.language') }}</span><span class="tx muted">{{ t('settings.account.languageHint') }}</span></span>
                        <LanguageSwitch />
                    </div>
                    <div class="srow">
                        <span><span class="h-sm" style="display: block">{{ t('settings.account.signIn') }}</span><span class="tx muted">{{ t('settings.account.signInHint') }}</span></span>
                        <span></span>
                    </div>
                    <div class="srow">
                        <span><span class="h-sm" style="display: block">{{ t('settings.account.signOut') }}</span><span class="tx muted">{{ t('settings.account.signedInAs', { email: auth.user?.email ?? '' }) }}</span></span>
                        <button type="button" class="btn bs" :disabled="signingOut" @click="signOut">{{ signingOut ? t('settings.account.signingOut') : t('settings.account.signOut') }}</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
.shead {
    /* the open menu lies over the panel below */
    position: relative;
    z-index: 6;
    display: flex;
    flex-wrap: wrap;
    align-items: flex-end;
    justify-content: space-between;
    gap: 14px 24px;
}
.sfor {
    display: flex;
    flex-direction: column;
    gap: 6px;
}
.sfor__l {
    font: 500 12.5px/1.3 var(--f);
    color: var(--ink-3);
}
@media (max-width: 640px) {
    .sfor {
        width: 100%;
    }
}
.sbox {
    display: flex;
    flex-wrap: wrap;
    overflow: hidden;
    min-height: 640px;
}
.snav {
    flex: 1 1 210px;
    max-width: 250px;
    background: #f8fafc;
    border-right: 1px solid #e2e8f0;
    padding: 14px 10px;
    display: flex;
    flex-direction: column;
    gap: 2px;
}
.stab {
    display: flex;
    align-items: center;
    gap: 10px;
    width: 100%;
    height: 36px;
    padding: 0 10px;
    border: 0;
    border-radius: 8px;
    background: none;
    text-align: left;
    cursor: pointer;
    font: 500 13.5px var(--f);
    color: #334155;
    transition: background 0.15s;
    white-space: nowrap;
}
.stab:hover {
    background: #f1f5f9;
}
.stab.on {
    background: #fff;
    color: #0f172a;
    box-shadow: 0 0 0 1px #e2e8f0;
}
/* Wide enough rows for the tabs below; the nav becomes a scrolling strip when the panel wraps. */
@media (max-width: 899px) {
    .sbox {
        min-height: 0;
    }
    .snav {
        flex: 1 1 100%;
        max-width: none;
        flex-direction: row;
        overflow-x: auto;
        border-right: 0;
        border-bottom: 1px solid #e2e8f0;
        padding: 8px;
        scrollbar-width: none;
    }
    .snav::-webkit-scrollbar {
        display: none;
    }
    .stab {
        width: auto;
        flex-shrink: 0;
    }
}
:deep(.srow) {
    display: grid;
    grid-template-columns: minmax(0, 1fr) auto;
    gap: 20px;
    align-items: center;
    padding: 16px 22px;
    border-bottom: 1px solid #e2e8f0;
}
:deep(.srow:last-child) {
    border-bottom: 0;
}
@media (max-width: 640px) {
    :deep(.srow) {
        grid-template-columns: minmax(0, 1fr);
        gap: 12px;
        padding: 14px 16px;
    }
}
</style>
