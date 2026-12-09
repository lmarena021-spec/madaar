import puppeteer from 'puppeteer-core';
const browser = await puppeteer.launch({
  executablePath: '/tmp/chr/chromium', headless: true, protocolTimeout: 60000, timeout: 60000,
  env: { ...process.env, LD_LIBRARY_PATH: '/tmp/chr/libs/lib', FONTCONFIG_PATH: '/tmp/chr' },
  args: ['--no-sandbox','--disable-setuid-sandbox','--disable-dev-shm-usage','--disable-gpu','--use-gl=swiftshader','--single-process','--no-zygote','--no-first-run','--hide-scrollbars'],
});
const page = await browser.newPage();
await page.setViewport({ width: 1440, height: 900 });
await page.goto('file:///tmp/app_render/out/exams.html', { waitUntil: 'load' });
console.log(JSON.stringify(await page.evaluate(() => {
  const host = document.querySelector('.content') || document.body;
  const g = document.createElement('div'); g.className = 'exam-grid';
  g.innerHTML = [1,2,3].map(i=>`<div class="panel card-glow exam-card"><div style="height:120px">card ${i}</div></div>`).join('');
  host.appendChild(g);
  const cs = getComputedStyle(g);
  const kids = [...g.children].map(k => { const r = k.getBoundingClientRect(); return { top: Math.round(r.top), bottom: Math.round(r.bottom), h: Math.round(r.height), w: Math.round(r.width), left: Math.round(r.left) }; });
  const siblings = [...host.children].map(k=>k.className).slice(-4);
  return { display: cs.display, cols: cs.gridTemplateColumns, gap: cs.gap, rowGap: cs.rowGap, kids, siblings };
}), null, 1));
await browser.close(); process.exit(0);
