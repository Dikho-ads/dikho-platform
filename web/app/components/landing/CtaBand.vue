<script setup lang="ts">
// Closing band for public pages (blog, pricing): one line on what Dikho does, the main button and one other link.
const props = defineProps<{ title: string; sub: string; secondaryTo?: string; secondaryLabel?: string }>();
const { t } = useI18n();
const otherTo = computed(() => props.secondaryTo ?? '/pricing');
const otherLabel = computed(() => props.secondaryLabel ?? t('public.nav.pricing'));
const auth = useAuth();
const ctaTo = computed(() => (auth.signedIn ? (auth.setupDone ? '/app' : '/setup') : '/signup'));
const ctaLabel = computed(() => (auth.signedIn ? (auth.setupDone ? t('public.cta.dashboard') : t('public.cta.finishSetup')) : t('public.landing.hero.start')));
</script>

<template>
    <section class="bct">
        <div class="bct__box">
            <div class="bct__copy">
                <h2 class="bct__title">{{ title }}</h2>
                <p class="bct__sub">{{ sub }}</p>
            </div>
            <div class="bct__actions">
                <NuxtLink class="bct__btn is-main" :to="ctaTo">{{ ctaLabel }}</NuxtLink>
                <NuxtLink class="bct__btn" :to="otherTo">{{ otherLabel }}</NuxtLink>
            </div>
        </div>
    </section>
</template>

<style scoped>
.bct {
    max-width: 1200px;
    margin-inline: auto;
    padding-inline: 24px;
}
.bct__box {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 32px;
    padding: 44px 48px;
    border-radius: 24px;
    background:
        radial-gradient(50% 120% at 100% 100%, rgba(242, 160, 7, 0.3), transparent 70%),
        linear-gradient(150deg, #1d3a8a, #0f172a 75%);
    color: #fff;
}
.bct__title {
    margin: 0;
    font: 700 clamp(26px, 3.2vw, 36px)/1.15 var(--fp);
    letter-spacing: -0.015em;
    color: #ffd23f;
    text-wrap: balance;
}
.bct__sub {
    margin: 10px 0 0;
    max-width: 520px;
    color: #cbd5e1;
    font-size: 16.5px;
    line-height: 1.6;
}
.bct__actions {
    display: flex;
    gap: 10px;
    flex-shrink: 0;
}
.bct__btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    height: 48px;
    padding: 0 22px;
    border-radius: 12px;
    font: 600 15px/1 var(--f);
    text-decoration: none;
    color: #fff;
    box-shadow: inset 0 0 0 1px rgba(255, 255, 255, 0.35);
    transition: background 0.15s;
}
.bct__btn:hover {
    background: rgba(255, 255, 255, 0.08);
}
.bct__btn.is-main {
    background: #ffd23f;
    color: #0f172a;
    box-shadow: none;
}
.bct__btn.is-main:hover {
    background: #ffdc66;
}
.bct__btn:focus-visible {
    outline: 3px solid #ffd23f;
    outline-offset: 3px;
}
@media (max-width: 899px) {
    .bct__box {
        flex-direction: column;
        align-items: flex-start;
        padding: 36px 28px;
    }
}
@media (max-width: 479px) {
    .bct {
        padding-inline: 14px;
    }
    .bct__actions {
        flex-direction: column;
        align-self: stretch;
    }
}
</style>
