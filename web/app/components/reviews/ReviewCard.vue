<script setup lang="ts">
// One review: stars, comment, who and when, and what the owner can do about it: WhatsApp them, keep a private
// reply note, mark it handled, and choose whether it shows on the website. Low ratings are never hidden.
const props = defineProps<{ item: any; waHref?: string | null }>();
const emit = defineEmits<{ patch: [id: number, body: Record<string, any>] }>();
const { t, te } = useI18n();

const low = computed(() => props.item.rating <= 3);
const handled = computed(() => !!props.item.resolved_at);
const who = computed(() => props.item.name || props.item.customer?.name || t('reviews.anonymous'));
const letters = computed(() => (props.item.name || props.item.customer?.name || '?').trim().split(/\s+/).slice(0, 2).map((w: string) => w[0] ?? '').join('').toUpperCase());
const from = computed(() => (props.item.source && te(`reviews.source.${props.item.source}`) ? t(`reviews.source.${props.item.source}`) : ''));
const when = computed(() => (props.item.created_at ? day(props.item.created_at) : ''));

const editing = ref(false);
const note = ref(props.item.reply || '');
const busy = ref(false);
watch(() => props.item.reply, (v) => (note.value = v || ''));
function saveNote() {
    emit('patch', props.item.id, { reply: note.value.trim() || null });
    editing.value = false;
}
</script>

<template>
    <article class="rc" :class="{ low: low && !handled, done: handled }" role="listitem">
        <header class="rc__top">
            <span class="rc__av" aria-hidden="true">{{ letters }}</span>
            <div class="rc__who">
                <b>{{ who }}</b>
                <span class="o-small">{{ [when, from].filter(Boolean).join(' · ') }}</span>
            </div>
            <ReviewsReviewStars :rating="item.rating" :size="20" />
        </header>

        <p v-if="item.comment" class="rc__text">{{ item.comment }}</p>
        <p v-else class="rc__text mute">{{ t('reviews.noComment') }}</p>

        <div v-if="item.reply && !editing" class="rc__note">
            <span class="o-small">{{ t('reviews.reply.yours') }}</span>
            <p>{{ item.reply }}</p>
        </div>
        <div v-if="editing" class="rc__edit">
            <label class="o-field">
                <span class="o-label">{{ t('reviews.reply.label') }}</span>
                <textarea v-model="note" class="o-input" rows="3" maxlength="1000" :placeholder="t('reviews.reply.ph')" />
            </label>
            <div class="o-actions">
                <button type="button" class="btn md bp" @click="saveNote">{{ t('reviews.reply.save') }}</button>
                <button type="button" class="btn md bs" @click="editing = false">{{ t('reviews.reply.cancel') }}</button>
            </div>
        </div>

        <div class="rc__acts">
            <a v-if="waHref" :href="waHref" target="_blank" rel="noopener" class="btn md rc__wa" :aria-label="t('reviews.whatsapp', { name: who })">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20l1.3-3.9A8 8 0 1 1 8 19z" /></svg>
                WhatsApp
            </a>
            <button v-if="!editing" type="button" class="btn md bs" @click="editing = true">{{ item.reply ? t('reviews.reply.edit') : t('reviews.reply.add') }}</button>
            <button v-if="low || handled" type="button" class="btn md" :class="handled ? 'bs' : 'soft'" :disabled="busy" @click="emit('patch', item.id, { resolved: !handled })">
                {{ handled ? t('reviews.reopen') : t('reviews.markHandled') }}
            </button>
            <span v-if="handled" class="o-pill green">{{ t('reviews.handled') }}</span>
        </div>

        <label class="rc__show">
            <input type="checkbox" role="switch" :checked="item.show_on_site" @change="emit('patch', item.id, { show_on_site: ($event.target as HTMLInputElement).checked })" />
            <span class="rc__sw" aria-hidden="true"></span>
            <span>{{ t('reviews.showOnSite') }}</span>
        </label>
    </article>
</template>

<style scoped>
.rc { display: flex; flex-direction: column; gap: 12px; padding: 18px; border-top: 1px solid var(--line); }
.rc:first-child { border-top: 0; }
.rc.low { background: #fffaf5; box-shadow: inset 4px 0 0 var(--o-amber, #d97706); }
.rc.done { background: #fafbfc; }
.rc__top { display: flex; align-items: center; gap: 12px; }
.rc__av { width: 44px; height: 44px; border-radius: 50%; flex-shrink: 0; display: grid; place-items: center; background: #e0e7ff; color: #3730a3; font: 700 15px/1 var(--f); }
.rc__who { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 2px; }
.rc__who b { font: 600 16px/1.25 var(--f); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.rc__text { margin: 0; font: 400 16px/1.5 var(--f); color: var(--ink); overflow-wrap: anywhere; }
.rc__text.mute { color: var(--ink-3); font-style: italic; }
.rc__note { padding: 10px 14px; border-radius: 12px; background: var(--sunk); }
.rc__note p { margin: 2px 0 0; font: 400 15px/1.45 var(--f); overflow-wrap: anywhere; }
.rc__edit { display: flex; flex-direction: column; gap: 10px; }
.rc__acts { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
.rc__wa { background: #25d366; color: #052e16; border: 0; gap: 8px; }
.rc__wa svg { width: 18px; height: 18px; fill: none; stroke: currentColor; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }
.rc__show { display: flex; align-items: center; gap: 12px; min-height: 44px; font: 500 14.5px/1.3 var(--f); color: var(--ink-2); cursor: pointer; position: relative; }
.rc__show input { position: absolute; opacity: 0; width: 52px; height: 44px; margin: 0; cursor: pointer; }
.rc__sw { width: 44px; height: 26px; border-radius: 99px; background: #cbd5e1; position: relative; flex-shrink: 0; transition: background .15s; }
.rc__sw::after { content: ""; position: absolute; top: 3px; left: 3px; width: 20px; height: 20px; border-radius: 50%; background: #fff; box-shadow: 0 1px 3px rgba(0, 0, 0, .3); transition: transform .15s; }
.rc__show input:checked + .rc__sw { background: var(--o-green, #16a34a); }
.rc__show input:checked + .rc__sw::after { transform: translateX(18px); }
.rc__show input:focus-visible + .rc__sw { outline: 3px solid rgba(15, 23, 42, .3); outline-offset: 2px; }
</style>
