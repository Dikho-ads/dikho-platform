<script setup lang="ts">
// Every kind of business has its own website design. Search by name or browse by group; the pictures
// are the real designs at the height of a phone (public/images/site-designs/phone/<type>.jpg, made by
// scripts/site-previews.mjs --phones) and each opens its live sample. The phones stand in one row from
// edge to edge, down into the next section. Kinds and names come from GET business-types, in the page language.
type Catalog = { groups: { key: string; label: string; types: { key: string; label: string }[] }[] };
const POPULAR = ['mobile_shop', 'restaurant', 'salon', 'kirana_store', 'clinic', 'coaching', 'gym', 'beauty_parlour'];

const { t, locale } = useI18n();
const { data: catalog, pending } = useApiData<Catalog>(() => `business-types-${locale.value}`, 'business-types', { lazy: true, watch: [locale] });

const groups = computed(() => catalog.value?.groups ?? []);
const all = computed(() => groups.value.flatMap((g) => g.types.map((ty) => ({ key: ty.key, group: g.key, label: ty.label, find: `${ty.label} ${ty.key.replaceAll('_', ' ')} ${g.label}`.toLowerCase() }))));
const pick = ref('popular');
const q = ref('');
const words = computed(() => q.value.trim().toLowerCase().split(/\s+/).filter(Boolean));
const shown = computed(() => {
    if (words.value.length) return all.value.filter((x) => words.value.every((w) => x.find.includes(w))).slice(0, 12);
    if (pick.value === 'popular') return POPULAR.map((k) => all.value.find((x) => x.key === k)).filter((x) => !!x);
    return all.value.filter((x) => x.group === pick.value);
});
function browse(key: string) {
    q.value = '';
    pick.value = key;
}
const row = ref<HTMLElement | null>(null);
const edge = ref({ start: true, end: false });
function onRow() {
    const el = row.value;
    if (el) edge.value = { start: el.scrollLeft < 8, end: el.scrollLeft + el.clientWidth > el.scrollWidth - 8 };
}
function walk(dir: number) {
    const calm = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;
    row.value?.scrollBy({ left: dir * Math.max(260, row.value.clientWidth * 0.6), behavior: calm ? 'auto' : 'smooth' });
}
watch(shown, () => nextTick(() => {
    row.value?.scrollTo({ left: 0 });
    onRow();
}));
onMounted(onRow);
const lang = computed(() => (locale.value === 'en' ? '' : `&lang=${locale.value}`));
</script>

<template>
    <section id="kinds" class="dkk">
        <div class="dk-in">
            <header class="dkk__head">
                <h2 class="dk-h2">{{ t('public.home.kinds.title') }}</h2>
                <p class="dk-lead">{{ t('public.home.kinds.sub') }}</p>
            </header>

            <div class="dkk__find">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10.500 4a6.500 6.500 0 1 0 0 13 6.500 6.500 0 0 0 0-13zM20 20l-4.800-4.800" /></svg>
                <input v-model="q" type="text" inputmode="search" enterkeyhint="search" autocomplete="off" :aria-label="t('public.home.find.label')" :placeholder="t('public.home.find.ph')" @keydown.esc="q = ''" />
                <button v-if="q" type="button" :aria-label="t('public.home.find.clear')" @click="q = ''"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 7l10 10M17 7L7 17" /></svg></button>
            </div>
            <div class="dkk__chips" role="group" :aria-label="t('public.home.kinds.groups')">
                <button type="button" :class="{ on: !words.length && pick === 'popular' }" :aria-pressed="!words.length && pick === 'popular'" @click="browse('popular')">{{ t('public.home.kinds.all') }}</button>
                <button v-for="g in groups" :key="g.key" type="button" :class="{ on: !words.length && pick === g.key }" :aria-pressed="!words.length && pick === g.key" @click="browse(g.key)">{{ g.label }}</button>
            </div>

            <div class="dkk__walk">
                <p>{{ t('public.home.kinds.note') }}</p>
                <button type="button" :disabled="edge.start" :aria-label="t('public.home.find.prev')" @click="walk(-1)"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H6M11.500 6l-6 6 6 6" /></svg></button>
                <button type="button" :disabled="edge.end" :aria-label="t('public.home.find.next')" @click="walk(1)"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h13M12.500 6l6 6-6 6" /></svg></button>
            </div>
        </div>

        <div class="dkk__wall">
            <ul v-if="shown.length" ref="row" class="dkk__row" aria-live="polite" @scroll.passive="onRow">
                <li v-for="k in shown" :key="k.key">
                    <NuxtLink class="dkk__card" :to="`/preview/${k.key}?group=${k.group}&type=${k.key}${lang}`">
                        <span class="dkk__name">{{ k.label }}<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 16L17 7M9.500 7H17v7.500" /></svg></span>
                        <span class="dkk__pic">
                            <span class="dkk__bar" aria-hidden="true">10:15<svg viewBox="0 0 24 12"><rect x="1" y="1" width="18" height="10" rx="3" /><path d="M4 4v4M7.500 4v4M11 4v4M22 4.500v3" /></svg></span>
                            <img :src="`/images/site-designs/phone/${k.key}.jpg`" width="312" height="676" alt="" loading="lazy" decoding="async" />
                        </span>
                    </NuxtLink>
                </li>
            </ul>
            <p v-else-if="words.length" class="dkk__none" role="status">{{ t('public.home.find.none') }}</p>
            <ul v-else class="dkk__row" :aria-busy="pending" :aria-label="t('public.home.kinds.loading')">
                <li v-for="n in 6" :key="n"><span class="dkk__name">&nbsp;</span><span class="dkk__pic wait"></span></li>
            </ul>
        </div>
    </section>
</template>

<style scoped>
.dkk {
    /* the row stands half on the night of the next section */
    --drop: 210px;
    position: relative;
    z-index: 1;
    background: linear-gradient(180deg, #fff calc(100% - var(--drop)), #0a0e2c 0);
    color: var(--ink);
    padding: 96px 0 0;
}
.dkk__head {
    display: grid;
    grid-template-columns: minmax(0, 1.25fr) minmax(0, 1fr);
    align-items: end;
    gap: 20px 72px;
}
.dkk__head .dk-h2 {
    max-width: 14ch;
}
.dkk__head .dk-lead {
    max-width: 44ch;
    color: var(--ink-2);
}
.dkk svg {
    fill: none;
    stroke: currentColor;
    stroke-width: 2.1;
    stroke-linecap: round;
    stroke-linejoin: round;
}
.dkk__find {
    position: relative;
    max-width: 560px;
    margin-top: 48px;
}
.dkk__find > svg {
    position: absolute;
    left: 20px;
    top: 50%;
    width: 22px;
    margin-top: -11px;
    color: var(--ink-3);
    pointer-events: none;
}
.dkk__find input {
    width: 100%;
    height: 60px;
    padding: 0 60px 0 54px;
    border: 0;
    border-radius: 16px;
    background: var(--paper);
    box-shadow: inset 0 0 0 1px #cfd6e8;
    color: var(--ink);
    font: 500 17px/1 var(--f);
    outline: none;
    transition: box-shadow 0.2s;
}
.dkk__find input::placeholder {
    color: var(--ink-3);
    font-weight: 400;
    opacity: 1;
}
.dkk__find input:focus {
    background: #fff;
    box-shadow: inset 0 0 0 2px var(--ink);
}
.dkk__find button {
    position: absolute;
    right: 8px;
    top: 8px;
    display: grid;
    place-items: center;
    width: 44px;
    height: 44px;
    border: 0;
    border-radius: 11px;
    background: none;
    color: var(--ink-3);
    cursor: pointer;
}
.dkk__find button svg {
    width: 20px;
}
.dkk__chips {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin: 20px 0 0;
}
.dkk__chips button {
    height: 40px;
    padding: 0 15px;
    border: 0;
    border-radius: 10px;
    background: transparent;
    box-shadow: inset 0 0 0 1px var(--p-line);
    color: var(--ink-2);
    font: 500 14.5px/1 var(--f);
    white-space: nowrap;
    cursor: pointer;
    transition:
        background 0.2s,
        color 0.2s,
        box-shadow 0.2s;
}
.dkk__chips button:hover {
    box-shadow: inset 0 0 0 1px var(--ink-3);
}
.dkk__chips button.on {
    background: var(--night);
    box-shadow: none;
    color: #fff;
}
.dkk__chips button:focus-visible,
.dkk__find button:focus-visible,
.dkk__card:focus-visible {
    outline: 2px solid var(--ink);
    outline-offset: 3px;
}
.dkk__walk {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-top: 40px;
}
.dkk__walk p {
    margin: 0 auto 0 0;
    font: 400 14px/1.4 var(--f);
    color: var(--ink-3);
}
.dkk__walk button {
    display: grid;
    place-items: center;
    width: 48px;
    height: 48px;
    border: 0;
    border-radius: 50%;
    background: var(--night);
    color: #fff;
    cursor: pointer;
    transition: opacity 0.2s;
}
.dkk__walk button:disabled {
    opacity: 0.22;
    cursor: default;
}
.dkk__walk svg {
    width: 20px;
}
.dkk__walk button:focus-visible {
    outline: 2px solid var(--ink);
    outline-offset: 3px;
}
.dkk__wall {
    min-height: 590px;
}
.dkk__row {
    display: flex;
    gap: 30px;
    margin: 0;
    padding: 20px var(--bleed) 30px;
    list-style: none;
    overflow-x: auto;
    scroll-snap-type: x proximity;
    scroll-padding-inline: var(--bleed);
    scrollbar-width: none;
}
.dkk__row::-webkit-scrollbar {
    display: none;
}
.dkk__row li {
    flex: 0 0 238px;
    scroll-snap-align: start;
}
.dkk__card {
    display: block;
    color: var(--ink);
    text-decoration: none;
    border-radius: 26px;
}
.dkk__name {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    min-height: 24px;
    margin-bottom: 12px;
    padding: 0 8px;
    font: 600 16px/1.3 var(--f);
}
.dkk__name svg {
    flex: none;
    width: 18px;
    color: var(--ink-3);
    transition:
        transform 0.25s var(--ease),
        color 0.2s;
}
.dkk__card:hover .dkk__name svg {
    color: var(--ink);
    transform: translate(2px, -2px);
}
.dkk__pic {
    display: block;
    position: relative;
    padding: 8px;
    border-radius: 36px;
    background: #05070f;
    box-shadow:
        inset 0 0 0 1.5px #aeb7d0,
        inset 0 0 0 3px #2a3150,
        0 40px 50px -34px rgba(3, 6, 28, 0.8);
    transition: transform 0.35s var(--ease);
}
/* side buttons of the phone */
.dkk__pic::before,
.dkk__pic::after {
    content: '';
    position: absolute;
    right: -2px;
    top: 118px;
    width: 3px;
    height: 58px;
    border-radius: 0 2px 2px 0;
    background: #59627f;
}
.dkk__pic::after {
    top: 194px;
    height: 34px;
}
.dkk__bar {
    position: relative;
    display: flex;
    align-items: center;
    justify-content: space-between;
    height: 25px;
    padding: 0 14px 0 17px;
    font: 600 11px/1 var(--f);
    color: #e9ecf7;
}
.dkk__bar::before {
    content: '';
    position: absolute;
    left: 50%;
    top: 6px;
    width: 11px;
    height: 11px;
    margin-left: -5.5px;
    border-radius: 50%;
    background: #1a2140;
    box-shadow: inset 0 0 0 2.5px #0c1022;
}
.dkk__bar svg {
    width: 21px;
    stroke-width: 1.6;
}
.dkk__pic img {
    display: block;
    width: 100%;
    height: auto;
    aspect-ratio: 312 / 676;
    border-radius: 7px 7px 28px 28px;
}
.dkk__pic.wait::before,
.dkk__pic.wait::after {
    display: none;
}
.dkk__pic.wait {
    aspect-ratio: 238 / 522;
    background: #dfe5f2;
    box-shadow: none;
}
.dkk__card:hover .dkk__pic {
    transform: translateY(-5px);
}
.dkk__none {
    margin: 20px var(--bleed) 0;
    max-width: 60ch;
    font: 400 19px/1.55 var(--f);
    color: var(--ink-2);
}

@media (max-width: 999px) {
    .dkk__chips {
        flex-wrap: nowrap;
        overflow-x: auto;
        margin: 16px calc(var(--gut) * -1) 0;
        padding: 2px var(--gut);
        scrollbar-width: none;
    }
    .dkk__chips::-webkit-scrollbar {
        display: none;
    }
    .dkk__chips button {
        flex: none;
        height: 44px;
    }
}
@media (max-width: 819px) {
    .dkk {
        --drop: 180px;
        padding: 24px 0 0;
    }
    .dkk__head {
        grid-template-columns: minmax(0, 1fr);
    }
    .dkk__find {
        max-width: none;
        margin-top: 30px;
    }
}
@media (max-width: 599px) {
    .dkk__walk {
        margin-top: 22px;
    }
    .dkk__walk button {
        display: none;
    }
    .dkk__walk p {
        font-size: 13px;
    }
    .dkk__wall {
        min-height: 520px;
    }
    .dkk__row {
        gap: 14px;
        padding: 18px var(--gut) 24px;
    }
    .dkk__row li {
        flex-basis: min(208px, 56vw);
    }
    .dkk__pic {
        padding: 6px;
        border-radius: 31px;
    }
    .dkk__pic img {
        border-radius: 6px 6px 25px 25px;
    }
    .dkk__name {
        margin-bottom: 9px;
        padding: 0 4px;
        font-size: 14.5px;
    }
}
@media (prefers-reduced-motion: reduce) {
    .dkk__pic {
        transition: none;
    }
}
</style>
