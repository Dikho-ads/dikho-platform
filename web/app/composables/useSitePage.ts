// Everything the parts of a business website share: the business's data, its words, its photos and links. The template
// calls provideSitePage(site) once; SiteTop, SiteFaq and the other parts call useSitePage().
import { resolveDesign } from '~/utils/site-designs';
import { siteShow } from '~/utils/site-show';
import { prettyPhone, trackTap, useSiteCopy, type PublicSite, type SiteLang } from '~/utils/site';
import { SITE_WORD_KEYS, type SiteWordKey } from '~/utils/site-words';

export type SiteWords = Record<string, Record<SiteLang, string>>;
const WORDS = Object.fromEntries(SITE_WORD_KEYS.map((k) => [k, k])) as Record<string, SiteWordKey>;

function sitePage(site: () => PublicSite, words: SiteWords) {
    const s = computed(site);
    const t = useSiteCopy(site(), words, WORDS);
    const asks = computed(() => s.value.show_enquiry !== false);
    const phone = computed(() => s.value.contact.phone || s.value.contact.whatsapp);
    return {
        s,
        t,
        show: computed(() => siteShow(s.value)),
        design: computed(() => resolveDesign(s.value.template)),
        phone: computed(() => prettyPhone(phone.value)),
        place: computed(() => [s.value.address.area, s.value.address.city].filter(Boolean).join(', ')),
        mapQuery: computed(() => (s.value.address.lat && s.value.address.lng ? `${s.value.address.lat},${s.value.address.lng}` : s.value.address.line ? `${s.value.name}, ${s.value.address.line}` : null)),
        /** the main button: WhatsApp, else a call, else the enquiry form */
        main: computed(() => (s.value.contact.whatsapp_link ? { href: s.value.contact.whatsapp_link, kind: 'whatsapp' as const } : s.value.contact.tel_link ? { href: s.value.contact.tel_link, kind: 'call' as const } : { href: asks.value ? '#enquire' : '#visit', kind: null })),
        /** whether the enquiry form is on */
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
