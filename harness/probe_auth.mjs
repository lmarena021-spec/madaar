import puppeteer from 'puppeteer-core';
const b = await puppeteer.launch({ executablePath:'/tmp/chr/chromium', headless:true, protocolTimeout:60000, timeout:60000,
  env:{...process.env, LD_LIBRARY_PATH:'/tmp/chr/libs/lib', FONTCONFIG_PATH:'/tmp/chr'},
  args:['--no-sandbox','--disable-setuid-sandbox','--disable-dev-shm-usage','--disable-gpu','--use-gl=swiftshader','--single-process','--no-zygote','--no-first-run','--hide-scrollbars']});
const p = await b.newPage();
await p.setViewport({width:1440,height:900});
await p.goto('file:///tmp/app_render/out/login.html',{waitUntil:'load'});
await new Promise(r=>setTimeout(r,400));
console.log(JSON.stringify(await p.evaluate(()=>{
  const shell=document.querySelector('.auth-shell');
  const pane=document.querySelector('.auth-pane');
  const art=document.querySelector('.auth-art');
  const cs=shell?getComputedStyle(shell):null;
  const r=e=>e?(({left,right,top,width})=>({left:Math.round(left),right:Math.round(right),top:Math.round(top),w:Math.round(width)}))(e.getBoundingClientRect()):null;
  return {dir:document.documentElement.dir, shellDisplay:cs?.display, cols:cs?.gridTemplateColumns,
    pane:r(pane), art:r(art), paneOrder:pane?getComputedStyle(pane).order:null, artOrder:art?getComputedStyle(art).order:null};
}),null,1));
await b.close(); process.exit(0);
