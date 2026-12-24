<script setup lang="ts">
// The two buttons of a first screen: the main one (WhatsApp, else a call) and a second one (the list, or a call), as the
// owner chose in the Website module or as the layout has it.
import { sectionHidden } from '~/utils/site-sections';

const props = defineProps<{ second?: 'products' | 'services' | 'call' | 'visit' }>();
const { s, t, main, phone, tap } = useSitePage();
const chosen = computed(() => s.value.custom?.hero?.second);
const other = computed(() => {
    const want = chosen.value ?? props.second ?? 'products';
    const has = { products: s.value.products.length && !sectionHidden(s.value, 'products'), services: s.value.services.length && !sectionHidden(s.value, 'services') };
    if (want === 'none') return null;
    if (want === 'products' && has.products) return { href: '#products', text: t('productsSee') };
    if ((want === 'products' || want === 'services') && has.services) return { href: '#services', text: t('servicesSee') };
    if (want !== 'visit' && s.value.contact.tel_link && main.value.kind !== 'call') return { href: s.value.contact.tel_link, text: phone.value, call: true };
    return sectionHidden(s.value, 'visit') ? null : { href: '#visit', text: t('visitTitle') };
});
</script>

<template>
    <div class="sx-acts">
        <a class="sx-btn" :href="main.href" @click="tap(main.kind)"><SiteIcon v-if="main.kind" :name="main.kind === 'call' ? 'phone' : 'whatsapp'" />{{ main.text }}</a>
        <a v-if="other" class="sx-btn line" :href="other.href" @click="other.call && tap('call')"><SiteIcon v-if="other.call" name="phone" />{{ other.text }}</a>
    </div>
</template>
