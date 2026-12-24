<script setup lang="ts">
// Editor step "How it works": the steps a customer goes through, in order.
const props = defineProps<{ settings: any; open: boolean; draft: boolean; save: (site: Record<string, any>) => Promise<boolean> }>();
const emit = defineEmits<{ toggle: [] }>();
const { t } = useI18n();
const { form, dirty, saving, save } = useSiteForm(
    () => props.settings,
    () => ({ steps: ((props.settings?.steps ?? []) as any[]).map((x) => ({ title: x.title ?? '', text: x.text ?? '' })) }),
    (f) => props.save({ steps: f.steps.filter((x) => x.title.trim()).map((x) => ({ title: x.title.trim(), text: x.text.trim() })) }),
);
</script>

<template>
    <WebsiteSection :title="t('website.steps.title')" :sub="t('website.steps.sub')" icon="M5 6h.01M5 12h.01M5 18h.01M9 6h11M9 12h11M9 18h11" :open="props.open" :done="form.steps.some((x) => x.title.trim())" :dirty="dirty" :saving="saving" @toggle="emit('toggle')" @save="save">
        <p v-if="props.draft" class="o-banner">{{ t('website.edit.aiDraft') }}</p>
        <div v-for="(x, i) in form.steps" :key="i" class="hw">
            <span class="hw__n">{{ i + 1 }}</span>
            <div class="hw__in">
                <input v-model="x.title" class="o-input" maxlength="80" :placeholder="t('website.steps.titlePh')" :aria-label="t('website.highlights.itemTitle')" />
                <input v-model="x.text" class="o-input" maxlength="240" :placeholder="t('website.steps.textPh')" :aria-label="t('website.highlights.itemText')" />
            </div>
            <div class="hw__acts">
                <button type="button" class="btn bg ib lg" :disabled="i === 0" :aria-label="t('website.products.up')" @click="moveRow(form.steps, i, -1)"><svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 15l6-6 6 6" /></svg></button>
                <button type="button" class="btn bg ib lg" :aria-label="t('website.edit.remove')" @click="form.steps.splice(i, 1)"><svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" /></svg></button>
            </div>
        </div>
        <button v-if="form.steps.length < 6" type="button" class="btn soft xl hw__add" @click="form.steps.push({ title: '', text: '' })">+ {{ t('website.steps.add') }}</button>
    </WebsiteSection>
</template>

<style scoped>
.hw { display: flex; align-items: flex-start; gap: 12px; padding: 12px; border: 1px solid var(--line); border-radius: 14px; }
.hw__n { flex: none; display: grid; place-items: center; width: 30px; height: 30px; margin-top: 9px; border-radius: 50%; background: var(--sunk); font: 600 14px/1 var(--f); }
.hw__in { flex: 1; min-width: 0; display: grid; gap: 8px; }
.hw__acts { display: grid; gap: 4px; }
.hw__acts .btn { width: 44px; height: 44px; }
.hw__acts .btn:disabled { opacity: .3; }
.hw__add { align-self: flex-start; }
@container step (max-width: 560px) { .hw__n { display: none; } .hw__add { align-self: stretch; } }
</style>
