import puppeteer from 'puppeteer-core';
const browser = await puppeteer.launch({
  executablePath: '/tmp/chr/chromium', headless: true, protocolTimeout: 60000, timeout: 60000,
  env: { ...process.env, LD_LIBRARY_PATH: '/tmp/chr/libs/lib', FONTCONFIG_PATH: '/tmp/chr' },
  args: ['--no-sandbox','--disable-setuid-sandbox','--disable-dev-shm-usage','--disable-gpu','--use-gl=swiftshader','--single-process','--no-zygote','--no-first-run','--hide-scrollbars'],
});
const page = await browser.newPage();
await page.setViewport({ width: 1560, height: 900 });
await page.goto('file:///tmp/app_render/out/student_home.html', { waitUntil: 'load' });
await new Promise(r => setTimeout(r, 800));
const res = await page.evaluate(() => {
  const t = document.querySelector('.s-task');
  const tr = t.getBoundingClientRect();
  return {
    task: { w: Math.round(tr.width), dir: getComputedStyle(t).direction, disp: getComputedStyle(t).display, fs: getComputedStyle(t).fontSize },
    kids: [...t.children].map(k => { const r = k.getBoundingClientRect(); const cs = getComputedStyle(k);
      return { cls: (k.className||'').toString().slice(0,20), w: Math.round(r.width), x: Math.round(r.x), flex: cs.flex, minW: cs.minWidth, disp: cs.display, align: cs.alignItems, just: cs.justifyContent, textAlign: cs.textAlign }; }),
  };
});
console.log(JSON.stringify(res, null, 1));
await browser.close(); process.exit(0);
