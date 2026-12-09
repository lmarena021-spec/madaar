import puppeteer from 'puppeteer-core';
const browser = await puppeteer.launch({
  executablePath: '/tmp/chr/chromium', headless: true, protocolTimeout: 60000, timeout: 60000,
  env: { ...process.env, LD_LIBRARY_PATH: '/tmp/chr/libs/lib', FONTCONFIG_PATH: '/tmp/chr' },
  args: ['--no-sandbox','--disable-setuid-sandbox','--disable-dev-shm-usage','--disable-gpu','--use-gl=swiftshader','--single-process','--no-zygote','--no-first-run','--hide-scrollbars'],
});
const page = await browser.newPage();
await page.setViewport({ width: 1560, height: 900 });
await page.goto('file:///tmp/app_render/out/students.html', { waitUntil: 'load' });
await new Promise(r => setTimeout(r, 800));
const res = await page.evaluate(() => {
  const c = document.querySelector('.student-card');
  const cr = c.getBoundingClientRect();
  const kids = [...c.children];
  const form = c.querySelector('.sc-actions form');
  const fcs = form ? getComputedStyle(form) : null;
  return {
    cardH: cr.height,
    cardPad: getComputedStyle(c).padding,
    kids: kids.map(k => { const r = k.getBoundingClientRect(); const cs = getComputedStyle(k);
      return { cls: k.className.slice(0,18), top: Math.round(r.top - cr.top), h: Math.round(r.height), mb: cs.marginBottom, mt: cs.marginTop, gap: cs.rowGap, display: cs.display }; }),
    form: fcs ? { mb: fcs.marginBottom, mt: fcs.marginTop, h: form.getBoundingClientRect().height, display: fcs.display } : null,
    actsGap: getComputedStyle(c.querySelector('.sc-actions')).gap,
    progGap: getComputedStyle(c.querySelector('.sc-prog')).rowGap,
    scTopGap: getComputedStyle(c.querySelector('.sc-top')).marginBottom,
  };
});
console.log(JSON.stringify(res, null, 1));
await browser.close(); process.exit(0);
