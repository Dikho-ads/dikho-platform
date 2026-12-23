<script setup lang="ts">
// Why Dikho: four promises, each with a small piece of the product that shows it.
const props = defineProps<{ firstPaid: number | null }>();
const { t, locale } = useI18n();
const paidFrom = computed(() => (props.firstPaid ? inr(props.firstPaid) : null));
// "Less than a cup of chai a day" only while the cheapest paid plan really costs under ₹10 a day.
const affordText = computed(() => {
    if (!props.firstPaid) return t('public.home.why.afford.dFree');
    const rupees = props.firstPaid / 100;
    return rupees / 30 < 10 ? t('public.home.why.afford.d', { price: `₹${rupees.toLocaleString('en-IN')}` }) : t('public.home.why.afford.dFree');
});
const PHRASES = [
    { l: 'en', p: 'New stock has arrived' },
    { l: 'hi', p: 'नया स्टॉक आ गया है' },
    { l: 'mr', p: 'नवीन स्टॉक आला आहे' },
];
// Monday to Sunday in the page language, with the days that already have a post.
const DAYS = computed(() => {
    const f = new Intl.DateTimeFormat(locale.value === 'en' ? 'en-IN' : `${locale.value}-IN`, { weekday: 'short', timeZone: 'UTC' });
    return [0, 1, 2, 3, 4, 5, 6].map((i) => ({ d: f.format(new Date(Date.UTC(2026, 0, 5 + i))), on: [0, 2, 4, 5].includes(i) }));
});
</script>

<template>
    <section class="dkw">
        <div class="dk-in">
            <h2 class="dk-h2">{{ t('public.home.why.title') }}</h2>
            <ul class="dkw__grid">
                <li>
                    <div class="dkw__pic one" aria-hidden="true"><span>{{ t('public.landing.demo.postTitle') }}</span><b>{{ t('public.home.press.out.share') }}</b></div>
                    <h3 class="dk-h3">{{ t('public.home.why.simple.t') }}</h3>
                    <p>{{ t('public.home.why.simple.d') }}</p>
                </li>
                <li>
                    <div class="dkw__pic two" aria-hidden="true"><b>₹0</b><span>{{ paidFrom ? t('public.hero.freeAndPaid', { price: paidFrom }) : t('public.home.hero.notes.free') }}</span></div>
                    <h3 class="dk-h3">{{ t('public.home.why.afford.t') }}</h3>
                    <p>{{ affordText }}</p>
                </li>
                <li>
                    <div class="dkw__pic three" aria-hidden="true"><span v-for="x in PHRASES" :key="x.l" :lang="x.l" :class="{ on: x.l === locale }">{{ x.p }}</span></div>
                    <h3 class="dk-h3">{{ t('public.home.why.lang.t') }}</h3>
                    <p>{{ t('public.home.why.lang.d') }}</p>
                </li>
                <li>
                    <div class="dkw__pic four" aria-hidden="true">
                        <span v-for="x in DAYS" :key="x.d" :class="{ on: x.on }"><i><svg v-if="x.on" viewBox="0 0 24 24"><path d="M6 12.500l4 4 8-8.500" /></svg></i>{{ x.d }}</span>
                    </div>
                    <h3 class="dk-h3">{{ t('public.home.why.auto.t') }}</h3>
                    <p>{{ t('public.home.why.auto.d') }}</p>
                </li>
            </ul>
        </div>
    </section>
</template>

<style scoped>
.dkw {
    background: var(--night);
    color: #fff;
    padding: 112px 0 116px;
}
.dkw__grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 44px 28px;
    margin: 52px 0 0;
    padding: 0;
    list-style: none;
}
.dkw__pic {
    display: flex;
    flex-direction: column;
    justify-content: center;
    height: 168px;
    margin-bottom: 26px;
    padding: 0 20px;
    border-radius: 18px;
    background: var(--night-2);
    box-shadow: inset 0 0 0 1px var(--n-line);
}
.dkw p {
    margin: 10px 0 0;
    max-width: 36ch;
    font: 400 15.5px/1.58 var(--f);
    color: #b5bdda;
    text-wrap: pretty;
}
.one {
    gap: 14px;
}
.one span {
    font: 500 15px/1.35 var(--f);
}
.one b {
    display: grid;
    place-items: center;
    height: 46px;
    border-radius: 12px;
    background: var(--mari);
    color: var(--night);
    font: 600 15.5px/1 var(--f);
}
.two {
    gap: 8px;
}
.two b {
    font: 650 66px/0.95 var(--fp);
    font-stretch: 88%;
    letter-spacing: -0.02em;
}
.two span {
    font: 500 14.5px/1.35 var(--f);
    color: #b5bdda;
}
.three {
    gap: 2px;
    padding: 0 10px;
}
.three span {
    padding: 11px 12px;
    border-radius: 10px;
    font: 500 16px/1.3 var(--f);
    color: #8f98be;
}
.three .on {
    background: rgba(255, 255, 255, 0.09);
    color: #fff;
}
.four {
    flex-direction: row;
    align-items: center;
    justify-content: space-between;
    gap: 4px;
    padding: 0 16px;
}
.four span {
    flex: 1;
    display: grid;
    justify-items: center;
    gap: 9px;
    font: 500 12px/1 var(--f);
    color: #8f98be;
}
.four i {
    display: grid;
    place-items: center;
    width: 100%;
    max-width: 28px;
    height: 42px;
    border-radius: 7px;
    background: rgba(255, 255, 255, 0.07);
}
.four .on {
    color: #fff;
}
.four .on i {
    background: var(--mari);
}
.four svg {
    width: 17px;
    fill: none;
    stroke: var(--night);
    stroke-width: 3;
    stroke-linecap: round;
    stroke-linejoin: round;
}
@media (max-width: 1099px) {
    .dkw__grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}
@media (max-width: 699px) {
    .dkw {
        padding: 76px 0 80px;
    }
    .dkw__grid {
        grid-template-columns: minmax(0, 1fr);
        gap: 38px;
        margin-top: 34px;
    }
    .dkw__pic {
        height: 148px;
        margin-bottom: 20px;
    }
}
</style>
