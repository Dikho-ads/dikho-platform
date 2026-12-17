<script setup lang="ts">
// A live, scaled-down phone view of a website template (/preview/<template>), not a screenshot.
// <LandingSitePreview template="circuit" :width="300" />
const props = withDefaults(defineProps<{ template: string; width?: number; frame?: boolean; lang?: string | null; eager?: boolean }>(), {
    width: 260,
    frame: true,
    lang: null,
    eager: false,
});

const PHONE_W = 390;
const PHONE_H = 780;
const scale = computed(() => props.width / PHONE_W);
const src = computed(() => `/preview/${props.template}` + (props.lang && props.lang !== 'en' ? `?lang=${props.lang}` : ''));
const loaded = ref(false);
</script>

<template>
    <div class="sp" :class="{ framed: frame }" :style="{ width: width + 'px', height: Math.round(PHONE_H * scale) + 'px' }">
        <div class="sp__ph" :class="{ gone: loaded }" aria-hidden="true">
            <span class="sp__bar"></span><span class="sp__line w1"></span><span class="sp__line w2"></span><span class="sp__block"></span>
        </div>
        <iframe
            :src="src"
            :title="template"
            :loading="eager ? 'eager' : 'lazy'"
            tabindex="-1"
            scrolling="no"
            :style="{ width: PHONE_W + 'px', height: PHONE_H + 'px', transform: `scale(${scale})` }"
            @load="loaded = true"
        ></iframe>
    </div>
</template>

<style scoped>
.sp {
    position: relative;
    overflow: hidden;
    background: #fff;
    flex-shrink: 0;
}
.sp.framed {
    border-radius: 26px;
    box-shadow:
        0 0 0 7px #0f172a,
        0 0 0 8px #334155,
        0 30px 60px -20px rgba(15, 23, 42, 0.45);
}
iframe {
    position: absolute;
    top: 0;
    left: 0;
    border: 0;
    transform-origin: 0 0;
    pointer-events: none;
    background: transparent;
}
.sp__ph {
    position: absolute;
    inset: 0;
    padding: 18px 16px;
    display: flex;
    flex-direction: column;
    gap: 10px;
    background: linear-gradient(180deg, #f1f5f9, #fff);
    transition: opacity 0.4s;
}
.sp__ph.gone {
    opacity: 0;
}
.sp__ph span {
    display: block;
    border-radius: 8px;
    background: #e2e8f0;
}
.sp__bar {
    height: 14px;
    width: 40%;
}
.sp__line.w1 {
    height: 22px;
    width: 85%;
    margin-top: 18px;
}
.sp__line.w2 {
    height: 22px;
    width: 60%;
}
.sp__block {
    flex: 1;
    margin-top: 12px;
}
</style>
