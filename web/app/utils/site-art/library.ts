// All pictures by name. Used on the server only (server/routes/site-art), so visitors download one small SVG per picture.
import type { Drawing, Ink } from './draw';
import { FOOD } from './food';
import { GOODS } from './goods';
import { PEOPLE } from './people';
import { TRADE } from './trade';
import { BOXES } from './boxes';
import { sceneOf } from './match';

export const ART: Record<string, Drawing> = { ...FOOD, ...GOODS, ...PEOPLE, ...TRADE };

const svg = (x: number, y: number, w: number, h: number, body: string) => {
    const n = (v: number) => Math.round(v * 10) / 10;
    return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="${n(x)} ${n(y)} ${n(w)} ${n(h)}" width="${n(w)}" height="${n(h)}">${body}</svg>`;
};

/** One thing, cropped to a square around it, so every picture fills its tile equally. */
export function artSvg(name: string, ink: Ink): string | null {
    const draw = ART[name];
    if (!draw) return null;
    const [left, top, right, bottom] = BOXES[name] ?? [0, 0, 240, 240];
    const side = Math.max(right - left, bottom - top) + 4;
    return svg((left + right - side) / 2, (top + bottom - side) / 2, side, side, draw(ink));
}

/** The big picture of a business type: its main thing, a smaller one behind it on the right, another in front on the left. */
export function sceneSvg(type: string, ink: Ink): string {
    const [main, back, front] = sceneOf(type).filter((name) => ART[name]);
    const FLOOR = 440;
    const parts: { z: number; body: string }[] = [];
    let [minX, minY, maxX] = [0, 0, 0];
    /** Puts a thing on the floor with its left (or right) edge at x, `size` tall or wide at most. Gives back its edges. */
    const put = (name: string, x: number, from: 'left' | 'right' | 'middle', drop: number, size: { w: number; h: number }, z: number, colours: Ink): [number, number] => {
        const [l, t, r, b] = BOXES[name] ?? [0, 0, 240, 240];
        const k = Math.min(size.w / (r - l), size.h / (b - t));
        const start = from === 'left' ? x : from === 'right' ? x - (r - l) * k : x - ((r - l) * k) / 2;
        parts.push({ z, body: `<g transform="translate(${(start - l * k).toFixed(1)} ${(FLOOR + drop - b * k).toFixed(1)}) scale(${k.toFixed(3)})">${ART[name]!(colours)}</g>` });
        const end = start + (r - l) * k;
        minX = Math.min(minX, start);
        maxX = Math.max(maxX, end);
        minY = Math.min(minY, FLOOR + drop - (b - t) * k);
        return [start, end];
    };
    const other: Ink = { a: ink.b, b: ink.a };
    minX = maxX = 300;
    minY = FLOOR;
    const [left, right] = put(main!, 300, 'middle', 0, { w: 440, h: 420 }, 1, ink);
    const wide = right - left;
    if (back) put(back, right - Math.min(60, wide * 0.18), 'left', -24, { w: 210, h: 270 }, 0, other);
    if (front) put(front, left + Math.min(56, wide * 0.16), 'right', 18, { w: 170, h: 190 }, 2, other);
    return svg(minX - 6, minY - 6, maxX - minX + 12, FLOOR + 18 - minY + 12, parts.sort((x, y) => x.z - y.z).map((x) => x.body).join(''));
}
