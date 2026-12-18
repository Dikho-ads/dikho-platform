<script setup lang="ts">
// A phone drawn in CSS for the landing page demos. The screen is a fixed 300px wide, so the
// demo screens inside are laid out at real size (no scaling) and stay crisp.
// <LandingDemoPhone :height="560"><LandingDemoHome :beat="beat" /></LandingDemoPhone>
withDefaults(defineProps<{ height?: number; dark?: boolean }>(), { height: 560, dark: false });
</script>

<template>
    <div class="dp" :class="{ 'is-dark': dark }">
        <div class="dp__screen" :style="{ height: height + 'px' }">
            <div class="dp__status" aria-hidden="true">
                <span>10:15</span>
                <span class="dp__cam"></span>
                <span class="dp__sys">
                    <svg viewBox="0 0 16 12"><path d="M1 11h2V8H1zM5 11h2V6H5zM9 11h2V3H9zM13 11h2V0h-2z" /></svg>
                    <svg viewBox="0 0 24 12"><rect x="0.5" y="0.5" width="20" height="11" rx="3" fill="none" stroke="currentColor" /><rect x="2.5" y="2.5" width="13" height="7" rx="1.5" /><rect x="21.5" y="4" width="2" height="4" rx="1" /></svg>
                </span>
            </div>
            <div class="dp__body"><slot /></div>
        </div>
    </div>
</template>

<style scoped>
.dp {
    width: 316px;
    padding: 8px;
    border-radius: 44px;
    background: #0f172a;
    box-shadow:
        inset 0 0 0 1.5px #334155,
        0 2px 0 1px #1e293b,
        0 40px 70px -30px rgba(15, 23, 42, 0.55),
        0 18px 30px -18px rgba(15, 23, 42, 0.35);
    flex-shrink: 0;
}
.dp__screen {
    position: relative;
    width: 300px;
    border-radius: 36px;
    overflow: hidden;
    background: #f8fafc;
    display: flex;
    flex-direction: column;
    isolation: isolate;
}
.is-dark .dp__screen {
    background: #0f172a;
}
.dp__status {
    flex: 0 0 34px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 6px 26px 0 30px;
    font: 600 12.5px/1 var(--f);
    color: #0f172a;
    position: relative;
    z-index: 3;
}
.is-dark .dp__status {
    color: #fff;
}
.dp__cam {
    position: absolute;
    left: 50%;
    top: 9px;
    width: 76px;
    height: 20px;
    margin-left: -38px;
    border-radius: 99px;
    background: #0f172a;
}
.dp__sys {
    display: inline-flex;
    gap: 5px;
    align-items: center;
}
.dp__sys svg {
    height: 10px;
    width: auto;
    fill: currentColor;
}
.dp__body {
    position: relative;
    flex: 1;
    min-height: 0;
    overflow: hidden;
}
</style>
