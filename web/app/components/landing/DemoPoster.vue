<script setup lang="ts">
// The sample shop's offer post, drawn in code the way Dikho makes posts: the shop's colours,
// the words in the customer's language. `reveal` builds it up (0 blank, 1 colour and headline,
// 2 everything). The text is fixed per language on purpose: the demo shows one post in three
// languages whatever language the page is in. <LandingDemoPoster lang="mr" :reveal="2" :width="240" />
const props = withDefaults(defineProps<{ lang?: 'en' | 'hi' | 'mr'; reveal?: number; width?: number }>(), { lang: 'en', reveal: 2, width: 240 });

const COPY = {
    en: { tag: 'New stock', l2: '₹999 down payment', l3: 'Easy EMI', shop: 'Sai Mobile Point', area: 'College Road, Nashik' },
    hi: { tag: 'नया स्टॉक', l2: 'सिर्फ़ ₹999 डाउन पेमेंट', l3: 'आसान EMI', shop: 'साई मोबाइल पॉइंट', area: 'कॉलेज रोड, नाशिक' },
    mr: { tag: 'नवीन स्टॉक', l2: 'फक्त ₹999 डाउन पेमेंट', l3: 'सोपा EMI', shop: 'साई मोबाईल पॉइंट', area: 'कॉलेज रोड, नाशिक' },
} as const;
const c = computed(() => COPY[props.lang]);
</script>

<template>
    <div class="pz" :class="['r' + Math.min(reveal, 2)]" :style="{ width: width + 'px', fontSize: width / 10 + 'px' }" :lang="lang" role="img" :aria-label="`Galaxy A15 5G. ${c.l2}. ${c.l3}. ${c.shop}`">
        <span class="pz__bg" aria-hidden="true"></span>
        <span class="pz__phone" aria-hidden="true"><i></i></span>
        <span class="pz__copy">
            <span class="pz__tag">{{ c.tag }}</span>
            <span class="pz__head">Galaxy A15<br />5G</span>
            <span class="pz__l2">{{ c.l2 }}</span>
            <span class="pz__l3">{{ c.l3 }}</span>
        </span>
        <span class="pz__foot"><b>{{ c.shop }}</b><span>{{ c.area }}</span></span>
    </div>
</template>

<style scoped>
.pz {
    position: relative;
    aspect-ratio: 4 / 5;
    border-radius: 0.6em;
    overflow: hidden;
    background: #eef2f7;
    color: #fff;
    font-family: var(--f);
    box-shadow: 0 0.5em 1.4em -0.6em rgba(15, 23, 42, 0.45);
}
.pz > span,
.pz__copy > span {
    transition:
        opacity 0.45s var(--ease),
        transform 0.55s var(--ease),
        clip-path 0.6s var(--ease);
}
.pz > span {
    position: absolute;
    transition:
        opacity 0.45s var(--ease),
        transform 0.55s var(--ease),
        clip-path 0.6s var(--ease);
}
.pz__bg {
    inset: 0;
    background:
        radial-gradient(70% 55% at 85% 30%, rgba(255, 210, 63, 0.28), transparent 70%),
        linear-gradient(160deg, #23449e 0%, #1d3a8a 55%, #162d6b 100%);
    clip-path: inset(0 100% 0 0);
}
.pz__phone {
    right: 0.7em;
    top: 2.1em;
    width: 2.6em;
    height: 5em;
    border-radius: 0.42em;
    background: #0f172a;
    box-shadow: 0 0 0 0.12em #475569;
    transform: rotate(9deg) translateY(1em);
    opacity: 0;
    padding: 0.18em;
}
.pz__phone i {
    display: block;
    width: 100%;
    height: 100%;
    border-radius: 0.3em;
    background: linear-gradient(200deg, #ffd23f 0%, #f2a007 35%, #db2777 75%, #6d28d9 100%);
}
.pz__copy {
    left: 0.8em;
    top: 0.8em;
    right: 3.5em;
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 0.5em;
}
.pz__tag {
    padding: 0.28em 0.6em;
    border-radius: 99px;
    background: #ffd23f;
    color: #1d3a8a;
    font: 700 0.62em/1.1 var(--f);
    opacity: 0;
}
.pz__head {
    margin-top: 0.15em;
    font: 800 1.36em/0.98 var(--fp);
    font-stretch: 80%;
    color: #ffd23f;
    letter-spacing: -0.01em;
    opacity: 0;
    transform: translateY(0.4em);
}
.pz__l2 {
    font: 650 0.86em/1.25 var(--f);
    opacity: 0;
    transform: translateY(0.4em);
}
.pz__l3 {
    padding: 0.32em 0.65em;
    border-radius: 0.35em;
    background: #fff;
    color: #1d3a8a;
    font: 700 0.7em/1 var(--f);
    opacity: 0;
    transform: translateY(0.4em);
}
.pz__foot {
    left: 0;
    right: 0;
    bottom: 0;
    padding: 0.55em 0.8em;
    display: flex;
    flex-direction: column;
    gap: 0.1em;
    background: rgba(15, 23, 42, 0.35);
    font: 500 0.5em/1.25 var(--f);
    color: #dbe4ff;
    opacity: 0;
}
.pz__foot b {
    font: 700 1.25em/1.2 var(--f);
    color: #fff;
}
.pz:lang(hi) .pz__l2,
.pz:lang(mr) .pz__l2 {
    line-height: 1.35;
}

.r1 .pz__bg,
.r2 .pz__bg {
    clip-path: inset(0 0 0 0);
}
.r1 .pz__head,
.r2 .pz__head,
.r1 .pz__tag,
.r2 .pz__tag {
    opacity: 1;
    transform: none;
}
.r2 > span,
.r2 .pz__copy > span {
    opacity: 1;
    transform: none;
}
.r2 .pz__phone {
    transform: rotate(9deg);
    transition-delay: 0.1s;
}
.r2 .pz__l3 {
    transition-delay: 0.15s;
}
.r2 .pz__foot {
    transition-delay: 0.25s;
}
@media (prefers-reduced-motion: reduce) {
    .pz > span,
    .pz__copy > span {
        transition: none;
    }
}
</style>
