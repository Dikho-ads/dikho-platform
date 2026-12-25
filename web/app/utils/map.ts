// The sums behind the map in the Website editor: where a place is on the square picture of the world (0–1 both ways),
// how many metres one pixel is, and how far two places are from each other.

export type Point = { lat: number; lng: number };

export const TILE = 256;
export const MAX_ZOOM = 19;
/** India from Kashmir to Kanyakumari, before anything is known. */
export const INDIA: Point & { zoom: number } = { lat: 22.8, lng: 80.2, zoom: 4 };

export function toWorld({ lat, lng }: Point): { x: number; y: number } {
    const s = Math.sin((Math.max(-85, Math.min(85, lat)) * Math.PI) / 180);
    return { x: (lng + 180) / 360, y: 0.5 - Math.log((1 + s) / (1 - s)) / (4 * Math.PI) };
}

export function fromWorld(x: number, y: number): Point {
    const round = (n: number) => Math.round(n * 1e6) / 1e6;
    return { lat: round((Math.atan(Math.sinh(Math.PI * (1 - 2 * y))) * 180) / Math.PI), lng: round(x * 360 - 180) };
}

export const metresPerPixel = (lat: number, zoom: number) => (156543.03392 * Math.cos((lat * Math.PI) / 180)) / 2 ** zoom;

export function metresBetween(a: Point, b: Point): number {
    const rad = Math.PI / 180;
    const h = Math.sin(((b.lat - a.lat) * rad) / 2) ** 2 + Math.cos(a.lat * rad) * Math.cos(b.lat * rad) * Math.sin(((b.lng - a.lng) * rad) / 2) ** 2;
    return 12742000 * Math.asin(Math.sqrt(h));
}

/** Indian pincodes start with the district: when those three figures differ, the pin and the address are far apart. */
export function otherDistrict(a?: string | null, b?: string | null): boolean {
    return !!a && !!b && /^\d{6}$/.test(a) && /^\d{6}$/.test(b) && a.slice(0, 3) !== b.slice(0, 3);
}
