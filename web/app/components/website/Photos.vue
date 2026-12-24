<script setup lang="ts">
// Editor step "Photos": logo, cover photo and the gallery. Every change saves at once
// (POST media multipart, PATCH media/{id} {sort}, DELETE media/{id}); no Save button here.
type Media = { id: number; kind: 'logo' | 'cover' | 'photo' | 'product'; url: string; width: number | null; height: number | null; caption: string | null; sort: number | null };
const props = defineProps<{ open: boolean; preview: any }>();
const emit = defineEmits<{ toggle: []; changed: [] }>();
const { t } = useI18n();
const api = useApi();
const toast = useToast();
const { confirm } = useConfirm();

const MAX_BYTES = 8 * 1024 * 1024;
const TYPES = ['image/jpeg', 'image/png', 'image/webp'];

const media = ref<Media[]>([]);
const loaded = ref(false);
const loadError = ref<string | null>(null);

async function load() {
    try {
        const res = await api<{ data: Media[] }>('media');
        media.value = res.data ?? [];
        loadError.value = null;
    } catch (e: any) {
        loadError.value = e.message;
    }
    loaded.value = true;
}
watch(
    () => props.open,
    (o) => {
        if (o && !loaded.value) load();
    },
    { immediate: true },
);

const bySort = (a: Media, b: Media) => (a.sort ?? 0) - (b.sort ?? 0) || a.id - b.id;
const logo = computed(() => media.value.filter((m) => m.kind === 'logo').sort((a, b) => b.id - a.id)[0] ?? null);
const cover = computed(() => media.value.filter((m) => m.kind === 'cover').sort((a, b) => b.id - a.id)[0] ?? null);
const gallery = computed(() => media.value.filter((m) => m.kind === 'photo').sort(bySort));

// When the photo list could not load, still show what the website has (read-only).
const fallback = computed(() => ({
    logo: props.preview?.logo_url ?? null,
    cover: props.preview?.cover_url ?? null,
    gallery: ((props.preview?.gallery ?? []) as { url: string }[]).map((g) => g.url),
}));

const uploading = ref<string | null>(null);
const progress = ref('');

function check(file: File): boolean {
    if (!TYPES.includes(file.type)) {
        toast.error(t('website.photos.badType'));
        return false;
    }
    if (file.size > MAX_BYTES) {
        toast.error(t('website.photos.tooBig'));
        return false;
    }
    return true;
}

async function upload(kind: Media['kind'], files: FileList | null) {
    const list = Array.from(files ?? []).filter(check);
    if (!list.length) return;
    uploading.value = kind;
    let added = 0;
    for (const [i, file] of list.entries()) {
        progress.value = list.length > 1 ? t('website.photos.uploadingN', { i: i + 1, n: list.length }) : t('website.photos.uploading');
        const body = new FormData();
        body.append('file', file);
        body.append('kind', kind);
        try {
            const res = await api<{ data: Media }>('media', { method: 'POST', body });
            if (kind === 'logo' || kind === 'cover') media.value = media.value.filter((m) => m.kind !== kind);
            media.value.push(res.data);
            added++;
        } catch (e: any) {
            toast.error(e.field('file') || e.message);
        }
    }
    uploading.value = null;
    progress.value = '';
    if (added) {
        toast.ok(t('website.photos.added', { n: added }, added));
        emit('changed');
    }
}

function pick(kind: Media['kind'], multiple = false) {
    const input = document.createElement('input');
    input.type = 'file';
    input.accept = TYPES.join(',');
    input.multiple = multiple;
    input.onchange = () => upload(kind, input.files);
    input.click();
}

async function remove(m: Media) {
    const ok = await confirm({ title: t('website.photos.removeTitle'), body: t('website.photos.removeBody'), confirm: t('website.photos.remove'), danger: true });
    if (!ok) return;
    try {
        await api(`media/${m.id}`, { method: 'DELETE' });
        media.value = media.value.filter((x) => x.id !== m.id);
        emit('changed');
    } catch (e: any) {
        toast.error(e.message);
    }
}

const moving = ref(false);
async function move(index: number, dir: -1 | 1) {
    const list = [...gallery.value];
    const j = index + dir;
    if (j < 0 || j >= list.length || moving.value) return;
    [list[index], list[j]] = [list[j]!, list[index]!];
    const changes = list.map((m, i) => ({ m, sort: i + 1 })).filter(({ m, sort }) => m.sort !== sort);
    changes.forEach(({ m, sort }) => (m.sort = sort));
    moving.value = true;
    try {
        await Promise.all(changes.map(({ m, sort }) => api(`media/${m.id}`, { method: 'PATCH', body: { sort } })));
        emit('changed');
    } catch (e: any) {
        toast.error(e.message);
        await load();
    }
    moving.value = false;
}

const done = computed(() => (loaded.value && !loadError.value ? !!cover.value && gallery.value.length >= 3 : !!fallback.value.cover && fallback.value.gallery.length >= 3));
const sub = computed(() => {
    const n = loaded.value && !loadError.value ? gallery.value.length : fallback.value.gallery.length;
    return n ? t('website.photos.subN', { n }, n) : t('website.photos.sub');
});
</script>

<template>
    <WebsiteSection :title="t('website.photos.title')" :sub="sub" icon="M4 5h16v14H4zM4 15l4.5-4.5L13 15l2.5-2.5L20 17M15 8.5h.01" :open="props.open" :done="done" no-save @toggle="emit('toggle')">
        <div v-if="!loaded" class="o-skel" style="height: 160px"></div>
        <template v-else>
            <p v-if="loadError" class="o-banner amber">{{ t('website.photos.loadFailed') }}</p>
            <p v-if="uploading" class="o-banner" role="status">{{ progress }}</p>

            <div class="two">
                <div class="slot">
                    <b class="o-h3">{{ t('website.photos.logo') }}</b>
                    <span class="o-small">{{ t('website.photos.logoHint') }}</span>
                    <div class="slot__img logo">
                        <img v-if="logo?.url || fallback.logo" :src="logo?.url || fallback.logo!" :alt="t('website.photos.logo')" />
                        <svg v-else viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3l2.6 5.4 5.9.8-4.3 4.1 1 5.8L12 16.9 6.8 19.6l1-5.8L3.5 9.7l5.9-.8z" /></svg>
                    </div>
                    <div class="slot__acts">
                        <button type="button" class="btn bs xl" :disabled="!!uploading || !!loadError" @click="pick('logo')">{{ logo ? t('website.photos.change') : t('website.photos.upload') }}</button>
                        <button v-if="logo" type="button" class="btn bg ib xl" :aria-label="t('website.photos.remove')" @click="remove(logo)">
                            <svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 7h14M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3" /></svg>
                        </button>
                    </div>
                </div>
                <div class="slot">
                    <b class="o-h3">{{ t('website.photos.cover') }}</b>
                    <span class="o-small">{{ t('website.photos.coverHint') }}</span>
                    <div class="slot__img cover">
                        <img v-if="cover?.url || fallback.cover" :src="cover?.url || fallback.cover!" :alt="t('website.photos.cover')" />
                        <svg v-else viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h16v14H4zM4 15l4.5-4.5L13 15l2.5-2.5L20 17M15 8.5h.01" /></svg>
                    </div>
                    <div class="slot__acts">
                        <button type="button" class="btn bs xl" :disabled="!!uploading || !!loadError" @click="pick('cover')">{{ cover ? t('website.photos.change') : t('website.photos.upload') }}</button>
                        <button v-if="cover" type="button" class="btn bg ib xl" :aria-label="t('website.photos.remove')" @click="remove(cover)">
                            <svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 7h14M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3" /></svg>
                        </button>
                    </div>
                </div>
            </div>

            <div class="o-sec__head">
                <div>
                    <b class="o-h3">{{ t('website.photos.gallery') }}</b>
                    <p class="o-small">{{ t('website.photos.galleryHint') }}</p>
                </div>
            </div>
            <div v-if="!loadError && gallery.length" class="gal">
                <div v-for="(m, i) in gallery" :key="m.id" class="gal__item">
                    <img :src="m.url" :alt="m.caption || t('website.photos.photoN', { n: i + 1 })" loading="lazy" />
                    <div class="gal__bar">
                        <button type="button" class="gal__btn" :disabled="i === 0 || moving" :aria-label="t('website.photos.earlier')" @click="move(i, -1)">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 6l-6 6 6 6" /></svg>
                        </button>
                        <button type="button" class="gal__btn" :disabled="i === gallery.length - 1 || moving" :aria-label="t('website.photos.later')" @click="move(i, 1)">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 6l6 6-6 6" /></svg>
                        </button>
                        <button type="button" class="gal__btn del" :aria-label="t('website.photos.remove')" @click="remove(m)">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 7h14M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3" /></svg>
                        </button>
                    </div>
                </div>
            </div>
            <div v-else-if="loadError && fallback.gallery.length" class="gal">
                <div v-for="(url, i) in fallback.gallery" :key="url" class="gal__item"><img :src="url" :alt="t('website.photos.photoN', { n: i + 1 })" loading="lazy" /></div>
            </div>
            <button type="button" class="drop" :disabled="!!uploading || !!loadError" @click="pick('photo', true)">
                <span class="o-bub acc"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 16V4M7 9l5-5 5 5M4 20h16" /></svg></span>
                <b class="o-h3">{{ t('website.photos.addPhotos') }}</b>
                <span class="o-small">{{ t('website.photos.addHint') }}</span>
            </button>
        </template>
    </WebsiteSection>
</template>

<style scoped>
.two { display: grid; grid-template-columns: 1fr 1.6fr; gap: 14px; }
.slot { display: flex; flex-direction: column; gap: 8px; padding: 14px; border: 1px solid var(--line); border-radius: 14px; min-width: 0; }
.slot__img { display: grid; place-items: center; border-radius: 12px; background: var(--sunk); overflow: hidden; color: var(--ink-4); }
.slot__img svg { width: 34px; height: 34px; fill: none; stroke: currentColor; stroke-width: 1.6; }
.slot__img img { width: 100%; height: 100%; object-fit: cover; display: block; }
.slot__img.logo { width: 112px; height: 112px; }
.slot__img.logo img { object-fit: contain; background: #fff; }
.slot__img.cover { aspect-ratio: 16 / 9; width: 100%; }
.slot__acts { display: flex; gap: 8px; margin-top: auto; }
.slot__acts .btn.bs { flex: 1; }
.ib.xl { width: 48px; padding: 0; }
.gal { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 10px; }
.gal__item { position: relative; border-radius: 12px; overflow: hidden; background: var(--sunk); aspect-ratio: 1; }
.gal__item img { width: 100%; height: 100%; object-fit: cover; display: block; }
.gal__bar { position: absolute; left: 6px; right: 6px; bottom: 6px; display: flex; gap: 6px; }
.gal__btn { flex: 1; height: 44px; border: 0; border-radius: 10px; background: rgba(255, 255, 255, .94); color: var(--ink); display: grid; place-items: center; cursor: pointer; box-shadow: 0 1px 4px rgba(0, 0, 0, .15); }
.gal__btn svg { width: 20px; height: 20px; fill: none; stroke: currentColor; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }
.gal__btn:disabled { opacity: .45; cursor: default; }
.gal__btn.del { color: #b91c1c; }
.drop { display: flex; flex-direction: column; align-items: center; gap: 8px; padding: 22px; border: 2px dashed var(--line-2); border-radius: 14px; background: #fbfcfd; cursor: pointer; font: inherit; color: inherit; }
.drop:hover { border-color: var(--ink-4); background: var(--sunk); }
.drop:disabled { opacity: .6; cursor: default; }
@container step (max-width: 560px) {
    .two { grid-template-columns: minmax(0, 1fr); }
    .gal { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
</style>
