// node shoot.cjs <outdir> <scale> <email|-> <name=url[@maxH]> [...]
//   url may end with "#click:<selector>" to open a modal (viewport shot)
//   "@maxH" (after url or selector) caps a full-page shot at maxH CSS px
const { chromium } = require('playwright');
(async () => {
  const [outDir, scale, email, ...shots] = process.argv.slice(2);
  const browser = await chromium.launch();
  const ctx = await browser.newContext({ viewport: { width: 1366, height: 820 }, deviceScaleFactor: +scale });
  const page = await ctx.newPage();
  const base = 'http://127.0.0.1:8000';
  if (email !== '-') {
    await page.goto(base + '/login');
    await page.fill('#email', email); await page.fill('#password', 'password123');
    await Promise.all([page.waitForNavigation(), page.click('button[type=submit]')]);
  }
  for (const s of shots) {
    const [name, rest0] = s.split(/=(.+)/);
    let rest = rest0, maxH = null;
    const m = rest.match(/@(\d+)$/);
    if (m) { maxH = +m[1]; rest = rest.slice(0, -m[0].length); }
    const [url, action] = rest.split('#click:');
    await page.goto(base + url, { waitUntil: 'networkidle' });
    await page.waitForTimeout(400);
    const type = outDir.includes('final') ? 'jpeg' : 'png';
    const opts = { path: `${outDir}/${name}.${type}`, fullPage: true, ...(type === 'jpeg' ? { quality: 88 } : {}) };
    if (action) { await page.click(action); await page.waitForTimeout(500); opts.fullPage = false; }
    else if (maxH) {
      const h = await page.evaluate(() => document.documentElement.scrollHeight);
      opts.clip = { x: 0, y: 0, width: 1366, height: Math.min(maxH, h) };
    }
    await page.screenshot(opts);
    console.log('shot', name, page.url());
  }
  await browser.close();
})();
