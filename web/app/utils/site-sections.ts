// The sections of a business website: which ones each layout shows, in what order and how, and what the owner changed about
// them in the Website module (App\Services\SiteCustom). Anything the owner left alone follows the layout.
import type { PublicSite, SiteTemplateKey } from './site';
import type { SitePhotoView } from './site-photos';

export const SECTION_KEYS = ['about', 'products', 'services', 'trade', 'why', 'photos', 'steps', 'reviews', 'faq', 'ask', 'visit'] as const;
export type SectionKey = (typeof SECTION_KEYS)[number];
export type SectionTone = 'plain' | 'soft' | 'night';

/** Colours, fonts and corners of the owner's choice. */
export interface SiteStyle {
    accent?: string | null;
    dark?: string | null;
    fonts?: string | null;
    corners?: 'square' | 'soft' | 'round' | null;
    mode?: 'light' | 'dark' | null;
}
export interface SectionChange {
    /** a section every layout has, or `own_…`: one the owner wrote */
    key: string;
    on?: boolean;
    title?: string;
    /** the line under the title; the words of an own section */
    text?: string;
    look?: string;
    tone?: SectionTone;
    /** false: no photo here */
    photo?: string | false;
    button?: string;
    link?: string;
}
export interface SiteCustom extends SiteStyle {
    hero?: { title?: string; text?: string; second?: 'products' | 'services' | 'call' | 'visit' | 'none'; facts?: boolean; line?: boolean };
    button?: { text?: string; short?: string; to?: 'whatsapp' | 'call' | 'form' };
    sections?: SectionChange[];
}

interface Row {
    key: SectionKey;
    look?: string;
    tone?: 'soft' | 'night';
    /** which of the page's photos stands in it */
    photo?: number;
    cols?: 3 | 4;
    ratio?: string;
}
const r = (key: SectionKey, look?: string | null, tone?: 'soft' | 'night' | null, photo?: number | null, more: Partial<Row> = {}): Row => ({ key, look: look ?? undefined, tone: tone ?? undefined, photo: photo ?? undefined, ...more });

/** Sections of each layout, in its own order. */
export const LAYOUT_SECTIONS: Record<SiteTemplateKey, Row[]> = {
    rasoi: [r('about', 'split', null, 1), r('products', 'menu', 'soft'), r('services', 'rows', null, 2), r('trade'), r('photos'), r('reviews', 'quote', 'night'), r('why'), r('steps'), r('faq', null, 'soft'), r('ask', null, null, 3), r('visit', 'side')],
    dukaan: [r('products', 'grid', null, null, { ratio: '4 / 5' }), r('about', 'statement', 'soft'), r('services', 'cards'), r('trade'), r('why', null, null, 1), r('photos'), r('reviews', 'cards', 'soft'), r('steps'), r('faq'), r('ask', null, 'soft'), r('visit', 'side')],
    circuit: [r('products', 'grid', 'soft'), r('services', 'index'), r('trade'), r('about', 'split', 'soft', 1), r('why'), r('photos'), r('steps', null, 'soft'), r('reviews', 'cards'), r('faq', null, 'soft'), r('ask', null, null, 2), r('visit', 'over')],
    care: [r('services', 'cards'), r('trade', null, 'soft'), r('products', 'grid'), r('about', 'split', null, 1), r('why', null, 'soft'), r('photos'), r('steps'), r('reviews', 'cards'), r('faq'), r('ask', null, 'soft'), r('visit', 'over')],
    glow: [r('about', 'statement'), r('products', 'grid', null, null, { ratio: '4 / 5' }), r('services', 'prices', 'soft', 1), r('trade'), r('photos'), r('why', null, null, 2), r('reviews', 'quote', 'night'), r('steps'), r('faq'), r('ask', null, 'soft'), r('visit', 'over')],
    counsel: [r('services', 'index'), r('trade', null, 'soft'), r('products', 'grid', null, null, { cols: 3, ratio: '4 / 3' }), r('about', 'split', 'soft', 1), r('steps'), r('why', null, 'night'), r('photos'), r('reviews', 'cards'), r('faq', null, 'soft'), r('ask'), r('visit', 'side')],
    build: [r('about', 'split', null, 1), r('products', 'grid', null, null, { cols: 3, ratio: '4 / 3' }), r('services', 'cards', 'soft'), r('trade'), r('why', null, 'night'), r('photos'), r('steps'), r('reviews', 'cards'), r('faq', null, 'soft'), r('ask', null, null, 2), r('visit', 'side')],
    vidya: [r('services', 'index', 'soft'), r('trade'), r('products', 'grid', null, null, { cols: 3, ratio: '4 / 3' }), r('about', 'split', null, 2), r('why', null, 'night'), r('steps'), r('photos'), r('reviews', 'cards', 'soft'), r('faq'), r('ask', null, null, 3), r('visit', 'over')],
    stay: [r('about', 'statement'), r('products', 'grid', null, null, { cols: 3, ratio: '4 / 3' }), r('services', 'rows', 'soft', 1), r('trade'), r('photos'), r('why', null, null, 2), r('reviews', 'quote', 'soft'), r('steps'), r('faq'), r('ask', null, null, 3), r('visit', 'over')],
    garage: [r('services', 'prices', null, 1), r('trade'), r('products', 'grid', 'soft'), r('steps', null, 'night'), r('about', 'split', null, 2), r('why', null, 'soft'), r('photos'), r('reviews', 'cards'), r('faq', null, 'soft'), r('ask', null, null, 3), r('visit', 'over')],
    fit: [r('about', 'split', null, 1), r('services', 'cards', 'soft'), r('trade'), r('products', 'grid'), r('why', null, null, 2), r('photos'), r('steps', null, 'soft'), r('reviews', 'quote'), r('faq', null, 'soft'), r('ask', null, null, 3), r('visit', 'side')],
    kirana: [r('products', 'grid'), r('services', 'rows', 'soft', 1), r('trade'), r('steps'), r('about', 'split', 'soft', 2), r('why'), r('photos'), r('reviews', 'cards', 'soft'), r('faq'), r('ask', null, 'soft'), r('visit', 'over')],
    krishi: [r('products', 'grid'), r('about', 'split', 'soft', 1), r('services', 'cards'), r('trade', null, 'soft'), r('why', null, 'night'), r('photos'), r('steps'), r('reviews', 'cards', 'soft'), r('faq'), r('ask', null, null, 2), r('visit', 'over')],
    forge: [r('products', 'grid', null, null, { ratio: '4 / 3' }), r('services', 'cards', 'soft'), r('trade'), r('about', 'split', null, 1), r('steps', null, 'night'), r('why'), r('photos'), r('reviews', 'cards', 'soft'), r('faq'), r('ask', null, null, 2), r('visit', 'side')],
};

/** Layouts an owner can pick for a section. */
export const SECTION_LOOKS: Record<string, readonly string[]> = {
    about: ['split', 'statement'],
    products: ['grid', 'menu'],
    services: ['rows', 'cards', 'index', 'prices'],
    reviews: ['cards', 'quote'],
    visit: ['over', 'side'],
    own: ['split', 'flip', 'center'],
};
/** Sections that can stand beside or on a photo. */
export const SECTION_PHOTOS: readonly string[] = ['about', 'services', 'why', 'ask', 'own'];
/** Which words a section's title and line replace (site.ts, site-words.ts). */
export const SECTION_WORDS: Record<SectionKey, { title?: string; text?: string }> = {
    about: { title: 'aboutTitle' },
    products: { title: 'productsTitle', text: 'productsNote' },
    services: { title: 'servicesTitle', text: 'servicesNote' },
    trade: {},
    why: { title: 'whyTitle' },
    photos: { title: 'photosTitle' },
    steps: { title: 'stepsTitle' },
    reviews: { title: 'reviewsTitle' },
    faq: { title: 'faqTitle', text: 'faqMore' },
    ask: { title: 'enquireBand', text: 'enquireText' },
    visit: { title: 'visitTitle' },
};
export const isOwn = (key: string) => key.startsWith('own_');

export interface SectionView {
    key: string;
    /** passed on to the section's component */
    props: { look?: string; tone?: 'soft' | 'night'; photo?: number | SitePhotoView; cols?: 3 | 4; ratio?: string };
    own?: SectionChange;
    change?: SectionChange;
}

const ownPhoto = (url: string, alt = ''): SitePhotoView => ({ src: url, srcset: undefined, alt, own: true });

/** A layout's sections with the owner's changes: their order, without the hidden ones, own sections between them. */
export function siteSections(base: SiteTemplateKey, custom: SiteCustom | null | undefined, all = false): SectionView[] {
    const rows = LAYOUT_SECTIONS[base];
    const changes = custom?.sections ?? [];
    const known = changes.filter((c) => isOwn(c.key) || rows.some((x) => x.key === c.key));
    const order: string[] = known.length ? known.map((c) => c.key) : rows.map((x) => x.key);
    // a section the saved list does not know yet goes after the one it follows in the layout
    rows.forEach((x, i) => {
        if (order.includes(x.key)) return;
        const before = rows[i - 1];
        order.splice(before ? order.indexOf(before.key) + 1 : 0, 0, x.key);
    });

    return order.flatMap((key): SectionView[] => {
        const change = known.find((c) => c.key === key);
        if (change?.on === false && !all) return [];
        const tone = change?.tone === 'plain' ? undefined : change?.tone;
        if (isOwn(key)) return [{ key, own: change, change, props: { look: change?.look ?? 'split', tone } }];
        const row = rows.find((x) => x.key === key)!;
        const { key: _, ...props } = row;
        return [
            {
                key,
                change,
                props: {
                    ...props,
                    look: change?.look ?? row.look,
                    tone: change?.tone ? tone : row.tone,
                    photo: change?.photo === false ? undefined : change?.photo ? ownPhoto(change.photo) : row.photo,
                },
            },
        ];
    });
}

/** Whether the owner took a section off the website. */
export const sectionHidden = (site: Pick<PublicSite, 'custom'>, key: SectionKey) => site.custom?.sections?.some((c) => c.key === key && c.on === false) ?? false;

/** The owner's own words, by word key: section titles and lines, and the main button. */
export function customWords(custom: SiteCustom | null | undefined): Record<string, string> {
    const out: Record<string, string> = {};
    for (const c of custom?.sections ?? []) {
        const words = SECTION_WORDS[c.key as SectionKey];
        if (words?.title && c.title) out[words.title] = c.title;
        if (words?.text && c.text) out[words.text] = c.text;
    }
    if (custom?.button?.text) out.cta = custom.button.text;
    if (custom?.button?.short) Object.assign(out, { ctaShort: custom.button.short, ctaHead: custom.button.short });
    else if (custom?.button?.text && custom.button.text.length <= 18) Object.assign(out, { ctaShort: custom.button.text, ctaHead: custom.button.text });
    return out;
}

/** Layouts whose header lies over the first photo, so they have no line of address and hours above it. */
export const HEADER_OVER: readonly SiteTemplateKey[] = ['rasoi', 'circuit', 'build', 'stay', 'garage', 'fit'];

/** Words doctors, labs and advocates may not use about themselves (App\Services\SiteRules): the editor points them out. */
export const boasts = (text: string) => /\b(best|no\.? ?1|number one|guarantee[ds]?|100 ?%|top|leading|painless|permanent cure)\b|सर्वश्रेष्ठ|सबसे अच्छ|नंबर ?1|नंबर वन|गारंटी|सर्वोत्तम|सर्वोत्कृष्ट|हमखास|खात्रीशीर/i.test(text);
