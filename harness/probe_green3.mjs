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
  // ancestry of the huge .bar
  const bar = [...document.querySelectorAll('.bar')].find(b => b.getBoundingClientRect().width > 1000);
  if (!bar) return 'no wide bar';
  const chain = [];
  let el = bar;
  for (let i = 0; i < 6 && el; i++, el = el.parentElement) {
    const r = el.getBoundingClientRect(); const cs = getComputedStyle(el);
    chain.push({ tag: el.tagName, cls: (el.className||'').toString().slice(0,50), id: el.id,
      w: Math.round(r.width), h: Math.round(r.height), disp: cs.display, pos: cs.position, ov: cs.overflow });
  }
  return chain;
});
console.log(JSON.stringify(res, null, 1));
await browser.close(); process.exit(0);
