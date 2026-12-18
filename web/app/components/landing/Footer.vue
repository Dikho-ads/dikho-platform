<script setup lang="ts">
// Footer for the public pages (landing, pricing).
const { t } = useI18n();
const auth = useAuth();
const year = new Date().getFullYear();
</script>

<template>
    <footer class="lf">
        <div class="lf__in">
            <Logo variant="square" :width="30" :height="30" radius="24%" show-label />
            <span class="lf__tag">{{ t('public.tagline') }}</span>
            <span class="lf__sp"></span>
            <nav class="lf__nav" :aria-label="t('common.layout.main')">
                <NuxtLink to="/pricing">{{ t('public.nav.pricing') }}</NuxtLink>
                <NuxtLink to="/blog">{{ t('public.nav.blog') }}</NuxtLink>
                <NuxtLink v-if="!auth.signedIn" to="/login">{{ t('public.nav.signIn') }}</NuxtLink>
                <NuxtLink to="/privacy">{{ t('public.landing.footer.privacy') }}</NuxtLink>
                <NuxtLink to="/terms">{{ t('public.landing.footer.terms') }}</NuxtLink>
            </nav>
            <span class="lf__copy">© {{ year }} Dikho</span>
        </div>
    </footer>
</template>

<style scoped>
.lf {
    border-top: 1px solid rgba(15, 23, 42, 0.08);
    background: #fff;
}
.lf__in {
    max-width: 1180px;
    margin: 0 auto;
    padding: 28px 24px;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 12px 18px;
}
.lf__tag {
    color: var(--ink-3);
    font-size: 14px;
}
.lf__sp {
    flex: 1;
}
.lf__nav {
    display: flex;
    flex-wrap: wrap;
    gap: 4px 6px;
}
.lf__nav a {
    padding: 10px 10px;
    color: var(--ink-2);
    font-size: 14px;
    text-decoration: none;
    border-radius: 8px;
}
.lf__nav a:hover {
    background: rgba(15, 23, 42, 0.05);
}
.lf__copy {
    color: var(--ink-4);
    font-size: 13px;
}
@media (max-width: 639px) {
    .lf__in {
        padding: 24px 16px;
    }
    .lf__sp {
        display: none;
    }
    .lf__tag {
        flex-basis: 100%;
        order: 3;
        margin-top: -6px;
    }
}
</style>
