import puppeteer from 'puppeteer-core';
const pages=JSON.parse(process.argv[2]||'[]');
const b = await puppeteer.launch({ executablePath:'/tmp/chr/chromium', headless:true, protocolTimeout:120000,
  env:{...process.env, LD_LIBRARY_PATH:'/tmp/chr/libs/lib', FONTCONFIG_PATH:'/tmp/chr'},
  args:['--no-sandbox','--disable-setuid-sandbox','--disable-dev-shm-usage','--disable-gpu','--use-gl=swiftshader','--single-process','--no-zygote','--hide-scrollbars']});
const p = await b.newPage();
for (const cfg of pages) {
  await p.setViewport({width:cfg.w,height:cfg.h,deviceScaleFactor:1,isMobile:cfg.w<768,hasTouch:cfg.w<768});
  await p.goto(`file:///tmp/app_render/out/${cfg.name}.html`,{waitUntil:'domcontentloaded'});
  await new Promise(r=>setTimeout(r,800));
  for (const id of cfg.ids) {
    const ok = await p.evaluate((id)=>{const e=document.getElementById(id);if(!e)return false;e.classList.add('open');return true;}, id);
    if(!ok){console.log('MISSING',cfg.name,id);continue;}
    await new Promise(r=>setTimeout(r,900));
    await p.screenshot({path:`shots/final_${cfg.name}_${id}_${cfg.w}.png`});
    await p.evaluate((id)=>document.getElementById(id).classList.remove('open'), id);
    await new Promise(r=>setTimeout(r,400));
  }
  console.log('shot', cfg.name, cfg.w);
}
await b.close(); process.exit(0);
