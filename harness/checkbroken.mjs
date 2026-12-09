import puppeteer from 'puppeteer-core';
const browser = await puppeteer.launch({
  executablePath: '/tmp/chr/chromium', headless: true, protocolTimeout: 60000, timeout: 60000,
  env: { ...process.env, LD_LIBRARY_PATH: '/tmp/chr/libs/lib', FONTCONFIG_PATH: '/tmp/chr' },
  args: ['--no-sandbox','--disable-setuid-sandbox','--disable-dev-shm-usage','--disable-gpu','--use-gl=swiftshader','--single-process','--no-zygote','--no-first-run','--hide-scrollbars'],
});
for (const n of ['student_home','login']) {
  const page = await browser.newPage();
  await page.setViewport({ width: 1440, height: 900 });
  await page.goto('file:///tmp/app_render/out/' + n + '.html', { waitUntil: 'load' });
  await new Promise(r => setTimeout(r, 600));
  const res = await page.evaluate(() => [...document.querySelectorAll('button,a.btn,input,select')]
    .filter(el => { const r = el.getBoundingClientRect(); return r.width > 0 && r.height > 0 && r.height < 16; })
    .map(el => ({ tag: el.tagName, type: el.type || '', name: el.name || '', cls: (el.className||'').slice(0,24), h: Math.round(el.getBoundingClientRect().height) })));
  console.log(n, JSON.stringify(res));
  await page.close();
}
await browser.close(); process.exit(0);
