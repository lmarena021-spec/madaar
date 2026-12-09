import puppeteer from 'puppeteer-core';
const b = await puppeteer.launch({ executablePath:'/tmp/chr/chromium', headless:true, protocolTimeout:60000, timeout:60000,
  env:{...process.env, LD_LIBRARY_PATH:'/tmp/chr/libs/lib', FONTCONFIG_PATH:'/tmp/chr'},
  args:['--no-sandbox','--disable-setuid-sandbox','--disable-dev-shm-usage','--disable-gpu','--use-gl=swiftshader','--single-process','--no-zygote','--no-first-run','--hide-scrollbars']});
const p = await b.newPage();
await p.setViewport({width:1024,height:900});
await p.goto('file:///tmp/app_render/out/advisors.html',{waitUntil:'load'});
await new Promise(r=>setTimeout(r,400));
console.log(JSON.stringify(await p.evaluate(()=>{
  const wrap=document.querySelector('.table-wrap'), tbl=document.querySelector('#advisorsTable');
  const cols=[...document.querySelectorAll('#advisorsTable thead th')].map(th=>({t:th.textContent.trim().slice(0,14), w:Math.round(th.getBoundingClientRect().width), hidden:getComputedStyle(th).display==='none'}));
  return {wrap:Math.round(wrap.clientWidth), scrollW:wrap.scrollWidth, tblW:Math.round(tbl.getBoundingClientRect().width), cols,
    btns:[...document.querySelectorAll('.adv-actions .action-btn')].slice(0,6).map(b=>{const r=b.getBoundingClientRect();return {l:Math.round(r.left),r:Math.round(r.right)};})};
}),null,1));
await b.close(); process.exit(0);
