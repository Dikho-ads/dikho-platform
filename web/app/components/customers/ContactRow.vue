<script setup lang="ts">
// One person in the contact list, WhatsApp-style: avatar, name and time on top, status and where they came
// from below, with big one-tap WhatsApp and Call buttons. Tapping the row opens the contact sheet.
const props = defineProps<{
    name: string;
    initials?: string;
    /** new | contacted | interested | won | lost, or 'replied' for an answered enquiry */
    status?: string | null;
    sub?: string;
    snippet?: string | null;
    when?: string;
    /** Highlights the time in green, like an unread chat. */
    fresh?: boolean;
    alert?: string | null;
    optedOut?: boolean;
    waHref?: string | null;
    telHref?: string | null;
}>();
const emit = defineEmits<{ open: []; wa: []; call: [] }>();
const { t } = useI18n();

const TONE: Record<string, string> = { new: 'blue', contacted: 'violet', interested: 'amber', won: 'green', lost: '', replied: 'green' };
const AV = ['#e0e7ff:#3730a3', '#dcfce7:#166534', '#fef3c7:#92400e', '#ffe4e6:#9f1239', '#e0f2fe:#075985', '#f3e8ff:#6b21a8', '#ccfbf1:#115e59'];

const avatar = computed(() => {
    let h = 0;
    for (const ch of props.name) h = (h * 31 + ch.charCodeAt(0)) >>> 0;
    const [bg, fg] = AV[h % AV.length]!.split(':');
    return { background: bg, color: fg };
});
const letters = computed(() => props.initials || props.name.split(/\s+/).slice(0, 2).map((w) => w[0] ?? '').join('').toUpperCase());
const statusText = computed(() => (props.status === 'replied' ? t('customers.row.replied') : props.status ? t(`customers.status.${props.status}`) : ''));
</script>

<template>
    <div class="cr" role="listitem">
        <button type="button" class="cr__main" @click="emit('open')">
            <span class="cr__av" :style="avatar" aria-hidden="true">{{ letters }}</span>
            <span class="cr__body">
                <span class="cr__top">
                    <b class="cr__name">{{ name }}</b>
                    <span v-if="when" class="cr__when" :class="{ fresh }">{{ when }}</span>
                </span>
                <span class="cr__line">
                    <span v-if="status" class="o-pill cr__pill" :class="TONE[status]">{{ statusText }}</span>
                    <span v-if="optedOut" class="o-pill rose cr__pill">{{ t('customers.row.optedOut') }}</span>
                    <span v-if="sub" class="cr__sub">{{ sub }}</span>
                </span>
                <span v-if="snippet" class="cr__snip">{{ snippet }}</span>
                <span v-if="alert" class="cr__alert">{{ alert }}</span>
            </span>
        </button>
        <div class="cr__acts">
            <a v-if="waHref" :href="waHref" target="_blank" rel="noopener" class="cr__btn wa" :aria-label="t('customers.row.whatsappTo', { name })" @click="emit('wa')">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20l1.3-3.9A8 8 0 1 1 8 19z" /><path d="M9 9.5c0 3 2.5 5.5 5.5 5.5l1-1.5-2-1-1 .8a4 4 0 0 1-1.8-1.8l.8-1-1-2z" /></svg>
                <span>{{ t('customers.row.whatsapp') }}</span>
            </a>
            <a v-if="telHref" :href="telHref" class="cr__btn call" :aria-label="t('customers.row.callTo', { name })" @click="emit('call')">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2" /></svg>
                <span>{{ t('customers.row.call') }}</span>
            </a>
        </div>
    </div>
</template>

<style scoped>
.cr { display: flex; align-items: center; gap: 8px; padding: 0 16px 0 0; border-top: 1px solid var(--line); }
.cr:first-child { border-top: 0; }
.cr__main { flex: 1; min-width: 0; display: flex; align-items: center; gap: 14px; padding: 13px 4px 13px 18px; background: none; border: 0; text-align: left; font: inherit; color: inherit; cursor: pointer; min-height: 72px; }
.cr__main:hover { background: #fafbfc; }
.cr__av { width: 48px; height: 48px; border-radius: 50%; display: grid; place-items: center; flex-shrink: 0; font: 650 16px/1 var(--f); letter-spacing: .02em; }
.cr__body { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 4px; }
.cr__top { display: flex; align-items: baseline; gap: 10px; min-width: 0; }
.cr__name { flex: 1; min-width: 0; font: 600 16px/1.3 var(--f); color: var(--ink); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.cr__when { flex-shrink: 0; font: 500 12.5px/1 var(--f); color: var(--ink-3); }
.cr__when.fresh { color: var(--o-wa); font-weight: 650; }
.cr__line { display: flex; align-items: center; gap: 8px; min-width: 0; }
.cr__pill { height: 22px; padding: 0 8px; font-size: 12px; flex-shrink: 0; }
.cr__sub { font: 400 13.5px/1.35 var(--f); color: var(--ink-3); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; min-width: 0; }
.cr__snip { font: 400 14px/1.4 var(--f); color: var(--ink-2); overflow: hidden; text-overflow: ellipsis; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; }
.cr__alert { font: 600 13px/1.3 var(--f); color: var(--o-amber); }
.cr__acts { display: flex; gap: 8px; flex-shrink: 0; }
.cr__btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; height: 44px; padding: 0 16px; border-radius: 12px; font: 600 14px/1 var(--f); text-decoration: none; transition: background .15s; }
.cr__btn svg { width: 20px; height: 20px; fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; flex-shrink: 0; }
.cr__btn.wa { background: var(--o-wa); color: #fff; }
.cr__btn.wa:hover { background: #0f7a40; }
.cr__btn.call { background: var(--o-blue-bg); color: var(--o-blue); }
.cr__btn.call:hover { background: #c9dcfd; }

@media (max-width: 899px) {
    .cr { padding-right: 12px; gap: 6px; }
    .cr__main { padding: 12px 2px 12px 14px; gap: 12px; }
    .cr__btn { width: 48px; height: 48px; padding: 0; border-radius: 50%; }
    .cr__btn span { display: none; }
    .cr__btn svg { width: 22px; height: 22px; }
    .cr__acts { gap: 6px; }
}
@media (max-width: 380px) {
    .cr__av { width: 42px; height: 42px; font-size: 14px; }
    .cr__btn { width: 44px; height: 44px; }
}
</style>
