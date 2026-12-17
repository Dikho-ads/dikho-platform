// QR code as an SVG image: GET /qr?text=<link>&size=<px>. Used by the Website page ("Show QR") and the
// feedback links (which send ?data=, accepted too). Text is capped at 500 characters; size 64-1024 px.
import { renderSVG } from 'uqr';

const MAX_TEXT = 500;

export default defineEventHandler((event) => {
    const query = getQuery(event);
    const raw = String(query.text ?? query.data ?? '').trim();
    if (!raw) throw createError({ statusCode: 400, statusMessage: 'Missing text' });
    if (raw.length > MAX_TEXT) throw createError({ statusCode: 414, statusMessage: `Text longer than ${MAX_TEXT} characters` });

    const size = Math.min(1024, Math.max(64, Number.parseInt(String(query.size ?? '320'), 10) || 320));
    const svg = renderSVG(raw, { ecc: 'M', border: 2, pixelSize: 10, blackColor: '#0F172A', whiteColor: '#FFFFFF' }).replace(
        '<svg ',
        `<svg width="${size}" height="${size}" shape-rendering="crispEdges" `,
    );

    setResponseHeaders(event, {
        'Content-Type': 'image/svg+xml; charset=utf-8',
        'Cache-Control': 'public, max-age=86400, immutable',
        'X-Content-Type-Options': 'nosniff',
    });
    return svg;
});
