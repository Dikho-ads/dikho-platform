<script setup lang="ts">
import { metresBetween, otherDistrict } from '~/utils/map';

// Editor step "Basics": one-line intro, about, timings, phone / WhatsApp, address and the map pin.
// Website words and timings save to PATCH site; phone and address belong to the shop (PATCH shop).
type Hours = { days: string; opens: string; closes: string; closed?: boolean };
const props = defineProps<{
    settings: any;
    shop: any;
    open: boolean;
    draft: boolean;
    save: (site: Record<string, any>, shop?: Record<string, any>) => Promise<boolean>;
}>();
const emit = defineEmits<{ toggle: [] }>();
const { t, locale } = useI18n();
const toast = useToast();
const api = useApi();

function initial() {
    const s = props.settings ?? {};
    const sh = props.shop ?? {};
    return {
        tagline: s.tagline ?? '',
        about: s.about ?? '',
        hours: ((s.hours ?? []) as Hours[]).map((h) => ({ days: h.days ?? '', opens: h.opens ?? '', closes: h.closes ?? '', closed: !!h.closed })),
        maps_url: s.maps_url ?? '',
        lat: s.lat ?? null,
        lng: s.lng ?? null,
        phone: sh.phone ?? '',
        whatsapp: sh.whatsapp ?? '',
        address: sh.address ?? '',
        area: sh.area ?? '',
        landmark: sh.landmark ?? '',
        city: sh.city ?? '',
        pincode: sh.pincode ?? '',
    };
}
const form = ref(initial());
const base = ref(JSON.stringify(form.value));
const dirty = computed(() => JSON.stringify(form.value) !== base.value);
watch(
    () => [props.settings, props.shop],
    () => {
        if (dirty.value) return;
        form.value = initial();
        base.value = JSON.stringify(form.value);
    },
);

const saving = ref(false);
const done = computed(() => !!(props.settings?.tagline && props.settings?.about && (props.shop?.phone || props.shop?.whatsapp)));

const digits = (v: string) => v.replace(/\D/g, '').slice(-10);

async function save() {
    const f = form.value;
    for (const [k, v] of [['phone', f.phone], ['whatsapp', f.whatsapp]] as const) {
        if (v && digits(v).length !== 10) {
            toast.error(t('website.basics.phoneInvalid'));
            return;
        }
        if (v) f[k] = digits(v);
    }
    saving.value = true;
    const ok = await props.save(
        {
            tagline: f.tagline.trim() || null,
            about: f.about.trim() || null,
            hours: f.hours.filter((h) => h.days.trim()).map((h) => ({ days: h.days.trim(), opens: h.opens || null, closes: h.closes || null, closed: !!h.closed })),
            maps_url: f.maps_url.trim() || null,
            lat: f.lat,
            lng: f.lng,
        },
        {
            phone: f.phone || null,
            whatsapp: f.whatsapp || null,
            address: f.address.trim() || null,
            area: f.area.trim() || null,
            landmark: f.landmark.trim() || null,
            city: f.city.trim() || null,
            pincode: f.pincode.trim() || null,
        },
    );
    saving.value = false;
    if (ok) base.value = JSON.stringify(form.value);
}

function addHours() {
    form.value.hours.push({ days: '', opens: '10:00', closes: '21:00', closed: false });
}

// ---- the pin on the map
const placing = ref(false);
const pinned = computed(() => form.value.lat != null && form.value.lng != null);
const near = ref<{ line: string; pincode: string | null } | null>(null);
const elsewhere = computed(() => otherDistrict(near.value?.pincode, form.value.pincode.trim()));
watch(
    () => [props.open, form.value.lat, form.value.lng],
    async () => {
        near.value = null;
        const { lat, lng } = form.value;
        if (!import.meta.client || !props.open || lat == null || lng == null) return;
        const res = await api('site/places/near', { query: { lat, lng, lang: locale.value } }).catch(() => null);
        if (lat === form.value.lat && lng === form.value.lng) near.value = res?.data ?? null;
    },
    { immediate: true },
);
function setPin(at: { lat: number; lng: number } | null) {
    form.value.lat = at?.lat ?? null;
    form.value.lng = at?.lng ?? null;
}
function onPick(at: { lat: number; lng: number; link: string | null }) {
    setPin(at);
    if (at.link && !form.value.maps_url.trim()) form.value.maps_url = at.link;
    placing.value = false;
    toast.ok(t('website.place.picked'));
}
/** A Google Maps link of the shop knows its exact place: the pin goes there. */
async function onLink() {
    const url = form.value.maps_url.trim();
    if (!/^https?:\/\//.test(url)) return;
    const res = await api('site/places', { query: { q: url, lang: locale.value } }).catch(() => null);
    const place = res?.data?.[0];
    if (!place?.exact || form.value.maps_url.trim() !== url) return;
    const old = pinned.value ? { lat: form.value.lat as number, lng: form.value.lng as number } : null;
    if (old && metresBetween(old, place) < 60) return;
    setPin(place);
    toast.show(t('website.place.fromField'), { tone: 'ok', ms: 8000, action: old ? { label: t('website.place.undo'), run: () => setPin(old) } : undefined });
}
const pinLink = computed(() => (form.value.lat != null && form.value.lng != null ? `https://www.google.com/maps?q=${form.value.lat},${form.value.lng}` : null));
</script>

<template>
    <WebsiteSection
        :title="t('website.basics.title')"
        :sub="form.tagline?.trim() || t('website.basics.sub')"
        icon="M4 6h16M4 12h16M4 18h10"
        :open="props.open"
        :done="done"
        :dirty="dirty"
        :saving="saving"
        @toggle="emit('toggle')"
        @save="save"
    >
        <p v-if="props.draft" class="o-banner">{{ t('website.edit.aiDraft') }}</p>
        <label class="o-field">
            <span>{{ t('website.basics.tagline') }}</span>
            <input v-model="form.tagline" class="o-input" maxlength="120" :placeholder="t('website.basics.taglinePh')" />
            <small class="o-small">{{ t('website.basics.taglineHint') }}</small>
        </label>
        <label class="o-field">
            <span>{{ t('website.basics.about') }}</span>
            <textarea v-model="form.about" class="o-input" rows="4" maxlength="1200" :placeholder="t('website.basics.aboutPh')"></textarea>
        </label>

        <div class="o-field">
            <span>{{ t('website.basics.hours') }}</span>
            <div v-for="(h, i) in form.hours" :key="i" class="hr">
                <input v-model="h.days" class="o-input hr__days" :placeholder="t('website.basics.daysPh')" :aria-label="t('website.basics.days')" />
                <template v-if="!h.closed">
                    <input v-model="h.opens" type="time" class="o-input hr__t" :aria-label="t('website.basics.opens')" />
                    <span class="o-small">{{ t('website.basics.to') }}</span>
                    <input v-model="h.closes" type="time" class="o-input hr__t" :aria-label="t('website.basics.closes')" />
                </template>
                <label class="hr__closed"><input v-model="h.closed" type="checkbox" /> {{ t('website.basics.closed') }}</label>
                <button type="button" class="btn bg ib lg" :aria-label="t('website.edit.remove')" @click="form.hours.splice(i, 1)">
                    <svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" /></svg>
                </button>
            </div>
            <button type="button" class="btn soft xl add" @click="addHours">+ {{ t('website.basics.addHours') }}</button>
        </div>

        <div class="row2">
            <label class="o-field">
                <span>{{ t('website.basics.phone') }}</span>
                <input v-model="form.phone" class="o-input" inputmode="tel" maxlength="14" placeholder="98765 43210" />
            </label>
            <label class="o-field">
                <span>{{ t('website.basics.whatsapp') }}</span>
                <input v-model="form.whatsapp" class="o-input" inputmode="tel" maxlength="14" placeholder="98765 43210" />
            </label>
        </div>
        <label class="o-field">
            <span>{{ t('website.basics.address') }}</span>
            <input v-model="form.address" class="o-input" :placeholder="t('website.basics.addressPh')" />
        </label>
        <div class="row2">
            <label class="o-field">
                <span>{{ t('website.basics.area') }}</span>
                <input v-model="form.area" class="o-input" :placeholder="t('website.basics.areaPh')" />
            </label>
            <label class="o-field">
                <span>{{ t('website.basics.landmark') }}</span>
                <input v-model="form.landmark" class="o-input" :placeholder="t('website.basics.landmarkPh')" />
            </label>
            <label class="o-field">
                <span>{{ t('website.basics.city') }}</span>
                <input v-model="form.city" class="o-input" :placeholder="t('website.basics.cityPh')" />
            </label>
            <label class="o-field">
                <span>{{ t('website.basics.pincode') }}</span>
                <input v-model="form.pincode" class="o-input" inputmode="numeric" maxlength="6" placeholder="422005" />
            </label>
        </div>

        <div class="o-field">
            <span>{{ t('website.basics.pin') }}</span>
            <div class="pin" :class="{ empty: !pinned }">
                <button v-if="pinned" type="button" class="pin__map" :aria-label="t('website.place.change')" @click="placing = true">
                    <WebsiteMapPane still :lat="form.lat!" :lng="form.lng!" :zoom="16" :label="t('website.basics.pin')" />
                </button>
                <div class="pin__row">
                    <div class="pin__txt">
                        <b v-if="pinned">{{ near ? [near.line, near.pincode].filter(Boolean).join(' ') : t('website.basics.pinSet') }}</b>
                        <b v-else>{{ t('website.place.none') }}</b>
                        <span v-if="elsewhere" class="o-small pin__warn">{{ t('website.place.elsewhere', { pin: near!.pincode, address: form.pincode }) }}</span>
                        <span v-else class="o-small">{{ pinned ? t('website.place.rightHint') : t('website.basics.pinHint') }}</span>
                    </div>
                    <div class="pin__acts">
                        <button type="button" class="btn xl" :class="pinned ? 'bs' : 'bp'" @click="placing = true">{{ pinned ? t('website.place.change') : t('website.place.set') }}</button>
                        <a v-if="pinLink" :href="pinLink" target="_blank" rel="noopener" class="btn bg xl">{{ t('website.basics.pinSee') }}</a>
                    </div>
                </div>
            </div>
        </div>
        <label class="o-field">
            <span>{{ t('website.basics.mapsUrl') }}</span>
            <input v-model="form.maps_url" class="o-input" inputmode="url" placeholder="https://maps.app.goo.gl/…" @change="onLink" />
            <span class="o-small hint">{{ t('website.basics.mapsUrlHint') }}</span>
        </label>
        <WebsitePlace :open="placing" :lat="form.lat" :lng="form.lng" :area="form.area" :city="form.city" :pincode="form.pincode" @close="placing = false" @pick="onPick" />
    </WebsiteSection>
</template>

<style scoped>
.hr { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; padding: 10px; border: 1px solid var(--line); border-radius: 12px; }
.hr__days { flex: 1 1 160px; }
.hr__t { width: 120px; flex: 0 0 auto; }
.hr__closed { display: inline-flex; align-items: center; gap: 8px; min-height: 48px; padding: 0 6px; font: 500 14px/1 var(--f); color: var(--ink-2); cursor: pointer; }
.hr__closed input { width: 20px; height: 20px; }
.add { align-self: flex-start; }
.row2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
.pin { overflow: hidden; border: 1px solid var(--line); border-radius: 14px; }
.pin.empty { border-style: dashed; }
.pin__map { position: relative; display: block; width: 100%; height: 190px; padding: 0; border: 0; border-bottom: 1px solid var(--line); cursor: pointer; }
.pin__map > * { position: absolute; inset: 0; }
.pin__row { display: flex; align-items: center; gap: 14px; flex-wrap: wrap; padding: 14px; }
.pin__txt { flex: 1 1 200px; display: flex; flex-direction: column; gap: 3px; }
.pin__txt b { font: 600 15px/1.4 var(--f); color: var(--ink); }
.pin__warn { color: #92400e; }
.pin__acts { display: flex; flex-wrap: wrap; gap: 8px; }
@container step (max-width: 560px) {
    .row2 { grid-template-columns: minmax(0, 1fr); }
    .hr__t { flex: 1 1 100px; width: auto; }
    .pin__acts { width: 100%; }
    .pin__acts .btn { flex: 1; }
    .add { width: 100%; }
}
</style>
