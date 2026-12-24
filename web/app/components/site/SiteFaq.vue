<script setup lang="ts">
// Questions and answers. The owner writes them in the Website module; timings, address and contact are answered from the
// business's own details unless the owner turned that off or already answered them.
const props = defineProps<{ tone?: 'soft' | 'night' }>();
const { s, t, main, phone, tap, asks } = useSitePage();
const all = computed(() => siteFaqs(s.value, t));
</script>

<template>
    <section v-if="all.length" id="faq" class="sx-sec sxq" :class="props.tone && `sx-${props.tone}`">
        <div class="sx-in">
            <div class="sxq__side">
                <h2 class="sx-h2">{{ t('faqTitle') }}</h2>
                <p>{{ t('faqMore') }}</p>
                <div class="sxq__ask">
                    <a v-if="main.kind === 'whatsapp'" class="sx-link" :href="main.href" @click="tap('whatsapp')"><SiteIcon name="whatsapp" />{{ t('chatWhatsapp') }}</a>
                    <a v-if="s.contact.tel_link" class="sx-link" :href="s.contact.tel_link" @click="tap('call')"><SiteIcon name="phone" />{{ phone }}</a>
                    <a v-if="asks" class="sx-link" href="#enquire"><SiteIcon name="mail" />{{ t('enquireTitle') }}</a>
                </div>
            </div>
            <div class="sxq__list">
                <details v-for="(f, i) in all" :key="f.q" :open="i === 0" name="faq">
                    <summary><h3>{{ f.q }}</h3><SiteIcon name="plus" :size="22" /></summary>
                    <p>{{ f.a }}</p>
                </details>
            </div>
        </div>
    </section>
</template>

<style>
.sxq .sx-in {
    display: grid;
    grid-template-columns: minmax(0, 4fr) minmax(0, 7fr);
    gap: clamp(30px, 6vw, 104px);
    align-items: start;
}
.sxq__side {
    position: sticky;
    top: 112px;
}
.sxq__side p {
    margin-top: 16px;
    max-width: 34ch;
    color: var(--muted);
}
.sxq__ask {
    display: grid;
    justify-items: start;
    gap: 12px;
    margin-top: 22px;
}
.sxq__list {
    border-bottom: 1px solid var(--line);
}
.sxq details {
    border-top: 1px solid var(--line);
}
.sxq summary {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    padding-block: 21px;
    cursor: pointer;
    list-style: none;
    color: var(--ink);
}
.sxq summary::-webkit-details-marker {
    display: none;
}
.sxq summary h3 {
    font-family: var(--body);
    font-size: 18.5px;
    font-weight: 600;
    line-height: 1.4;
    text-transform: none;
    letter-spacing: 0;
}
.sxq summary .sx-i {
    transition: transform 0.2s;
}
.sxq details[open] summary .sx-i {
    transform: rotate(45deg);
}
.sxq details p {
    max-width: 64ch;
    padding: 0 46px 26px 0;
    white-space: pre-line;
}
@media (max-width: 899px) {
    .sxq .sx-in {
        grid-template-columns: minmax(0, 1fr);
    }
    .sxq__side {
        position: static;
    }
    .sxq__ask {
        grid-auto-flow: row;
    }
}
</style>
