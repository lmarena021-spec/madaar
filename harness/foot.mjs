import puppeteer from 'puppeteer-core';
const b = await puppeteer.launch({ executablePath:'/tmp/chr/chromium', headless:true, protocolTimeout:90000,
  env:{...process.env, LD_LIBRARY_PATH:'/tmp/chr/libs/lib', FONTCONFIG_PATH:'/tmp/chr'},
  args:['--no-sandbox','--disable-setuid-sandbox','--disable-dev-shm-usage','--disable-gpu','--use-gl=swiftshader','--single-process','--no-zygote','--hide-scrollbars']});
const p=await b.newPage();
for(const [w,h,tag] of [[1440,900,'desk'],[390,844,'mob']]){
  await p.setViewport({width:w,height:h,deviceScaleFactor:1,isMobile:w<768});
  await p.goto('file:///tmp/app_render/out/landing.html',{waitUntil:'domcontentloaded'});
  await new Promise(r=>setTimeout(r,600));
  const el=await p.$('.credit-authors');
  if(!el){console.log(tag,'MISSING');continue;}
  const box=await el.boundingBox();
  const txt=await p.evaluate(()=>document.querySelector('.credit-authors').textContent.trim());
  const vis=await p.evaluate(()=>{const e=document.querySelector('.credit-authors');const c=getComputedStyle(e);const r=e.getBoundingClientRect();
    return {op:c.opacity, disp:c.display, w:Math.round(r.width), h:Math.round(r.height), color:c.color};});
  console.log(tag, JSON.stringify({txt,...vis}), 'box', box?`${Math.round(box.width)}x${Math.round(box.height)}`:'null');
  const foot=await p.$('.site-footer'); if(foot) await foot.screenshot({path:`shots/footer_${tag}.png`});
}
await b.close(); process.exit(0);
