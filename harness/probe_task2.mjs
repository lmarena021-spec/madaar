import puppeteer from 'puppeteer-core';
const browser = await puppeteer.launch({
  executablePath: '/tmp/chr/chromium', headless: true, protocolTimeout: 60000, timeout: 60000,
  env: { ...process.env, LD_LIBRARY_PATH: '/tmp/chr/libs/lib', FONTCONFIG_PATH: '/tmp/chr' },
  args: ['--no-sandbox','--disable-setuid-sandbox','--disable-dev-shm-usage','--disable-gpu','--use-gl=swiftshader','--single-process','--no-zygote','--no-first-run','--hide-scrollbars'],
});
const page = await browser.newPage();
await page.setViewport({ width: 1560, height: 900 });
await page.goto('file:///tmp/app_render/out/student_home.html', { waitUntil: 'load' });
await new Promise(r => setTimeout(r, 700));
const res = await page.evaluate(() => {
  const t = document.querySelector('.s-task');
  const cs = getComputedStyle(t);
  const body = t.querySelector('.st-body');
  const title = t.querySelector('.st-title');
  const acts = t.querySelector('.task-actions');
  const tr = t.getBoundingClientRect(), br = body.getBoundingClientRect(), tir = title.getBoundingClientRect(), ar = acts.getBoundingClientRect();
  return {
    task: { dir: cs.flexDirection, wrap: cs.flexWrap, align: cs.alignItems, textAlign: cs.textAlign, w: Math.round(tr.width), h: Math.round(tr.height) },
    body: { w: Math.round(br.width), x: Math.round(br.x), h: Math.round(br.height), textAlign: getComputedStyle(body).textAlign, children: body.children.length },
    title: { w: Math.round(tir.width), x: Math.round(tir.x), text: title.textContent.trim().slice(0,30), just: getComputedStyle(title).justifyContent },
    acts: { w: Math.round(ar.width), h: Math.round(ar.height), x: Math.round(ar.x), dir: getComputedStyle(acts).flexDirection },
  };
});
console.log(JSON.stringify(res, null, 1));
await browser.close(); process.exit(0);
