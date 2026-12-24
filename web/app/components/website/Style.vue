<script setup lang="ts">
// Editor step "Colours and fonts": a main and a dark colour, a pair of fonts, corners and a light or dark page. Empty means
// the design's own. The preview shows every tap at once; Save keeps it.
import { COLOUR_PAIRS, FONT_PAIRS, SITE_FONTS, designColours, fontPairsHref, resolveDesign } from '~/utils/site-designs';

const props = defineProps<{ settings: any; brand: string[]; open: boolean; save: (site: Record<string, any>) => Promise<boolean> }>();
const emit = defineEmits<{ toggle: [] }>();
const { t } = useI18n();

const KEYS = ['accent', 'dark', 'fonts', 'corners', 'mode'] as const;
type Look = Record<(typeof KEYS)[number], string | null>;
const look = (): Look => Object.fromEntries(KEYS.map((k) => [k, props.settings?.custom?.[k] ?? null])) as Look;
const { form, dirty, saving, save } = useSiteForm(() => props.settings, look, (f) => props.save({ custom: { ...f } }));
useLookDraft('style', () => ({ ...form.value }) as any);

// the open step asks for the sample fonts, nothing before that
useHead(() => ({ link: props.open ? [{ key: 'font-pairs', rel: 'stylesheet', href: fontPairsHref() }] : [] }));

const own = computed(() => designColours(props.settings?.template ?? 'counsel'));
// what the design itself has: marked until the owner picks another, and picking it again goes back to the design
const base = computed(() => {
    const { radius, dark } = resolveDesign(props.settings?.template).theme;
    return { corners: radius <= 3 ? 'square' : radius < 14 ? 'soft' : 'round', mode: dark ? 'dark' : 'light' };
});
const has = (k: 'corners' | 'mode', v: string) => (form.value[k] ?? base.value[k]) === v;
const pick = (k: 'corners' | 'mode', v: string) => (form.value[k] = base.value[k] === v ? null : v);
const isHex = (c: unknown): c is string => typeof c === 'string' && /^#[0-9a-f]{6}$/i.test(c);
const pairs = computed(() => {
    const mine = props.brand.filter(isHex).slice(0, 2).map((c) => [c.toLowerCase(), own.value[0]] as const);
    return [...mine, ...COLOUR_PAIRS];
});
const samePair = (p: readonly [string, string]) => form.value.accent === p[0] && form.value.dark === p[1];
const setPair = (p: readonly [string, string] | null) => Object.assign(form.value, { accent: p?.[0] ?? null, dark: p?.[1] ?? null });
const changed = computed(() => KEYS.some((k) => form.value[k]));
const reset = () => KEYS.forEach((k) => (form.value[k] = null));
const typed = (k: 'accent' | 'dark', v: string) => {
    const c = v.trim().startsWith('#') ? v.trim() : `#${v.trim()}`;
    if (isHex(c)) form.value[k] = c.toLowerCase();
};
</script>

<template>
    <WebsiteSection :title="t('website.style.title')" :sub="t('website.style.sub')" icon="M12 3a9 9 0 1 0 0 18c1 0 1.500-.700 1.500-1.500 0-1.100-.900-1.500-.900-2.500 0-.800.700-1.500 1.500-1.500H16a5 5 0 0 0 5-5c0-4.100-4-7.500-9-7.500z" :open="props.open" :done="changed" :dirty="dirty" :saving="saving" @toggle="emit('toggle')" @save="save">
        <div class="wy">
            <b class="o-h3">{{ t('website.style.colours') }}</b>
            <div class="wy__pairs" role="group" :aria-label="t('website.style.colours')">
                <button type="button" class="wy__own" :class="{ on: !form.accent && !form.dark }" :aria-pressed="!form.accent && !form.dark" @click="setPair(null)"><i :style="{ '--a': own[1], '--b': own[0] }"></i>{{ t('website.style.own') }}</button>
                <button v-for="p in pairs" :key="p.join()" type="button" :class="{ on: samePair(p) }" :aria-pressed="samePair(p)" :aria-label="p[0]" @click="setPair(p)"><i :style="{ '--a': p[0], '--b': p[1] }"></i></button>
            </div>
            <div class="wy__cols">
                <label v-for="k in ['accent', 'dark'] as const" :key="k" class="wy__hex">
                    <input type="color" :value="form[k] ?? (k === 'accent' ? own[1] : own[0])" :aria-label="t(`website.style.${k}`)" @input="form[k] = ($event.target as HTMLInputElement).value" />
                    <span><b>{{ t(`website.style.${k}`) }}</b><small>{{ t(`website.style.${k}Hint`) }}</small></span>
                    <input class="o-input" maxlength="7" spellcheck="false" :value="form[k] ?? (k === 'accent' ? own[1] : own[0])" :aria-label="t(`website.style.${k}`)" @change="typed(k, ($event.target as HTMLInputElement).value)" />
                </label>
            </div>
            <p class="o-small">{{ t('website.style.safe') }}</p>
        </div>

        <div class="wy">
            <b class="o-h3">{{ t('website.style.fonts') }}</b>
            <div class="wy__fonts" role="group" :aria-label="t('website.style.fonts')">
                <button type="button" :class="{ on: !form.fonts }" :aria-pressed="!form.fonts" @click="form.fonts = null"><b>Aa</b><small>{{ t('website.style.own') }}</small></button>
                <button v-for="(p, k) in FONT_PAIRS" :key="k" type="button" :class="{ on: form.fonts === k }" :aria-pressed="form.fonts === k" @click="form.fonts = String(k)"><b :style="{ fontFamily: SITE_FONTS[p.display].css, textTransform: p.caps ? 'uppercase' : undefined }">Aa अ</b><small>{{ t(`website.style.font.${k}`) }}</small></button>
            </div>
        </div>

        <div class="wy__two">
            <div class="wy">
                <b class="o-h3">{{ t('website.style.corners') }}</b>
                <div class="wy__seg three" role="group" :aria-label="t('website.style.corners')">
                    <button v-for="k in ['square', 'soft', 'round'] as const" :key="k" type="button" :class="{ on: has('corners', k) }" :aria-pressed="has('corners', k)" @click="pick('corners', k)"><i :class="k"></i>{{ t(`website.style.corner.${k}`) }}</button>
                </div>
            </div>
            <div class="wy">
                <b class="o-h3">{{ t('website.style.page') }}</b>
                <div class="wy__seg" role="group" :aria-label="t('website.style.page')">
                    <button v-for="k in ['light', 'dark'] as const" :key="k" type="button" :class="{ on: has('mode', k) }" :aria-pressed="has('mode', k)" @click="pick('mode', k)"><i class="pg" :class="`pg-${k}`"></i>{{ t(`website.style.mode.${k}`) }}</button>
                </div>
            </div>
        </div>
        <button v-if="changed" type="button" class="btn bg md wy__reset" @click="reset">{{ t('website.style.reset') }}</button>
    </WebsiteSection>
</template>

<style scoped>
.wy { display: grid; gap: 12px; align-content: start; min-width: 0; }
.wy button { font-family: var(--f); cursor: pointer; }
.wy button:focus-visible { outline: 2px solid var(--ink); outline-offset: 3px; }
.wy__pairs { display: flex; flex-wrap: wrap; gap: 9px; }
.wy__pairs button { display: inline-flex; align-items: center; gap: 9px; height: 46px; padding: 4px; border: 1px solid var(--line-2); border-radius: 99px; background: #fff; color: var(--ink); font: 600 14px/1 var(--f); }
.wy__pairs .wy__own { padding-right: 16px; }
.wy__pairs button.on { border-color: var(--ink); box-shadow: 0 0 0 2px var(--ink); }
.wy__pairs i { width: 36px; height: 36px; border-radius: 50%; background: linear-gradient(135deg, var(--a) 50%, var(--b) 50%); }
.wy__cols { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 320px), 1fr)); gap: 10px; }
.wy__two { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 250px), 1fr)); gap: 12px 16px; }
.wy__hex { display: grid; grid-template-columns: 44px minmax(0, 1fr) 108px; align-items: center; gap: 12px; padding: 10px; border: 1px solid var(--line); border-radius: 14px; }
.wy__hex input[type='color'] { width: 44px; height: 44px; padding: 0; border: 0; border-radius: 10px; background: none; cursor: pointer; }
.wy__hex input[type='color']::-webkit-color-swatch-wrapper { padding: 0; }
.wy__hex input[type='color']::-webkit-color-swatch { border: 1px solid rgba(15, 23, 42, .15); border-radius: 10px; }
.wy__hex b { display: block; font: 600 14.5px/1.3 var(--f); }
.wy__hex small { font: 400 13px/1.35 var(--f); color: var(--ink-3); }
.wy__hex .o-input { height: 42px; padding: 0 10px; font-size: 15px; }
.wy__fonts { display: grid; grid-template-columns: repeat(auto-fill, minmax(98px, 1fr)); gap: 9px; }
.wy__fonts button { display: grid; justify-items: center; align-content: center; gap: 7px; min-height: 86px; padding: 10px 6px; border: 1px solid var(--line-2); border-radius: 14px; background: #fff; color: var(--ink); }
.wy__fonts button.on { border-color: var(--ink); box-shadow: 0 0 0 2px var(--ink); }
.wy__fonts b { font-size: 25px; font-weight: 600; line-height: 1.15; white-space: nowrap; }
.wy__fonts small { font: 500 13px/1.2 var(--f); color: var(--ink-2); }
.wy__seg { display: grid; grid-template-columns: repeat(2, 1fr); gap: 8px; }
.wy__seg.three { grid-template-columns: repeat(3, 1fr); }
.wy__seg button { display: grid; justify-items: center; gap: 8px; padding: 13px 6px 11px; border: 1px solid var(--line-2); border-radius: 14px; background: #fff; color: var(--ink-2); font: 500 13.500px/1.2 var(--f); }
.wy__seg button.on { border-color: var(--ink); box-shadow: 0 0 0 2px var(--ink); color: var(--ink); font-weight: 600; }
.wy__seg i { width: 38px; height: 26px; border: 2px solid var(--ink); }
.wy__seg .soft { border-radius: 6px; }
.wy__seg .round { border-radius: 13px; }
.wy__seg .pg { border: 1px solid var(--line-2); border-radius: 6px; background: linear-gradient(#0f172a, #0f172a) 7px 7px / 18px 3px no-repeat, #fff; }
.wy__seg .pg.pg-dark { background: linear-gradient(#fff, #fff) 7px 7px / 18px 3px no-repeat, #0f172a; }
.wy__reset { align-self: flex-start; margin-left: -14px; }
</style>
