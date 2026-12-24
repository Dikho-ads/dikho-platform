<script setup lang="ts">
// The business menu at the top of the sidebar: every business this account owns or works in,
// switching between them, business settings, and adding a new business (GET/POST businesses,
// POST businesses/{id}/switch). Each business has its own plan; switching reloads the app.
// `inline` renders the list without the trigger (the phone menu sheet). `page` is the dropdown at the top
// of Settings: it opens under its own button, and the sidebar's link to settings is left out. Switching from
// the settings page stays on the same tab, now for the picked business; `unsaved` asks before edits are lost.
import type { Business } from '~/stores/auth';

const props = withDefaults(defineProps<{ inline?: boolean; page?: boolean; unsaved?: boolean }>(), { inline: false, page: false, unsaved: false });

const { t } = useI18n();
const auth = useAuth();
const api = useApi();
const toast = useToast();
const route = useRoute();
const { confirm } = useConfirm();

const open = ref(props.inline);
const list = ref<Business[] | null>(null);
const loading = ref(false);
const busy = ref<number | 'add' | null>(null);
const adding = ref(false);
const name = ref('');
const nameErr = ref('');
const root = ref<HTMLElement | null>(null);
const nameInput = ref<HTMLInputElement | null>(null);

const shop = computed(() => auth.shop);
const packageName = computed(() => auth.account?.package?.name ?? '');

async function load() {
    loading.value = true;
    try {
        list.value = (await api<{ data: Business[] }>('businesses')).data;
    } catch (e) {
        toast.error(toApiError(e).message);
    } finally {
        loading.value = false;
    }
}

// The sidebar clips overflow (and is only an icon rail on mid-size screens), so the popover is
// placed against the window, under the trigger.
const trigger = ref<HTMLElement | null>(null);
const popStyle = ref<Record<string, string>>({});
function place() {
    const r = trigger.value?.getBoundingClientRect();
    if (!r) return;
    const width = Math.min(300, window.innerWidth - 16);
    popStyle.value = { position: 'fixed', top: `${Math.round(r.bottom + 6)}px`, left: `${Math.round(Math.max(8, Math.min(r.left, window.innerWidth - width - 8)))}px`, width: `${width}px` };
}
function toggle() {
    if (!open.value && !props.page) place();
    open.value = !open.value;
}
function onResize() {
    if (!props.inline && open.value) open.value = false;
}
watch(
    open,
    (isOpen) => {
        if (isOpen && !list.value) load();
        if (!isOpen) {
            adding.value = false;
            nameErr.value = '';
        }
    },
    { immediate: true },
);

async function pick(b: Business) {
    if (b.current || busy.value) return;
    if (props.unsaved) {
        const leave = await confirm({ title: t('common.business.unsavedTitle'), body: t('common.business.unsavedBody', { name: shop.value?.name ?? '' }), confirm: t('common.business.unsavedLeave') });
        if (!leave) return;
    }
    busy.value = b.id;
    try {
        await auth.switchBusiness(b.id, route.path === '/app/settings' ? route.fullPath : undefined);
    } catch (e) {
        toast.error(toApiError(e).message);
        busy.value = null;
    }
}

async function startAdding() {
    adding.value = true;
    await nextTick();
    nameInput.value?.focus();
}

async function add() {
    const value = name.value.trim();
    if (value.length < 2) return (nameErr.value = t('common.business.nameShort'));
    busy.value = 'add';
    try {
        await auth.addBusiness(value);
    } catch (e) {
        const err = toApiError(e);
        nameErr.value = err.field('name') || err.message;
        busy.value = null;
    }
}

// Close on Escape or a click outside (popover only).
function onKey(e: KeyboardEvent) {
    if (e.key === 'Escape' && open.value && !props.inline) open.value = false;
}
function onDoc(e: MouseEvent) {
    if (!props.inline && open.value && root.value && !root.value.contains(e.target as Node)) open.value = false;
}
onMounted(() => {
    document.addEventListener('keydown', onKey);
    document.addEventListener('mousedown', onDoc);
    window.addEventListener('resize', onResize);
});
onBeforeUnmount(() => {
    document.removeEventListener('keydown', onKey);
    document.removeEventListener('mousedown', onDoc);
    window.removeEventListener('resize', onResize);
});
watch(
    () => route.fullPath,
    () => {
        if (!props.inline) open.value = false;
    },
);
</script>

<template>
    <div ref="root" class="bm" :class="{ 'bm--inline': inline, 'bm--page': page }">
        <button v-if="!inline" ref="trigger" type="button" class="shop bm__trigger" :aria-expanded="open" aria-haspopup="true" :aria-label="t('common.business.openMenu')" :title="shop?.name" @click="toggle">
            <img v-if="shop?.logo_url" class="bm__logo" :src="shop.logo_url" alt="" />
            <span v-else class="mt sm">{{ shop?.initials }}</span>
            <span class="grow lbl"><b>{{ shop?.name }}</b><span>{{ shop?.city || shop?.category_label }} · {{ packageName }}</span></span>
            <svg class="i s lbl" viewBox="0 0 24 24" aria-hidden="true" style="color: #94a3b8"><path d="M8 9l4-4 4 4M8 15l4 4 4-4"></path></svg>
        </button>

        <div v-if="open" class="bm__pop" :class="{ panel: !inline }" :style="inline || page ? undefined : popStyle" role="group" :aria-label="t('common.business.title')">
            <span class="bm__head">{{ t('common.business.title') }}</span>
            <span v-if="page" class="bm__hint">{{ t('common.business.pageHint') }}</span>

            <LoadState v-if="loading && !list" :pending="true" :rows="2" />
            <ul v-else class="bm__list">
                <li v-for="b in list" :key="b.id">
                    <button type="button" class="bm__item" :class="{ on: b.current }" :aria-current="b.current ? 'true' : undefined" :disabled="busy !== null && busy !== b.id" @click="pick(b)">
                        <img v-if="b.logo_url" class="bm__logo" :src="b.logo_url" alt="" />
                        <span v-else class="mt sm">{{ b.initials }}</span>
                        <span class="bm__text">
                            <b>{{ b.name }}</b>
                            <span>
                                {{ b.setup_complete ? (b.place ?? '') : t('common.business.notSetUp') }}<template v-if="b.package"> · {{ b.package.name }}</template><template v-if="b.role && b.role !== 'owner'"> · {{ b.role_label }}</template>
                            </span>
                        </span>
                        <span v-if="busy === b.id" class="bm__spin" aria-hidden="true"></span>
                        <svg v-else-if="b.current" class="i s bm__tick" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"></path></svg>
                    </button>
                </li>
            </ul>

            <div class="bm__foot">
                <NuxtLink v-if="!page" class="bm__act" to="/app/settings?tab=shop">
                    <svg class="i s" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 9.5V20h16V9.5M3 4h18l-1.5 5.5a2.6 2.6 0 0 1-5 0 2.6 2.6 0 0 1-5 0 2.6 2.6 0 0 1-5 0z"></path></svg>
                    {{ auth.can('business') ? t('common.business.settings') : t('common.business.details') }}
                </NuxtLink>

                <button v-if="!adding" type="button" class="bm__act" @click="startAdding">
                    <svg class="i s" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"></path></svg>
                    {{ t('common.business.add') }}
                </button>
                <form v-else class="bm__add" novalidate @submit.prevent="add">
                    <label class="lab" for="bm-name">{{ t('common.business.name') }}</label>
                    <input id="bm-name" ref="nameInput" v-model="name" class="in" maxlength="80" autocomplete="organization" :aria-invalid="!!nameErr" @input="nameErr = ''" />
                    <span v-if="nameErr" class="err">{{ nameErr }}</span>
                    <span v-else class="hint">{{ t('common.business.addHint') }}</span>
                    <span class="bm__addrow">
                        <button type="button" class="btn bg sm" :disabled="busy === 'add'" @click="adding = false">{{ t('common.business.cancel') }}</button>
                        <button type="submit" class="btn bp sm" :disabled="busy === 'add'">{{ busy === 'add' ? t('common.business.adding') : t('common.business.addCta') }}</button>
                    </span>
                </form>
            </div>
        </div>
    </div>
</template>

<style scoped>
.bm {
    position: relative;
}
.bm__trigger {
    width: 100%;
}
.bm__logo {
    flex: 0 0 auto;
    width: 30px;
    height: 30px;
    border-radius: 8px;
    object-fit: contain;
    background: #fff;
    box-shadow: inset 0 0 0 1px var(--line);
}
.bm__pop {
    position: absolute;
    left: 0;
    top: calc(100% + 6px);
    z-index: 30;
    width: 300px;
    padding: 8px;
    display: flex;
    flex-direction: column;
    gap: 4px;
    box-shadow: 0 18px 40px rgba(15, 23, 42, 0.16);
}
.bm--inline .bm__pop {
    position: static;
    width: auto;
    padding: 0;
    box-shadow: none;
}
/* the dropdown at the top of Settings, opening from its right edge */
.bm--page {
    width: 300px;
    max-width: 100%;
}
.bm--page .bm__trigger {
    min-height: 50px;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.05);
}
.bm--page .bm__trigger:hover,
.bm--page .bm__trigger[aria-expanded='true'] {
    border-color: var(--ink-3);
}
.bm--page .bm__trigger:focus-visible {
    outline: 2px solid var(--ink);
    outline-offset: 2px;
}
/* never an icon rail here: the name always shows */
.bm--page .bm__trigger .lbl {
    display: block;
    min-width: 0;
}
.bm--page .bm__trigger b,
.bm--page .bm__trigger .lbl > span {
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.bm--page .bm__trigger .lbl > span {
    display: block;
}
.bm--page .bm__pop {
    left: auto;
    right: 0;
    width: 320px;
    max-width: calc(100vw - 28px);
}
.bm__hint {
    padding: 0 8px 6px;
    font: 400 12.5px/1.45 var(--f);
    color: var(--ink-3);
}
.bm__head {
    padding: 6px 8px 4px;
    font: 600 12px/1.3 var(--f);
    color: var(--ink-3);
}
.bm__list {
    list-style: none;
    margin: 0;
    padding: 0;
    max-height: 300px;
    overflow-y: auto;
}
.bm__item {
    display: flex;
    align-items: center;
    gap: 10px;
    width: 100%;
    padding: 8px;
    border: 0;
    border-radius: 9px;
    background: none;
    text-align: left;
    color: var(--ink);
    cursor: pointer;
}
.bm__item:hover:not(:disabled) {
    background: var(--bg);
}
.bm__item.on {
    background: #f1f5f9;
    cursor: default;
}
.bm__item:disabled:not(.on) {
    opacity: 0.55;
    cursor: default;
}
.bm__item:focus-visible,
.bm__act:focus-visible {
    outline: 2px solid var(--ink);
    outline-offset: -2px;
}
.bm__text {
    flex: 1;
    min-width: 0;
    display: flex;
    flex-direction: column;
    gap: 2px;
}
.bm__text b {
    font: 600 13.5px/1.25 var(--f);
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.bm__text span {
    font-size: 12px;
    color: var(--ink-3);
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.bm__tick {
    color: var(--ok);
    stroke-width: 2.4;
}
.bm__spin {
    width: 16px;
    height: 16px;
    border-radius: 50%;
    border: 2px solid var(--line-2);
    border-top-color: var(--ink);
    animation: bm-spin 0.7s linear infinite;
}
@keyframes bm-spin {
    to {
        transform: rotate(360deg);
    }
}
.bm__foot {
    margin-top: 4px;
    padding-top: 6px;
    border-top: 1px solid var(--line);
    display: flex;
    flex-direction: column;
    gap: 2px;
}
.bm__act {
    display: flex;
    align-items: center;
    gap: 10px;
    width: 100%;
    height: 38px;
    padding: 0 10px;
    border: 0;
    border-radius: 9px;
    background: none;
    color: var(--ink-2);
    font: 500 13.5px/1 var(--f);
    text-decoration: none;
    cursor: pointer;
}
.bm__act:hover {
    background: var(--bg);
    color: var(--ink);
}
.bm__add {
    display: flex;
    flex-direction: column;
    gap: 6px;
    padding: 8px;
}
.bm__addrow {
    display: flex;
    justify-content: flex-end;
    gap: 6px;
    margin-top: 2px;
}
@media (max-width: 640px) {
    .bm--page,
    .bm--page .bm__pop {
        width: 100%;
        max-width: none;
    }
}
@media (prefers-reduced-motion: reduce) {
    .bm__spin {
        animation: none;
    }
}
</style>
