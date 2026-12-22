// The IndexNow key file: search engines fetch it to check that pings about this site's addresses come from us
// (PingSearchEngines in the Laravel API). 404 until NUXT_INDEXNOW_KEY is set.
export default defineEventHandler((event) => {
    const key = String(useRuntimeConfig(event).indexnowKey || '');
    if (!/^[A-Za-z0-9-]{8,128}$/.test(key)) {
        throw createError({ statusCode: 404 });
    }
    setHeader(event, 'Content-Type', 'text/plain; charset=utf-8');
    setHeader(event, 'Cache-Control', 'public, max-age=86400');
    return key;
});
