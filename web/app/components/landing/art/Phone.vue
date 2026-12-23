<script setup lang="ts">
// A phone with real depth: a stack of rounded metal slices behind the glass gives it an edge when it
// turns. Screens are laid out at 300px wide and scaled, so `--w` (a plain number, px) can change at
// breakpoints. <LandingArtPhone :turn="[8, -22, 2]" style="--w: 250"><Screen /></LandingArtPhone>
withDefaults(defineProps<{ turn?: [number, number, number]; tone?: 'steel' | 'ink'; dark?: boolean; status?: boolean }>(), { turn: () => [0, 0, 0], tone: 'steel', dark: false, status: true });
</script>

<template>
    <div class="lph" :class="[tone, { dark }]">
        <div class="lph__body" :style="{ transform: `rotateX(${turn[0]}deg) rotateY(${turn[1]}deg) rotateZ(${turn[2]}deg)` }">
            <i v-for="n in 9" :key="n" class="lph__slice" :style="{ transform: `translateZ(${-n * 1.5}px)` }"></i>
            <i class="lph__key a"></i><i class="lph__key b"></i>
            <div class="lph__face">
                <div class="lph__screen">
                    <div class="lph__scale">
                        <div v-if="status" class="lph__status" aria-hidden="true">
                            <span>10:15</span>
                            <span class="lph__sys">
                                <svg viewBox="0 0 17 12"><rect y="8" width="3" height="4" rx=".8" /><rect x="4.600" y="5.500" width="3" height="6.500" rx=".8" /><rect x="9.200" y="3" width="3" height="9" rx=".8" /><rect x="13.800" width="3" height="12" rx=".8" opacity=".35" /></svg>
                                <svg viewBox="0 0 16 12"><path d="M8 2.200c2.300 0 4.400.9 6 2.400l1.100-1.200A10.400 10.400 0 0 0 8 .600C5.300.600 2.800 1.700.900 3.400L2 4.600a8.700 8.700 0 0 1 6-2.400zM8 6c1.300 0 2.500.5 3.400 1.300l1.100-1.200A6.700 6.700 0 0 0 8 4.400c-1.700 0-3.300.6-4.500 1.700l1.100 1.200C5.500 6.500 6.700 6 8 6zM8 8.200c-.9 0-1.700.3-2.300.9L8 11.600l2.300-2.500c-.6-.6-1.400-.9-2.300-.9z" /></svg>
                                <svg viewBox="0 0 26 12"><rect x=".5" y=".5" width="21" height="11" rx="3.200" fill="none" stroke="currentColor" opacity=".45" /><rect x="2" y="2" width="14" height="8" rx="1.900" /><rect x="22.800" y="4" width="1.800" height="4" rx=".9" opacity=".5" /></svg>
                            </span>
                        </div>
                        <slot />
                    </div>
                    <i class="lph__cam"></i>
                    <i class="lph__glare"></i>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
/* the default size; a parent sets --w, whatever order the styles load in */
:where(.lph) {
    --w: 260;
}
.lph {
    width: calc(var(--w) * 1px);
    height: calc(var(--w) * 2.11px);
    perspective: 1400px;
    flex: none;
}
.lph__body {
    position: relative;
    width: 100%;
    height: 100%;
    transform-style: preserve-3d;
    transition: transform 0.9s cubic-bezier(0.2, 0.7, 0.2, 1);
}
.lph__slice {
    position: absolute;
    inset: 0;
    border-radius: calc(var(--w) * 0.148px);
    background: linear-gradient(180deg, #f3f5fb 0%, #8d96b2 9%, #dfe4f0 22%, #a7afc7 48%, #eef1f8 62%, #7b849f 88%, #d6dbe9 100%);
}
.lph__slice:nth-child(2n) {
    filter: brightness(0.86);
}
.lph__slice:nth-child(9) {
    background: #20263f;
    box-shadow: 0 calc(var(--w) * 0.16px) calc(var(--w) * 0.28px) calc(var(--w) * -0.1px) rgba(4, 7, 26, 0.62);
}
.ink .lph__slice {
    background: linear-gradient(180deg, #596284 0%, #232a45 10%, #48506f 24%, #1e2440 55%, #525b7c 70%, #171c33 100%);
}
.ink .lph__slice:nth-child(9) {
    background: #0b0f22;
}
.lph__key {
    position: absolute;
    right: calc(var(--w) * -0.011px);
    width: calc(var(--w) * 0.014px);
    border-radius: 2px;
    background: linear-gradient(180deg, #f1f3fa, #7f88a4 20%, #c5ccdd 80%, #6b7390);
    transform: translateZ(-7px);
}
.ink .lph__key {
    background: linear-gradient(180deg, #626b8d, #1c2239 20%, #434b69 80%, #1a1f36);
}
.lph__key.a {
    top: 21%;
    height: 13%;
}
.lph__key.b {
    top: 38%;
    height: 7.5%;
}
.lph__face {
    position: absolute;
    inset: 0;
    padding: calc(var(--w) * 0.028px);
    border-radius: calc(var(--w) * 0.148px);
    background: #05070f;
    box-shadow:
        inset 0 0 0 calc(var(--w) * 0.0045px) #c9d0e2,
        inset 0 0 0 calc(var(--w) * 0.009px) #3a4159;
}
.ink .lph__face {
    box-shadow:
        inset 0 0 0 calc(var(--w) * 0.0045px) #6d7596,
        inset 0 0 0 calc(var(--w) * 0.009px) #10142a;
}
.lph__screen {
    position: relative;
    width: 100%;
    height: 100%;
    overflow: hidden;
    border-radius: calc(var(--w) * 0.122px);
    background: #f6f7fc;
    color: #0d1333;
}
.dark .lph__screen {
    background: #0b1024;
    color: #fff;
}
.lph__scale {
    position: absolute;
    left: 0;
    top: 0;
    width: 300px;
    height: calc(100% / (var(--w) * 0.944 / 300));
    transform: scale(calc(var(--w) * 0.944 / 300));
    transform-origin: 0 0;
    display: flex;
    flex-direction: column;
}
.lph__status {
    position: relative;
    z-index: 3;
    flex: none;
    display: flex;
    align-items: center;
    justify-content: space-between;
    height: 36px;
    padding: 5px 21px 0 25px;
    font: 600 13px/1 var(--f);
}
.lph__sys {
    display: flex;
    align-items: center;
    gap: 5px;
}
.lph__sys svg {
    height: 10.5px;
    width: auto;
    fill: currentColor;
}
.lph__cam {
    position: absolute;
    left: 50%;
    top: calc(var(--w) * 0.03px);
    width: calc(var(--w) * 0.05px);
    height: calc(var(--w) * 0.05px);
    margin-left: calc(var(--w) * -0.025px);
    border-radius: 50%;
    background: radial-gradient(circle at 40% 38%, #3c4a86 0 12%, #0b0f22 34%, #000 100%);
    box-shadow: 0 0 0 calc(var(--w) * 0.006px) #000;
}
.lph__glare {
    position: absolute;
    inset: 0;
    background: linear-gradient(118deg, rgba(255, 255, 255, 0.2) 0%, rgba(255, 255, 255, 0.05) 22%, transparent 34%);
    pointer-events: none;
}
@media (prefers-reduced-motion: reduce) {
    .lph__body {
        transition: none;
    }
}
</style>
