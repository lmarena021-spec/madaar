import puppeteer from 'puppeteer-core';
const browser = await puppeteer.launch({
  executablePath: '/tmp/chr/chromium', headless: true, protocolTimeout: 60000, timeout: 60000,
  env: { ...process.env, LD_LIBRARY_PATH: '/tmp/chr/libs/lib', FONTCONFIG_PATH: '/tmp/chr' },
  args: ['--no-sandbox','--disable-setuid-sandbox','--disable-dev-shm-usage','--disable-gpu','--use-gl=swiftshader','--single-process','--no-zygote','--no-first-run','--hide-scrollbars'],
});
const page = await browser.newPage();
await page.setViewport({ width: 1200, height: 800 });
await page.goto('file:///tmp/app_render/out/students.html', { waitUntil: 'load' });
await new Promise(r => setTimeout(r, 900));
// find last card tooltip near the right screen edge
const targets = await page.evaluate(() => {
  return [...document.querySelectorAll('[data-tip]')].slice(0, 6).map(el => {
    const r = el.getBoundingClientRect();
    return { tip: el.dataset.tip, x: Math.round(r.x), y: Math.round(r.y), w: Math.round(r.width), cls: el.className.toString().slice(0,26) };
  });
});
console.log(JSON.stringify(targets, null, 1));
// hover the rightmost one
const idx = await page.evaluate(() => {
  const els = [...document.querySelectorAll('[data-tip]')];
  let best = 0, bx = -1;
  els.forEach((e, i) => { const x = e.getBoundingClientRect().x; if (x > bx) { bx = x; best = i; } });
  return best;
});
await page.hover(`[data-tip]:nth-of-type(1)`).catch(()=>{});
const el = (await page.$$('[data-tip]'))[idx];
await el.hover();
await new Promise(r => setTimeout(r, 300));
await page.screenshot({ path: '/home/user/madaar/harness/shots/tip.png' });
console.log('hovered idx', idx);
await browser.close(); process.exit(0);
