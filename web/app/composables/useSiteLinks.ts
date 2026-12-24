/** The sections a website has, in page order, for the header, the phone menu and the footer. A name the owner wrote is used
 *  when it is short enough for a menu. */
export function useSiteLinks() {
    const { s, t, sections } = useSitePage();
    const name = (title: string | undefined, word: string) => (title && title.length <= 22 ? title : t(word));
    return computed(() =>
        sections.value.flatMap(({ key, own, change }) => {
            const x = s.value;
            const link = (id: string, text: string, on: unknown) => (on ? [{ id, text }] : []);
            if (own) return link(key, own.title ?? '', own.title && own.title.length <= 22);
            switch (key) {
                case 'products':
                    return link('products', name(change?.title, 'productsNav'), x.products.length);
                case 'services':
                    return link('services', name(change?.title, 'servicesNav'), x.services.length);
                case 'trade':
                    return [...link('people', t(x.type.key === 'lawyer' ? 'advocatesNav' : 'doctorsNav'), x.people.length), ...link('rates', t('ratesNav'), x.rates.length)];
                case 'about':
                    return link('about', name(change?.title, 'aboutNav'), x.about);
                case 'photos':
                    return link('photos', name(change?.title, 'photosNav'), x.gallery.length >= 3);
                case 'reviews':
                    return link('reviews', name(change?.title, 'reviews'), x.reviews.length);
                case 'faq':
                    return link('faq', name(change?.title, 'faqNav'), true);
                case 'visit':
                    return link('visit', name(change?.title, 'visitNav'), true);
                default:
                    return [];
            }
        }),
    );
}
