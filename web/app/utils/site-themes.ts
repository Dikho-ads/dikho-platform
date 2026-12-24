// Each website design's look in a few tokens, taken from the design's own CSS: used by the pages that sit beside a
// business website (review page, offer pages) so they look like the same business, and by the design picker swatches.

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
