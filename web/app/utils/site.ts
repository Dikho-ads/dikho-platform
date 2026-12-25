// The public business website: the data every template receives (GET public/sites/{slug}, see
// docs/work/real-platform-build/API.md "Public website") and the helpers templates share. Templates live in
// components/site/templates/<Name>.vue, one per design in the "Business Presence Websites" canvas. Templates are style
// only: words that depend on the kind of business come from site-words.ts.
import type { Certificate } from './certificates';
import { sectionHidden, type SiteCustom } from './site-sections';
import { siteFaqs } from './site-faqs';
import { siteWord, type SiteWordKey } from './site-words';

export type SiteLang = 'en' | 'hi' | 'mr';

export interface PublicSite {
    slug: string;
    name: string;
    name_local: string | null;
    locale: SiteLang;
    languages: SiteLang[];
    /** design key: a base layout ('care') or a business type's design ('dental') */
    template: string;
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
    products: { id: number; name: string; description: string | null; price: string | null; mrp: string | null; offer: string | null; image_url: string | null; category: string | null; label?: ProductLabel | null }[];
    gallery: { url: string; caption: string | null }[];
    reviews: { name: string; rating: number; text: string; when: string; source: string }[];
    faqs: { q: string; a: string }[];
    /** what the owner changed about the design (Website module) */
    custom?: SiteCustom | null;
    /** also answer timings and address from the business's details (default yes) */
    faq_basics?: boolean;
    /** the enquiry form (default yes) */
    show_enquiry?: boolean;
    brands: string[];
    offer: SiteOffer | null;
    offers: SiteOffer[];
    socials: { instagram: string | null; facebook: string | null; youtube: string | null; website: string | null };
    google_review_url: string | null;
    feedback_url: string | null;
    enquiry_prompt: string | null;
    consent_text: string;
    legal: SiteLegalDetails;
    /** a clinic's rate list, in three languages */
    rates: { en: string; hi: string; mr: string; price: string }[];
    rates_updated_on: string | null;
    /** doctors or advocates */
    people: { name: string; qualification: string; registration: string; timing: string }[];
    seo: { title: string; description: string; canonical: string; image: string | null; opening_hours?: { days: string[]; opens: string; closes: string }[] };
}

/** What a packed product's label says. */
export type ProductLabel = Partial<Record<'net_quantity' | 'unit_price' | 'maker' | 'origin' | 'best_before', string>>;

/** Details the law asks for, only those that fit the type of business (App\Services\SiteRules). */
export interface SiteLegalDetails {
    fssai: string | null;
    fssai_logo?: string | null;
    rera: { name: string; number: string; url: string | null }[];
    rera_site: string | null;
    finance: { sebi?: string; irdai?: string; amfi?: string } | null;
    grievance: { name?: string; phone?: string; email?: string } | null;
    company: { name?: string; cin?: string; office?: string; email?: string; phone?: string } | null;
    certificates: Certificate[];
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
    ratingBy: { en: '{count} reviews on {source}', hi: '{source} पर {count} रिव्यू', mr: '{source} वर {count} रिव्ह्यू' },
    aboutTitle: { en: 'About {name}', hi: '{name} के बारे में', mr: '{name} बद्दल' },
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
    sections: { en: 'Sections', hi: 'सेक्शन', mr: 'विभाग' },
    explore: { en: 'On this website', hi: 'इस वेबसाइट पर', mr: 'या वेबसाइटवर' },
    aboutNav: { en: 'About', hi: 'हमारे बारे में', mr: 'आमच्याबद्दल' },
    faqNav: { en: 'Questions', hi: 'सवाल-जवाब', mr: 'प्रश्न-उत्तरे' },
    ratesNav: { en: 'Charges', hi: 'शुल्क', mr: 'शुल्क' },
    doctorsNav: { en: 'Doctors', hi: 'डॉक्टर', mr: 'डॉक्टर' },
    advocatesNav: { en: 'Advocates', hi: 'वकील', mr: 'वकील' },
    website: { en: 'Website', hi: 'वेबसाइट', mr: 'वेबसाइट' },
    sinceShort: { en: 'Since {year}', hi: '{year} से', mr: '{year} पासून' },
    writeReview: { en: 'Write a review on Google', hi: 'Google पर रिव्यू लिखें', mr: 'Google वर रिव्ह्यू लिहा' },
    mapOf: { en: 'Map: {name}, {place}', hi: 'नक्शा: {name}, {place}', mr: 'नकाशा: {name}, {place}' },
    faqMore: { en: 'Did not find your answer? Ask us directly.', hi: 'जवाब नहीं मिला? सीधे हमसे पूछें।', mr: 'उत्तर मिळालं नाही? थेट आम्हाला विचारा.' },
    faqHoursQ: { en: 'What are your timings?', hi: 'आपका समय क्या है?', mr: 'तुमची वेळ काय आहे?' },
    faqWhereQ: { en: 'Where is {name}?', hi: '{name} कहाँ है?', mr: '{name} कुठे आहे?' },
    samplePhotos: { en: 'Photos are for illustration.', hi: 'तस्वीरें सिर्फ़ उदाहरण के लिए हैं।', mr: 'फोटो फक्त उदाहरणासाठी आहेत.' },
    allTaxes: { en: 'Incl. of all taxes', hi: 'सभी टैक्स सहित', mr: 'सर्व करांसह' },
    net_quantity: { en: 'Net quantity:', hi: 'शुद्ध मात्रा:', mr: 'निव्वळ प्रमाण:' },
    unit_price: { en: 'Unit price:', hi: 'यूनिट कीमत:', mr: 'एकक किंमत:' },
    maker: { en: 'Made or imported by:', hi: 'निर्माता या आयातक:', mr: 'उत्पादक किंवा आयातदार:' },
    origin: { en: 'Country of origin:', hi: 'किस देश में बना:', mr: 'मूळ देश:' },
    best_before: { en: 'Best before:', hi: 'इस तारीख तक उपयोग करें:', mr: 'या तारखेपूर्वी वापरा:' },
    ratesTitle: { en: 'Our charges', hi: 'हमारे शुल्क', mr: 'आमचे शुल्क' },
    ratesNote: { en: 'You can ask for an itemised bill.', hi: 'आप हर मद का अलग बिल माँग सकते हैं।', mr: 'तुम्ही प्रत्येक बाबीचं वेगळं बिल मागू शकता.' },
    ratesUpdated: { en: 'Updated on {date}', hi: '{date} को अपडेट किया', mr: '{date} रोजी अपडेट केलं' },
    charge: { en: 'Charge', hi: 'शुल्क', mr: 'शुल्क' },
    doctorsTitle: { en: 'Doctors', hi: 'डॉक्टर', mr: 'डॉक्टर' },
    advocatesTitle: { en: 'Advocates', hi: 'वकील', mr: 'वकील' },
    regNo: { en: 'Reg. no.', hi: 'पंजीकरण क्र.', mr: 'नोंदणी क्र.' },
    fssaiLic: { en: 'FSSAI licence no.', hi: 'FSSAI लाइसेंस नं.', mr: 'FSSAI परवाना क्र.' },
    fssaiReg: { en: 'FSSAI registration no.', hi: 'FSSAI पंजीकरण नं.', mr: 'FSSAI नोंदणी क्र.' },
    reraNo: { en: 'RERA registration no.', hi: 'RERA पंजीकरण नं.', mr: 'RERA नोंदणी क्र.' },
    reraTitle: { en: 'RERA registration', hi: 'RERA पंजीकरण', mr: 'RERA नोंदणी' },
    reraNote: { en: 'Check the details on the authority’s website:', hi: 'जानकारी प्राधिकरण की वेबसाइट पर जाँचें:', mr: 'माहिती प्राधिकरणाच्या वेबसाइटवर तपासा:' },
    reraSee: { en: 'See the registration', hi: 'पंजीकरण देखें', mr: 'नोंदणी पाहा' },
    reraQr: { en: 'QR code of the RERA page of {name}', hi: '{name} के RERA पेज का QR कोड', mr: '{name} च्या RERA पानाचा QR कोड' },
    sebiNo: { en: 'SEBI registration no.', hi: 'SEBI पंजीकरण नं.', mr: 'SEBI नोंदणी क्र.' },
    irdaiNo: { en: 'IRDAI registration no.', hi: 'IRDAI पंजीकरण नं.', mr: 'IRDAI नोंदणी क्र.' },
    amfiNo: { en: 'AMFI registration no. (ARN)', hi: 'AMFI पंजीकरण नं. (ARN)', mr: 'AMFI नोंदणी क्र. (ARN)' },
    company: { en: 'Company', hi: 'कंपनी', mr: 'कंपनी' },
    certsTitle: { en: 'Registrations and certificates', hi: 'पंजीकरण और प्रमाणपत्र', mr: 'नोंदणी आणि प्रमाणपत्रे' },
    office: { en: 'Registered office', hi: 'पंजीकृत कार्यालय', mr: 'नोंदणीकृत कार्यालय' },
    companyContact: { en: 'Company contact', hi: 'कंपनी संपर्क', mr: 'कंपनी संपर्क' },
    grievance: { en: 'For complaints', hi: 'शिकायत के लिए', mr: 'तक्रारीसाठी' },
    barNote: {
        en: 'The rules of the Bar Council of India do not allow advocates to advertise or ask for work. This website gives information only, to people who look for it themselves. It is not legal advice and does not make you a client.',
        hi: 'बार काउंसिल ऑफ़ इंडिया के नियम वकीलों को विज्ञापन देने या काम माँगने की अनुमति नहीं देते। यह वेबसाइट सिर्फ़ जानकारी के लिए है, उनके लिए जो खुद इसे देखते हैं। यह कानूनी सलाह नहीं है।',
        mr: 'बार कौन्सिल ऑफ इंडियाच्या नियमांनुसार वकिलांना जाहिरात करता येत नाही किंवा काम मागता येत नाही. ही वेबसाइट फक्त माहितीसाठी आहे, जे स्वतःहून ती पाहतात त्यांच्यासाठी. हा कायदेशीर सल्ला नाही.',
    },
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

/** What the business offers (services and products), for search engines. Prices only when shown on the site. */
function offerCatalog(site: PublicSite): Record<string, any> | undefined {
    // one plain amount ("₹1,499"); ranges and "from …" stay out
    const rupees = (price: string | null) => {
        const amounts = price?.match(/\d[\d,]*(?:\.\d+)?/g) ?? [];
        const n = amounts.length === 1 && !/from|से|पासून|onwards|\+/i.test(price!) ? Number(amounts[0]!.replace(/,/g, '')) : NaN;
        return Number.isFinite(n) && n > 0 ? n : undefined;
    };
    const items = [
        ...site.services.slice(0, 20).map((x) => ({
            '@type': 'Offer',
            itemOffered: { '@type': 'Service', name: x.name, description: x.detail || undefined },
            price: rupees(x.price),
            priceCurrency: rupees(x.price) ? 'INR' : undefined,
        })),
        ...site.products.slice(0, 30).map((x) => ({
            '@type': 'Offer',
            itemOffered: { '@type': 'Product', name: x.name, description: x.description || undefined, image: x.image_url || undefined },
            price: rupees(x.price),
            priceCurrency: rupees(x.price) ? 'INR' : undefined,
        })),
    ];
    return items.length ? { '@type': 'OfferCatalog', name: site.type.label, itemListElement: items } : undefined;
}

/** schema.org JSON-LD for the business and its FAQs (the ones on the page, ready answers included). */
export function siteJsonLd(site: PublicSite): Record<string, any>[] {
    const faqs = sectionHidden(site, 'faq') ? [] : siteFaqs(site, useSiteCopy(site));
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
        '@id': `${site.seo.canonical}#business`,
        openingHoursSpecification: site.seo.opening_hours?.length
            ? site.seo.opening_hours.map((h) => ({ '@type': 'OpeningHoursSpecification', dayOfWeek: h.days, opens: h.opens, closes: h.closes }))
            : undefined,
        areaServed: site.address.city ? { '@type': 'City', name: site.address.city } : undefined,
        knowsLanguage: site.languages.map((l) => `${l}-IN`),
        currenciesAccepted: 'INR',
        hasMap: site.address.maps_url || undefined,
        hasOfferCatalog: offerCatalog(site),
    };
    const out: Record<string, any>[] = [JSON.parse(JSON.stringify(business))];
    if (faqs.length) {
        out.push({
            '@context': 'https://schema.org',
            '@type': 'FAQPage',
            mainEntity: faqs.map((f) => ({ '@type': 'Question', name: f.q, acceptedAnswer: { '@type': 'Answer', text: f.a } })),
        });
    }
    return out;
}
