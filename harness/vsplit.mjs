import puppeteer from 'puppeteer-core';
const browser = await puppeteer.launch({
  executablePath: '/tmp/chr/chromium', headless: true, protocolTimeout: 60000, timeout: 60000,
  env: { ...process.env, LD_LIBRARY_PATH: '/tmp/chr/libs/lib', FONTCONFIG_PATH: '/tmp/chr' },
  args: ['--no-sandbox','--disable-setuid-sandbox','--disable-dev-shm-usage','--disable-gpu','--use-gl=swiftshader','--single-process','--no-zygote','--no-first-run','--hide-scrollbars'],
});
const [,, name, w, h, outPrefix, parts] = process.argv;
const page = await browser.newPage();
await page.setViewport({ width: +w, height: +h, deviceScaleFactor: 1 });
await page.goto('file:///tmp/app_render/out/' + name + '.html', { waitUntil: 'load' });
await new Promise(r => setTimeout(r, 700));
const full = await page.evaluate(() => document.documentElement.scrollHeight);
const n = +parts;
const step = Math.ceil(full / n);
for (let i = 0; i < n; i++) {
  await page.evaluate((y) => window.scrollTo(0, y), i * step);
  await new Promise(r => setTimeout(r, 300));
  await page.screenshot({ path: `/home/user/madaar/harness/shots/${outPrefix}-${i}.png` });
}
console.log('total', full, 'parts', n);
await browser.close(); process.exit(0);
