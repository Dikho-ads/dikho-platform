<script setup lang="ts">
// Closing band for public pages (blog, pricing), from edge to edge above the footer: one line on what
// Dikho does, the main button and one other link, and the owner's app standing in it.
const props = defineProps<{ title: string; sub: string; secondaryTo?: string; secondaryLabel?: string }>();
const { t } = useI18n();
const otherTo = computed(() => props.secondaryTo ?? '/pricing');
const otherLabel = computed(() => props.secondaryLabel ?? t('public.nav.pricing'));
const auth = useAuth();
const ctaTo = computed(() => (auth.signedIn ? (auth.setupDone ? '/app' : '/setup') : '/signup'));
const ctaLabel = computed(() => (auth.signedIn ? (auth.setupDone ? t('public.cta.dashboard') : t('public.cta.finishSetup')) : t('public.landing.hero.start')));
</script>

<template>
    <section class="bct dk-ui">
        <div class="dk-in bct__in">
            <div class="bct__copy">
                <h2 class="bct__title">{{ title }}</h2>
                <p class="dk-lead">{{ sub }}</p>
                <div class="bct__actions">
                    <NuxtLink class="dk-btn ink" :to="ctaTo">{{ ctaLabel }}</NuxtLink>
                    <NuxtLink class="dk-btn bct__other" :to="otherTo">{{ otherLabel }}</NuxtLink>
                </div>
            </div>
            <div class="bct__phone" aria-hidden="true">
                <LandingArtPhone :turn="[5, -16, 3]" tone="ink"><LandingArtAppHome shop="mobile" shared asked /></LandingArtPhone>
            </div>
        </div>
    </section>
</template>

<style src="~/assets/css/landing.css"></style>
<style scoped>
.bct {
    background: linear-gradient(100deg, #ffc04a, var(--mari) 46%, #f2a41b);
    color: var(--night);
}
.bct__in {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 460px;
    align-items: center;
    gap: 40px;
}
.bct__copy {
    padding: 72px 0;
}
.bct__title {
    margin: 0;
    max-width: 18ch;
    font: 650 clamp(36px, 4.6vw, 64px) / 1 var(--fp);
    font-stretch: 88%;
    letter-spacing: -0.02em;
    text-wrap: balance;
}
.deva .bct__title {
    font-size: clamp(31px, 3.8vw, 52px);
    line-height: 1.2;
    letter-spacing: 0;
}
.bct .dk-lead {
    max-width: 46ch;
    margin-top: 16px;
    color: #3a2c08;
}
.bct__actions {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-top: 30px;
}
.bct__other {
    color: var(--night);
    box-shadow: inset 0 0 0 1.5px rgba(13, 19, 51, 0.5);
}
.bct__other:hover {
    box-shadow: inset 0 0 0 1.5px var(--night);
}
.bct .dk-btn:focus-visible {
    outline-color: var(--night);
}
/* the phone stands out over the band and is cut by its foot */
.bct__phone {
    align-self: stretch;
    position: relative;
    min-height: 370px;
    clip-path: inset(-60px -60px 0);
}
.bct__phone :deep(.lph) {
    --w: 262;
    position: absolute;
    left: 50%;
    top: -44px;
    margin-left: -131px;
}
@media (max-width: 899px) {
    .bct__in {
        grid-template-columns: minmax(0, 1fr) 260px;
        gap: 20px;
    }
    .bct__phone :deep(.lph) {
        --w: 220;
        margin-left: -110px;
    }
}
@media (max-width: 699px) {
    .bct__in {
        grid-template-columns: minmax(0, 1fr);
        gap: 0;
    }
    .bct__copy {
        padding: 52px 0 32px;
    }
    .bct__phone {
        min-height: 250px;
    }
    .bct__phone :deep(.lph) {
        --w: 236;
        top: 0;
        margin-left: -118px;
    }
    .bct__actions > * {
        flex: 1;
    }
}
</style>
