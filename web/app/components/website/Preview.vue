<script setup lang="ts">
// The owner's own website inside a phone frame (desktop) or full width (phone overlay). The page
// passes a new `version` after every save, which reloads the frame.
const props = defineProps<{ src: string | null; version: number; full?: boolean }>();
const { t } = useI18n();
const loading = ref(true);
// The frame is added in the browser only: one sent by the server can finish loading before its
// load event is heard, and the grey cover would then never go away.
const ready = ref(false);
onMounted(() => (ready.value = true));
const frameSrc = computed(() => {
    if (!props.src) return null;
    return props.src + (props.src.includes('?') ? '&' : '?') + `v=${props.version}`;
});
watch(frameSrc, () => (loading.value = true));
</script>

<template>
    <div class="pv" :class="{ full: props.full }">
        <div class="pv__phone">
            <div v-if="!props.full" class="pv__notch" aria-hidden="true"></div>
            <iframe v-if="frameSrc && ready" :key="frameSrc" :src="frameSrc" :title="t('website.preview.frameTitle')" @load="loading = false"></iframe>
            <div v-if="!frameSrc" class="pv__empty o-small">{{ t('website.preview.none') }}</div>
            <div v-else-if="loading" class="pv__load o-skel" aria-hidden="true"></div>
        </div>
    </div>
</template>

<style scoped>
.pv { display: flex; justify-content: center; }
.pv__phone { position: relative; width: 375px; height: min(760px, calc(100vh - 140px)); min-height: 520px; border: 10px solid #0f172a; border-radius: 40px; overflow: hidden; background: #fff; box-shadow: var(--o-shadow-lg); }
.pv__notch { position: absolute; top: 0; left: 50%; transform: translateX(-50%); width: 110px; height: 20px; background: #0f172a; border-radius: 0 0 14px 14px; z-index: 2; }
.pv iframe { width: 100%; height: 100%; border: 0; display: block; }
.pv__load { position: absolute; inset: 0; border-radius: 0; }
.pv__empty { position: absolute; inset: 0; display: grid; place-items: center; padding: 24px; text-align: center; }
.pv.full, .pv.full .pv__phone { width: 100%; height: 100%; }
.pv.full .pv__phone { border: 0; border-radius: 0; box-shadow: none; min-height: 0; }
@media (max-width: 1279px) {
    .pv__phone { width: 340px; }
}
</style>
