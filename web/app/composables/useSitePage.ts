// Everything the parts of a business website share: the business's data, its words, its photos and links. The template
// calls provideSitePage(site) once; SiteTop, SiteFaq and the other parts call useSitePage().
import { resolveDesign } from '~/utils/site-designs';
import type { SitePhotoView } from '~/utils/site-photos';
import { siteShow } from '~/utils/site-show';
import { customWords, sectionHidden, siteSections } from '~/utils/site-sections';
import { prettyPhone, trackTap, useSiteCopy, type PublicSite, type SiteCopy, type SiteLang } from '~/utils/site';
import { SITE_WORD_KEYS, type SiteWordKey } from '~/utils/site-words';

export type SiteWords = Record<string, Record<SiteLang, string>>;
const WORDS = Object.fromEntries(SITE_WORD_KEYS.map((k) => [k, k])) as Record<string, SiteWordKey>;

function sitePage(site: () => PublicSite, words: SiteWords) {
    const s = computed(site);
    // the owner's own words come first (section names, the main button), then the business type's
    const own = computed(() => customWords(s.value.custom));
    const t: SiteCopy = (key, params, lang) => (own.value[key] ? own.value[key]! : useSiteCopy(s.value, words, WORDS)(key, params, lang));
    const asks = computed(() => s.value.show_enquiry !== false && !sectionHidden(s.value, 'ask'));
    const phone = computed(() => s.value.contact.phone || s.value.contact.whatsapp);
    const show = computed(() => siteShow(s.value));
    const design = computed(() => resolveDesign(s.value.template, s.value.custom));
    return {
        s,
        t,
        show,
        design,
        sections: computed(() => siteSections(design.value.base, s.value.custom)),
        /** a photo for a section: one of the page's, by number, or the owner's pick */
        pic: (p: number | SitePhotoView | undefined): SitePhotoView | null => (p === undefined ? null : typeof p === 'number' ? (show.value.photos[p] ?? null) : p),
        phone: computed(() => prettyPhone(phone.value)),
        place: computed(() => [s.value.address.area, s.value.address.city].filter(Boolean).join(', ')),
        mapQuery: computed(() => (s.value.address.lat && s.value.address.lng ? `${s.value.address.lat},${s.value.address.lng}` : s.value.address.line ? `${s.value.name}, ${s.value.address.line}` : null)),
        /** the main button: what the owner chose, else WhatsApp, else a call, else the enquiry form */
        main: computed(() => {
            const { whatsapp_link: wa, tel_link: tel } = s.value.contact;
            const to = s.value.custom?.button?.to;
            const form = { href: asks.value ? '#enquire' : '#visit', kind: null };
            if (to === 'form' && asks.value) return { ...form, text: own.value.cta ?? t('enquireTitle'), short: own.value.ctaShort ?? t('enquireTitle') };
            if (tel && (to === 'call' || !wa)) return { href: tel, kind: 'call' as const, text: own.value.cta ?? t('callNumber', { phone: prettyPhone(phone.value) }), short: own.value.ctaShort ?? t('callPlace') };
            if (wa) return { href: wa, kind: 'whatsapp' as const, text: t('cta'), short: t('ctaHead') };
            return { ...form, text: t('cta'), short: t('ctaHead') };
        }),
        /** whether the enquiry section is on the page */
        asks,
        tap: (kind: 'call' | 'whatsapp' | 'directions' | null) => kind && trackTap(s.value.slug, kind),
    };
}
export type SitePage = ReturnType<typeof sitePage>;
const KEY: InjectionKey<SitePage> = Symbol('site-page');

/** `words`: a template's own words, beside the shared ones. */
export function provideSitePage(site: () => PublicSite, words: SiteWords = {}): SitePage {
    const page = sitePage(site, words);
    provide(KEY, page);
    return page;
}
export function useSitePage(): SitePage {
    return inject(KEY)!;
}
