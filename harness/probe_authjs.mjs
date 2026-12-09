import puppeteer from 'puppeteer-core';
const b = await puppeteer.launch({ executablePath:'/tmp/chr/chromium', headless:true, protocolTimeout:60000, timeout:60000,
  env:{...process.env, LD_LIBRARY_PATH:'/tmp/chr/libs/lib', FONTCONFIG_PATH:'/tmp/chr'},
  args:['--no-sandbox','--disable-setuid-sandbox','--disable-dev-shm-usage','--disable-gpu','--use-gl=swiftshader','--single-process','--no-zygote','--no-first-run','--hide-scrollbars','--allow-file-access-from-files']});

async function run(name, steps) {
  const p = await b.newPage();
  await p.setViewport({width:1440,height:1000});
  const errs=[]; p.on('pageerror', e=>errs.push(String(e).slice(0,100)));
  await p.goto(`file:///tmp/app_render/out/${name}.html`,{waitUntil:'load'});
  await new Promise(r=>setTimeout(r,400));
  const out = await p.evaluate(steps);
  console.log(name, JSON.stringify(out), errs.length?('ERR:'+errs[0]):'');
  await p.close();
}

// register: password too short -> hint appears
await run('register', () => {
  const pw = document.getElementById('password');
  pw.value='abc'; pw.dispatchEvent(new Event('input',{bubbles:true}));
  const f = pw.closest('[data-field]');
  const hint = f.querySelector('[data-hint]');
  return { state: f.dataset.state, shown: hint.classList.contains('show'), text: hint.textContent.trim() };
});

// register: username with persian -> auto-stripped
await run('register', () => {
  const u = document.getElementById('username');
  u.value='نگار_r'; u.dispatchEvent(new Event('input',{bubbles:true}));
  return { value: u.value, state: u.closest('[data-field]').dataset.state };
});

// register: phone persian digits -> converted
await run('register', () => {
  const ph = document.getElementById('phone');
  ph.value='۰۹۱۲۳۴۵۶۷۸۹'; ph.dispatchEvent(new Event('input',{bubbles:true}));
  const f=ph.closest('[data-field]');
  return { value: ph.value, state: f.dataset.state, hint: f.querySelector('[data-hint]').textContent.trim() };
});

// register: mismatched password2
await run('register', () => {
  const p1=document.getElementById('password'), p2=document.getElementById('password2');
  p1.value='negar1234'; p1.dispatchEvent(new Event('input',{bubbles:true}));
  p2.value='negar1235'; p2.dispatchEvent(new Event('input',{bubbles:true}));
  const f=p2.closest('[data-field]');
  return { state: f.dataset.state, hint: f.querySelector('[data-hint]').textContent.trim(),
           meter: document.querySelector('[data-meter]')?.dataset.level };
});

// eye toggle
await run('login', () => {
  const pw=document.getElementById('password');
  const btn=document.querySelector('[data-eye="password"]');
  const before=pw.type; btn.click();
  return { before, after: pw.type, pressed: btn.getAttribute('aria-pressed') };
});

await b.close(); process.exit(0);
