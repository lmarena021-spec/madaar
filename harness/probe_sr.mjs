import puppeteer from 'puppeteer-core';
const browser = await puppeteer.launch({
  executablePath: '/tmp/chr/chromium', headless: true, protocolTimeout: 60000, timeout: 60000,
  env: { ...process.env, LD_LIBRARY_PATH: '/tmp/chr/libs/lib', FONTCONFIG_PATH: '/tmp/chr' },
  args: ['--no-sandbox','--disable-setuid-sandbox','--disable-dev-shm-usage','--disable-gpu','--use-gl=swiftshader','--single-process','--no-zygote','--no-first-run','--hide-scrollbars'],
});
const page = await browser.newPage();
await page.setViewport({ width: 1440, height: 600 });
await page.goto('file:///tmp/app_render/out/reports.html', { waitUntil: 'load' });
await new Promise(r => setTimeout(r, 700));
const res = await page.evaluate(() => {
  const g = document.querySelector('.student-grid');
  const gr = g.getBoundingClientRect(); const gcs = getComputedStyle(g);
  const chain = [];
  let el = g;
  for (let i = 0; i < 4 && el; i++, el = el.parentElement) {
    const r = el.getBoundingClientRect(); const cs = getComputedStyle(el);
    chain.push({ tag: el.tagName, cls: (el.className||'').toString().slice(0,34), l: Math.round(r.left), r: Math.round(r.right), w: Math.round(r.width), disp: cs.display, flex: cs.flex, gridCol: cs.gridColumn, mw: cs.maxWidth, ml: cs.marginLeft, mr: cs.marginRight });
  }
  return { grid: { l: Math.round(gr.left), r: Math.round(gr.right), w: Math.round(gr.width), cols: gcs.gridTemplateColumns, dir: gcs.direction }, chain };
});
console.log(JSON.stringify(res, null, 1));
await browser.close(); process.exit(0);
