<script setup lang="ts">
// The logo beside a registration or certificate: the owner's upload, else the official file, else a place to add one.
type Logo = { id: number; url: string } | null;
const model = defineModel<Logo>({ required: true });
const props = defineProps<{ fallback: string | null; label: string }>();
const { t } = useI18n();
const api = useApi();
const toast = useToast();
const input = ref<HTMLInputElement | null>(null);
const busy = ref(false);
const src = computed(() => model.value?.url ?? props.fallback);

async function upload(files: FileList | null) {
    const file = files?.[0];
    if (!file) return;
    if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) return toast.error(t('website.photos.badType'));
    if (file.size > 8 * 1024 * 1024) return toast.error(t('website.photos.tooBig'));
    busy.value = true;
    const body = new FormData();
    body.append('file', file);
    body.append('kind', 'certificate');
    try {
        const { id, url } = (await api<{ data: { id: number; url: string } }>('media', { method: 'POST', body })).data;
        model.value = { id, url };
    } catch (e: any) {
        toast.error(e.message);
    }
    busy.value = false;
    if (input.value) input.value.value = '';
}
</script>

<template>
    <div class="lgt">
        <button type="button" class="lgt__pic" :class="{ empty: !src }" :disabled="busy" :aria-label="t('website.legal.logoAdd', { name: props.label })" @click="input?.click()">
            <img v-if="src && !busy" :src="src" alt="" />
            <template v-else><svg v-if="!busy" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14" /></svg>{{ busy ? '…' : t('website.legal.logo') }}</template>
        </button>
        <button v-if="model" type="button" class="lgt__off" :aria-label="t('website.legal.logoRemove')" @click="model = null"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 7l10 10M17 7L7 17" /></svg></button>
        <input ref="input" type="file" accept="image/jpeg,image/png,image/webp" hidden @change="upload(($event.target as HTMLInputElement).files)" />
    </div>
</template>

<style scoped>
.lgt { position: relative; flex: none; width: 64px; height: 64px; }
.lgt__pic { display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 2px; width: 100%; height: 100%; padding: 6px; border: 1px solid var(--line-2); border-radius: 12px; background: #fff; font: 600 12px/1.2 var(--f); color: var(--ink-2); cursor: pointer; }
.lgt__pic.empty { border-style: dashed; }
.lgt__pic:hover { border-color: var(--ink); }
.lgt__pic img { width: 100%; height: 100%; object-fit: contain; }
.lgt__pic svg { width: 18px; height: 18px; fill: none; stroke: currentColor; stroke-width: 2; stroke-linecap: round; }
.lgt__off { position: absolute; top: -8px; right: -8px; display: grid; place-items: center; width: 26px; height: 26px; padding: 0; border: 2px solid #fff; border-radius: 50%; background: var(--ink); cursor: pointer; }
.lgt__off svg { width: 14px; height: 14px; fill: none; stroke: #fff; stroke-width: 2.4; stroke-linecap: round; }
</style>
