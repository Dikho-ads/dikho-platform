<script setup lang="ts">
defineProps<{ title: string; updated: string; summary?: string }>();

const year = new Date().getFullYear();
const { t, locale } = useI18n();
</script>

<template>
    <div class="doc legal">
        <header class="legal__bar">
            <NuxtLink to="/" :aria-label="t('common.layout.homeAria')"><Logo variant="square" :width="28" :height="28" radius="24%" show-label /></NuxtLink>
            <span class="sp"></span>
            <nav class="legal__nav" :aria-label="t('common.legal.eyebrow')">
                <NuxtLink to="/terms">{{ t('common.legal.terms') }}</NuxtLink>
                <NuxtLink to="/privacy">{{ t('common.legal.privacy') }}</NuxtLink>
            </nav>
            <LanguageSwitch />
        </header>

        <main class="legal__main">
            <p class="lm">{{ t('common.legal.eyebrow') }}</p>
            <h1 class="legal__title">{{ title }}</h1>
            <p class="legal__updated">{{ t('common.legal.updated', { date: updated }) }}</p>
            <p v-if="locale !== 'en'" class="legal__note">{{ t('common.legal.englishOnly') }}</p>
            <p v-if="summary" class="legal__summary">{{ summary }}</p>
            <article class="legal__body" lang="en">
                <slot />
            </article>
        </main>

        <footer class="legal__foot">
            <span>© {{ year }} Dikho</span>
            <span class="sp"></span>
            <NuxtLink to="/terms">{{ t('common.legal.termsShort') }}</NuxtLink>
            <NuxtLink to="/privacy">{{ t('common.legal.privacyShort') }}</NuxtLink>
            <NuxtLink to="/">{{ t('common.legal.home') }}</NuxtLink>
        </footer>
    </div>
</template>

<style scoped>
.legal {
    min-height: 100vh;
    display: flex;
    flex-direction: column;
}

.legal__bar,
.legal__foot,
.legal__main {
    width: 100%;
    max-width: 760px;
    margin: 0 auto;
    padding-left: 20px;
    padding-right: 20px;
}

.legal__bar {
    display: flex;
    align-items: center;
    gap: 16px;
    padding-top: 20px;
    padding-bottom: 20px;
    border-bottom: 1px solid var(--line);
}

.legal__nav {
    display: flex;
    gap: 18px;
}

.legal__nav a,
.legal__foot a {
    color: var(--ink-3);
    font-size: 13.5px;
    text-decoration: none;
}

.legal__nav a:hover,
.legal__foot a:hover,
.legal__nav a.router-link-exact-active {
    color: var(--ink);
}

.legal__main {
    flex: 1;
    padding-top: 48px;
    padding-bottom: 64px;
}

.legal__title {
    margin: 10px 0 0;
    font: 600 34px/1.15 var(--f);
    letter-spacing: -0.03em;
}

.legal__updated {
    margin: 8px 0 0;
    font-size: 13.5px;
    color: var(--ink-3);
}

.legal__note {
    margin: 12px 0 0;
    font-size: 13.5px;
    color: var(--ink-2);
}

.legal__summary {
    margin: 28px 0 0;
    padding: 16px 18px;
    border-left: 2px solid var(--ink);
    background: var(--bg);
    font-size: 14.5px;
    line-height: 1.65;
    color: var(--ink-2);
}

.legal__body {
    margin-top: 12px;
    font-size: 14.5px;
    line-height: 1.75;
    color: var(--ink-2);
}

.legal__body :slotted(h2) {
    margin: 36px 0 10px;
    font: 600 17px/1.35 var(--f);
    letter-spacing: -0.01em;
    color: var(--ink);
}

.legal__body :slotted(p) {
    margin: 0 0 12px;
}

.legal__body :slotted(ul) {
    margin: 0 0 12px;
    padding-left: 20px;
    list-style: disc;
}

.legal__body :slotted(li) {
    margin: 0 0 6px;
}

.legal__body :slotted(a) {
    color: var(--ink);
    text-decoration: underline;
    text-underline-offset: 3px;
}

.legal__body :slotted(b) {
    font-weight: 600;
    color: var(--ink);
}

.legal__foot {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 18px;
    padding-top: 20px;
    padding-bottom: 28px;
    border-top: 1px solid var(--line);
    font-size: 13.5px;
    color: var(--ink-3);
}

@media (max-width: 640px) {
    .legal__nav {
        display: none;
    }

    .legal__main {
        padding-top: 32px;
    }

    .legal__title {
        font-size: 28px;
    }
}
</style>
