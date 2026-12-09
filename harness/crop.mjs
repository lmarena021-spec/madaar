import puppeteer from 'puppeteer-core';
const browser = await puppeteer.launch({
  executablePath: '/tmp/chr/chromium', headless: true, protocolTimeout: 60000, timeout: 60000,
  env: { ...process.env, LD_LIBRARY_PATH: '/tmp/chr/libs/lib', FONTCONFIG_PATH: '/tmp/chr' },
  args: ['--no-sandbox','--disable-setuid-sandbox','--disable-dev-shm-usage','--disable-gpu','--use-gl=swiftshader','--single-process','--no-zygote','--no-first-run','--hide-scrollbars'],
});
const [,, name, y, h] = process.argv;
const page = await browser.newPage();
await page.setViewport({ width: 1440, height: 900, deviceScaleFactor: 1 });
await page.goto('file:///tmp/app_render/out/' + name + '.html', { waitUntil: 'load' });
await new Promise(r => setTimeout(r, 900));
await page.screenshot({ path: `/home/user/madaar/harness/shots/${name}-${y}.png`, clip: { x: 0, y: +y, width: 1440, height: +h } });
await browser.close(); process.exit(0);
