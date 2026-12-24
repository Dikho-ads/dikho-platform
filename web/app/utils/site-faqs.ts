import type { PublicSite, SiteCopy } from './site';

/** What each ready answer is about, so it is left out when the owner has already answered it. */
const ABOUT = {
    hours: /timing|open|close|hour|समय|कितने बजे|वेळ|उघड/i,
    address: /where|address|locat|reach|parking|कहाँ|कहां|पता|कुठे|पत्ता/i,
    contact: /contact|phone number|whatsapp number|संपर्क|नंबर/i,
};

/** The owner's questions, then the ones every visitor asks, answered from the business's own details. */
export function siteFaqs(site: PublicSite, t: SiteCopy): { q: string; a: string }[] {
    const own = site.faqs.filter((f) => f.a.trim());
    if (site.faq_basics === false) return own;
    const missing = (about: RegExp) => !own.some((f) => about.test(f.q));
    const out = [...own];
    if (site.hours.length && missing(ABOUT.hours)) out.push({ q: t('faqHoursQ'), a: site.hours.map((h) => `${h.days}: ${h.time}`).join('\n') });
    if (site.address.line && missing(ABOUT.address)) out.push({ q: t('faqWhereQ', { name: site.name }), a: site.address.landmark ? `${site.address.line}\n${t('landmark')}: ${site.address.landmark}` : site.address.line });
    return out;
}
