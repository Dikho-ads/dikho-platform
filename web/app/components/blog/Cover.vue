<script setup lang="ts">
// Drawn cover for a guide card, one per topic, so the blog needs no stock photos.
const props = withDefaults(defineProps<{ topic: string; tall?: boolean }>(), { tall: false });
const kind = computed(() => (['google', 'whatsapp', 'reviews', 'festivals', 'marketing'].includes(props.topic) ? props.topic : 'general'));
</script>

<template>
    <div class="bcv" :class="[`bcv--${kind}`, { 'is-tall': tall }]" aria-hidden="true">
        <svg viewBox="0 0 320 200" preserveAspectRatio="xMidYMid slice">
            <!-- Google: a street map with the shop pinned on it -->
            <g v-if="kind === 'google'">
                <g stroke="#c9d6f2" stroke-width="10" fill="none" stroke-linecap="round">
                    <path d="M-10 62 H330" />
                    <path d="M-10 150 C80 150 120 118 200 118 S300 132 330 132" />
                    <path d="M86 -10 V210" />
                    <path d="M246 -10 L222 210" />
                </g>
                <g fill="#dbe5f7">
                    <rect x="18" y="82" width="52" height="40" rx="6" />
                    <rect x="104" y="76" width="64" height="28" rx="6" />
                    <rect x="262" y="76" width="48" height="34" rx="6" />
                    <rect x="104" y="160" width="54" height="34" rx="6" />
                    <rect x="18" y="0" width="52" height="44" rx="6" />
                </g>
                <path d="M150 132 C176 132 196 120 214 104" stroke="#1d3a8a" stroke-width="4" stroke-dasharray="2 9" stroke-linecap="round" fill="none" />
                <g transform="translate(194 30)">
                    <ellipse cx="22" cy="76" rx="14" ry="4" fill="#1d3a8a" opacity=".18" />
                    <path d="M22 0 C35 0 44 9 44 22 C44 38 28 54 22 74 C16 54 0 38 0 22 C0 9 9 0 22 0Z" fill="#1d3a8a" />
                    <circle cx="22" cy="22" r="9" fill="#ffd23f" />
                </g>
                <g transform="translate(122 128)">
                    <rect width="30" height="22" rx="3" fill="#fff" stroke="#1d3a8a" stroke-width="2" />
                    <path d="M-3 0 H33 L29 -8 H1Z" fill="#ffd23f" stroke="#1d3a8a" stroke-width="2" stroke-linejoin="round" />
                    <rect x="11" y="10" width="8" height="12" fill="#1d3a8a" />
                </g>
            </g>

            <!-- WhatsApp: a short chat between a customer and the shop -->
            <g v-else-if="kind === 'whatsapp'">
                <g fill="#cfeedd">
                    <circle cx="36" cy="30" r="3" /><circle cx="62" cy="30" r="3" /><circle cx="88" cy="30" r="3" />
                    <circle cx="232" cy="176" r="3" /><circle cx="258" cy="176" r="3" /><circle cx="284" cy="176" r="3" />
                </g>
                <g transform="translate(40 48)">
                    <path d="M0 10 C0 4 4 0 10 0 H148 C154 0 158 4 158 10 V42 C158 48 154 52 148 52 H18 L4 62 L6 50 C2 48 0 46 0 42Z" fill="#fff" />
                    <rect x="16" y="15" width="104" height="8" rx="4" fill="#b7dcc6" />
                    <rect x="16" y="31" width="70" height="8" rx="4" fill="#d9eee1" />
                </g>
                <g transform="translate(126 116)">
                    <path d="M0 10 C0 4 4 0 10 0 H144 C150 0 154 4 154 10 V42 C154 46 152 48 148 50 L152 62 L136 52 H10 C4 52 0 48 0 42Z" fill="#16a34a" />
                    <rect x="16" y="15" width="96" height="8" rx="4" fill="#bff0cf" />
                    <rect x="16" y="31" width="60" height="8" rx="4" fill="#7fd9a0" />
                    <path d="M112 36 l4 4 l8 -9 M120 36 l4 4 l8 -9" stroke="#fff" stroke-width="2.4" fill="none" stroke-linecap="round" stroke-linejoin="round" />
                </g>
            </g>

            <!-- Reviews: a review card with stars -->
            <g v-else-if="kind === 'reviews'">
                <g transform="translate(64 40)">
                    <rect width="192" height="120" rx="16" fill="#fff" />
                    <circle cx="30" cy="32" r="14" fill="#ffe7a3" />
                    <rect x="54" y="24" width="72" height="8" rx="4" fill="#e7dcc0" />
                    <rect x="54" y="38" width="44" height="6" rx="3" fill="#f1e9d6" />
                    <g fill="#f2a007">
                        <path v-for="i in 5" :key="i" :transform="`translate(${18 + (i - 1) * 30} 60)`" d="M12 0 L15.5 7.6 L24 8.6 L17.7 14.3 L19.4 22.6 L12 18.4 L4.6 22.6 L6.3 14.3 L0 8.6 L8.5 7.6Z" />
                    </g>
                    <rect x="18" y="94" width="150" height="7" rx="3.5" fill="#f1e9d6" />
                </g>
                <path d="M262 30 l4 10 l10 4 l-10 4 l-4 10 l-4 -10 l-10 -4 l10 -4Z" fill="#f2a007" opacity=".55" />
                <path d="M40 150 l3 7 l7 3 l-7 3 l-3 7 l-3 -7 l-7 -3 l7 -3Z" fill="#f2a007" opacity=".45" />
            </g>

            <!-- Festivals: a diya under a string of marigolds -->
            <g v-else-if="kind === 'festivals'">
                <path d="M-10 20 Q160 78 330 20" stroke="#ffd23f" stroke-width="1.5" fill="none" opacity=".6" />
                <g fill="#f2a007">
                    <circle v-for="(x, i) in [20, 58, 96, 134, 172, 210, 248, 286]" :key="x" :cx="x" :cy="20 + 29 * (1 - ((x - 160) / 170) * ((x - 160) / 170))" :r="i % 2 ? 7 : 9" :fill="i % 2 ? '#ffd23f' : '#f2a007'" />
                </g>
                <g transform="translate(160 118)">
                    <ellipse cx="0" cy="54" rx="58" ry="7" fill="#0f172a" opacity=".25" />
                    <path d="M-12 -38 C-12 -54 0 -64 0 -76 C0 -64 12 -54 12 -38 C12 -28 6 -22 0 -22 C-6 -22 -12 -28 -12 -38Z" fill="#ffd23f" />
                    <path d="M-5 -34 C-5 -42 0 -46 0 -52 C0 -46 5 -42 5 -34 C5 -29 2 -27 0 -27 C-2 -27 -5 -29 -5 -34Z" fill="#fff" />
                    <path d="M-56 -8 H56 C52 22 30 40 0 40 C-30 40 -52 22 -56 -8Z" fill="#f2a007" />
                    <path d="M-56 -8 H56 C50 0 30 4 0 4 C-30 4 -50 0 -56 -8Z" fill="#ffd23f" />
                    <path d="M-30 18 h60" stroke="#ffd23f" stroke-width="3" stroke-dasharray="3 7" stroke-linecap="round" />
                </g>
            </g>

            <!-- Marketing and general tips: a poster on a phone -->
            <g v-else>
                <g transform="translate(116 24)">
                    <rect width="88" height="160" rx="16" fill="#0f172a" />
                    <rect x="6" y="8" width="76" height="144" rx="11" fill="#fff" />
                    <rect x="14" y="18" width="60" height="62" rx="7" fill="#1d3a8a" />
                    <circle cx="44" cy="49" r="16" fill="#ffd23f" />
                    <rect x="14" y="90" width="52" height="7" rx="3.5" fill="#cbd5e1" />
                    <rect x="14" y="104" width="38" height="7" rx="3.5" fill="#e2e8f0" />
                    <rect x="14" y="124" width="60" height="18" rx="9" fill="#16a34a" />
                </g>
                <circle cx="70" cy="70" r="20" fill="#fff" />
                <circle cx="252" cy="140" r="14" fill="#fff" />
            </g>
        </svg>
    </div>
</template>

<style scoped>
.bcv {
    position: relative;
    aspect-ratio: 16 / 10;
    border-radius: 14px;
    overflow: hidden;
}
.bcv.is-tall {
    aspect-ratio: auto;
    height: 100%;
    min-height: 260px;
}
.bcv svg {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
}
.bcv--google {
    background: #eef3fc;
}
.bcv--whatsapp {
    background: #e7f6ec;
}
.bcv--reviews {
    background: #fff5d9;
}
.bcv--festivals {
    background: radial-gradient(70% 90% at 50% 100%, #2b4fae, #1d3a8a 60%, #14296a);
}
.bcv--marketing,
.bcv--general {
    background: #eef1f6;
}
</style>
