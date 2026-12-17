// GET /api/media is listed here because media.post.ts takes the exact path /api/media; the rest of /api/* is relayed by [...path].ts.
export default defineEventHandler((event) => relay(event, () => laravel(event)('/media', { method: 'GET', query: getQuery(event) })));
