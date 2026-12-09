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
  const wide=[];
  const walk=(el,d)=>{
    const c=getComputedStyle(el);
    if(c.display==='none')return;
    if(el.scrollWidth>el.clientWidth+4 && el.clientWidth>0)
      wide.push({d, tag:el.tagName, c:String(el.className).slice(0,30), sw:el.scrollWidth, cw:el.clientWidth, ovf:c.overflowX});
    if(d<7) [...el.children].forEach(ch=>walk(ch,d+1));
  };
  walk(m,0);
  return wide.slice(0,10);
});
console.log(JSON.stringify(o,null,1));
await b.close(); process.exit(0);
