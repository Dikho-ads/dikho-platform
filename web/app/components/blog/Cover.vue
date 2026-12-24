<script setup lang="ts">
// Cover of a guide, one scene per topic, made from the product's own pieces: a shop found on the map, a
// WhatsApp chat, a rating, festival posts, a post going out. Every size follows the cover's own width,
// so it works as a thumbnail and as a wide picture. Words are in the page language.
const props = withDefaults(defineProps<{ topic: string; tall?: boolean }>(), { tall: false });
const { t, locale } = useI18n();
const kind = computed(() => (['google', 'whatsapp', 'reviews', 'festivals'].includes(props.topic) ? props.topic : 'marketing'));
const lang = computed(() => (locale.value === 'hi' || locale.value === 'mr' ? locale.value : 'en') as 'en' | 'hi' | 'mr');
const STAR = 'M12 2.500l2.900 6 6.600.9-4.800 4.600 1.200 6.500L12 17.300l-5.900 3.200 1.200-6.500L2.500 9.400l6.600-.9z';
// The sample posts are set in Rozha One.
useHead(() => (kind.value === 'festivals' ? { link: [{ rel: 'stylesheet', href: 'https://fonts.googleapis.com/css2?family=Rozha+One&display=swap' }] } : {}));
</script>

<template>
    <div class="bcv" :class="[kind, { tall }]" aria-hidden="true">
        <!-- found on Google: the shop on the map and in the search -->
        <template v-if="kind === 'google'">
            <svg class="bcv__map" viewBox="0 0 400 260" preserveAspectRatio="xMidYMid slice">
                <path d="M-10 196c60-30 96 14 160-6s92-66 170-52 74 22 100 14v120H-10z" fill="#b9d3f7" />
                <path d="M262-10h150v76c-40 22-96 20-128-4-18-14-26-40-22-72z" fill="#c9e6cf" />
                <path d="M-10 74h430M96-10v290M212-10l-26 290M320-10l24 290M-10 146l430-34" fill="none" stroke="#fff" stroke-width="11" />
                <path d="M-10 224l430-70M40-10l14 290M270 60l-10 220" fill="none" stroke="#fff" stroke-width="5" />
            </svg>
            <svg class="bcv__pin" viewBox="0 0 60 78"><ellipse cx="30" cy="73" rx="15" ry="4" fill="#0d1333" opacity=".22" /><path d="M30 2c16 0 27 12 27 27 0 19-19 30-27 43C22 59 3 48 3 29 3 14 14 2 30 2z" fill="#0d1333" /><circle cx="30" cy="29" r="11" fill="#f7b32b" /></svg>
            <div class="bcv__find">
                <p><svg viewBox="0 0 24 24"><path d="M10.500 4a6.500 6.500 0 1 0 0 13 6.500 6.500 0 0 0 0-13zM20 20l-4.800-4.800" /></svg>{{ t('public.home.site.find.mobile') }}</p>
                <b>{{ t('public.landing.demo.signName') }}</b>
                <span><i><svg v-for="n in 5" :key="n" viewBox="0 0 24 24"><path :d="STAR" /></svg></i>4.8</span>
                <small>{{ t('public.home.site.open') }}</small>
            </div>
        </template>

        <!-- WhatsApp: a question and its answer -->
        <template v-else-if="kind === 'whatsapp'">
            <p class="bcv__msg her">{{ t('public.landing.demo.enqMsg') }}<small>5:12</small></p>
            <p class="bcv__msg you">{{ t('public.home.feat.a1') }}<small>5:13<svg viewBox="0 0 24 14"><path d="M2 8l4 4 8-10M11 11l1 1 8-10" /></svg></small></p>
            <p class="bcv__msg her c">{{ t('public.home.feat.a2') }}<small>5:14</small></p>
        </template>

        <!-- reviews: the rating and what a customer said -->
        <template v-else-if="kind === 'reviews'">
            <b class="bcv__score">4.8</b>
            <div class="bcv__say">
                <i><svg v-for="n in 5" :key="n" viewBox="0 0 24 24"><path :d="STAR" /></svg></i>
                <p>{{ t('public.home.feat.r1') }}</p>
                <small>{{ t('public.landing.demo.revName') }}</small>
            </div>
        </template>

        <!-- festivals: two finished posts -->
        <template v-else-if="kind === 'festivals'">
            <LandingArtPost class="bcv__post a" kind="diwali" :lang="lang" />
            <LandingArtPost class="bcv__post b" kind="sankranti" :lang="lang" />
        </template>

        <!-- marketing and general tips: one post on its way to three places -->
        <template v-else>
            <svg class="bcv__out" viewBox="0 0 400 250"><path d="M150 125C230 125 230 52 306 52M150 125h156M150 125c80 0 80 73 156 73" /></svg>
            <LandingArtPost class="bcv__post one" kind="mobile" :lang="lang" />
            <i class="bcv__to wa"><svg viewBox="0 0 24 24"><path d="M4 20l1.300-3.900A8 8 0 1 1 8 19z" /></svg></i>
            <i class="bcv__to ig"><svg viewBox="0 0 24 24"><rect x="4" y="4" width="16" height="16" rx="5" /><circle cx="12" cy="12" r="3.700" /></svg></i>
            <i class="bcv__to fb"><svg viewBox="0 0 24 24"><path d="M14.500 8H17V4.500h-2.500C12 4.500 10.500 6.200 10.500 8.500V11H8v3.500h2.500V21H14v-6.500h2.600L17 11h-3V9c0-.6.200-1 .5-1z" /></svg></i>
        </template>
    </div>
</template>

<style scoped>
.bcv {
    container-type: inline-size;
    position: relative;
    aspect-ratio: 16 / 10;
    border-radius: 16px;
    overflow: hidden;
    isolation: isolate;
    font-family: var(--f);
    color: #0d1333;
}
.bcv.tall {
    aspect-ratio: auto;
    height: 100%;
    min-height: 260px;
}
.bcv p,
.bcv b,
.bcv small {
    margin: 0;
}
.bcv svg {
    display: block;
    fill: none;
    stroke: currentColor;
    stroke-width: 2.2;
    stroke-linecap: round;
    stroke-linejoin: round;
}
.google {
    background: #e2e9f6;
}
.whatsapp {
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: flex-start;
    padding: 0 7%;
    background: linear-gradient(160deg, #0f6b4a, #0a4a37);
}
.reviews {
    background: linear-gradient(160deg, #ffc451, #f3a81c);
}
.festivals {
    background: radial-gradient(70% 90% at 50% 100%, #3a4fc4, #1a2463 66%, #121845);
}
.marketing {
    background: linear-gradient(160deg, #2f52e0, #1a2f9c);
}

.bcv__map {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
}
.bcv .bcv__map,
.bcv .bcv__pin {
    stroke-width: 0;
}
.bcv__map path[fill='none'] {
    stroke-linecap: butt;
}
.bcv__pin {
    position: absolute;
    left: 66cqw;
    top: calc(50% - 25cqw);
    width: 18cqw;
}
.bcv__find {
    position: absolute;
    left: 7cqw;
    top: calc(50% - 13cqw);
    display: grid;
    gap: 1cqw;
    width: 53cqw;
    padding: 0 3.6cqw 3.4cqw;
    border-radius: 3cqw;
    background: #fff;
    box-shadow: 0 5cqw 8cqw -4cqw rgba(13, 19, 51, 0.55);
    overflow: hidden;
}
.bcv__find p {
    display: flex;
    align-items: center;
    gap: 1.8cqw;
    margin: 0 -3.6cqw 1.8cqw;
    padding: 2.6cqw 3.6cqw;
    background: #eef1f8;
    font-size: 3.1cqw;
    line-height: 1.3;
}
.bcv__find p svg {
    flex: none;
    width: 4cqw;
    color: #5d6585;
}
.bcv__find b {
    font-size: 4.4cqw;
    font-weight: 650;
    line-height: 1.25;
    color: #1d43cf;
}
.bcv__find span {
    display: flex;
    align-items: center;
    gap: 1.4cqw;
    font-size: 3.1cqw;
    font-weight: 600;
    line-height: 1.3;
}
.bcv i {
    display: flex;
}
.bcv__find i svg,
.bcv__say i svg {
    width: 3.6cqw;
    fill: #f2a50c;
    stroke: none;
}
.bcv__find small {
    font-size: 3cqw;
    line-height: 1.3;
    color: #14693d;
}

.bcv .bcv__msg {
    max-width: 76%;
    margin: 1.3cqw 0;
    padding: 2.6cqw 3.6cqw;
    border-radius: 3.6cqw;
    font-size: 3.8cqw;
    line-height: 1.36;
    box-shadow: 0 3cqw 5cqw -3cqw rgba(0, 20, 12, 0.6);
}
.bcv__msg small {
    display: flex;
    justify-content: flex-end;
    align-items: center;
    gap: 1cqw;
    margin-top: 0.6cqw;
    font-size: 2.7cqw;
    line-height: 1;
    color: #5f6f68;
}
.bcv__msg small svg {
    width: 4.4cqw;
    color: #1f8fe5;
}
.bcv__msg.her {
    border-top-left-radius: 0.8cqw;
    background: #fff;
}
.bcv__msg.you {
    align-self: flex-end;
    border-top-right-radius: 0.8cqw;
    background: #d9fbd0;
}

.bcv__score {
    position: absolute;
    left: 7cqw;
    top: calc(50% - 23cqw);
    font: 650 31cqw/0.9 var(--fp);
    font-stretch: 80%;
    letter-spacing: -0.04em;
}
.bcv__say {
    position: absolute;
    right: 7cqw;
    top: calc(50% - 8cqw);
    width: 50cqw;
    padding: 3.8cqw 4.2cqw;
    border-radius: 3cqw;
    background: #fff;
    box-shadow: 0 5cqw 8cqw -4cqw rgba(110, 66, 0, 0.7);
}
.bcv__say i svg {
    width: 5.4cqw;
}
.bcv__say p {
    margin: 2cqw 0 1.4cqw;
    font-size: 3.8cqw;
    font-weight: 500;
    line-height: 1.36;
}
.bcv__say small {
    display: block;
    font-size: 3.1cqw;
    line-height: 1.2;
    color: #5d6585;
}

/* two classes: the post's own styles may load after these */
.bcv .bcv__post {
    position: absolute;
    width: 42cqw;
    box-shadow: 0 5cqw 8cqw -3cqw rgba(3, 6, 28, 0.8);
}
.bcv .bcv__post.a {
    left: 6cqw;
    top: calc(50% - 22cqw);
    rotate: -5deg;
}
.bcv .bcv__post.b {
    right: 6cqw;
    top: calc(50% - 25cqw);
    rotate: 5deg;
}
.bcv .bcv__post.one {
    left: 12cqw;
    top: calc(50% - 24cqw);
    width: 38cqw;
}
.bcv .bcv__out {
    position: absolute;
    left: 0;
    top: calc(50% - 31.25cqw);
    width: 100%;
    stroke: #f7b32b;
    stroke-width: 3;
}
.bcv__to {
    position: absolute;
    left: 75cqw;
    place-items: center;
    place-content: center;
    width: 13cqw;
    height: 13cqw;
    border-radius: 50%;
    color: #fff;
}
.bcv__to svg {
    width: 7.4cqw;
}
.bcv__to.wa {
    top: calc(50% - 24.700cqw);
    background: #1fa855;
}
.bcv__to.ig {
    top: calc(50% - 6.5cqw);
    background: linear-gradient(45deg, #f9a13a, #e4316f 55%, #7b3fd1);
}
.bcv__to.fb {
    top: calc(50% + 11.700cqw);
    background: #1f6fe5;
}
.bcv__to.fb svg {
    fill: #fff;
    stroke: none;
}
</style>
