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
  const hits = [];
  for (const el of document.querySelectorAll('*')) {
    const r = el.getBoundingClientRect();
    const cs = getComputedStyle(el);
    const bg = cs.backgroundColor;
    const green = /rgba?\((?:1[0-9]{2}|2[0-9]{2}),\s*(?:1[5-9][0-9]),/.test(bg) || bg.includes('107, 136, 114');
    if (r.width > 700 && r.height > 150 && (green || cs.backgroundImage.includes('gradient'))) {
      hits.push({ tag: el.tagName, cls: (el.className||'').toString().slice(0,50), w: Math.round(r.width), h: Math.round(r.height), y: Math.round(r.y), bg, bgImg: cs.backgroundImage.slice(0,50), pos: cs.position });
    }
  }
  return hits.slice(0, 10);
});
console.log(JSON.stringify(res, null, 1));
await browser.close(); process.exit(0);
