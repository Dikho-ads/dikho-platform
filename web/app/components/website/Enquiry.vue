<script setup lang="ts">
// Editor step "Enquiry form & what to show": the "ask us" form on/off and its hint, prices on/off,
// reviews on/off. Saves show_enquiry, enquiry_prompt, show_prices, show_reviews with PATCH site.
const props = defineProps<{ settings: any; open: boolean; save: (site: Record<string, any>) => Promise<boolean> }>();
const emit = defineEmits<{ toggle: [] }>();
const { t } = useI18n();

const initial = () => ({
    show_enquiry: props.settings?.show_enquiry ?? true,
    enquiry_prompt: props.settings?.enquiry_prompt ?? '',
    show_prices: props.settings?.show_prices ?? true,
    show_reviews: props.settings?.show_reviews ?? true,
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
    const f = form.value;
    saving.value = true;
    const ok = await props.save({ show_enquiry: f.show_enquiry, enquiry_prompt: f.enquiry_prompt.trim() || null, show_prices: f.show_prices, show_reviews: f.show_reviews });
    saving.value = false;
    if (ok) base.value = JSON.stringify(form.value);
}
</script>

<template>
    <WebsiteSection
        :title="t('website.enquiry.title')"
        :sub="form.show_enquiry ? t('website.enquiry.subOn') : t('website.enquiry.subOff')"
        icon="M4 5h16v11H8l-4 4zM8 9h8M8 12h5"
        :open="props.open"
        :done="form.show_enquiry"
        :dirty="dirty"
        :saving="saving"
        @toggle="emit('toggle')"
        @save="save"
    >
        <WebsiteToggle v-model="form.show_enquiry" :label="t('website.enquiry.show')" :hint="t('website.enquiry.showHint')" />
        <label v-if="form.show_enquiry" class="o-field">
            <span>{{ t('website.enquiry.prompt') }}</span>
            <input v-model="form.enquiry_prompt" class="o-input" maxlength="100" :placeholder="t('website.enquiry.promptPh')" />
            <span class="o-small hint">{{ t('website.enquiry.promptHint') }}</span>
        </label>
        <WebsiteToggle v-model="form.show_prices" :label="t('website.enquiry.prices')" :hint="t('website.enquiry.pricesHint')" />
        <p v-if="props.settings?.rules?.reviews === false" class="o-banner amber">{{ t('website.enquiry.reviewsNotAllowed') }}</p>
        <WebsiteToggle v-else v-model="form.show_reviews" :label="t('website.enquiry.reviews')" :hint="t('website.enquiry.reviewsHint')" />
    </WebsiteSection>
</template>
