<script setup lang="ts">
// One post or story on the Posts page: the picture (finished design, or a clean tile while it is
// being made), when it goes out, the first words of the caption and ONE main action.
// mode: ready → Share · upcoming → Make picture (or Share for words-only pieces) · shared → Share again.
const props = defineProps<{ item: any; mode: 'ready' | 'upcoming' | 'shared'; busy?: boolean }>();
const emit = defineEmits<{ share: []; picture: []; skip: [] }>();
const { t } = useI18n();

const design = computed(() => props.item?.design || {});
const making = computed(() => design.value.status === 'making');
const hasPicture = computed(() => design.value.status === 'ready' && !!design.value.url);
const canPicture = computed(() => !!design.value.available && !hasPicture.value && !making.value);
const isStory = computed(() => props.item?.type === 'status' || props.item?.ratio === '9:16');
// Opening a post shows it in the editor; a post without a design is made there, each step live.
const NuxtLink = resolveComponent('NuxtLink');
const editLink = computed(() => `/app/studio/editor?id=${props.item?.id}`);
// Held while something sad or serious is happening in the area: say why, and keep sharing possible but quiet.
const hold = computed(() => (props.mode === 'shared' ? null : props.item?.hold || null));

const caption = computed(() => {
    const c = design.value.meta?.post_copy?.caption || props.item?.caption || props.item?.subline || '';
    return String(c).replace(/\s+/g, ' ').trim();
});

const CHANNEL_KEYS = ['whatsapp_status', 'broadcast', 'instagram', 'facebook', 'google'];
const when = computed(() => {
    const it = props.item;
    if (props.mode === 'shared') {
        const where = (it.channels || []).filter((c: string) => CHANNEL_KEYS.includes(c)).map((c: string) => t(`posts.channel.${c}`));
        const at = it.posted_at ? day(it.posted_at) : '';
        return where.length ? t('posts.sharedOnWhere', { date: at, where: where.join(', ') }) : t('posts.sharedOn', { date: at });
    }
    if (!it.scheduled_at) return t('posts.noDate');
    return t('posts.forDay', { day: relativeDay(it.scheduled_at), time: time(it.scheduled_at).toLowerCase() });
});

function relativeDay(v: string) {
    const a = new Date();
    a.setHours(0, 0, 0, 0);
    const b = new Date(v);
    b.setHours(0, 0, 0, 0);
    const days = Math.round((b.getTime() - a.getTime()) / 86400000);
    if (days === 0) return t('posts.today');
    if (days === 1) return t('posts.tomorrow');
    if (days > 1 && days < 7) return weekday(v, 'long');
    return day(v);
}
</script>

<template>
    <article class="o-card pt" :class="{ story: isStory }">
        <component :is="mode === 'shared' ? 'div' : NuxtLink" class="pt-pic" :to="mode === 'shared' ? undefined : editLink" :aria-label="mode === 'shared' ? undefined : t('posts.edit')">
            <PostCard :item="item" image class="pt-card" />
            <span v-if="making" class="pt-making" role="status">
                <span class="pt-spin" aria-hidden="true"></span>{{ t('posts.making') }}
            </span>
            <span class="o-pill pt-kind">{{ isStory ? t('posts.kind.story') : t('posts.kind.post') }}</span>
            <span v-if="item.occasion?.name" class="o-pill amber pt-fest">{{ item.occasion.name }}</span>
        </component>
        <div class="pt-body">
            <span class="o-label">{{ when }}</span>
            <div v-if="hold" class="pt-hold" role="note">
                <strong>{{ t('posts.onHold', { date: day(hold.until) }) }}</strong>
                <span v-if="hold.title">{{ hold.title }}<template v-if="hold.guidance"> — {{ hold.guidance }}</template></span>
            </div>
            <p v-if="caption" class="o-small pt-cap" :lang="item.language">{{ caption }}</p>
            <div class="pt-act">
                <NuxtLink v-if="mode === 'ready' && making" class="btn soft md full" :to="editLink">{{ t('posts.makingShort') }}</NuxtLink>
                <button v-else-if="mode !== 'shared' && hold && !making" type="button" class="btn soft md full" :disabled="busy" @click="emit('share')">{{ t('posts.shareAnyway') }}</button>
                <button v-else-if="mode === 'ready'" type="button" class="btn wa md full" :disabled="busy" @click="emit('share')">
                    <svg class="i s" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 12v7a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-7M12 15V3M7 8l5-5 5 5"></path></svg>{{ t('posts.share.button') }}
                </button>
                <!-- Making happens in the editor, where every step shows live. -->
                <NuxtLink v-else-if="mode === 'upcoming' && canPicture" class="btn bp md full" :to="editLink">
                    <svg class="i s" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h16v14H4zM4 15l4.5-4.5L13 15l2.5-2.5L20 17"></path></svg>{{ t('posts.makePicture') }}
                </NuxtLink>
                <NuxtLink v-else-if="mode === 'upcoming' && making" class="btn soft md full" :to="editLink">{{ t('posts.makingShort') }}</NuxtLink>
                <button v-else-if="mode === 'upcoming'" type="button" class="btn wa md full" :disabled="busy" @click="emit('share')">{{ t('posts.share.button') }}</button>
                <button v-else type="button" class="btn soft md full" @click="emit('share')">{{ t('posts.shareAgain') }}</button>
                <div v-if="mode !== 'shared'" class="pt-more">
                    <NuxtLink class="pt-link" :to="editLink">{{ t('posts.edit') }}</NuxtLink>
                    <button type="button" class="pt-link" :disabled="busy" @click="emit('skip')">{{ t('posts.skip') }}</button>
                </div>
            </div>
        </div>
    </article>
</template>

<style scoped>
.pt-hold {
    display: grid;
    gap: 2px;
    margin: 6px 0 2px;
    padding: 8px 10px;
    border-radius: var(--o-r-sm);
    background: var(--o-slate-bg);
    font-size: 13px;
    line-height: 1.4;
}
.pt {
    display: flex;
    flex-direction: column;
    overflow: hidden;
}
.pt-pic {
    position: relative;
    display: block;
    padding: 12px 12px 0;
    color: inherit;
    text-decoration: none;
}
.pt-card {
    width: 100%;
    font-size: 8.6px;
    aspect-ratio: 4 / 5 !important;
}
.pt.story .pt-card {
    aspect-ratio: 4 / 5 !important;
}
.pt-making {
    position: absolute;
    inset: 12px 12px 0;
    border-radius: 0.9em;
    background: rgba(15, 23, 42, 0.55);
    color: #fff;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 10px;
    font: 600 14px/1.3 var(--f);
    text-align: center;
    padding: 12px;
    backdrop-filter: blur(1px);
}
.pt-spin {
    width: 26px;
    height: 26px;
    border-radius: 50%;
    border: 3px solid rgba(255, 255, 255, 0.3);
    border-top-color: #fff;
    animation: pt-spin 0.9s linear infinite;
}
@keyframes pt-spin {
    to {
        transform: rotate(360deg);
    }
}
.pt-kind {
    position: absolute;
    top: 20px;
    left: 20px;
    background: rgba(255, 255, 255, 0.94);
    height: 24px;
    font-size: 12px;
}
.pt-fest {
    position: absolute;
    top: 20px;
    right: 20px;
    height: 24px;
    font-size: 12px;
    max-width: calc(100% - 110px);
    overflow: hidden;
    text-overflow: ellipsis;
}
.pt-body {
    padding: 12px 14px 14px;
    display: flex;
    flex-direction: column;
    gap: 6px;
    flex: 1;
}
.pt-cap {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    color: var(--ink-2);
}
.pt-act {
    margin-top: auto;
    padding-top: 6px;
    display: flex;
    flex-direction: column;
    gap: 4px;
}
.pt-act .btn.full {
    width: 100%;
    justify-content: center;
}
.pt-more {
    display: flex;
    justify-content: space-between;
}
.pt-link {
    min-height: 40px;
    padding: 0 6px;
    display: inline-flex;
    align-items: center;
    background: none;
    border: 0;
    color: var(--ink-3);
    font: 600 13.5px/1 var(--f);
    text-decoration: none;
    cursor: pointer;
}
.pt-link:hover {
    color: var(--ink);
}
@media (max-width: 599px) {
    .pt-pic {
        padding: 8px 8px 0;
    }
    .pt-making {
        inset: 8px 8px 0;
        font-size: 12.5px;
    }
    .pt-card {
        font-size: 6.4px;
    }
    .pt-kind {
        top: 14px;
        left: 14px;
    }
    .pt-fest {
        display: none;
    }
    .pt-body {
        padding: 10px 10px 10px;
    }
    .pt-act .btn.md {
        height: 44px;
        padding: 0 10px;
    }
}
</style>
