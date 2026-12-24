<script setup lang="ts">
// Header of a business website. `look`: bar (white, with a line of address, hours and phone above it), center (name in the
// middle), over (clear on top of the first photo, white once the page scrolls).
const props = defineProps<{ look?: 'bar' | 'center' | 'over' }>();
const { s, t, main, phone, tap } = useSitePage();
const links = useSiteLinks();
const nav = computed(() => links.value.slice(0, 5));

const stuck = ref(false);
const open = ref(false);
const onScroll = () => (stuck.value = window.scrollY > 24);
const onKey = (e: KeyboardEvent) => e.key === 'Escape' && (open.value = false);
onMounted(() => {
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('keydown', onKey);
});
onBeforeUnmount(() => {
    window.removeEventListener('scroll', onScroll);
    window.removeEventListener('keydown', onKey);
    document.documentElement.style.overflow = '';
});
watch(open, (o) => (document.documentElement.style.overflow = o ? 'hidden' : ''));
</script>

<template>
    <div v-if="props.look !== 'over' && s.custom?.hero?.line !== false && (s.address.line || s.open_now || s.contact.tel_link)" class="sxt-line">
        <div class="sx-in">
            <span v-if="s.address.line" class="sxt-line__at"><SiteIcon name="pin" :size="15" />{{ s.address.line }}</span>
            <span v-if="s.open_now"><SiteIcon name="clock" :size="15" />{{ s.open_now.label }}</span>
            <a v-if="s.contact.tel_link" :href="s.contact.tel_link" @click="tap('call')"><SiteIcon name="phone" :size="15" />{{ phone }}</a>
        </div>
    </div>
    <header class="sxt" :class="[`sxt--${props.look ?? 'bar'}`, { stuck, open, 'sx-onphoto': props.look === 'over' && !stuck && !open }]">
        <div class="sx-in sxt__in">
            <a href="#top" class="sxt__brand" :aria-label="s.name">
                <img v-if="s.logo_url" :src="s.logo_url" alt="" width="44" height="44" />
                <span><b>{{ s.name }}</b><small>{{ s.type.label }}</small></span>
            </a>
            <nav class="sxt__nav" :aria-label="t('sections')">
                <a v-for="l in nav" :key="l.id" :href="`#${l.id}`">{{ l.text }}</a>
            </nav>
            <div class="sxt__end">
                <a v-if="s.contact.tel_link" class="sxt__tel" :href="s.contact.tel_link" @click="tap('call')"><SiteIcon name="phone" :size="17" />{{ phone }}</a>
                <a class="sx-btn small" :href="main.href" @click="tap(main.kind)">{{ main.short }}</a>
            </div>
            <button type="button" class="sxt__burger" :aria-expanded="open" aria-controls="sx-panel" :aria-label="t('openMenu')" @click="open = !open"><SiteIcon :name="open ? 'close' : 'menu'" :size="26" /></button>
        </div>
        <div v-show="open" id="sx-panel" class="sxt__panel">
            <nav :aria-label="t('sections')" @click="open = false">
                <a v-for="l in links" :key="l.id" :href="`#${l.id}`">{{ l.text }}</a>
            </nav>
            <div class="sxt__card">
                <p v-if="s.open_now">{{ s.open_now.label }}</p>
                <p v-if="s.address.line">{{ s.address.line }}</p>
                <div class="sx-acts">
                    <a class="sx-btn" :href="main.href" @click="tap(main.kind)">{{ main.text }}</a>
                    <a v-if="s.contact.tel_link && main.kind !== 'call'" class="sx-btn line" :href="s.contact.tel_link" @click="tap('call')">{{ t('callNumber', { phone }) }}</a>
                </div>
            </div>
        </div>
    </header>
</template>

<style>
.sxt-line {
    background: var(--dark);
    color: var(--dark-text);
    font-size: 13.5px;
    line-height: 1.4;
}
.sxt-line .sx-in {
    display: flex;
    gap: 6px 30px;
    padding-block: 9px;
}
.sxt-line :is(span, a) {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    white-space: nowrap;
}
.sxt-line__at.sxt-line__at {
    flex: 1;
    min-width: 0;
    white-space: normal;
}
.sxt-line a:hover {
    color: #fff;
}
.sxt {
    position: sticky;
    z-index: 30;
    top: 0;
    border-bottom: 1px solid var(--line);
    background: var(--paper);
    color: var(--ink);
    transition: background-color 0.2s, border-color 0.2s;
}
.sxt--over {
    position: fixed;
    left: 0;
    right: 0;
}
.sxt--over:not(.stuck, .open) {
    border-color: rgb(255 255 255 / 0.2);
    background: transparent;
}
.sxt__in {
    display: flex;
    align-items: center;
    gap: 36px;
    min-height: 78px;
}
.sxt__brand {
    display: flex;
    align-items: center;
    gap: 12px;
    min-width: 0;
    margin-right: auto;
    padding-block: 10px;
}
.sxt__brand img {
    flex: none;
    width: 44px;
    height: 44px;
    border-radius: min(var(--r), 8px);
    object-fit: contain;
}
.sxt__brand b {
    display: block;
    font-family: var(--head);
    font-size: 23px;
    font-weight: var(--hw);
    line-height: 1.12;
    letter-spacing: -0.005em;
    color: var(--ink);
}
.sxt__brand small {
    display: block;
    margin-top: 2px;
    font-size: 13px;
    line-height: 1.3;
    color: var(--muted);
}
.sxt__nav {
    display: flex;
    gap: clamp(16px, 2vw, 30px);
    font-size: 15.5px;
    font-weight: 500;
    line-height: 1.3;
    white-space: nowrap;
}
.sxt__nav a {
    padding-block: 8px;
    background: linear-gradient(currentColor, currentColor) left 100% / 0 1px no-repeat;
    transition: background-size 0.2s;
}
.sxt__nav a:hover {
    background-size: 100% 1px;
}
.sxt__end {
    display: flex;
    align-items: center;
    gap: 22px;
}
.sxt__tel {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-size: 15.5px;
    font-weight: 600;
    white-space: nowrap;
}
.sxt--bar .sxt__tel {
    display: none;
}
.sxt__burger {
    display: none;
    place-items: center;
    width: 48px;
    height: 48px;
    margin-right: -12px;
    border: 0;
    background: none;
    color: var(--ink);
    cursor: pointer;
}
.sxt__panel {
    display: none;
}
@media (min-width: 1100px) {
    .sxt--center .sxt__in {
        display: grid;
        grid-template-columns: 1fr auto 1fr;
    }
    .sxt--center .sxt__nav {
        order: -1;
    }
    .sxt--center .sxt__brand {
        margin: 0;
        text-align: center;
    }
    .sxt--center .sxt__brand b {
        font-size: 27px;
    }
    .sxt--center .sxt__end {
        justify-self: end;
    }
    .sxt--center .sxt__tel {
        display: none;
    }
}
@media (max-width: 1239px) {
    .sxt--over .sxt__tel {
        display: none;
    }
}
@media (max-width: 1099px) {
    .sxt__nav {
        display: none;
    }
    .sxt__burger {
        display: grid;
    }
    .sxt__in {
        gap: 14px;
        min-height: 66px;
    }
    .sxt__panel {
        display: flex;
        flex-direction: column;
        height: calc(100dvh - 67px);
        overflow-y: auto;
        border-top: 1px solid var(--line);
        background: var(--paper);
    }
    .sxt__panel nav {
        display: grid;
        padding: 10px var(--gut) 24px;
    }
    .sxt__panel nav a {
        padding: 15px 0;
        border-bottom: 1px solid var(--line);
        font-family: var(--head);
        font-size: 22px;
        font-weight: var(--hw);
        line-height: 1.25;
        color: var(--ink);
    }
    .sxt__card {
        display: grid;
        gap: 6px;
        margin-top: auto;
        padding: 22px var(--gut) 34px;
        background: var(--soft);
        font-size: 15px;
        line-height: 1.45;
    }
    .sxt__card .sx-acts {
        margin-top: 12px;
    }
    .sxt__card .sx-btn {
        flex: 1 1 100%;
    }
}
@media (max-width: 719px) {
    .sxt-line .sx-in {
        align-items: center;
        justify-content: space-between;
        gap: 14px;
    }
    .sxt-line span {
        min-width: 0;
        white-space: normal;
    }
    .sxt-line__at.sxt-line__at {
        display: none;
    }
    .sxt__end {
        display: none;
    }
    .sxt__brand b {
        font-size: 20px;
    }
}
</style>
