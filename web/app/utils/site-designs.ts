// A website design for every business type. Each one is a base layout (components/site/templates) with its own
// colours and fonts: the layout's colour custom properties are worked out here from two or three seed colours, and set
// on the layout's root element. The 14 base layouts stay as they are and can still be picked.
// Design keys: a base layout's key ('care') or a business type's key ('dental'); config/business.php `types`
// keys must never equal a base layout's key.
import { SITE_THEMES, readableOn, type SiteTheme } from './site-themes';
import type { SiteTemplateKey } from './site';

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
function alpha(a: string, t: number): string {
    const [r, g, b] = rgb(a);
    return `rgba(${r}, ${g}, ${b}, ${t})`;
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

type Seeds = Record<string, string>;
interface Base {
    /** CSS custom properties that hold the display (headings) and body fonts; one property when the layout uses one font */
    display: string;
    body: string;
    fonts: { display: SiteFontKey; body: SiteFontKey; extra?: SiteFontKey[] };
    /** seed colours of the layout as designed */
    seeds: Seeds;
    /** the layout's colour properties from seed colours */
    vars: (s: Seeds) => Record<string, string>;
    /** tokens for the pages beside the website (review page, offer pages) */
    theme: (s: Seeds) => Partial<SiteTheme>;
}

const W = '#ffffff';
const K = '#000000';

const BASES: Record<SiteTemplateKey, Base> = {
    rasoi: {
        display: '--head', body: '--body', fonts: { display: 'bricolage', body: 'inter' },
        seeds: { bg: '#14231c', acc: '#e9b44c' },
        vars: ({ bg, acc }) => ({
            '--bg': bg!, '--bg2': mix(bg!, W, 0.05), '--bg3': mix(bg!, W, 0.09), '--line': mix(bg!, W, 0.1), '--line2': mix(bg!, W, 0.25),
            '--ink': bg!, '--ink2': mix(bg!, W, 0.25), '--soft': mix(bg!, W, 0.7), '--fg2': mix(bg!, W, 0.84), '--fg3': mix(bg!, W, 0.77), '--fg-soft': mix(bg!, W, 0.88),
            '--dots': mix(bg!, W, 0.6), '--star-off': mix(bg!, W, 0.18), '--bg-veil': alpha(bg!, 0.78),
            '--acc': acc!, '--acc-hover': mix(acc!, W, 0.15), '--acc-dim': mix(acc!, bg!, 0.55),
        }),
        theme: ({ bg, acc }) => ({ bg: bg!, surface: mix(bg!, W, 0.05), line: mix(bg!, W, 0.1), muted: mix(bg!, W, 0.7), accent: acc!, onAccent: bg!, star: acc!, head: bg! }),
    },
    dukaan: {
        display: '--font', body: '--font', fonts: { display: 'archivo', body: 'archivo' },
        seeds: { acc: '#e8553e' },
        vars: ({ acc }) => ({ '--acc': acc! }),
        theme: ({ acc }) => ({ accent: acc!, onAccent: readableOn(acc!), star: acc! }),
    },
    circuit: {
        display: '--head', body: '--body', fonts: { display: 'spaceGrotesk', body: 'inter' },
        seeds: { acc: '#4f8cff' },
        vars: ({ acc }) => ({ '--acc': acc!, '--acc2': mix(acc!, W, 0.4), '--acc-hover': mix(acc!, W, 0.16), '--ph-bg': mix('#0e1116', acc!, 0.1), '--ph-glow': mix('#161b22', acc!, 0.18) }),
        theme: ({ acc }) => ({ accent: acc!, onAccent: '#0e1116', star: acc! }),
    },
    care: {
        display: '--font', body: '--font', fonts: { display: 'jakarta', body: 'jakarta' },
        seeds: { acc: '#0f766e', dark: '#0b4f49' },
        vars: ({ acc, dark }) => {
            const fg = mix(dark!, K, 0.45);
            return {
                '--acc': acc!, '--acc-dark': dark!, '--fg': fg, '--body': mix(fg, W, 0.2), '--muted': mix(fg, W, 0.27),
                '--mint': mix(acc!, W, 0.955), '--mint2': mix(acc!, W, 0.9), '--line': mix(acc!, W, 0.86), '--line2': mix(acc!, W, 0.6),
                '--tint-ink': mix(acc!, W, 0.75), '--ph-ink': mix(acc!, W, 0.5), '--foot-line': mix(fg, acc!, 0.4), '--foot-muted': mix(acc!, W, 0.62),
            };
        },
        theme: ({ acc, dark }) => ({ bg: mix(acc!, W, 0.955), ink: mix(dark!, K, 0.45), muted: mix(mix(dark!, K, 0.45), W, 0.27), line: mix(acc!, W, 0.86), accent: acc!, star: acc!, head: dark! }),
    },
    glow: {
        display: '--serif', body: '--sans', fonts: { display: 'playfair', body: 'dmSans' },
        seeds: { plum: '#4a1d3f', bronze: '#b98a5e', bg: '#f7ece8' },
        vars: ({ plum, bronze, bg }) => {
            const fg = mix(plum!, K, 0.42);
            return {
                '--plum': plum!, '--plum2': mix(plum!, W, 0.08), '--plum-line': mix(plum!, W, 0.2), '--fg': fg, '--body': mix(plum!, W, 0.12), '--muted': readable(mix(plum!, W, 0.2), bg!, 5),
                '--bg': bg!, '--bg2': mix(bg!, bronze!, 0.1), '--bg3': mix(bg!, bronze!, 0.08), '--bg-hi': mix(bg!, W, 0.8), '--bg-hi2': mix(bg!, W, 0.6),
                '--line': mix(bg!, plum!, 0.1), '--line2': mix(bg!, plum!, 0.07), '--line3': mix(bg!, plum!, 0.15),
                '--bronze': readable(bronze!, bg!, 2.4), '--gold': mix(bronze!, W, 0.35), '--bronze-wash': alpha(bronze!, 0.1), '--on-plum': readable(mix(plum!, W, 0.8), plum!, 4.8), '--on-plum2': readable(mix(plum!, W, 0.86), plum!, 4.8),
            };
        },
        theme: ({ plum, bronze, bg }) => ({ bg: bg!, surface: mix(bg!, W, 0.8), ink: mix(plum!, K, 0.42), muted: readable(mix(plum!, W, 0.2), bg!, 5), line: mix(bg!, plum!, 0.1), accent: plum!, onAccent: W, star: readable(bronze!, bg!, 2.4), head: plum!, onHead: bg! }),
    },
    counsel: {
        display: '--serif', body: '--sans', fonts: { display: 'plexSerif', body: 'plexSans' },
        seeds: { navy: '#1b2a4a', brass: '#c58b2a' },
        vars: ({ navy, brass }) => ({
            '--navy': navy!, '--navy2': mix(navy!, K, 0.25), '--navy-hover': mix(navy!, W, 0.08), '--navy-hi': mix(navy!, W, 0.06), '--navy-map': mix(navy!, W, 0.06),
            '--ink2': mix(navy!, W, 0.17), '--muted': readable(mix(navy!, W, 0.28), '#f5f6f8', 4.8), '--line2': mix(navy!, W, 0.62),
            '--on-navy': readable(mix(navy!, W, 0.8), navy!, 4.8), '--on-navy-muted': readable(mix(navy!, W, 0.65), navy!, 4.5), '--navy-line': mix(navy!, W, 0.18), '--navy-line2': mix(navy!, W, 0.38),
            '--brass': brass!, '--brass-ink': readable(mix(brass!, K, 0.22), '#ffffff', 4.5), '--brass-light': mix(brass!, W, 0.6), '--brass-hover': mix(brass!, W, 0.1),
        }),
        theme: ({ navy, brass }) => ({ ink: navy!, muted: readable(mix(navy!, W, 0.28), '#f5f6f8', 4.8), accent: navy!, star: brass!, head: mix(navy!, K, 0.25) }),
    },
    build: {
        display: '--cond', body: '--sans', fonts: { display: 'barlowCond', body: 'barlow' },
        seeds: { acc: '#f05a28' },
        vars: ({ acc }) => ({ '--org': acc!, '--org-hover': mix(acc!, W, 0.12) }),
        theme: ({ acc }) => ({ accent: acc!, onAccent: '#161616', star: acc! }),
    },
    vidya: {
        display: '--font', body: '--font', fonts: { display: 'lexend', body: 'lexend' },
        seeds: { blue: '#1e3a8a', yellow: '#facc15' },
        vars: ({ blue, yellow }) => {
            const navy = mix(blue!, K, 0.5);
            return {
                '--blue': blue!, '--blue2': mix(blue!, W, 0.05), '--blue-hover': mix(blue!, W, 0.06), '--navy': navy, '--navy2': mix(blue!, K, 0.3), '--ink': navy,
                '--muted': mix(mix(blue!, K, 0.55), W, 0.3), '--tint': mix(blue!, W, 0.93), '--line': mix(blue!, W, 0.88), '--line2': mix(blue!, W, 0.72),
                '--blue-line': mix(blue!, W, 0.28), '--on-blue': readable(mix(blue!, W, 0.84), blue!, 4.8), '--blue-pale': mix(blue!, W, 0.84), '--navy-line': mix(blue!, W, 0.12),
                '--yellow': yellow!, '--yellow-hover': mix(yellow!, W, 0.25), '--yellow-pale': mix(yellow!, W, 0.8), '--yellow-ink': readable(mix(yellow!, K, 0.45), '#ffffff', 4.5),
            };
        },
        theme: ({ blue, yellow }) => ({ bg: mix(blue!, W, 0.93), ink: mix(blue!, K, 0.5), muted: mix(mix(blue!, K, 0.55), W, 0.3), line: mix(blue!, W, 0.88), accent: blue!, star: yellow!, head: blue! }),
    },
    stay: {
        display: '--serif', body: '--sans', fonts: { display: 'marcellus', body: 'karla' },
        seeds: { green: '#1f3a2e', terra: '#b5643c' },
        vars: ({ green, terra }) => ({
            '--green': green!, '--green-hover': mix(green!, W, 0.08), '--green-mid': mix(green!, W, 0.2), '--green-line': mix(green!, W, 0.15), '--on-green': readable(mix(green!, W, 0.78), green!, 4.8),
            '--sage': mix(green!, W, 0.5), '--sage-pale': mix(green!, W, 0.83),
            '--terra': terra!, '--terra-pale': mix(terra!, W, 0.75), '--terra-ink': mix(terra!, K, 0.3), '--terra-light': mix(terra!, W, 0.3),
        }),
        theme: ({ green, terra }) => ({ accent: green!, star: terra!, head: green! }),
    },
    garage: {
        display: '--cond', body: '--body', fonts: { display: 'sairaCond', body: 'saira' },
        seeds: { acc: '#ffc400' },
        vars: ({ acc }) => ({ '--acc': acc!, '--acc-hover': mix(acc!, W, 0.25) }),
        theme: ({ acc }) => ({ accent: acc!, star: acc! }),
    },
    fit: {
        display: '--disp', body: '--body', fonts: { display: 'anton', body: 'inter' },
        seeds: { acc: '#c6f432' },
        vars: ({ acc }) => ({ '--acc': acc!, '--acc-hover': mix(acc!, W, 0.2), '--acc-ink': readable(mix(acc!, K, 0.5), '#ffffff', 4.5) }),
        theme: ({ acc }) => ({ accent: acc!, star: acc! }),
    },
    kirana: {
        display: '--font', body: '--font', fonts: { display: 'figtree', body: 'figtree' },
        seeds: { green: '#166534', amber: '#f59e0b' },
        vars: ({ green, amber }) => {
            const fg = mix(green!, K, 0.55);
            return {
                '--green': green!, '--green-hover': mix(green!, K, 0.25), '--fg': fg, '--soft': mix(fg, W, 0.25), '--fg2': mix(fg, W, 0.17), '--line2': mix(green!, W, 0.75),
                '--on-green': readable(mix(green!, W, 0.82), green!, 4.8), '--on-green-muted': readable(mix(green!, W, 0.7), green!, 3.6), '--on-green2': readable(mix(green!, W, 0.75), green!, 4.5), '--green-line': mix(green!, W, 0.15),
                '--amber': amber!, '--sun': mix(amber!, W, 0.8), '--amber-light': mix(amber!, W, 0.35), '--star': readable(mix(amber!, K, 0.12), '#ffffff', 2.6),
                '--amber-ink': readable(mix(amber!, K, 0.6), mix(amber!, W, 0.8), 6), '--amber-ink2': readable(mix(amber!, K, 0.48), '#fffdf5', 5),
            };
        },
        theme: ({ green, amber }) => ({ ink: mix(green!, K, 0.55), accent: green!, star: readable(mix(amber!, K, 0.12), '#ffffff', 2.6), head: green! }),
    },
    krishi: {
        display: '--head', body: '--body', fonts: { display: 'martel', body: 'hind' },
        seeds: { acc: '#3f6212', soil: '#5b3a1e', sand: '#e2c99a' },
        vars: ({ acc, soil, sand }) => ({
            '--acc': acc!, '--acc-line': mix(acc!, W, 0.18), '--acc-hover': mix(acc!, W, 0.1), '--on-acc': readable(mix(acc!, W, 0.8), acc!, 4.8), '--on-acc2': readable(mix(acc!, W, 0.84), acc!, 4.8), '--acc-pale': mix(acc!, W, 0.88),
            '--soil': soil!, '--sand': sand!, '--sand-pale': mix(sand!, W, 0.45), '--foot-ink': mix(soil!, W, 0.75),
        }),
        theme: ({ acc, soil }) => ({ accent: acc!, head: acc!, star: readable(mix(soil!, '#b7791f', 0.7), '#ffffff', 2.6) }),
    },
    forge: {
        display: '--sans', body: '--sans', fonts: { display: 'interTight', body: 'interTight' },
        seeds: { acc: '#0047ff' },
        vars: ({ acc }) => ({
            '--acc': acc!, '--acc-hover': mix(acc!, K, 0.2), '--acc-light': mix(acc!, W, 0.5), '--acc-pale': mix(acc!, W, 0.86),
            '--acc-grid': alpha(acc!, 0.07), '--acc-wash': mix(acc!, W, 0.93), '--acc-mute': mix(acc!, '#b4b8c0', 0.75),
        }),
        theme: ({ acc }) => ({ accent: acc!, star: acc! }),
    },
};

/* ---------- a design per business type ---------- */

interface TypeDesign {
    base: SiteTemplateKey;
    colours: Seeds;
    display?: SiteFontKey;
    body?: SiteFontKey;
}

/** Keyed by business type (config/business.php `types`). */
export const TYPE_DESIGNS: Record<string, TypeDesign> = {
    // Food & sweets
    restaurant: { base: 'rasoi', colours: { bg: '#2b1410', acc: '#f2a93b' }, display: 'rozha', body: 'mukta' },
    cafe: { base: 'rasoi', colours: { bg: '#24170f', acc: '#e9a978' }, display: 'fraunces', body: 'dmSans' },
    sweet_shop: { base: 'glow', colours: { plum: '#8a1538', bronze: '#b7791f', bg: '#fff4e6' }, display: 'rozha', body: 'mukta' },
    bakery: { base: 'kirana', colours: { green: '#9d2b4a', amber: '#f4b860' }, display: 'baloo', body: 'baloo' },
    tiffin: { base: 'kirana', colours: { green: '#b4410c', amber: '#facc15' }, display: 'mukta', body: 'mukta' },
    juice_icecream: { base: 'kirana', colours: { green: '#0e7490', amber: '#fda4af' }, display: 'baloo', body: 'baloo' },
    caterer: { base: 'stay', colours: { green: '#3d2817', terra: '#a8741d' }, display: 'cormorant', body: 'karla' },
    // Grocery & daily needs
    kirana_store: { base: 'kirana', colours: { green: '#b91c1c', amber: '#facc15' }, display: 'baloo', body: 'baloo' },
    supermarket: { base: 'dukaan', colours: { acc: '#16a34a' }, display: 'outfit', body: 'outfit' },
    dairy: { base: 'kirana', colours: { green: '#1e3a8a', amber: '#fde68a' }, display: 'nunito', body: 'nunito' },
    fruits_vegetables: { base: 'krishi', colours: { acc: '#15803d', soil: '#7c2d12', sand: '#fcd34d' }, body: 'mukta' },
    meat_fish: { base: 'dukaan', colours: { acc: '#b91c1c' }, display: 'rubik', body: 'rubik' },
    dry_fruits: { base: 'glow', colours: { plum: '#5b3a1a', bronze: '#c28840', bg: '#f8f0e3' }, display: 'laila', body: 'mukta' },
    // Mobile & electronics
    mobile_shop: { base: 'circuit', colours: { acc: '#a78bfa' }, display: 'outfit', body: 'inter' },
    mobile_repair: { base: 'garage', colours: { acc: '#22d3ee' }, display: 'khand', body: 'rajdhani' },
    electronics_store: { base: 'forge', colours: { acc: '#dc2626' }, display: 'manrope', body: 'manrope' },
    computer_shop: { base: 'circuit', colours: { acc: '#34d399' }, display: 'rajdhani', body: 'inter' },
    appliance_repair: { base: 'garage', colours: { acc: '#60a5fa' }, display: 'barlowCond', body: 'saira' },
    // Clothes, shoes & shopping
    clothing: { base: 'dukaan', colours: { acc: '#7c3aed' }, display: 'jost', body: 'jost' },
    footwear: { base: 'dukaan', colours: { acc: '#ea580c' }, display: 'rubik', body: 'rubik' },
    jewellery: { base: 'glow', colours: { plum: '#6b0f1a', bronze: '#b8901f', bg: '#fbf6ec' }, display: 'cormorant', body: 'mukta' },
    boutique_tailor: { base: 'glow', colours: { plum: '#831843', bronze: '#c2577f', bg: '#fdf2f8' }, display: 'dmSerif', body: 'dmSans' },
    gifts_stationery: { base: 'kirana', colours: { green: '#6d28d9', amber: '#fbbf24' }, display: 'baloo', body: 'baloo' },
    furniture: { base: 'stay', colours: { green: '#3f2e1e', terra: '#b8692f' }, display: 'fraunces', body: 'karla' },
    optical: { base: 'care', colours: { acc: '#1d4ed8', dark: '#1e3a8a' }, display: 'manrope', body: 'manrope' },
    // Beauty & salon
    salon: { base: 'glow', colours: { plum: '#1f2937', bronze: '#b08155', bg: '#f5f0eb' }, display: 'dmSerif', body: 'dmSans' },
    beauty_parlour: { base: 'glow', colours: { plum: '#9d174d', bronze: '#c9735f', bg: '#fdf0f3' }, display: 'laila', body: 'poppins' },
    spa: { base: 'care', colours: { acc: '#3f6b5c', dark: '#2a4a40' }, display: 'lora', body: 'lora' },
    makeup_mehendi: { base: 'glow', colours: { plum: '#7c2d12', bronze: '#c2410c', bg: '#fff7ed' }, display: 'playfair', body: 'mukta' },
    // Health & medical
    clinic: { base: 'care', colours: { acc: '#0369a1', dark: '#0c4a6e' }, display: 'mukta', body: 'mukta' },
    dental: { base: 'care', colours: { acc: '#0e7490', dark: '#164e63' }, display: 'nunito', body: 'nunito' },
    pharmacy: { base: 'care', colours: { acc: '#047857', dark: '#064e3b' }, display: 'poppins', body: 'poppins' },
    diagnostic: { base: 'counsel', colours: { navy: '#1e3a5f', brass: '#38bdf8' }, display: 'sora', body: 'inter' },
    physio: { base: 'fit', colours: { acc: '#38bdf8' }, display: 'oswald', body: 'inter' },
    ayurveda: { base: 'krishi', colours: { acc: '#4d7c0f', soil: '#713f12', sand: '#e9d5a0' }, display: 'eczar', body: 'hind' },
    vet: { base: 'kirana', colours: { green: '#7c3aed', amber: '#fbbf24' }, display: 'nunito', body: 'nunito' },
    // Education & classes
    coaching: { base: 'vidya', colours: { blue: '#b91c1c', yellow: '#fbbf24' }, display: 'poppins', body: 'poppins' },
    tuition: { base: 'vidya', colours: { blue: '#047857', yellow: '#fde047' }, display: 'nunito', body: 'nunito' },
    school: { base: 'vidya', colours: { blue: '#7c3aed', yellow: '#fcd34d' }, display: 'baloo', body: 'baloo' },
    computer_institute: { base: 'circuit', colours: { acc: '#22d3ee' }, display: 'sora', body: 'inter' },
    music_dance: { base: 'glow', colours: { plum: '#4c1d95', bronze: '#d97706', bg: '#faf5ff' }, display: 'eczar', body: 'poppins' },
    driving_school: { base: 'garage', colours: { acc: '#f97316' }, display: 'teko', body: 'saira' },
    // Fitness & sports
    gym: { base: 'fit', colours: { acc: '#f97316' }, display: 'bebas', body: 'inter' },
    yoga: { base: 'care', colours: { acc: '#9a3412', dark: '#7c2d12' }, display: 'mukta', body: 'mukta' },
    sports_academy: { base: 'fit', colours: { acc: '#22c55e' }, display: 'teko', body: 'rajdhani' },
    sports_shop: { base: 'dukaan', colours: { acc: '#2563eb' }, display: 'barlow', body: 'barlow' },
    // Vehicles & garage
    car_service: { base: 'garage', colours: { acc: '#ef4444' }, display: 'oswald', body: 'saira' },
    bike_service: { base: 'garage', colours: { acc: '#84cc16' }, display: 'teko', body: 'rajdhani' },
    vehicle_dealer: { base: 'circuit', colours: { acc: '#fb7185' }, display: 'sora', body: 'inter' },
    tyres_batteries: { base: 'garage', colours: { acc: '#fb923c' }, display: 'khand', body: 'saira' },
    car_wash: { base: 'circuit', colours: { acc: '#38bdf8' }, display: 'outfit', body: 'inter' },
    // Hotels, halls & travel
    hotel: { base: 'stay', colours: { green: '#1e3a5f', terra: '#a8803f' }, display: 'cormorant', body: 'karla' },
    homestay: { base: 'stay', colours: { green: '#3f6212', terra: '#c2410c' }, display: 'fraunces', body: 'karla' },
    hostel_pg: { base: 'vidya', colours: { blue: '#0f766e', yellow: '#fbbf24' }, display: 'outfit', body: 'outfit' },
    banquet: { base: 'glow', colours: { plum: '#7f1d1d', bronze: '#b8860b', bg: '#fff8ee' }, display: 'rozha', body: 'mukta' },
    travel_agency: { base: 'stay', colours: { green: '#0c4a6e', terra: '#ea580c' }, display: 'dmSerif', body: 'karla' },
    // Home & construction
    builder: { base: 'build', colours: { acc: '#facc15' }, display: 'oswald', body: 'barlow' },
    real_estate: { base: 'counsel', colours: { navy: '#0f3d3e', brass: '#d4a373' }, display: 'playfair', body: 'inter' },
    building_materials: { base: 'forge', colours: { acc: '#c2410c' }, display: 'workSans', body: 'workSans' },
    interior: { base: 'stay', colours: { green: '#2f2a24', terra: '#a16207' }, display: 'dmSerif', body: 'karla' },
    home_repairs: { base: 'build', colours: { acc: '#38bdf8' }, display: 'teko', body: 'barlow' },
    solar_water: { base: 'forge', colours: { acc: '#0369a1' }, display: 'manrope', body: 'manrope' },
    // Professional services
    ca_tax: { base: 'counsel', colours: { navy: '#14532d', brass: '#ca8a04' }, display: 'lora', body: 'plexSans' },
    lawyer: { base: 'counsel', colours: { navy: '#3b0d11', brass: '#c9a227' }, display: 'cormorant', body: 'inter' },
    finance: { base: 'counsel', colours: { navy: '#0c4a6e', brass: '#f59e0b' }, display: 'sora', body: 'inter' },
    printing: { base: 'dukaan', colours: { acc: '#db2777' }, display: 'spaceGrotesk', body: 'spaceGrotesk' },
    photo_studio: { base: 'fit', colours: { acc: '#fbbf24' }, display: 'oswald', body: 'inter' },
    events: { base: 'glow', colours: { plum: '#581c87', bronze: '#b8860b', bg: '#fdf4ff' }, display: 'dmSerif', body: 'poppins' },
    home_services: { base: 'care', colours: { acc: '#15803d', dark: '#14532d' }, display: 'poppins', body: 'poppins' },
    agency: { base: 'forge', colours: { acc: '#7c3aed' }, display: 'sora', body: 'sora' },
    other: { base: 'counsel', colours: { navy: '#1f2937', brass: '#d97706' }, display: 'poppins', body: 'inter' },
    // Farming & agriculture
    agri_inputs: { base: 'krishi', colours: { acc: '#166534', soil: '#78350f', sand: '#fcd34d' }, display: 'baloo', body: 'hind' },
    farm_equipment: { base: 'garage', colours: { acc: '#ea580c' }, display: 'teko', body: 'rajdhani' },
    nursery: { base: 'krishi', colours: { acc: '#15803d', soil: '#3f6212', sand: '#bbf7d0' }, display: 'fraunces', body: 'mukta' },
    farm_produce: { base: 'kirana', colours: { green: '#3f6212', amber: '#f59e0b' }, display: 'mukta', body: 'mukta' },
    dairy_poultry: { base: 'krishi', colours: { acc: '#1e40af', soil: '#78350f', sand: '#fde68a' } },
    // Manufacturing & wholesale
    manufacturer: { base: 'forge', colours: { acc: '#0f766e' }, display: 'plexSans', body: 'plexSans' },
    wholesaler: { base: 'dukaan', colours: { acc: '#1d4ed8' }, display: 'workSans', body: 'workSans' },
    fabrication: { base: 'build', colours: { acc: '#fb923c' }, display: 'khand', body: 'barlow' },
};

/* ---------- resolving a design ---------- */

export interface ResolvedDesign {
    key: string;
    base: SiteTemplateKey;
    /** custom properties for the layout's root element (empty for a base layout) */
    style: Record<string, string>;
    fontHref: string;
    theme: SiteTheme;
}

function isBase(key: string): key is SiteTemplateKey {
    return Object.prototype.hasOwnProperty.call(BASES, key);
}

/** Whether the key names a design (a base layout or a business type's design). */
export function isDesign(key: string | null | undefined): boolean {
    return !!key && (isBase(key) || Object.prototype.hasOwnProperty.call(TYPE_DESIGNS, key));
}

export function designBase(key: string | null | undefined): SiteTemplateKey {
    if (!key) return 'counsel';
    if (isBase(key)) return key;
    return TYPE_DESIGNS[key]?.base ?? 'counsel';
}

function fontHref(keys: SiteFontKey[]): string {
    const families = [...new Set(keys)].map((k) => `family=${SITE_FONTS[k].google}`);
    return `https://fonts.googleapis.com/css2?${families.join('&')}&family=Noto+Sans+Devanagari:wght@400;500;600;700&display=swap`;
}

const cache = new Map<string, ResolvedDesign>();

/** Everything a page needs to show a design: its layout, the layout's colours and fonts, and its theme tokens. */
export function resolveDesign(key: string | null | undefined): ResolvedDesign {
    const k = isDesign(key) ? key! : 'counsel';
    const hit = cache.get(k);
    if (hit) return hit;

    const baseKey = designBase(k);
    const base = BASES[baseKey];
    const type = isBase(k) ? null : TYPE_DESIGNS[k]!;
    const display = type?.display ?? base.fonts.display;
    const body = type?.body ?? (type?.display && base.display === base.body ? type.display : base.fonts.body);

    const style: Record<string, string> = {};
    let theme: SiteTheme = { ...SITE_THEMES[baseKey] };
    if (type) {
        const seeds = { ...base.seeds, ...type.colours };
        Object.assign(style, base.vars(seeds));
        if (base.display === base.body) {
            style[base.body] = SITE_FONTS[body].css;
        } else {
            style[base.display] = SITE_FONTS[display].css;
            style[base.body] = SITE_FONTS[body].css;
        }
        theme = { ...theme, ...base.theme(seeds), display: SITE_FONTS[display].css, body: SITE_FONTS[body].css };
    }

    const fonts: SiteFontKey[] = base.display === base.body ? [body] : [display, body];
    const resolved: ResolvedDesign = { key: k, base: baseKey, style, fontHref: fontHref([...fonts, ...(base.fonts.extra ?? [])]), theme };
    cache.set(k, resolved);
    return resolved;
}

/** The second colour of a design, beside its main one (brass, terracotta, yellow…); null when it has only one. */
export function secondColour(key: string): string | null {
    const seeds: Seeds = { ...BASES[designBase(key)].seeds, ...TYPE_DESIGNS[key]?.colours };
    return seeds.amber ?? seeds.yellow ?? seeds.brass ?? seeds.terra ?? seeds.bronze ?? seeds.sand ?? null;
}

/** Main colours of a design: [dark, accent, light], for picker swatches. */
export function designColours(key: string): [string, string, string] {
    const t = resolveDesign(key).theme;
    return [t.head, t.accent, t.bg];
}

/** Every design key: the base layouts, then one per business type. */
export const SITE_DESIGN_KEYS: string[] = [...Object.keys(BASES), ...Object.keys(TYPE_DESIGNS)];
