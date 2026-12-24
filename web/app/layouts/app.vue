<script setup lang="ts">
// The signed-in shell. Three layouts switched in CSS: >= 1280 full sidebar, 900-1279 icon rail,
// < 900 phone shell (top header + bottom tab bar + menu sheet), as in the Design canvas.
const auth = useAuth();
const route = useRoute();
const router = useRouter();
const api = useApi();
const { t } = useI18n();

const ICON: Record<string, string> = {
    home: 'M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6h-6v6H4a1 1 0 0 1-1-1z',
    studio: 'M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z',
    auto: 'M20 11a8 8 0 1 0-2.3 5.7M20 4v7h-7',
    plan: 'M6 3h9l4 4v14H6zM14 3v5h5M9 12h7M9 16h5',
    editor: 'M4 20h4L19 9l-4-4L4 16zM13.5 6.5l4 4',
    messages: 'M4 20l1.3-3.9A8 8 0 1 1 8 19z',
    workflows: 'M6 3v6M6 15v6M6 9a3 3 0 1 0 0 6 3 3 0 0 0 0-6zM18 6a3 3 0 1 0 0 .01M9 12h3a3 3 0 0 0 3-3V7.5',
    campaigns: 'M3 10v4a1 1 0 0 0 1 1h3l6 4V5L7 9H4a1 1 0 0 0-1 1zM17 8.5a5 5 0 0 1 0 7',
    calendar: 'M4 5h16v16H4zM4 10h16M8 3v4M16 3v4',
    occasions: 'M5 21V4M5 4h11l-2 4 2 4H5',
    customers:
        'M9 11.5a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7zM2.5 20c.8-3.6 3.4-5.5 6.5-5.5s5.7 1.9 6.5 5.5M16 4.6a3.5 3.5 0 0 1 0 6.8M18 14.8c1.9.6 3.1 2.4 3.5 5.2',
    results: 'M5 20v-7M11 20V5M17 20v-10M3 20h18',
    settings: 'M4 6h10M18 6h2M4 12h4M12 12h8M4 18h12M16 8a2 2 0 1 0 0-4 2 2 0 0 0 0 4zM10 14a2 2 0 1 0 0-4 2 2 0 0 0 0 4z',
    plus: 'M12 5v14M5 12h14',
    posts: 'M4 5a1 1 0 0 1 1-1h14a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1zM4 15l4.5-4.5L13 15l2.5-2.5L20 17M15 8.5h.01',
    website: 'M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18z',
    reviews: 'M12 3.5l2.6 5.4 5.9.8-4.3 4.1 1 5.8L12 16.9 6.8 19.6l1-5.8L3.5 9.7l5.9-.8z',
    mic: 'M12 3a3 3 0 0 1 3 3v5a3 3 0 0 1-6 0V6a3 3 0 0 1 3-3zM5 11a7 7 0 0 0 14 0M12 18v3',
    bell: 'M6 16V11a6 6 0 0 1 12 0v5l1.5 2h-15zM10 20.5a2 2 0 0 0 4 0',
    close: 'M6 6l12 12M18 6L6 18',
    logout: 'M14 4h5a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1h-5M10 16l-4-4 4-4M6 12h10',
};

type NavItem = { to: string; label: string; icon: string; exact?: boolean; count?: number | null; also?: string[]; raised?: boolean };

const counts = computed(() => auth.account?.counts);
// Five places an owner needs every day; the older, more detailed tools sit under "More tools".
const groups = computed<{ head?: string; items: NavItem[]; tools?: boolean }[]>(() => [
    {
        items: [
            { to: '/app', label: t('common.nav.home'), icon: 'home', exact: true },
            { to: '/app/customers', label: t('common.nav.customers'), icon: 'customers', count: counts.value?.enquiries_new || null },
            { to: '/app/posts', label: t('common.nav.posts'), icon: 'posts', also: ['/app/create', '/app/calendar', '/app/studio/editor', '/app/studio/auto'] },
            { to: '/app/website', label: t('common.nav.website'), icon: 'website' },
            { to: '/app/reviews', label: t('common.nav.reviews'), icon: 'reviews', count: counts.value?.feedback_new || null },
        ],
    },
    {
        head: t('common.nav.groupTools'),
        tools: true,
        items: [
            { to: '/app/studio/plan', label: t('common.nav.monthPlan'), icon: 'plan' },
            { to: '/app/occasions', label: t('common.nav.festivals'), icon: 'occasions' },
            { to: '/app/studio/campaigns', label: t('common.nav.offers'), icon: 'campaigns', count: counts.value?.campaigns_live || null },
            { to: '/app/studio/workflows', label: t('common.nav.autoMessages'), icon: 'workflows' },
            { to: '/app/studio/messages', label: t('common.nav.bulkMessages'), icon: 'messages' },
            { to: '/app/results', label: t('common.nav.results'), icon: 'results' },
        ],
    },
]);

// Bottom tab bar on phones: Home, Customers, raised "make a post", Posts, Website.
const tabs = computed<NavItem[]>(() => [
    { to: '/app', label: t('common.nav.home'), icon: 'home', exact: true },
    { to: '/app/customers', label: t('common.nav.customers'), icon: 'customers', count: counts.value?.enquiries_new || null },
    { to: '/app/create', label: t('common.nav.tabCreate'), icon: 'plus', raised: true },
    { to: '/app/posts', label: t('common.nav.posts'), icon: 'posts', also: ['/app/calendar', '/app/studio/editor', '/app/studio/auto'] },
    { to: '/app/website', label: t('common.nav.website'), icon: 'website' },
]);

const toolPaths = ['/app/studio/plan', '/app/occasions', '/app/studio/campaigns', '/app/studio/workflows', '/app/studio/messages', '/app/results', '/app/studio'];
const toolsOpen = ref<boolean | null>(null);
const toolsShown = computed(() => toolsOpen.value ?? toolPaths.some((p) => route.path === p || route.path.startsWith(p + '/')));
const under = (to: string) => route.path === to || route.path.startsWith(to + '/');
const isOn = (item: NavItem) => (item.exact ? route.path === item.to : under(item.to) || (item.also || []).some(under));
const title = computed(() => (route.meta.title ? t(route.meta.title as string) : ''));
const shop = computed(() => auth.shop);
const credits = computed(() => auth.account?.credits);
const packageName = computed(() => auth.account?.package?.name ?? '');
const NuxtLink = resolveComponent('NuxtLink');
// The balance under the nav: free posts on the Free plan, credits on paid plans.
const balance = computed(() => {
    const free = auth.account?.plan?.free_posts;
    if (auth.isFree && free) {
        return {
            label: t('common.layout.freePosts'),
            left: free.left,
            total: free.total,
            width: Math.round((free.left / Math.max(1, free.total)) * 100) + '%',
            note: t('common.layout.freeNote'),
            title: t('common.layout.freePostsTitle', { left: free.left, total: free.total }),
        };
    }
    return {
        label: t('common.layout.credits'),
        left: credits.value?.left ?? 0,
        total: credits.value?.total ?? 0,
        width: (credits.value?.percent_left ?? 0) + '%',
        note: credits.value ? t('common.layout.resets', { date: day(credits.value.resets_on) }) : '',
        title: t('common.layout.creditsTitle', { left: credits.value?.left ?? 0, total: credits.value?.total ?? 0 }),
    };
});

useHead(() => ({ title: title.value ? `${title.value} · ${shop.value?.short_name ?? ''}` : shop.value?.name }));

const menuOpen = ref(false);
watch(
    () => route.fullPath,
    () => {
        menuOpen.value = false;
        bellOpen.value = false;
    },
);

// Header search: customers by name or number.
const q = ref('');
function search() {
    const term = q.value.trim();
    if (term) router.push({ path: '/app/customers', query: { q: term } });
}

// Notifications.
const bellOpen = ref(false);
const feed = ref<any[] | null>(null);
async function toggleBell() {
    bellOpen.value = !bellOpen.value;
    if (!bellOpen.value) return;
    try {
        const res = await api<{ data: any[] }>('notifications');
        feed.value = res.data;
        if (counts.value?.notifications_unread) {
            await api('notifications/read', { method: 'POST' });
            if (auth.account?.counts) auth.account.counts.notifications_unread = 0;
        }
    } catch (e: any) {
        useToast().error(e.message);
        bellOpen.value = false;
    }
}

function signOut() {
    auth.logout();
}
</script>

<template>
    <div class="app">
        <aside class="side">
            <NuxtLink class="brand" to="/app" :aria-label="t('common.layout.homeAria')"><Logo variant="square" :width="32" :height="32" radius="24%" show-label /></NuxtLink>
            <BusinessMenu />
            <nav class="nav" :aria-label="t('common.layout.main')">
                <template v-for="(g, gi) in groups" :key="gi">
                    <button v-if="g.tools" type="button" class="navh navh--btn" :aria-expanded="toolsShown" @click="toolsOpen = !toolsShown">
                        <span class="lbl">{{ g.head }}</span>
                        <svg class="i s" viewBox="0 0 24 24" aria-hidden="true" :style="{ transform: toolsShown ? 'rotate(180deg)' : '' }"><path d="M6 9l6 6 6-6"></path></svg>
                    </button>
                    <template v-if="!g.tools || toolsShown">
                        <NuxtLink v-for="item in g.items" :key="item.to" :to="item.to" :class="{ on: isOn(item), tool: g.tools }" :title="item.label">
                            <svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path :d="ICON[item.icon]"></path></svg>
                            <span class="lbl">{{ item.label }}</span>
                            <span v-if="item.count" class="ct" :class="{ hot: !g.tools }">{{ item.count }}</span>
                        </NuxtLink>
                    </template>
                </template>
                <NuxtLink to="/app/settings" :class="{ on: isOn({ to: '/app/settings', label: '', icon: '' }) }" :title="t('common.nav.settings')" style="margin-top: 6px">
                    <svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path :d="ICON.settings"></path></svg>
                    <span class="lbl">{{ t('common.nav.settings') }}</span>
                </NuxtLink>
            </nav>
            <span class="sp"></span>
            <component :is="auth.can('billing') ? NuxtLink : 'div'" :to="auth.can('billing') ? '/app/settings?tab=billing' : undefined" class="panel credits" :title="balance.title">
                <span class="credits__top">
                    <span class="cr-l lbl">{{ balance.label }}</span>
                    <span class="mono"><b style="font-weight: 600">{{ balance.left }}</b><span class="muted lbl"> / {{ balance.total }}</span></span>
                </span>
                <span class="bar-t"><i :style="{ width: balance.width, background: '#F2A007' }"></i></span>
                <span class="tx muted lbl">{{ balance.note }}</span>
            </component>
            <div class="me">
                <span class="av">{{ auth.user?.initials }}</span>
                <span class="grow lbl">
                    <span class="ts" style="display: block; font-weight: 500; line-height: 1.2">{{ auth.user?.first_name }}</span>
                    <span class="tx muted">{{ auth.user?.role_label }}</span>
                </span>
                <button class="btn bg ib sm lbl" type="button" :aria-label="t('common.layout.signOut')" :title="t('common.layout.signOut')" @click="signOut">
                    <svg class="i s" viewBox="0 0 24 24" aria-hidden="true"><path :d="ICON.logout"></path></svg>
                </button>
            </div>
        </aside>

        <div class="main o-main">
            <header class="bar">
                <!-- phone header -->
                <NuxtLink class="m-only m-logo" to="/app" :aria-label="t('common.layout.homeAria')"><Logo variant="square" :width="28" :height="28" radius="24%" /></NuxtLink>
                <span class="m-only m-title">{{ title }}</span>
                <!-- laptop header -->
                <span class="bar-title d-only">{{ title }}</span>
                <span class="sp"></span>
                <form class="search d-only" role="search" @submit.prevent="search">
                    <svg class="i s" viewBox="0 0 24 24" aria-hidden="true"><path d="M11 18a7 7 0 1 0 0-14 7 7 0 0 0 0 14zM20 20l-4-4"></path></svg>
                    <input v-model="q" :placeholder="t('common.layout.searchPlaceholder')" :aria-label="t('common.layout.searchAria')" />
                </form>
                <LanguageSwitch class="d-only bar-lang" />
                <NuxtLink class="btn ba voice d-only" to="/app/create" :aria-label="t('common.layout.makePost')">
                    <svg class="i s" viewBox="0 0 24 24" aria-hidden="true" style="stroke-width: 2.4"><path :d="ICON.plus"></path></svg>
                    <span class="voice__txt">{{ t('common.layout.makePost') }}</span>
                </NuxtLink>
                <div class="bell">
                    <button class="btn bg ib" type="button" :aria-label="t('common.layout.notifications')" :aria-expanded="bellOpen" @click="toggleBell">
                        <svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path :d="ICON.bell"></path></svg>
                        <span v-if="counts?.notifications_unread" class="bell__dot" aria-hidden="true"></span>
                    </button>
                    <div v-if="bellOpen" class="bell__pop panel" role="dialog" :aria-label="t('common.layout.notifications')">
                        <div class="ph"><span class="eyb"><span>{{ t('common.layout.notifications') }}</span></span></div>
                        <LoadState :pending="feed === null" :empty="feed?.length === 0" :empty-text="t('common.layout.nothingNew')">
                            <NuxtLink v-for="n in feed" :key="n.id" class="row" :to="n.link || '/app'">
                                <span class="grow"><span class="h-sm" style="display: block">{{ n.title }}</span><span class="tx muted">{{ n.body }}</span></span>
                                <span class="mono muted">{{ relative(n.created_at) }}</span>
                            </NuxtLink>
                        </LoadState>
                    </div>
                </div>
                <button class="m-only av m-me" type="button" :aria-label="t('common.layout.openMenu')" @click="menuOpen = true">{{ auth.user?.initials }}</button>
            </header>
            <FreePlanBar />
            <slot />
        </div>

        <!-- phone: bottom tab bar -->
        <nav class="tabbar m-only" :aria-label="t('common.layout.sections')">
            <NuxtLink v-for="tab in tabs" :key="tab.to" :to="tab.to" :class="{ on: isOn(tab), raised: tab.raised }">
                <span v-if="tab.raised" class="tabbar__plus"><svg class="i" viewBox="0 0 24 24" aria-hidden="true" style="stroke-width: 2.2"><path :d="ICON.plus"></path></svg></span>
                <svg v-else class="i" viewBox="0 0 24 24" aria-hidden="true"><path :d="ICON[tab.icon]"></path></svg>
                {{ tab.label }}
            </NuxtLink>
        </nav>

        <!-- phone: menu sheet with every section -->
        <template v-if="menuOpen">
            <div class="scrim" @click="menuOpen = false"></div>
            <div class="sheet" role="dialog" aria-modal="true" :aria-label="t('common.layout.menu')">
                <div class="sheet__head">
                    <span class="mt sm">{{ shop?.initials }}</span>
                    <span class="grow"><b class="h-sm" style="display: block">{{ shop?.name }}</b><span class="tx muted">{{ auth.user?.first_name }} · {{ auth.user?.role_label }} · {{ packageName }}</span></span>
                    <button class="btn bg ib" type="button" :aria-label="t('common.layout.closeMenu')" @click="menuOpen = false">
                        <svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path :d="ICON.close"></path></svg>
                    </button>
                </div>
                <details class="sheet__biz">
                    <summary>{{ t('common.business.switchOrAdd') }}</summary>
                    <BusinessMenu inline />
                </details>
                <component :is="auth.can('billing') ? NuxtLink : 'div'" :to="auth.can('billing') ? '/app/settings?tab=billing' : undefined" class="panel credits credits--sheet">
                    <span class="credits__top">
                        <span class="cr-l">{{ balance.label }}</span>
                        <span class="mono"><b style="font-weight: 600">{{ balance.left }}</b><span class="muted"> / {{ balance.total }}</span></span>
                    </span>
                    <span class="bar-t"><i :style="{ width: balance.width, background: '#F2A007' }"></i></span>
                    <span class="tx muted">{{ balance.note }}</span>
                </component>
                <nav class="nav sheet__nav" :aria-label="t('common.layout.allSections')">
                    <template v-for="(g, gi) in groups" :key="gi">
                        <span v-if="g.head" class="navh" style="margin-top: 10px">{{ g.head }}</span>
                        <NuxtLink v-for="item in g.items" :key="item.to" :to="item.to" :class="{ on: isOn(item) }">
                            <svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path :d="ICON[item.icon]"></path></svg>
                            {{ item.label }}
                            <span v-if="item.count" class="ct">{{ item.count }}</span>
                        </NuxtLink>
                    </template>
                    <LanguageSwitch class="sheet__lang" />
                    <span class="navh" style="margin-top: 10px">{{ t('common.nav.account') }}</span>
                    <NuxtLink to="/app/settings" :class="{ on: isOn({ to: '/app/settings', label: '', icon: '' }) }">
                        <svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path :d="ICON.settings"></path></svg>
                        {{ t('common.nav.settings') }}
                    </NuxtLink>
                    <a href="#" @click.prevent="signOut">
                        <svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path :d="ICON.logout"></path></svg>
                        {{ t('common.layout.signOut') }}
                    </a>
                </nav>
            </div>
        </template>
    </div>
</template>

<style scoped>
.bar-title {
    font: 650 18px/1.2 var(--fp);
    letter-spacing: -0.01em;
    color: var(--ink);
}
.nav .navh,
.sheet .navh {
    font: 600 12.5px/1.2 var(--f);
    letter-spacing: 0;
    text-transform: none;
    color: var(--ink-3);
}
.cr-l {
    font: 600 12.5px/1.2 var(--f);
    color: var(--ink-3);
}
.navh--btn {
    display: flex;
    align-items: center;
    justify-content: space-between;
    width: 100%;
    border: 0;
    background: none;
    cursor: pointer;
    padding: 6px 10px;
    margin: 14px 0 2px;
    text-align: left;
}
.navh--btn:hover {
    color: var(--ink-2);
}
.nav a.tool {
    height: 34px;
    font-size: 13px;
}
.nav .ct.hot {
    background: var(--acc);
    color: var(--ink);
    border-radius: 99px;
    min-width: 20px;
    height: 20px;
    padding: 0 6px;
    display: inline-grid;
    place-items: center;
    font: 700 11px/1 var(--f);
}
.bell {
    position: relative;
}
.bell__dot {
    position: absolute;
    top: 7px;
    right: 8px;
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #f2a007;
    border: 2px solid #fff;
}
.bell__pop {
    position: absolute;
    right: 0;
    top: calc(100% + 8px);
    width: min(360px, calc(100vw - 24px));
    max-height: 70vh;
    overflow-y: auto;
    z-index: 25;
    box-shadow: 0 18px 40px rgba(15, 23, 42, 0.16);
}
@media (max-width: 899px) {
    .bell__pop {
        position: fixed;
        right: 12px;
        top: 60px;
    }
}
</style>

<style scoped>
.credits {
    padding: 12px;
    display: flex;
    flex-direction: column;
    gap: 8px;
    text-decoration: none;
    color: var(--ink);
}
.credits__top {
    display: flex;
    justify-content: space-between;
    align-items: baseline;
}
.me {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 4px 6px;
}
.m-only {
    display: none;
}

/* ---------- 900-1279: icon rail ---------- */
@media (min-width: 900px) and (max-width: 1279px) {
    .side {
        flex: 0 0 68px;
        width: 68px;
        padding: 16px 10px;
        gap: 14px;
        align-items: center;
    }
    .side .lbl,
    .side .navh,
    .side .ct {
        display: none;
    }
    /* On the icon rail the "needs you" count sits on the icon's corner, so the icon stays centred. */
    .side .nav a {
        position: relative;
    }
    .side .nav .ct.hot {
        position: absolute;
        top: 1px;
        right: -3px;
        min-width: 17px;
        height: 17px;
        padding: 0 4px;
        font-size: 10px;
        box-shadow: 0 0 0 2px var(--bg);
    }
    .side .brand {
        padding: 0;
    }
    .side .navh--btn {
        display: flex;
        justify-content: center;
        width: 40px;
        height: 28px;
        padding: 0;
        margin: 8px 0 0;
        border-top: 1px solid var(--line);
        border-radius: 0;
    }
    .side .brand :deep(.dk-logo__label) {
        display: none;
    }
    .side :deep(.shop .lbl) {
        display: none;
    }
    .side :deep(.shop) {
        width: 44px;
        justify-content: center;
        padding: 7px;
    }
    .side .nav {
        width: 100%;
        align-items: center;
    }
    .side .nav a {
        width: 40px;
        padding: 0;
        justify-content: center;
    }
    .side .credits {
        width: 48px;
        padding: 8px 6px;
        align-items: center;
    }
    .side .credits__top {
        justify-content: center;
    }
    .side .credits .bar-t {
        width: 100%;
    }
    .side .me {
        padding: 0;
        justify-content: center;
    }
    .voice__txt {
        display: none;
    }
    .voice {
        width: 36px;
        padding: 0;
    }
    .search {
        width: 240px;
    }
}

/* ---------- < 900: phone shell (Mobile v2) ---------- */
@media (max-width: 899px) {
    .side,
    .d-only {
        display: none;
    }
    .m-only {
        display: revert;
    }
    .main {
        padding-bottom: calc(68px + env(safe-area-inset-bottom));
    }
    .bar {
        position: sticky;
        top: 0;
        z-index: 15;
        background: rgba(255, 255, 255, 0.94);
        backdrop-filter: blur(8px);
        min-height: 56px;
        padding: 8px 12px 8px 16px;
        gap: 8px;
        flex-wrap: nowrap;
    }
    .m-logo {
        display: inline-flex;
    }
    .m-title {
        display: block;
        font: 600 17px/1.2 var(--f);
        letter-spacing: -0.02em;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        min-width: 0;
    }
    .voice {
        width: 36px;
        padding: 0;
    }
    .voice__txt {
        display: none;
    }
    .m-me {
        display: grid;
        width: 34px;
        height: 34px;
        border: 0;
        cursor: pointer;
    }
    .tabbar {
        position: fixed;
        left: 0;
        right: 0;
        bottom: 0;
        z-index: 18;
        display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        align-items: end;
        padding: 6px 6px calc(6px + env(safe-area-inset-bottom));
        background: rgba(255, 255, 255, 0.97);
        backdrop-filter: blur(8px);
        border-top: 1px solid var(--line);
    }
    .tabbar a {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 4px;
        min-height: 54px;
        justify-content: flex-end;
        padding: 4px 0 2px;
        font: 500 11.5px/1.1 var(--f);
        text-align: center;
        -webkit-tap-highlight-color: transparent;
        color: var(--ink-3);
        text-decoration: none;
    }
    .tabbar a.on {
        color: var(--ink);
        font-weight: 650;
    }
    .tabbar a:not(.raised) .i {
        width: 22px;
        height: 22px;
    }
    .tabbar a:not(.raised).on .i {
        color: var(--ink);
    }
    .tabbar a.on .i {
        stroke-width: 2.1;
    }
    .tabbar__plus {
        display: grid;
        place-items: center;
        width: 50px;
        height: 50px;
        margin-top: -24px;
        border-radius: 16px;
        border: 3px solid #fff;
        background: var(--ink);
        color: #fff;
        box-shadow: 0 8px 18px rgba(15, 23, 42, 0.25);
    }
    .tabbar a.raised.on .tabbar__plus {
        background: var(--acc);
        color: var(--ink);
    }
    .sheet {
        position: fixed;
        left: 0;
        right: 0;
        bottom: 0;
        z-index: 21;
        max-height: 88vh;
        overflow-y: auto;
        background: var(--card);
        border-radius: 18px 18px 0 0;
        padding: 14px 14px calc(18px + env(safe-area-inset-bottom));
        display: flex;
        flex-direction: column;
        gap: 12px;
        box-shadow: 0 -24px 48px rgba(15, 23, 42, 0.18);
        animation: sheet-up 0.3s var(--ease) both;
    }
    .sheet__head {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .sheet__biz {
        margin-top: 10px;
        border: 1px solid var(--line);
        border-radius: 10px;
        padding: 0 8px;
    }
    .sheet__biz summary {
        height: 42px;
        display: flex;
        align-items: center;
        cursor: pointer;
        font: 500 13.5px/1 var(--f);
        color: var(--ink-2);
    }
    .sheet__biz[open] {
        padding-bottom: 8px;
    }
    .sheet__nav a {
        height: 44px;
    }
}
@keyframes sheet-up {
    from {
        transform: translateY(40px);
        opacity: 0;
    }
}
</style>
