<script setup lang="ts">
// A QR-shaped drawing for the landing page (it does not scan; the app makes the real ones).
const N = 25;
const path = (() => {
    let a = 91;
    const rnd = () => {
        a = (a * 16807) % 2147483647;
        return a / 2147483647;
    };
    const eye = (x: number, y: number) => (x < 8 && y < 8) || (x > N - 9 && y < 8) || (x < 8 && y > N - 9);
    const logo = (x: number, y: number) => x > 8 && x < 16 && y > 8 && y < 16;
    let d = '';
    for (let y = 0; y < N; y++) for (let x = 0; x < N; x++) if (rnd() > 0.52 && !eye(x, y) && !logo(x, y)) d += `M${x} ${y}h1v1h-1z`;
    return d;
})();
const EYES = [
    [0, 0],
    [18, 0],
    [0, 18],
] as const;
</script>

<template>
    <svg viewBox="0 0 25 25" shape-rendering="crispEdges" aria-hidden="true">
        <path :d="path" fill="#0d1333" />
        <g v-for="[x, y] in EYES" :key="`${x}${y}`" :transform="`translate(${x} ${y})`" shape-rendering="auto"><rect x=".5" y=".5" width="6" height="6" rx="1.400" fill="none" stroke="#0d1333" /><rect x="2" y="2" width="3" height="3" rx=".7" fill="#0d1333" /></g>
        <g shape-rendering="auto"><rect x="9.500" y="9.500" width="6" height="6" rx="1.500" fill="#0d1333" /><path d="M11.500 11h1.200a1.500 1.500 0 0 1 0 3h-1.200z" fill="none" stroke="#fff" stroke-width=".7" /><circle cx="11.400" cy="14.300" r=".5" fill="#f7b32b" /></g>
    </svg>
</template>
