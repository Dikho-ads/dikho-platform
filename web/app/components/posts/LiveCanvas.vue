<script setup lang="ts">
// The post's design, live from Creative Studio (dikho-ads-library) in an iframe.
// view: shows the design and applies slot data as it changes (`data` prop) — what the owner types shows at once.
// edit: the full editor canvas (select, move, resize, type, crop); driven by `send()` from the Advanced editor.
// The iframe is another site: it is scaled to fit the box and talks only through postMessage.
const props = withDefaults(defineProps<{ itemId: number | string; mode?: 'view' | 'edit'; data?: Record<string, any> | null; width?: number; height?: number }>(), {
    mode: 'view',
    data: null,
    width: 1080,
    height: 1350,
});
const emit = defineEmits<{
    ready: [info: any];
    select: [element: any];
    change: [element: any];
    history: [state: { canUndo: boolean; canRedo: boolean }];
    saved: [info: any];
    error: [info: { action: string; message: string }];
}>();

const api = useApi();
const { t } = useI18n();
const box = ref<HTMLElement | null>(null);
const frame = ref<HTMLIFrameElement | null>(null);
const src = ref('');
const origin = ref('');
const ready = ref(false);
const failed = ref('');
const size = reactive({ width: props.width, height: props.height });
const boxWidth = ref(0);
const scale = computed(() => (boxWidth.value && size.width ? Math.min(1, boxWidth.value / size.width) : 0.3));

// One signed link per post and session (it expires after a few hours: asked again then).
const links: Record<string, { viewUrl: string; editUrl: string; origin: string; expiresAt: string }> = (globalThis as any).__dikhoCanvasLinks ||= {};
async function load() {
    ready.value = false;
    failed.value = '';
    const key = String(props.itemId);
    try {
        let link = links[key];
        if (!link || Date.parse(link.expiresAt) - Date.now() < 10 * 60 * 1000) {
            link = (await api<any>(`content/${props.itemId}/design/canvas`, { method: 'POST' })).data;
            links[key] = link;
        }
        origin.value = link.origin;
        src.value = props.mode === 'edit' ? link.editUrl : link.viewUrl;
    } catch (e: any) {
        failed.value = e.message || t('studio.editor.live.failed');
    }
}

function send(msg: Record<string, any>) {
    if (!frame.value?.contentWindow || !origin.value) return;
    // Plain copies only: reactive objects cannot cross to another window.
    frame.value.contentWindow.postMessage(JSON.parse(JSON.stringify({ target: 'dikho-canvas', ...msg })), origin.value);
}

function onMessage(event: MessageEvent) {
    if (!origin.value || event.origin !== origin.value || event.source !== frame.value?.contentWindow) return;
    const msg = event.data;
    if (!msg || msg.source !== 'dikho-canvas') return;
    switch (msg.type) {
        case 'ready':
            if (msg.size?.width) {
                size.width = msg.size.width;
                size.height = msg.size.height;
            }
            ready.value = true;
            send({ type: 'zoom', zoom: scale.value });
            if (props.data && Object.keys(props.data).length) send({ type: 'data', data: props.data });
            emit('ready', msg);
            break;
        case 'select':
            emit('select', msg.element);
            break;
        case 'change':
            emit('change', msg.element);
            break;
        case 'history':
            emit('history', { canUndo: msg.canUndo, canRedo: msg.canRedo });
            break;
        case 'saved':
            emit('saved', msg);
            break;
        case 'error':
            if (msg.action === 'load') failed.value = msg.message;
            emit('error', msg);
            break;
    }
}

let observer: ResizeObserver | null = null;
let readyTimer: ReturnType<typeof setTimeout> | null = null;
onMounted(() => {
    window.addEventListener('message', onMessage);
    observer = new ResizeObserver(([entry]) => (boxWidth.value = entry.contentRect.width));
    if (box.value) observer.observe(box.value);
    load();
});
onBeforeUnmount(() => {
    window.removeEventListener('message', onMessage);
    observer?.disconnect();
    if (readyTimer) clearTimeout(readyTimer);
});
watch(src, () => {
    if (readyTimer) clearTimeout(readyTimer);
    readyTimer = setTimeout(() => {
        if (!ready.value && !failed.value) failed.value = t('studio.editor.live.slow');
    }, 20000);
});
watch(() => [props.itemId, props.mode], load);
watch(scale, (z) => ready.value && send({ type: 'zoom', zoom: z }));
watch(
    () => props.data,
    (d) => ready.value && d && send({ type: 'data', data: d }),
    { deep: true },
);

defineExpose({ send, reload: load, ready });
</script>

<template>
    <div ref="box" class="lc" :class="{ edit: mode === 'edit' }">
        <div class="lc-stage" :style="{ height: `${size.height * scale}px` }">
            <iframe
                v-if="src && !failed"
                ref="frame"
                :key="src"
                :src="src"
                class="lc-frame"
                :class="{ on: ready }"
                :style="{ width: `${size.width}px`, height: `${size.height}px`, transform: `scale(${scale})` }"
                :title="t('studio.editor.live.title')"
                sandbox="allow-scripts allow-same-origin"
                referrerpolicy="no-referrer"
            ></iframe>
            <div v-if="!ready && !failed" class="lc-wait" role="status"><span class="spin" aria-hidden="true"></span>{{ t('studio.editor.live.loading') }}</div>
            <div v-if="failed" class="lc-wait bad" role="alert">
                <span>{{ failed }}</span>
                <button type="button" class="btn bs sm" @click="load">{{ t('studio.editor.design.tryAgain') }}</button>
            </div>
        </div>
    </div>
</template>

<style scoped>
.lc {
    width: 100%;
}
.lc-stage {
    position: relative;
    width: 100%;
    overflow: hidden;
    border-radius: 10px;
    background: var(--sunk, #f1f5f9);
    min-height: 160px;
}
.lc-frame {
    position: absolute;
    top: 0;
    left: 0;
    border: 0;
    transform-origin: 0 0;
    opacity: 0;
    transition: opacity 0.2s;
    background: transparent;
}
.lc-frame.on {
    opacity: 1;
}
.lc-wait {
    position: absolute;
    inset: 0;
    display: grid;
    place-content: center;
    justify-items: center;
    gap: 10px;
    padding: 16px;
    text-align: center;
    font-size: 13px;
    color: var(--ink-2, #334155);
}
.lc-wait.bad {
    color: #991b1b;
}
.spin {
    width: 22px;
    height: 22px;
    border-radius: 50%;
    border: 2.5px solid var(--line-2, #cbd5e1);
    border-top-color: var(--ink, #0f172a);
    animation: lc-spin 0.8s linear infinite;
}
@keyframes lc-spin {
    to {
        transform: rotate(360deg);
    }
}
@media (prefers-reduced-motion: reduce) {
    .spin {
        animation: none;
    }
}
</style>
