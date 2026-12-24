<script setup lang="ts">
// Five finished shop posts, drawn in code: Diwali at a kirana store, Makar Sankranti at a sweet
// shop, new stock at a mobile shop, wedding season at a beauty parlour, a Sunday thali. Every size
// is relative to the post's own width, so it can be a thumbnail or a poster. The words are fixed per
// language on purpose: a post keeps its language whatever language the page is in.
// `build` 0–3 shows Dikho laying it out: ground, picture, words, shop name.
export type PostKind = 'diwali' | 'sankranti' | 'mobile' | 'wedding' | 'thali';
type Lang = 'en' | 'hi' | 'mr';
const props = withDefaults(defineProps<{ kind: PostKind; lang?: Lang; build?: number }>(), { lang: 'en', build: 3 });

type Copy = { wish: string; head: string; offer: string; line: string; shop: string; area: string };
const COPY: Record<PostKind, Record<Lang, Copy>> = {
    diwali: {
        en: { wish: 'Happy Diwali', head: 'Festive grocery kit', offer: '10% off', line: 'on orders above ₹1,500', shop: 'Annapurna Kirana', area: 'Ausa Road, Latur' },
        hi: { wish: 'शुभ दीपावली', head: 'त्योहार राशन किट', offer: '10% छूट', line: '₹1,500 से ऊपर के ऑर्डर पर', shop: 'अन्नपूर्णा किराना', area: 'औसा रोड, लातूर' },
        mr: { wish: 'शुभ दीपावली', head: 'सणाचं किराणा किट', offer: '10% सूट', line: '₹1,500 वरील ऑर्डरवर', shop: 'अन्नपूर्णा किराणा', area: 'औसा रोड, लातूर' },
    },
    sankranti: {
        en: { wish: 'Happy Makar Sankranti', head: 'Fresh tilgul ladoo', offer: '₹360 a kilo', line: 'Made this morning', shop: 'Kale Sweets', area: 'Rajarampuri, Kolhapur' },
        hi: { wish: 'शुभ मकर संक्रांति', head: 'ताज़े तिल के लड्डू', offer: '₹360 किलो', line: 'आज सुबह के बने', shop: 'काळे स्वीट्स', area: 'राजारामपुरी, कोल्हापुर' },
        mr: { wish: 'तिळगुळ घ्या, गोड गोड बोला', head: 'ताजे तिळगुळ लाडू', offer: '₹360 किलो', line: 'आज सकाळी बनवलेले', shop: 'काळे स्वीट्स', area: 'राजारामपुरी, कोल्हापूर' },
    },
    mobile: {
        en: { wish: 'New stock', head: 'Galaxy A15 5G', offer: '₹999', line: 'down payment, easy EMI', shop: 'Sai Mobile Point', area: 'College Road, Nashik' },
        hi: { wish: 'नया स्टॉक', head: 'Galaxy A15 5G', offer: '₹999', line: 'डाउन पेमेंट, आसान EMI', shop: 'साई मोबाइल पॉइंट', area: 'कॉलेज रोड, नाशिक' },
        mr: { wish: 'नवीन स्टॉक', head: 'Galaxy A15 5G', offer: '₹999', line: 'डाउन पेमेंट, सोपा EMI', shop: 'साई मोबाईल पॉइंट', area: 'कॉलेज रोड, नाशिक' },
    },
    wedding: {
        en: { wish: 'Wedding season', head: 'Bridal makeup and mehendi', offer: 'Book your date', line: 'Trials every Sunday', shop: 'Aarohi Beauty Parlour', area: 'Aundh, Pune' },
        hi: { wish: 'शादी का मौसम', head: 'ब्राइडल मेकअप और मेहंदी', offer: 'तारीख़ बुक करें', line: 'हर रविवार ट्रायल', shop: 'आरोही ब्यूटी पार्लर', area: 'औंध, पुणे' },
        mr: { wish: 'लग्नसराई', head: 'ब्रायडल मेकअप आणि मेहंदी', offer: 'तारीख बुक करा', line: 'दर रविवारी ट्रायल', shop: 'आरोही ब्यूटी पार्लर', area: 'औंध, पुणे' },
    },
    thali: {
        en: { wish: 'Sunday special', head: 'Unlimited thali', offer: '₹320', line: 'a plate, 12 to 3', shop: 'Kesar Kitchen', area: 'Rajarampuri, Kolhapur' },
        hi: { wish: 'रविवार स्पेशल', head: 'अनलिमिटेड थाली', offer: '₹320', line: 'प्रति थाली, 12 से 3', shop: 'केसर किचन', area: 'राजारामपुरी, कोल्हापुर' },
        mr: { wish: 'रविवार स्पेशल', head: 'अनलिमिटेड थाळी', offer: '₹320', line: 'एक थाळी, 12 ते 3', shop: 'केसर किचन', area: 'राजारामपुरी, कोल्हापूर' },
    },
};
const c = computed(() => COPY[props.kind][props.lang]);
const uid = useId();
const r = (n: number) => Math.round(n * 10) / 10;

// A garland of marigolds along a hanging string (toran), with mango leaves between the flowers.
const garland = Array.from({ length: 13 }, (_, i) => {
    const x = -6 + i * 34.4;
    const swag = Math.sin(((i % 4) / 4) * Math.PI);
    return { x: r(x), y: r(14 + swag * 20), big: i % 2 === 0, leaf: i % 2 === 1 };
});
const petals = (n: number) => Array.from({ length: n }, (_, i) => r((360 / n) * i));
const DIYAS = [
    { x: 56, y: 366, s: 0.86 },
    { x: 200, y: 382, s: 1.2 },
    { x: 344, y: 366, s: 0.86 },
];
const LADOOS = [
    [134, 352], [174, 356], [216, 356], [256, 352], [152, 326], [195, 328], [238, 326], [174, 300], [216, 300], [195, 276],
] as const;
const SESAME = Array.from({ length: 9 }, (_, i) => ({ x: r(Math.cos(i * 2.4) * (4 + (i % 3) * 4.4)), y: r(Math.sin(i * 2.4) * (4 + (i % 3) * 4.4)), a: (i * 47) % 180 }));
const KITES = [
    { x: 92, y: 92, s: 1, a: -14, c1: '#F2433C', c2: '#FFC93C', tail: 'M0 50c5 7-6 10-1 19' },
    { x: 306, y: 74, s: 0.72, a: 18, c1: '#6C3FC5', c2: '#FF8FB1', tail: 'M0 50c-10 12 9 18 1 32s4 10 2 16' },
    { x: 214, y: 34, s: 0.4, a: 8, c1: '#0B8A5F', c2: '#FFE27A', tail: 'M0 50c8 20-10 30-2 52' },
];
// The thali's six bowls, clockwise from the top.
const BOWLS = [
    { a: -90, fill: '#B8430F', top: '#D9611C', bits: '#F3C24B' },
    { a: -38, fill: '#8F1E12', top: '#B52E1B', bits: '#5C8A1E' },
    { a: 14, fill: '#2F6B24', top: '#4B8F34', bits: '#F4E9C8' },
    { a: 142 + 24, fill: '#E7DCC0', top: '#FBF5E4', bits: '#7FA64A' },
    { a: 218, fill: '#C98A12', top: '#EBB12B', bits: '#7A2E0B' },
].map((b) => ({ ...b, x: r(Math.cos((b.a * Math.PI) / 180) * 92), y: r(Math.sin((b.a * Math.PI) / 180) * 92) }));
</script>

<template>
    <figure class="lap" :class="[`k-${kind}`, `b${build}`, { deva: lang !== 'en' }]" :lang="lang" :aria-label="`${c.wish}. ${c.head}. ${c.offer} ${c.line}. ${c.shop}`" role="img">
        <!-- Diwali: toran, rangoli light, diyas -->
        <svg v-if="kind === 'diwali'" class="lap__art" viewBox="0 0 400 500" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
            <defs>
                <radialGradient :id="`${uid}bg`" cx=".5" cy=".3" r=".85"><stop offset="0" stop-color="#C3282D" /><stop offset=".55" stop-color="#8C121F" /><stop offset="1" stop-color="#4A0712" /></radialGradient>
                <radialGradient :id="`${uid}glow`"><stop offset="0" stop-color="#FFD36B" stop-opacity=".95" /><stop offset=".35" stop-color="#FF9F2E" stop-opacity=".4" /><stop offset="1" stop-color="#FF7A1A" stop-opacity="0" /></radialGradient>
                <linearGradient :id="`${uid}clay`" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#E2803A" /><stop offset="1" stop-color="#8E3A12" /></linearGradient>
                <linearGradient :id="`${uid}fl`" x1="0" y1="1" x2="0" y2="0"><stop offset="0" stop-color="#FF8A1F" /><stop offset=".5" stop-color="#FFD24A" /><stop offset="1" stop-color="#FFF6CF" /></linearGradient>
            </defs>
            <rect width="400" height="500" :fill="`url(#${uid}bg)`" />
            <g transform="translate(200 172)" fill="none" stroke="#F6C667" stroke-width="1.3" opacity=".34">
                <path v-for="a in petals(24)" :key="`a${a}`" :transform="`rotate(${a})`" d="M0-176c12 14 12 32 0 44c-12-12-12-30 0-44z" />
                <path v-for="a in petals(16)" :key="`b${a}`" :transform="`rotate(${a})`" d="M0-130c14 16 14 34 0 50c-14-16-14-34 0-50z" />
                <circle r="180" /><circle r="132" stroke-dasharray="2 7" stroke-linecap="round" stroke-width="3" /><circle r="80" />
            </g>
            <g class="lap__pic">
                <!-- toran -->
                <polyline :points="garland.map((g) => `${g.x},${g.y}`).join(' ')" fill="none" stroke="#7FA33A" stroke-width="2.4" stroke-linejoin="round" />
                <g v-for="(g, i) in garland" :key="i" :transform="`translate(${g.x} ${g.y})`">
                    <path v-if="g.leaf" d="M0 2c9 14 8 32 0 46c-8-14-9-32 0-46z" fill="#4E8A2B" /><path v-if="g.leaf" d="M0 6v38" stroke="#86B85A" stroke-width="1" />
                    <g v-else>
                        <circle r="19" fill="#C4560B" /><path v-for="a in petals(12)" :key="a" :transform="`rotate(${a})`" d="M-5-10q5-13 10 0z" fill="#F0861A" /><circle r="12" fill="#F79A1E" /><path v-for="a in petals(9)" :key="`i${a}`" :transform="`rotate(${a})`" d="M-3.4-5q3.4-9 6.8 0z" fill="#FFC03D" /><circle r="4.4" fill="#E2760F" />
                    </g>
                </g>
                <!-- diyas -->
                <g v-for="(d, i) in DIYAS" :key="`d${i}`" :transform="`translate(${d.x} ${d.y}) scale(${d.s})`">
                    <circle cy="-34" r="62" :fill="`url(#${uid}glow)`" />
                    <path class="lap__flame" d="M0-66c14 20 13 32 0 38c-13-6-14-18 0-38z" :fill="`url(#${uid}fl)`" />
                    <path d="M-46-22c-2 24 20 38 46 38s48-14 46-38c-14 10-78 10-92 0z" :fill="`url(#${uid}clay)`" />
                    <ellipse cy="-22" rx="46" ry="9" fill="#6E2A0C" /><ellipse cy="-21" rx="38" ry="6" fill="#F3B33E" opacity=".85" />
                    <path d="M-30 0q30 12 60 0" fill="none" stroke="#FFD98A" stroke-width="2.4" stroke-dasharray="1 6" stroke-linecap="round" />
                </g>
            </g>
        </svg>

        <!-- Sankranti: kites over a bowl of ladoos -->
        <svg v-else-if="kind === 'sankranti'" class="lap__art" viewBox="0 0 400 500" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
            <defs>
                <linearGradient :id="`${uid}bg`" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#1E9BD7" /><stop offset=".62" stop-color="#8AD6EE" /><stop offset="1" stop-color="#FFF0C9" /></linearGradient>
                <radialGradient :id="`${uid}lad`" cx=".36" cy=".3" r=".8"><stop offset="0" stop-color="#FBD28B" /><stop offset=".5" stop-color="#D98F3B" /><stop offset="1" stop-color="#8F4C14" /></radialGradient>
                <linearGradient :id="`${uid}brass`" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#9B6410" /><stop offset=".3" stop-color="#FFE08A" /><stop offset=".55" stop-color="#D79A23" /><stop offset="1" stop-color="#7C4C0A" /></linearGradient>
            </defs>
            <rect width="400" height="500" :fill="`url(#${uid}bg)`" />
            <g fill="#fff" opacity=".75"><path d="M-10 150c20-22 48-14 56 4c22-8 38 6 36 20H-10z" /><path d="M300 176c12-20 40-20 52-4c18-6 34 4 34 18h-96c0-6 4-12 10-14z" opacity=".8" /></g>
            <g class="lap__pic">
                <path d="M92 92Q240 210 420 250M306 74Q240 190 90 270" fill="none" stroke="#fff" stroke-width="1" opacity=".7" />
                <g v-for="(k, i) in KITES" :key="i" :transform="`translate(${k.x} ${k.y}) rotate(${k.a}) scale(${k.s})`">
                    <path :d="k.tail" fill="none" :stroke="k.c1" stroke-width="3" stroke-linecap="round" />
                    <path d="M0-58L48 0L0 50L-48 0z" :fill="k.c1" /><path d="M0-58L48 0H0z" :fill="k.c2" /><path d="M0 50L-48 0H0z" :fill="k.c2" />
                    <path d="M0-58V50M-48 0Q0-34 48 0" fill="none" stroke="#3B2410" stroke-width="1.6" opacity=".7" />
                    <path d="M-10 50L0 40l10 10l-10 12z" :fill="k.c2" />
                </g>
                <g>
                    <ellipse cx="195" cy="424" rx="118" ry="13" fill="#B98A3A" opacity=".35" />
                    <g v-for="(l, i) in LADOOS" :key="i" :transform="`translate(${l[0]} ${l[1]})`">
                        <circle r="25" :fill="`url(#${uid}lad)`" />
                        <ellipse v-for="(s, j) in SESAME" :key="j" :cx="s.x" :cy="s.y" rx="2.5" ry="1.4" :transform="`rotate(${s.a} ${s.x} ${s.y})`" fill="#FFF3D6" />
                    </g>
                    <path d="M84 356h222c-4 40-46 62-111 62s-107-22-111-62z" :fill="`url(#${uid}brass)`" />
                    <rect x="76" y="350" width="238" height="12" rx="6" :fill="`url(#${uid}brass)`" /><path d="M106 380q89 30 178 0" fill="none" stroke="#7C4C0A" stroke-width="2" stroke-dasharray="1 8" stroke-linecap="round" />
                    <path d="M160 416h70l10 14h-90z" fill="#9B6410" />
                </g>
            </g>
        </svg>

        <!-- New phone -->
        <svg v-else-if="kind === 'mobile'" class="lap__art" viewBox="0 0 400 500" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
            <defs>
                <linearGradient :id="`${uid}bg`" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#2146C7" /><stop offset="1" stop-color="#0B1B5E" /></linearGradient>
                <linearGradient :id="`${uid}w`" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#FFC63A" /><stop offset=".5" stop-color="#F0457D" /><stop offset="1" stop-color="#5B2BD9" /></linearGradient>
                <linearGradient :id="`${uid}e`" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#C9D4F4" /><stop offset=".5" stop-color="#5F6FA8" /><stop offset="1" stop-color="#E7EDFF" /></linearGradient>
                <clipPath :id="`${uid}cl`"><rect x="-68" y="-142" width="136" height="284" rx="18" /></clipPath>
            </defs>
            <rect width="400" height="500" :fill="`url(#${uid}bg)`" />
            <g fill="none" stroke="#7F9CFF" stroke-width="1.2" opacity=".35"><circle v-for="n in 6" :key="n" cx="318" cy="250" :r="60 + n * 42" /></g>
            <path d="M400 80L240 500H400z" fill="#FFD23F" /><path d="M400 80L240 500h-12L388 80z" fill="#fff" opacity=".9" />
            <g class="lap__pic">
                <g transform="translate(332 274) rotate(14)"><rect x="-74" y="-148" width="148" height="296" rx="24" fill="#111B45" /><rect x="-70" y="-144" width="140" height="288" rx="21" fill="#26336B" /><g transform="translate(-42 -114)"><circle r="17" fill="#0A1130" /><circle r="9" fill="#2B4BB5" /><circle cy="42" r="17" fill="#0A1130" /><circle cy="42" r="9" fill="#2B4BB5" /><circle cx="36" cy="10" r="6" fill="#FFE9A8" /></g></g>
                <g transform="translate(270 282) rotate(-9)">
                    <rect x="-77" y="-151" width="154" height="302" rx="26" :fill="`url(#${uid}e)`" /><rect x="-74" y="-148" width="148" height="296" rx="23" fill="#060A1C" />
                    <g :clip-path="`url(#${uid}cl)`"><rect x="-68" y="-142" width="136" height="284" :fill="`url(#${uid}w)`" /><circle cx="50" cy="-90" r="80" fill="#FFDF7E" opacity=".55" /><path d="M-68 60Q-10 0 68 40V142H-68z" fill="#3A1A9E" opacity=".55" /><path d="M-68 96Q10 50 68 90V142H-68z" fill="#1B0C5E" opacity=".6" /><path d="M-68-142H10L-68 40z" fill="#fff" opacity=".12" /></g>
                    <circle cy="-128" r="5" fill="#060A1C" />
                    <text y="-60" text-anchor="middle" fill="#fff" font-size="38" font-weight="600" font-family="Geist, sans-serif">10:15</text>
                </g>
            </g>
        </svg>

        <!-- Wedding season: mehendi paisleys and bangles -->
        <svg v-else-if="kind === 'wedding'" class="lap__art" viewBox="0 0 400 500" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
            <defs>
                <linearGradient :id="`${uid}bg`" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#FCE3E0" /><stop offset="1" stop-color="#F3B4BC" /></linearGradient>
                <linearGradient :id="`${uid}gold`" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#FFE9A6" /><stop offset=".5" stop-color="#CF962B" /><stop offset="1" stop-color="#8E5C0E" /></linearGradient>
                <clipPath :id="`${uid}plum`"><path d="M400 0V360C330 360 236 300 216 196C200 110 238 40 290 0z" /></clipPath>
            </defs>
            <rect width="400" height="500" :fill="`url(#${uid}bg)`" />
            <path d="M400 0V360C330 360 236 300 216 196C200 110 238 40 290 0z" fill="#7A1040" />
            <g class="lap__pic">
                <g :clip-path="`url(#${uid}plum)`"><g transform="translate(330 130)" fill="none" stroke="#F3C46A" stroke-width="1.8" stroke-linecap="round">
                    <path v-for="a in petals(12)" :key="a" :transform="`rotate(${a})`" d="M0-28c14-20 12-42 0-58c-12 16-14 38 0 58zM0-34c6-12 5-26 0-36c-5 10-6 24 0 36z" />
                    <circle r="26" /><circle r="18" stroke-dasharray="1 6" stroke-width="3.4" /><circle r="8" fill="#F3C46A" />
                    <circle r="94" stroke-dasharray="1 9" stroke-width="4" /><path v-for="a in petals(24)" :key="`s${a}`" :transform="`rotate(${a})`" d="M-12-100q12-18 24 0" />
                    <circle v-for="a in petals(24)" :key="`d${a}`" :transform="`rotate(${a})`" cy="-118" r="2.4" fill="#F3C46A" stroke="none" />
                </g></g>
                <g transform="translate(300 322)">
                    <g v-for="(b, i) in [0, 1, 2, 3, 4, 5]" :key="i" :transform="`translate(${b * -5} ${b * 13}) rotate(-14)`">
                        <ellipse rx="80" ry="27" fill="none" :stroke="b % 3 === 1 ? '#C21F4A' : b % 3 === 2 ? '#0F8A5F' : `url(#${uid}gold)`" :stroke-width="b % 3 === 0 ? 10 : 7.5" />
                        <ellipse rx="80" ry="27" fill="none" stroke="#fff" stroke-opacity=".75" stroke-width="2" stroke-dasharray="1 11" stroke-linecap="round" />
                    </g>
                </g>
                <g v-for="(f, i) in [[34, 452, 1], [78, 474, 0.72], [10, 402, 0.66]]" :key="`f${i}`" :transform="`translate(${f[0]} ${f[1]}) scale(${f[2]})`">
                    <path v-for="a in petals(7)" :key="a" :transform="`rotate(${a})`" d="M0-6c16-10 18-30 0-40c-18 10-16 30 0 40z" fill="#E4517A" /><path v-for="a in petals(6)" :key="`n${a}`" :transform="`rotate(${a + 20})`" d="M0-3c10-7 11-20 0-27c-11 7-10 20 0 27z" fill="#F78FAC" /><circle r="8" fill="#FFD66B" />
                </g>
            </g>
        </svg>

        <!-- Thali from above -->
        <svg v-else class="lap__art" viewBox="0 0 400 500" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
            <defs>
                <radialGradient :id="`${uid}bg`" cx=".7" cy=".65" r=".9"><stop offset="0" stop-color="#1D6A4F" /><stop offset="1" stop-color="#07301F" /></radialGradient>
                <radialGradient :id="`${uid}pl`" cx=".4" cy=".35" r=".75"><stop offset="0" stop-color="#FDFEFF" /><stop offset=".6" stop-color="#C9D1D8" /><stop offset="1" stop-color="#8A949E" /></radialGradient>
                <radialGradient :id="`${uid}pu`" cx=".4" cy=".35" r=".75"><stop offset="0" stop-color="#FFE3A0" /><stop offset=".7" stop-color="#E5A544" /><stop offset="1" stop-color="#A86518" /></radialGradient>
            </defs>
            <rect width="400" height="500" :fill="`url(#${uid}bg)`" />
            <g transform="translate(268 316)" fill="#2F8A3C"><path v-for="a in [-150, -110, 20, 60, 100, 150]" :key="a" :transform="`rotate(${a})`" d="M0-150c44-30 46-78 0-112c-46 34-44 82 0 112z" /><path v-for="a in [-150, -110, 20, 60, 100, 150]" :key="`v${a}`" :transform="`rotate(${a})`" d="M0-150V-254" stroke="#7CC37A" stroke-width="1.6" /></g>
            <g class="lap__pic" transform="translate(268 316)">
                <circle r="168" cy="8" fill="#03180F" opacity=".45" />
                <circle r="164" :fill="`url(#${uid}pl)`" /><circle r="150" fill="none" stroke="#7E8892" stroke-width="1.6" opacity=".7" /><circle r="146" fill="#D7DDE3" />
                <g v-for="(b, i) in BOWLS" :key="i" :transform="`translate(${b.x} ${b.y})`">
                    <circle r="39" cy="3" fill="#5D6771" opacity=".5" /><circle r="38" :fill="`url(#${uid}pl)`" /><circle r="32" :fill="b.fill" /><circle r="29" cx="-1" cy="-2" :fill="b.top" />
                    <path d="M-20-10a24 24 0 0 1 22-12" fill="none" stroke="#fff" stroke-width="3" stroke-linecap="round" opacity=".45" />
                    <g :fill="b.bits"><circle cx="-8" cy="6" r="4" /><circle cx="9" cy="-4" r="3.4" /><circle cx="6" cy="12" r="2.8" /><circle cx="-13" cy="-8" r="2.4" /></g>
                </g>
                <!-- rice, puris, papad, lemon -->
                <path d="M-46 14c-6-30 20-44 44-38s34 26 26 44s-64 22-70-6z" fill="#FFFDF5" /><g fill="#E9DFC6"><ellipse v-for="n in 11" :key="n" :cx="-36 + ((n * 17) % 54)" :cy="-14 + ((n * 11) % 32)" rx="4.6" ry="1.5" :transform="`rotate(${(n * 37) % 180} ${-36 + ((n * 17) % 54)} ${-14 + ((n * 11) % 32)})`" /></g><path d="M-20-2q14-8 24 4q-10 8-24-4z" fill="#EBB12B" />
                <g transform="translate(8 88)"><ellipse cx="34" cy="6" rx="38" ry="34" :fill="`url(#${uid}pu)`" /><ellipse cx="-14" cy="12" rx="38" ry="34" :fill="`url(#${uid}pu)`" /><path d="M-30 2q12-14 28-6M22-10q14-6 24 4" fill="none" stroke="#FFF1C9" stroke-width="3" stroke-linecap="round" opacity=".7" /></g>
                <g transform="translate(-34 -34)"><circle r="13" fill="#F6D234" /><circle r="10" fill="#FFF19A" /><path v-for="a in petals(6)" :key="a" :transform="`rotate(${a})`" d="M0 0V-9" stroke="#F6D234" stroke-width="1.6" /></g>
                <g fill="#5AA83A"><path d="M44-20q10-12 18-4q-6 12-18 4z" /><path d="M54-8q12-6 16 4q-10 8-16-4z" /></g>
            </g>
        </svg>

        <div class="lap__words">
            <span class="lap__wish">{{ c.wish }}</span>
            <b class="lap__head">{{ c.head }}</b>
            <span class="lap__offer"><b>{{ c.offer }}</b><span>{{ c.line }}</span></span>
        </div>
        <div class="lap__foot">
            <span class="lap__mono" aria-hidden="true">{{ c.shop.slice(0, 1) }}</span>
            <span class="lap__shop"><b>{{ c.shop }}</b><span>{{ c.area }}</span></span>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20l1.3-3.9A8 8 0 1 1 8 19z" /><path d="M9 8.6c0 3.6 2.8 6.4 6.4 6.4l.9-1.9-2.2-1.1-.9.9c-1-.4-1.8-1.2-2.2-2.2l.9-.9L10.800 7.600z" fill="currentColor" stroke="none" /></svg>
        </div>
    </figure>
</template>

<style scoped>
/* defaults a parent may change, whatever order the styles load in */
:where(.lap) {
    width: 100%;
    border-radius: 3.2%;
    border-radius: min(18px, 5%);
}
.lap {
    container-type: inline-size;
    position: relative;
    display: block;
    aspect-ratio: 4 / 5;
    margin: 0;
    overflow: hidden;
    background: #20264a;
    color: #fff;
    isolation: isolate;
}
.lap__art {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
}
.lap__words {
    position: absolute;
    left: 7cqw;
    right: 7cqw;
    top: 8cqw;
    display: flex;
    flex-direction: column;
    align-items: flex-start;
}
.lap__wish {
    font: 600 5.4cqw/1.2 var(--fp);
}
.lap__head {
    font: 700 13.6cqw/0.94 var(--fp);
    font-stretch: 78%;
    margin-top: 1.6cqw;
    text-wrap: balance;
}
.lap__offer {
    display: flex;
    flex-direction: column;
    font: 500 4.6cqw/1.25 var(--f);
}
.lap__offer b {
    font: 700 10cqw/1 var(--fp);
    font-stretch: 80%;
}
.lap__foot {
    position: absolute;
    inset: auto 0 0;
    display: flex;
    align-items: center;
    gap: 3cqw;
    height: 17cqw;
    padding: 0 6cqw;
}
.lap__mono {
    flex: none;
    display: grid;
    place-items: center;
    width: 10.5cqw;
    height: 10.5cqw;
    border-radius: 50%;
    font: 700 6.4cqw/1 var(--fp);
}
.lap__shop {
    flex: 1;
    min-width: 0;
    display: flex;
    flex-direction: column;
    font: 400 3.5cqw/1.3 var(--f);
}
.lap__shop b {
    font: 700 5.2cqw/1.2 var(--fp);
}
.lap__foot svg {
    flex: none;
    width: 9cqw;
    height: 9cqw;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.7;
    stroke-linejoin: round;
}
.deva .lap__head {
    line-height: 1.12;
    font-size: 12cqw;
    font-stretch: 88%;
}
.deva .lap__offer b {
    line-height: 1.15;
}

/* Diwali */
.k-diwali .lap__words {
    top: 21cqw;
    left: 5cqw;
    right: 5cqw;
    align-items: center;
    text-align: center;
}
.k-diwali .lap__wish {
    font: 400 14.5cqw/1.05 'Rozha One', var(--fp);
    color: #ffd97d;
}
.k-diwali.deva .lap__wish {
    font-size: 15cqw;
    line-height: 1.2;
}
.k-diwali .lap__head {
    font: 600 7cqw/1.15 var(--fp);
    margin-top: 1cqw;
}
.k-diwali .lap__offer {
    margin-top: 2.6cqw;
    align-items: center;
    padding: 1.8cqw 5cqw 2cqw;
    border-radius: 3cqw;
    background: #ffd97d;
    color: #5e0a16;
    font-size: 3.7cqw;
    box-shadow: inset 0 0 0 0.5cqw #ffd97d, inset 0 0 0 0.85cqw #a8641a;
}
.k-diwali .lap__foot {
    background: #3c0610;
    color: #ffe9bd;
}
.k-diwali .lap__mono {
    background: #ffd97d;
    color: #5e0a16;
}

/* Sankranti */
.k-sankranti .lap__words {
    top: 34cqw;
    left: 6cqw;
    right: 6cqw;
    color: #0c3e63;
    align-items: center;
    text-align: center;
}
.k-sankranti .lap__wish {
    padding: 1cqw 3.6cqw;
    border-radius: 99px;
    background: #f2433c;
    color: #fff;
    font-size: 4.8cqw;
}
.k-sankranti .lap__head {
    font-size: 12.6cqw;
    margin-top: 1.4cqw;
    color: #0b3558;
}
.k-sankranti.deva .lap__head {
    font-size: 11cqw;
}
.k-sankranti .lap__offer {
    position: absolute;
    top: 47cqw;
    right: -1cqw;
    display: grid;
    place-content: center;
    justify-items: center;
    width: 25cqw;
    height: 25cqw;
    border-radius: 50%;
    background: #f2433c;
    color: #fff;
    font-size: 2.9cqw;
    transform: rotate(9deg);
    box-shadow: inset 0 0 0 0.6cqw #f2433c, inset 0 0 0 0.9cqw #ffd9a0;
}
.k-sankranti .lap__offer b {
    font-size: 5.3cqw;
    text-align: center;
}
.k-sankranti .lap__offer span {
    max-width: 18cqw;
    text-align: center;
    line-height: 1.15;
}
.k-sankranti .lap__foot {
    background: #0c3e63;
}
.k-sankranti .lap__mono {
    background: #ffc93c;
    color: #0c3e63;
}

/* New phone */
.k-mobile .lap__wish {
    padding: 1cqw 3.2cqw;
    border-radius: 1.6cqw;
    background: #ffd23f;
    color: #0b1b5e;
    font-weight: 700;
    font-size: 5cqw;
}
.k-mobile .lap__head {
    max-width: 48cqw;
    margin-top: 3.4cqw;
    font-size: 16cqw;
}
.k-mobile.deva .lap__head {
    font-size: 14cqw;
    line-height: 1;
    font-stretch: 78%;
}
.k-mobile .lap__offer {
    margin-top: 5cqw;
    max-width: 34cqw;
}
.k-mobile .lap__offer b {
    color: #ffd23f;
    font-size: 15cqw;
}
.k-mobile .lap__foot {
    background: #081243;
}
.k-mobile .lap__mono {
    background: #ffd23f;
    color: #0b1b5e;
}

/* Wedding season */
.k-wedding {
    color: #6a0d37;
}
.k-wedding .lap__words {
    top: 9cqw;
}
.k-wedding .lap__wish {
    color: #b42a5c;
}
.k-wedding .lap__head {
    max-width: 46cqw;
    font: 400 10.2cqw/1.02 'Rozha One', var(--fp);
    margin-top: 2.4cqw;
}
.k-wedding.deva .lap__head {
    font-size: 10.4cqw;
    line-height: 1.16;
}
.k-wedding .lap__offer {
    margin-top: 5cqw;
    font-size: 4cqw;
}
.k-wedding .lap__offer b {
    padding: 2cqw 3.6cqw;
    margin-bottom: 2cqw;
    border-radius: 99px;
    background: #7a1040;
    color: #ffe3b0;
    font: 600 5.4cqw/1.15 var(--fp);
}
.k-wedding .lap__foot {
    background: #7a1040;
    color: #ffe9e6;
}
.k-wedding .lap__mono {
    background: #f3c46a;
    color: #6a0d37;
}

/* Thali */
.k-thali .lap__wish {
    color: #ffd166;
}
.k-thali .lap__head {
    max-width: 78cqw;
    font: 400 14cqw/0.98 'Rozha One', var(--fp);
}
.k-thali.deva .lap__head {
    line-height: 1.12;
    font-size: 13cqw;
}
.k-thali .lap__offer {
    position: absolute;
    top: 62cqw;
    left: -1cqw;
    display: grid;
    place-content: center;
    width: 27cqw;
    height: 27cqw;
    border-radius: 50%;
    background: #ffd166;
    color: #0a3524;
    text-align: center;
    font-size: 3.2cqw;
    line-height: 1.1;
    transform: rotate(-8deg);
    box-shadow: 0 2cqw 5cqw -1cqw rgba(0, 0, 0, 0.5);
}
.k-thali .lap__offer b {
    font-size: 11cqw;
}
.k-thali .lap__offer span {
    max-width: 22cqw;
}
.k-thali .lap__foot {
    background: #062818;
}
.k-thali .lap__mono {
    background: #ffd166;
    color: #0a3524;
}

/* Dikho laying it out */
.lap__pic,
.lap__words,
.lap__foot {
    transition:
        opacity 0.2s ease,
        translate 0.3s cubic-bezier(0.2, 0.7, 0.2, 1);
}
/* a new post starts at once: the old parts do not fade out first */
.b0 .lap__pic,
.b0 .lap__words,
.b0 .lap__foot {
    transition: none;
}
.b0 .lap__pic,
.b0 .lap__words,
.b1 .lap__words,
.b0 .lap__foot,
.b1 .lap__foot,
.b2 .lap__foot {
    opacity: 0;
    translate: 0 10px;
}
.lap__flame {
    transform-box: fill-box;
    transform-origin: 50% 100%;
    animation: lap-flame 1.7s ease-in-out infinite alternate;
}
@keyframes lap-flame {
    0% {
        transform: scale(1, 1) skewX(0);
    }
    40% {
        transform: scale(0.94, 1.07) skewX(-3deg);
    }
    100% {
        transform: scale(1.04, 0.95) skewX(3deg);
    }
}
@media (prefers-reduced-motion: reduce) {
    .lap__pic,
    .lap__words,
    .lap__foot {
        transition: none;
    }
    .lap__flame {
        animation: none;
    }
}
</style>
