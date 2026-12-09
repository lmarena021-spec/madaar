import puppeteer from 'puppeteer-core';
const browser = await puppeteer.launch({
  executablePath: '/tmp/chr/chromium', headless: true, protocolTimeout: 60000, timeout: 60000,
  env: { ...process.env, LD_LIBRARY_PATH: '/tmp/chr/libs/lib', FONTCONFIG_PATH: '/tmp/chr' },
  args: ['--no-sandbox','--disable-setuid-sandbox','--disable-dev-shm-usage','--disable-gpu','--use-gl=swiftshader','--single-process','--no-zygote','--no-first-run','--hide-scrollbars','--font-render-hinting=none'],
});
const page = await browser.newPage();
await page.setViewport({ width: 1560, height: 900 });
await page.goto('file:///tmp/app_render/out/students.html', { waitUntil: 'load' });
await new Promise(r => setTimeout(r, 900));
const res = await page.evaluate(() => {
  const grid = document.querySelector('.student-grid');
  const cards = [...document.querySelectorAll('.student-card')];
  const gcs = getComputedStyle(grid);
  return {
    grid: { align: gcs.alignItems, cols: gcs.gridTemplateColumns, cls: grid.className },
    cards: cards.map(c => {
      const act = c.querySelector('.sc-actions');
      return {
        name: (c.querySelector('.fw-700,h4,b')?.textContent || '').trim().slice(0, 20),
        h: Math.round(c.getBoundingClientRect().height),
        pad: getComputedStyle(c).padding,
        gap: getComputedStyle(c).gap,
        children: [...c.children].map(ch => `${ch.className.slice(0,16)}:${Math.round(ch.getBoundingClientRect().height)}`),
        actH: act ? Math.round(act.getBoundingClientRect().height) : null,
        actBtns: act ? [...act.children].map(b => Math.round(b.getBoundingClientRect().height)) : null,
      };
    }),
  };
});
console.log(JSON.stringify(res, null, 1));
await browser.close(); process.exit(0);
