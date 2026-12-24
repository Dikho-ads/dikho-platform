<script setup lang="ts">
// Editor step "Offer banner": one offer shown at the top of the website, with an optional last date.
// Saves as PATCH site {offer: {title, detail, ends_on} | null}.
const props = defineProps<{ settings: any; preview: any; open: boolean; published?: boolean; origin?: string; save: (site: Record<string, any>) => Promise<boolean> }>();
const emit = defineEmits<{ toggle: [] }>();
const { t } = useI18n();

const initial = () => {
    const o = props.settings?.offer ?? null;
    return { on: !!o?.title, title: o?.title ?? '', detail: o?.detail ?? '', ends_on: o?.ends_on ?? '' };
};
const form = ref(initial());
const base = ref(JSON.stringify(form.value));
const dirty = computed(() => JSON.stringify(form.value) !== base.value);
watch(
    () => [props.settings, props.preview],
    () => {
        if (dirty.value) return;
        form.value = initial();
        base.value = JSON.stringify(form.value);
    },
);
const today = new Date().toISOString().slice(0, 10);
const expired = computed(() => !!form.value.ends_on && form.value.ends_on < today);

// Doctors, clinics and advocates may not promote with offers (App\Services\SiteRules).
const notAllowed = computed(() => props.settings?.rules?.offers === false);

// The saved offer's own page (/business/<slug>/offer/main): a link to share on WhatsApp and Status.
const toast = useToast();
const page = computed(() => {
    const o = (props.preview?.offers ?? []).find((x: any) => x.key === 'main');
    return o?.url && props.origin ? new URL(o.url, props.origin).toString() : null;
});
const shareLink = computed(() => (page.value ? `https://wa.me/?text=${encodeURIComponent(`${form.value.title}\n${page.value}`)}` : null));
async function copyPage() {
    if (!page.value) return;
    if (await copyText(page.value)) toast.ok(t('website.status.copied'));
    else toast.info(page.value);
}

const saving = ref(false);
async function save() {
    const f = form.value;
    saving.value = true;
    const ok = await props.save({ offer: f.on && f.title.trim() ? { title: f.title.trim(), detail: f.detail.trim() || null, ends_on: f.ends_on || null } : null });
    saving.value = false;
    if (ok) base.value = JSON.stringify(form.value);
}
</script>

<template>
    <WebsiteSection
        :title="t('website.offer.title')"
        :sub="form.on && form.title ? form.title : t('website.offer.sub')"
        icon="M3 10v4a1 1 0 0 0 1 1h3l6 4V5L7 9H4a1 1 0 0 0-1 1zM17 8.5a5 5 0 0 1 0 7"
        :open="props.open"
        :no-save="notAllowed"
        :done="!notAllowed && form.on && !!form.title && !expired"
        :dirty="dirty"
        :saving="saving"
        @toggle="emit('toggle')"
        @save="save"
    >
        <p v-if="notAllowed" class="o-banner amber">{{ t('website.offer.notAllowed') }}</p>
        <WebsiteToggle v-else v-model="form.on" :label="t('website.offer.show')" :hint="t('website.offer.showHint')" />
        <template v-if="form.on && !notAllowed">
            <label class="o-field">
                <span>{{ t('website.offer.headline') }}</span>
                <input v-model="form.title" class="o-input" maxlength="80" :placeholder="t('website.offer.headlinePh')" />
            </label>
            <label class="o-field">
                <span>{{ t('website.offer.detail') }}</span>
                <input v-model="form.detail" class="o-input" maxlength="160" :placeholder="t('website.offer.detailPh')" />
            </label>
            <label class="o-field">
                <span>{{ t('website.offer.ends') }}</span>
                <input v-model="form.ends_on" type="date" class="o-input" :min="today" />
                <span class="o-small hint">{{ t('website.offer.endsHint') }}</span>
            </label>
            <p v-if="expired" class="o-banner amber">{{ t('website.offer.expired') }}</p>
            <div v-if="page && !dirty" class="of-share">
                <b class="o-h3">{{ t('website.offer.pageTitle') }}</b>
                <span class="o-small">{{ props.published ? t('website.offer.pageHint') : t('website.offer.pageDraft') }}</span>
                <a class="of-share__link" :href="page" target="_blank" rel="noopener">{{ page.replace(/^https?:\/\//, '') }}</a>
                <div class="of-share__acts">
                    <a v-if="props.published" class="btn bs xl" :href="shareLink!" target="_blank" rel="noopener">{{ t('website.status.shareWa') }}</a>
                    <button type="button" class="btn soft xl" @click="copyPage">{{ t('website.status.copy') }}</button>
                </div>
            </div>
        </template>
    </WebsiteSection>
</template>

<style scoped>
.of-share { display: flex; flex-direction: column; gap: 6px; padding: 14px; border-radius: 14px; background: var(--soft, #f4f4f5); }
.of-share__link { font-weight: 600; color: var(--o-green); word-break: break-all; }
.of-share__acts { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 4px; }
</style>
