import puppeteer from 'puppeteer-core';
const browser = await puppeteer.launch({
  executablePath: '/tmp/chr/chromium', headless: true, protocolTimeout: 60000, timeout: 60000,
  env: { ...process.env, LD_LIBRARY_PATH: '/tmp/chr/libs/lib', FONTCONFIG_PATH: '/tmp/chr' },
  args: ['--no-sandbox','--disable-setuid-sandbox','--disable-dev-shm-usage','--disable-gpu','--use-gl=swiftshader','--single-process','--no-zygote','--no-first-run','--hide-scrollbars'],
});
const page = await browser.newPage();
await page.setViewport({ width: 1560, height: 900 });
await page.goto('file:///tmp/app_render/out/students.html', { waitUntil: 'load' });
await new Promise(r => setTimeout(r, 1000));
const res = await page.evaluate(() => {
  const cards = [...document.querySelectorAll('.student-card')];
  return cards.map(c => {
    const cs = getComputedStyle(c);
    const r = c.getBoundingClientRect();
    // its offsetParent
    const op = c.offsetParent;
    return {
      h: Math.round(r.height), y: Math.round(r.y),
      offsetTop: c.offsetTop, offsetLeft: c.offsetLeft,
      gridArea: cs.gridArea, gridRow: cs.gridRowStart, gridCol: cs.gridColumnStart,
      order: cs.order, pos: cs.position,
      opCls: op ? op.className.slice(0, 30) : null,
      marginTop: cs.marginTop, paddingTop: cs.paddingTop,
      borderTop: cs.borderTopWidth,
    };
  });
});
console.log(JSON.stringify(res, null, 1));
await browser.close(); process.exit(0);
