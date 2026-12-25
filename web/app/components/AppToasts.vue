<script setup lang="ts">
const { toasts, dismiss } = useToast();
const { t: translate } = useI18n();
</script>

<template>
    <div class="toasts" aria-live="polite">
        <div v-for="t in toasts" :key="t.id" class="toast" :role="t.tone === 'error' ? 'alert' : 'status'">
            <span v-if="t.tone === 'ok'" class="st ok" style="color: #fff">{{ translate('common.toast.done') }}</span>
            <span v-else-if="t.tone === 'error'" class="st" style="color: #fca5a5">{{ translate('common.toast.problem') }}</span>
            <span>{{ t.text }}</span>
            <template v-if="t.action">
                <span style="width: 1px; height: 18px; background: #334155"></span>
                <button
                    type="button"
                    class="lnk"
                    style="color: #f2a007; text-decoration-color: #f2a007"
                    @click="
                        t.action.run();
                        dismiss(t.id);
                    "
                >
                    {{ t.action.label }}
                </button>
            </template>
            <button type="button" class="toast__x" aria-label="Dismiss" @click="dismiss(t.id)">×</button>
        </div>
    </div>
</template>

<style scoped>
.toasts {
    position: fixed;
    right: 24px;
    bottom: 24px;
    /* above dialogs too */
    z-index: 100;
    display: flex;
    flex-direction: column;
    gap: 8px;
    align-items: flex-end;
    width: max-content;
    max-width: calc(100vw - 32px);
}
.toasts .toast {
    position: static;
    transform: none;
}
.toast__x {
    background: none;
    border: 0;
    color: #94a3b8;
    font-size: 18px;
    cursor: pointer;
    padding: 0 0 0 4px;
}
@media (max-width: 899px) {
    .toasts {
        right: 16px;
        bottom: calc(84px + env(safe-area-inset-bottom));
    }
    /* a page with its own Save bar above the tabs keeps that bar free */
    :global(body:has(.ws__foot) .toasts) {
        bottom: calc(150px + env(safe-area-inset-bottom));
    }
}
</style>
