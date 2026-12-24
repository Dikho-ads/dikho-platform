<script setup lang="ts">
// Editor step "First screen": the big line, the line under it, the photo, the main button and what stands beside it. Empty
// fields show the words the design would use.
import { designBase } from '~/utils/site-designs';
import { siteHero } from '~/utils/site-hooks';
import { HEADER_OVER, boasts } from '~/utils/site-sections';
import { TYPE_PHOTOS, photoOf } from '~/utils/site-photos';
import { useSiteCopy } from '~/utils/site';
import { SITE_WORD_KEYS, type SiteWordKey } from '~/utils/site-words';

const props = defineProps<{ settings: any; preview: any; open: boolean; save: (site: Record<string, any>) => Promise<boolean> }>();
const emit = defineEmits<{ toggle: []; changed: [] }>();
const { t } = useI18n();
const api = useApi();
const toast = useToast();

const { form, dirty, saving, save } = useSiteForm(
    () => props.settings,
    () => {
        const { hero = {}, button = {} } = props.settings?.custom ?? {};
        return { title: hero.title ?? '', text: hero.text ?? '', second: hero.second ?? '', facts: hero.facts !== false, line: hero.line !== false, btn: button.text ?? '', short: button.short ?? '', to: button.to ?? '' };
    },
    (f) => props.save({ custom: parts(f) }),
);
const parts = (f: { title: string; text: string; second: string; facts: boolean; line: boolean; btn: string; short: string; to: string }) => ({
    hero: { title: f.title.trim() || null, text: f.text.trim() || null, second: f.second || null, facts: f.facts, line: f.line },
    button: { text: f.btn.trim() || null, short: f.short.trim() || null, to: f.to || null },
});
useLookDraft('first', () => parts(form.value) as any);

// what the website says when a field is empty
const usual = computed(() => (props.preview ? siteHero({ ...props.preview, custom: null }) : { big: '', small: '' }));
const words = computed(() => useSiteCopy(props.preview, {}, Object.fromEntries(SITE_WORD_KEYS.map((k) => [k, k])) as Record<string, SiteWordKey>));
const over = computed(() => HEADER_OVER.includes(designBase(props.settings?.template)));
const warn = computed(() => props.settings?.rules?.reviews === false && boasts(`${form.value.title} ${form.value.text}`));
const ways = computed(() => [
    ...(props.preview?.contact?.whatsapp_link ? ['whatsapp'] : []),
    ...(props.preview?.contact?.tel_link ? ['call'] : []),
    ...(props.preview?.show_enquiry !== false ? ['form'] : []),
]);

/* the photo saves at once, like in Photos */
const photo = computed(() => props.preview?.cover_url ?? (props.preview ? photoOf((TYPE_PHOTOS[props.preview.type?.key] ?? TYPE_PHOTOS.other!)[0]!).src : null));
const input = ref<HTMLInputElement | null>(null);
const busy = ref(false);
async function upload(files: FileList | null) {
    const file = files?.[0];
    if (!file) return;
    if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) return toast.error(t('website.photos.badType'));
    if (file.size > 8 * 1024 * 1024) return toast.error(t('website.photos.tooBig'));
    busy.value = true;
    const body = new FormData();
    body.append('file', file);
    body.append('kind', 'cover');
    try {
        await api('media', { method: 'POST', body });
        emit('changed');
        toast.ok(t('website.edit.saved'));
    } catch (e: any) {
        toast.error(e.message);
    }
    busy.value = false;
}
</script>

<template>
    <WebsiteSection :title="t('website.first.title')" :sub="t('website.first.sub')" icon="M4 5h16v14H4zM4 15l4-4 4 4 3-3 5 5M8.500 9h.01" :open="props.open" :done="!!(form.title || form.text || form.btn || props.preview?.cover_url)" :dirty="dirty" :saving="saving" @toggle="emit('toggle')" @save="save">
        <div class="fs__photo">
            <img v-if="photo" :src="photo" alt="" />
            <div>
                <b class="o-h3">{{ t('website.first.photo') }}</b>
                <p class="o-small">{{ t(props.preview?.cover_url ? 'website.first.photoYours' : 'website.first.photoSample') }}</p>
                <button type="button" class="btn soft md" :disabled="busy" @click="input?.click()">{{ busy ? t('website.photos.uploading') : t('website.first.change') }}</button>
                <input ref="input" type="file" accept="image/jpeg,image/png,image/webp" hidden @change="upload(($event.target as HTMLInputElement).files)" />
            </div>
        </div>
        <label class="o-field"><span>{{ t('website.first.big') }}</span><input v-model="form.title" class="o-input" maxlength="80" :placeholder="usual.big" /></label>
        <label class="o-field"><span>{{ t('website.first.small') }}</span><textarea v-model="form.text" class="o-input" rows="2" maxlength="160" :placeholder="usual.small"></textarea></label>
        <p v-if="warn" class="o-banner amber">{{ t('website.first.boast') }}</p>

        <hr class="o-divider" />
        <div>
            <b class="o-h3">{{ t('website.first.button') }}</b>
            <p class="o-small">{{ t('website.first.buttonHint') }}</p>
        </div>
        <div class="fs__ways" role="group" :aria-label="t('website.first.button')">
            <button v-for="w in ways" :key="w" type="button" :class="{ on: (form.to || ways[0]) === w }" :aria-pressed="(form.to || ways[0]) === w" @click="form.to = w === ways[0] ? '' : w">{{ t(`website.first.to.${w}`) }}</button>
        </div>
        <div class="fs__two">
            <label class="o-field"><span>{{ t('website.first.btn') }}</span><input v-model="form.btn" class="o-input" maxlength="40" :placeholder="words('cta')" /></label>
            <label class="o-field"><span>{{ t('website.first.short') }}</span><input v-model="form.short" class="o-input" maxlength="18" :placeholder="words('ctaHead')" /></label>
        </div>
        <label class="o-field">
            <span>{{ t('website.first.second') }}</span>
            <select v-model="form.second" class="o-input">
                <option value="">{{ t('website.first.seconds.auto') }}</option>
                <option v-for="k in ['products', 'services', 'call', 'visit', 'none']" :key="k" :value="k">{{ t(`website.first.seconds.${k}`) }}</option>
            </select>
        </label>
        <WebsiteToggle v-model="form.facts" :label="t('website.first.facts')" :hint="t('website.first.factsHint')" />
        <WebsiteToggle v-if="!over" v-model="form.line" :label="t('website.first.line')" :hint="t('website.first.lineHint')" />
    </WebsiteSection>
</template>

<style scoped>
.fs__photo { display: flex; align-items: center; gap: 16px; }
.fs__photo img { flex: none; width: 168px; aspect-ratio: 16 / 10; border-radius: 12px; object-fit: cover; }
.fs__photo > div { display: grid; justify-items: start; gap: 5px; min-width: 0; }
.fs__photo .btn { margin-top: 6px; }
.fs__two { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 220px), 1fr)); gap: 14px; }
.fs__ways { display: grid; grid-auto-flow: column; grid-auto-columns: 1fr; gap: 8px; }
.fs__ways button { min-height: 48px; padding: 6px 10px; border: 1px solid var(--line-2); border-radius: 12px; background: #fff; color: var(--ink-2); font: 500 14.500px/1.2 var(--f); cursor: pointer; }
.fs__ways button.on { border-color: var(--ink); box-shadow: 0 0 0 2px var(--ink); color: var(--ink); font-weight: 600; }
.fs__ways button:focus-visible { outline: 2px solid var(--ink); outline-offset: 3px; }
@media (max-width: 599px) { .fs__photo img { width: 122px; aspect-ratio: 1; } }
</style>
