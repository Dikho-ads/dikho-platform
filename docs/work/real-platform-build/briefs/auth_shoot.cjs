// node auth_shoot.cjs <tag> <width> <path...> ; reuses state.json (signs in once)
const { chromium } = require('D:/Projects/dikho/CanvaToHTML/api/node_modules/playwright');
const fs = require('fs');
(async () => {
  const [tag, width, ...paths] = process.argv.slice(2);
  const base = 'http://localhost:3000';
  const browser = await chromium.launch({ channel: 'chrome' }).catch(() => chromium.launch());
  const opts = { viewport: { width: +width, height: +width < 600 ? 844 : 900 } };
  if (fs.existsSync('state.json')) opts.storageState = 'state.json';
  const ctx = await browser.newContext(opts);
  const page = await ctx.newPage();
  page.on('pageerror', e => console.log('PAGEERR', e.message));
  if (!opts.storageState) {
    const r = await (await page.request.post(base + '/api/auth/request-code', { data: { email: 'ramesh@saimobile.test', purpose: 'login' } })).json();
    const v = await page.request.post(base + '/api/auth/verify', { data: { email: 'ramesh@saimobile.test', purpose: 'login', code: r.debug_code } });
    console.log('verify', v.status());
    await ctx.storageState({ path: 'state.json' });
  }
  for (const p of paths) {
    await page.goto(base + '/' + p, { waitUntil: 'networkidle' });
    await page.waitForTimeout(1200);
    const name = `shots/${tag}_${p.replace(/[\/?=&]+/g, '_')}_${width}.png`;
    await page.screenshot({ path: name, fullPage: true });
    console.log('saved', name);
  }
  await browser.close();
})();
