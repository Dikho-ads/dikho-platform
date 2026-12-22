<script setup lang="ts">
// One step of the Website editor: a big tappable header that opens and closes (one open at a time,
// controlled by the page) and a footer with the step's own Save button.
const props = defineProps<{ title: string; sub?: string; icon: string; open: boolean; done?: boolean; dirty?: boolean; saving?: boolean; noSave?: boolean; blocked?: boolean }>();
const emit = defineEmits<{ toggle: []; save: [] }>();
const { t } = useI18n();
const id = useId();
</script>

<template>
    <section class="o-card ws" :class="{ open: props.open }">
        <button type="button" class="ws__head" :aria-expanded="props.open" :aria-controls="id" @click="emit('toggle')">
            <span class="o-bub" :class="props.done ? 'green' : ''">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path :d="props.done ? 'M5 12.5l4.5 4.5L19 7.5' : props.icon" /></svg>
            </span>
            <span class="ws__txt">
                <b class="o-h3">{{ props.title }}</b>
                <span v-if="props.sub" class="o-small">{{ props.sub }}</span>
            </span>
            <span v-if="props.dirty && !props.open" class="o-pill amber">{{ t('website.edit.unsaved') }}</span>
            <svg class="o-chev ws__chev" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9l6 6 6-6" /></svg>
        </button>
        <div v-if="props.open" :id="id" class="ws__body">
            <slot />
        </div>
        <div v-if="props.open && !props.noSave" class="ws__foot">
            <span class="o-small grow">{{ props.dirty ? t('website.edit.unsavedHint') : t('website.edit.savedHint') }}</span>
            <button type="button" class="btn bp xl" :disabled="props.saving || !props.dirty || props.blocked" @click="emit('save')">
                {{ props.saving ? t('website.edit.saving') : t('website.edit.save') }}
            </button>
        </div>
    </section>
</template>

<style scoped>
.ws { overflow: hidden; }
.ws__head { display: flex; align-items: center; gap: 14px; width: 100%; min-height: 76px; padding: 14px 20px; background: none; border: 0; cursor: pointer; text-align: left; font: inherit; color: inherit; }
.ws__head:hover { background: #fafbfc; }
.ws__txt { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 3px; }
.ws__chev { transition: transform .2s var(--ease); }
.open .ws__chev { transform: rotate(180deg); }
.ws__body { padding: 4px 20px 20px; display: flex; flex-direction: column; gap: 16px; }
.ws__foot { display: flex; align-items: center; gap: 12px; padding: 14px 20px; border-top: 1px solid var(--line); background: #fbfcfd; position: sticky; bottom: 0; }
.ws__foot .grow { flex: 1; min-width: 0; }
.ws__foot .btn[disabled] { opacity: .5; cursor: default; }
@media (max-width: 899px) {
    .ws__head { padding: 14px 16px; }
    .ws__body { padding: 4px 16px 16px; }
    .ws__foot { padding: 12px 16px; bottom: calc(63px + env(safe-area-inset-bottom)); }
    .ws__foot .btn { min-width: 120px; }
}
</style>
