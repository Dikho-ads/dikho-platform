<script setup lang="ts">
// Top bar of the public pages. On the landing page it lies clear over the dark hero and turns solid once
// the page scrolls; elsewhere it is a solid night bar above the page, and the section links lead back to
// the landing page. Phones get a full-screen menu (Esc or a link closes it, focus moves into it and back).
const { t, locale, locales, setLocale } = useI18n();
const auth = useAuth();
const route = useRoute();
const home = computed(() => route.path === '/');
const ctaTo = computed(() => (auth.signedIn ? (auth.setupDone ? '/app' : '/setup') : '/signup'));
const ctaLabel = computed(() => (auth.signedIn ? (auth.setupDone ? t('public.cta.dashboard') : t('public.cta.finishSetup')) : t('public.landing.hero.start')));

const LINKS = [
    { to: '/#features', key: 'features' },
    { to: '/#how', key: 'how' },
    { to: '/#kinds', key: 'kinds' },
    { to: '/pricing', key: 'pricing' },
    { to: '/#faq', key: 'faq' },
    { to: '/blog', key: 'blog' },
] as const;

const scrolled = ref(false);
const open = ref(false);
const toggle = ref<HTMLButtonElement | null>(null);
const sheet = ref<HTMLElement | null>(null);

function onScroll() {
    scrolled.value = window.scrollY > 12;
}
function close(returnFocus = true) {
    open.value = false;
    if (returnFocus) nextTick(() => toggle.value?.focus());
}
function onKey(e: KeyboardEvent) {
    if (e.key === 'Escape' && open.value) close();
}
watch(open, (now) => {
    if (!import.meta.client) return;
    document.documentElement.style.overflow = now ? 'hidden' : '';
    if (now) nextTick(() => sheet.value?.querySelector<HTMLElement>('a, button')?.focus());
});
onMounted(() => {
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('keydown', onKey);
});
onBeforeUnmount(() => {
    window.removeEventListener('scroll', onScroll);
    window.removeEventListener('keydown', onKey);
    document.documentElement.style.overflow = '';
});
const langLabel = (code: string, name?: string) => (code === 'en' ? 'EN' : (name ?? code));
</script>

<template>
    <header class="dkn dk-bar" :class="{ solid: !home || scrolled || open, page: !home }">
        <div class="dkn__in">
            <NuxtLink to="/" class="dkn__logo" :aria-label="t('common.layout.homeAria')">
                <Logo variant="square" :width="34" :height="34" radius="26%" show-label />
            </NuxtLink>

            <nav class="dkn__links" :aria-label="t('common.layout.main')">
                <template v-for="l in LINKS" :key="l.key">
                    <a v-if="home && l.to.startsWith('/#')" :href="l.to.slice(1)">{{ t(`public.home.nav.${l.key}`) }}</a>
                    <NuxtLink v-else :to="l.to" :class="{ here: route.path.startsWith(l.to) }">{{ t(`public.home.nav.${l.key}`) }}</NuxtLink>
                </template>
            </nav>

            <span class="dkn__sp"></span>

            <div class="dkn__lang" role="group" :aria-label="t('common.language')">
                <button
                    v-for="item in locales"
                    :key="item.code"
                    type="button"
                    :lang="item.code"
                    :class="{ on: locale === item.code }"
                    :aria-pressed="locale === item.code"
                    @click="setLocale(item.code)"
                >
                    {{ langLabel(item.code, item.name) }}
                </button>
            </div>
            <NuxtLink v-if="!auth.signedIn" class="dkn__signin" to="/login">{{ t('public.nav.signIn') }}</NuxtLink>
            <NuxtLink class="dkn__cta" :to="ctaTo">{{ ctaLabel }}</NuxtLink>

            <button
                ref="toggle"
                type="button"
                class="dkn__menu"
                :aria-expanded="open"
                aria-controls="dkn-sheet"
                :aria-label="open ? t('public.home.nav.close') : t('public.home.nav.menu')"
                @click="open = !open"
            >
                <span :class="{ x: open }" aria-hidden="true"><i></i><i></i></span>
            </button>
        </div>

        <div v-show="open" id="dkn-sheet" ref="sheet" class="dkn__sheet">
            <nav :aria-label="t('common.layout.main')">
                <template v-for="l in LINKS" :key="l.key">
                    <a v-if="home && l.to.startsWith('/#')" :href="l.to.slice(1)" @click="close(false)">{{ t(`public.home.nav.${l.key}`) }}</a>
                    <NuxtLink v-else :to="l.to" @click="close(false)">{{ t(`public.home.nav.${l.key}`) }}</NuxtLink>
                </template>
            </nav>
            <div class="dkn__sheet-foot">
                <div class="dkn__lang big" role="group" :aria-label="t('common.language')">
                    <button
                        v-for="item in locales"
                        :key="item.code"
                        type="button"
                        :lang="item.code"
                        :class="{ on: locale === item.code }"
                        :aria-pressed="locale === item.code"
                        @click="setLocale(item.code)"
                    >
                        {{ item.code === 'en' ? 'English' : item.name }}
                    </button>
                </div>
                <NuxtLink v-if="!auth.signedIn" class="dkn__wide ghost" to="/login" @click="close(false)">{{ t('public.nav.signIn') }}</NuxtLink>
                <NuxtLink class="dkn__wide" :to="ctaTo" @click="close(false)">{{ ctaLabel }}</NuxtLink>
            </div>
        </div>
    </header>
</template>

<style src="~/assets/css/landing.css"></style>
<style scoped>
.dkn {
    position: fixed;
    inset: 0 0 auto;
    z-index: 40;
    color: var(--n-text);
    transition:
        background 0.25s ease,
        box-shadow 0.25s ease;
}
.dkn.solid {
    /* no backdrop-filter here: it would trap the full-screen menu inside the bar */
    background: var(--night);
    box-shadow: 0 1px 0 var(--n-line);
}
.dkn.page {
    position: sticky;
    top: 0;
}
.dkn__in {
    max-width: var(--wrap);
    margin: 0 auto;
    padding: 14px var(--gut);
    display: flex;
    align-items: center;
    gap: 8px;
}
.dkn__logo {
    display: flex;
    align-items: center;
    color: #fff;
    text-decoration: none;
    margin-right: 22px;
    border-radius: 10px;
}
.dkn__links {
    display: flex;
    gap: 2px;
}
.dkn__links a,
.dkn__signin {
    padding: 10px 11px;
    border-radius: 10px;
    font: 500 15px/1 var(--f);
    color: var(--n-mute);
    text-decoration: none;
    white-space: nowrap;
    transition:
        color 0.15s,
        background 0.15s;
}
.dkn__links a:hover,
.dkn__signin:hover {
    color: #fff;
    background: rgba(255, 255, 255, 0.06);
}
.dkn__links .here {
    color: #fff;
}
.dkn__sp {
    flex: 1;
}
.dkn__lang {
    display: flex;
    padding: 3px;
    border-radius: 11px;
    box-shadow: inset 0 0 0 1px var(--n-line);
    margin-right: 4px;
}
.dkn__lang button {
    height: 30px;
    min-width: 34px;
    padding: 0 9px;
    border: 0;
    border-radius: 8px;
    background: transparent;
    color: var(--n-mute);
    font: 500 13px/1 var(--f);
    cursor: pointer;
    transition:
        color 0.15s,
        background 0.15s;
}
.dkn__lang button:hover {
    color: #fff;
}
.dkn__lang button.on {
    background: rgba(255, 255, 255, 0.12);
    color: #fff;
}
.dkn__cta {
    display: inline-flex;
    align-items: center;
    height: 42px;
    padding: 0 18px;
    border-radius: 12px;
    background: var(--mari);
    color: var(--night);
    font: 600 15px/1 var(--f);
    text-decoration: none;
    white-space: nowrap;
    transition:
        background 0.2s,
        transform 0.2s var(--ease);
}
.dkn__cta:hover {
    background: var(--mari-hi);
    transform: translateY(-1px);
}
.dkn__menu {
    display: none;
    width: 44px;
    height: 44px;
    border: 0;
    border-radius: 12px;
    background: rgba(255, 255, 255, 0.08);
    color: #fff;
    cursor: pointer;
}
.dkn__menu span {
    position: relative;
    display: block;
    width: 18px;
    height: 12px;
    margin: 0 auto;
}
.dkn__menu i {
    position: absolute;
    left: 0;
    right: 0;
    height: 2px;
    border-radius: 2px;
    background: currentColor;
    transition:
        transform 0.25s var(--ease),
        top 0.25s var(--ease);
}
.dkn__menu i:first-child {
    top: 1px;
}
.dkn__menu i:last-child {
    top: 9px;
}
.dkn__menu .x i:first-child {
    top: 5px;
    transform: rotate(45deg);
}
.dkn__menu .x i:last-child {
    top: 5px;
    transform: rotate(-45deg);
}
a:focus-visible,
button:focus-visible {
    outline: 2px solid var(--mari);
    outline-offset: 2px;
}

.dkn__sheet {
    position: fixed;
    inset: 72px 0 0;
    height: calc(100dvh - 72px);
    background: var(--night);
    padding: 20px var(--gut) calc(28px + env(safe-area-inset-bottom));
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    gap: 28px;
    overflow-y: auto;
    animation: dkn-in 0.25s var(--ease);
}
.dkn__sheet nav {
    display: flex;
    flex-direction: column;
}
.dkn__sheet nav a {
    padding: 14px 2px;
    border-bottom: 1px solid var(--n-line);
    font: 600 27px/1.1 var(--fp);
    font-stretch: 80%;
    color: #fff;
    text-decoration: none;
}
.dkn__sheet-foot {
    display: flex;
    flex-direction: column;
    gap: 12px;
}
.dkn__lang.big {
    margin: 0 0 6px;
}
.dkn__lang.big button {
    flex: 1;
    height: 44px;
    font-size: 15px;
}
.dkn__wide {
    display: flex;
    align-items: center;
    justify-content: center;
    height: 54px;
    border-radius: 14px;
    background: var(--mari);
    color: var(--night);
    font: 600 17px/1 var(--f);
    text-decoration: none;
}
.dkn__wide.ghost {
    background: transparent;
    color: #fff;
    box-shadow: inset 0 0 0 1px var(--n-line-2);
}
@keyframes dkn-in {
    from {
        opacity: 0;
        transform: translateY(-8px);
    }
}

@media (max-width: 1099px) {
    .dkn__links,
    .dkn__signin,
    .dkn__in > .dkn__lang {
        display: none;
    }
    .dkn__menu {
        display: block;
    }
}
@media (max-width: 420px) {
    .dkn__cta {
        padding: 0 14px;
        font-size: 14px;
    }
    .dkn__logo {
        margin-right: 0;
    }
}
@media (prefers-reduced-motion: reduce) {
    .dkn__sheet {
        animation: none;
    }
}
</style>
