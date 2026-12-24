<script setup lang="ts">
// Where the business is: Google Maps across the page with a card of address, hours and phone on it (`look` over), or the
// two side by side.
const props = defineProps<{ look?: 'over' | 'side'; tone?: 'soft' | 'night' }>();
const { s, t, place, phone, mapQuery, tap } = useSitePage();
</script>

<template>
    <section id="visit" class="sxm" :class="[`sxm--${props.look ?? 'over'}`, props.tone && `sx-${props.tone}`, { bare: !mapQuery }]">
        <div v-if="mapQuery" class="sxm__map"><SiteMap :query="mapQuery" :label="t('mapOf', { name: s.name, place })" :lang="s.locale" /></div>
        <div class="sxm__card">
            <h2 class="sx-h2">{{ t('visitTitle') }}</h2>
            <p v-if="s.address.line" class="sxm__at">{{ s.address.line }}<span v-if="s.address.landmark">{{ t('landmark') }}: {{ s.address.landmark }}</span></p>
            <dl v-if="s.hours.length">
                <div v-for="h in s.hours" :key="h.days"><dt>{{ h.days }}</dt><dd>{{ h.time }}</dd></div>
            </dl>
            <p v-if="s.contact.tel_link" class="sxm__tel"><a :href="s.contact.tel_link" @click="tap('call')">+91 {{ phone }}</a></p>
            <a v-if="s.address.directions_url" class="sx-btn" :href="s.address.directions_url" target="_blank" rel="noopener" @click="tap('directions')"><SiteIcon name="pin" />{{ t('directions') }}</a>
        </div>
    </section>
</template>

<style>
.sxm {
    position: relative;
    display: grid;
    scroll-margin-top: 72px;
}
.sxm__map {
    height: clamp(460px, 46vw, 620px);
    background: var(--soft);
}
.sxm__card {
    display: grid;
    gap: 18px;
    align-content: center;
    justify-items: start;
    background: var(--paper);
    color: var(--text);
}
.sxm__card .sx-h2 {
    font-size: clamp(27px, 2.5vw, 36px);
}
.sxm__at {
    font-size: 17.5px;
    line-height: 1.5;
    color: var(--ink);
}
.sxm__at span {
    display: block;
    margin-top: 4px;
    font-size: 16px;
    color: var(--muted);
}
.sxm dl {
    display: grid;
    width: 100%;
}
.sxm dl div {
    display: flex;
    justify-content: space-between;
    gap: 18px;
    padding-block: 9px;
    border-top: 1px solid var(--line);
    font-size: 16px;
    line-height: 1.45;
}
.sxm dt {
    color: var(--muted);
}
.sxm dd {
    text-align: right;
    color: var(--ink);
}
.sxm__tel a {
    font-size: 24px;
    font-weight: 600;
    color: var(--ink);
}
.sxm.bare .sxm__card {
    padding: var(--sec) var(--gut);
}
@media (min-width: 900px) {
    .sxm--over:not(.bare) .sxm__card {
        position: absolute;
        top: 50%;
        left: max(var(--gut), calc((100% - var(--in)) / 2));
        width: 420px;
        padding: 40px 38px;
        border-radius: var(--r);
        box-shadow: 0 18px 50px -18px rgb(0 0 0 / 0.35);
        translate: 0 -50%;
    }
    .sxm--side:not(.bare) {
        grid-template-columns: minmax(0, 1fr) minmax(0, 1.25fr);
    }
    .sxm--side .sxm__card {
        order: -1;
        padding: 56px clamp(32px, 6vw, 110px) 56px max(var(--gut), calc((100vw - var(--in)) / 2));
    }
    .sxm--side .sxm__map {
        height: 100%;
        min-height: 540px;
    }
}
@media (max-width: 899px) {
    .sxm__map {
        height: 380px;
    }
    .sxm:not(.bare) .sxm__card {
        padding: 36px var(--gut) 44px;
    }
    .sxm__card .sx-btn {
        width: 100%;
    }
}
</style>
