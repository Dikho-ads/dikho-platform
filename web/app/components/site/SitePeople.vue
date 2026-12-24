<script setup lang="ts">
// Doctors (or advocates): name, qualification, registration number and timing. No photos and no praise, as the medical and
// bar councils ask.
const props = defineProps<{ tone?: 'soft' | 'night' }>();
const { s, t } = useSitePage();
</script>

<template>
    <section v-if="s.people.length" id="people" class="sx-sec sxd" :class="props.tone && `sx-${props.tone}`">
        <div class="sx-in">
            <div class="sx-head"><h2 class="sx-h2">{{ t(s.type.key === 'lawyer' ? 'advocatesTitle' : 'doctorsTitle') }}</h2></div>
            <ul>
                <li v-for="p in s.people" :key="p.name">
                    <h3>{{ p.name }}</h3>
                    <p>{{ p.qualification }}</p>
                    <p class="sx-muted"><template v-if="p.registration">{{ t('regNo') }} {{ p.registration }}</template></p>
                    <p>{{ p.timing }}</p>
                </li>
            </ul>
        </div>
    </section>
</template>

<style>
.sxd li {
    display: grid;
    grid-template-columns: 1.2fr 1.3fr 1fr 1fr;
    align-items: baseline;
    gap: 4px 28px;
    padding-block: 22px;
    border-top: 1px solid var(--line);
}
.sxd li:last-child {
    border-bottom: 1px solid var(--line);
}
.sxd h3 {
    font-size: 21px;
}
.sxd p {
    font-size: 16px;
    line-height: 1.5;
}
@media (max-width: 899px) {
    .sxd li {
        grid-template-columns: minmax(0, 1fr);
    }
}
</style>
