// A website design for every business type: a base layout (components/site/templates) with one accent colour, one dark
// colour and two fonts. Everything else (page, lines, soft sections, text) is worked out here and stays near neutral, so
// the photos carry the colour. SiteShell sets the result as custom properties on the page.
// Design keys: a base layout's key ('care') or a business type's key ('dental'); config/business.php `types`
// keys must never equal a base layout's key.
import type { SiteTheme } from './site-themes';
import type { SiteTemplateKey } from './site';
import type { SiteStyle } from './site-sections';

/* ---------- colour ---------- */

function rgb(hex: string): [number, number, number] {
    const n = parseInt(hex.slice(1), 16);
    return [(n >> 16) & 255, (n >> 8) & 255, n & 255];
}
function hex([r, g, b]: [number, number, number]): string {
    return '#' + [r, g, b].map((v) => Math.round(Math.min(255, Math.max(0, v))).toString(16).padStart(2, '0')).join('');
}
/** `a` moved towards `b` by `t` (0..1). */
export function mix(a: string, b: string, t: number): string {
    const [x, y] = [rgb(a), rgb(b)];
    return hex([x[0] + (y[0] - x[0]) * t, x[1] + (y[1] - x[1]) * t, x[2] + (y[2] - x[2]) * t]);
}
function luminance(a: string): number {
    const [r, g, b] = rgb(a).map((v) => {
        const c = v / 255;
        return c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4;
    }) as [number, number, number];
    return 0.2126 * r + 0.7152 * g + 0.0722 * b;
}
/** WCAG contrast ratio. */
export function contrast(a: string, b: string): number {
    const [x, y] = [luminance(a), luminance(b)].sort((p, q) => q - p) as [number, number];
    return (x + 0.05) / (y + 0.05);
}
/** The colour, darkened or lightened (away from `on`) until it reaches the contrast. */
function readable(color: string, on: string, min: number): string {
    const towards = luminance(on) > 0.4 ? '#000000' : '#ffffff';
    let c = color;
    for (let i = 1; i <= 20 && contrast(c, on) < min; i++) c = mix(color, towards, i * 0.05);
    return c;
}

/* ---------- fonts ---------- */

const DEVA = "'Noto Sans Devanagari'";
const SANS = `${DEVA}, system-ui, sans-serif`;
const SERIF = `${DEVA}, Georgia, serif`;

interface Font {
    css: string;
    /** Google Fonts family spec */
    google: string;
}
/** Fonts the designs use. Many have their own Devanagari letters (Mukta, Poppins, Baloo 2, Rozha One, Teko…). */
export const SITE_FONTS = {
    archivo: { css: `Archivo, ${SANS}`, google: 'Archivo:wdth,wght@62..125,400..800' },
    anton: { css: `Anton, ${DEVA}, Impact, sans-serif`, google: 'Anton' },
    baloo: { css: `'Baloo 2', ${SANS}`, google: 'Baloo+2:wght@400;500;600;700;800' },
    barlow: { css: `Barlow, ${SANS}`, google: 'Barlow:wght@400;500;600;700' },
    barlowCond: { css: `'Barlow Condensed', ${DEVA}, 'Arial Narrow', sans-serif`, google: 'Barlow+Condensed:wght@600;700;800' },
    bebas: { css: `'Bebas Neue', ${DEVA}, Impact, sans-serif`, google: 'Bebas+Neue' },
    bricolage: { css: `'Bricolage Grotesque', ${SANS}`, google: 'Bricolage+Grotesque:opsz,wght@12..96,500..800' },
    cormorant: { css: `'Cormorant Garamond', ${SERIF}`, google: 'Cormorant+Garamond:ital,wght@0,500;0,600;0,700;1,500' },
    dmSans: { css: `'DM Sans', ${SANS}`, google: 'DM+Sans:wght@400;500;600;700' },
    dmSerif: { css: `'DM Serif Display', ${SERIF}`, google: 'DM+Serif+Display:ital@0;1' },
    eczar: { css: `Eczar, ${SERIF}`, google: 'Eczar:wght@500;600;700;800' },
    figtree: { css: `Figtree, ${SANS}`, google: 'Figtree:wght@400;500;600;700;800' },
    fraunces: { css: `Fraunces, ${SERIF}`, google: 'Fraunces:opsz,wght@9..144,500..800' },
    hind: { css: `Hind, ${SANS}`, google: 'Hind:wght@400;500;600;700' },
    inter: { css: `Inter, ${SANS}`, google: 'Inter:wght@400;500;600;700' },
    interTight: { css: `'Inter Tight', ${SANS}`, google: 'Inter+Tight:wght@400;500;600;700;800' },
    jakarta: { css: `'Plus Jakarta Sans', ${SANS}`, google: 'Plus+Jakarta+Sans:wght@400;500;600;700;800' },
    jost: { css: `Jost, ${SANS}`, google: 'Jost:wght@400;500;600;700' },
    karla: { css: `Karla, ${SANS}`, google: 'Karla:wght@400;500;600;700' },
    khand: { css: `Khand, ${DEVA}, 'Arial Narrow', sans-serif`, google: 'Khand:wght@500;600;700' },
    laila: { css: `Laila, ${SERIF}`, google: 'Laila:wght@400;500;600;700' },
    lexend: { css: `Lexend, ${SANS}`, google: 'Lexend:wght@400;500;600;700' },
    lora: { css: `Lora, ${SERIF}`, google: 'Lora:ital,wght@0,400;0,500;0,600;0,700;1,500' },
    manrope: { css: `Manrope, ${SANS}`, google: 'Manrope:wght@400;500;600;700;800' },
    marcellus: { css: `Marcellus, ${SERIF}`, google: 'Marcellus' },
    martel: { css: `Martel, Hind, ${DEVA}, serif`, google: 'Martel:wght@700;800' },
    mukta: { css: `Mukta, ${SANS}`, google: 'Mukta:wght@400;500;600;700;800' },
    nunito: { css: `Nunito, ${SANS}`, google: 'Nunito:wght@400;500;600;700;800' },
    oswald: { css: `Oswald, ${DEVA}, 'Arial Narrow', sans-serif`, google: 'Oswald:wght@500;600;700' },
    outfit: { css: `Outfit, ${SANS}`, google: 'Outfit:wght@400;500;600;700;800' },
    playfair: { css: `'Playfair Display', ${SERIF}`, google: 'Playfair+Display:ital,wght@0,500;0,600;0,700;1,500' },
    plexSans: { css: `'IBM Plex Sans', ${SANS}`, google: 'IBM+Plex+Sans:wght@400;500;600' },
    plexSerif: { css: `'IBM Plex Serif', ${SERIF}`, google: 'IBM+Plex+Serif:ital,wght@0,500;0,600;1,500' },
    poppins: { css: `Poppins, ${SANS}`, google: 'Poppins:wght@400;500;600;700' },
    rajdhani: { css: `Rajdhani, ${SANS}`, google: 'Rajdhani:wght@500;600;700' },
    rozha: { css: `'Rozha One', ${SERIF}`, google: 'Rozha+One' },
    rubik: { css: `Rubik, ${SANS}`, google: 'Rubik:wght@400;500;600;700;800' },
    saira: { css: `Saira, ${SANS}`, google: 'Saira:wght@400;500;600;700' },
    sairaCond: { css: `'Saira Condensed', ${DEVA}, sans-serif`, google: 'Saira+Condensed:wght@600;700;800' },
    sora: { css: `Sora, ${SANS}`, google: 'Sora:wght@400;500;600;700;800' },
    spaceGrotesk: { css: `'Space Grotesk', ${SANS}`, google: 'Space+Grotesk:wght@500;600;700' },
    teko: { css: `Teko, ${DEVA}, 'Arial Narrow', sans-serif`, google: 'Teko:wght@500;600;700' },
    workSans: { css: `'Work Sans', ${SANS}`, google: 'Work+Sans:wght@400;500;600;700' },
} satisfies Record<string, Font>;
export type SiteFontKey = keyof typeof SITE_FONTS;

/* ---------- base layouts ---------- */

interface Base {
    accent: string;
    dark: string;
    display: SiteFontKey;
    body: SiteFontKey;
    /** corner radius of cards, photos and buttons */
    radius: number;
    /** headings in capitals (condensed faces) */
    caps?: boolean;
    /** the whole page is dark */
    night?: boolean;
}

const BASES: Record<SiteTemplateKey, Base> = {
    rasoi: { accent: '#c79a4b', dark: '#1c1512', display: 'marcellus', body: 'karla', radius: 2 },
    stay: { accent: '#8f6b2f', dark: '#16281f', display: 'cormorant', body: 'karla', radius: 2 },
    glow: { accent: '#4a1d3f', dark: '#26101f', display: 'playfair', body: 'dmSans', radius: 3 },
    care: { accent: '#0f766e', dark: '#0d2b28', display: 'jakarta', body: 'jakarta', radius: 10 },
    counsel: { accent: '#1b2a4a', dark: '#121c33', display: 'plexSerif', body: 'plexSans', radius: 2 },
    build: { accent: '#f05a28', dark: '#161616', display: 'barlowCond', body: 'barlow', radius: 0, caps: true },
    vidya: { accent: '#1e3a8a', dark: '#111c40', display: 'lexend', body: 'lexend', radius: 8 },
    garage: { accent: '#ffc400', dark: '#141414', display: 'sairaCond', body: 'saira', radius: 2, caps: true },
    fit: { accent: '#c6f432', dark: '#0d0e10', display: 'anton', body: 'inter', radius: 2, caps: true, night: true },
    kirana: { accent: '#166534', dark: '#12261a', display: 'figtree', body: 'figtree', radius: 10 },
    krishi: { accent: '#3f6212', dark: '#1c2612', display: 'martel', body: 'hind', radius: 4 },
    forge: { accent: '#0047ff', dark: '#111827', display: 'interTight', body: 'interTight', radius: 0 },
    dukaan: { accent: '#e8553e', dark: '#141414', display: 'archivo', body: 'archivo', radius: 0 },
    circuit: { accent: '#1d4ed8', dark: '#0d1017', display: 'spaceGrotesk', body: 'inter', radius: 12 },
};

/* ---------- a design per business type ---------- */

type TypeDesign = readonly [base: SiteTemplateKey, accent: string, dark: string, display: SiteFontKey, body: SiteFontKey];

/** Keyed by business type (config/business.php `types`). */
export const TYPE_DESIGNS: Record<string, TypeDesign> = {
    // Food & sweets
    restaurant: ['rasoi', '#c79a4b', '#1c1512', 'marcellus', 'karla'],
    cafe: ['rasoi', '#c08552', '#211812', 'fraunces', 'dmSans'],
    sweet_shop: ['glow', '#8a1538', '#34101c', 'playfair', 'mukta'],
    bakery: ['kirana', '#a8324a', '#2e1519', 'dmSerif', 'dmSans'],
    tiffin: ['kirana', '#b4410c', '#2b1a10', 'mukta', 'mukta'],
    juice_icecream: ['kirana', '#0e7490', '#0d2a33', 'outfit', 'outfit'],
    caterer: ['stay', '#9a6b1f', '#2a1d12', 'cormorant', 'karla'],
    // Grocery & daily needs
    kirana_store: ['kirana', '#b91c1c', '#2a1414', 'figtree', 'figtree'],
    supermarket: ['dukaan', '#15803d', '#10251a', 'outfit', 'outfit'],
    dairy: ['kirana', '#1e40af', '#111c3d', 'nunito', 'nunito'],
    fruits_vegetables: ['krishi', '#15803d', '#14281b', 'mukta', 'mukta'],
    meat_fish: ['dukaan', '#b91c1c', '#1d1414', 'rubik', 'rubik'],
    dry_fruits: ['glow', '#7a4a18', '#2e1f10', 'laila', 'mukta'],
    // Mobile & electronics
    mobile_shop: ['circuit', '#1d4ed8', '#0d1017', 'outfit', 'inter'],
    mobile_repair: ['garage', '#22b8cf', '#0f171a', 'khand', 'inter'],
    electronics_store: ['forge', '#dc2626', '#18181b', 'manrope', 'manrope'],
    computer_shop: ['circuit', '#047857', '#0d1512', 'interTight', 'inter'],
    appliance_repair: ['garage', '#5b9bff', '#101722', 'barlowCond', 'barlow'],
    // Clothes, shoes & shopping
    clothing: ['dukaan', '#141414', '#141414', 'jost', 'jost'],
    footwear: ['dukaan', '#c2410c', '#161311', 'archivo', 'archivo'],
    jewellery: ['glow', '#6b0f1a', '#2b0a10', 'cormorant', 'mukta'],
    boutique_tailor: ['glow', '#831843', '#2c1020', 'dmSerif', 'dmSans'],
    gifts_stationery: ['kirana', '#0f766e', '#10201e', 'figtree', 'figtree'],
    furniture: ['stay', '#8a5a2b', '#241a12', 'fraunces', 'karla'],
    optical: ['care', '#1d4ed8', '#0f1b3d', 'manrope', 'manrope'],
    // Beauty & salon
    salon: ['glow', '#1f2937', '#151a22', 'dmSerif', 'dmSans'],
    beauty_parlour: ['glow', '#9d174d', '#34101f', 'playfair', 'poppins'],
    spa: ['care', '#3f6b5c', '#1d312a', 'lora', 'lora'],
    makeup_mehendi: ['glow', '#8a3412', '#2c130a', 'playfair', 'mukta'],
    // Health & medical
    clinic: ['care', '#0369a1', '#0b2a3d', 'mukta', 'mukta'],
    dental: ['care', '#0e7490', '#0e2b33', 'nunito', 'nunito'],
    pharmacy: ['care', '#047857', '#0b2a20', 'poppins', 'poppins'],
    diagnostic: ['counsel', '#1e3a5f', '#12233a', 'sora', 'inter'],
    physio: ['care', '#0f766e', '#0f2a28', 'jakarta', 'jakarta'],
    ayurveda: ['krishi', '#4d7c0f', '#1f2a12', 'eczar', 'hind'],
    vet: ['kirana', '#b4530a', '#2a1a12', 'nunito', 'nunito'],
    // Education & classes
    coaching: ['vidya', '#b91c1c', '#1b1a2b', 'poppins', 'poppins'],
    tuition: ['vidya', '#047857', '#0f2620', 'nunito', 'nunito'],
    school: ['vidya', '#1d4ed8', '#12204a', 'nunito', 'nunito'],
    computer_institute: ['circuit', '#0e7490', '#0c1a20', 'sora', 'inter'],
    music_dance: ['glow', '#7c2d5a', '#26122a', 'eczar', 'poppins'],
    driving_school: ['garage', '#f97316', '#171412', 'teko', 'saira'],
    // Fitness & sports
    gym: ['fit', '#f97316', '#0f0e0d', 'bebas', 'inter'],
    yoga: ['care', '#9a3412', '#2d1710', 'lora', 'mukta'],
    sports_academy: ['fit', '#22c55e', '#0c110e', 'teko', 'rajdhani'],
    sports_shop: ['dukaan', '#2563eb', '#0f1729', 'barlow', 'barlow'],
    // Vehicles & garage
    car_service: ['garage', '#dc2626', '#141414', 'oswald', 'saira'],
    bike_service: ['garage', '#84cc16', '#141611', 'teko', 'rajdhani'],
    vehicle_dealer: ['circuit', '#b91c1c', '#12131a', 'sora', 'inter'],
    tyres_batteries: ['garage', '#fb923c', '#161412', 'khand', 'saira'],
    car_wash: ['circuit', '#0369a1', '#0c151c', 'outfit', 'inter'],
    // Hotels, halls & travel
    hotel: ['stay', '#8f6b2f', '#14243a', 'cormorant', 'karla'],
    homestay: ['stay', '#4d6b1c', '#1f2a14', 'fraunces', 'karla'],
    hostel_pg: ['vidya', '#0f766e', '#11231f', 'outfit', 'outfit'],
    banquet: ['glow', '#7f1d1d', '#2b0f0f', 'playfair', 'mukta'],
    travel_agency: ['stay', '#c2410c', '#0c2a3d', 'dmSerif', 'karla'],
    // Home & construction
    builder: ['build', '#facc15', '#161616', 'oswald', 'barlow'],
    real_estate: ['counsel', '#0f3d3e', '#0c2526', 'playfair', 'inter'],
    building_materials: ['forge', '#c2410c', '#1a1614', 'workSans', 'workSans'],
    interior: ['stay', '#7a5a34', '#211d18', 'dmSerif', 'karla'],
    home_repairs: ['build', '#38bdf8', '#10181f', 'oswald', 'barlow'],
    solar_water: ['forge', '#0369a1', '#0c2231', 'manrope', 'manrope'],
    // Professional services
    ca_tax: ['counsel', '#14532d', '#0d2417', 'lora', 'plexSans'],
    lawyer: ['counsel', '#4a1217', '#22090c', 'cormorant', 'inter'],
    finance: ['counsel', '#0c4a6e', '#0a2536', 'sora', 'inter'],
    printing: ['dukaan', '#be185d', '#1a1216', 'spaceGrotesk', 'spaceGrotesk'],
    photo_studio: ['fit', '#fbbf24', '#0f0f10', 'oswald', 'inter'],
    events: ['glow', '#6b2140', '#22101a', 'dmSerif', 'poppins'],
    home_services: ['care', '#15803d', '#11261a', 'poppins', 'poppins'],
    agency: ['forge', '#4338ca', '#15151c', 'sora', 'sora'],
    other: ['counsel', '#b45309', '#1f2937', 'poppins', 'inter'],
    // Farming & agriculture
    agri_inputs: ['krishi', '#166534', '#15251a', 'mukta', 'hind'],
    farm_equipment: ['garage', '#f97316', '#15130f', 'teko', 'rajdhani'],
    nursery: ['krishi', '#15803d', '#17281b', 'fraunces', 'mukta'],
    farm_produce: ['kirana', '#4d7c0f', '#1d2612', 'mukta', 'mukta'],
    dairy_poultry: ['krishi', '#1e40af', '#14203f', 'martel', 'hind'],
    // Manufacturing & wholesale
    manufacturer: ['forge', '#0f766e', '#11201e', 'plexSans', 'plexSans'],
    wholesaler: ['dukaan', '#1d4ed8', '#111a2e', 'workSans', 'workSans'],
    fabrication: ['build', '#fb923c', '#171412', 'khand', 'barlow'],
};

/* ---------- what an owner can choose instead ---------- */

/** Font pairs of the Website module (App\Services\SiteCustom::FONTS). All of them read well in Hindi and Marathi. */
export const FONT_PAIRS: Record<string, { display: SiteFontKey; body: SiteFontKey; caps?: boolean }> = {
    modern: { display: 'jakarta', body: 'jakarta' },
    clean: { display: 'inter', body: 'inter' },
    friendly: { display: 'nunito', body: 'nunito' },
    round: { display: 'poppins', body: 'poppins' },
    elegant: { display: 'playfair', body: 'dmSans' },
    classic: { display: 'cormorant', body: 'karla' },
    royal: { display: 'marcellus', body: 'karla' },
    warm: { display: 'fraunces', body: 'dmSans' },
    bold: { display: 'anton', body: 'inter', caps: true },
    strong: { display: 'barlowCond', body: 'barlow', caps: true },
    sporty: { display: 'teko', body: 'rajdhani', caps: true },
    local: { display: 'mukta', body: 'mukta' },
};
/** Ready colours: [main, dark]. */
export const COLOUR_PAIRS: readonly (readonly [string, string])[] = [
    ['#1d4ed8', '#111a2e'],
    ['#0f766e', '#0d2b28'],
    ['#166534', '#12261a'],
    ['#b91c1c', '#2a1414'],
    ['#a8324a', '#2e1519'],
    ['#7c3aed', '#1e1433'],
    ['#c2410c', '#2b1a10'],
    ['#8f6b2f', '#1c1512'],
    ['#be185d', '#2d0f1e'],
    ['#334155', '#0f172a'],
];
const CORNERS = { square: 0, soft: 8, round: 18 } as const;
const HEX = /^#[0-9a-f]{6}$/i;

/* ---------- resolving a design ---------- */

export interface ResolvedDesign {
    key: string;
    base: SiteTemplateKey;
    /** custom properties for the website's root element (SiteShell) */
    style: Record<string, string>;
    fontHref: string;
    /** tokens for the pages beside the website (review page, offer pages) */
    theme: SiteTheme;
}

const own = (o: object, key: string) => Object.prototype.hasOwnProperty.call(o, key);
const isBase = (key: string): key is SiteTemplateKey => own(BASES, key);

/** Whether the key names a design (a base layout or a business type's design). */
export function isDesign(key: string | null | undefined): boolean {
    return !!key && (isBase(key) || own(TYPE_DESIGNS, key));
}

export function designBase(key: string | null | undefined): SiteTemplateKey {
    if (!key) return 'counsel';
    if (isBase(key)) return key;
    return TYPE_DESIGNS[key]?.[0] ?? 'counsel';
}

function fontHref(keys: SiteFontKey[]): string {
    const families = [...new Set(keys)].map((k) => `family=${SITE_FONTS[k].google}`);
    return `https://fonts.googleapis.com/css2?${families.join('&')}&family=Noto+Sans+Devanagari:wght@400;500;600;700&display=swap`;
}

/** All the font pairs in one request, for the picker in the Website module. */
export const fontPairsHref = () => fontHref(Object.values(FONT_PAIRS).flatMap((p) => [p.display, p.body]));

const W = '#ffffff';
const K = '#000000';
const cache = new Map<string, ResolvedDesign>();

/** Everything a page needs to show a design: its layout, colours, fonts and theme tokens. `own`: the owner's choices, which
 *  take the place of the design's. */
export function resolveDesign(key: string | null | undefined, own?: SiteStyle | null): ResolvedDesign {
    const k = isDesign(key) ? key! : 'counsel';
    const id = own ? [k, own.accent, own.dark, own.fonts, own.corners, own.mode].join('|') : k;
    const hit = cache.get(id);
    if (hit) return hit;

    const baseKey = designBase(k);
    const pair = FONT_PAIRS[own?.fonts ?? ''];
    const base: Base = {
        ...BASES[baseKey],
        ...(pair ? { caps: pair.caps } : {}),
        ...(own?.corners ? { radius: CORNERS[own.corners] ?? BASES[baseKey].radius } : {}),
        ...(own?.mode ? { night: own.mode === 'dark' } : {}),
    };
    const [designAccent, designDark, designDisplay, designBody] = isBase(k) ? [base.accent, base.dark, base.display, base.body] : TYPE_DESIGNS[k]!.slice(1) as [string, string, SiteFontKey, SiteFontKey];

    const picked = own?.accent && HEX.test(own.accent) ? own.accent.toLowerCase() : designAccent;
    // white words stand on it (footer, dark sections), so a light pick is darkened
    const dark = own?.dark && HEX.test(own.dark) ? readable(own.dark.toLowerCase(), W, 11.8) : designDark;
    const [display, body] = pair ? [pair.display, pair.body] : [designDisplay, designBody];

    const page = base.night
        ? { paper: dark, soft: mix(dark, W, 0.05), ink: '#ffffff', text: mix(dark, W, 0.78), muted: mix(dark, W, 0.62), line: mix(dark, W, 0.15) }
        : { paper: W, soft: mix(dark, W, 0.96), ink: mix(dark, K, 0.1), text: mix(dark, W, 0.22), muted: readable(mix(dark, W, 0.38), mix(dark, W, 0.96), 4.8), line: mix(dark, W, 0.87) };
    // a button of the page's own colour would not be seen: it takes the colour of the words
    const accent = contrast(picked, page.paper) >= 1.2 ? picked : page.ink;
    // words on it: white, else a dark shade, else black (one of them always reads on any colour)
    const onAccent = [W, mix(dark, K, 0.3)].find((c) => contrast(accent, c) >= 4.5) ?? K;
    // on the dark footer and over photos the accent is used only when it stands out there
    const onDark = contrast(accent, dark) >= 3.4 ? accent : W;
    const deep = base.night ? mix(dark, K, 0.45) : dark;
    const style: Record<string, string> = {
        '--paper': page.paper, '--soft': page.soft, '--ink': page.ink, '--text': page.text, '--muted': page.muted, '--line': page.line,
        '--acc': accent, '--on-acc': onAccent, '--acc-hover': mix(accent, onAccent === W ? K : W, 0.14), '--acc-ink': readable(accent, page.soft, 4.6),
        '--dark': deep, '--dark-2': mix(deep, W, 0.06), '--dark-line': mix(deep, W, 0.17), '--dark-text': mix(deep, W, 0.76), '--dark-muted': mix(deep, W, 0.62),
        '--hot': onDark, '--on-hot': onDark === W ? dark : onAccent, '--hot-hover': onDark === W ? mix(W, dark, 0.1) : mix(onDark, W, 0.14),
        '--r': `${base.radius}px`, '--head': SITE_FONTS[display].css, '--body': SITE_FONTS[body].css, '--case': base.caps ? 'uppercase' : 'none',
    };
    const theme: SiteTheme = {
        bg: page.soft, surface: base.night ? mix(dark, W, 0.08) : W, ink: page.ink, muted: page.muted, line: page.line,
        accent, onAccent, star: base.night ? accent : '#d98a04', head: deep, onHead: W, radius: Math.max(base.radius, 2),
        display: SITE_FONTS[display].css, body: SITE_FONTS[body].css, caps: base.caps, dark: base.night,
    };
    const resolved: ResolvedDesign = { key: k, base: baseKey, style, fontHref: fontHref([display, body]), theme };
    if (cache.size > 300) cache.clear();
    cache.set(id, resolved);
    return resolved;
}

/** Main colours of a design: [dark, accent, light], for picker swatches. */
export function designColours(key: string): [string, string, string] {
    const { style } = resolveDesign(key);
    return [style['--dark']!, style['--acc']!, style['--soft']!];
}

/** Every design key: the base layouts, then one per business type. */
export const SITE_DESIGN_KEYS: string[] = [...Object.keys(BASES), ...Object.keys(TYPE_DESIGNS)];
