import puppeteer from 'puppeteer-core';
const browser = await puppeteer.launch({
  executablePath: '/tmp/chr/chromium', headless: true, protocolTimeout: 60000, timeout: 60000,
  env: { ...process.env, LD_LIBRARY_PATH: '/tmp/chr/libs/lib', FONTCONFIG_PATH: '/tmp/chr' },
  args: ['--no-sandbox','--disable-setuid-sandbox','--disable-dev-shm-usage','--disable-gpu','--use-gl=swiftshader','--single-process','--no-zygote','--no-first-run','--hide-scrollbars'],
});
for (const w of [1440, 1200]) {
  const page = await browser.newPage();
  await page.setViewport({ width: w, height: 900 });
  await page.goto('file:///tmp/app_render/out/advisors.html', { waitUntil: 'load' });
  await new Promise(r => setTimeout(r, 500));
  console.log(w, JSON.stringify(await page.evaluate(() => {
    const wrap = document.querySelector('.table-wrap');
    const tbl = document.querySelector('#advisorsTable');
    if (!tbl) return { err: 'no table' };
    const wr = wrap.getBoundingClientRect(), tr = tbl.getBoundingClientRect();
    const btn = document.querySelector('.action-btn');
    const br = btn ? btn.getBoundingClientRect() : null;
    return {
      wrapW: Math.round(wr.width), wrapLeft: Math.round(wr.left),
      tblW: Math.round(tr.width), tblLeft: Math.round(tr.left), tblRight: Math.round(tr.right),
      wrapScrollW: wrap.scrollWidth, wrapClientW: wrap.clientWidth,
      overflowing: wrap.scrollWidth > wrap.clientWidth,
      firstBtn: br ? { left: Math.round(br.left), right: Math.round(br.right), w: Math.round(br.width), visible: br.left >= 0 && br.right <= innerWidth } : null,
      docOverflowX: document.documentElement.scrollWidth > innerWidth
    };
  })));
  await page.close();
}
await browser.close(); process.exit(0);
