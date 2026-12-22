// Each website design's look in a few tokens, taken from the design's own CSS: used by the pages that sit beside a
// business website (review page, offer pages) so they look like the same business, and by the design picker swatches.
import type { SiteTemplateKey } from './site';

export interface SiteTheme {
    /** page background */
    bg: string;
    /** cards on the page */
    surface: string;
    ink: string;
    muted: string;
    line: string;
    /** main button */
    accent: string;
    onAccent: string;
    /** filled stars */
    star: string;
    /** header band */
    head: string;
    onHead: string;
    radius: number;
    display: string;
    body: string;
    /** headings in capitals (condensed display faces) */
    caps?: boolean;
    /** dark page: inputs and empty stars get lighter */
    dark?: boolean;
}

const DEVA = "'Noto Sans Devanagari'";

export const SITE_THEMES: Record<SiteTemplateKey, SiteTheme> = {
    rasoi: { bg: '#14231c', surface: '#1b2e25', ink: '#f4efe6', muted: '#b9c2b5', line: '#2a3f35', accent: '#e9b44c', onAccent: '#14231c', star: '#e9b44c', head: '#14231c', onHead: '#f4efe6', radius: 14, display: `'Bricolage Grotesque', ${DEVA}, system-ui, sans-serif`, body: `'Inter', ${DEVA}, system-ui, sans-serif`, dark: true },
    dukaan: { bg: '#f5f5f4', surface: '#ffffff', ink: '#111111', muted: '#57534e', line: '#e7e5e4', accent: '#e8553e', onAccent: '#ffffff', star: '#e8553e', head: '#111111', onHead: '#ffffff', radius: 0, display: `'Archivo', ${DEVA}, system-ui, sans-serif`, body: `'Archivo', ${DEVA}, system-ui, sans-serif` },
    circuit: { bg: '#0e1116', surface: '#161b22', ink: '#e6eaf2', muted: '#a3adbd', line: '#262d38', accent: '#4f8cff', onAccent: '#ffffff', star: '#4f8cff', head: '#0e1116', onHead: '#e6eaf2', radius: 12, display: `'Space Grotesk', ${DEVA}, system-ui, sans-serif`, body: `'Inter', ${DEVA}, system-ui, sans-serif`, dark: true },
    care: { bg: '#f4faf9', surface: '#ffffff', ink: '#0b2a27', muted: '#4b635f', line: '#dcebe8', accent: '#0f766e', onAccent: '#ffffff', star: '#0f766e', head: '#0b4f49', onHead: '#ffffff', radius: 16, display: `'Plus Jakarta Sans', ${DEVA}, system-ui, sans-serif`, body: `'Plus Jakarta Sans', ${DEVA}, system-ui, sans-serif` },
    glow: { bg: '#f7ece8', surface: '#fffaf8', ink: '#2b1426', muted: '#6b4a60', line: '#e3cfc8', accent: '#4a1d3f', onAccent: '#ffffff', star: '#b98a5e', head: '#4a1d3f', onHead: '#f7ece8', radius: 22, display: `'Playfair Display', ${DEVA}, Georgia, serif`, body: `'DM Sans', ${DEVA}, system-ui, sans-serif` },
    counsel: { bg: '#f5f6f8', surface: '#ffffff', ink: '#1b2a4a', muted: '#5b6780', line: '#e1e4ea', accent: '#1b2a4a', onAccent: '#ffffff', star: '#c58b2a', head: '#14203a', onHead: '#ffffff', radius: 6, display: `'IBM Plex Serif', ${DEVA}, Georgia, serif`, body: `'IBM Plex Sans', ${DEVA}, system-ui, sans-serif` },
    build: { bg: '#eceae6', surface: '#ffffff', ink: '#161616', muted: '#6b6862', line: '#cfcbc4', accent: '#f05a28', onAccent: '#ffffff', star: '#f05a28', head: '#161616', onHead: '#ffffff', radius: 0, display: `'Barlow Condensed', ${DEVA}, 'Arial Narrow', sans-serif`, body: `'Barlow', ${DEVA}, system-ui, sans-serif`, caps: true },
    vidya: { bg: '#eef2ff', surface: '#ffffff', ink: '#0f1e4a', muted: '#475489', line: '#e0e7ff', accent: '#1e3a8a', onAccent: '#ffffff', star: '#facc15', head: '#1e3a8a', onHead: '#ffffff', radius: 16, display: `'Lexend', ${DEVA}, system-ui, sans-serif`, body: `'Lexend', ${DEVA}, system-ui, sans-serif` },
    stay: { bg: '#f3ede2', surface: '#fbf8f3', ink: '#1f2a24', muted: '#5e6b63', line: '#ddd3c2', accent: '#1f3a2e', onAccent: '#ffffff', star: '#b5643c', head: '#1f3a2e', onHead: '#f3ede2', radius: 4, display: `'Marcellus', ${DEVA}, Georgia, serif`, body: `'Karla', ${DEVA}, system-ui, sans-serif` },
    garage: { bg: '#161616', surface: '#1f1f1f', ink: '#f2f2f2', muted: '#b3b3b3', line: '#2e2e2e', accent: '#ffc400', onAccent: '#161616', star: '#ffc400', head: '#161616', onHead: '#f2f2f2', radius: 4, display: `'Saira Condensed', ${DEVA}, sans-serif`, body: `'Saira', ${DEVA}, system-ui, sans-serif`, caps: true, dark: true },
    fit: { bg: '#0a0a0a', surface: '#141414', ink: '#ffffff', muted: '#a3a3a3', line: '#262626', accent: '#c6f432', onAccent: '#0a0a0a', star: '#c6f432', head: '#0a0a0a', onHead: '#ffffff', radius: 14, display: `'Anton', ${DEVA}, Impact, sans-serif`, body: `'Inter', ${DEVA}, system-ui, sans-serif`, caps: true, dark: true },
    kirana: { bg: '#fffdf5', surface: '#ffffff', ink: '#1a2e1f', muted: '#4d5e52', line: '#ece6d3', accent: '#166534', onAccent: '#ffffff', star: '#f59e0b', head: '#166534', onHead: '#ffffff', radius: 12, display: `'Figtree', ${DEVA}, system-ui, sans-serif`, body: `'Figtree', ${DEVA}, system-ui, sans-serif` },
    krishi: { bg: '#f4eedc', surface: '#fffdf6', ink: '#2a2215', muted: '#5e5442', line: '#e4dac0', accent: '#3f6212', onAccent: '#ffffff', star: '#b7791f', head: '#3f6212', onHead: '#fffdf6', radius: 10, display: `'Martel', ${DEVA}, Georgia, serif`, body: `'Hind', ${DEVA}, system-ui, sans-serif` },
    forge: { bg: '#f4f4f2', surface: '#ffffff', ink: '#111827', muted: '#4b5563', line: '#dcdcd8', accent: '#0047ff', onAccent: '#ffffff', star: '#0047ff', head: '#111827', onHead: '#ffffff', radius: 2, display: `'Inter Tight', ${DEVA}, system-ui, sans-serif`, body: `'Inter Tight', ${DEVA}, system-ui, sans-serif` },
};

/** Dikho's own plain look (no website design), coloured with the business's brand colour when it has one. */
export function dikhoTheme(brand?: string | null): SiteTheme {
    const accent = brand && /^#[0-9a-f]{6}$/i.test(brand) ? brand : '#0f172a';
    return { bg: '#f1f5f9', surface: '#ffffff', ink: '#0f172a', muted: '#475569', line: '#cbd5e1', accent, onAccent: readableOn(accent), star: '#f59e0b', head: '#ffffff', onHead: '#0f172a', radius: 14, display: `'Inter', ${DEVA}, system-ui, sans-serif`, body: `'Inter', ${DEVA}, system-ui, sans-serif` };
}

/** Black or white text, whichever reads better on the colour. */
export function readableOn(hex: string): string {
    const n = parseInt(hex.slice(1), 16);
    const [r, g, b] = [(n >> 16) & 255, (n >> 8) & 255, n & 255].map((v) => {
        const c = v / 255;
        return c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4;
    }) as [number, number, number];
    return 0.2126 * r + 0.7152 * g + 0.0722 * b > 0.4 ? '#0f172a' : '#ffffff';
}

/** CSS custom properties for a theme (prefix --t-). */
export function themeVars(theme: SiteTheme): Record<string, string> {
    return {
        '--t-bg': theme.bg,
        '--t-surface': theme.surface,
        '--t-ink': theme.ink,
        '--t-muted': theme.muted,
        '--t-line': theme.line,
        '--t-acc': theme.accent,
        '--t-on-acc': theme.onAccent,
        '--t-star': theme.star,
        '--t-head': theme.head,
        '--t-on-head': theme.onHead,
        '--t-radius': `${theme.radius}px`,
        '--t-display': theme.display,
        '--t-body': theme.body,
    };
}
