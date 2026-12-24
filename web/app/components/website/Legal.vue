<script setup lang="ts">
// Editor step "Licences and legal details": what the law asks this kind of business to show (App\Services\SiteRules), and a
// registered company's details. Shown in the website's footer, and RERA numbers in their own section with a QR code.
const props = defineProps<{ settings: any; open: boolean; save: (site: Record<string, any>) => Promise<boolean> }>();
const emit = defineEmits<{ toggle: [] }>();
const { t } = useI18n();
const rules = computed(() => props.settings?.rules ?? {});
const MAHARERA = 'https://maharera.maharashtra.gov.in/';

const text = (o: any, keys: string[]) => Object.fromEntries(keys.map((k) => [k, o?.[k] ?? ''])) as Record<string, string>;
const initial = () => {
    const l = props.settings?.legal ?? {};
    return {
        fssai: l.fssai ?? '',
        rera: ((l.rera ?? []) as any[]).map((r) => ({ name: r.name ?? '', number: r.number ?? '', url: r.url ?? '' })),
        rera_site: l.rera_site ?? MAHARERA,
        finance: text(l.finance, ['sebi', 'irdai', 'amfi']),
        grievance: text(l.grievance, ['name', 'phone', 'email']),
        company: text(l.company, ['name', 'cin', 'office', 'email', 'phone']),
        isCompany: Object.values(l.company ?? {}).some(Boolean),
    };
};
const { form, dirty, saving, save } = useSiteForm(
    () => props.settings,
    initial,
    ({ isCompany, ...f }) => {
        const legal = {
            ...f,
            fssai: f.fssai.replace(/\s/g, ''),
            rera: f.rera.filter((r) => r.number.trim()).map((r) => ({ ...r, url: r.url.trim() || null })),
            rera_site: rules.value.rera ? f.rera_site.trim() || null : null,
            company: isCompany ? { ...f.company, cin: f.company.cin!.replace(/\s/g, '').toUpperCase() } : {},
        };
        return props.save({ legal });
    },
);
const badFssai = computed(() => !!form.value.fssai.trim() && !/^[12]\d{13}$/.test(form.value.fssai.replace(/\s/g, '')));
const badCin = computed(() => form.value.isCompany && !!form.value.company.cin!.trim() && !/^([LU]\d{5}[A-Z]{2}\d{4}[A-Z]{3}\d{6}|[A-Z]{3}-?\d{4})$/.test(form.value.company.cin!.replace(/\s/g, '').toUpperCase()));
const done = computed(() => !(rules.value.missing ?? []).some((k: string) => k === 'fssai' || k === 'rera'));
</script>

<template>
    <WebsiteSection
        :title="t('website.legal.title')"
        :sub="t(rules.fssai ? 'website.legal.subFssai' : rules.rera ? 'website.legal.subRera' : rules.finance ? 'website.legal.subFinance' : 'website.legal.sub')"
        icon="M12 3l7 3v6c0 4.500-3 7.700-7 9-4-1.300-7-4.500-7-9V6zM9 12l2.200 2.200L15.500 10"
        :open="props.open"
        :done="done && !!(form.fssai || form.rera.length || form.isCompany || form.finance.sebi || form.finance.irdai || form.finance.amfi)"
        :dirty="dirty"
        :saving="saving"
        :blocked="badFssai || badCin"
        @toggle="emit('toggle')"
        @save="save"
    >
        <label v-if="rules.fssai" class="o-field">
            <span>{{ t('website.legal.fssai') }}</span>
            <input v-model="form.fssai" class="o-input" inputmode="numeric" maxlength="20" placeholder="11526001000123" :aria-invalid="badFssai" />
            <span class="o-small" :class="{ bad: badFssai }">{{ t(badFssai ? 'website.legal.fssaiBad' : 'website.legal.fssaiHint') }}</span>
        </label>

        <template v-if="rules.rera">
            <div>
                <b class="o-h3">{{ t('website.legal.rera') }}</b>
                <p class="o-small">{{ t('website.legal.reraHint') }}</p>
            </div>
            <div v-for="(r, i) in form.rera" :key="i" class="lw">
                <div>
                    <input v-model="r.name" class="o-input" maxlength="80" :placeholder="t('website.legal.reraNamePh')" :aria-label="t('website.legal.reraName')" />
                    <input v-model="r.number" class="o-input" maxlength="40" placeholder="P52100012345" :aria-label="t('website.legal.reraNumber')" />
                    <input v-model="r.url" class="o-input" type="url" maxlength="300" :placeholder="t('website.legal.reraUrlPh')" :aria-label="t('website.legal.reraUrl')" />
                </div>
                <button type="button" class="btn bg ib lg" :aria-label="t('website.edit.remove')" @click="form.rera.splice(i, 1)"><svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" /></svg></button>
            </div>
            <button v-if="form.rera.length < 20" type="button" class="btn soft xl add" @click="form.rera.push({ name: '', number: '', url: '' })">+ {{ t('website.legal.addRera') }}</button>
            <label class="o-field">
                <span>{{ t('website.legal.reraSite') }}</span>
                <input v-model="form.rera_site" class="o-input" type="url" maxlength="200" />
            </label>
        </template>

        <template v-if="rules.finance">
            <p class="o-banner">{{ t('website.legal.financeHint') }}</p>
            <div class="lw__grid">
                <label class="o-field"><span>{{ t('website.legal.sebi') }}</span><input v-model="form.finance.sebi" class="o-input" maxlength="40" placeholder="INA000000000" /></label>
                <label class="o-field"><span>{{ t('website.legal.irdai') }}</span><input v-model="form.finance.irdai" class="o-input" maxlength="40" /></label>
                <label class="o-field"><span>{{ t('website.legal.amfi') }}</span><input v-model="form.finance.amfi" class="o-input" maxlength="20" placeholder="ARN-000000" /></label>
            </div>
        </template>

        <WebsiteToggle v-model="form.isCompany" :label="t('website.legal.isCompany')" :hint="t('website.legal.isCompanyHint')" />
        <div v-if="form.isCompany" class="lw__grid">
            <label class="o-field"><span>{{ t('website.legal.companyName') }}</span><input v-model="form.company.name" class="o-input" maxlength="120" placeholder="ABC Foods Private Limited" /></label>
            <label class="o-field">
                <span>{{ t('website.legal.cin') }}</span>
                <input v-model="form.company.cin" class="o-input" maxlength="26" placeholder="U12345MH2020PTC123456" :aria-invalid="badCin" />
                <span v-if="badCin" class="o-small bad">{{ t('website.legal.cinBad') }}</span>
            </label>
            <label class="o-field wide"><span>{{ t('website.legal.office') }}</span><input v-model="form.company.office" class="o-input" maxlength="300" /></label>
            <label class="o-field"><span>{{ t('website.legal.email') }}</span><input v-model="form.company.email" class="o-input" type="email" maxlength="120" /></label>
            <label class="o-field"><span>{{ t('website.legal.phone') }}</span><input v-model="form.company.phone" class="o-input" type="tel" maxlength="20" /></label>
        </div>
        <template v-if="form.isCompany || rules.finance">
            <div>
                <b class="o-h3">{{ t('website.legal.grievance') }}</b>
                <p class="o-small">{{ t('website.legal.grievanceHint') }}</p>
            </div>
            <div class="lw__grid">
                <label class="o-field"><span>{{ t('website.legal.person') }}</span><input v-model="form.grievance.name" class="o-input" maxlength="80" /></label>
                <label class="o-field"><span>{{ t('website.legal.phone') }}</span><input v-model="form.grievance.phone" class="o-input" type="tel" maxlength="20" /></label>
                <label class="o-field"><span>{{ t('website.legal.email') }}</span><input v-model="form.grievance.email" class="o-input" type="email" maxlength="120" /></label>
            </div>
        </template>
    </WebsiteSection>
</template>

<style scoped>
.lw { display: flex; align-items: flex-start; gap: 8px; padding: 10px; border: 1px solid var(--line); border-radius: 12px; }
.lw > div { flex: 1; min-width: 0; display: grid; gap: 8px; }
.lw > .btn { width: 44px; height: 44px; }
.lw__grid { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
.lw__grid .wide { grid-column: 1 / -1; }
.bad { color: #b91c1c; }
.add { align-self: flex-start; }
@container step (max-width: 560px) {
    .lw__grid { grid-template-columns: 1fr; }
    .add { width: 100%; }
}
</style>
