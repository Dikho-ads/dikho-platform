<script setup lang="ts">
// The two buttons of a first screen: the main one (WhatsApp, else a call) and a second one (the list, or a call).
const props = defineProps<{ second?: 'products' | 'services' | 'call' | 'visit' }>();
const { s, t, main, phone, tap } = useSitePage();
const other = computed(() => {
    const want = props.second ?? 'products';
    if (want === 'products' && s.value.products.length) return { href: '#products', text: t('productsSee') };
    if ((want === 'products' || want === 'services') && s.value.services.length) return { href: '#services', text: t('servicesSee') };
    if (s.value.contact.tel_link && main.value.kind !== 'call') return { href: s.value.contact.tel_link, text: phone.value, call: true };
    return { href: '#visit', text: t('visitTitle') };
});
</script>

<template>
    <div class="sx-acts">
        <a class="sx-btn" :href="main.href" @click="tap(main.kind)"><SiteIcon v-if="main.kind" :name="main.kind === 'call' ? 'phone' : 'whatsapp'" />{{ main.kind === 'call' ? t('callNumber', { phone }) : t('cta') }}</a>
        <a class="sx-btn line" :href="other.href" @click="other.call && tap('call')"><SiteIcon v-if="other.call" name="phone" />{{ other.text }}</a>
    </div>
</template>
