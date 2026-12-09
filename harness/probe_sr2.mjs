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
  const cards = [...document.querySelectorAll('.student-grid > .student-card')].map(c => {
    const r = c.getBoundingClientRect();
    return { l: Math.round(r.left), r: Math.round(r.right), w: Math.round(r.width), y: Math.round(r.top) };
  });
  const cl = document.querySelector('.content');
  return { cards, contentW: Math.round(cl.getBoundingClientRect().width),
    contentPad: getComputedStyle(cl).padding,
    gridStyle: getComputedStyle(document.querySelector('.student-grid')).gridTemplateColumns,
    cls: cl.className };
});
console.log(JSON.stringify(res, null, 1));
await browser.close(); process.exit(0);
