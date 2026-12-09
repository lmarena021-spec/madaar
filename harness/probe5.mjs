import puppeteer from 'puppeteer-core';
const browser = await puppeteer.launch({
  executablePath: '/tmp/chr/chromium', headless: true, protocolTimeout: 60000, timeout: 60000,
  env: { ...process.env, LD_LIBRARY_PATH: '/tmp/chr/libs/lib', FONTCONFIG_PATH: '/tmp/chr' },
  args: ['--no-sandbox','--disable-setuid-sandbox','--disable-dev-shm-usage','--disable-gpu','--use-gl=swiftshader','--single-process','--no-zygote','--no-first-run','--hide-scrollbars'],
});
const page = await browser.newPage();
await page.setViewport({ width: 1560, height: 900 });
await page.goto('file:///tmp/app_render/out/students.html', { waitUntil: 'load' });
await new Promise(r => setTimeout(r, 2000));
const res = await page.evaluate(() => {
  return [...document.querySelectorAll('.student-card')].map(c => {
    const cs = getComputedStyle(c);
    const r = c.getBoundingClientRect();
    return {
      h: +r.height.toFixed(1), y: Math.round(r.top),
      alignSelf: cs.alignSelf, height: cs.height, minH: cs.minHeight, maxH: cs.maxHeight,
      box: cs.boxSizing, d: c.dataset.d,
      rows: [...c.children].map(k => Math.round(k.getBoundingClientRect().height)),
    };
  });
});
console.log(JSON.stringify(res));
await browser.close(); process.exit(0);
