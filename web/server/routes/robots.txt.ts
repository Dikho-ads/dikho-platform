// /robots.txt: business websites, the blog and the public pages may be listed; the app, admin and design previews not.
export default defineEventHandler((event) => {
    const origin = getRequestURL(event).origin;
    setResponseHeaders(event, { 'Content-Type': 'text/plain; charset=utf-8', 'Cache-Control': 'public, max-age=86400' });
    return ['User-agent: *', 'Disallow: /app', 'Disallow: /admin', 'Disallow: /preview', 'Disallow: /setup', 'Allow: /', '', `Sitemap: ${origin}/sitemap.xml`, ''].join('\n');
});
