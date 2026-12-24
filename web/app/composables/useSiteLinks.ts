/** The sections a website has, in page order, for the header, the phone menu and the footer. */
export function useSiteLinks() {
    const { s, t } = useSitePage();
    return computed(() =>
        [
            { id: 'products', text: t('productsNav'), on: s.value.products.length },
            { id: 'services', text: t('servicesNav'), on: s.value.services.length },
            { id: 'people', text: t(s.value.type.key === 'lawyer' ? 'advocatesNav' : 'doctorsNav'), on: s.value.people.length },
            { id: 'rates', text: t('ratesNav'), on: s.value.rates.length },
            { id: 'about', text: t('aboutNav'), on: s.value.about },
            { id: 'photos', text: t('photosNav'), on: s.value.gallery.length >= 3 },
            { id: 'reviews', text: t('reviews'), on: s.value.reviews.length },
            { id: 'faq', text: t('faqNav'), on: true },
            { id: 'visit', text: t('visitNav'), on: true },
        ].filter((l) => l.on),
    );
}
