<script setup lang="ts">
// Editor step "Why people choose you & questions": highlights [{title, text}] and FAQs [{q, a}].
const props = defineProps<{ settings: any; open: boolean; draft: boolean; save: (site: Record<string, any>) => Promise<boolean> }>();
const emit = defineEmits<{ toggle: [] }>();
const { t } = useI18n();

const initial = () => ({
    highlights: ((props.settings?.highlights ?? []) as any[]).map((h) => ({ title: h.title ?? '', text: h.text ?? '' })),
    faqs: ((props.settings?.faqs ?? []) as any[]).map((f) => ({ q: f.q ?? '', a: f.a ?? '' })),
});
const form = ref(initial());
const base = ref(JSON.stringify(form.value));
const dirty = computed(() => JSON.stringify(form.value) !== base.value);
watch(
    () => props.settings,
    () => {
        if (dirty.value) return;
        form.value = initial();
        base.value = JSON.stringify(form.value);
    },
);

const saving = ref(false);
async function save() {
    saving.value = true;
    const ok = await props.save({
        highlights: form.value.highlights.filter((h) => h.title.trim() || h.text.trim()).map((h) => ({ title: h.title.trim(), text: h.text.trim() })),
        faqs: form.value.faqs.filter((f) => f.q.trim() && f.a.trim()).map((f) => ({ q: f.q.trim(), a: f.a.trim() })),
    });
    saving.value = false;
    if (ok) base.value = JSON.stringify(form.value);
}

function move<T>(list: T[], i: number, dir: -1 | 1) {
    const j = i + dir;
    if (j < 0 || j >= list.length) return;
    [list[i], list[j]] = [list[j]!, list[i]!];
}
</script>

<template>
    <WebsiteSection
        :title="t('website.highlights.title')"
        :sub="form.highlights.length || form.faqs.length ? t('website.highlights.subN', { a: form.highlights.length, b: form.faqs.length }) : t('website.highlights.sub')"
        icon="M12 3.5l2.6 5.4 5.9.8-4.3 4.1 1 5.8L12 16.9 6.8 19.6l1-5.8L3.5 9.7l5.9-.8z"
        :open="props.open"
        :done="form.highlights.length > 0 && form.faqs.length > 0"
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
                <button type="button" class="btn bg ib lg" :disabled="i === 0" :aria-label="t('website.products.up')" @click="move(form.highlights, i, -1)"><svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 15l6-6 6 6" /></svg></button>
                <button type="button" class="btn bg ib lg" :aria-label="t('website.edit.remove')" @click="form.highlights.splice(i, 1)"><svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" /></svg></button>
            </div>
        </div>
        <button v-if="form.highlights.length < 6" type="button" class="btn soft xl add" @click="form.highlights.push({ title: '', text: '' })">+ {{ t('website.highlights.addHighlight') }}</button>

        <hr class="o-divider" />
        <div>
            <b class="o-h3">{{ t('website.highlights.faqs') }}</b>
            <p class="o-small">{{ t('website.highlights.faqsHint') }}</p>
        </div>
        <div v-for="(f, i) in form.faqs" :key="'f' + i" class="it">
            <div class="it__fields">
                <input v-model="f.q" class="o-input" maxlength="160" :placeholder="t('website.highlights.qPh')" :aria-label="t('website.highlights.q')" />
                <textarea v-model="f.a" class="o-input" rows="2" maxlength="400" :placeholder="t('website.highlights.aPh')" :aria-label="t('website.highlights.a')"></textarea>
            </div>
            <div class="it__acts">
                <button type="button" class="btn bg ib lg" :disabled="i === 0" :aria-label="t('website.products.up')" @click="move(form.faqs, i, -1)"><svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 15l6-6 6 6" /></svg></button>
                <button type="button" class="btn bg ib lg" :aria-label="t('website.edit.remove')" @click="form.faqs.splice(i, 1)"><svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" /></svg></button>
            </div>
        </div>
        <button v-if="form.faqs.length < 10" type="button" class="btn soft xl add" @click="form.faqs.push({ q: '', a: '' })">+ {{ t('website.highlights.addFaq') }}</button>
    </WebsiteSection>
</template>

<style scoped>
.it { display: flex; gap: 8px; padding: 10px; border: 1px solid var(--line); border-radius: 12px; }
.it__fields { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 8px; }
.it__acts { display: flex; flex-direction: column; gap: 4px; }
.it__acts .btn { width: 44px; height: 44px; }
.it__acts .btn:disabled { opacity: .3; }
textarea.o-input { min-height: 72px; }
.add { align-self: flex-start; }
@media (max-width: 899px) {
    .add { width: 100%; }
}
</style>
