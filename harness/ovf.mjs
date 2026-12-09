import puppeteer from 'puppeteer-core';
const b = await puppeteer.launch({ executablePath:'/tmp/chr/chromium', headless:true, protocolTimeout:90000,
  env:{...process.env, LD_LIBRARY_PATH:'/tmp/chr/libs/lib', FONTCONFIG_PATH:'/tmp/chr'},
  args:['--no-sandbox','--disable-setuid-sandbox','--disable-dev-shm-usage','--disable-gpu','--use-gl=swiftshader','--single-process','--no-zygote','--hide-scrollbars']});
const p = await b.newPage();
await p.setViewport({width:390,height:844,deviceScaleFactor:1,isMobile:true,hasTouch:true});
await p.goto('file:///tmp/app_render/out/pb.html',{waitUntil:'domcontentloaded'});
await new Promise(r=>setTimeout(r,800));
await p.evaluate(()=>document.getElementById('taskModal').classList.add('open'));
await new Promise(r=>setTimeout(r,900));
const o=await p.evaluate(()=>{
  const m=document.querySelector('#taskModal .tm2');
  const r=m.getBoundingClientRect();
  const bad=[];
  m.querySelectorAll('*').forEach(el=>{
    const c=getComputedStyle(el); if(c.display==='none')return;
    const er=el.getBoundingClientRect();
    if(er.width>0 && er.right>r.right+2)
      bad.push({c:String(el.className).slice(0,28), tag:el.tagName, right:Math.round(er.right), mine:Math.round(r.right), w:Math.round(er.width)});
  });
  return {m:{w:Math.round(r.width), right:Math.round(r.right), sw:m.scrollWidth, cw:m.clientWidth}, bad:bad.slice(0,6)};
});
console.log(JSON.stringify(o,null,1));
await b.close(); process.exit(0);
