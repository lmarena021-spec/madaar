import puppeteer from 'puppeteer-core';
const b = await puppeteer.launch({ executablePath:'/tmp/chr/chromium', headless:true, protocolTimeout:60000, timeout:60000,
  env:{...process.env, LD_LIBRARY_PATH:'/tmp/chr/libs/lib', FONTCONFIG_PATH:'/tmp/chr'},
  args:['--no-sandbox','--disable-setuid-sandbox','--disable-dev-shm-usage','--disable-gpu','--use-gl=swiftshader','--single-process','--no-zygote','--no-first-run','--hide-scrollbars']});
const jobs = [['advisors',1440],['advisors',1200],['advisors',1024],['student_info',1440],['student_info',390],['login',390],['register',390]];
for (const [name,w] of jobs) {
  const p = await b.newPage();
  await p.setViewport({width:w,height:900});
  await p.goto(`file:///tmp/app_render/out/${name}.html`,{waitUntil:'load'});
  await new Promise(r=>setTimeout(r,400));
  console.log(name, w, JSON.stringify(await p.evaluate(()=>{
    const docOverflow = document.documentElement.scrollWidth > innerWidth + 1;
    const bad = [...document.querySelectorAll('button,a.btn,input,select')].filter(el=>{
      const r=el.getBoundingClientRect();
      return r.width>0 && r.height>0 && (r.left < -2 || r.right > innerWidth+2);
    }).map(el=>el.tagName+'.'+String(el.className).split(' ')[0]);
    return { docOverflow, offscreen:[...new Set(bad)].slice(0,5) };
  })));
  await p.close();
}
await b.close(); process.exit(0);
