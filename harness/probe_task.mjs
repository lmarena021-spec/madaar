import puppeteer from 'puppeteer-core';
const b = await puppeteer.launch({ executablePath:'/tmp/chr/chromium', headless:true, protocolTimeout:60000, timeout:60000,
  env:{...process.env, LD_LIBRARY_PATH:'/tmp/chr/libs/lib', FONTCONFIG_PATH:'/tmp/chr'},
  args:['--no-sandbox','--disable-setuid-sandbox','--disable-dev-shm-usage','--disable-gpu','--use-gl=swiftshader','--single-process','--no-zygote','--no-first-run','--hide-scrollbars']});
const p = await b.newPage();
await p.setViewport({width:1560,height:900});
await p.goto('file:///tmp/app_render/out/student_home.html',{waitUntil:'load'});
await new Promise(r=>setTimeout(r,500));
console.log(JSON.stringify(await p.evaluate(()=>{
  const t = document.querySelector('.s-task');
  if (!t) return {err:'none'};
  const r = e => { const b=e.getBoundingClientRect(); return {x:Math.round(b.x),y:Math.round(b.y),w:Math.round(b.width),h:Math.round(b.height)}; };
  const kids = [...t.children].map(k=>({cls:String(k.className).slice(0,30), ...r(k), txt:(k.textContent||'').trim().slice(0,30)}));
  const body = t.querySelector('.st-body');
  const bodyKids = body ? [...body.children].map(k=>({cls:String(k.className).slice(0,26), ...r(k), txt:(k.textContent||'').trim().slice(0,26)})) : [];
  const meta = t.querySelector('.st-meta');
  const metaKids = meta ? [...meta.children].map(k=>({cls:String(k.className).slice(0,22), ...r(k), txt:(k.textContent||'').trim().slice(0,16)})) : [];
  return { task:r(t), display:getComputedStyle(t).alignItems, kids, bodyKids, metaKids };
}),null,1));
await b.close(); process.exit(0);
