<script setup lang="ts">
// Editor step "Why people choose you": highlights [{title, text}]. Questions have their own step (Faqs.vue).
const props = defineProps<{ settings: any; open: boolean; draft: boolean; save: (site: Record<string, any>) => Promise<boolean> }>();
const emit = defineEmits<{ toggle: [] }>();
const { t } = useI18n();

const { form, dirty, saving, save } = useSiteForm(
    () => props.settings,
    () => ({ highlights: ((props.settings?.highlights ?? []) as any[]).map((h) => ({ title: h.title ?? '', text: h.text ?? '' })) }),
    (f) => props.save({ highlights: f.highlights.filter((h) => h.title.trim() || h.text.trim()).map((h) => ({ title: h.title.trim(), text: h.text.trim() })) }),
);
</script>

<template>
    <WebsiteSection
        :title="t('website.highlights.title')"
        :sub="form.highlights.length ? t('website.highlights.subN', { n: form.highlights.length }, form.highlights.length) : t('website.highlights.sub')"
        icon="M12 3.5l2.6 5.4 5.9.8-4.3 4.1 1 5.8L12 16.9 6.8 19.6l1-5.8L3.5 9.7l5.9-.8z"
        :open="props.open"
        :done="form.highlights.length > 0"
        :dirty="dirty"
        :saving="saving"
        @toggle="emit('toggle')"
        @save="save"
    >
        <p v-if="props.draft" class="o-banner">{{ t('website.edit.aiDraft') }}</p>
        <div>
            <b class="o-h3">{{ t('website.highlights.highlights') }}</b>
            <p class="o-small">{{ t('website.highlights.highlightsHint') }}</p>
        </div>
        <div v-for="(h, i) in form.highlights" :key="'h' + i" class="it">
            <div class="it__fields">
                <input v-model="h.title" class="o-input" maxlength="60" :placeholder="t('website.highlights.titlePh')" :aria-label="t('website.highlights.itemTitle')" />
                <input v-model="h.text" class="o-input" maxlength="160" :placeholder="t('website.highlights.textPh')" :aria-label="t('website.highlights.itemText')" />
            </div>
            <div class="it__acts">
                <button type="button" class="btn bg ib lg" :disabled="i === 0" :aria-label="t('website.products.up')" @click="moveRow(form.highlights, i, -1)"><svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 15l6-6 6 6" /></svg></button>
                <button type="button" class="btn bg ib lg" :aria-label="t('website.edit.remove')" @click="form.highlights.splice(i, 1)"><svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" /></svg></button>
            </div>
        </div>
        <button v-if="form.highlights.length < 6" type="button" class="btn soft xl add" @click="form.highlights.push({ title: '', text: '' })">+ {{ t('website.highlights.addHighlight') }}</button>

    </WebsiteSection>
</template>

<style scoped>
.it { display: flex; gap: 8px; padding: 10px; border: 1px solid var(--line); border-radius: 12px; }
.it__fields { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 8px; }
.it__acts { display: flex; flex-direction: column; gap: 4px; }
.it__acts .btn { width: 44px; height: 44px; }
.it__acts .btn:disabled { opacity: .3; }
.add { align-self: flex-start; }
@container step (max-width: 560px) {
    .add { width: 100%; }
}
</style>
