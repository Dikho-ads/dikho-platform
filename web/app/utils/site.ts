// The public business website: the data every template receives (GET public/sites/{slug}, see
// docs/work/real-platform-build/API.md "Public website") and the helpers templates share. Templates live in
// components/site/templates/<Name>.vue, one per design in the "Business Presence Websites" canvas. Templates are style
// only: words that depend on the kind of business come from site-words.ts.
import { siteWord, type SiteWordKey } from './site-words';

export type SiteLang = 'en' | 'hi' | 'mr';

export interface PublicSite {
    slug: string;
    name: string;
    name_local: string | null;
    locale: SiteLang;
    languages: SiteLang[];
    template: SiteTemplateKey;
    type: { key: string; label: string; group: string; group_label: string; schema: string };
    tagline: string | null;
    about: string | null;
    since_year: number | null;
    years: number | null;
    logo_url: string | null;
    cover_url: string | null;
    contact: { phone: string | null; whatsapp: string | null; tel_link: string | null; whatsapp_link: string | null };
    address: {
        line: string | null;
        area: string | null;
        city: string | null;
        pincode: string | null;
        landmark: string | null;
        lat: number | null;
        lng: number | null;
        maps_url: string | null;
        directions_url: string | null;
    };
    hours: { days: string; time: string }[];
    open_now: { open: boolean; label: string } | null;
    rating: { value: number; count: number; source: string } | null;
    highlights: { title: string; text: string }[];
    services: { name: string; detail: string | null; price: string | null }[];
    steps: { title: string; text: string }[];
    products: { id: number; name: string; description: string | null; price: string | null; mrp: string | null; offer: string | null; image_url: string | null; category: string | null }[];
    gallery: { url: string; caption: string | null }[];
    reviews: { name: string; rating: number; text: string; when: string; source: string }[];
    faqs: { q: string; a: string }[];
    brands: string[];
    offer: SiteOffer | null;
    offers: SiteOffer[];
    socials: { instagram: string | null; facebook: string | null; youtube: string | null; website: string | null };
    google_review_url: string | null;
    feedback_url: string | null;
    enquiry_prompt: string | null;
    consent_text: string;
    seo: { title: string; description: string; canonical: string; image: string | null };
}

/** An offer on the website; each has its own page (url). `key` is "main" for the owner's banner or "c<id>" for a campaign. */
export interface SiteOffer {
    key?: string;
    title: string;
    detail: string | null;
    ends_on: string | null;
    ends_on_date?: string | null;
    url?: string;
    image_url?: string | null;
}

export const SITE_TEMPLATES = ['rasoi', 'dukaan', 'circuit', 'care', 'glow', 'counsel', 'build', 'vidya', 'stay', 'garage', 'fit', 'kirana', 'krishi', 'forge'] as const;
export type SiteTemplateKey = (typeof SITE_TEMPLATES)[number];

/** Main colours of each design: [dark, accent, light]. Used by the design picker and the offer pages. */
export const TEMPLATE_COLOURS: Record<string, [string, string, string]> = {
    rasoi: ['#7c2d12', '#f59e0b', '#fff7ed'],
    dukaan: ['#1e1b4b', '#e11d48', '#fdf2f8'],
    circuit: ['#0b1220', '#22d3ee', '#e2e8f0'],
    care: ['#0f4c5c', '#5eead4', '#f0fdfa'],
    glow: ['#4a1d3a', '#f9a8d4', '#fdf4f7'],
    counsel: ['#1f2937', '#b08d57', '#f8f5ef'],
    build: ['#1c1917', '#f97316', '#f5f5f4'],
    vidya: ['#1e3a8a', '#facc15', '#eff6ff'],
    stay: ['#3f2d20', '#d6a461', '#faf6f0'],
    garage: ['#111827', '#ef4444', '#f3f4f6'],
    fit: ['#0a0a0a', '#a3e635', '#f4f4f5'],
    kirana: ['#14532d', '#f59e0b', '#f7fee7'],
    krishi: ['#365314', '#84cc16', '#fefce8'],
    forge: ['#1f2937', '#64748b', '#f1f5f9'],
};

/** Google Fonts per template (from the design canvas), always with a Devanagari fallback. */
export const TEMPLATE_FONTS: Record<SiteTemplateKey, string> = {
    rasoi: 'Bricolage+Grotesque:opsz,wght@12..96,500..800&family=Inter:wght@400;500;600',
    dukaan: 'Archivo:wdth,wght@62..125,400..800',
    circuit: 'Space+Grotesk:wght@500;600;700&family=Inter:wght@400;500;600',
    care: 'Plus+Jakarta+Sans:wght@400;500;600;700;800',
    glow: 'Playfair+Display:ital,wght@0,500;0,600;0,700;1,500&family=DM+Sans:wght@400;500;600',
    counsel: 'IBM+Plex+Serif:ital,wght@0,500;0,600;1,500&family=IBM+Plex+Sans:wght@400;500;600',
    build: 'Barlow+Condensed:wght@600;700;800&family=Barlow:wght@400;500;600',
    vidya: 'Lexend:wght@400;500;600;700',
    stay: 'Marcellus&family=Karla:wght@400;500;600;700',
    garage: 'Saira+Condensed:wght@600;700;800&family=Saira:wght@400;500;600',
    fit: 'Anton&family=Inter:wght@400;500;600;700',
    kirana: 'Figtree:wght@400;500;600;700;800',
    krishi: 'Hind:wght@400;500;600;700&family=Martel:wght@700;800',
    forge: 'Inter+Tight:wght@400;500;600;700;800&family=IBM+Plex+Mono:wght@500',
};

export function templateFontHref(template: SiteTemplateKey): string {
    return `https://fonts.googleapis.com/css2?family=${TEMPLATE_FONTS[template]}&family=Noto+Sans+Devanagari:wght@400;500;600;700&display=swap`;
}

/** Fixed words on every template, in the site's language. Templates add their own with useSiteCopy(site, extra). */
const COMMON: Record<string, Record<SiteLang, string>> = {
    call: { en: 'Call', hi: 'कॉल करें', mr: 'कॉल करा' },
    callNumber: { en: 'Call {phone}', hi: 'कॉल करें {phone}', mr: 'कॉल करा {phone}' },
    whatsapp: { en: 'WhatsApp', hi: 'WhatsApp', mr: 'WhatsApp' },
    chatWhatsapp: { en: 'Chat on WhatsApp', hi: 'WhatsApp पर बात करें', mr: 'WhatsApp वर बोला' },
    directions: { en: 'Get directions', hi: 'रास्ता देखें', mr: 'रस्ता पाहा' },
    visit: { en: 'Visit us', hi: 'हमसे मिलें', mr: 'आम्हाला भेट द्या' },
    hours: { en: 'Opening hours', hi: 'खुलने का समय', mr: 'उघडण्याची वेळ' },
    landmark: { en: 'Landmark', hi: 'पहचान', mr: 'खूण' },
    reviews: { en: 'Reviews', hi: 'रिव्यू', mr: 'रिव्ह्यू' },
    reviewsOn: { en: '{value} on {source} · {count} reviews', hi: '{source} पर {value} · {count} रिव्यू', mr: '{source} वर {value} · {count} रिव्ह्यू' },
    faqs: { en: 'Questions people ask', hi: 'अक्सर पूछे जाने वाले सवाल', mr: 'नेहमी विचारले जाणारे प्रश्न' },
    gallery: { en: 'Photos', hi: 'फ़ोटो', mr: 'फोटो' },
    whyUs: { en: 'Why people choose us', hi: 'लोग हमें क्यों चुनते हैं', mr: 'लोक आम्हाला का निवडतात' },
    services: { en: 'Services', hi: 'सेवाएँ', mr: 'सेवा' },
    products: { en: 'Products', hi: 'प्रोडक्ट', mr: 'उत्पादने' },
    howItWorks: { en: 'How it works', hi: 'कैसे काम करता है', mr: 'कसं काम करतं' },
    since: { en: 'Since {year}', hi: '{year} से', mr: '{year} पासून' },
    years: { en: '{n} years', hi: '{n} साल', mr: '{n} वर्षे' },
    offer: { en: 'Offer', hi: 'ऑफ़र', mr: 'ऑफर' },
    offerTill: { en: 'Till {date}', hi: '{date} तक', mr: '{date} पर्यंत' },
    enquireTitle: { en: 'Ask us anything', hi: 'हमसे पूछें', mr: 'आम्हाला विचारा' },
    enquireText: { en: 'Leave your number and we will call or WhatsApp you back.', hi: 'अपना नंबर दें, हम कॉल या WhatsApp करेंगे।', mr: 'तुमचा नंबर द्या, आम्ही कॉल किंवा WhatsApp करू.' },
    name: { en: 'Your name', hi: 'आपका नाम', mr: 'तुमचं नाव' },
    phone: { en: 'Mobile number', hi: 'मोबाइल नंबर', mr: 'मोबाईल नंबर' },
    message: { en: 'What do you need? (optional)', hi: 'आपको क्या चाहिए? (वैकल्पिक)', mr: 'तुम्हाला काय हवं आहे? (ऐच्छिक)' },
    birthday: { en: 'Birthday, for a gift (optional)', hi: 'जन्मदिन, तोहफ़े के लिए (वैकल्पिक)', mr: 'वाढदिवस, भेटीसाठी (ऐच्छिक)' },
    send: { en: 'Send', hi: 'भेजें', mr: 'पाठवा' },
    sending: { en: 'Sending…', hi: 'भेज रहे हैं…', mr: 'पाठवत आहोत…' },
    thanks: { en: 'Thank you! We will contact you soon.', hi: 'धन्यवाद! हम जल्द संपर्क करेंगे।', mr: 'धन्यवाद! आम्ही लवकरच संपर्क करू.' },
    tryAgain: { en: 'That did not go through. Please try again.', hi: 'नहीं भेजा जा सका। फिर कोशिश करें।', mr: 'पाठवता आलं नाही. पुन्हा प्रयत्न करा.' },
    rateUs: { en: 'Rate your visit', hi: 'अपना अनुभव बताएँ', mr: 'तुमचा अनुभव सांगा' },
    openMenu: { en: 'Open menu', hi: 'मेनू खोलें', mr: 'मेनू उघडा' },
    madeWith: { en: 'Website by Dikho', hi: 'वेबसाइट: Dikho', mr: 'वेबसाइट: Dikho' },
    allRights: { en: '© {year} {name}', hi: '© {year} {name}', mr: '© {year} {name}' },
    closed: { en: 'Closed', hi: 'बंद', mr: 'बंद' },
};

export type SiteCopy = (key: string, params?: Record<string, string | number | null | undefined>, lang?: SiteLang) => string;

type CopySite = { locale: SiteLang; name?: string; address?: { city?: string | null }; type?: { key?: string; group?: string } } | null | undefined;

/**
 * Words for the site's language. `extra` holds a template's own words in the same shape as COMMON; `aliases` maps a
 * template's word keys to the business-type words in site-words.ts (templates are style only: a gym design on a
 * restaurant says "Order on WhatsApp", not "Book a free trial"). `{name}` and `{city}` are filled in by default.
 * Unknown keys return the key, so a missing word is easy to spot.
 */
export function useSiteCopy(site: CopySite, extra: Record<string, Record<SiteLang, string>> = {}, aliases: Record<string, SiteWordKey> = {}): SiteCopy {
    return (key, params = {}, lang) => {
        const l = (lang ?? site?.locale ?? 'en') as SiteLang;
        const alias = aliases[key];
        const typed = alias ? siteWord(alias, l, site?.type?.group, site?.type?.key) : undefined;
        const entry = extra[key] ?? COMMON[key];
        let text = typed ?? (entry ? (entry[l] ?? entry.en) : key);
        const all: Record<string, string | number | null | undefined> = { name: site?.name, city: site?.address?.city, ...params };
        for (const [k, v] of Object.entries(all)) text = text.replaceAll(`{${k}}`, v == null ? '' : String(v));
        return text;
    };
}

/** The new address when the API answered that this website moved (an old address of the business). */
export function movedSlug(error: unknown): string | null {
    const data = (error as { data?: { code?: string; slug?: string } } | null)?.data;
    return data?.code === 'moved' && typeof data.slug === 'string' && /^[a-z0-9-]{1,120}$/.test(data.slug) ? data.slug : null;
}

/** Counts a call / WhatsApp / directions tap without slowing the visitor down. */
export function trackTap(slug: string, kind: 'call' | 'whatsapp' | 'directions') {
    if (!import.meta.client) return;
    try {
        const body = JSON.stringify({ kind });
        const url = `/api/public/sites/${encodeURIComponent(slug)}/tap`;
        if (navigator.sendBeacon) navigator.sendBeacon(url, new Blob([body], { type: 'application/json' }));
        else fetch(url, { method: 'POST', body, headers: { 'Content-Type': 'application/json' }, keepalive: true });
    } catch {
        /* counting must never break the page */
    }
}

/** "98765 43210" for display. */
export function prettyPhone(phone: string | null | undefined): string {
    const d = String(phone ?? '').replace(/\D/g, '').slice(-10);
    return d.length === 10 ? `${d.slice(0, 5)} ${d.slice(5)}` : String(phone ?? '');
}

/** Stars for a rating: five booleans, true = filled. */
export const stars = (rating: number) => [1, 2, 3, 4, 5].map((i) => i <= Math.round(rating));

/** schema.org JSON-LD for the business and its FAQs. */
export function siteJsonLd(site: PublicSite): Record<string, any>[] {
    const business: Record<string, any> = {
        '@context': 'https://schema.org',
        '@type': site.type.schema || 'LocalBusiness',
        name: site.name,
        url: site.seo.canonical,
        description: site.seo.description,
        image: site.cover_url || site.logo_url || undefined,
        logo: site.logo_url || undefined,
        telephone: site.contact.phone ? '+91' + String(site.contact.phone).replace(/\D/g, '').slice(-10) : undefined,
        address: site.address.line
            ? {
                  '@type': 'PostalAddress',
                  streetAddress: site.address.line,
                  addressLocality: site.address.city || undefined,
                  postalCode: site.address.pincode || undefined,
                  addressCountry: 'IN',
              }
            : undefined,
        geo: site.address.lat && site.address.lng ? { '@type': 'GeoCoordinates', latitude: site.address.lat, longitude: site.address.lng } : undefined,
        aggregateRating: site.rating ? { '@type': 'AggregateRating', ratingValue: site.rating.value, reviewCount: site.rating.count } : undefined,
        review: site.reviews.length
            ? site.reviews.slice(0, 5).map((r) => ({ '@type': 'Review', author: { '@type': 'Person', name: r.name }, reviewRating: { '@type': 'Rating', ratingValue: r.rating }, reviewBody: r.text }))
            : undefined,
        sameAs: Object.values(site.socials).filter(Boolean),
        foundingDate: site.since_year ? String(site.since_year) : undefined,
    };
    const out: Record<string, any>[] = [JSON.parse(JSON.stringify(business))];
    if (site.faqs.length) {
        out.push({
            '@context': 'https://schema.org',
            '@type': 'FAQPage',
            mainEntity: site.faqs.map((f) => ({ '@type': 'Question', name: f.q, acceptedAnswer: { '@type': 'Answer', text: f.a } })),
        });
    }
    return out;
}
