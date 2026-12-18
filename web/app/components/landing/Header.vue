<script setup lang="ts">
// Top bar for the public pages (landing, pricing, blog): logo, a couple of links, language, sign in and the main button.
withDefaults(defineProps<{ sections?: boolean }>(), { sections: false });

const { t } = useI18n();
const auth = useAuth();
const ctaTo = computed(() => (auth.signedIn ? (auth.setupDone ? '/app' : '/setup') : '/signup'));
const ctaLabel = computed(() => (auth.signedIn ? (auth.setupDone ? t('public.cta.dashboard') : t('public.cta.finishSetup')) : t('public.landing.hero.start')));
</script>

<template>
    <header class="lh">
        <div class="lh__in">
            <NuxtLink to="/" class="lh__logo" :aria-label="t('common.layout.homeAria')"><Logo variant="square" :width="34" :height="34" radius="24%" show-label /></NuxtLink>
            <nav class="lh__nav" :aria-label="t('common.layout.main')">
                <a v-if="sections" class="lh__anchor" href="#how">{{ t('public.landing.nav.how') }}</a>
                <a v-if="sections" class="lh__anchor" href="#websites">{{ t('public.landing.nav.websites') }}</a>
                <NuxtLink to="/pricing">{{ t('public.nav.pricing') }}</NuxtLink>
                <NuxtLink to="/blog">{{ t('public.nav.blog') }}</NuxtLink>
            </nav>
            <span class="lh__sp"></span>
            <LanguageSwitch class="lh__lang" />
            <NuxtLink v-if="!auth.signedIn" class="btn md bg lh__signin" to="/login">{{ t('public.nav.signIn') }}</NuxtLink>
            <NuxtLink class="btn md bp" :to="ctaTo">{{ ctaLabel }}</NuxtLink>
        </div>
    </header>
</template>

<style scoped>
.lh {
    position: sticky;
    top: 0;
    z-index: 30;
    background: rgba(255, 255, 255, 0.86);
    backdrop-filter: blur(10px);
    border-bottom: 1px solid rgba(15, 23, 42, 0.06);
}
.lh__in {
    max-width: 1180px;
    margin: 0 auto;
    padding: 12px 24px;
    display: flex;
    align-items: center;
    gap: 14px;
}
.lh__logo {
    color: var(--ink);
    text-decoration: none;
}
.lh__nav {
    display: flex;
    gap: 4px;
    margin-left: 18px;
}
.lh__nav a {
    padding: 8px 12px;
    border-radius: 8px;
    font: 500 14.5px/1 var(--f);
    color: var(--ink-2);
    text-decoration: none;
    white-space: nowrap;
}
.lh__nav a:hover {
    background: rgba(15, 23, 42, 0.05);
    color: var(--ink);
}
.lh__sp {
    flex: 1;
}
/* In-page section links need the room; Pricing and Guides stay. */
@media (max-width: 1099px) {
    .lh__anchor {
        display: none;
    }
}
@media (max-width: 899px) {
    .lh__nav {
        display: none;
    }
}
@media (max-width: 639px) {
    .lh__in {
        padding: 10px 14px;
        gap: 8px;
        flex-wrap: wrap;
    }
    /* Owners come back on their phones, so "Sign in" stays in the bar, just tighter. */
    .lh__signin {
        padding: 0 10px;
    }
    .lh__lang {
        order: 3;
        width: 100%;
        justify-content: center;
    }
    .lh__lang :deep(button) {
        flex: 1;
    }
}
</style>
