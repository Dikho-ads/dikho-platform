<script setup lang="ts">
// The details the law asks a business to show (App\Services\SiteRules): the food licence, the company's details, finance
// registrations with their standard warnings, the grievance contact. RERA projects have their own section (SiteRera).
// Registrations and certificates come first, each with the logo the owner uploaded or the official file (utils/certificates).
import { certificateOf, officialLogo } from '~/utils/certificates';

const { s, t } = useSitePage();
const certificates = computed(() => {
    const { fssai, fssai_logo: fssaiLogo, certificates: own } = s.value.legal;
    const out: { label: string; value: string | null; url: string | null; logo: string | null }[] = [];
    if (fssai) out.push({ label: t(fssai.startsWith('2') ? 'fssaiReg' : 'fssaiLic'), value: fssai, url: null, logo: fssaiLogo ?? officialLogo('fssai') });
    for (const c of own ?? []) {
        const label = c.kind === 'other' ? c.name : certificateOf(c.kind)?.label[s.value.locale];
        if (label) out.push({ label, value: c.number, url: c.url, logo: c.logo ?? officialLogo(c.kind) });
    }
    return out;
});

const lines = computed(() => {
    const { finance, company, grievance, rera } = s.value.legal;
    const out: { label: string; value: string }[] = [];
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
    <div v-if="certificates.length || lines.length || notes.length" class="sxl">
        <section v-if="certificates.length" :aria-label="t('certsTitle')">
            <h2 v-if="certificates.length > 1">{{ t('certsTitle') }}</h2>
            <ul class="sxl__certs">
                <li v-for="(c, i) in certificates" :key="i">
                    <img v-if="c.logo" :src="c.logo" :alt="c.label" loading="lazy" />
                    <svg v-else viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3l7 2.8v5.7c0 4.3-2.9 7.9-7 9.5-4.1-1.6-7-5.2-7-9.500V5.800zM9 11.800l2.2 2.2 4-4.2" /></svg>
                    <div>
                        <span v-if="c.value">{{ c.label }}</span>
                        <b><a v-if="c.url" :href="c.url" target="_blank" rel="noopener nofollow">{{ c.value ?? c.label }}</a><template v-else>{{ c.value ?? c.label }}</template></b>
                    </div>
                </li>
            </ul>
        </section>
        <dl v-if="lines.length">
            <div v-for="x in lines" :key="x.label" :class="{ wide: x.value.length > 44 }">
                <dt>{{ x.label }}</dt>
                <dd>{{ x.value }}</dd>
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
    font-weight: 500;
    color: #fff;
    overflow-wrap: anywhere;
}
.sxl__certs {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(min(100%, 264px), 1fr));
    gap: 16px 32px;
}
.sxl h2 + .sxl__certs {
    margin-top: 14px;
}
.sxl__certs li {
    display: flex;
    align-items: center;
    gap: 13px;
    min-width: 0;
}
.sxl__certs img,
.sxl__certs svg {
    flex: none;
    width: 46px;
    height: 46px;
    border-radius: 8px;
}
.sxl__certs img {
    padding: 4px;
    background: #fff;
    object-fit: contain;
}
.sxl__certs svg {
    padding: 11px;
    border: 1px solid var(--dark-line);
    fill: none;
    stroke: var(--dark-muted);
    stroke-width: 1.6;
    stroke-linecap: round;
    stroke-linejoin: round;
}
.sxl__certs div {
    min-width: 0;
}
.sxl__certs span {
    display: block;
    color: var(--dark-muted);
}
.sxl__certs b {
    display: block;
    font-weight: 500;
    color: #fff;
    overflow-wrap: anywhere;
}
.sxl p {
    max-width: 110ch;
}
</style>
