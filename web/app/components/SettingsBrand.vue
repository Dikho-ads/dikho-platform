<script setup lang="ts">
// Settings › Brand: the business's identity, used by the website, the review page and every post
// and message Dikho makes (dikho-backend gets it with the shop). Logo uploads at once (POST media,
// kind "logo"); colours, look (feel), voice and tagline save together (PATCH shop {brand}).
// Read-only for roles without the "business" ability.
const emit = defineEmits<{ status: [[string, string]]; unsaved: [boolean] }>();
const api = useApi();
const auth = useAuth();
const toast = useToast();
const { confirm } = useConfirm();
const { t, locale } = useI18n();

const FEELS = ['classic', 'modern', 'bold', 'friendly', 'premium'] as const;
const VOICES = ['friendly', 'respectful', 'professional', 'playful'] as const;
const PALETTES: [string, string][] = [
    ['#1D3A8A', '#FFD23F'],
    ['#7A1414', '#F2A007'],
    ['#0F766E', '#F59E0B'],
    ['#166534', '#FACC15'],
    ['#9D174D', '#FDE68A'],
    ['#111827', '#D4AF37'],
];
const HEX = /^#[0-9a-f]{6}$/i;

const { data, pending, error, refresh } = await useApiData<{ data: any }>('shop', 'shop');
const shop = computed(() => data.value?.data);
const canEdit = computed(() => auth.can('business'));

const form = reactive({ colors: ['#1D3A8A', '#FFD23F'] as string[], feel: 'modern' as string, voice: 'friendly' as string, tagline: '' });
function reset() {
    const b = shop.value?.brand ?? {};
    const colors = (b.colors ?? []).filter((c: string) => HEX.test(c));
    form.colors = [colors[0] ?? '#1D3A8A', colors[1] ?? '#FFD23F'];
    form.feel = (FEELS as readonly string[]).includes((b.feel ?? '').toLowerCase()) ? b.feel.toLowerCase() : 'modern';
    form.voice = (VOICES as readonly string[]).includes(b.voice) ? b.voice : 'friendly';
    form.tagline = b.tagline ?? '';
}
watch(shop, reset, { immediate: true });

const isSet = computed(() => !!shop.value?.logo_url && !!shop.value?.brand?.colors?.length);
watch([isSet, locale], ([set]) => emit('status', set ? ['st ok', t('settings.brand.statusSet')] : ['st warn', t('settings.brand.statusMissing')]), { immediate: true });

const changes = computed(() => {
    const b = shop.value?.brand ?? {};
    const next = { colors: form.colors.map((c) => c.toUpperCase()), feel: form.feel, voice: form.voice, tagline: form.tagline.trim() || null };
    const same =
        JSON.stringify((b.colors ?? []).map((c: string) => c.toUpperCase()).slice(0, 2)) === JSON.stringify(next.colors) &&
        (b.feel ?? '').toLowerCase() === next.feel &&
        (b.voice ?? 'friendly') === next.voice &&
        (b.tagline || null) === next.tagline;
    return same ? null : next;
});
watch(changes, (now) => emit('unsaved', !!now));

// ---- logo ---------------------------------------------------------------------------------------
const TYPES = ['image/png', 'image/jpeg', 'image/webp'];
const uploading = ref(false);
async function uploadLogo(files: FileList | null) {
    const file = files?.[0];
    if (!file) return;
    if (!TYPES.includes(file.type)) return toast.error(t('settings.brand.logo.wrongType'));
    if (file.size > 8 * 1024 * 1024) return toast.error(t('settings.brand.logo.tooBig'));
    uploading.value = true;
    try {
        const body = new FormData();
        body.append('file', file);
        body.append('kind', 'logo');
        await api('media', { method: 'POST', body });
        await Promise.all([refresh(), auth.load(true)]);
        toast.ok(t('settings.brand.logo.added'));
    } catch (e) {
        const err = toApiError(e);
        toast.error(err.field('file') || err.message);
    } finally {
        uploading.value = false;
    }
}
function pickLogo() {
    const input = document.createElement('input');
    input.type = 'file';
    input.accept = TYPES.join(',');
    input.onchange = () => uploadLogo(input.files);
    input.click();
}
async function removeLogo() {
    const ok = await confirm({ title: t('settings.brand.logo.removeTitle'), body: t('settings.brand.logo.removeBody'), confirm: t('settings.brand.logo.remove'), danger: true });
    if (!ok) return;
    uploading.value = true;
    try {
        const logos = (await api<{ data: { id: number }[] }>('media', { query: { kind: 'logo' } })).data;
        for (const m of logos) await api(`media/${m.id}`, { method: 'DELETE' });
        await Promise.all([refresh(), auth.load(true)]);
        toast.ok(t('settings.brand.logo.removed'));
    } catch (e) {
        toast.error(toApiError(e).message);
    } finally {
        uploading.value = false;
    }
}

// ---- colours from the logo ------------------------------------------------------------------------
// Reads the logo in the browser (it is served from our own origin) and keeps the two most used
// colours that are not near-white or near-transparent and differ clearly from each other.
const reading = ref(false);
async function coloursFromLogo() {
    const url = shop.value?.logo_url;
    if (!url) return;
    reading.value = true;
    try {
        const img = new Image();
        img.src = url;
        await img.decode();
        const n = 48;
        const canvas = document.createElement('canvas');
        canvas.width = n;
        canvas.height = n;
        const g = canvas.getContext('2d', { willReadFrequently: true })!;
        g.drawImage(img, 0, 0, n, n);
        const px = g.getImageData(0, 0, n, n).data;
        const buckets = new Map<number, { r: number; g: number; b: number; n: number }>();
        for (let i = 0; i < px.length; i += 4) {
            const [r, gg, b, a] = [px[i]!, px[i + 1]!, px[i + 2]!, px[i + 3]!];
            if (a < 160 || (r > 232 && gg > 232 && b > 232)) continue;
            const key = ((r >> 4) << 8) | ((gg >> 4) << 4) | (b >> 4);
            const cur = buckets.get(key) ?? { r: 0, g: 0, b: 0, n: 0 };
            buckets.set(key, { r: cur.r + r, g: cur.g + gg, b: cur.b + b, n: cur.n + 1 });
        }
        const colours = [...buckets.values()].map((c) => {
            const rgb = [c.r / c.n, c.g / c.n, c.b / c.n] as [number, number, number];
            const max = Math.max(...rgb);
            return { rgb, n: c.n, sat: max ? (max - Math.min(...rgb)) / max : 0 };
        });
        // Main colour: the most used one. Second colour: a clearly different one, where a vivid
        // accent beats a larger grey (greys are mostly blurred edges).
        const first = colours.sort((a, b) => b.n * (0.6 + a.sat) - a.n * (0.6 + b.sat))[0]?.rgb;
        if (!first) throw new Error('empty');
        const far = colours
            .filter((c) => Math.hypot(c.rgb[0] - first[0], c.rgb[1] - first[1], c.rgb[2] - first[2]) > 90)
            .sort((a, b) => b.n * (a.sat * a.sat + 0.03) - a.n * (b.sat * b.sat + 0.03))[0]?.rgb;
        const hex = (c: [number, number, number]) => '#' + c.map((v) => Math.round(v).toString(16).padStart(2, '0')).join('').toUpperCase();
        form.colors = [hex(first), far ? hex(far) : form.colors[1]!];
        toast.ok(t('settings.brand.colors.fromLogoDone'));
    } catch {
        toast.error(t('settings.brand.colors.fromLogoFail'));
    } finally {
        reading.value = false;
    }
}
function setColor(i: number, value: string) {
    const v = value.trim();
    if (HEX.test(v)) form.colors[i] = v.toUpperCase();
}

// ---- save -----------------------------------------------------------------------------------------
const busy = ref(false);
const errs = ref<Record<string, string | undefined>>({});
async function save() {
    if (!changes.value) return;
    errs.value = {};
    busy.value = true;
    try {
        const res = await api<{ data: any }>('shop', { method: 'PATCH', body: { brand: { ...(shop.value?.brand ?? {}), ...changes.value } } });
        data.value = res;
        if (auth.account) auth.set({ ...auth.account, shop: { ...auth.account.shop, ...res.data } });
        toast.ok(t('settings.brand.saved'));
    } catch (e) {
        const err = toApiError(e);
        if (Object.keys(err.errors).length) errs.value = { colors: err.field('brand.colors') || err.field('brand.colors.0') || err.field('brand.colors.1'), tagline: err.field('brand.tagline') };
        toast.error(err.message);
    } finally {
        busy.value = false;
    }
}
</script>

<template>
    <div class="fade">
        <LoadState v-if="!shop" :pending="pending" :error="error" :rows="8" @retry="refresh" />
        <form v-else class="brd" novalidate @submit.prevent="save">
            <p v-if="!canEdit" class="tx muted brd__ro">{{ t('settings.brand.readOnly') }}</p>
            <div class="brd__grid">
                <fieldset class="brd__controls" :disabled="!canEdit">
                    <p class="tx muted brd__intro">{{ t('settings.brand.intro') }}</p>

                    <!-- logo -->
                    <section class="brd__sec">
                        <h3 class="lm">{{ t('settings.brand.logo.title') }}</h3>
                        <div class="brd__logo">
                            <span class="brd__logoBox">
                                <img v-if="shop.logo_url" :src="shop.logo_url" :alt="t('settings.brand.logo.title')" />
                                <span v-else class="mt">{{ shop.initials }}</span>
                            </span>
                            <span class="brd__logoActs">
                                <span class="brd__row">
                                    <button type="button" class="btn bs sm" :disabled="uploading" @click="pickLogo">
                                        {{ uploading ? t('settings.brand.logo.uploading') : shop.logo_url ? t('settings.brand.logo.change') : t('settings.brand.logo.upload') }}
                                    </button>
                                    <button v-if="shop.logo_url" type="button" class="btn bg sm" :disabled="uploading" @click="removeLogo">{{ t('settings.brand.logo.remove') }}</button>
                                </span>
                                <span class="hint">{{ t('settings.brand.logo.hint') }}</span>
                            </span>
                        </div>
                    </section>

                    <!-- colours -->
                    <section class="brd__sec">
                        <h3 class="lm">{{ t('settings.brand.colors.title') }}</h3>
                        <div class="brd__colors">
                            <label v-for="(c, i) in form.colors" :key="i" class="brd__color">
                                <input type="color" :value="c" :aria-label="i === 0 ? t('settings.brand.colors.main') : t('settings.brand.colors.second')" @input="setColor(i, ($event.target as HTMLInputElement).value)" />
                                <span>
                                    <b>{{ i === 0 ? t('settings.brand.colors.main') : t('settings.brand.colors.second') }}</b>
                                    <input class="in brd__hex" :value="c" maxlength="7" spellcheck="false" :aria-label="t('settings.brand.colors.hexAria')" @change="setColor(i, ($event.target as HTMLInputElement).value)" />
                                </span>
                            </label>
                        </div>
                        <span v-if="errs.colors" class="err">{{ errs.colors }}</span>
                        <span class="brd__row">
                            <button v-if="shop.logo_url" type="button" class="btn bs sm" :disabled="reading" @click="coloursFromLogo">{{ t('settings.brand.colors.fromLogo') }}</button>
                            <span class="hint">{{ t('settings.brand.colors.presets') }}</span>
                            <button
                                v-for="p in PALETTES"
                                :key="p.join()"
                                type="button"
                                class="brd__pal"
                                :class="{ on: form.colors[0] === p[0] && form.colors[1] === p[1] }"
                                :aria-label="t('settings.brand.colors.presetAria', { a: p[0], b: p[1] })"
                                @click="form.colors = [...p]"
                            >
                                <i :style="{ background: p[0] }"></i><i :style="{ background: p[1] }"></i>
                            </button>
                        </span>
                    </section>

                    <!-- look -->
                    <section class="brd__sec">
                        <h3 class="lm">{{ t('settings.brand.feel.title') }}</h3>
                        <span class="hint">{{ t('settings.brand.feel.hint') }}</span>
                        <div class="brd__feels" role="radiogroup" :aria-label="t('settings.brand.feel.title')">
                            <button v-for="f in FEELS" :key="f" type="button" role="radio" class="brd__feel" :class="{ on: form.feel === f }" :aria-checked="form.feel === f" @click="form.feel = f">
                                <BrandSample :colors="form.colors" :feel="f" :name="shop.name" :logo="shop.logo_url" :initials="shop.initials" small />
                                <b>{{ t(`settings.brand.feel.options.${f}.n`) }}</b>
                                <span>{{ t(`settings.brand.feel.options.${f}.d`) }}</span>
                            </button>
                        </div>
                    </section>

                    <!-- voice -->
                    <section class="brd__sec">
                        <h3 class="lm">{{ t('settings.brand.voice.title') }}</h3>
                        <span class="hint">{{ t('settings.brand.voice.hint') }}</span>
                        <div class="brd__voices" role="radiogroup" :aria-label="t('settings.brand.voice.title')">
                            <button v-for="v in VOICES" :key="v" type="button" role="radio" class="brd__voice" :class="{ on: form.voice === v }" :aria-checked="form.voice === v" @click="form.voice = v">
                                <b>{{ t(`settings.brand.voice.options.${v}.n`) }}</b>
                                <span>“{{ t(`settings.brand.voice.options.${v}.ex`) }}”</span>
                            </button>
                        </div>
                    </section>

                    <!-- tagline -->
                    <section class="brd__sec">
                        <label class="lm" for="b-tag">{{ t('settings.brand.tagline.title') }}</label>
                        <input id="b-tag" v-model="form.tagline" class="in" maxlength="80" :placeholder="t('settings.brand.tagline.ph')" style="max-width: 460px" />
                        <span v-if="errs.tagline" class="err">{{ errs.tagline }}</span>
                        <span v-else class="hint">{{ t('settings.brand.tagline.hint') }}</span>
                    </section>
                </fieldset>

                <aside class="brd__preview">
                    <span class="lm">{{ t('settings.brand.preview.title') }}</span>
                    <BrandSample :colors="form.colors" :feel="form.feel" :name="shop.name" :tagline="form.tagline" :logo="shop.logo_url" :initials="shop.initials" />
                    <span class="hint">{{ t('settings.brand.preview.note') }}</span>
                </aside>
            </div>

            <div v-if="canEdit" class="savebar">
                <span class="tx muted">{{ changes ? t('settings.brand.unsaved') : t('settings.brand.allSaved') }}</span><span class="sp"></span>
                <button type="button" class="btn bg" :disabled="!changes || busy" @click="reset">{{ t('settings.brand.undo') }}</button>
                <button type="submit" class="btn bp" :disabled="!changes || busy">{{ busy ? t('settings.brand.saving') : t('settings.brand.save') }}</button>
            </div>
        </form>
    </div>
</template>

<style scoped>
.brd__ro {
    margin: 0;
    padding: 12px 22px;
    background: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
}
.brd__grid {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 280px;
    gap: 28px;
    padding: 20px 22px 24px;
    align-items: start;
}
.brd__controls {
    margin: 0;
    padding: 0;
    border: 0;
    min-width: 0;
    display: flex;
    flex-direction: column;
    gap: 26px;
}
.brd__intro {
    margin: 0;
}
.brd__sec {
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.brd__sec h3 {
    margin: 0;
}
.brd__row {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
}
.brd__logo {
    display: flex;
    align-items: center;
    gap: 16px;
}
.brd__logoBox {
    flex: 0 0 auto;
    width: 84px;
    height: 84px;
    border-radius: 14px;
    display: grid;
    place-items: center;
    background: #fff;
    box-shadow: inset 0 0 0 1px var(--line);
    overflow: hidden;
}
.brd__logoBox img {
    width: 100%;
    height: 100%;
    object-fit: contain;
}
.brd__logoActs {
    display: flex;
    flex-direction: column;
    gap: 6px;
}
.brd__colors {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
}
.brd__color {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 8px 12px 8px 8px;
    border: 1px solid var(--line);
    border-radius: 12px;
    background: #fff;
}
.brd__color input[type='color'] {
    width: 44px;
    height: 44px;
    padding: 0;
    border: 0;
    border-radius: 10px;
    background: none;
    cursor: pointer;
}
.brd__color > span {
    display: flex;
    flex-direction: column;
    gap: 4px;
}
.brd__color b {
    font: 600 12.5px/1.2 var(--f);
}
.brd__hex {
    width: 104px;
    height: 30px;
    font-family: var(--fm);
    font-size: 12.5px;
    text-transform: uppercase;
}
.brd__pal {
    display: inline-flex;
    padding: 3px;
    border: 1px solid var(--line);
    border-radius: 8px;
    background: #fff;
    cursor: pointer;
}
.brd__pal i {
    width: 16px;
    height: 22px;
}
.brd__pal i:first-child {
    border-radius: 5px 0 0 5px;
}
.brd__pal i:last-child {
    border-radius: 0 5px 5px 0;
}
.brd__pal.on {
    border-color: var(--ink);
    box-shadow: inset 0 0 0 1px var(--ink);
}
.brd__feels {
    display: grid;
    grid-template-columns: repeat(5, minmax(0, 1fr));
    gap: 10px;
}
.brd__feel,
.brd__voice {
    display: flex;
    flex-direction: column;
    gap: 4px;
    padding: 8px;
    border: 1px solid var(--line);
    border-radius: 12px;
    background: #fff;
    text-align: left;
    font: inherit;
    color: inherit;
    cursor: pointer;
}
.brd__feel :deep(.bsm) {
    margin-bottom: 4px;
}
.brd__feel b,
.brd__voice b {
    font: 600 13px/1.25 var(--f);
}
.brd__feel span,
.brd__voice span {
    font-size: 12px;
    line-height: 1.35;
    color: var(--ink-3);
}
.brd__feel.on,
.brd__voice.on {
    border-color: var(--ink);
    box-shadow: inset 0 0 0 1px var(--ink);
}
.brd__feel:focus-visible,
.brd__voice:focus-visible,
.brd__pal:focus-visible {
    outline: 2px solid var(--ink);
    outline-offset: 2px;
}
.brd__voices {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 10px;
}
.brd__voice {
    padding: 12px;
}
.brd__preview {
    position: sticky;
    top: 80px;
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.brd__controls:disabled .brd__feel,
.brd__controls:disabled .brd__voice,
.brd__controls:disabled .brd__pal {
    cursor: default;
}
.savebar {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 14px 22px;
    border-top: 1px solid #e2e8f0;
    background: #fff;
    position: sticky;
    bottom: 0;
}
@media (max-width: 1099px) {
    .brd__feels {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }
}
@media (max-width: 899px) {
    .brd__grid {
        grid-template-columns: minmax(0, 1fr);
    }
    .brd__preview {
        position: static;
        order: -1;
        max-width: 260px;
    }
}
@media (max-width: 640px) {
    .brd__grid {
        padding: 16px;
    }
    .brd__feels {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .brd__voices {
        grid-template-columns: minmax(0, 1fr);
    }
    .savebar {
        padding: 12px 16px;
    }
}
</style>
