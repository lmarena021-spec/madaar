import puppeteer from 'puppeteer-core';
const b = await puppeteer.launch({ executablePath:'/tmp/chr/chromium', headless:true, protocolTimeout:90000,
  env:{...process.env, LD_LIBRARY_PATH:'/tmp/chr/libs/lib', FONTCONFIG_PATH:'/tmp/chr'},
  args:['--no-sandbox','--disable-setuid-sandbox','--disable-dev-shm-usage','--disable-gpu','--use-gl=swiftshader','--single-process','--no-zygote','--hide-scrollbars']});
const p = await b.newPage();
await p.setViewport({width:1440,height:900,deviceScaleFactor:1});
await p.goto('file:///tmp/app_render/out/student_home.html',{waitUntil:'domcontentloaded'});
// sample opacity of a direct child of .content right after load, then later
const early = await p.evaluate(()=>{
  const k=document.querySelector('.content'); if(!k) return null;
  const ch=k.firstElementChild;
  return ch?{tag:ch.tagName, c:String(ch.className).slice(0,24), anim:getComputedStyle(ch).animationName, op:getComputedStyle(ch).opacity}:null;
});
await new Promise(r=>setTimeout(r,900));
const late = await p.evaluate(()=>{
  const k=document.querySelector('.content'); const ch=k.firstElementChild;
  return {anim:getComputedStyle(ch).animationName, op:getComputedStyle(ch).opacity,
    contentAnim:getComputedStyle(k).animationName, contentWillChange:getComputedStyle(k).willChange,
    contentOpacity:getComputedStyle(k).opacity};
});
console.log('early', JSON.stringify(early));
console.log('late ', JSON.stringify(late));
await b.close(); process.exit(0);
