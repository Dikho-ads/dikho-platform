// Files on Laravel's public disk (finished designs), served through the Nuxt server like the API.
export default defineEventHandler((event) => {
    const origin = new URL(useRuntimeConfig(event).apiBase).origin;
    const path = String(event.context.params?.path || '')
        .split('/')
        .filter((part) => part && part !== '..')
        .map(encodeURIComponent)
        .join('/');
    return proxyRequest(event, `${origin}/storage/${path}`);
});
