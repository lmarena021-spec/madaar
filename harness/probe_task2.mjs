import puppeteer from 'puppeteer-core';
const b = await puppeteer.launch({ executablePath:'/tmp/chr/chromium', headless:true, protocolTimeout:60000,
  env:{...process.env, LD_LIBRARY_PATH:'/tmp/chr/libs/lib', FONTCONFIG_PATH:'/tmp/chr'},
  args:['--no-sandbox','--disable-setuid-sandbox','--disable-dev-shm-usage','--disable-gpu','--use-gl=swiftshader','--single-process','--no-zygote','--hide-scrollbars']});
const p = await b.newPage();
await p.setViewport({width:1560,height:900});
await p.goto('file:///tmp/app_render/out/student_home.html',{waitUntil:'load'});
await new Promise(r=>setTimeout(r,500));
console.log(JSON.stringify(await p.evaluate(()=>{
  const t = document.querySelector('.s-task');
  const r = e => { const b=e.getBoundingClientRect(); return {x:Math.round(b.x),y:Math.round(b.y),w:Math.round(b.width),h:Math.round(b.height)}; };
  const out = {task:r(t), dir:document.documentElement.dir};
  out.kids = [...t.children].map(k=>({cls:String(k.className).slice(0,24), ...r(k)}));
  const body = t.querySelector('.st-body');
  out.body = r(body);
  out.bodyKids = [...body.children].map(k=>({cls:String(k.className).slice(0,22), ...r(k)}));
  // what is the task's computed padding/gap?
  const cs = getComputedStyle(t);
  out.pad = cs.padding; out.gap = cs.gap; out.justify = cs.justifyContent;
  return out;
}),null,1));
await b.close(); process.exit(0);
