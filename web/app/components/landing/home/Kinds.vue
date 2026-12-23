<script setup lang="ts">
// Every kind of business has its own website design. Search by name or browse by group; the pictures
// are the real designs (public/images/site-designs/<type>.jpg, made by scripts/site-previews.mjs) and
// each opens its live sample. Kinds and names come from GET business-types, in the page language.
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

            <ul v-if="shown.length" class="dkk__grid" aria-live="polite">
                <li v-for="k in shown" :key="k.key">
                    <NuxtLink class="dkk__card" :to="`/preview/${k.key}?group=${k.group}&type=${k.key}${lang}`">
                        <span class="dkk__pic"><img :src="`/images/site-designs/${k.key}.jpg`" width="312" height="416" alt="" loading="lazy" decoding="async" /></span>
                        <span class="dkk__name">{{ k.label }}<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 16L17 7M9.500 7H17v7.500" /></svg></span>
                    </NuxtLink>
                </li>
            </ul>
            <p v-else-if="words.length" class="dkk__none" role="status">{{ t('public.home.find.none') }}</p>
            <ul v-else class="dkk__grid" :aria-busy="pending" :aria-label="t('public.home.kinds.loading')">
                <li v-for="n in 8" :key="n"><span class="dkk__pic wait"></span></li>
            </ul>
            <p class="dkk__note">{{ t('public.home.kinds.note') }}</p>
        </div>
    </section>
</template>

<style scoped>
.dkk {
    background: #fff;
    color: var(--ink);
    padding: 120px 0;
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
    margin: 20px 0 44px;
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
.dkk__grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 36px 28px;
    margin: 0;
    padding: 0;
    list-style: none;
}
.dkk__card {
    display: block;
    color: var(--ink);
    text-decoration: none;
    border-radius: 26px;
}
.dkk__pic {
    display: block;
    padding: 7px;
    border-radius: 27px;
    background: #05070f;
    box-shadow:
        inset 0 0 0 1.5px #aeb7d0,
        inset 0 0 0 3px #2a3150,
        0 32px 40px -30px rgba(13, 19, 51, 0.6);
    transition: transform 0.35s var(--ease);
}
.dkk__pic img {
    display: block;
    width: 100%;
    height: auto;
    aspect-ratio: 3 / 4;
    border-radius: 20px;
}
.dkk__pic.wait {
    aspect-ratio: 3 / 4.1;
    background: #e9edf6;
    box-shadow: none;
}
.dkk__card:hover .dkk__pic {
    transform: translateY(-5px);
}
.dkk__name {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    margin-top: 14px;
    padding: 0 6px;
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
.dkk__none {
    margin: 0;
    padding: 34px 28px;
    border-radius: 16px;
    background: var(--paper);
    font: 400 17px/1.55 var(--f);
    color: var(--ink-2);
}
.dkk__note {
    margin: 32px 0 0;
    font: 400 13.5px/1.4 var(--f);
    color: var(--ink-3);
}

@media (max-width: 999px) {
    .dkk__grid {
        gap: 26px 16px;
    }
    .dkk__chips {
        flex-wrap: nowrap;
        overflow-x: auto;
        margin: 16px calc(var(--gut) * -1) 32px;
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
        padding: 76px 0;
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
    /* a swipe row keeps the page short on a phone */
    .dkk__grid {
        display: flex;
        gap: 14px;
        margin: 0 calc(var(--gut) * -1);
        padding: 0 var(--gut) 22px;
        overflow-x: auto;
        scroll-snap-type: x proximity;
        scroll-padding-inline: var(--gut);
        scrollbar-width: none;
    }
    .dkk__grid::-webkit-scrollbar {
        display: none;
    }
    .dkk__grid li {
        flex: 0 0 min(216px, 58vw);
        scroll-snap-align: start;
    }
    .dkk__pic {
        padding: 5px;
        border-radius: 20px;
    }
    .dkk__pic img {
        border-radius: 15px;
    }
    .dkk__name {
        margin-top: 10px;
        padding: 0 2px;
        font-size: 14.5px;
    }
    .dkk__note {
        margin-top: 10px;
    }
}
@media (prefers-reduced-motion: reduce) {
    .dkk__pic {
        transition: none;
    }
}
</style>
