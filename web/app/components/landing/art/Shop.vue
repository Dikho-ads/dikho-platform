<script setup lang="ts">
// The shop that grows with the plan, as a line drawing on the ground line: a cart (0), a kiosk (1),
// a shop (2), a shop with an upstairs (3). <LandingArtShop :n="2" />
defineProps<{ n: number }>();
</script>

<template>
    <svg class="lsh" viewBox="0 0 240 172" preserveAspectRatio="xMidYMax meet" aria-hidden="true">
        <g v-if="n === 0">
            <path d="M120 106V40" /><path class="m" d="M60 46c6-24 32-36 60-36s54 12 60 36z" /><path class="t" d="M120 10v36M90 46c2-18 12-30 30-36M150 46c-2-18-12-30-30-36" />
            <path class="w" d="M54 106h132l-5 24H59z" /><path d="M186 111l26-8" /><path class="p" d="M66 90h30v16H66zM105 90h30v16h-30zM144 90h30v16h-30z" />
            <circle class="w" cx="84" cy="150" r="20" /><circle class="w" cx="156" cy="150" r="20" /><path class="t" d="M84 130v40M64 150h40M69.900 135.900l28.200 28.200M98.100 135.900l-28.200 28.200M156 130v40M136 150h40M141.900 135.900l28.200 28.200M170.100 135.900l-28.200 28.200" /><circle class="k" cx="84" cy="150" r="3" /><circle class="k" cx="156" cy="150" r="3" />
        </g>
        <g v-else-if="n === 1">
            <path class="w" d="M66 58h108v113H66z" /><path class="p" d="M76 74h88v38H76z" /><path class="t" d="M76 93h88M90 93V80h9v13M104 93V84h9v9M118 93V78h9v15M132 93V84h9v9M84 112v-10h12v10M108 112v-12h12v12M132 112v-9h12v9" />
            <path class="w" d="M58 112h124v9H58z" /><path class="t" d="M76 131h40v30H76zM124 131h40v30h-40z" />
            <path class="m" d="M54 62l12-28h108l12 28z" /><path class="t" d="M80.400 62l6-28M106.800 62l2-28M133.200 62l-2-28M159.600 62l-6-28" /><path class="w" d="M54 62h132v8H54z" />
        </g>
        <g v-else-if="n === 2">
            <path class="w" d="M38 32h164v139H38z" /><path class="w" d="M31 23h178v9H31z" /><path class="k" d="M50 43h140v26H50z" /><path class="n" d="M88 56h64" />
            <path class="p" d="M52 100h84v56H52z" /><path class="t" d="M80 100v56M108 100v56M52 134h84M58 134v-13h9v13M86 134v-17h9v17M114 134v-13h9v13" />
            <path class="w" d="M150 100h38v71h-38z" /><path class="p" d="M156 107h26v40h-26z" /><circle class="k" cx="181" cy="154" r="2" />
            <path class="m" d="M42 94l8-17h140l8 17z" /><path class="t" d="M74 94l3-17M106 94l1-17M138 94l-2-17M170 94l-4-17" />
        </g>
        <g v-else>
            <path class="w" d="M26 11h188v160H26z" /><path class="w" d="M19 3h202v8H19z" /><g v-for="wx in [40, 100, 160]" :key="wx"><path class="p" :d="`M${wx} 22h40v32H${wx}z`" /><path class="t" :d="`M${wx + 20} 22v32M${wx} 38h40`" /></g>
            <path class="w" d="M19 64h202v8H19z" /><path class="k" d="M38 80h164v22H38z" /><path class="n" d="M84 91h72" />
            <path class="p" d="M38 112h52v46H38zM150 112h52v46h-52z" /><path class="t" d="M64 112v46M176 112v46M38 142h52M150 142h52" />
            <path class="w" d="M102 116h36v55h-36z" /><path class="p" d="M106 121h12v42h-12zM122 121h12v42h-12z" /><path class="t" d="M120 116v55" /><path class="m" d="M96 108h48v8H96z" />
        </g>
    </svg>
</template>

<style scoped>
.lsh {
    display: block;
    width: 100%;
    fill: none;
    stroke: #0d1333;
    stroke-width: 2;
    stroke-linecap: round;
    stroke-linejoin: round;
}
.w {
    fill: #fff;
}
.p {
    fill: #e8edf9;
}
.m {
    fill: #f7b32b;
}
.k {
    fill: #0d1333;
}
.t {
    stroke-width: 1.2;
}
.n {
    stroke: #f7b32b;
    stroke-width: 5;
}
</style>
