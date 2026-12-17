// Photo uploads are multipart, so they are streamed to Laravel as they are instead of going
// through the JSON relay in [...path].ts.
export default defineEventHandler((event) => {
    const config = useRuntimeConfig(event);
    const token = getCookie(event, TOKEN_COOKIE);
    return proxyRequest(event, `${config.apiBase}/media`, {
        headers: { Accept: 'application/json', 'Accept-Language': getCookie(event, 'dikho_lang') || 'en', ...(token ? { Authorization: `Bearer ${token}` } : {}) },
    });
});
