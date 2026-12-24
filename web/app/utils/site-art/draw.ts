// Small drawing kit for the pictures of the business websites. Every picture is a 240×240 drawing that stands on y=220,
// lit from the top left: flat colour, then a lighter and a darker layer. No gradients with ids, so a picture can
// be shown many times on one page. `Ink` carries the design's own colours for packets, cloth and the like.
export interface Ink {
    /** the design's main colour */
    a: string;
    /** its second colour */
    b: string;
}
export type Drawing = (ink: Ink) => string;

const o = (v?: number) => (v === undefined ? '' : ` opacity="${v}"`);
export const p = (d: string, f: string, op?: number) => `<path d="${d}" fill="${f}"${o(op)}/>`;
export const c = (x: number, y: number, r: number, f: string, op?: number) => `<circle cx="${x}" cy="${y}" r="${r}" fill="${f}"${o(op)}/>`;
export const e = (x: number, y: number, rx: number, ry: number, f: string, op?: number) => `<ellipse cx="${x}" cy="${y}" rx="${rx}" ry="${ry}" fill="${f}"${o(op)}/>`;
export const r = (x: number, y: number, w: number, h: number, q: number, f: string, op?: number) => `<rect x="${x}" y="${y}" width="${w}" height="${h}" rx="${q}" fill="${f}"${o(op)}/>`;
/** a line */
export const l = (d: string, s: string, w: number, op?: number) => `<path d="${d}" fill="none" stroke="${s}" stroke-width="${w}" stroke-linecap="round" stroke-linejoin="round"${o(op)}/>`;
export const g = (t: string, ...x: string[]) => `<g transform="${t}">${x.join('')}</g>`;
/** the shadow a thing throws on the ground */
export const sh = (rx: number, x = 120, y = 219) => e(x, y, rx, 7, '#0b1020', 0.16);
export const many = <T>(list: T[], f: (v: T, i: number) => string) => list.map(f).join('');
export const W = '#ffffff';
export const K = '#0b1020';
