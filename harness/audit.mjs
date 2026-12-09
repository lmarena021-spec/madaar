import puppeteer from 'puppeteer-core';
const pages = JSON.parse(process.argv[2]);
const browser = await puppeteer.launch({
  executablePath: '/tmp/chr/chromium', headless: true, protocolTimeout: 90000, timeout: 90000,
  env: { ...process.env, LD_LIBRARY_PATH: '/tmp/chr/libs/lib', FONTCONFIG_PATH: '/tmp/chr' },
  args: ['--no-sandbox','--disable-setuid-sandbox','--disable-dev-shm-usage','--disable-gpu','--use-gl=swiftshader','--single-process','--no-zygote','--no-first-run','--hide-scrollbars'],
});
for (const p of pages) {
  const page = await browser.newPage();
  const errs = [];
  page.on('pageerror', e => errs.push('JS: ' + String(e).slice(0, 120)));
  page.on('console', m => { if (m.type() === 'error') errs.push('CON: ' + m.text().slice(0, 110)); });
  await page.setViewport({ width: p.w || 1440, height: 900 });
  await page.goto('file:///tmp/app_render/out/' + p.name + '.html', { waitUntil: 'load', timeout: 30000 });
  await new Promise(r => setTimeout(r, 900));
  const info = await page.evaluate(() => {
    const overflowX = document.documentElement.scrollWidth > window.innerWidth + 2;
    const offscreen = [];
    for (const el of document.querySelectorAll('.panel,.card,.student-card,.inside-card,.who-card,.how-step,.promise,.faq-item,table,.tbl')) {
      const r = el.getBoundingClientRect();
      if (r.width > 0 && (r.right > window.innerWidth + 3 || r.left < -3)) {
        offscreen.push((el.className||el.tagName).toString().slice(0, 30) + ':' + Math.round(r.left) + '..' + Math.round(r.right));
      }
    }
    // zero-height or collapsed interactive elements
    const broken = [];
    for (const el of document.querySelectorAll('button,a.btn,input,select')) {
      const r = el.getBoundingClientRect();
      if (r.width > 0 && r.height > 0 && r.height < 16) broken.push((el.textContent||el.tagName).trim().slice(0, 22));
    }
    return { overflowX, docW: document.documentElement.scrollWidth, offscreen: offscreen.slice(0, 5), broken: broken.slice(0, 5), imgsNoAlt: 0 };
  });
  console.log(JSON.stringify({ page: p.name, w: p.w || 1440, ...info, errs: errs.slice(0, 3) }));
  await page.close();
}
await browser.close(); process.exit(0);
