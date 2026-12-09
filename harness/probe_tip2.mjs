import puppeteer from 'puppeteer-core';
const browser = await puppeteer.launch({
  executablePath: '/tmp/chr/chromium', headless: true, protocolTimeout: 60000, timeout: 60000,
  env: { ...process.env, LD_LIBRARY_PATH: '/tmp/chr/libs/lib', FONTCONFIG_PATH: '/tmp/chr' },
  args: ['--no-sandbox','--disable-setuid-sandbox','--disable-dev-shm-usage','--disable-gpu','--use-gl=swiftshader','--single-process','--no-zygote','--no-first-run','--hide-scrollbars'],
});
const page = await browser.newPage();
await page.setViewport({ width: 1000, height: 700 });
await page.goto('file:///tmp/app_render/out/students.html', { waitUntil: 'load' });
await new Promise(r => setTimeout(r, 900));
const els = await page.$$('[data-tip]');
let worst = null, idxs = [];
for (let i = 0; i < els.length && i < 22; i++) {
  const box = await els[i].boundingBox();
  if (!box) continue;
  await els[i].hover();
  await new Promise(r => setTimeout(r, 320));
  const info = await page.evaluate(() => {
    const t = document.querySelector('.mt-tip');
    if (!t || !t.classList.contains('is-on')) return null;
    const r = t.getBoundingClientRect();
    const cs = getComputedStyle(t);
    return { on: true, l: Math.round(r.left), t: Math.round(r.top), r: Math.round(r.right), b: Math.round(r.bottom),
      w: Math.round(r.width), h: Math.round(r.height), text: t.textContent, sw: t.scrollWidth, cw: t.clientWidth,
      fs: cs.fontSize, disp: cs.display, vw: innerWidth, vh: innerHeight };
  });
  if (info) {
    const clipped = info.sw > info.cw + 1;
    const offscreen = info.l < 0 || info.t < 0 || info.r > info.vw || info.b > info.vh;
    idxs.push({ i, ...info, clipped, offscreen });
  }
  await page.mouse.move(0, 0);
  await new Promise(r => setTimeout(r, 120));
}
console.log(JSON.stringify(idxs, null, 0));
console.log('total checked', idxs.length, 'clipped', idxs.filter(x=>x.clipped).length, 'offscreen', idxs.filter(x=>x.offscreen).length);
await browser.close(); process.exit(0);
