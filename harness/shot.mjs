// Screenshot rendered HTML pages. usage: node shot.mjs '[{"name":"students","w":1560,"h":740}]'
import puppeteer from 'puppeteer-core';
import chromium from '@sparticuz/chromium';
import fs from 'node:fs';
import path from 'node:path';

const repo = '/home/user/madaar';
const outDir = path.join(repo, 'harness/shots');
fs.mkdirSync(outDir, { recursive: true });
const jobs = JSON.parse(process.argv[2] || '[]');

const browser = await puppeteer.launch({
  executablePath: '/tmp/chr/chromium',
  headless: true,
  protocolTimeout: 60000,
  timeout: 60000,
  defaultViewport: null,
  env: { ...process.env, LD_LIBRARY_PATH: '/tmp/chr/libs/lib', FONTCONFIG_PATH: '/tmp/chr' },
  args: [
    '--no-sandbox', '--disable-setuid-sandbox', '--disable-dev-shm-usage',
    '--disable-gpu', '--disable-software-rasterizer', '--use-gl=swiftshader',
    '--single-process', '--no-zygote', '--no-first-run', '--disable-extensions',
    '--disable-features=dbus,AudioServiceOutOfProcess,IsolateOrigins,site-per-process',
    '--font-render-hinting=none', '--force-device-scale-factor=1', '--hide-scrollbars',
  ],
});
for (const j of jobs) {
  const page = await browser.newPage();
  page.on('pageerror', (e) => console.log('  pageerror', String(e).slice(0, 160)));
  page.on('requestfailed', (r) => {
    const u = r.url();
    if (!/fonts\.googleapis|gstatic|cdn|\.woff/.test(u)) console.log('  reqfail', u.slice(-70), r.failure()?.errorText);
  });
  await page.setViewport({ width: j.w || 1560, height: j.h || 900, deviceScaleFactor: 1 });
  const file = path.join('/tmp/app_render/out', j.name + '.html');
  await page.goto('file://' + file, { waitUntil: 'load', timeout: 60000 });
  await new Promise((r) => setTimeout(r, j.wait || 1200));
  const shot = path.join(outDir, j.name + '.png');
  await page.screenshot({ path: shot, fullPage: !!j.full });
  console.log('shot', j.name, fs.statSync(shot).size + 'b');
  if (j.probe) {
    const res = await page.evaluate((sel) => {
      const els = [...document.querySelectorAll(sel)];
      return els.slice(0, 8).map((e) => {
        const r = e.getBoundingClientRect();
        const cs = getComputedStyle(e);
        return {
          cls: (e.className || '').toString().slice(0, 40),
          txt: (e.textContent || '').trim().slice(0, 22),
          w: Math.round(r.width), h: Math.round(r.height), x: Math.round(r.x), y: Math.round(r.y),
          pad: cs.padding, fs: cs.fontSize, transform: cs.transform, gridCol: cs.gridColumn,
        };
      });
    }, j.probe);
    console.log('  PROBE', JSON.stringify(res, null, 0));
  }
  await page.close();
}
await browser.close();
process.exit(0);
