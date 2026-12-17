<script setup lang="ts">
definePageMeta({ key: 'auth' });

const route = useRoute();
const mode = computed(() => (route.path === '/signup' ? 'signup' : 'login'));

useHead(() => ({ title: mode.value === 'signup' ? 'Create your account' : 'Sign in' }));
</script>

<template>
    <AuthScreen :mode="mode" />
</template>
