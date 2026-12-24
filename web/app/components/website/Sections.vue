<script setup lang="ts">
// Editor step "Sections": every part of the website in order. An owner can move, hide and rename them, choose a layout, a
// background and a photo, and add sections of their own. What is inside a section is edited in its own step (`GO`).
import { designBase } from '~/utils/site-designs';
import { useSiteCopy } from '~/utils/site';
import { LAYOUT_SECTIONS, SECTION_LOOKS, SECTION_PHOTOS, SECTION_WORDS, boasts, isOwn, siteSections, type SectionChange, type SectionKey } from '~/utils/site-sections';
import { SITE_WORD_KEYS, type SiteWordKey } from '~/utils/site-words';
import type { PickedPhoto } from './PhotoPick.vue';

const props = defineProps<{ settings: any; preview: any; open: boolean; save: (site: Record<string, any>) => Promise<boolean> }>();
const emit = defineEmits<{ toggle: [] }>();
const { t } = useI18n();
const studio = useWebsiteStudio();
const MAX_OWN = 6;

interface Row {
    key: string;
    on: boolean;
    title: string;
    text: string;
    look: string | null;
    tone: string | null;
    photo: PickedPhoto;
    button: string;
    link: string;
}
const base = computed(() => designBase(props.settings?.template));
const blank = (key: string): Row => ({ key, on: true, title: '', text: '', look: null, tone: null, photo: null, button: '', link: 'main' });
function rows(): Row[] {
    const saved: any[] = props.settings?.custom?.sections ?? [];
    const shown: SectionChange[] = props.preview?.custom?.sections ?? [];
    return siteSections(base.value, { sections: saved }, true).map(({ key }) => {
        const c = saved.find((x) => x.key === key);
        const url = shown.find((x) => x.key === key)?.photo;
        return { ...blank(key), on: c?.on !== false, title: c?.title ?? '', text: c?.text ?? '', look: c?.look ?? null, tone: c?.tone ?? null, photo: c?.photo_id === 0 ? false : c?.photo_id && url ? { id: c.photo_id, url } : null, button: c?.button ?? '', link: c?.link ?? 'main' };
    });
}
/** One row as it is saved, without what follows the design. */
const change = (x: Row) => ({
    key: x.key,
    ...(x.on ? {} : { on: false }),
    ...(x.title.trim() ? { title: x.title.trim() } : {}),
    ...(x.text.trim() ? { text: x.text.trim() } : {}),
    ...(x.look ? { look: x.look } : {}),
    ...(x.tone ? { tone: x.tone } : {}),
    ...(isOwn(x.key) && x.button.trim() ? { button: x.button.trim(), link: x.link.trim() || 'main' } : {}),
});
/** Nothing to keep when the list is the design's own. */
const plain = (list: Row[]) => list.map((x) => x.key).join() === LAYOUT_SECTIONS[base.value].map((x) => x.key).join() && list.every((x) => Object.keys(change(x)).length === 1 && x.photo === null);

const { form, dirty, saving, save } = useSiteForm(
    () => [props.settings, props.preview],
    () => ({ list: rows() }),
    (f) => props.save({ custom: { sections: plain(f.list) ? null : f.list.map((x) => ({ ...change(x), ...(x.photo === null ? {} : { photo_id: x.photo ? x.photo.id : 0 }) })) } }),
);
useLookDraft('sections', () => ({ sections: form.value.list.map((x) => ({ ...change(x), ...(x.photo === null ? {} : { photo: x.photo ? x.photo.url : false }) })) as SectionChange[] }));

/* names and state of each section */
const words = computed(() => useSiteCopy(props.preview, {}, Object.fromEntries(SITE_WORD_KEYS.map((k) => [k, k])) as Record<string, SiteWordKey>));
const name = (x: Row) => (isOwn(x.key) ? x.title.trim() || t('website.sections.ownNew') : t(`website.sections.names.${x.key}`));
const says = (x: Row) => {
    const w = SECTION_WORDS[x.key as SectionKey]?.title;
    return x.title.trim() || (w ? words.value(w) : '');
};
const p = computed(() => props.preview ?? {});
const filled = computed<Record<string, boolean>>(() => ({
    about: !!p.value.about, products: !!p.value.products?.length, services: !!p.value.services?.length, trade: !!(p.value.people?.length || p.value.rates?.length || p.value.legal?.rera?.length), why: !!p.value.highlights?.length,
    photos: (p.value.gallery?.length ?? 0) >= 3, steps: !!p.value.steps?.length, reviews: !!p.value.reviews?.length, faq: true, ask: p.value.show_enquiry !== false, visit: true,
}));
const canTrade = computed(() => props.settings?.rules?.people || props.settings?.rules?.rates || props.settings?.rules?.rera);
const list = computed(() => form.value.list.filter((x) => x.key !== 'trade' || canTrade.value));
const line = (x: Row) => (!x.on ? t('website.sections.hidden') : !isOwn(x.key) && !filled.value[x.key] ? t(x.key === 'photos' ? 'website.sections.emptyPhotos' : 'website.sections.empty') : isOwn(x.key) ? t('website.sections.ownLine') : says(x));
const GO: Record<string, string> = { about: 'basics', products: 'products', services: 'products', why: 'highlights', photos: 'photos', steps: 'steps', reviews: 'enquiry', faq: 'faqs', ask: 'enquiry', visit: 'basics' };
const goTo = (key: string) => (key === 'trade' ? (props.settings?.rules?.rera ? 'legal' : 'clinic') : GO[key]!);
const rowOf = (key: string) => LAYOUT_SECTIONS[base.value].find((x) => x.key === key);
const looks = (key: string) => SECTION_LOOKS[isOwn(key) ? 'own' : key] ?? [];
const lookOf = (x: Row) => x.look ?? (isOwn(x.key) ? 'split' : rowOf(x.key)?.look) ?? null;
const toneOf = (x: Row) => x.tone ?? (isOwn(x.key) ? 'plain' : (rowOf(x.key)?.tone ?? 'plain'));
const hasPhoto = (x: Row) => SECTION_PHOTOS.includes(isOwn(x.key) ? 'own' : x.key) && !(x.key === 'about' && lookOf(x) === 'statement') && !(x.key === 'services' && !['rows', 'prices'].includes(lookOf(x) ?? ''));
const warn = (x: Row) => props.settings?.rules?.reviews === false && boasts(`${x.title} ${x.text}`);

/* one row open at a time; the preview goes to it */
const opened = ref<string | null>(null);
const ANCHOR: Record<string, string> = { trade: 'people', ask: 'enquire' };
function toggle(x: Row) {
    opened.value = opened.value === x.key ? null : x.key;
    studio.show.value = opened.value && x.on ? (ANCHOR[x.key] ?? x.key) : null;
}
watch(() => props.open, (o) => !o && (studio.show.value = null));

/* order: buttons, or drag by the handle */
function step(key: string, dir: -1 | 1) {
    const all = form.value.list;
    const i = all.findIndex((x) => x.key === key);
    let j = i + dir;
    if (all[j]?.key === 'trade' && !canTrade.value) j += dir;
    if (j >= 0 && j < all.length) all.splice(j, 0, all.splice(i, 1)[0]!);
}
const held = ref<string | null>(null);
function over(key: string) {
    if (!held.value || held.value === key) return;
    const all = form.value.list;
    all.splice(all.findIndex((x) => x.key === key), 0, all.splice(all.findIndex((x) => x.key === held.value), 1)[0]!);
}

const owned = computed(() => form.value.list.filter((x) => isOwn(x.key)).length);
function add() {
    const key = `own_${Math.random().toString(36).slice(2, 8)}`;
    const at = form.value.list.findIndex((x) => x.key === 'faq');
    form.value.list.splice(at < 0 ? form.value.list.length : at, 0, blank(key));
    opened.value = key;
    studio.show.value = key;
    nextTick(() => document.getElementById(`sec-${key}`)?.scrollIntoView({ behavior: 'smooth', block: 'start' }));
}
function drop(key: string) {
    form.value.list = form.value.list.filter((x) => x.key !== key);
}
const reset = () => (form.value.list = LAYOUT_SECTIONS[base.value].map((x) => blank(x.key)));
const LINKS = ['main', 'products', 'services', 'photos', 'faq', 'visit', 'enquire'];
</script>

<template>
    <WebsiteSection :title="t('website.sections.title')" :sub="t('website.sections.sub')" icon="M4 5h16v4H4zM4 11h16v3H4zM4 16h16v3H4z" :open="props.open" :done="!plain(form.list)" :dirty="dirty" :saving="saving" @toggle="emit('toggle')" @save="save">
        <p class="o-small">{{ t('website.sections.hint') }}</p>
        <ul class="sc" @dragover.prevent>
            <li v-for="(x, i) in list" :id="`sec-${x.key}`" :key="x.key" class="sc__row" :class="{ open: opened === x.key, off: !x.on, held: held === x.key }" @dragenter="over(x.key)" @dragend="held = null">
                <div class="sc__head">
                    <span class="sc__grip" draggable="true" aria-hidden="true" @dragstart="held = x.key"><i></i></span>
                    <button type="button" class="sc__name" :aria-expanded="opened === x.key" @click="toggle(x)">
                        <b>{{ name(x) }}</b><small>{{ line(x) }}</small>
                    </button>
                    <div class="sc__move">
                        <button type="button" :disabled="i === 0" :aria-label="`${t('website.products.up')}: ${name(x)}`" @click="step(x.key, -1)"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 15l6-6 6 6" /></svg></button>
                        <button type="button" :disabled="i === list.length - 1" :aria-label="`${t('website.products.down')}: ${name(x)}`" @click="step(x.key, 1)"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9l6 6 6-6" /></svg></button>
                    </div>
                    <label v-if="x.key !== 'trade'" class="sc__on"><input v-model="x.on" type="checkbox" role="switch" :aria-label="`${t('website.sections.show')}: ${name(x)}`" /><i aria-hidden="true"></i></label>
                    <span v-else class="sc__lock" :title="t('website.sections.locked')"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 11V8a5 5 0 0 1 10 0v3M6 11h12v9H6z" /></svg></span>
                </div>

                <div v-if="opened === x.key" class="sc__edit">
                    <template v-if="isOwn(x.key)">
                        <label class="o-field"><span>{{ t('website.sections.titleF') }}</span><input v-model="x.title" class="o-input" maxlength="80" :placeholder="t('website.sections.ownTitlePh')" /></label>
                        <label class="o-field"><span>{{ t('website.sections.words') }}</span><textarea v-model="x.text" class="o-input" rows="4" maxlength="1200" :placeholder="t('website.sections.ownTextPh')"></textarea></label>
                    </template>
                    <template v-else>
                        <label v-if="SECTION_WORDS[x.key as SectionKey].title" class="o-field"><span>{{ t('website.sections.titleF') }}</span><input v-model="x.title" class="o-input" maxlength="80" :placeholder="says({ ...x, title: '' })" /></label>
                        <label v-if="SECTION_WORDS[x.key as SectionKey].text" class="o-field"><span>{{ t('website.sections.note') }}</span><input v-model="x.text" class="o-input" maxlength="200" :placeholder="words(SECTION_WORDS[x.key as SectionKey].text!)" /></label>
                    </template>
                    <p v-if="warn(x)" class="o-banner amber">{{ t('website.first.boast') }}</p>
                    <div v-if="looks(x.key).length" class="sc__pick" role="group" :aria-label="t('website.sections.layout')">
                        <b>{{ t('website.sections.layout') }}</b>
                        <button v-for="k in looks(x.key)" :key="k" type="button" :class="{ on: lookOf(x) === k }" :aria-pressed="lookOf(x) === k" @click="x.look = k">{{ t(`website.sections.looks.${isOwn(x.key) ? 'own' : x.key}.${k}`) }}</button>
                    </div>
                    <div v-if="x.key !== 'visit'" class="sc__pick" role="group" :aria-label="t('website.sections.back')">
                        <b>{{ t('website.sections.back') }}</b>
                        <button v-for="k in ['plain', 'soft', 'night']" :key="k" type="button" :class="{ on: toneOf(x) === k }" :aria-pressed="toneOf(x) === k" @click="x.tone = k"><i :class="k"></i>{{ t(`website.sections.tones.${k}`) }}</button>
                    </div>
                    <div v-if="hasPhoto(x)" class="sc__photo">
                        <b>{{ t('website.sections.photo') }}</b>
                        <WebsitePhotoPick v-model="x.photo" :none="['why', 'ask'].includes(x.key)" />
                    </div>
                    <div v-if="isOwn(x.key)" class="sc__two">
                        <label class="o-field"><span>{{ t('website.sections.button') }}</span><input v-model="x.button" class="o-input" maxlength="40" :placeholder="t('website.sections.buttonPh')" /></label>
                        <label class="o-field">
                            <span>{{ t('website.sections.goes') }}</span>
                            <select class="o-input" :value="LINKS.includes(x.link) ? x.link : 'web'" @change="x.link = ($event.target as HTMLSelectElement).value === 'web' ? 'https://' : ($event.target as HTMLSelectElement).value">
                                <option v-for="k in [...LINKS, 'web']" :key="k" :value="k">{{ t(`website.sections.links.${k}`) }}</option>
                            </select>
                        </label>
                        <label v-if="!LINKS.includes(x.link)" class="o-field wide"><span>{{ t('website.sections.address') }}</span><input v-model="x.link" class="o-input" type="url" maxlength="300" placeholder="https://" /></label>
                    </div>
                    <div class="sc__end">
                        <button v-if="!isOwn(x.key)" type="button" class="btn soft md" @click="studio.go(goTo(x.key))">{{ t('website.sections.edit') }}<svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6" /></svg></button>
                        <button v-else type="button" class="btn bg md del" @click="drop(x.key)">{{ t('website.sections.remove') }}</button>
                    </div>
                </div>
            </li>
        </ul>
        <div class="sc__foot">
            <button v-if="owned < MAX_OWN" type="button" class="btn soft xl" @click="add">+ {{ t('website.sections.add') }}</button>
            <button v-if="!plain(form.list)" type="button" class="btn bg xl" @click="reset">{{ t('website.sections.reset') }}</button>
        </div>
    </WebsiteSection>
</template>

<style scoped>
.sc { display: grid; gap: 8px; margin: 0; padding: 0; list-style: none; }
.sc__row { scroll-margin-top: 20px; border: 1px solid var(--line); border-radius: 14px; background: #fff; transition: border-color .15s, box-shadow .15s; }
.sc__row.open { border-color: var(--ink); box-shadow: 0 0 0 1px var(--ink); }
.sc__row.off { background: #f8fafc; }
.sc__row.off .sc__name { opacity: .55; }
.sc__row.held { opacity: .45; }
.sc__head { display: flex; align-items: center; gap: 6px; min-height: 62px; padding: 0 14px 0 4px; }
.sc__grip { flex: none; display: grid; place-items: center; width: 30px; height: 46px; cursor: grab; }
.sc__grip i { width: 10px; height: 18px; background: radial-gradient(circle, #94a3b8 1.6px, transparent 2px) 0 0 / 5px 6px; }
.sc__name { flex: 1; min-width: 0; display: grid; gap: 2px; padding: 10px 0; border: 0; background: none; text-align: left; color: var(--ink); cursor: pointer; }
.sc__name b { font: 600 15.5px/1.3 var(--f); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.sc__name small { font: 400 13.5px/1.35 var(--f); color: var(--ink-3); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.sc__move { flex: none; display: flex; }
.sc__move button { display: grid; place-items: center; width: 36px; height: 44px; border: 0; border-radius: 9px; background: none; color: var(--ink-2); cursor: pointer; }
.sc__move button:hover { background: var(--sunk); }
.sc__move button:disabled { opacity: .25; cursor: default; background: none; }
.sc__move svg, .sc__lock svg { width: 20px; fill: none; stroke: currentColor; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }
.sc__on { flex: none; position: relative; display: grid; place-items: center; width: 46px; height: 44px; cursor: pointer; }
.sc__on input { position: absolute; opacity: 0; width: 1px; height: 1px; }
.sc__on i { position: relative; width: 44px; height: 26px; border-radius: 99px; background: #cbd5e1; transition: background .15s; }
.sc__on i::after { content: ''; position: absolute; left: 3px; top: 3px; width: 20px; height: 20px; border-radius: 50%; background: #fff; box-shadow: 0 1px 3px rgba(0, 0, 0, .25); transition: transform .18s var(--ease); }
.sc__on input:checked + i { background: var(--o-green); }
.sc__on input:checked + i::after { transform: translateX(18px); }
.sc__on input:focus-visible + i, .sc button:focus-visible { outline: 2px solid var(--ink); outline-offset: 2px; }
.sc__lock { flex: none; display: grid; place-items: center; width: 46px; color: var(--ink-3); }
.sc__edit { display: grid; gap: 16px; padding: 6px 16px 16px; }
.sc__pick { display: flex; flex-wrap: wrap; gap: 8px; }
.sc__pick b, .sc__photo > b { flex: 1 1 100%; font: 600 14px/1.3 var(--f); }
.sc__photo { display: grid; gap: 8px; }
.sc__pick button { display: inline-flex; align-items: center; gap: 8px; min-height: 42px; padding: 6px 14px; border: 1px solid var(--line-2); border-radius: 11px; background: #fff; color: var(--ink-2); font: 500 14px/1.2 var(--f); cursor: pointer; }
.sc__pick button.on { border-color: var(--ink); box-shadow: 0 0 0 1.5px var(--ink); color: var(--ink); font-weight: 600; }
.sc__pick i { width: 20px; height: 20px; border: 1px solid var(--line-2); border-radius: 6px; background: #fff; }
.sc__pick i.soft { background: #e8edf4; }
.sc__pick i.night { background: #0f172a; }
.sc__two { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 200px), 1fr)); gap: 14px; }
.sc__two .wide { grid-column: 1 / -1; }
.sc__end { display: flex; }
.sc__end .i { width: 18px; height: 18px; }
.sc__end .del { color: #b91c1c; }
.sc__foot { display: flex; flex-wrap: wrap; gap: 10px; }
@media (max-width: 899px) {
    .sc__row { scroll-margin-top: 126px; }
    .sc__grip { display: none; }
    .sc__head { padding: 0 10px 0 14px; gap: 2px; }
    .sc__edit { padding: 6px 14px 14px; }
    .sc__foot .btn { flex: 1 1 100%; }
}
</style>
