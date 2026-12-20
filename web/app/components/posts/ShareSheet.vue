<script setup lang="ts">
// Share one post: WhatsApp status / chat, Instagram, Facebook. On phones that can share files the
// picture goes straight into the phone's share menu (words copied too); elsewhere the picture is
// downloaded, the words copied, and WhatsApp chat opens wa.me with the words.
// Emits `shared` with the channel once the person has shared, so the page can mark it shared.
const props = defineProps<{ item: any; uses?: number }>();
const emit = defineEmits<{ close: []; shared: [channel: string] }>();
const { t } = useI18n();
const toast = useToast();

// The picture is made only when the post is final: a design changed since its last picture gets one first.
const { finalize, needsFinal } = useFinalPicture();
const current = ref<any>(props.item);
const finalizing = ref(false);
const imageUrl = computed<string | null>(() => (!finalizing.value && current.value?.design?.status === 'ready' && !current.value.design.meta?.stale && current.value.design.url) || null);
const caption = computed(() => {
    const copy = current.value?.design?.meta?.post_copy;
    if (copy?.caption) {
        const tags = (copy.hashtags || []).filter((h: string) => !copy.caption.includes(h)).join(' ');
        return tags ? `${copy.caption}\n\n${tags}` : copy.caption;
    }
    return props.item?.caption || [props.item?.hook, props.item?.subline].filter(Boolean).join('\n');
});

// Fetch the picture as soon as the sheet opens, so the share call can run straight from the tap.
const file = ref<File | null>(null);
const loading = ref(false);
onMounted(async () => {
    if (needsFinal(props.item) || props.item?.design?.status === 'making') {
        finalizing.value = true;
        try {
            current.value = await finalize(props.item);
        } catch (e: any) {
            toast.error(e.message || t('posts.share.finalFailed'));
        } finally {
            finalizing.value = false;
        }
    }
    if (!imageUrl.value) return;
    loading.value = true;
    try {
        const res = await fetch(imageUrl.value);
        const blob = await res.blob();
        const ext = (blob.type.split('/')[1] || 'png').replace('jpeg', 'jpg');
        file.value = new File([blob], `dikho-post-${props.item.id}.${ext}`, { type: blob.type || 'image/png' });
    } catch {
        file.value = null;
    } finally {
        loading.value = false;
    }
});

const canShareFiles = computed(() => import.meta.client && !!file.value && !!navigator.canShare?.({ files: [file.value] }));

async function copyWords(silent = false) {
    try {
        await navigator.clipboard.writeText(caption.value);
        if (!silent) toast.ok(t('posts.share.copied'));
        return true;
    } catch {
        if (!silent) toast.error(t('posts.share.copyFailed'));
        return false;
    }
}

function download() {
    if (!file.value) return false;
    const url = URL.createObjectURL(file.value);
    const a = document.createElement('a');
    a.href = url;
    a.download = file.value.name;
    document.body.appendChild(a);
    a.click();
    a.remove();
    setTimeout(() => URL.revokeObjectURL(url), 4000);
    return true;
}

const OPTIONS = computed(() => [
    { id: 'whatsapp_status', icon: 'status', cls: 'wa', title: t('posts.share.waStatus'), sub: t('posts.share.waStatusSub') },
    { id: 'whatsapp_chat', icon: 'chat', cls: 'wa', title: t('posts.share.waChat'), sub: t('posts.share.waChatSub') },
    { id: 'instagram', icon: 'ig', cls: 'rose', title: t('posts.share.instagram'), sub: t('posts.share.instagramSub') },
    { id: 'facebook', icon: 'fb', cls: 'blue', title: t('posts.share.facebook'), sub: t('posts.share.facebookSub') },
]);
const ICONS: Record<string, string> = {
    status: 'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18zM12 7v5l3 2',
    chat: 'M4 20l1.3-3.9A8 8 0 1 1 8 19z',
    ig: 'M7 3h10a4 4 0 0 1 4 4v10a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4V7a4 4 0 0 1 4-4zM12 8.5a3.5 3.5 0 1 0 0 7 3.5 3.5 0 0 0 0-7zM17.5 6.5h.01',
    fb: 'M14 8h3V4h-3a4 4 0 0 0-4 4v3H7v4h3v6h4v-6h3l1-4h-4V8z',
};

const busy = ref(false);
async function shareTo(channel: string) {
    if (busy.value) return;
    busy.value = true;
    const copied = copyWords(true);
    try {
        if (file.value && canShareFiles.value) {
            // Phone: the share menu opens with the picture; Instagram drops shared text, so the words are also copied.
            await navigator.share({ files: [file.value], text: caption.value });
            await copied;
            done(channel);
            return;
        }
        if (!file.value && channel === 'whatsapp_chat') {
            window.open(`https://wa.me/?text=${encodeURIComponent(caption.value)}`, '_blank', 'noopener');
            done(channel);
            return;
        }
        if (!file.value && import.meta.client && navigator.share) {
            await navigator.share({ text: caption.value });
            done(channel);
            return;
        }
        const saved = download();
        if (channel === 'whatsapp_chat') window.open(`https://wa.me/?text=${encodeURIComponent(caption.value)}`, '_blank', 'noopener');
        const ok = await copied;
        toast.info(t(`posts.share.after.${channel}`, { saved: saved ? t('posts.share.after.saved') : '', copied: ok ? t('posts.share.after.copied') : '' }).trim());
        done(channel);
    } catch (e: any) {
        // The person closed the phone's share menu: nothing was shared.
        if (e?.name !== 'AbortError') toast.error(t('posts.share.failed'));
    } finally {
        busy.value = false;
    }
}

function done(channel: string) {
    emit('shared', channel);
}

function onKey(e: KeyboardEvent) {
    if (e.key === 'Escape') emit('close');
}
onMounted(() => window.addEventListener('keydown', onKey));
onBeforeUnmount(() => window.removeEventListener('keydown', onKey));
</script>

<template>
    <Teleport to="body">
        <div class="o-sheet-bg" @click.self="emit('close')">
            <div class="o-sheet" role="dialog" aria-modal="true" :aria-label="t('posts.share.title')">
                <div class="o-sheet__head">
                    <h2 class="o-h2" style="flex: 1">{{ t('posts.share.title') }}</h2>
                    <button type="button" class="btn bg ib" :aria-label="t('posts.close')" style="width: 44px; height: 44px" @click="emit('close')">
                        <svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"></path></svg>
                    </button>
                </div>
                <div class="o-sheet__body">
                    <div class="sh-top">
                        <PostCard :item="item" image style="font-size: 6px; width: 92px; flex-shrink: 0" />
                        <div style="min-width: 0; display: flex; flex-direction: column; gap: 6px">
                            <p class="o-small sh-cap" :lang="item.language">{{ caption }}</p>
                            <button type="button" class="btn soft md" style="align-self: flex-start" @click="copyWords()">
                                <svg class="i s" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 9h10v12H9zM5 15H4V3h12v1"></path></svg>{{ t('posts.share.copy') }}
                            </button>
                        </div>
                    </div>
                    <p v-if="finalizing" class="o-banner" style="font-size: 13.5px" role="status">{{ t('posts.share.making') }}</p>
                    <p v-else-if="!imageUrl" class="o-banner amber" style="font-size: 13.5px">{{ t('posts.share.noPicture') }}</p>
                    <div class="o-list o-card flat">
                        <button v-for="o in OPTIONS" :key="o.id" type="button" class="o-item" :disabled="busy || loading || finalizing" @click="shareTo(o.id)">
                            <span class="o-bub" :class="o.cls"><svg viewBox="0 0 24 24" aria-hidden="true"><path :d="ICONS[o.icon]"></path></svg></span>
                            <span class="o-item__main"><span class="o-item__title">{{ o.title }}</span><span class="o-item__sub">{{ o.sub }}</span></span>
                            <svg class="o-chev" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 6l6 6-6 6"></path></svg>
                        </button>
                    </div>
                    <div class="o-actions">
                        <button v-if="imageUrl" type="button" class="btn bg md" :disabled="!file" @click="download() && toast.ok(t('posts.share.downloaded'))">
                            <svg class="i s" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4v11M7 10l5 5 5-5M5 20h14"></path></svg>{{ t('posts.share.download') }}
                        </button>
                        <span v-if="uses" class="o-small">{{ t('posts.share.uses', { n: uses }) }}</span>
                    </div>
                </div>
            </div>
        </div>
    </Teleport>
</template>

<style scoped>
.sh-top {
    display: flex;
    gap: 14px;
    align-items: flex-start;
}
.sh-cap {
    white-space: pre-line;
    display: -webkit-box;
    -webkit-line-clamp: 5;
    -webkit-box-orient: vertical;
    overflow: hidden;
    color: var(--ink-2);
}
.o-item:disabled {
    opacity: 0.6;
    cursor: wait;
}
</style>
