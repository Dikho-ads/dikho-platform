<script setup lang="ts">
// The QR code in a pop-up (website link, review link): the code, the business name, the link it opens, a line on how
// to use it, Download (print size) and Done. Closes on Esc, on the backdrop and on the X. Focus moves into it when it
// opens and back to what opened it when it closes.
const props = defineProps<{
    open: boolean;
    /** what the code opens (full URL, ?src=qr is added) */
    link: string;
    title: string;
    name: string;
    hint: string;
    alt: string;
    /** shown in amber when the code will not work yet */
    warning?: string | null;
    /** file name without extension */
    fileName: string;
}>();
const emit = defineEmits<{ close: [] }>();
const { t } = useI18n();

const target = computed(() => (props.link ? props.link + (props.link.includes('?') ? '&' : '?') + 'src=qr' : ''));
const src = computed(() => (target.value ? `/qr?text=${encodeURIComponent(target.value)}&size=480` : ''));
const printSrc = computed(() => (target.value ? `/qr?text=${encodeURIComponent(target.value)}&size=1024` : ''));
const shortLink = computed(() => props.link.replace(/^https?:\/\//, ''));

const closeBtn = ref<HTMLButtonElement | null>(null);
let opener: Element | null = null;
function onKey(e: KeyboardEvent) {
    if (e.key === 'Escape') emit('close');
}
watch(
    () => props.open,
    async (open) => {
        if (!import.meta.client) return;
        if (open) {
            opener = document.activeElement;
            document.addEventListener('keydown', onKey);
            await nextTick();
            closeBtn.value?.focus();
        } else {
            document.removeEventListener('keydown', onKey);
            (opener as HTMLElement | null)?.focus?.();
        }
    },
);
onBeforeUnmount(() => import.meta.client && document.removeEventListener('keydown', onKey));
</script>

<template>
    <Teleport to="body">
        <div v-if="props.open" class="o-sheet-bg" @click.self="emit('close')">
            <div class="o-sheet" role="dialog" aria-modal="true" :aria-label="props.title">
                <div class="o-sheet__head">
                    <b class="o-h3" style="flex: 1">{{ props.title }}</b>
                    <button ref="closeBtn" type="button" class="btn bg ib lg" :aria-label="t('website.qr.close')" @click="emit('close')">
                        <svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" /></svg>
                    </button>
                </div>
                <div class="o-sheet__body qs">
                    <img :src="src" :alt="props.alt" width="280" height="280" />
                    <b class="o-h3">{{ props.name }}</b>
                    <span class="o-small qs__link">{{ shortLink }}</span>
                    <p class="o-text">{{ props.hint }}</p>
                    <p v-if="props.warning" class="o-banner amber">{{ props.warning }}</p>
                </div>
                <div class="o-sheet__foot">
                    <a class="btn bs xl" :href="printSrc" :download="`${props.fileName}.svg`">{{ t('website.qr.download') }}</a>
                    <button type="button" class="btn bp xl" @click="emit('close')">{{ t('website.qr.done') }}</button>
                </div>
            </div>
        </div>
    </Teleport>
</template>

<style scoped>
.qs { align-items: center; text-align: center; }
.qs img { width: min(280px, 70vw); height: auto; aspect-ratio: 1; border: 1px solid var(--line); border-radius: 16px; padding: 10px; background: #fff; }
.qs__link { word-break: break-all; }
.qs .o-banner { width: 100%; }
</style>
