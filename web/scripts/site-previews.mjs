// Pictures for the website design picker: every design (template) with every kind of business (group), as it looks on
// a phone. Templates are style only, so the picker shows each design with the owner's own kind of business.
//
//   npm run dev                      (in another terminal)
//   npx -y playwright@1 install chromium
//   node scripts/site-previews.mjs   [--base http://localhost:3000] [--only fit,rasoi]
//
// Writes public/images/site-designs/<template>-<group>.jpg (312×416). FONTS_DIR=<node_modules/@fontsource> serves the
// template fonts from disk when Google Fonts cannot be reached.
import { chromium } from 'playwright';
import { mkdirSync, readFileSync, existsSync, readdirSync } from 'node:fs';
import { join, dirname } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = join(dirname(fileURLToPath(import.meta.url)), '..');
const arg = (name, fallback) => {
    const i = process.argv.indexOf(`--${name}`);
    return i > 0 ? process.argv[i + 1] : fallback;
};
const base = arg('base', 'http://localhost:3000');
const TEMPLATES = ['rasoi', 'dukaan', 'circuit', 'care', 'glow', 'counsel', 'build', 'vidya', 'stay', 'garage', 'fit', 'kirana', 'krishi', 'forge'];
const GROUPS = ['food', 'grocery', 'electronics', 'retail', 'beauty', 'health', 'education', 'fitness', 'auto', 'hospitality', 'construction', 'services', 'agriculture', 'industrial'];
const only = arg('only', '').split(',').filter(Boolean);
const out = join(root, 'public/images/site-designs');
mkdirSync(out, { recursive: true });

/** Google Fonts CSS from @fontsource packages on disk (latin + devanagari), for machines without Google Fonts. */
function localFontCss(familyQuery) {
    const dir = process.env.FONTS_DIR;
    const families = [...familyQuery.matchAll(/family=([^:&]+)/g)].map((m) => decodeURIComponent(m[1]).replace(/\+/g, ' '));
    let css = '';
    for (const family of families) {
        const pkg = join(dir, family.toLowerCase().replace(/\s+/g, '-'));
        if (!existsSync(pkg)) continue;
        for (const file of readdirSync(pkg).filter((f) => /^\d{3}(-italic)?\.css$/.test(f))) {
            css += readFileSync(join(pkg, file), 'utf8').replace(/url\(\.\/files\//g, `url(http://fonts.local/${family.toLowerCase().replace(/\s+/g, '-')}/files/`);
        }
    }
    return css;
}

const browser = await chromium.launch(process.env.CHROMIUM_PATH ? { executablePath: process.env.CHROMIUM_PATH } : {});
const page = await browser.newPage({ viewport: { width: 390, height: 520 }, deviceScaleFactor: 0.8 });
if (process.env.FONTS_DIR) {
    await page.route('https://fonts.googleapis.com/**', (route) => route.fulfill({ contentType: 'text/css', body: localFontCss(route.request().url()) }));
    await page.route('http://fonts.local/**', (route) => {
        const path = join(process.env.FONTS_DIR, new URL(route.request().url()).pathname);
        return existsSync(path) ? route.fulfill({ body: readFileSync(path), contentType: 'font/woff2' }) : route.fulfill({ status: 404 });
    });
}
await page.route(/openstreetmap|tile\./, (route) => route.fulfill({ status: 204 }));

for (const template of TEMPLATES.filter((t) => !only.length || only.includes(t))) {
    for (const group of GROUPS) {
        await page.goto(`${base}/preview/${template}?group=${group}`, { waitUntil: 'load' });
        await page.evaluate(() => document.fonts.ready);
        await page.waitForTimeout(400);
        await page.screenshot({ path: join(out, `${template}-${group}.jpg`), type: 'jpeg', quality: 70 });
        process.stdout.write('.');
    }
    console.log(` ${template}`);
}
await browser.close();
