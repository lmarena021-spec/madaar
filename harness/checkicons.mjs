import puppeteer from 'puppeteer-core';
const browser = await puppeteer.launch({
  executablePath: '/tmp/chr/chromium', headless: true, protocolTimeout: 60000, timeout: 60000,
  env: { ...process.env, LD_LIBRARY_PATH: '/tmp/chr/libs/lib', FONTCONFIG_PATH: '/tmp/chr' },
  args: ['--no-sandbox','--disable-setuid-sandbox','--disable-dev-shm-usage','--disable-gpu','--use-gl=swiftshader','--single-process','--no-zygote','--no-first-run','--hide-scrollbars','--allow-file-access-from-files'],
});
const page = await browser.newPage();
const errs = [];
page.on('pageerror', e => errs.push(String(e).slice(0, 120)));
await page.setViewport({ width: 1440, height: 900 });
await page.goto('file:///tmp/app_render/out/students.html', { waitUntil: 'load' });
await new Promise(r => setTimeout(r, 900));
const res = await page.evaluate(() => ({
  hasPaths: typeof window.MADAR_ICON_PATHS === 'object' && Object.keys(window.MADAR_ICON_PATHS || {}).length,
  hasMI: typeof window.MI === 'function',
  miResult: window.MI ? window.MI('check', 16).slice(0, 40) : null,
  svgCount: document.querySelectorAll('svg').length,
}));
console.log(JSON.stringify(res), 'errors:', errs.length ? errs : 'none');
await browser.close(); process.exit(0);
