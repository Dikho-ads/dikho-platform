<script setup lang="ts">
// One guide in a list: its cover, what it helps with, the title and a line about it.
type Guide = { slug: string; topic: string; language: string; title: string; summary: string | null; reading_minutes: number };
defineProps<{ guide: Guide }>();
const { t } = useI18n();
</script>

<template>
    <NuxtLink class="blr" :to="`/blog/${guide.slug}`">
        <BlogCover class="blr__pic" :topic="guide.topic" />
        <span class="blr__txt">
            <span class="blr__goal">{{ t(`public.blog.goal.${guide.topic}`) }}</span>
            <b :lang="guide.language">{{ guide.title }}</b>
            <span v-if="guide.summary" class="blr__sum" :lang="guide.language">{{ guide.summary }}</span>
        </span>
        <span class="blr__min">{{ t('public.blog.minutes', { n: guide.reading_minutes }) }}<i aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M5 12h13M12.500 6l6 6-6 6" /></svg></i></span>
    </NuxtLink>
</template>

<style scoped>
.blr {
    display: grid;
    grid-template-columns: 340px minmax(0, 1fr) auto;
    align-items: center;
    gap: 28px 56px;
    padding: 30px 0;
    border-top: 1px solid var(--p-line);
    color: var(--ink);
    text-decoration: none;
}
.blr__txt {
    display: grid;
    gap: 8px;
}
.blr__goal {
    font: 500 15px/1.4 var(--f);
    color: var(--ink-3);
}
.blr b {
    max-width: 22ch;
    font: 650 clamp(26px, 2.5vw, 36px) / 1.08 var(--fp);
    font-stretch: 88%;
    letter-spacing: -0.014em;
    text-wrap: balance;
    text-decoration: underline transparent 2px;
    text-underline-offset: 6px;
    transition: text-decoration-color 0.2s;
}
.deva .blr b {
    font-size: clamp(23px, 2.1vw, 30px);
    line-height: 1.3;
    letter-spacing: 0;
}
.blr:hover b {
    text-decoration-color: var(--mari);
}
.blr__sum {
    max-width: 56ch;
    font: 400 16.5px/1.55 var(--f);
    color: var(--ink-2);
}
.blr__min {
    display: flex;
    align-items: center;
    gap: 18px;
    font: 400 15px/1.4 var(--f);
    color: var(--ink-3);
    white-space: nowrap;
}
.blr i {
    display: grid;
    place-items: center;
    width: 52px;
    height: 52px;
    border-radius: 50%;
    box-shadow: inset 0 0 0 1px #c5cbe0;
    color: var(--ink);
    transition:
        background 0.2s,
        color 0.2s,
        box-shadow 0.2s;
}
.blr:hover i {
    background: var(--night);
    box-shadow: none;
    color: #fff;
}
.blr svg {
    width: 22px;
}
.blr i svg {
    fill: none;
    stroke: currentColor;
    stroke-width: 2.1;
    stroke-linecap: round;
    stroke-linejoin: round;
}
.blr:focus-visible {
    outline: 2px solid var(--ink);
    outline-offset: 4px;
    border-radius: 12px;
}
@media (max-width: 1099px) {
    .blr {
        grid-template-columns: 260px minmax(0, 1fr);
        gap: 0 32px;
    }
    .blr__txt {
        align-self: end;
    }
    .blr__min {
        grid-column: 2;
        align-self: start;
        margin-top: 8px;
    }
    .blr .blr__pic {
        grid-row: 1 / 3;
    }
    .blr i {
        display: none;
    }
}
@media (max-width: 599px) {
    .blr {
        grid-template-columns: 124px minmax(0, 1fr);
        gap: 0 16px;
        padding: 20px 0;
    }
    .blr .blr__pic {
        align-self: start;
        aspect-ratio: 1;
        border-radius: 12px;
    }
    .blr__txt {
        gap: 4px;
    }
    .blr__goal {
        font-size: 13.5px;
    }
    .blr b,
    .deva .blr b {
        font-size: 21px;
    }
    .blr__sum {
        display: none;
    }
    .blr__min {
        margin-top: 6px;
        font-size: 13.5px;
    }
}
</style>
