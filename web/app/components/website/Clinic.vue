<script setup lang="ts">
// Editor step for trades that must name their people (and clinics their rates): doctors or advocates with qualification and
// registration number, and a clinic's charges in English, Hindi and Marathi (App\Services\SiteRules).
const props = defineProps<{ settings: any; type: string; open: boolean; save: (site: Record<string, any>) => Promise<boolean> }>();
const emit = defineEmits<{ toggle: [] }>();
const { t } = useI18n();
const law = computed(() => props.type === 'lawyer');

const { form, dirty, saving, save } = useSiteForm(
    () => props.settings,
    () => ({
        people: ((props.settings?.people ?? []) as any[]).map((p) => ({ name: p.name ?? '', qualification: p.qualification ?? '', registration: p.registration ?? '', timing: p.timing ?? '' })),
        rates: ((props.settings?.rates ?? []) as any[]).map((r) => ({ en: r.en ?? '', hi: r.hi ?? '', mr: r.mr ?? '', price: r.price ?? '' })),
    }),
    (f) => props.save({ people: f.people.filter((p) => p.name.trim()), ...(props.settings?.rules?.rates ? { rates: f.rates.filter((r) => (r.en + r.hi + r.mr).trim() && r.price.trim()) } : {}) }),
);

/** Usual entries, in the three languages, so the owner only writes the price. */
const READY: Record<string, [string, string, string][]> = {
    common: [['First consultation', 'पहला परामर्श', 'पहिली तपासणी'], ['Follow-up visit', 'दोबारा परामर्श', 'पुन्हा तपासणी'], ['Home visit', 'घर पर विज़िट', 'घरी भेट']],
    clinic: [['Dressing', 'पट्टी', 'मलमपट्टी'], ['Injection', 'इंजेक्शन', 'इंजेक्शन'], ['ECG', 'ईसीजी', 'ईसीजी'], ['Nebulisation', 'नेबुलाइज़ेशन', 'नेब्युलायझेशन']],
    dental: [['Cleaning', 'दाँतों की सफ़ाई', 'दात साफ करणे'], ['Filling', 'फ़िलिंग', 'फिलिंग'], ['Root canal', 'रूट कैनाल', 'रूट कॅनाल'], ['Tooth removal', 'दाँत निकालना', 'दात काढणे']],
    physio: [['One session', 'एक सेशन', 'एक सेशन'], ['Ten sessions', 'दस सेशन', 'दहा सेशन']],
    ayurveda: [['Abhyanga', 'अभ्यंग', 'अभ्यंग'], ['Panchakarma, per day', 'पंचकर्म, प्रति दिन', 'पंचकर्म, प्रतिदिन']],
    diagnostic: [['CBC blood test', 'सीबीसी रक्त जाँच', 'सीबीसी रक्त तपासणी'], ['Blood sugar', 'ब्लड शुगर', 'रक्तातील साखर'], ['Thyroid profile', 'थायरॉइड जाँच', 'थायरॉईड तपासणी'], ['Home sample collection', 'घर से सैंपल लेना', 'घरून नमुना घेणे']],
};
const ready = computed(() => [...(props.type === 'diagnostic' ? [] : READY.common!), ...(READY[props.type] ?? [])].filter((r) => !form.value.rates.some((x) => x.en.trim().toLowerCase() === r[0].toLowerCase())));
const addRate = (r?: [string, string, string]) => form.value.rates.push({ en: r?.[0] ?? '', hi: r?.[1] ?? '', mr: r?.[2] ?? '', price: '' });
const lacking = computed(() => form.value.rates.filter((r) => r.price.trim() && !(r.en.trim() && r.hi.trim() && r.mr.trim())).length);
</script>

<template>
    <WebsiteSection
        :title="t(law ? 'website.clinic.titleLaw' : 'website.clinic.title')"
        :sub="t(law ? 'website.clinic.subLaw' : 'website.clinic.sub')"
        icon="M8 3h8v4H8zM5 5h3v2h8V5h3v16H5zM12 11v6M9 14h6"
        :open="props.open"
        :done="form.people.some((p) => p.name.trim()) && (law || form.rates.some((r) => r.price.trim()))"
        :dirty="dirty"
        :saving="saving"
        @toggle="emit('toggle')"
        @save="save"
    >
        <p class="o-banner">{{ t(law ? 'website.clinic.whyLaw' : 'website.clinic.why') }}</p>
        <b class="o-h3">{{ t(law ? 'website.clinic.advocates' : 'website.clinic.doctors') }}</b>
        <div v-for="(p, i) in form.people" :key="'p' + i" class="cl">
            <div class="cl__two">
                <input v-model="p.name" class="o-input" maxlength="80" :placeholder="t(law ? 'website.clinic.namePhLaw' : 'website.clinic.namePh')" :aria-label="t('website.clinic.name')" />
                <input v-model="p.qualification" class="o-input" maxlength="120" :placeholder="t(law ? 'website.clinic.degreePhLaw' : 'website.clinic.degreePh')" :aria-label="t('website.clinic.degree')" />
                <input v-model="p.registration" class="o-input" maxlength="60" :placeholder="t('website.clinic.regPh')" :aria-label="t('website.clinic.reg')" />
                <input v-model="p.timing" class="o-input" maxlength="80" :placeholder="t('website.clinic.timingPh')" :aria-label="t('website.clinic.timing')" />
            </div>
            <button type="button" class="btn bg ib lg" :aria-label="t('website.edit.remove')" @click="form.people.splice(i, 1)"><svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" /></svg></button>
        </div>
        <button v-if="form.people.length < 20" type="button" class="btn soft xl add" @click="form.people.push({ name: '', qualification: '', registration: '', timing: '' })">+ {{ t(law ? 'website.clinic.addAdvocate' : 'website.clinic.addDoctor') }}</button>

        <template v-if="props.settings?.rules?.rates">
            <hr class="o-divider" />
            <div>
                <b class="o-h3">{{ t('website.clinic.rates') }}</b>
                <p class="o-small">{{ t('website.clinic.ratesHint') }}</p>
            </div>
            <div v-for="(r, i) in form.rates" :key="'r' + i" class="cl">
                <div class="cl__rate">
                    <input v-model="r.en" class="o-input" lang="en" maxlength="100" placeholder="English" aria-label="English" />
                    <input v-model="r.price" class="o-input" maxlength="40" placeholder="₹ 400" :aria-label="t('website.products.servicePrice')" />
                    <input v-model="r.hi" class="o-input" lang="hi" maxlength="100" placeholder="हिन्दी" aria-label="हिन्दी" />
                    <input v-model="r.mr" class="o-input" lang="mr" maxlength="100" placeholder="मराठी" aria-label="मराठी" />
                </div>
                <button type="button" class="btn bg ib lg" :aria-label="t('website.edit.remove')" @click="form.rates.splice(i, 1)"><svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" /></svg></button>
            </div>
            <p v-if="lacking" class="o-banner amber">{{ t('website.clinic.lacking', { n: lacking }, lacking) }}</p>
            <div class="cl__ready">
                <button v-for="r in ready" :key="r[0]" type="button" class="btn soft lg" @click="addRate(r)">+ {{ r[0] }}</button>
                <button type="button" class="btn soft lg" @click="addRate()">+ {{ t('website.clinic.addRate') }}</button>
            </div>
        </template>
    </WebsiteSection>
</template>

<style scoped>
.cl { display: flex; align-items: flex-start; gap: 8px; padding: 10px; border: 1px solid var(--line); border-radius: 12px; }
.cl > .btn { width: 44px; height: 44px; }
.cl__two, .cl__rate { flex: 1; min-width: 0; display: grid; gap: 8px; grid-template-columns: 1fr 1fr; }
.cl__ready { display: flex; flex-wrap: wrap; gap: 8px; }
.add { align-self: flex-start; }
@container step (max-width: 560px) {
    .cl__two { grid-template-columns: 1fr; }
    .add { width: 100%; }
}
</style>
