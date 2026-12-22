// /sitemap.xml: the pages search engines may list — the home page, pricing, the blog and every published business
// website (GET public/sitemap from Laravel). Cached for an hour.
type Row = { path: string; updated_at: string | null };

const esc = (s: string) => s.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');

export default defineEventHandler(async (event) => {
    const origin = getRequestURL(event).origin;
    const data = await laravel(event)<{ urls: Row[] }>('/public/sitemap').catch(() => ({ urls: [] as Row[] }));
    const rows: Row[] = [{ path: '/', updated_at: null }, { path: '/pricing', updated_at: null }, { path: '/blog', updated_at: null }, ...data.urls];
    const body = rows
        .map((r) => `  <url><loc>${esc(origin + r.path)}</loc>${r.updated_at ? `<lastmod>${esc(r.updated_at)}</lastmod>` : ''}</url>`)
        .join('\n');

    setResponseHeaders(event, { 'Content-Type': 'application/xml; charset=utf-8', 'Cache-Control': 'public, max-age=3600' });
    return `<?xml version="1.0" encoding="UTF-8"?>\n<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">\n${body}\n</urlset>\n`;
});
