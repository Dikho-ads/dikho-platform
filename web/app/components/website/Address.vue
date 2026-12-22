<script setup lang="ts">
// Editor step "Web address": /business/<address>. Made automatically and unique; the owner can change it. As they type
// we check it (GET site/address/check) and offer free ones; saving (PUT site/address) keeps every old address working,
// so shared links and printed QR codes still open the website.
const props = defineProps<{ settings: any; origin: string; open: boolean }>();
const emit = defineEmits<{ toggle: []; changed: [res: any] }>();
const { t } = useI18n();
const api = useApi();
const toast = useToast();

const current = computed<string>(() => props.settings?.slug ?? '');
const old = computed<string[]>(() => props.settings?.old_addresses ?? []);
const prefix = computed(() => `${props.origin.replace(/^https?:\/\//, '')}/business/`);

const value = ref(current.value);
watch(current, (v) => {
    if (!dirty.value) value.value = v;
});
const dirty = computed(() => value.value.trim() !== '' && value.value.trim() !== current.value);

type Check = { slug: string; current: boolean; available: boolean; problem: string | null; message: string | null; suggestions: string[] };
const check = ref<Check | null>(null);
const checking = ref(false);
let timer: ReturnType<typeof setTimeout> | undefined;
let seq = 0;
watch(value, (v) => {
    clearTimeout(timer);
    check.value = null;
    if (!v.trim() || v.trim() === current.value) return;
    timer = setTimeout(() => run(v.trim()), 350);
});
async function run(v: string) {
    const mine = ++seq;
    checking.value = true;
    try {
        const res = await api<Check>('site/address/check', { query: { slug: v } });
        if (mine === seq) check.value = res;
    } catch {
        if (mine === seq) check.value = null;
    }
    if (mine === seq) checking.value = false;
}
onBeforeUnmount(() => clearTimeout(timer));

const saving = ref(false);
async function save() {
    const target = check.value?.slug ?? value.value.trim();
    saving.value = true;
    try {
        const res = await api<any>('site/address', { method: 'PUT', body: { slug: target } });
        value.value = res?.data?.slug ?? target;
        check.value = null;
        emit('changed', res);
        toast.ok(t('website.address.saved'));
    } catch (e: any) {
        const first = Object.values(e.errors ?? {})[0] as string[] | undefined;
        toast.error(first?.[0] || e.message);
    }
    saving.value = false;
}
const pick = (slug: string) => (value.value = slug);
const canSave = computed(() => dirty.value && !checking.value && !!check.value?.available);
</script>

<template>
    <WebsiteSection
        :title="t('website.address.title')"
        :sub="`${prefix}${current}`"
        icon="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18z"
        :open="props.open"
        :done="!!current"
        :dirty="dirty"
        :saving="saving"
        :blocked="!canSave"
        @toggle="emit('toggle')"
        @save="save"
    >
        <label class="o-field">
            <span>{{ t('website.address.label') }}</span>
            <span class="wa">
                <span class="wa__pre" aria-hidden="true">/business/</span>
                <input v-model="value" class="o-input wa__in" autocapitalize="off" autocomplete="off" spellcheck="false" maxlength="80" :aria-describedby="'wa-state'" />
            </span>
        </label>
        <p id="wa-state" class="o-small wa__state" aria-live="polite">
            <template v-if="checking">{{ t('website.address.checking') }}</template>
            <template v-else-if="check && check.available">
                <span class="ok">✓ {{ t('website.address.free', { address: `${prefix}${check.slug}` }) }}</span>
            </template>
            <template v-else-if="check && !check.available"><span class="no">{{ check.message }}</span></template>
            <template v-else>{{ t('website.address.hint') }}</template>
        </p>
        <div v-if="check?.suggestions?.length" class="wa__sugg">
            <span class="o-small">{{ t('website.address.try') }}</span>
            <button v-for="s in check.suggestions" :key="s" type="button" class="o-pill wa__chip" @click="pick(s)">{{ s }}</button>
        </div>
        <p class="o-small wa__keep">{{ t('website.address.keep') }}</p>
        <p v-if="old.length" class="o-small">{{ t('website.address.old', { list: old.slice(0, 3).join(', ') }) }}</p>
    </WebsiteSection>
</template>

<style scoped>
.wa { display: flex; align-items: stretch; border: 1.5px solid var(--line); border-radius: 12px; overflow: hidden; background: var(--card); }
.wa:focus-within { border-color: var(--ink); }
.wa__pre { display: flex; align-items: center; padding: 0 2px 0 12px; color: var(--muted, #6b7280); font-size: 15px; white-space: nowrap; }
.wa__in { border: 0 !important; box-shadow: none !important; padding-left: 0 !important; min-width: 0; flex: 1; }
.wa__state { min-height: 20px; }
.wa__state .ok { color: var(--green, #15803d); font-weight: 600; }
.wa__state .no { color: var(--red, #b91c1c); font-weight: 600; }
.wa__sugg { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
.wa__chip { cursor: pointer; border: 1px solid var(--line); background: var(--card); }
.wa__keep { padding: 10px 12px; border-radius: 12px; background: var(--soft, #f4f4f5); }
</style>
