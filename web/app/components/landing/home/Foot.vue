<script setup lang="ts">
// Landing page footer: who Dikho is for, where to go next, the language, and the legal pages.
const { t, locale, locales, setLocale } = useI18n();
const auth = useAuth();
const year = new Date().getFullYear();
</script>

<template>
    <footer class="dkft">
        <div class="dk-in">
            <div class="dkft__top">
                <div class="dkft__brand">
                    <NuxtLink to="/" class="dkft__logo" :aria-label="t('common.layout.homeAria')"><Logo variant="square" :width="40" :height="40" radius="26%" show-label /></NuxtLink>
                    <p>{{ t('public.landing.hero.sub') }}</p>
                    <div class="dkft__lang" role="group" :aria-label="t('common.language')">
                        <button v-for="item in locales" :key="item.code" type="button" :lang="item.code" :class="{ on: locale === item.code }" :aria-pressed="locale === item.code" @click="setLocale(item.code)">{{ item.code === 'en' ? 'English' : item.name }}</button>
                    </div>
                </div>
                <nav class="dkft__cols" :aria-label="t('public.home.footer.product')">
                    <div>
                        <h2>{{ t('public.home.footer.product') }}</h2>
                        <a href="#features">{{ t('public.home.nav.features') }}</a>
                        <a href="#how">{{ t('public.home.nav.how') }}</a>
                        <a href="#kinds">{{ t('public.home.nav.kinds') }}</a>
                        <NuxtLink to="/pricing">{{ t('public.home.nav.pricing') }}</NuxtLink>
                    </div>
                    <div>
                        <h2>{{ t('public.home.footer.learn') }}</h2>
                        <NuxtLink to="/blog">{{ t('public.home.footer.guides') }}</NuxtLink>
                    </div>
                    <div>
                        <h2>{{ t('public.home.footer.company') }}</h2>
                        <NuxtLink v-if="!auth.signedIn" to="/login">{{ t('public.nav.signIn') }}</NuxtLink>
                        <NuxtLink to="/privacy">{{ t('public.landing.footer.privacy') }}</NuxtLink>
                        <NuxtLink to="/terms">{{ t('public.landing.footer.terms') }}</NuxtLink>
                    </div>
                </nav>
            </div>
            <div class="dkft__base">
                <span>© {{ year }} Dikho</span>
                <span>{{ t('public.home.footer.made') }}</span>
            </div>
        </div>
    </footer>
</template>

<style scoped>
.dkft {
    background: #0b1030;
    color: var(--n-mute);
}
.dkft__top {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1.35fr);
    gap: 48px 96px;
    padding: 56px 0 64px;
}
.dkft__logo {
    display: inline-flex;
    color: #fff;
    text-decoration: none;
    border-radius: 10px;
}
.dkft__brand p {
    margin: 20px 0 0;
    max-width: 42ch;
    font: 400 15px/1.6 var(--f);
}
.dkft__lang {
    display: inline-flex;
    margin-top: 24px;
    padding: 3px;
    border-radius: 12px;
    box-shadow: inset 0 0 0 1px var(--n-line-2);
}
.dkft__lang button {
    height: 38px;
    padding: 0 14px;
    border: 0;
    border-radius: 9px;
    background: none;
    color: var(--n-mute);
    font: 500 14px/1 var(--f);
    cursor: pointer;
    transition: color 0.15s;
}
.dkft__lang button:hover {
    color: #fff;
}
.dkft__lang .on {
    background: rgba(255, 255, 255, 0.12);
    color: #fff;
}
.dkft__cols {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 28px;
}
.dkft__cols div {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 4px;
}
.dkft__cols h2 {
    margin: 0 0 8px;
    font: 600 14.5px/1.3 var(--f);
    color: #fff;
}
.dkft__cols a {
    padding: 6px 0;
    font: 400 15px/1.4 var(--f);
    color: var(--n-mute);
    text-decoration: none;
    transition: color 0.15s;
}
.dkft__cols a:hover {
    color: #fff;
}
.dkft a:focus-visible,
.dkft button:focus-visible {
    outline: 2px solid var(--mari);
    outline-offset: 2px;
    border-radius: 6px;
}
.dkft__base {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    gap: 6px 24px;
    padding: 22px 0 calc(26px + env(safe-area-inset-bottom));
    border-top: 1px solid var(--n-line);
    font: 400 13.5px/1.4 var(--f);
}
@media (max-width: 899px) {
    .dkft__top {
        grid-template-columns: minmax(0, 1fr);
        padding: 36px 0 44px;
    }
}
@media (max-width: 499px) {
    .dkft__cols {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}
</style>
