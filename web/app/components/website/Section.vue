<script setup lang="ts">
// The panel of one step of the Website module: title, the form, and a bar with Save (and, where the preview is not beside
// it, Preview). Only the open step shows; the others keep what was typed and tell the menu how they stand.
const props = defineProps<{ title: string; sub?: string; icon: string; open: boolean; done?: boolean; dirty?: boolean; saving?: boolean; noSave?: boolean; blocked?: boolean }>();
const emit = defineEmits<{ toggle: []; save: [] }>();
const { t } = useI18n();
const studio = useWebsiteStudio();
const step = useWebsiteStep();

onMounted(() =>
    watchEffect(() => {
        studio.state[step] = { done: !!props.done, dirty: !!props.dirty, sub: props.sub ?? '' };
    }),
);
</script>

<template>
    <section v-if="props.open" class="ws" :aria-label="props.title">
        <header class="ws__head">
            <button type="button" class="ws__back" :aria-label="t('website.preview.back')" @click="emit('toggle')"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7" /></svg></button>
            <div>
                <h2>{{ props.title }}</h2>
                <p v-if="props.sub" class="o-small">{{ props.sub }}</p>
            </div>
        </header>
        <div class="ws__body"><slot /></div>
        <footer class="ws__foot" :class="{ quiet: props.noSave }">
            <span v-if="!props.noSave" class="o-small ws__say" :class="{ dirty: props.dirty }">{{ props.dirty ? t('website.edit.unsavedHint') : t('website.edit.savedHint') }}</span>
            <button type="button" class="btn bs xl ws__see" @click="studio.see()">
                <svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="M2.500 12S6 5 12 5s9.500 7 9.500 7-3.500 7-9.500 7-9.500-7-9.500-7zM12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6z" /></svg>{{ t('website.status.preview') }}
            </button>
            <button v-if="!props.noSave" type="button" class="btn bp xl ws__save" :disabled="props.saving || !props.dirty || props.blocked" @click="emit('save')">
                {{ props.saving ? t('website.edit.saving') : t('website.edit.save') }}
            </button>
        </footer>
    </section>
</template>

<style scoped>
.ws { display: flex; flex-direction: column; border: 1px solid var(--line); border-radius: 18px; background: var(--card); box-shadow: var(--o-shadow); min-width: 0; }
.ws__head { display: flex; align-items: center; gap: 6px; padding: 22px 24px 4px; }
.ws__head h2 { margin: 0; font: 650 22px/1.2 var(--fp); letter-spacing: -.015em; color: var(--ink); }
.ws__head p { margin-top: 4px; }
.ws__back { display: none; }
/* the forms inside fold by the room this panel has, not by the screen */
.ws__body { container: step / inline-size; display: flex; flex-direction: column; gap: 18px; padding: 16px 24px 24px; min-width: 0; }
.ws__foot { position: sticky; bottom: 0; z-index: 5; display: flex; align-items: center; justify-content: flex-end; gap: 10px; padding: 14px 24px; border-top: 1px solid var(--line); border-radius: 0 0 18px 18px; background: #fff; }
.ws__say { flex: 1; min-width: 0; }
.ws__say.dirty { color: var(--o-amber); font-weight: 600; }
.ws__save { min-width: 116px; }
.ws__save[disabled] { opacity: .45; cursor: default; }
.ws__see { display: none; }
.ws__foot.quiet { display: none; }
@media (max-width: 1179px) {
    .ws__see { display: inline-flex; }
    .ws__foot.quiet { display: flex; }
}
@media (max-width: 899px) {
    .ws { padding-bottom: 84px; border: 0; border-radius: 0; box-shadow: none; background: none; }
    .ws__head { position: sticky; top: 56px; z-index: 6; padding: 10px 0; background: var(--o-page-bg); }
    .ws__head h2 { font-size: 19px; }
    .ws__head p { display: none; }
    .ws__back { display: grid; place-items: center; width: 44px; height: 44px; margin-left: -10px; border: 0; background: none; color: var(--ink); cursor: pointer; }
    .ws__back svg { width: 24px; fill: none; stroke: currentColor; stroke-width: 2.2; stroke-linecap: round; stroke-linejoin: round; }
    .ws__body { padding: 16px; border: 1px solid var(--line); border-radius: 16px; background: var(--card); animation: ws-in .22s var(--ease); }
    /* Preview and Save, always in reach above the app's tabs */
    .ws__foot, .ws__foot.quiet { position: fixed; left: 0; right: 0; bottom: calc(63px + env(safe-area-inset-bottom)); z-index: 12; margin: 0; padding: 10px 16px; border-radius: 0; box-shadow: 0 -10px 24px -18px rgba(15, 23, 42, .4); }
    .ws__say { display: none; }
    .ws__foot .btn { flex: 1; }
}
@keyframes ws-in { from { opacity: 0; transform: translateX(18px); } }
@media (prefers-reduced-motion: reduce) { .ws__body { animation: none; } }
</style>
