import puppeteer from 'puppeteer-core';
const browser = await puppeteer.launch({
  executablePath: '/tmp/chr/chromium', headless: true, protocolTimeout: 60000, timeout: 60000,
  env: { ...process.env, LD_LIBRARY_PATH: '/tmp/chr/libs/lib', FONTCONFIG_PATH: '/tmp/chr' },
  args: ['--no-sandbox','--disable-setuid-sandbox','--disable-dev-shm-usage','--disable-gpu','--use-gl=swiftshader','--single-process','--no-zygote','--no-first-run','--hide-scrollbars'],
});
const page = await browser.newPage();
await page.setViewport({ width: 1560, height: 900 });
await page.goto('file:///tmp/app_render/out/students.html', { waitUntil: 'load' });
await new Promise(r => setTimeout(r, 1500));
const res = await page.evaluate(() => {
  const c = document.querySelectorAll('.student-card')[0];
  const cr = c.getBoundingClientRect();
  const out = [];
  const walk = (el, depth) => {
    const cs = getComputedStyle(el);
    const r = el.getBoundingClientRect();
    out.push({ d: depth, cls: (el.className||'').toString().slice(0, 24), tag: el.tagName, top: +(r.top - cr.top).toFixed(1), h: +r.height.toFixed(1) });
    [...el.children].forEach(ch => walk(ch, depth + 1));
  };
  walk(c, 0);
  return out;
});
console.log(JSON.stringify(res, null, 0));
await browser.close(); process.exit(0);
