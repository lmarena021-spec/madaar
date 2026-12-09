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
  const grid = document.querySelector('.student-grid');
  const g = grid.getBoundingClientRect();
  const cs = getComputedStyle(grid);
  return {
    grid: { w: Math.round(g.width), x: Math.round(g.x), cols: cs.gridTemplateColumns, direction: cs.direction },
    cards: [...grid.children].map(c => { const r = c.getBoundingClientRect();
      return { x: Math.round(r.x), y: Math.round(r.y), w: Math.round(r.width), h: Math.round(r.height) }; }),
  };
});
console.log(JSON.stringify(res, null, 1));
await browser.close(); process.exit(0);
