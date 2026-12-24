<script setup lang="ts">
// Why people choose this business: short points with a tick. The template sets --st-mark and --st-on (the tick's colour).
defineProps<{ items: { title: string; text: string }[] }>();
</script>

<template>
    <ul class="st-list">
        <li v-for="h in items" :key="h.title">
            <svg width="26" height="26" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="12" fill="var(--st-mark)" /><path d="M7 12.4l3.4 3.4L17 9" fill="none" stroke="var(--st-on, #fff)" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" /></svg>
            <div>
                <h3>{{ h.title }}</h3>
                <p>{{ h.text }}</p>
            </div>
        </li>
    </ul>
</template>

<style>
.st-list.st-list {
    list-style: none;
    margin: 0;
    padding: 0;
    display: grid;
    gap: 22px;
}
.st-list li {
    display: flex;
    gap: 16px;
    margin: 0;
}
.st-list svg {
    flex: none;
}
.st-list.st-list h3 {
    margin: 0;
    font-family: var(--sk-head, inherit);
    font-size: 19px;
    font-weight: 700;
    line-height: 1.3;
    letter-spacing: 0;
    text-transform: none;
}
.st-list.st-list p {
    margin: 3px 0 0;
    font-size: 15px;
    line-height: 1.45;
    opacity: var(--sk-soft, 0.82);
}
</style>
