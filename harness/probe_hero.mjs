import puppeteer from 'puppeteer-core';
const browser = await puppeteer.launch({
  executablePath: '/tmp/chr/chromium', headless: true, protocolTimeout: 60000, timeout: 60000,
  env: { ...process.env, LD_LIBRARY_PATH: '/tmp/chr/libs/lib', FONTCONFIG_PATH: '/tmp/chr' },
  args: ['--no-sandbox','--disable-setuid-sandbox','--disable-dev-shm-usage','--disable-gpu','--use-gl=swiftshader','--single-process','--no-zygote','--no-first-run','--hide-scrollbars'],
});
const page = await browser.newPage();
await page.setViewport({ width: 1440, height: 900 });
await page.goto('file:///tmp/app_render/out/home.html', { waitUntil: 'load' });
await new Promise(r => setTimeout(r, 800));
const res = await page.evaluate(() => {
  const g = document.querySelector('.hero-grid');
  const gr = g.getBoundingClientRect();
  const pick = (sel) => { const e = document.querySelector(sel); if (!e) return null; const r = e.getBoundingClientRect(); const cs = getComputedStyle(e);
    return { l: Math.round(r.left), r: Math.round(r.right), w: Math.round(r.width), fs: cs.fontSize, lh: cs.lineHeight, dir: cs.direction, ws: cs.whiteSpace }; };
  return {
    grid: { l: Math.round(gr.left), r: Math.round(gr.right), w: Math.round(gr.width), cols: getComputedStyle(g).gridTemplateColumns, dir: getComputedStyle(g).direction },
    h1: pick('.display'), lead: pick('.hero-copy .lead'), container: pick('.hero .container'),
    copy: pick('.hero-copy'), visual: pick('.hero-visual'),
    h1text: document.querySelector('.display').innerHTML.slice(0, 120),
  };
});
console.log(JSON.stringify(res, null, 1));
await browser.close(); process.exit(0);
