<script setup lang="ts">
// Frame for /admin pages: a slim top bar, and a polite stop for accounts without the admin flag.
// The API checks the flag too; this only saves a non-admin from a page full of errors.
const { t } = useI18n();
const auth = useAuth();
const isAdmin = computed(() => !!auth.user?.is_admin);
</script>

<template>
    <div class="adm">
        <header class="adm__bar">
            <NuxtLink to="/" class="adm__logo" :aria-label="t('common.layout.homeAria')"><Logo variant="square" :width="30" :height="30" radius="24%" show-label /></NuxtLink>
            <NuxtLink v-if="isAdmin" to="/admin/blog" class="adm__section">{{ t('public.admin.title') }}</NuxtLink>
            <span class="adm__sp"></span>
            <LanguageSwitch />
            <NuxtLink v-if="isAdmin" class="btn bs" to="/blog" target="_blank">{{ t('public.admin.view') }}</NuxtLink>
        </header>

        <main class="adm__main">
            <slot v-if="isAdmin" />
            <div v-else class="adm__stop">
                <p class="h-md">{{ t('public.admin.noAccess') }}</p>
                <NuxtLink class="btn bp" to="/">{{ t('public.admin.goHome') }}</NuxtLink>
            </div>
        </main>
    </div>
</template>

<style scoped>
.adm {
    min-height: 100vh;
    background: var(--bg);
    color: var(--ink);
    font: 400 14px/1.5 var(--f);
}
.adm__bar {
    position: sticky;
    top: 0;
    z-index: 20;
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 10px 24px;
    background: #fff;
    border-bottom: 1px solid var(--line);
}
.adm__logo {
    color: var(--ink);
    text-decoration: none;
}
.adm__section {
    padding-left: 14px;
    border-left: 1px solid var(--line);
    font: 600 14px/1 var(--f);
    color: var(--ink);
    text-decoration: none;
}
.adm__sp {
    flex: 1;
}
.adm__main {
    max-width: 1120px;
    margin: 0 auto;
    padding: 28px 24px 80px;
}
.adm__stop {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 16px;
    padding: 64px 0;
}
@media (max-width: 639px) {
    .adm__bar {
        position: static;
        padding: 10px 14px;
        flex-wrap: wrap;
    }
    .adm__section {
        display: none;
    }
    .adm__main {
        padding: 20px 14px 64px;
    }
}
</style>
