<script setup lang="ts">
// The rest of the street at night: closed shops beside the lit one, in the colours of the sky so they
// stay in the background. Two different stretches. <LandingArtStreet part="a" />
defineProps<{ part: 'a' | 'b' }>();
</script>

<template>
    <svg class="lst" viewBox="0 0 760 460" aria-hidden="true">
        <defs>
            <pattern :id="`lst-${part}`" width="8" height="13" patternUnits="userSpaceOnUse"><rect width="8" height="13" fill="#1f2860" /><rect y="11" width="8" height="2" fill="#161d4c" /></pattern>
        </defs>
        <!-- each stretch is drawn from the lit shop outwards -->
        <g v-if="part === 'a'">
            <path d="M420 460V126h340v334z" fill="#171e50" /><path d="M412 112h356v16H412z" fill="#242d6a" />
            <path d="M452 160h62v74h-62zM559 160h62v74h-62zM666 160h62v74h-62z" fill="#0f153c" /><path d="M483 160v74M590 160v74M697 160v74" stroke="#242d6a" stroke-width="3" />
            <path d="M440 262h300v44H440z" fill="#222b66" /><path d="M470 280h120v8H470z" fill="#3a4585" /><path d="M430 306h320l14 26H416z" fill="#2a3474" />
            <rect x="456" y="344" width="268" height="116" :fill="`url(#lst-${part})`" />
            <path d="M176 460V206h244v254z" fill="#131945" /><path d="M170 194h256v14H170z" fill="#1f2860" /><path d="M196 232h204v42H196z" fill="#1d2558" /><path d="M222 249h84v8h-84z" fill="#343f7c" />
            <rect x="206" y="300" width="120" height="160" :fill="`url(#lst-${part})`" /><path d="M344 300h52v160h-52z" fill="#0e1438" /><path d="M385 382h4" stroke="#4a558f" stroke-width="4" />
            <path d="M0 460V64h176v396z" fill="#10163f" /><path d="M-6 52h188v14H-6z" fill="#1a2256" />
            <path d="M24 100h50v62H24zM102 100h50v62h-50zM24 196h50v62H24zM102 196h50v62h-50z" fill="#0b1030" /><path d="M102 196h50v62h-50z" fill="#6b5530" /><path d="M127 196v62" stroke="#10163f" stroke-width="3" />
            <rect x="20" y="316" width="136" height="144" :fill="`url(#lst-${part})`" />
        </g>
        <g v-else>
            <path d="M0 460V188h286v272z" fill="#161d4e" /><path d="M-6 174h298v16H-6z" fill="#232c68" /><path d="M26 214h234v44H26z" fill="#212a64" /><path d="M54 232h132v8H54z" fill="#3a4585" />
            <path d="M18 266h250l14 26H4z" fill="#29336f" /><rect x="34" y="304" width="150" height="156" :fill="`url(#lst-${part})`" /><path d="M204 304h56v156h-56z" fill="#0e1438" /><path d="M214 386h4" stroke="#4a558f" stroke-width="4" />
            <path d="M286 460V78h236v382z" fill="#121843" /><path d="M280 64h248v16H280z" fill="#1d2559" />
            <path d="M314 116h52v66h-52zM442 116h52v66h-52zM314 218h52v66h-52zM442 218h52v66h-52z" fill="#0c1133" /><path d="M314 116h52v66h-52z" fill="#6b5530" /><path d="M340 116v66M468 116v66M340 218v66M468 218v66" stroke="#121843" stroke-width="3" />
            <rect x="310" y="330" width="188" height="130" :fill="`url(#lst-${part})`" />
            <path d="M522 460V224h238v236z" fill="#0f153c" /><path d="M516 212h250v14H516z" fill="#192054" /><path d="M546 248h190v38H546z" fill="#182052" /><path d="M570 263h80v7h-80z" fill="#2e3872" />
            <rect x="556" y="308" width="170" height="152" :fill="`url(#lst-${part})`" />
        </g>
    </svg>
</template>

<style scoped>
.lst {
    display: block;
    width: 760px;
    height: 460px;
    fill: none;
}
</style>
