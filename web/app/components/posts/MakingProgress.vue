<script setup lang="ts">
// What is happening while Dikho makes (or changes) a post, live: each step in plain words, the design being made
// once one is chosen, and how long it has taken. Polls the post every 2 seconds; hands the finished post back.
const props = withDefaults(defineProps<{ itemId: number | string; pending?: string; compact?: boolean }>(), { pending: 'make', compact: false });
const emit = defineEmits<{ done: [item: any] }>();
const { t } = useI18n();
const api = useApi();

const STAGES: Record<string, string[]> = {
    make: ['reading', 'choosing', 'writing', 'photos', 'fitting', 'checking', 'finishing'],
    look: ['reading', 'writing', 'photos', 'fitting', 'checking', 'finishing'],
    ai: ['reading', 'changing', 'fitting', 'checking'],
    own: ['saving', 'fitting'],
    restore: ['saving', 'fitting'],
    final: ['saving', 'fitting'],
};
const steps = computed(() => STAGES[props.pending] || STAGES.make);
const stage = ref(steps.value[0]);
const template = ref<{ id: string; url: string | null } | null>(null);
// Counted from when the post was asked for (the server says), so a refresh does not start the clock again.
let started = Date.now();
const seconds = ref(0);
const queued = ref(false);
// The design service did not answer the last few checks: say so (the checks go on).
const misses = ref(0);
const reached = computed(() => Math.max(0, steps.value.indexOf(stage.value)));

let timer: ReturnType<typeof setTimeout> | null = null;
let clock: ReturnType<typeof setInterval> | null = null;
let stopped = false;
// Asks every 2 s while things move; waits longer (up to 30 s) while the service does not answer, and not at all
// while the tab is hidden.
let delay = 2000;
function schedule(ms: number) {
    if (stopped) return;
    if (timer) clearTimeout(timer);
    timer = setTimeout(tick, ms);
}
async function tick() {
    if (stopped) return;
    if (import.meta.client && document.visibilityState === 'hidden') return;
    try {
        const res = await api<any>(`content/${props.itemId}/design/progress`, { timeout: 15000 });
        const p = res.data || {};
        if (p.status && p.status !== 'making') {
            stopped = true;
            emit('done', res.item);
            return;
        }
        if (typeof p.seconds === 'number') started = Date.now() - p.seconds * 1000;
        queued.value = !!p.queued;
        if (p.stage && steps.value.includes(p.stage)) stage.value = p.stage;
        if (p.template?.url) template.value = p.template;
        if (p.unreachable) {
            misses.value += 1;
            delay = Math.min(30000, Math.max(delay * 2, (p.retry_after || 10) * 1000));
        } else {
            misses.value = 0;
            delay = (p.retry_after || 2) * 1000;
        }
    } catch {
        misses.value += 1;
        delay = Math.min(30000, delay * 2);
    }
    schedule(delay);
}
function onVisible() {
    if (document.visibilityState === 'visible') {
        delay = 2000;
        schedule(0);
    }
}
onMounted(() => {
    tick();
    clock = setInterval(() => (seconds.value = Math.round((Date.now() - started) / 1000)), 1000);
    document.addEventListener('visibilitychange', onVisible);
});
onBeforeUnmount(() => {
    stopped = true;
    if (timer) clearTimeout(timer);
    if (clock) clearInterval(clock);
    document.removeEventListener('visibilitychange', onVisible);
});
const elapsed = computed(() => (seconds.value < 60 ? t('studio.editor.progress.seconds', { n: seconds.value }) : t('studio.editor.progress.minutes', { m: Math.floor(seconds.value / 60), s: seconds.value % 60 })));
</script>

<template>
    <div class="mp" :class="{ compact }" role="status" aria-live="polite">
        <div class="mp-head">
            <span class="mp-title">{{ t(`studio.editor.progress.title.${pending in STAGES ? pending : 'make'}`) }}</span>
            <span class="mp-time">{{ elapsed }}</span>
        </div>
        <p v-if="!compact" class="mp-what">{{ t(`studio.editor.progress.what.${pending in STAGES ? pending : 'make'}`) }}</p>
        <div class="mp-body">
            <ol class="mp-steps">
                <li v-for="(s, i) in steps" :key="s" :class="{ done: i < reached, now: i === reached }">
                    <span class="mp-dot" aria-hidden="true"></span>
                    <span>{{ t(`studio.editor.progress.stage.${s}`) }}</span>
                </li>
            </ol>
            <figure v-if="template?.url && !compact" class="mp-tpl">
                <img :src="template.url" :alt="t('studio.editor.progress.templateAlt')" />
                <figcaption>{{ t('studio.editor.progress.template') }}</figcaption>
            </figure>
        </div>
        <p v-if="misses >= 2" class="mp-slow">{{ t('studio.editor.progress.unreachable') }}</p>
        <p v-if="queued" class="mp-slow">{{ t('studio.editor.progress.queued') }}</p>
        <p v-if="seconds > 150" class="mp-slow">{{ t('studio.editor.progress.slow') }}</p>
    </div>
</template>

<style scoped>
.mp {
    display: grid;
    gap: 10px;
    padding: 16px;
    border-radius: 12px;
    background: var(--card, #fff);
    border: 1px solid var(--line, #e2e8f0);
    text-align: left;
}
.mp-head {
    display: flex;
    align-items: baseline;
    gap: 10px;
}
.mp-title {
    flex: 1 1 auto;
    font-weight: 600;
    font-size: 15px;
    color: var(--ink, #0f172a);
}
.mp-time {
    font-size: 12px;
    color: var(--ink-3, #64748b);
    font-variant-numeric: tabular-nums;
}
.mp-what {
    margin: 0;
    font-size: 13px;
    line-height: 1.45;
    color: var(--ink-2, #334155);
}
.mp-body {
    display: flex;
    gap: 14px;
    align-items: flex-start;
}
.mp-steps {
    flex: 1 1 auto;
    margin: 0;
    padding: 0;
    list-style: none;
    display: grid;
    gap: 7px;
}
.mp-steps li {
    display: flex;
    align-items: center;
    gap: 9px;
    font-size: 13.5px;
    color: var(--ink-4, #94a3b8);
}
.mp-steps li.done {
    color: var(--ink-2, #334155);
}
.mp-steps li.now {
    color: var(--ink, #0f172a);
    font-weight: 600;
}
.mp-dot {
    width: 10px;
    height: 10px;
    flex: 0 0 10px;
    border-radius: 50%;
    border: 2px solid currentColor;
}
.mp-steps li.done .mp-dot {
    background: #16a34a;
    border-color: #16a34a;
}
.mp-steps li.now .mp-dot {
    border-color: #f59e0b;
    background: #fde68a;
    animation: mp-pulse 1.2s ease-in-out infinite;
}
@keyframes mp-pulse {
    50% {
        transform: scale(1.35);
    }
}
@media (prefers-reduced-motion: reduce) {
    .mp-steps li.now .mp-dot {
        animation: none;
    }
}
.mp-tpl {
    flex: 0 0 96px;
    margin: 0;
    display: grid;
    gap: 4px;
}
.mp-tpl img {
    width: 96px;
    aspect-ratio: 4 / 5;
    object-fit: contain;
    border-radius: 8px;
    background: var(--sunk, #f1f5f9);
}
.mp-tpl figcaption {
    font-size: 11.5px;
    color: var(--ink-3, #64748b);
}
.mp-slow {
    margin: 0;
    font-size: 12.5px;
    color: #92400e;
}
.compact {
    padding: 12px;
}
</style>
