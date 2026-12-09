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
  const cards = [...document.querySelectorAll('.student-card')];
  return cards.map(c => {
    const txt = (c.querySelector('.sc-top')?.textContent || '').replace(/\s+/g, ' ').trim().slice(0, 40);
    const act = c.querySelector('.sc-actions');
    const prog = c.querySelector('.sc-prog');
    return {
      txt,
      h: Math.round(c.getBoundingClientRect().height),
      progH: prog ? Math.round(prog.getBoundingClientRect().height) : null,
      progLines: prog ? prog.querySelectorAll('.sc-prog-head').length : 0,
      actForms: act ? [...act.children].map(ch => Math.round(ch.getBoundingClientRect().height) + ':' + (ch.textContent || '').trim().slice(0, 8)) : null,
      metaWrapH: c.querySelector('.sc-meta') ? Math.round(c.querySelector('.sc-meta').getBoundingClientRect().height) : 0,
      metaHTMLlen: c.querySelector('.sc-meta')?.innerHTML.length,
    };
  });
});
console.log(JSON.stringify(res, null, 1));
await browser.close(); process.exit(0);
