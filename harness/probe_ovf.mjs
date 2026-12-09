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
  const wide = [];
  for (const el of document.querySelectorAll('body *')) {
    const r = el.getBoundingClientRect();
    if (r.width > 0 && (r.right > window.innerWidth + 2 || r.left < -2)) {
      wide.push({ tag: el.tagName, cls: (el.className||'').toString().slice(0,40), l: Math.round(r.left), r: Math.round(r.right), w: Math.round(r.width) });
    }
  }
  return { scrollW: document.documentElement.scrollWidth, innerW: innerWidth, bodyW: document.body.scrollWidth, wide: wide.slice(0, 12) };
});
console.log(JSON.stringify(res, null, 1));
await browser.close(); process.exit(0);
