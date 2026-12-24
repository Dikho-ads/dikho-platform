<script setup lang="ts">
// The owner's own website inside a phone or a laptop, drawn at its real size and scaled to the room there is, so it shows
// exactly what a visitor sees on that device. The page passes a new `version` after every save, which reloads it. `custom`
// is the look with the changes that are not saved yet: the website inside shows it at once. `show`: the section being edited.
import type { SiteCustom } from '~/utils/site-sections';

const props = withDefaults(defineProps<{ src: string | null; version: number; device?: 'phone' | 'laptop'; url?: string; custom?: SiteCustom | null; show?: string | null }>(), { device: 'phone', url: '', custom: undefined, show: null });
const { t } = useI18n();

/** Outer size of each device in its own pixels: the screen is 390×844 or 1280×800 (style below). */
const SIZE = { phone: [418, 872], laptop: [1500, 902] } as const;
const box = ref<HTMLElement | null>(null);
const room = ref({ w: 0, h: 0 });
const scale = computed(() => (room.value.w ? Math.min(room.value.w / SIZE[props.device][0], room.value.h / SIZE[props.device][1], 1) : 0));
let seen: ResizeObserver | null = null;

const loading = ref(true);
// The frame is added in the browser only: one sent by the server can finish loading before its
// load event is heard, and the grey cover would then never go away.
const ready = ref(false);
const frameSrc = computed(() => (props.src ? `${props.src}${props.src.includes('?') ? '&' : '?'}v=${props.version}` : null));
watch(frameSrc, () => (loading.value = true));

const frame = ref<HTMLIFrameElement | null>(null);
/** the website's own page colour, for the strips above and below it on the phone */
const paper = ref<{ background: string; color: string } | undefined>();
const tell = (data: Record<string, unknown>) => frame.value?.contentWindow?.postMessage(JSON.parse(JSON.stringify(data)), window.location.origin);
const sendLook = () => props.custom !== undefined && tell({ type: 'dikho:custom', custom: props.custom });
const sendShow = () => tell({ type: 'dikho:show', id: props.show });
function onReady(e: MessageEvent) {
    if (e.origin !== window.location.origin || e.source !== frame.value?.contentWindow) return;
    if (e.data?.type === 'dikho:paper') paper.value = { background: String(e.data.paper), color: e.data.dark ? '#fff' : '#0b0d12' };
    if (e.data?.type !== 'dikho:ready') return;
    loading.value = false;
    sendLook();
    setTimeout(sendShow, 150);
}
onMounted(() => {
    ready.value = true;
    window.addEventListener('message', onReady);
    seen = new ResizeObserver(([entry]) => (room.value = { w: entry!.contentRect.width, h: entry!.contentRect.height }));
    seen.observe(box.value!);
});
onBeforeUnmount(() => {
    window.removeEventListener('message', onReady);
    seen?.disconnect();
});
watch(() => JSON.stringify(props.custom ?? null), sendLook);
watch(() => props.show, sendShow);
</script>

<template>
    <div ref="box" class="dv">
        <div class="dv__fit" :style="{ width: `${SIZE[device][0] * scale}px`, height: `${SIZE[device][1] * scale}px` }">
            <div class="dv__body" :class="device" :style="{ width: `${SIZE[device][0]}px`, height: `${SIZE[device][1]}px`, transform: `scale(${scale})` }">
                <template v-if="device === 'phone'"><i class="dv__key a"></i><i class="dv__key b"></i><i class="dv__key c"></i></template>
                <div class="dv__lid">
                    <i class="dv__cam" aria-hidden="true"></i>
                    <div class="dv__screen" :style="device === 'phone' ? paper : undefined">
                        <div v-if="device === 'phone'" class="dv__status" aria-hidden="true">
                            <b>9:41</b>
                            <span>
                                <svg viewBox="0 0 18 12"><rect y="8" width="3" height="4" rx="1" /><rect x="5" y="5.500" width="3" height="6.500" rx="1" /><rect x="10" y="3" width="3" height="9" rx="1" /><rect x="15" width="3" height="12" rx="1" /></svg>
                                <svg viewBox="0 0 16 12"><path d="M8 2.200c2.300 0 4.400.9 6 2.400l1.100-1.200A10.400 10.400 0 0 0 8 .600C5.300.600 2.800 1.700.900 3.400L2 4.600a8.700 8.700 0 0 1 6-2.400zM8 6c1.300 0 2.500.5 3.400 1.300l1.100-1.200A6.700 6.700 0 0 0 8 4.400c-1.700 0-3.300.6-4.500 1.700l1.100 1.200C5.500 6.500 6.700 6 8 6zM8 8.200c-.9 0-1.700.3-2.300.9L8 11.600l2.300-2.500c-.6-.6-1.400-.9-2.300-.9z" /></svg>
                                <svg viewBox="0 0 27 12"><rect x=".5" y=".5" width="22" height="11" rx="3.300" fill="none" stroke="currentColor" opacity=".4" /><rect x="2" y="2" width="19" height="8" rx="2" /><rect x="24" y="4" width="1.800" height="4" rx=".9" opacity=".5" /></svg>
                            </span>
                        </div>
                        <div v-else class="dv__bar" aria-hidden="true"><span><i></i><i></i><i></i></span><p><svg viewBox="0 0 24 24"><path d="M7 11V8a5 5 0 0 1 10 0v3M6 11h12v9H6z" /></svg>{{ props.url }}</p></div>
                        <div class="dv__page">
                            <iframe v-if="frameSrc && ready" ref="frame" :key="frameSrc" :src="frameSrc" :title="t('website.preview.frameTitle')" @load="loading = false"></iframe>
                            <div v-if="!frameSrc" class="dv__empty">{{ t('website.preview.none') }}</div>
                            <div v-else-if="loading" class="dv__load o-skel" aria-hidden="true"></div>
                        </div>
                        <i v-if="device === 'phone'" class="dv__home" aria-hidden="true"></i>
                    </div>
                </div>
                <div v-if="device === 'laptop'" class="dv__base" aria-hidden="true"><i></i></div>
            </div>
        </div>
    </div>
</template>

<style scoped>
.dv { display: grid; place-items: start center; width: 100%; height: 100%; min-height: 0; overflow: hidden; }
.dv__fit { position: relative; }
.dv__body { position: absolute; left: 0; top: 0; transform-origin: 0 0; }
.dv__screen { position: relative; display: flex; flex-direction: column; overflow: hidden; background: #fff; color: #0b0d12; transition: background .2s; }
.dv__page { position: relative; flex: 1; min-height: 0; }
.dv__page iframe { display: block; width: 100%; height: 100%; border: 0; background: #fff; }
.dv__load { position: absolute; inset: 0; border-radius: 0; }
.dv__empty { position: absolute; inset: 0; display: grid; place-items: center; padding: 40px; font: 400 17px/1.5 var(--f); color: var(--ink-3); text-align: center; }

/* phone: a titanium edge, a thin black border, the island */
.phone .dv__lid { position: absolute; inset: 0 2px; padding: 12px; border-radius: 66px; background: #08090c; box-shadow: inset 0 0 0 2.5px #8d9099, inset 0 0 0 5px #2a2c33, 0 40px 60px -34px rgba(15, 23, 42, .55); }
.phone .dv__screen { height: 100%; padding-bottom: 21px; border-radius: 54px; }
.phone .dv__cam { position: absolute; z-index: 3; top: 24px; left: 50%; width: 116px; height: 33px; margin-left: -58px; border-radius: 20px; background: #000; }
.phone .dv__cam::after { content: ''; position: absolute; right: 11px; top: 10px; width: 13px; height: 13px; border-radius: 50%; background: radial-gradient(circle at 40% 36%, #35507e, #0b1020 60%); }
.dv__status { flex: none; display: flex; align-items: flex-end; justify-content: space-between; height: 52px; padding: 0 30px 11px 42px; }
.dv__status b { font: 600 17px/1 var(--f); }
.dv__status span { display: flex; align-items: center; gap: 6px; }
.dv__status svg { height: 12.500px; fill: currentColor; }
.dv__home { position: absolute; z-index: 3; left: 50%; bottom: 8px; width: 138px; height: 5px; margin-left: -69px; border-radius: 5px; background: currentColor; pointer-events: none; }
.dv__key { position: absolute; width: 4px; border-radius: 3px; background: linear-gradient(90deg, #6d7079, #a4a7b0); }
.dv__key.a { left: 0; top: 176px; height: 34px; }
.dv__key.b { left: 0; top: 236px; height: 126px; }
.dv__key.c { right: 0; top: 262px; height: 100px; }

/* laptop: a dark lid with its camera, a browser bar, and the aluminium base in front */
.laptop .dv__lid { position: absolute; left: 92px; top: 0; width: 1316px; height: 868px; padding: 22px 18px 24px; border-radius: 30px 30px 8px 8px; background: #0b0c0f; box-shadow: inset 0 0 0 2.5px #9b9ea7, inset 0 0 0 5px #23252b; }
.laptop .dv__screen { height: 822px; border-radius: 12px 12px 0 0; }
.laptop .dv__cam { position: absolute; top: 9px; left: 50%; width: 8px; height: 8px; margin-left: -4px; border-radius: 50%; background: radial-gradient(circle at 40% 36%, #3f5b8c, #10131b 65%); }
.dv__bar { flex: none; display: flex; align-items: center; height: 46px; padding: 0 18px; border-bottom: 1px solid #dfe3ea; background: #f1f3f6; }
.dv__bar span { display: flex; gap: 9px; width: 200px; }
.dv__bar span i { width: 13px; height: 13px; border-radius: 50%; background: #ff5f57; }
.dv__bar span i:nth-child(2) { background: #febc2e; }
.dv__bar span i:nth-child(3) { background: #28c840; }
.dv__bar p { display: flex; align-items: center; justify-content: center; gap: 8px; width: 640px; height: 30px; margin: 0 auto; border-radius: 9px; background: #fff; font: 500 15px/1 var(--f); color: #475569; transform: translateX(-100px); }
.dv__bar p svg { width: 14px; fill: none; stroke: currentColor; stroke-width: 2.2; stroke-linejoin: round; }
.dv__base { position: absolute; left: 0; right: 0; bottom: 0; height: 36px; border-radius: 6px 6px 26px 26px; background: linear-gradient(180deg, #eceef2 0 3px, #cfd2d9 4px, #b9bcc5 60%, #878b95); box-shadow: 0 34px 44px -22px rgba(15, 23, 42, .5); }
.dv__base i { position: absolute; left: 50%; top: 0; width: 214px; height: 13px; margin-left: -107px; border-radius: 0 0 14px 14px; background: linear-gradient(180deg, #9a9da6, #c3c6ce); }
</style>
