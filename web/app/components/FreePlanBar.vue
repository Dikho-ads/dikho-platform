<script setup lang="ts">
// A slim bar above every app screen while the business is on the Free plan: what Free allows,
// how many free posts are left, and (for the owner) the way to the plans.
const { t } = useI18n();
const auth = useAuth();

const left = computed(() => auth.freePostsLeft);
const text = computed(() => (left.value > 0 ? t('common.plan.bar', { n: left.value }) : t('common.plan.barUsed')));
</script>

<template>
    <div v-if="auth.isFree" class="fpb" role="note">
        <span class="fpb__tag">{{ t('common.plan.free') }}</span>
        <span class="fpb__text">{{ text }}</span>
        <NuxtLink v-if="auth.can('billing')" class="btn bs sm fpb__btn" to="/app/settings?tab=billing">{{ t('common.plan.seePlans') }}</NuxtLink>
        <span v-else class="fpb__ask">{{ t('common.plan.askOwner') }}</span>
    </div>
</template>

<style scoped>
.fpb {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
    margin: 0 0 4px;
    padding: 8px 10px 8px 12px;
    border-radius: 10px;
    background: #fff7e6;
    box-shadow: inset 0 0 0 1px #fde3a7;
    color: #5c3800;
    font-size: 13px;
    line-height: 1.4;
}
.fpb__tag {
    padding: 3px 8px;
    border-radius: 999px;
    background: #f2a007;
    color: #fff;
    font: 600 11.5px/1 var(--f);
}
.fpb__text {
    flex: 1 1 240px;
    min-width: 0;
}
.fpb__btn {
    flex: 0 0 auto;
    background: #fff;
}
.fpb__ask {
    color: #8a5300;
    font-size: 12.5px;
}
</style>
