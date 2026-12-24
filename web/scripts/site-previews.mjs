// Pictures for the website design picker, as each design looks on a phone:
// - every base layout (template) with every kind of business (group): layouts are style only, so the picker shows
//   them with the owner's own kind of business. Writes public/images/site-designs/<template>-<group>.jpg.
// - every business type's own design with that type: public/images/site-designs/<type>.jpg.
// - the same at the height of a real phone, for the landing page: public/images/site-designs/phone/<type>.jpg.
//
//   npm run dev                      (in another terminal)
//   npx -y playwright@1 install chromium
//   node scripts/site-previews.mjs   [--base http://localhost:3000] [--only fit,rasoi,dental] [--layouts] [--types] [--phones]
//
// 312×416 JPEGs (phones: 312×676). FONTS_DIR=<node_modules/@fontsource> serves the fonts from disk when Google Fonts cannot be reached.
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
const picked = ['--layouts', '--types', '--phones'].some((f) => process.argv.includes(f));
const doLayouts = !picked || process.argv.includes('--layouts');
const doTypes = !picked || process.argv.includes('--types');
const doPhones = !picked || process.argv.includes('--phones');
// Business types with their group and English label, from config/business.php.
const config = readFileSync(join(root, '../config/business.php'), 'utf8');
const TYPES = [...config.matchAll(/^\s+'([a-z_]+)' => \['group' => '([a-z_]+)', 'label' => \['en' => (?:'([^']+)'|"([^"]+)")/gm)].map((m) => ({ key: m[1], group: m[2], label: m[3] ?? m[4] }));
const out = join(root, 'public/images/site-designs');
mkdirSync(join(out, 'phone'), { recursive: true });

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

const shoot = async (url, file) => {
    await page.goto(url, { waitUntil: 'load' });
    await page.evaluate(() => document.fonts.ready);
    await page.waitForTimeout(2000);
    await page.screenshot({ path: join(out, file), type: 'jpeg', quality: 70 });
    process.stdout.write('.');
};

for (const type of doTypes ? TYPES.filter((t) => !only.length || only.includes(t.key)) : []) {
    await shoot(`${base}/preview/${type.key}?group=${type.group}&type=${type.key}&label=${encodeURIComponent(type.label)}`, `${type.key}.jpg`);
}
if (doTypes) console.log(' types');

if (doPhones) {
    await page.setViewportSize({ width: 390, height: 845 });
    for (const type of TYPES.filter((t) => !only.length || only.includes(t.key))) {
        await shoot(`${base}/preview/${type.key}?group=${type.group}&type=${type.key}&label=${encodeURIComponent(type.label)}`, `phone/${type.key}.jpg`);
    }
    await page.setViewportSize({ width: 390, height: 520 });
    console.log(' phones');
}

for (const template of doLayouts ? TEMPLATES.filter((t) => !only.length || only.includes(t)) : []) {
    for (const group of GROUPS) {
        await shoot(`${base}/preview/${template}?group=${group}`, `${template}-${group}.jpg`);
    }
    console.log(` ${template}`);
}
await browser.close();
