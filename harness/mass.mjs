import puppeteer from 'puppeteer-core';
const pages=JSON.parse(process.argv[2]||'[]');
const b = await puppeteer.launch({ executablePath:'/tmp/chr/chromium', headless:true, protocolTimeout:120000,
  env:{...process.env, LD_LIBRARY_PATH:'/tmp/chr/libs/lib', FONTCONFIG_PATH:'/tmp/chr'},
  args:['--no-sandbox','--disable-setuid-sandbox','--disable-dev-shm-usage','--disable-gpu','--use-gl=swiftshader','--single-process','--no-zygote','--hide-scrollbars']});
const p = await b.newPage();
for (const cfg of pages) {
  for (const vp of cfg.vps) {
    await p.setViewport({width:vp.w,height:vp.h,deviceScaleFactor:1,isMobile:vp.w<768,hasTouch:vp.w<768});
    await p.goto(`file:///tmp/app_render/out/${cfg.name}.html`,{waitUntil:'domcontentloaded'});
    await new Promise(r=>setTimeout(r,700));
    const ids = await p.evaluate(()=>[...document.querySelectorAll('.modal-backdrop[id]')].map(e=>e.id));
    for (const id of ids) {
      const r = await p.evaluate(async (id, vp)=>{
        const bd=document.getElementById(id); bd.classList.add('open');
        await new Promise(r=>setTimeout(r,420));
        const m=bd.querySelector('.modal'); const mr=m.getBoundingClientRect();
        // is any chrome above the modal?
        const pts=[[vp.w/2,8],[vp.w/2,vp.h-8]];
        const topHit=document.elementsFromPoint(pts[0][0],pts[0][1]);
        const botHit=document.elementsFromPoint(pts[1][0],pts[1][1]);
        const aboveTop = topHit.length && !bd.contains(topHit[0]) && topHit[0]!==bd;
        const aboveBot = botHit.length && !bd.contains(botHit[0]) && botHit[0]!==bd;
        // scrollability of the modal itself
        const body=m.querySelector('.modal-body, form');
        const scrollOK = !body || body.scrollHeight<=body.clientHeight+2 || getComputedStyle(body).overflowY==='auto' || getComputedStyle(m).overflowY==='auto';
        const inside = mr.top>=-2 && mr.bottom<=window.innerHeight+2;
        bd.classList.remove('open');
        return {inside, aboveTop, aboveBot, scrollOK, top:Math.round(mr.top), h:Math.round(mr.height), vh:window.innerHeight,
          hOver: m.scrollWidth>m.clientWidth+2};
      }, id, vp);
      const bad = !r.inside || r.aboveTop || r.aboveBot || !r.scrollOK || r.hOver;
      console.log(`${bad?'⚠ ':'ok'} ${cfg.name} ${vp.w}x${vp.h} ${id.padEnd(18)} top=${String(r.top).padStart(4)} h=${String(r.h).padStart(4)}/${r.vh}` +
        (r.aboveTop?' TOBBAR-ABOVE':'') + (r.aboveBot?' NAV-ABOVE':'') + (r.inside?'':' OUTSIDE') + (r.scrollOK?'':' NO-SCROLL') + (r.hOver?' H-OVERFLOW':''));
    }
  }
}
await b.close(); process.exit(0);
