<script setup lang="ts">
// The details the law asks a business to show (App\Services\SiteRules): the food licence, the company's details, finance
// registrations with their standard warnings, the grievance contact. RERA projects have their own section (SiteRera).
// The official FSSAI logo shows when its file is added as app/assets/legal/fssai.svg (or .png): it may not be redrawn.
const { s, t } = useSitePage();
const logos = import.meta.glob('~/assets/legal/fssai.{svg,png,webp}', { eager: true, import: 'default', query: '?url' }) as Record<string, string>;
const fssaiLogo = Object.values(logos)[0];

const lines = computed(() => {
    const { fssai, finance, company, grievance, rera } = s.value.legal;
    const out: { label: string; value: string }[] = [];
    if (fssai) out.push({ label: t(fssai.startsWith('2') ? 'fssaiReg' : 'fssaiLic'), value: fssai });
    for (const r of rera.slice(0, 1)) out.push({ label: t('reraNo'), value: r.number });
    if (finance?.sebi) out.push({ label: t('sebiNo'), value: finance.sebi });
    if (finance?.irdai) out.push({ label: t('irdaiNo'), value: finance.irdai });
    if (finance?.amfi) out.push({ label: t('amfiNo'), value: finance.amfi });
    if (company?.name) out.push({ label: t('company'), value: company.name });
    if (company?.cin) out.push({ label: company.cin.length > 9 ? 'CIN' : 'LLPIN', value: company.cin });
    if (company?.office) out.push({ label: t('office'), value: company.office });
    if (company?.phone || company?.email) out.push({ label: t('companyContact'), value: [company.phone, company.email].filter(Boolean).join(', ') });
    if (grievance) out.push({ label: t('grievance'), value: [grievance.name, grievance.phone, grievance.email].filter(Boolean).join(', ') });
    return out;
});
/** The standard warnings, in the exact words the regulators give; shown in English on every site. */
const notes = computed(() => {
    const f = s.value.legal.finance;
    const out: string[] = [];
    if (f?.sebi) out.push('Investment in securities market are subject to market risks. Read all relevant documents carefully before investing. Registration granted by SEBI and certification from NISM in no way guarantee performance of the intermediary or provide any assurance of returns to investors.');
    if (f?.amfi) out.push('Mutual fund investments are subject to market risks, read all scheme related documents carefully.');
    if (f?.irdai) out.push('Insurance is the subject matter of solicitation.');
    if (s.value.type.key === 'lawyer') out.push(t('barNote'));
    return out;
});
</script>

<template>
    <div v-if="lines.length || notes.length" class="sxl">
        <dl v-if="lines.length">
            <div v-for="x in lines" :key="x.label" :class="{ wide: x.value.length > 44 }">
                <dt>{{ x.label }}</dt>
                <dd><img v-if="fssaiLogo && x.value === s.legal.fssai" :src="fssaiLogo" alt="FSSAI" height="26" />{{ x.value }}</dd>
            </div>
        </dl>
        <p v-for="n in notes" :key="n">{{ n }}</p>
    </div>
</template>

<style>
.sxl {
    display: grid;
    gap: 16px;
    padding-block: 26px;
    border-top: 1px solid var(--dark-line);
    font-size: 14px;
    line-height: 1.5;
    color: var(--dark-text);
}
.sxl dl {
    display: flex;
    flex-wrap: wrap;
    gap: 14px 44px;
}
.sxl .wide {
    flex: 1 1 340px;
}
.sxl dt {
    color: var(--dark-muted);
}
.sxl dd {
    display: flex;
    align-items: center;
    gap: 10px;
    font-weight: 500;
    color: #fff;
    overflow-wrap: anywhere;
}
.sxl dd img {
    height: 26px;
    width: auto;
    border-radius: 3px;
    background: #fff;
}
.sxl p {
    max-width: 110ch;
}
</style>
