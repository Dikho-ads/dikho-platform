<script setup lang="ts">
// Add one person by hand: name and number first; who they are, what they want, birthday, where they came
// from and in-shop consent are optional. POST customers.
const emit = defineEmits<{ close: []; added: [c: any] }>();
const api = useApi();
const toast = useToast();
const { t } = useI18n();

const form = reactive({ name: '', phone: '', status: 'won', interest: '', birthday: '', source: 'walk_in', consent: false });
const more = ref(false);
const saving = ref(false);
const errors = ref<Record<string, string>>({});
const touchedPhone = ref(false);

const digits = computed(() => form.phone.replace(/\D/g, '').slice(-10));
const phoneOk = computed(() => /^[6-9]\d{9}$/.test(digits.value));
const canSave = computed(() => form.name.trim().length >= 2 && phoneOk.value && !saving.value);
const SOURCES = ['walk_in', 'call', 'whatsapp', 'instagram', 'google', 'referral', 'meta_ad', 'manual'];
const TYPES = computed(() => [
    { v: 'won', label: t('customers.add.typeWon') },
    { v: 'new', label: t('customers.add.typeNew') },
    { v: 'interested', label: t('customers.add.typeInterested') },
]);
const maxBirthday = (() => {
    const d = new Date();
    d.setDate(d.getDate() - 1);
    return isoDate(d);
})();

async function save() {
    touchedPhone.value = true;
    if (!canSave.value) return;
    saving.value = true;
    errors.value = {};
    try {
        const res = await api<{ data: any }>('customers', {
            method: 'POST',
            body: {
                name: form.name.trim(),
                phone: digits.value,
                status: form.status,
                interest: form.interest.trim() || undefined,
                birthday: form.birthday || undefined,
                source: form.source,
                whatsapp_consent: form.consent,
            },
        });
        const c = res.data ?? res;
        toast.ok(t('customers.add.done', { name: c.name }));
        emit('added', c);
    } catch (e: any) {
        errors.value = Object.fromEntries(Object.keys(e.errors || {}).map((k) => [k, e.field(k)]));
        if (!Object.keys(errors.value).length) toast.error(e.message);
    } finally {
        saving.value = false;
    }
}
</script>

<template>
    <div class="o-sheet-bg" @click.self="emit('close')">
        <form class="o-sheet" role="dialog" aria-modal="true" :aria-label="t('customers.add.title')" novalidate @submit.prevent="save">
            <div class="o-sheet__head">
                <b class="o-h2" style="flex: 1">{{ t('customers.add.title') }}</b>
                <button type="button" class="ac__x" :aria-label="t('customers.sheet.close')" @click="emit('close')">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" /></svg>
                </button>
            </div>
            <div class="o-sheet__body">
                <label class="o-field">
                    <span>{{ t('customers.add.name') }}</span>
                    <input v-model="form.name" class="o-input" autocomplete="off" maxlength="80" :placeholder="t('customers.add.namePh')" />
                    <small v-if="errors.name" class="ac__err">{{ errors.name }}</small>
                </label>
                <label class="o-field">
                    <span>{{ t('customers.add.phone') }}</span>
                    <input v-model="form.phone" class="o-input" type="tel" inputmode="numeric" maxlength="14" :placeholder="t('customers.add.phonePh')" @blur="touchedPhone = true" />
                    <small v-if="errors.phone" class="ac__err">{{ errors.phone }}</small>
                    <small v-else-if="touchedPhone && form.phone && !phoneOk" class="ac__err">{{ t('customers.add.phoneBad') }}</small>
                </label>

                <button v-if="!more" type="button" class="ac__more" @click="more = true">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14" /></svg>
                    {{ t('customers.add.more') }}
                </button>
                <template v-else>
                    <div class="o-field">
                        <span>{{ t('customers.add.type') }}</span>
                        <div class="ac__chips">
                            <button v-for="x in TYPES" :key="x.v" type="button" class="ac__chip" :class="{ on: form.status === x.v }" @click="form.status = x.v">{{ x.label }}</button>
                        </div>
                    </div>
                    <label class="o-field">
                        <span>{{ t('customers.add.interest') }}</span>
                        <input v-model="form.interest" class="o-input" maxlength="200" :placeholder="t('customers.sheet.interestPh')" />
                    </label>
                    <div class="ac__two">
                        <label class="o-field">
                            <span>{{ t('customers.add.birthday') }}</span>
                            <input v-model="form.birthday" class="o-input" type="date" :max="maxBirthday" />
                            <small v-if="errors.birthday" class="ac__err">{{ errors.birthday }}</small>
                        </label>
                        <label class="o-field">
                            <span>{{ t('customers.add.source') }}</span>
                            <select v-model="form.source" class="o-input">
                                <option v-for="s in SOURCES" :key="s" :value="s">{{ t(`customers.source.${s}`) }}</option>
                            </select>
                        </label>
                    </div>
                </template>

                <label class="ac__consent">
                    <input v-model="form.consent" type="checkbox" />
                    <span>{{ t('customers.add.consent') }}</span>
                </label>
            </div>
            <div class="o-sheet__foot">
                <button type="submit" class="btn xl bp ac__save" :disabled="!canSave">{{ saving ? t('customers.add.saving') : t('customers.add.save') }}</button>
            </div>
        </form>
    </div>
</template>

<style scoped>
.ac__x { width: 44px; height: 44px; border-radius: 12px; border: 0; background: var(--sunk); color: var(--ink-2); display: grid; place-items: center; cursor: pointer; }
.ac__x svg, .ac__more svg { width: 20px; height: 20px; fill: none; stroke: currentColor; stroke-width: 2; stroke-linecap: round; }
.ac__err { color: var(--bad); font: 500 13px/1.3 var(--f); }
.ac__more { display: inline-flex; align-items: center; gap: 8px; height: 44px; align-self: flex-start; padding: 0 4px; border: 0; background: none; color: var(--o-blue); font: 600 14.5px/1 var(--f); cursor: pointer; }
.ac__chips { display: flex; flex-wrap: wrap; gap: 8px; }
.ac__chip { height: 44px; padding: 0 16px; border-radius: 99px; border: 1.5px solid var(--line-2); background: var(--card); color: var(--ink-2); font: 600 14px/1 var(--f); cursor: pointer; }
.ac__chip.on { background: var(--ink); border-color: var(--ink); color: #fff; }
.ac__two { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
.ac__consent { display: flex; gap: 12px; align-items: flex-start; padding: 12px 14px; border-radius: 12px; background: var(--o-wa-bg); font: 500 14px/1.45 var(--f); color: #14532d; cursor: pointer; }
.ac__consent input { width: 22px; height: 22px; margin: 0; flex-shrink: 0; accent-color: var(--o-wa); }
.ac__save { flex: 1; }
@media (max-width: 560px) {
    .ac__two { grid-template-columns: 1fr; }
}
</style>
