import puppeteer from 'puppeteer-core';
const pages = JSON.parse(process.argv[2]);
const browser = await puppeteer.launch({
  executablePath: '/tmp/chr/chromium', headless: true, protocolTimeout: 90000, timeout: 90000,
  env: { ...process.env, LD_LIBRARY_PATH: '/tmp/chr/libs/lib', FONTCONFIG_PATH: '/tmp/chr' },
  args: ['--no-sandbox','--disable-setuid-sandbox','--disable-dev-shm-usage','--disable-gpu','--use-gl=swiftshader','--single-process','--no-zygote','--no-first-run','--hide-scrollbars'],
});
let bad = 0, checked = 0;
for (const name of pages) {
  for (const w of [1440, 1024]) {
    const page = await browser.newPage();
    await page.setViewport({ width: w, height: 800 });
    await page.goto('file:///tmp/app_render/out/' + name + '.html', { waitUntil: 'load' });
    await new Promise(r => setTimeout(r, 700));
    const els = await page.$$('[data-tip]');
    for (let i = 0; i < Math.min(els.length, 14); i++) {
      const bx = await els[i].boundingBox();
      if (!bx) continue;
      await els[i].hover();
      await new Promise(r => setTimeout(r, 300));
      const info = await page.evaluate(() => {
        const t = document.querySelector('.mt-tip');
        if (!t || !t.classList.contains('is-on')) return null;
        const r = t.getBoundingClientRect();
        return { l: r.left, t: r.top, r: r.right, b: r.bottom, w: r.width, h: r.height,
          sw: t.scrollWidth, cw: t.clientWidth, txt: t.textContent.slice(0, 18), vw: innerWidth, vh: innerHeight };
      });
      if (info) {
        checked++;
        const clip = info.sw > info.cw + 1;
        const off = info.l < -1 || info.t < -1 || info.r > info.vw + 1 || info.b > info.vh + 1;
        if (clip || off) { bad++; console.log('BAD', name, w, JSON.stringify(info)); }
      }
      await page.mouse.move(2, 2);
      await new Promise(r => setTimeout(r, 90));
    }
    await page.close();
  }
}
console.log('tooltips checked:', checked, 'bad:', bad);
await browser.close(); process.exit(0);
