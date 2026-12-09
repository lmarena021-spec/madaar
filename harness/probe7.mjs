import puppeteer from 'puppeteer-core';
const browser = await puppeteer.launch({
  executablePath: '/tmp/chr/chromium', headless: true, protocolTimeout: 60000, timeout: 60000,
  env: { ...process.env, LD_LIBRARY_PATH: '/tmp/chr/libs/lib', FONTCONFIG_PATH: '/tmp/chr' },
  args: ['--no-sandbox','--disable-setuid-sandbox','--disable-dev-shm-usage','--disable-gpu','--use-gl=swiftshader','--single-process','--no-zygote','--no-first-run','--hide-scrollbars'],
});
const page = await browser.newPage();
await page.setViewport({ width: 1560, height: 900 });
await page.goto('file:///tmp/app_render/out/students.html', { waitUntil: 'load' });
await new Promise(r => setTimeout(r, 1200));
const before = await page.evaluate(() => {
  const g = document.querySelector('.student-grid').getBoundingClientRect();
  const c = document.querySelector('.student-card').getBoundingClientRect();
  return { gridTop: g.top, cardTop: c.top, delta: c.top - g.top,
    gridCS: (({display,alignItems,gridAutoRows,rowGap,padding,transform})=>({display,alignItems,gridAutoRows,rowGap,padding,transform}))(getComputedStyle(document.querySelector('.student-grid'))),
    cardCS: (({margin,transform,position,inset,top})=>({margin,transform,position,inset,top}))(getComputedStyle(document.querySelector('.student-card'))) };
});
console.log('BEFORE', JSON.stringify(before));
await page.hover('.student-card');
await new Promise(r => setTimeout(r, 400));
const after = await page.evaluate(() => {
  const g = document.querySelector('.student-grid').getBoundingClientRect();
  const c = document.querySelector('.student-card').getBoundingClientRect();
  return { delta: c.top - g.top, transform: getComputedStyle(document.querySelector('.student-card')).transform };
});
console.log('AFTER HOVER', JSON.stringify(after));
await browser.close(); process.exit(0);
