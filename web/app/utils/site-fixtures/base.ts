// Sample data for previewing website templates at /preview/<template> (local only). Each template has
// its own fixture file that overrides these defaults with content typical for its kind of business.
import type { PublicSite } from '~/utils/site';

export function baseFixture(over: Partial<PublicSite>): PublicSite {
    return {
        slug: 'sample',
        name: 'Sample Business',
        name_local: null,
        locale: 'en',
        languages: ['en', 'mr'],
        template: 'counsel',
        type: { key: 'other', label: 'Local business', group: 'services', group_label: 'Professional services', schema: 'LocalBusiness' },
        tagline: null,
        about: null,
        since_year: 2011,
        years: 15,
        logo_url: null,
        cover_url: null,
        contact: { phone: '9876543210', whatsapp: '9876543210', tel_link: 'tel:+919876543210', whatsapp_link: 'https://wa.me/919876543210' },
        address: {
            line: 'Shop 4, Thatte Nagar Corner, College Road, Nashik 422005',
            area: 'College Road',
            city: 'Nashik',
            pincode: '422005',
            landmark: 'Opposite BYK College gate',
            lat: 20.0059,
            lng: 73.7652,
            maps_url: 'https://maps.google.com/?q=20.0059,73.7652',
            directions_url: 'https://www.google.com/maps/dir/?api=1&destination=20.0059,73.7652',
        },
        hours: [
            { days: 'Mon – Sat', time: '10:00 AM – 9:30 PM' },
            { days: 'Sunday', time: '11:00 AM – 7:00 PM' },
        ],
        open_now: { open: true, label: 'Open till 9:30 PM' },
        rating: { value: 4.5, count: 938, source: 'Google' },
        highlights: [],
        services: [],
        steps: [],
        products: [],
        gallery: [],
        reviews: [],
        faqs: [],
        brands: [],
        offer: null,
        offers: [],
        socials: { instagram: 'https://instagram.com/sample', facebook: null, youtube: null, website: null },
        google_review_url: null,
        feedback_url: '/business/sample/feedback',
        enquiry_prompt: null,
        consent_text: 'Yes, send me offers and updates on WhatsApp. I can stop anytime.',
        legal: { fssai: null, rera: [], rera_site: null, finance: null, grievance: null, company: null, certificates: [] },
        rates: [],
        rates_updated_on: null,
        people: [],
        seo: { title: 'Sample', description: 'Sample', canonical: 'http://localhost:3000/business/sample', image: null },
        ...over,
    };
}

/** Same site with the optional sections emptied, to check that empty sections disappear. */
export function sparse(site: PublicSite): PublicSite {
    return { ...site, reviews: [], faqs: [], gallery: [], highlights: [], steps: [], brands: [], offer: null, offers: [], rating: null, products: site.products.slice(0, 2).map((p) => ({ ...p, image_url: null })), about: null, logo_url: null, cover_url: null, address: { ...site.address, lat: null, lng: null } };
}
