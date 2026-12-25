<script setup lang="ts">
// Editor step "Licences and legal details": what the law asks this kind of business to show (App\Services\SiteRules), and a
// registered company's details, and any other registration or certificate with its logo (utils/certificates). Shown in the
// website's footer, and RERA numbers in their own section with a QR code.
import { certificateOf, certificatesFor, cleanNumber, numberLooksWrong, officialLogo } from '~/utils/certificates';

type Logo = { id: number; url: string } | null;
type Row = { kind: string; name: string; number: string; url: string; logo: Logo };
const props = defineProps<{ settings: any; type: string | null; group: string | null; open: boolean; save: (site: Record<string, any>) => Promise<boolean> }>();
const emit = defineEmits<{ toggle: [] }>();
const { t, locale } = useI18n();
const rules = computed(() => props.settings?.rules ?? {});
const MAHARERA = 'https://maharera.maharashtra.gov.in/';

const text = (o: any, keys: string[]) => Object.fromEntries(keys.map((k) => [k, o?.[k] ?? ''])) as Record<string, string>;
const initial = () => {
    const l = props.settings?.legal ?? {};
    return {
        fssai: l.fssai ?? '',
        fssaiLogo: (l.fssai_logo_id ? { id: l.fssai_logo_id, url: l.fssai_logo } : null) as Logo,
        certificates: ((l.certificates ?? []) as any[]).map((c): Row => ({ kind: c.kind, name: c.name ?? '', number: c.number ?? '', url: c.url ?? '', logo: c.logo_id ? { id: c.logo_id, url: c.logo } : null })),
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
    ({ isCompany, fssaiLogo, ...f }) => {
        const legal = {
            ...f,
            fssai: f.fssai.replace(/\s/g, ''),
            fssai_logo_id: f.fssai.trim() ? (fssaiLogo?.id ?? null) : null,
            certificates: f.certificates.filter(says).map((c) => ({ kind: c.kind, name: c.name.trim() || null, number: cleanNumber(c.kind, c.number) || null, url: c.url.trim() || null, logo_id: c.logo?.id ?? null })),
            rera: f.rera.filter((r) => r.number.trim()).map((r) => ({ ...r, url: r.url.trim() || null })),
            rera_site: rules.value.rera ? f.rera_site.trim() || null : null,
            company: isCompany ? { ...f.company, cin: f.company.cin!.replace(/\s/g, '').toUpperCase() } : {},
        };
        return props.save({ legal });
    },
);
/** A certificate with nothing written in it is not saved. */
function says(c: Row) {
    return c.kind === 'other' ? !!c.name.trim() : !!(c.number.trim() || c.url.trim() || c.logo);
}

// ---- adding one: the usual ones for this trade first
const adding = ref(false);
const all = ref(false);
const withFssai = ref(false);
const showFssai = computed(() => rules.value.fssai || withFssai.value || !!form.value.fssai);
const nameOf = (kind: string) => certificateOf(kind)?.label[locale.value as 'en' | 'hi' | 'mr'] ?? t('website.legal.otherCert');
const choices = computed(() => {
    const taken = new Set(form.value.certificates.map((c) => c.kind));
    const own = (key: string, words: string, here: boolean) => (here ? [] : [{ key, label: t(words) }]);
    const [udyam, gst, ...rest] = certificatesFor(props.type, props.group).map((c) => ({ key: c.key, label: nameOf(c.key) }));
    return [udyam!, ...own('fssai', 'website.legal.fssaiCert', showFssai.value), gst!, ...own('cin', 'website.legal.cinCert', form.value.isCompany), ...rest].filter((c) => c.key === 'iso' || !taken.has(c.key));
});
const shown = computed(() => (all.value ? choices.value : choices.value.slice(0, 8)));
async function add(kind: string) {
    adding.value = false;
    if (kind === 'fssai') withFssai.value = true;
    else if (kind === 'cin') form.value.isCompany = true;
    else form.value.certificates.push({ kind, name: '', number: '', url: '', logo: null });
    await nextTick();
    const at = kind === 'fssai' ? '[data-at="fssai"]' : kind === 'cin' ? '[data-at="cin"]' : `[data-at="c${form.value.certificates.length - 1}"]`;
    document.querySelector<HTMLElement>(`.ws ${at}`)?.focus();
}
function removeFssai() {
    form.value.fssai = '';
    form.value.fssaiLogo = null;
    withFssai.value = false;
}
const badNumber = (c: Row) => numberLooksWrong(c.kind, c.number) || (!c.number.trim() && !!certificateOf(c.kind)?.pattern && says(c));
const badCerts = computed(() => form.value.certificates.some(badNumber));
const badFssai = computed(() => !!form.value.fssai.trim() && !/^[12]\d{13}$/.test(form.value.fssai.replace(/\s/g, '')));
const badCin = computed(() => form.value.isCompany && !!form.value.company.cin!.trim() && !/^([LU]\d{5}[A-Z]{2}\d{4}[A-Z]{3}\d{6}|[A-Z]{3}-?\d{4})$/.test(form.value.company.cin!.replace(/\s/g, '').toUpperCase()));
const done = computed(() => !(rules.value.missing ?? []).some((k: string) => k === 'fssai' || k === 'rera'));
</script>

<template>
    <WebsiteSection
        :title="t('website.legal.title')"
        :sub="t(rules.rera ? 'website.legal.subRera' : rules.finance ? 'website.legal.subFinance' : 'website.legal.sub')"
        icon="M12 3l7 3v6c0 4.500-3 7.700-7 9-4-1.300-7-4.500-7-9V6zM9 12l2.200 2.200L15.500 10"
        :open="props.open"
        :done="done && !!(form.fssai || form.certificates.some(says) || form.rera.length || form.isCompany || form.finance.sebi || form.finance.irdai || form.finance.amfi)"
        :dirty="dirty"
        :saving="saving"
        :blocked="badFssai || badCin || badCerts"
        @toggle="emit('toggle')"
        @save="save"
    >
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

        <div class="cf">
            <div>
                <b class="o-h3">{{ t('website.legal.certs') }}</b>
                <p class="o-small">{{ t('website.legal.certsHint') }}</p>
            </div>
            <div v-if="showFssai" class="cf__row">
                <WebsiteLogoTile v-model="form.fssaiLogo" :fallback="officialLogo('fssai')" :label="t('website.legal.fssaiCert')" />
                <label class="cf__main">
                    <b>{{ t('website.legal.fssai') }}</b>
                    <input v-model="form.fssai" class="o-input" data-at="fssai" inputmode="numeric" maxlength="20" placeholder="11526001000123" :aria-invalid="badFssai" />
                    <span class="o-small" :class="{ bad: badFssai }">{{ t(badFssai ? 'website.legal.fssaiBad' : 'website.legal.fssaiHint') }}</span>
                </label>
                <button v-if="!rules.fssai" type="button" class="btn bg ib lg" :aria-label="t('website.edit.remove')" @click="removeFssai"><svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" /></svg></button>
            </div>
            <div v-for="(c, i) in form.certificates" :key="i" class="cf__row">
                <WebsiteLogoTile v-model="c.logo" :fallback="officialLogo(c.kind)" :label="c.kind === 'other' ? c.name || t('website.legal.otherCert') : nameOf(c.kind)" />
                <div class="cf__main">
                    <b>{{ nameOf(c.kind) }}</b>
                    <input v-if="c.kind === 'other'" v-model="c.name" class="o-input" :data-at="`c${i}`" maxlength="80" :placeholder="t('website.legal.certNamePh')" :aria-label="t('website.legal.certName')" />
                    <input v-model="c.number" class="o-input" :data-at="c.kind === 'other' ? undefined : `c${i}`" maxlength="60" :placeholder="certificateOf(c.kind)?.example ?? t('website.legal.certNumber')" :aria-label="`${c.kind === 'other' ? c.name : nameOf(c.kind)}: ${t('website.legal.certNumber')}`" :aria-invalid="badNumber(c)" />
                    <span v-if="badNumber(c)" class="o-small bad">{{ t('website.legal.certBad', { example: certificateOf(c.kind)?.example ?? '' }) }}</span>
                    <input v-model="c.url" class="o-input" type="url" maxlength="300" :placeholder="t('website.legal.certUrlPh')" :aria-label="t('website.legal.certUrlPh')" />
                </div>
                <button type="button" class="btn bg ib lg" :aria-label="t('website.edit.remove')" @click="form.certificates.splice(i, 1)"><svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" /></svg></button>
            </div>
            <button v-if="!adding && form.certificates.length < 12" type="button" class="btn soft xl add" @click="(adding = true), (all = false)">+ {{ t('website.legal.addCert') }}</button>
            <div v-if="adding" class="cf__add">
                <b>{{ t('website.legal.whichCert') }}</b>
                <div class="cf__kinds">
                    <button v-for="c in shown" :key="c.key" type="button" @click="add(c.key)">{{ c.label }}</button>
                    <button type="button" class="own" @click="add('other')">+ {{ t('website.legal.otherCert') }}</button>
                </div>
                <div class="cf__end">
                    <button v-if="!all && choices.length > shown.length" type="button" class="btn bg lg" @click="all = true">{{ t('website.legal.moreCerts', { n: choices.length - shown.length }) }}</button>
                    <button type="button" class="btn bg lg" @click="adding = false">{{ t('website.legal.cancel') }}</button>
                </div>
            </div>
        </div>

        <WebsiteToggle v-model="form.isCompany" :label="t('website.legal.isCompany')" :hint="t('website.legal.isCompanyHint')" />
        <div v-if="form.isCompany" class="lw__grid">
            <label class="o-field"><span>{{ t('website.legal.companyName') }}</span><input v-model="form.company.name" class="o-input" maxlength="120" placeholder="ABC Foods Private Limited" /></label>
            <label class="o-field">
                <span>{{ t('website.legal.cin') }}</span>
                <input v-model="form.company.cin" class="o-input" data-at="cin" maxlength="26" placeholder="U12345MH2020PTC123456" :aria-invalid="badCin" />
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
.cf { display: grid; gap: 12px; }
.cf__row { display: flex; align-items: flex-start; gap: 12px; padding: 12px; border: 1px solid var(--line); border-radius: 14px; }
.cf__row > .btn { width: 44px; height: 44px; margin: -4px -4px 0 -6px; }
.cf__main { flex: 1; min-width: 0; display: grid; gap: 8px; }
.cf__main > b { font: 600 15px/1.35 var(--f); color: var(--ink); }
.cf__add { display: grid; gap: 12px; padding: 14px; border-radius: 14px; background: var(--sunk); }
.cf__add > b { font: 600 15px/1.35 var(--f); color: var(--ink); }
.cf__kinds { display: flex; flex-wrap: wrap; gap: 8px; }
.cf__kinds button { min-height: 44px; padding: 8px 14px; border: 1px solid var(--line-2); border-radius: 12px; background: #fff; font: 500 14px/1.3 var(--f); color: var(--ink); text-align: left; cursor: pointer; }
.cf__kinds button:hover { border-color: var(--ink); }
.cf__kinds .own { border-style: dashed; font-weight: 600; }
.cf__end { display: flex; flex-wrap: wrap; gap: 4px; margin-left: -10px; }
.bad { color: #b91c1c; }
.add { align-self: flex-start; }
@container step (max-width: 560px) {
    /* logo and name on one line, the boxes under them across the card */
    .cf__row { display: grid; grid-template-columns: 64px minmax(0, 1fr) 44px; gap: 10px 12px; }
    .cf__row > .btn { grid-area: 1 / 3; margin: -6px 0 0; }
    .cf__main { display: contents; }
    .cf__main > b { grid-area: 1 / 2; align-self: center; }
    .cf__main > :not(b) { grid-column: 1 / -1; }
    .lw__grid { grid-template-columns: 1fr; }
    .add { width: 100%; }
}
</style>
