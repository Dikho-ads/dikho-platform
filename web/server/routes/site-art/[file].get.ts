// Pictures of the website templates, in the colours of the design: GET /site-art/<name>.svg?c=<hex>.<hex>, and
// /site-art/scene-<business type>.svg for the big one at the top. Drawn in code (app/utils/site-art); a business's own
// photos always come before them. The address holds everything that changes the picture, so browsers keep it for good.
import { ART, artSvg, sceneSvg } from '../../../app/utils/site-art/library';
import { SCENES } from '../../../app/utils/site-art/match';

const HEX = /^[0-9a-f]{6}$/i;

export default defineEventHandler((event) => {
    const file = String(getRouterParam(event, 'file') ?? '').replace(/\.svg$/, '');
    const [a, b] = String(getQuery(event).c ?? '').split('.');
    const ink = { a: `#${HEX.test(a ?? '') ? a : '2a35ff'}`, b: `#${HEX.test(b ?? '') ? b : 'ffb13d'}` };

    const type = file.startsWith('scene-') ? file.slice(6) : null;
    const svg = type ? (Object.hasOwn(SCENES, type) ? sceneSvg(type, ink) : null) : Object.hasOwn(ART, file) ? artSvg(file, ink) : null;
    if (!svg) throw createError({ statusCode: 404, statusMessage: 'No such picture' });

    setResponseHeaders(event, {
        'Content-Type': 'image/svg+xml; charset=utf-8',
        'Cache-Control': 'public, max-age=31536000, immutable',
        'X-Content-Type-Options': 'nosniff',
    });
    return svg;
});
