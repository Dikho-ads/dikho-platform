// What a website template shows, worked out from the business's data: the first words, the big picture, and the picture
// of every product and service. Owner photos always win; drawings (site-art) stand in until there are some.
import { mix, resolveDesign, secondColour } from './site-designs';
import { GROUP_TYPE, SCENES, artFor } from './site-art/match';
import { siteHero } from './site-hooks';
import type { PublicSite } from './site';

/** Raise when drawings change: browsers keep them for a year. */
const ART_VERSION = 1;

/** Two drawings of the same kind of thing: a shelf of ten phones should not be one phone ten times. */
const ALIKE: Record<string, string> = { phone: 'phones', phones: 'phone', laptop: 'desktop', dress: 'saree', necklace: 'bangles', sofa: 'chair', plant: 'flower', car: 'keys', tyre: 'wrench' };

export type SiteStageView =
    | { mode: 'photo'; photos: { url: string; caption: string | null }[] }
    | { mode: 'scene'; url: string };

function hue(hex: string): number {
    const n = parseInt(hex.slice(1), 16);
    const [r, g, b] = [(n >> 16) & 255, (n >> 8) & 255, n & 255].map((v) => v / 255) as [number, number, number];
    const max = Math.max(r, g, b);
    const d = max - Math.min(r, g, b);
    if (!d) return 0;
    const h = max === r ? ((g - b) / d) % 6 : max === g ? (b - r) / d + 2 : (r - g) / d + 4;
    return (h * 60 + 360) % 360;
}

/** The two colours of a design's drawings: its main colour, and one that stands apart from it. */
export function siteInk(template: string): { a: string; b: string } {
    const a = resolveDesign(template).theme.accent;
    const second = secondColour(template);
    const d = second ? Math.abs(hue(a) - hue(second)) : 0;
    if (second && Math.min(d, 360 - d) > 28) return { a, b: second };
    const warm = hue(a) < 70 || hue(a) > 330;
    return { a, b: warm && !second ? '#2c7da0' : '#ffb13d' };
}

/** `stageInk`: other colours for the big picture, for a template that puts it on a block of the design's own colour. */
export function useSiteShow(site: () => PublicSite, stageInk?: (ink: { a: string; b: string }) => { a: string; b: string }) {
    const ink = computed(() => siteInk(site().template));
    const art = (name: string, c = ink.value) => `/site-art/${name}.svg?c=${c.a.slice(1)}.${c.b.slice(1)}&v=${ART_VERSION}`;
    const type = computed(() => (SCENES[site().type.key] ? site().type.key : (GROUP_TYPE[site().type.group] ?? 'other')));

    /** Products always get their own thing. Services are often vague, so a repeated picture gives way to another of the type's. */
    function arts(items: { name: string; category?: string | null }[], vary: boolean): string[] {
        const own = SCENES[type.value]!;
        const seen: string[] = [];
        return items.map((x, i) => {
            const match = artFor(x.name, type.value, site().type.group, i, x.category);
            let name = match.art;
            if (vary && !match.sure && seen.slice(-2).includes(name)) name = own.find((o) => !seen.includes(o)) ?? name;
            if (!vary && name === seen.at(-1) && ALIKE[name]) name = ALIKE[name]!;
            seen.push(name);
            return art(name);
        });
    }

    /** The first photo is the biggest one: cover, then the gallery, then products. */
    const stage = computed<SiteStageView>(() => {
        const s = site();
        const photos = [
            ...(s.cover_url ? [{ url: s.cover_url, caption: null }] : []),
            ...s.gallery.map((g) => ({ url: g.url, caption: g.caption })),
            ...s.products.filter((p) => p.image_url).map((p) => ({ url: p.image_url!, caption: p.name })),
        ].filter((p, i, all) => all.findIndex((x) => x.url === p.url) === i);
        return photos.length ? { mode: 'photo', photos: photos.slice(0, 3) } : { mode: 'scene', url: art(`scene-${type.value}`, stageInk?.(ink.value) ?? ink.value) };
    });

    return reactive({
        hero: computed(() => siteHero(site())),
        stage,
        art,
        /** The three things of the scene, one by one, for a template that frames them apart. */
        trio: computed(() => SCENES[type.value]!.slice(0, 3).map((name) => art(name))),
        /** Colours for the tiles behind drawings: set on the template's root. */
        vars: computed(() => ({
            '--sa-1': mix(ink.value.a, '#ffffff', 0.86),
            '--sa-2': mix(ink.value.b, '#ffffff', 0.82),
            '--sa-3': mix(ink.value.a, '#ffffff', 0.93),
            '--sa-a': ink.value.a,
            '--sa-b': ink.value.b,
        })),
        /** Drawings for the products and services, in their order (used where there is no photo). */
        products: computed(() => arts(site().products, false)),
        services: computed(() => arts(site().services, true)),
    });
}
