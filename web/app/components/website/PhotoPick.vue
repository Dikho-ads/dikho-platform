<script setup lang="ts">
// Picks a photo for one place on the website: the design's own, one the business has, a new one, or none.
export type PickedPhoto = { id: number; url: string } | false | null;
type Media = { id: number; kind: string; url: string };
const model = defineModel<PickedPhoto>({ required: true });
const props = defineProps<{ none?: boolean }>();
const { t } = useI18n();
const api = useApi();
const toast = useToast();

const media = useState<Media[] | null>('website:pick-media', () => null);
onMounted(async () => {
    if (media.value) return;
    try {
        media.value = ((await api<{ data: Media[] }>('media')).data ?? []).filter((m) => m.kind !== 'logo' && m.kind !== 'certificate');
    } catch {
        media.value = [];
    }
});
const shown = computed(() => [...(media.value ?? [])].sort((a, b) => b.id - a.id).slice(0, 11));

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
    body.append('kind', 'section');
    try {
        const added = (await api<{ data: Media }>('media', { method: 'POST', body })).data;
        media.value = [...(media.value ?? []), added];
        model.value = { id: added.id, url: added.url };
    } catch (e: any) {
        toast.error(e.message);
    }
    busy.value = false;
    if (input.value) input.value.value = '';
}
</script>

<template>
    <div class="pk">
        <button type="button" class="pk__word" :class="{ on: model === null }" :aria-pressed="model === null" @click="model = null">{{ t('website.pick.design') }}</button>
        <button v-if="props.none" type="button" class="pk__word" :class="{ on: model === false }" :aria-pressed="model === false" @click="model = false">{{ t('website.pick.none') }}</button>
        <button type="button" class="pk__add" :disabled="busy" @click="input?.click()">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14" /></svg>{{ busy ? t('website.photos.uploading') : t('website.pick.upload') }}
        </button>
        <button v-for="m in shown" :key="m.id" type="button" class="pk__pic" :class="{ on: model && model.id === m.id }" :aria-pressed="!!model && model.id === m.id" :aria-label="t('website.pick.use')" @click="model = { id: m.id, url: m.url }"><img :src="m.url" alt="" loading="lazy" /></button>
        <input ref="input" type="file" accept="image/jpeg,image/png,image/webp" hidden @change="upload(($event.target as HTMLInputElement).files)" />
    </div>
</template>

<style scoped>
.pk { display: grid; grid-template-columns: repeat(auto-fill, minmax(88px, 1fr)); gap: 8px; }
.pk button { position: relative; aspect-ratio: 1; padding: 6px; border: 1px solid var(--line-2); border-radius: 12px; background: #fff; color: var(--ink-2); font: 600 13px/1.25 var(--f); cursor: pointer; overflow: hidden; }
.pk button.on { border-color: var(--ink); box-shadow: 0 0 0 2px var(--ink); color: var(--ink); }
.pk button:focus-visible { outline: 2px solid var(--ink); outline-offset: 3px; }
.pk__add { display: grid; place-content: center; justify-items: center; gap: 6px; border-style: dashed !important; background: #f8fafc !important; }
.pk__add svg { width: 22px; fill: none; stroke: currentColor; stroke-width: 2; stroke-linecap: round; }
.pk .pk__pic { padding: 0; }
.pk__pic img { display: block; width: 100%; height: 100%; object-fit: cover; }
</style>
