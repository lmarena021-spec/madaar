import puppeteer from 'puppeteer-core';
const browser = await puppeteer.launch({
  executablePath: '/tmp/chr/chromium', headless: true, protocolTimeout: 60000, timeout: 60000,
  env: { ...process.env, LD_LIBRARY_PATH: '/tmp/chr/libs/lib', FONTCONFIG_PATH: '/tmp/chr' },
  args: ['--no-sandbox','--disable-setuid-sandbox','--disable-dev-shm-usage','--disable-gpu','--use-gl=swiftshader','--single-process','--no-zygote','--no-first-run','--hide-scrollbars'],
});
const page = await browser.newPage();
await page.setViewport({ width: 1440, height: 560 });
await page.goto('file:///tmp/app_render/out/students.html', { waitUntil: 'load' });
await new Promise(r => setTimeout(r, 800));
const res = await page.evaluate(() => {
  return [...document.querySelectorAll('.student-card')].map(c => {
    const r = c.getBoundingClientRect(); const cs = getComputedStyle(c);
    return { l: Math.round(r.left), w: Math.round(r.width), h: Math.round(r.height),
      bg: cs.backgroundImage.slice(0, 44), border: cs.borderColor, op: cs.opacity,
      beforeOp: getComputedStyle(c, '::before').opacity,
      transform: cs.transform, boxShadow: cs.boxShadow.slice(0, 40) };
  });
});
console.log(JSON.stringify(res, null, 1));
await browser.close(); process.exit(0);
