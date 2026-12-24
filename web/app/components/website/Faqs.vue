<script setup lang="ts">
// Editor step "Questions and answers": the FAQs of the website. Ready questions for this kind of business can be added with a
// tap; timings and address are answered from the shop's details unless the owner turns that off.
const props = defineProps<{ settings: any; preview: any; group: string | null; open: boolean; draft: boolean; save: (site: Record<string, any>) => Promise<boolean> }>();
const emit = defineEmits<{ toggle: [] }>();
const { t } = useI18n();
const MAX = 12;

const { form, dirty, saving, save } = useSiteForm(
    () => props.settings,
    () => ({ basics: props.settings?.faq_basics ?? true, faqs: ((props.settings?.faqs ?? []) as any[]).map((f) => ({ q: f.q ?? '', a: f.a ?? '' })) }),
    (f) => props.save({ faq_basics: f.basics, faqs: f.faqs.filter((x) => x.q.trim() && x.a.trim()).map((x) => ({ q: x.q.trim(), a: x.a.trim() })) }),
);
const ideas = computed(() => faqIdeas(props.group, props.preview?.locale ?? 'en', form.value.faqs.map((f) => f.q)).slice(0, 8));
const unanswered = computed(() => form.value.faqs.filter((f) => f.q.trim() && !f.a.trim()).length);

const list = ref<HTMLElement | null>(null);
async function add(q = '') {
    form.value.faqs.push({ q, a: '' });
    await nextTick();
    const row = list.value?.lastElementChild;
    (row?.querySelector(q ? 'textarea' : 'input') as HTMLElement | null)?.focus();
}
</script>

<template>
    <WebsiteSection
        :title="t('website.faqs.title')"
        :sub="form.faqs.length ? t('website.faqs.subN', { n: form.faqs.length }, form.faqs.length) : t('website.faqs.sub')"
        icon="M12 21a9 9 0 1 0-8-4.9L3 21l4.900-1A9 9 0 0 0 12 21zM9.500 9.500a2.500 2.500 0 1 1 3.500 2.300c-.7.300-1 .800-1 1.700M12 16.500h.01"
        :open="props.open"
        :done="form.faqs.some((f) => f.a.trim())"
        :dirty="dirty"
        :saving="saving"
        @toggle="emit('toggle')"
        @save="save"
    >
        <p v-if="props.draft" class="o-banner">{{ t('website.edit.aiDraft') }}</p>
        <p class="o-small">{{ t('website.faqs.hint') }}</p>
        <div v-if="form.faqs.length" ref="list" class="fq">
            <div v-for="(f, i) in form.faqs" :key="i" class="fq__row">
                <div class="fq__fields">
                    <input v-model="f.q" class="o-input" maxlength="160" :placeholder="t('website.faqs.qPh')" :aria-label="t('website.faqs.q')" />
                    <textarea v-model="f.a" class="o-input" rows="2" maxlength="600" :placeholder="t('website.faqs.aPh')" :aria-label="t('website.faqs.a')"></textarea>
                </div>
                <div class="fq__acts">
                    <button type="button" class="btn bg ib lg" :disabled="i === 0" :aria-label="t('website.products.up')" @click="moveRow(form.faqs, i, -1)"><svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 15l6-6 6 6" /></svg></button>
                    <button type="button" class="btn bg ib lg" :disabled="i === form.faqs.length - 1" :aria-label="t('website.products.down')" @click="moveRow(form.faqs, i, 1)"><svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9l6 6 6-6" /></svg></button>
                    <button type="button" class="btn bg ib lg" :aria-label="t('website.edit.remove')" @click="form.faqs.splice(i, 1)"><svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" /></svg></button>
                </div>
            </div>
        </div>
        <p v-if="unanswered" class="o-banner amber">{{ t('website.faqs.unanswered', { n: unanswered }, unanswered) }}</p>
        <template v-if="form.faqs.length < MAX">
            <button type="button" class="btn soft xl fq__add" @click="add()">+ {{ t('website.faqs.add') }}</button>
            <div v-if="ideas.length" class="fq__ideas">
                <b class="o-h3">{{ t('website.faqs.ideas') }}</b>
                <p class="o-small">{{ t('website.faqs.ideasHint') }}</p>
                <div><button v-for="q in ideas" :key="q" type="button" @click="add(q)">{{ q }}</button></div>
            </div>
        </template>
        <WebsiteToggle v-model="form.basics" :label="t('website.faqs.basics')" :hint="t('website.faqs.basicsHint')" />
    </WebsiteSection>
</template>

<style scoped>
.fq { display: grid; gap: 10px; }
.fq__row { display: flex; gap: 8px; padding: 10px; border: 1px solid var(--line); border-radius: 12px; }
.fq__fields { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 8px; }
.fq__acts { display: flex; flex-direction: column; gap: 2px; }
.fq__acts .btn { width: 44px; height: 38px; }
.fq__acts .btn:disabled { opacity: .3; }
textarea.o-input { min-height: 76px; }
.fq__add { align-self: flex-start; }
.fq__ideas { display: grid; gap: 6px; padding: 16px; border-radius: 14px; background: #f6f8fb; }
.fq__ideas > div { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 6px; }
.fq__ideas button { min-height: 42px; padding: 9px 15px; border: 1px solid #cbd5e1; border-radius: 10px; background: #fff; color: inherit; font: 500 14.5px/1.35 inherit; font-family: inherit; text-align: left; cursor: pointer; }
.fq__ideas button::before { content: '+ '; color: #64748b; }
.fq__ideas button:hover { border-color: #64748b; }
@container step (max-width: 560px) {
    .fq__add { width: 100%; }
}
</style>
