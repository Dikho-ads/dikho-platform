<script setup lang="ts">
// The questions owners ask before they start. All start closed and one answer is open at a time: the row grows to the height of its answer, the
// words follow it, the plus turns into a minus. Closed answers stay in the page for search engines but out of the tab order.
import { LEGAL_EMAIL } from '~/utils/legal';
const props = defineProps<{ price: string | null }>();
const { t } = useI18n();
const QUESTIONS = computed(() =>
    [
        { id: 'guarantee', q: t('public.landing.faq.guarantee.q'), a: t('public.landing.faq.guarantee.a') },
        { id: 'busy', q: t('public.landing.faq.busy.q'), a: t('public.landing.faq.busy.a') },
        props.price ? { id: 'cost', q: t('public.home.faq.cost.q'), a: t('public.home.faq.cost.a', { price: props.price }) } : null,
        { id: 'credits', q: t('public.home.faq.credits.q'), a: t('public.home.faq.credits.a') },
        { id: 'change', q: t('public.home.faq.change.q'), a: t('public.home.faq.change.a') },
        { id: 'whatsapp', q: t('public.home.faq.whatsapp.q'), a: t('public.home.faq.whatsapp.a') },
        { id: 'website', q: t('public.home.faq.website.q'), a: t('public.home.faq.website.a') },
        { id: 'languages', q: t('public.landing.faq.languages.q'), a: t('public.landing.faq.languages.a') },
    ].filter((x): x is { id: string; q: string; a: string } => !!x),
);
const open = ref<string | null>(null);
const uid = useId();
</script>

<template>
    <section id="faq" class="dkqa">
        <div class="dk-in dkqa__in">
            <div class="dkqa__side">
                <h2 class="dk-h2">{{ t('public.landing.faq.title') }}</h2>
                <p class="dk-lead">{{ t('public.home.faq.sub') }}</p>
                <div class="dkqa__help">
                    <p>{{ t('public.home.faq.help') }}</p>
                    <a :href="`mailto:${LEGAL_EMAIL}`"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3.500 6h17v12h-17zM4 6.500l8 6.500 8-6.500" /></svg>{{ LEGAL_EMAIL }}</a>
                    <NuxtLink to="/blog"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 6.500C10 5 7 4.500 3.500 5v13c3.500-.500 6.500 0 8.500 1.500 2-1.500 5-2 8.500-1.500V5C17 4.500 14 5 12 6.500zM12 6.500v13" /></svg>{{ t('public.home.footer.guides') }}</NuxtLink>
                </div>
            </div>

            <div class="dkqa__list">
                <div v-for="x in QUESTIONS" :key="x.id" class="dkqa__q" :class="{ open: open === x.id }">
                    <h3>
                        <button :id="`${uid}-${x.id}`" type="button" :aria-expanded="open === x.id" :aria-controls="`${uid}-${x.id}-a`" @click="open = open === x.id ? null : x.id">
                            {{ x.q }}<i aria-hidden="true"></i>
                        </button>
                    </h3>
                    <div :id="`${uid}-${x.id}-a`" class="dkqa__a" role="region" :aria-labelledby="`${uid}-${x.id}`">
                        <div><p>{{ x.a }}</p></div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>

<style scoped>
.dkqa {
    background: #fff;
    color: var(--ink);
    padding: 72px 0 128px;
}
.dkqa__in {
    display: grid;
    grid-template-columns: minmax(0, 0.8fr) minmax(0, 1.2fr);
    gap: 40px clamp(48px, 7vw, 120px);
    align-items: start;
}
.dkqa__side {
    position: sticky;
    top: 116px;
}
.dkqa__side .dk-lead {
    margin-top: 18px;
    max-width: 34ch;
    color: var(--ink-2);
}
.dkqa__help {
    display: grid;
    justify-items: start;
    gap: 4px;
    margin-top: 32px;
    padding-top: 24px;
    border-top: 1px solid var(--p-line);
}
.dkqa__help p {
    margin: 0 0 6px;
    font: 400 15.5px/1.5 var(--f);
    color: var(--ink-3);
}
.dkqa__help a {
    display: inline-flex;
    align-items: center;
    gap: 11px;
    min-height: 44px;
    font: 600 16px/1.3 var(--f);
    color: var(--ink);
    text-decoration: underline;
    text-decoration-color: transparent;
    text-decoration-thickness: 1.5px;
    text-underline-offset: 4px;
    transition: text-decoration-color 0.2s;
}
.dkqa__help a:hover {
    text-decoration-color: currentColor;
}
.dkqa__help svg {
    width: 22px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.8;
    stroke-linecap: round;
    stroke-linejoin: round;
}
.dkqa__q {
    position: relative;
    border-bottom: 1px solid var(--p-line);
}
.dkqa__q:first-child {
    border-top: 1px solid var(--p-line);
}
/* a marigold line draws itself over the hairline of the open question */
.dkqa__q::before {
    content: '';
    position: absolute;
    left: 0;
    right: 0;
    top: -1px;
    height: 2px;
    background: var(--mari);
    transform: scaleX(0);
    transform-origin: 0 50%;
    transition: transform 0.5s cubic-bezier(0.3, 0.7, 0.2, 1);
}
.dkqa__q.open::before {
    transform: none;
}
.dkqa__q h3 {
    margin: 0;
}
.dkqa__q button {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 24px;
    width: 100%;
    padding: 23px 4px 23px 0;
    border: 0;
    background: none;
    color: var(--ink);
    font: 600 19px/1.4 var(--f);
    text-align: left;
    cursor: pointer;
}
.dkqa__q button:focus-visible {
    outline: 2px solid var(--ink);
    outline-offset: 2px;
    border-radius: 8px;
}
/* plus to minus */
.dkqa__q i {
    position: relative;
    flex: none;
    width: 34px;
    height: 34px;
    border-radius: 50%;
    background: var(--paper);
    transition: background 0.3s;
}
.dkqa__q button:hover i {
    background: #e2e7f4;
}
.dkqa__q.open i {
    background: var(--mari);
}
.dkqa__q i::before,
.dkqa__q i::after {
    content: '';
    position: absolute;
    left: 50%;
    top: 50%;
    width: 13px;
    height: 2px;
    margin: -1px 0 0 -6.5px;
    border-radius: 2px;
    background: var(--ink);
    transition: transform 0.4s cubic-bezier(0.3, 0.7, 0.2, 1);
}
.dkqa__q i::after {
    transform: rotate(90deg);
}
.dkqa__q.open i::before {
    transform: rotate(180deg);
}
.dkqa__q.open i::after {
    transform: rotate(180deg);
}
.dkqa__a {
    display: grid;
    grid-template-rows: 0fr;
    visibility: hidden;
    transition:
        grid-template-rows 0.42s cubic-bezier(0.3, 0.7, 0.2, 1),
        visibility 0s 0.42s;
}
.dkqa__q.open .dkqa__a {
    grid-template-rows: 1fr;
    visibility: visible;
    transition:
        grid-template-rows 0.42s cubic-bezier(0.3, 0.7, 0.2, 1),
        visibility 0s;
}
.dkqa__a > div {
    min-height: 0;
    overflow: hidden;
}
.dkqa__a p {
    max-width: 60ch;
    margin: 0;
    padding: 0 56px 28px 0;
    font: 400 17px/1.62 var(--f);
    color: var(--ink-2);
    opacity: 0;
    transform: translateY(-8px);
    transition:
        opacity 0.18s,
        transform 0.42s cubic-bezier(0.3, 0.7, 0.2, 1);
}
.dkqa__q.open p {
    opacity: 1;
    transform: none;
    transition:
        opacity 0.35s 0.1s,
        transform 0.42s cubic-bezier(0.3, 0.7, 0.2, 1);
}
@media (max-width: 899px) {
    .dkqa {
        padding: 56px 0 84px;
    }
    /* the questions first, then where to ask */
    .dkqa__in {
        grid-template-columns: minmax(0, 1fr);
        gap: 28px;
    }
    .dkqa__side {
        display: contents;
    }
    .dkqa__side .dk-lead {
        margin-top: -14px;
        max-width: none;
    }
    .dkqa__help {
        order: 1;
        justify-self: stretch;
        margin-top: 0;
        padding: 20px;
        border: 0;
        border-radius: 18px;
        background: var(--paper);
    }
    .dkqa__q button {
        padding: 19px 0;
        gap: 16px;
        font-size: 17px;
    }
    .dkqa__a p {
        padding: 0 12px 22px 0;
        font-size: 16.5px;
    }
}
@media (prefers-reduced-motion: reduce) {
    .dkqa__q::before,
    .dkqa__q i::before,
    .dkqa__q i::after,
    .dkqa__a,
    .dkqa__a p {
        transition: none !important;
    }
}
</style>
