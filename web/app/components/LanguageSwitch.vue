<script setup lang="ts">
const { locale, locales, setLocale, t } = useI18n();
</script>

<template>
    <div class="seg lang-switch" role="group" :aria-label="t('common.language')">
        <button
            v-for="item in locales"
            :key="item.code"
            type="button"
            :class="{ on: locale === item.code }"
            :lang="item.code"
            :aria-pressed="locale === item.code"
            @click="setLocale(item.code)"
        >
            {{ item.code === 'en' ? 'EN' : item.name }}
        </button>
    </div>
</template>
