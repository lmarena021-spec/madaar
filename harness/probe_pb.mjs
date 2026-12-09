import puppeteer from 'puppeteer-core';
const browser = await puppeteer.launch({
  executablePath: '/tmp/chr/chromium', headless: true, protocolTimeout: 60000, timeout: 60000,
  env: { ...process.env, LD_LIBRARY_PATH: '/tmp/chr/libs/lib', FONTCONFIG_PATH: '/tmp/chr' },
  args: ['--no-sandbox','--disable-setuid-sandbox','--disable-dev-shm-usage','--disable-gpu','--use-gl=swiftshader','--single-process','--no-zygote','--no-first-run','--hide-scrollbars'],
});
const page = await browser.newPage();
await page.setViewport({ width: 1440, height: 900 });
await page.goto('file:///tmp/app_render/out/home.html', { waitUntil: 'load' });
await new Promise(r => setTimeout(r, 700));
const res = await page.evaluate(() => {
  const b = document.querySelector('.problem-band');
  const cs = getComputedStyle(b);
  const kids = [...b.children].map(k => { const r = k.getBoundingClientRect(); const c = getComputedStyle(k);
    return { cls: k.className, l: Math.round(r.left), w: Math.round(r.width), disp: c.display, gc: c.gridColumn, mw: c.minWidth, pos: c.position }; });
  const r = b.getBoundingClientRect();
  return { band: { l: Math.round(r.left), w: Math.round(r.width), cols: cs.gridTemplateColumns, dir: cs.direction, disp: cs.display }, kids,
    parent: { cls: b.parentElement.className, w: Math.round(b.parentElement.getBoundingClientRect().width) } };
});
console.log(JSON.stringify(res, null, 1));
await browser.close(); process.exit(0);
