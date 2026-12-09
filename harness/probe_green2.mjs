import puppeteer from 'puppeteer-core';
const browser = await puppeteer.launch({
  executablePath: '/tmp/chr/chromium', headless: true, protocolTimeout: 60000, timeout: 60000,
  env: { ...process.env, LD_LIBRARY_PATH: '/tmp/chr/libs/lib', FONTCONFIG_PATH: '/tmp/chr' },
  args: ['--no-sandbox','--disable-setuid-sandbox','--disable-dev-shm-usage','--disable-gpu','--use-gl=swiftshader','--single-process','--no-zygote','--no-first-run','--hide-scrollbars'],
});
const page = await browser.newPage();
await page.setViewport({ width: 1560, height: 900 });
await page.goto('file:///tmp/app_render/out/student_home.html', { waitUntil: 'load' });
await new Promise(r => setTimeout(r, 900));
const res = await page.evaluate(() => {
  // what is painted at (700, 750)? walk the stack from that point
  const stack = document.elementsFromPoint(700, 760);
  return stack.slice(0, 6).map(el => {
    const r = el.getBoundingClientRect(); const cs = getComputedStyle(el);
    return { tag: el.tagName, cls: (el.className||'').toString().slice(0,44), w: Math.round(r.width), h: Math.round(r.height),
      bg: cs.backgroundColor, img: cs.backgroundImage.slice(0, 70), z: cs.zIndex, pos: cs.position };
  });
});
console.log(JSON.stringify(res, null, 1));
await browser.close(); process.exit(0);
