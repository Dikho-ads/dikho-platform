// What a website shows, worked out from the business's data: the first words, and a photo for each place on the page. The
// owner's own photos always come first. Until there are some, licensed photos of the same kind of thing stand in (see
// site-photos), never as "our photos": the gallery only shows what the owner uploaded.
import { siteHero } from './site-hooks';
import type { PublicSite } from './site';
import { STANDIN, THINGS, TYPE_PHOTOS, photoOf, type SitePhotoView } from './site-photos';
import { GROUP_TYPE, thingFor } from './site-photos/match';

export type { SitePhotoView } from './site-photos';

const ownPhoto = (url: string, alt: string): SitePhotoView => ({ src: url, srcset: undefined, alt, own: true });

export function siteShow(site: PublicSite) {
    const type = TYPE_PHOTOS[site.type.key] ? site.type.key : (GROUP_TYPE[site.type.group] ?? 'other');
    const owners = [
        ...(site.cover_url ? [ownPhoto(site.cover_url, site.name)] : []),
        ...site.gallery.map((g) => ownPhoto(g.url, g.caption || site.name)),
    ].filter((p, i, all) => all.findIndex((x) => x.src === p.src) === i);
    const standIns = (TYPE_PHOTOS[type] ?? TYPE_PHOTOS.other!).map(photoOf);

    /** Photos for the big places on the page, best first; owner photos fill them before stand-ins do. */
    const photos = [...owners, ...standIns.filter((_, i) => i >= owners.length || owners.length === 0)];

    /** The next photo of that kind of thing that is not already in the list; none when they are used up. */
    const things = (items: { name: string; category?: string | null; image_url?: string | null }[]) => {
        const used = new Set<string>();
        return items.map((x) => {
            if (x.image_url) return ownPhoto(x.image_url, x.name);
            const id = (THINGS[thingFor(x.name, site.type.key, site.type.group, x.category) ?? ''] ?? '').split(' ').find((k) => k && !used.has(k));
            if (!id) return null;
            used.add(id);
            return photoOf(id);
        });
    };

    return { hero: siteHero(site), photos, products: things(site.products), services: things(site.services), standIn: owners.length === 0 && STANDIN };
}
export type SiteShow = ReturnType<typeof siteShow>;
