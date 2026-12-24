<script setup lang="ts">
// The enquiry form with what happens next beside it. `photo`: over a photo.
import type { SitePhotoView } from '~/utils/site-photos';

const props = defineProps<{ tone?: 'soft' | 'night'; photo?: number | SitePhotoView }>();
const { s, t, pic: photoOf, main, phone, tap, asks } = useSitePage();
const pic = computed(() => photoOf(props.photo));
</script>

<template>
    <section v-if="s.show_enquiry !== false" id="enquire" class="sx-sec sxe" :class="[props.tone && `sx-${props.tone}`, { pic }]">
        <div v-if="pic" class="sx-cover"><SitePhoto :photo="pic" /></div>
        <div class="sx-in">
            <div class="sxe__txt" :class="{ 'sx-onphoto': pic }">
                <h2 class="sx-h2">{{ t('enquireBand') }}</h2>
                <p>{{ t('enquireText') }}</p>
                <a v-if="s.contact.tel_link" class="sxe__tel" :href="s.contact.tel_link" @click="tap('call')">+91 {{ phone }}</a>
                <a v-if="main.kind === 'whatsapp'" class="sx-link" :href="main.href" @click="tap('whatsapp')"><SiteIcon name="whatsapp" />{{ t('chatWhatsapp') }}</a>
            </div>
            <div class="sxe__form"><SiteEnquiry :site="s" :t="t" /></div>
        </div>
    </section>
</template>

<style>
.sxe {
    position: relative;
    isolation: isolate;
}
.sxe.pic {
    --scrim: linear-gradient(90deg, rgb(0 0 0 / 0.72), rgb(0 0 0 / 0.35));
    padding-block: var(--sec);
}
.sxe .sx-in {
    display: grid;
    grid-template-columns: minmax(0, 5fr) minmax(0, 6fr);
    gap: clamp(30px, 6vw, 104px);
    align-items: center;
}
.sxe__txt {
    display: grid;
    justify-items: start;
    gap: 16px;
}
.sxe__txt p {
    max-width: 38ch;
}
.sxe__tel {
    font-size: clamp(24px, 2.4vw, 32px);
    font-weight: 600;
    line-height: 1.2;
    color: var(--ink);
}
.sxe__form {
    padding: clamp(22px, 2.8vw, 40px);
    border-radius: var(--r);
    background: var(--paper);
    border: 1px solid var(--line);
}
.sxe.sx-soft .sxe__form,
.sxe.pic .sxe__form {
    border-color: transparent;
}
@media (max-width: 899px) {
    .sxe .sx-in {
        grid-template-columns: minmax(0, 1fr);
    }
}
</style>
