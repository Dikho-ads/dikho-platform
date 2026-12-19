<script setup lang="ts">
// Quick setup in 4 steps, phone first:
//   1 business name + "what do you sell" + city/area   → POST shop/setup/1
//   2 business type, guessed by POST shop/classify     → POST shop/setup/2 {business_type}
//   3 phone, WhatsApp, address, customer language      → POST shop/setup/3, then shop/setup/complete
//   4 "your website is ready" (preview + what's next)  → /app
// The classifier starts while the owner is still typing in step 1, so step 2 is usually instant.
// The business type decides the website design, post ideas and everything after setup.
type Sug = { type: string; label: string; group: string; group_label: string; template: string; confidence: number };
type Catalog = { groups: { key: string; label: string; icon: string; template: string; types: { key: string; label: string; template: string }[] }[]; templates: { key: string; name: string; for: string }[] };

const { t, locale } = useI18n();
useHead(() => ({ title: t('setup.title') }));

const auth = useAuth();
const api = useApi();
const toast = useToast();
const route = useRoute();

const STEPS = ['about', 'type', 'contact', 'ready'] as const;
const LANGS: [string, string][] = [
    ['en', 'English'],
    ['hi', 'हिन्दी'],
    ['mr', 'मराठी'],
];

const { data: shopRes, pending, error, refresh } = await useApiData<{ data: any }>('setup-shop', 'shop');
const shop = computed(() => shopRes.value?.data ?? auth.shop);
const complete = computed(() => !!shop.value?.setup_complete);
const { data: catalog } = useAsyncData<Catalog>(() => `business-types:${locale.value}`, () => api<Catalog>('business-types'), { server: false, lazy: true });

// ---- form ----------------------------------------------------------------------------------
const f = reactive({ name: '', about: '', city: '', area: '', business_type: '', phone: '', whatsapp: '', same: true, address: '', languages: [] as string[] });
const step = ref(0);
const saving = ref(false);
const errs = ref<Record<string, string>>({});
const filled = ref(false);

// Only one of an owner's businesses can be on Free. When another one already is, this business
// picks a paid plan before setup finishes (the cheapest is chosen to start).
type Pkg = { id: string; name: string; price_paise: number; credits: number; blurb: string };
const freeTaken = computed(() => !!auth.account?.plan?.free_taken);
const { data: packages } = useApiData<Pkg[]>('packages', 'packages', { lazy: true });
const paidPlans = computed(() => (packages.value ?? []).filter((p) => p.price_paise > 0).sort((a, b) => a.price_paise - b.price_paise));
const plan = ref<string | null>(null);
watch(paidPlans, (list) => {
    if (!plan.value && list.length) plan.value = list[0]!.id;
}, { immediate: true });
/** The owner chose the type (or it was saved before): a new guess must not replace it. */
const manual = ref(false);

const digits = (v?: string | null) => (v ?? '').replace(/\D/g, '').slice(-10);
const pretty = (d: string) => (d.length === 10 ? `+91 ${d.slice(0, 5)} ${d.slice(5)}` : d);

function fill(s: any) {
    if (!s) return;
    // Sign-up names the shop "<Owner>’s shop"; start empty instead of asking them to edit that.
    const auto = auth.user?.name ? `${auth.user.name}’s shop` : null;
    f.name = !s.setup_complete && s.name === auto ? '' : (s.name ?? '');
    f.about = s.brand?.about ?? '';
    f.city = s.city ?? '';
    f.area = s.area ?? '';
    f.business_type = s.business_type ?? '';
    manual.value = !!s.business_type;
    const phone = digits(s.phone) || digits(s.whatsapp) || digits(auth.user?.phone);
    f.phone = phone;
    f.same = !s.whatsapp || !s.phone || digits(s.whatsapp) === digits(s.phone);
    f.whatsapp = f.same ? '' : digits(s.whatsapp);
    f.address = s.address ?? '';
    const reached = s.setup_complete ? 4 : Math.min(3, Math.max(1, s.setup_step ?? 1));
    // Customer language: what they chose, else the language they are using Dikho in.
    f.languages = reached > 3 || s.setup_complete ? [...(s.languages?.length ? s.languages : ['en'])] : [locale.value === 'en' ? 'en' : locale.value];
    const asked = Number(route.query.step);
    step.value = asked >= 1 && asked <= 3 ? asked - 1 : s.setup_complete ? 0 : reached - 1;
    filled.value = true;
}
fill(shopRes.value?.data);
watch(
    () => shopRes.value?.data,
    (s) => s && !filled.value && fill(s),
);

// ---- classify (starts while typing in step 1) ------------------------------------------------
const cls = reactive({ loading: false, failed: false, list: [] as Sug[], source: '', forText: '' });
const classifyText = computed(() => [f.name.trim(), f.about.trim(), f.city.trim()].join('|'));
let timer: ReturnType<typeof setTimeout> | undefined;
let seq = 0;
async function classify() {
    clearTimeout(timer);
    const name = f.name.trim();
    if (name.length < 2) return;
    const key = classifyText.value;
    if (key === cls.forText && (cls.loading || cls.list.length)) return;
    const my = ++seq;
    cls.forText = key;
    cls.loading = true;
    cls.failed = false;
    try {
        const res = await api<{ suggestions: Sug[]; source: string }>('shop/classify', { method: 'POST', body: { name, about: f.about.trim() || undefined, city: f.city.trim() || undefined } });
        if (my !== seq) return;
        cls.list = (res.suggestions ?? []).filter((s) => s?.type);
        cls.source = res.source ?? '';
        if (!cls.list.length) cls.failed = true;
    } catch {
        if (my !== seq) return;
        cls.list = [];
        cls.failed = true;
    } finally {
        if (my === seq) cls.loading = false;
    }
    // Pre-select the best guess unless the owner already chose.
    if (!manual.value && cls.list[0]) f.business_type = cls.list[0].type;
}
watch(classifyText, (now, before) => {
    if (!filled.value || now === before) return;
    // What they typed changed: a saved/hand-picked type may no longer fit, so guess again.
    if (step.value === 0) manual.value = false;
    clearTimeout(timer);
    if (f.name.trim().length >= 2) timer = setTimeout(classify, 1100);
});
onBeforeUnmount(() => clearTimeout(timer));
// Coming back to step 2 after a reload: guess again from what was saved.
watch(
    step,
    (s) => {
        if (s === 1 && import.meta.client) classify();
    },
    { immediate: true },
);

// ---- derived -------------------------------------------------------------------------------
const typeInfo = computed(() => {
    for (const g of catalog.value?.groups ?? []) {
        const x = g.types.find((y) => y.key === f.business_type);
        if (x) return { label: x.label, group_label: g.label, icon: g.icon, template: x.template };
    }
    const s = cls.list.find((y) => y.type === f.business_type);
    if (s) return { label: s.label, group_label: s.group_label, icon: null, template: s.template };
    if (shop.value?.business_type === f.business_type && shop.value?.business_type_label) return { label: shop.value.business_type_label, group_label: shop.value.main_category_label ?? '', icon: null, template: shop.value.site_template ?? '' };
    return null;
});
const templateName = computed(() => {
    const key = shop.value?.site_template && complete.value ? shop.value.site_template : typeInfo.value?.template;
    return catalog.value?.templates.find((x) => x.key === key)?.name ?? (key ? key.charAt(0).toUpperCase() + key.slice(1) : '');
});
const head = computed(() => ({ t: t(`setup.steps.${STEPS[step.value]}.t`), d: t(`setup.steps.${STEPS[step.value]}.d`) }));
const percent = computed(() => `${((step.value + 1) / STEPS.length) * 100}%`);
const nextLabel = computed(() => {
    if (saving.value) return t('setup.saving');
    if (step.value === 2) return complete.value ? t('setup.save') : t('setup.makeSite');
    if (step.value === 3) return t('setup.openDashboard');
    return t('setup.continue');
});
const EXAMPLES = ['ex1', 'ex2', 'ex3', 'ex4'];

// ---- save ----------------------------------------------------------------------------------
function check(i: number): Record<string, string> {
    const e: Record<string, string> = {};
    if (i === 0 && f.name.trim().length < 2) e.name = t('setup.err.name');
    // If the list itself can't load, let them go on; the type can be set later in Settings.
    if (i === 1 && !f.business_type && catalog.value?.groups?.length) e.business_type = t('setup.err.type');
    if (i === 2) {
        if (!/^[6-9]\d{9}$/.test(digits(f.phone)) || f.phone.replace(/\D/g, '').length < 10) e.phone = t('setup.err.phone');
        if (!f.same && !/^[6-9]\d{9}$/.test(digits(f.whatsapp))) e.whatsapp = t('setup.err.whatsapp');
        if (!f.languages.length) e.languages = t('setup.err.languages');
    }
    return e;
}
function payloadFor(i: number): Record<string, any> {
    if (i === 0) return { name: f.name.trim(), city: f.city.trim() || null, area: f.area.trim() || null, brand: { ...(shop.value?.brand ?? {}), about: f.about.trim() || null } };
    if (i === 1) return f.business_type ? { business_type: f.business_type } : {};
    const phone = pretty(digits(f.phone));
    return { phone, whatsapp: f.same ? phone : pretty(digits(f.whatsapp)), address: f.address.trim() || null, languages: LANGS.map((l) => l[0]).filter((l) => f.languages.includes(l)) };
}
async function save(i: number): Promise<boolean> {
    const e = check(i);
    errs.value = e;
    if (Object.keys(e).length) {
        toast.error(Object.values(e)[0]!);
        return false;
    }
    saving.value = true;
    try {
        const res = await api<{ shop: any }>(`shop/setup/${i + 1}`, { method: 'POST', body: payloadFor(i) });
        shopRes.value = { data: res.shop };
        if (auth.account) auth.set({ ...auth.account, shop: { ...auth.account.shop, ...res.shop } });
        return true;
    } catch (err) {
        const ae = toApiError(err);
        const fe: Record<string, string> = {};
        for (const [k, v] of Object.entries(ae.errors)) fe[k.split('.')[0]!] = v[0]!;
        errs.value = fe;
        toast.error(Object.values(fe)[0] ?? ae.message);
        return false;
    } finally {
        saving.value = false;
    }
}
async function completeSetup(): Promise<boolean> {
    if (complete.value) return true;
    saving.value = true;
    try {
        const account = await api<any>('shop/setup/complete', { method: 'POST', body: freeTaken.value && plan.value ? { package_id: plan.value } : {} });
        auth.set(account);
        if (account?.shop) shopRes.value = { data: { ...shopRes.value?.data, ...account.shop } };
        return true;
    } catch (err) {
        toast.error(toApiError(err).message);
        return false;
    } finally {
        saving.value = false;
    }
}

async function next() {
    if (saving.value) return;
    const i = step.value;
    if (i === 3) return navigateTo('/app');
    if (!(await save(i))) return;
    if (i === 0) classify();
    if (i === 2) {
        if (!(await completeSetup())) return;
        if (!complete.value) toast.ok(t('setup.toast.done'));
    }
    go(i + 1);
}
function back() {
    errs.value = {};
    go(Math.max(0, step.value - 1));
}
function go(i: number) {
    step.value = i;
    if (import.meta.client) window.scrollTo({ top: 0, behavior: 'smooth' });
}
async function later() {
    if (complete.value) return navigateTo('/app');
    if (step.value < 3 && f.name.trim().length >= 2 && (await save(step.value))) toast.ok(t('setup.toast.saved'));
    await navigateTo('/');
}
function toggleLang(l: string) {
    f.languages = f.languages.includes(l) ? f.languages.filter((x) => x !== l) : [...f.languages, l];
}
function useExample(key: string) {
    f.about = t(`setup.about.${key}`);
}
</script>

<template>
    <div class="su">
        <header class="su-bar">
            <NuxtLink class="brand" style="padding: 0" to="/" :aria-label="t('common.layout.homeAria')"><Logo variant="square" :width="32" :height="32" radius="24%" show-label /></NuxtLink>
            <span class="sp"></span>
            <LanguageSwitch />
            <button v-if="step < 3" class="btn bg md" type="button" :disabled="saving || pending" @click="later">{{ complete ? t('setup.backToDashboard') : t('setup.finishLater') }}</button>
        </header>

        <main class="su-main">
            <div class="su-prog">
                <div class="su-steps" aria-hidden="true">
                    <span v-for="(s, i) in STEPS" :key="s" :class="{ on: i === step, done: i < step }">{{ t(`setup.steps.${s}.n`) }}</span>
                </div>
                <div class="o-progress" role="progressbar" :aria-valuenow="step + 1" aria-valuemin="1" :aria-valuemax="STEPS.length" :aria-label="t('setup.progress', { n: step + 1, total: STEPS.length })"><i :style="{ width: percent, background: 'var(--acc)' }"></i></div>
                <span class="o-small su-of">{{ t('setup.progress', { n: step + 1, total: STEPS.length }) }}</span>
            </div>

            <div class="su-head">
                <h1 class="o-title">{{ head.t }}</h1>
                <p class="o-sub">{{ step === 3 ? t('setup.steps.ready.d', { type: typeInfo?.label ?? '' }) : head.d }}</p>
            </div>

            <LoadState :pending="pending && !filled" :error="!filled ? error : null" :rows="4" @retry="refresh">
                <!-- 1 · about -->
                <form v-if="step === 0" class="o-card pad o-form" novalidate @submit.prevent="next">
                    <label class="o-field">
                        <span>{{ t('setup.about.name') }}</span>
                        <input v-model="f.name" class="o-input" :class="{ bad: errs.name }" maxlength="80" autocomplete="organization" :placeholder="t('setup.about.namePh')" enterkeyhint="next" />
                        <span v-if="errs.name" class="err">{{ errs.name }}</span>
                    </label>
                    <label class="o-field">
                        <span>{{ t('setup.about.sell') }} <span class="su-opt">{{ t('setup.optional') }}</span></span>
                        <input v-model="f.about" class="o-input" maxlength="160" :placeholder="t('setup.about.sellPh')" enterkeyhint="next" />
                        <span class="o-small">{{ t('setup.about.sellHint') }}</span>
                    </label>
                    <div class="su-ex">
                        <span class="o-small">{{ t('setup.about.examples') }}</span>
                        <button v-for="x in EXAMPLES" :key="x" type="button" class="su-exb" @click="useExample(x)">{{ t(`setup.about.${x}`) }}</button>
                    </div>
                    <div class="row">
                        <label class="o-field">
                            <span>{{ t('setup.about.city') }}</span>
                            <input v-model="f.city" class="o-input" :class="{ bad: errs.city }" maxlength="60" autocomplete="address-level2" :placeholder="t('setup.about.cityPh')" />
                            <span v-if="errs.city" class="err">{{ errs.city }}</span>
                        </label>
                        <label class="o-field">
                            <span>{{ t('setup.about.area') }} <span class="su-opt">{{ t('setup.optional') }}</span></span>
                            <input v-model="f.area" class="o-input" :class="{ bad: errs.area }" maxlength="80" :placeholder="t('setup.about.areaPh')" />
                            <span v-if="errs.area" class="err">{{ errs.area }}</span>
                        </label>
                    </div>
                    <button type="submit" hidden></button>
                </form>

                <!-- 2 · business type -->
                <div v-else-if="step === 1">
                    <SetupTypeStep v-model="f.business_type" :suggestions="cls.list" :loading="cls.loading" :failed="cls.failed" :text="`${f.name} ${f.about}`" :manual="manual" @manual="manual = true" />
                    <span v-if="errs.business_type" class="err" style="display: block; margin-top: 10px">{{ errs.business_type }}</span>
                </div>

                <!-- 3 · contact -->
                <form v-else-if="step === 2" class="o-card pad o-form" novalidate @submit.prevent="next">
                    <label class="o-field">
                        <span>{{ t('setup.contact.phone') }}</span>
                        <span class="su-tel" :class="{ bad: errs.phone }"><b>+91</b><input v-model="f.phone" type="tel" inputmode="numeric" autocomplete="tel-national" maxlength="14" :placeholder="t('setup.contact.phonePh')" /></span>
                        <span v-if="errs.phone" class="err">{{ errs.phone }}</span>
                        <span v-else class="o-small">{{ t('setup.contact.phoneHint') }}</span>
                    </label>
                    <button type="button" class="su-switch" role="switch" :aria-checked="f.same" @click="f.same = !f.same">
                        <span class="o-bub sm wa" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 20l1.3-3.9A8 8 0 1 1 8 19z"></path></svg></span>
                        <span class="o-item__main"><span class="o-item__title">{{ t('setup.contact.same') }}</span><span class="o-small">{{ t('setup.contact.sameHint') }}</span></span>
                        <span :class="'su-sw' + (f.same ? ' on' : '')" aria-hidden="true"></span>
                    </button>
                    <label v-if="!f.same" class="o-field">
                        <span>{{ t('setup.contact.whatsapp') }}</span>
                        <span class="su-tel" :class="{ bad: errs.whatsapp }"><b>+91</b><input v-model="f.whatsapp" type="tel" inputmode="numeric" maxlength="14" :placeholder="t('setup.contact.phonePh')" /></span>
                        <span v-if="errs.whatsapp" class="err">{{ errs.whatsapp }}</span>
                    </label>
                    <label class="o-field">
                        <span>{{ t('setup.contact.address') }} <span class="su-opt">{{ t('setup.optional') }}</span></span>
                        <input v-model="f.address" class="o-input" :class="{ bad: errs.address }" maxlength="190" autocomplete="street-address" :placeholder="t('setup.contact.addressPh')" />
                        <span v-if="errs.address" class="err">{{ errs.address }}</span>
                    </label>
                    <div class="o-field">
                        <span>{{ t('setup.contact.language') }}</span>
                        <div class="su-langs">
                            <button v-for="l in LANGS" :key="l[0]" type="button" class="o-tab" :class="{ on: f.languages.includes(l[0]) }" :aria-pressed="f.languages.includes(l[0])" :lang="l[0]" @click="toggleLang(l[0])">{{ l[1] }}</button>
                        </div>
                        <span v-if="errs.languages" class="err">{{ errs.languages }}</span>
                        <span v-else class="o-small">{{ t('setup.contact.languageHint') }}</span>
                    </div>
                    <div v-if="freeTaken && !complete" class="o-field">
                        <span>{{ t('setup.plan.title') }}</span>
                        <div class="su-plans" role="radiogroup" :aria-label="t('setup.plan.title')">
                            <button v-for="p in paidPlans" :key="p.id" type="button" role="radio" class="su-plan" :class="{ on: plan === p.id }" :aria-checked="plan === p.id" @click="plan = p.id">
                                <b>{{ p.name }}</b>
                                <span class="mono">{{ t('setup.plan.price', { price: inr(p.price_paise) }) }}</span>
                                <span class="o-small">{{ t('setup.plan.credits', { n: num(p.credits) }) }}</span>
                            </button>
                        </div>
                        <span class="o-small">{{ t('setup.plan.why') }}</span>
                    </div>
                    <button type="submit" hidden></button>
                </form>

                <!-- 4 · ready -->
                <SetupReady v-else :shop-name="f.name" :type-label="typeInfo?.label ?? shop?.business_type_label ?? ''" :icon="typeInfo?.icon" :template-name="templateName" :phone="pretty(digits(f.phone))" />
            </LoadState>

            <div class="su-foot">
                <button v-if="step > 0 && step < 3" type="button" class="btn bs xl" :disabled="saving" @click="back">
                    <svg class="i s" viewBox="0 0 24 24" aria-hidden="true"><path d="M15 6l-6 6 6 6"></path></svg>{{ t('setup.back') }}
                </button>
                <NuxtLink v-if="step === 3" to="/app/website" class="btn bs xl">{{ t('setup.ready.seeSite') }}</NuxtLink>
                <span class="sp"></span>
                <button type="button" class="btn bp xl su-next" :disabled="saving || !filled || (step === 1 && cls.loading && !f.business_type)" :aria-busy="saving" @click="next">
                    {{ nextLabel }}<svg v-if="!saving" class="i s arr" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"></path></svg>
                </button>
            </div>
        </main>
    </div>
</template>

<style scoped>
.su-plans {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
    gap: 8px;
}
.su-plan {
    display: flex;
    flex-direction: column;
    gap: 4px;
    padding: 12px;
    border: 1px solid var(--line-2);
    border-radius: 12px;
    background: #fff;
    text-align: left;
    font: inherit;
    color: inherit;
    cursor: pointer;
}
.su-plan.on {
    border-color: var(--ink);
    box-shadow: inset 0 0 0 1px var(--ink);
}
.su-plan:focus-visible {
    outline: 2px solid var(--ink);
    outline-offset: 2px;
}
.su {
    min-height: 100vh;
    background: var(--o-page-bg);
    color: var(--ink);
    font: 400 14px/1.55 var(--f);
}
.su-bar {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 10px 24px;
    min-height: 60px;
    background: var(--card);
    border-bottom: 1px solid var(--line);
}
.su-main {
    width: 100%;
    max-width: 720px;
    margin: 0 auto;
    padding: 28px 24px 64px;
    display: flex;
    flex-direction: column;
    gap: 22px;
}
.su-prog {
    display: flex;
    flex-direction: column;
    gap: 8px;
}
.su-steps {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 8px;
    font: 600 13px/1.2 var(--f);
    color: var(--ink-4);
}
.su-steps .on {
    color: var(--ink);
}
.su-steps .done {
    color: var(--ink-3);
}
.su-of {
    display: none;
}
.su-head {
    display: flex;
    flex-direction: column;
    gap: 6px;
}
.su-opt {
    font-weight: 400;
    color: var(--ink-4);
}
.o-input.bad,
.su-tel.bad {
    border-color: #f87171;
}
.su-ex {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 6px 8px;
    margin-top: -6px;
}
.su-exb {
    height: 36px;
    padding: 0 12px;
    border-radius: 99px;
    border: 1px dashed var(--line-2);
    background: var(--card);
    color: var(--ink-2);
    font: 500 13.5px/1 var(--f);
    cursor: pointer;
}
.su-exb:hover {
    border-color: var(--ink-4);
    color: var(--ink);
}
.su-tel {
    display: flex;
    align-items: center;
    height: 48px;
    border: 1px solid var(--line-2);
    border-radius: 12px;
    background: var(--card);
    overflow: hidden;
    transition: border-color 0.15s, box-shadow 0.15s;
}
.su-tel:focus-within {
    border-color: var(--ink);
    box-shadow: 0 0 0 4px rgba(15, 23, 42, 0.08);
}
.su-tel b {
    padding: 0 12px 0 14px;
    font: 500 16px/1 var(--f);
    color: var(--ink-3);
    border-right: 1px solid var(--line);
    height: 100%;
    display: grid;
    place-items: center;
}
.su-tel input {
    flex: 1;
    min-width: 0;
    height: 100%;
    border: 0;
    outline: none;
    padding: 0 14px;
    font: 400 16px/1 var(--f);
    letter-spacing: 0.02em;
    background: transparent;
    color: var(--ink);
}
.su-switch {
    display: flex;
    align-items: center;
    gap: 14px;
    width: 100%;
    min-height: 64px;
    padding: 12px 14px;
    border: 1px solid var(--line);
    border-radius: 14px;
    background: var(--card);
    text-align: left;
    font: inherit;
    cursor: pointer;
}
.su-sw {
    width: 46px;
    height: 28px;
    border-radius: 99px;
    background: var(--line-2);
    position: relative;
    flex-shrink: 0;
    transition: background 0.2s;
}
.su-sw::after {
    content: '';
    position: absolute;
    top: 3px;
    left: 3px;
    width: 22px;
    height: 22px;
    border-radius: 50%;
    background: #fff;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.2);
    transition: transform 0.2s var(--ease);
}
.su-sw.on {
    background: var(--o-green);
}
.su-sw.on::after {
    transform: translateX(18px);
}
.su-langs {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}
.su-langs .o-tab {
    height: 44px;
    min-width: 96px;
    justify-content: center;
}
.su-foot {
    display: flex;
    align-items: center;
    gap: 10px;
    padding-top: 6px;
}
.btn:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}
@media (max-width: 640px) {
    .su-bar {
        padding: 8px 12px;
        gap: 8px;
    }
    .su-bar :deep(.lang-switch button) {
        padding: 0 8px;
    }
    .su-main {
        padding: 18px 16px 110px;
        gap: 18px;
    }
    .su-steps {
        display: none;
    }
    .su-of {
        display: block;
    }
    .o-title {
        font-size: 25px;
    }
    .su-foot {
        position: fixed;
        left: 0;
        right: 0;
        bottom: 0;
        z-index: 20;
        padding: 10px 16px calc(10px + env(safe-area-inset-bottom));
        background: var(--card);
        border-top: 1px solid var(--line);
    }
    .su-foot .btn {
        height: 50px;
    }
    .su-next {
        flex: 1;
    }
}
</style>
