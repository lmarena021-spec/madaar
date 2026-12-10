import { parseHTML } from 'linkedom';
import { readFileSync } from 'node:fs';

const html = readFileSync('/tmp/dash.html', 'utf8');
const { window, document } = parseHTML(html);

// استخراج __SM_ICONS__ از HTML
const im = html.match(/__SM_ICONS__\s*=\s*(\{[\s\S]*?\});/);
if (im) { try { const _ic = eval('(' + im[1] + ')'); console.log('__SM_ICONS__ keys:', Object.keys(_ic).join(', ')); globalThis.__IC = _ic; } catch(e){ console.log('parse err', e.message); } }

// شبیه‌سازی محیط مرورگر
global.window = window; global.document = document;
Object.defineProperty(globalThis,'navigator',{value:{vibrate:()=>{},onLine:true},configurable:true});
window.matchMedia = () => ({ matches: false, addEventListener(){}, });
window.fetch = async (url, opts) => { globalThis.__hooks.calls.push({url, body: opts?.body}); return { json: async () => ({ ok:true, status: JSON.parse(opts?.body||'{}').status }), ok:true }; };
window.location = { reload(){}, assign(){}, href:'' };
window.sessionStorage = { getItem:()=>null, setItem(){}, };
window.localStorage = { getItem:()=>null, setItem(){} };
window.IntersectionObserver = class { observe(){} unobserve(){} disconnect(){} };
window.API_TASKS = '/api/tasks.php';
window.API_MOOD = '/api/mood.php';
window.MADAR = { csrf: 'test' };
if (globalThis.__IC) window.__SM_ICONS__ = globalThis.__IC;
window.toast = () => {};
const _hooks = { calls: [] };
globalThis.__hooks = _hooks;
window.api = async (url, { method='GET', body=null } = {}) => {
  _hooks.calls.push({ url, body });
  const res = await window.fetch(url, { method, body: JSON.stringify(body) });
  return res.json();
};
window.__apiHook = async (url, opts) => { _hooks.calls.push({url, body: opts?.body}); return { ok:true, status:opts?.body?.status, done_count:opts?.body?.done_count, course_percent:opts?.body?.course_percent, student_feeling:opts?.body?.student_feeling, target:34, week:{} }; };
globalThis.__hooks = _hooks;
window.api = async (url, { method='GET', body=null } = {}) => {
  _hooks.calls.push({ url, body });
  const res = await window.fetch(url, { method, body: JSON.stringify(body) });
  return res.json();
};
window.openModal = (id) => { const m=document.getElementById(id); if(m){ m.classList.add('open'); document.body.style.overflow='hidden'; } };
window.closeModal = (el) => { const m = el?.closest ? el.closest('.modal-backdrop') : document.getElementById(el); if(m){ m.classList.remove('open'); document.body.style.overflow=''; } };
window.confetti = () => {};

const errs = [];
const _si = global.setInterval;
global.setInterval = () => 0;
const _st = global.setTimeout; global.setTimeout = (cb,ms)=>{ if(ms<50) { try{cb()}catch(e){} } else { return _st(cb, 60); } };
window.onerror = (e) => errs.push(String(e));

try {
  const code = readFileSync('../assets/js/student.js', 'utf8');
  const fn = new Function('window','document','navigator','location','fetch','sessionStorage','localStorage','IntersectionObserver','toast','confetti','requestAnimationFrame', code);
  fn(window, document, global.navigator, window.location, window.fetch, window.sessionStorage, window.localStorage, window.IntersectionObserver, ()=>{}, ()=>{}, (cb)=>setTimeout(cb,0));
  console.log('✓ student.js اجرا شد');
} catch(e) {
  console.log('✗ خطای اجرا:', e.message);
  console.log(e.stack?.split('\n').slice(0,5).join('\n'));
}

// ---- بررسی عناصر مودال ----
const q = (s) => document.querySelector(s);
console.log('\n=== عناصر کلیدی ===');
for (const s of ['#taskStatusModal','#smStatusBadge','#smTitle','#smSubtitle','#smCount','#smUnit',
                 '#smGoalFill','#smGoalPct','#smGoalTarget','#smRange','#smCourseRange','#smCourse',
                 '#smCourseOut','#smFeelingWrap','#smConfirm','.sm-presets','.sm-step','[data-feeling]']) {
  const el = q(s);
  const n = document.querySelectorAll(s).length;
  console.log(`  ${el ? '✓' : '✗'} ${s.padEnd(22)} ${n ? '('+n+')' : ''}`);
}


// ============ تست رفتاری ============
console.log('\n=== شبیه‌سازی باز شدن مودال ===');
const cards = document.querySelectorAll('.s-task');
console.log('کارت‌های تسک:', cards.length);
const row = cards[0];
console.log('  id=' + row.dataset.id, 'type=' + row.dataset.type, 'target=' + row.dataset.target, 'unit=' + row.dataset.targetUnit);

// کلیک روی دکمهٔ "کامل"
const btnFull = row.querySelector('[data-status-action="full"]');
console.log('  دکمهٔ کامل:', btnFull ? '✓' : '✗');
if (btnFull) {
  btnFull.dispatchEvent(new window.Event('click', { bubbles: true }));
}

const modal = document.querySelector('#taskStatusModal');
console.log('\nمودال باز شد:', modal.classList.contains('open') ? '✓' : '✗');
console.log('body.sm-open:', document.body.classList.contains('sm-open') ? '✓' : '✗');
console.log('عنوان تسک:', JSON.stringify(document.querySelector('#smTitle').textContent));
console.log('زیرعنوان:', JSON.stringify(document.querySelector('#smSubtitle').textContent));
console.log('بج SVG:', document.querySelector('#smStatusBadge').innerHTML.includes('<svg') ? '✓' : '✗');
console.log('بج کلاس:', document.querySelector('#smStatusBadge').className);
console.log('شمارنده:', document.querySelector('#smCount').value);
console.log('واحد:', JSON.stringify(document.querySelector('#smUnit').textContent));
console.log('هدف:', JSON.stringify(document.querySelector('#smGoalTarget').textContent));
console.log('درصد هدف:', JSON.stringify(document.querySelector('#smGoalPct').textContent));
console.log('پهنای نوار:', document.querySelector('#smGoalFill').style.width);
console.log('کورس:', document.querySelector('#smCourse').value, '→', document.querySelector('#smCourseOut').textContent);

console.log('\n=== استپر ===');
const plus = document.querySelector('.sm-step[data-step="1"]');
const before = document.querySelector('#smCount').value;
plus.dispatchEvent(new window.Event('click', { bubbles: true }));
console.log(`  ${before} → ${document.querySelector('#smCount').value}`, document.querySelector('#smCount').value > before ? '✓' : '✗');
console.log('  نوار:', document.querySelector('#smGoalFill').style.width);

console.log('\n=== پریست کورس ===');
const p50 = document.querySelector('.sm-presets [data-course="50"]');
p50.dispatchEvent(new window.Event('click', { bubbles: true }));
console.log('  کورس ۵۰:', document.querySelector('#smCourse').value, '| output:', document.querySelector('#smCourseOut').textContent, '| active:', p50.classList.contains('active') ? '✓' : '✗');

console.log('\n=== انتخاب حال ===');
const feel = document.querySelector('[data-feeling="great"]');
feel.dispatchEvent(new window.Event('click', { bubbles: true }));
console.log('  great active:', feel.classList.contains('active') ? '✓' : '✗');
console.log('  بقیه غیرفعال:', document.querySelectorAll('[data-feeling].active').length === 1 ? '✓' : '✗');

console.log('\n=== اسلایدر ===');
const rng = document.querySelector('#smRange');
rng.value = 5;
rng.dispatchEvent(new window.Event('input', { bubbles: true }));
console.log('  اسلایدر ۵ → شمارنده:', document.querySelector('#smCount').value, document.querySelector('#smCount').value === '5' ? '✓' : '✗');


// ============ سه حالت وضعیت ============
console.log('\n=== سه حالت ===');
for (const st of ['partial','missed']) {
  // بستن
  document.querySelector('#taskStatusModal .modal-close').dispatchEvent(new window.Event('click',{bubbles:true}));
  const b = row.querySelector('[data-status-action="'+st+'"]');
  if (!b) { console.log('  ✗ دکمهٔ', st, 'نیست'); continue; }
  b.dispatchEvent(new window.Event('click',{bubbles:true}));
  console.log(`  ${st}: open=${document.querySelector('#taskStatusModal').classList.contains('open')? '✓':'✗'}` +
              ` | badge=${document.querySelector('#smStatusBadge').className.replace('sm-status-badge ','')}` +
              ` | svg=${document.querySelector('#smStatusBadge').innerHTML.includes('<svg')?'✓':'✗'}` +
              ` | sub="${document.querySelector('#smSubtitle').textContent}"` +
              ` | count=${document.querySelector('#smCount').value}` +
              ` | amountHidden=${document.querySelector('#smAmountWrap').style.display==='none'?'✓':''}`);
}

// ============ بستن ============
console.log('\n=== بستن مودال ===');
document.querySelector('#taskStatusModal .modal-close').dispatchEvent(new window.Event('click',{bubbles:true}));
console.log('  open:', document.querySelector('#taskStatusModal').classList.contains('open') ? '✗ هنوز باز' : '✓ بسته شد');
console.log('  body.sm-open:', document.body.classList.contains('sm-open') ? '✗ مانده' : '✓ پاک شد');

// ============ Escape ============
const ev = new window.Event('keydown'); ev.key='Escape';
row.querySelector('[data-status-action="full"]').dispatchEvent(new window.Event('click',{bubbles:true}));
console.log('  باز شد:', document.querySelector('#taskStatusModal').classList.contains('open')?'✓':'✗');
document.dispatchEvent(ev);
console.log('  Escape:', document.querySelector('#taskStatusModal').classList.contains('open')?'✗':'✓ بست');


// ============ ثبت واقعی ============
console.log('\n=== ثبت از طریق دکمهٔ تأیید ===');
let sent = null;

document.querySelector('[data-status-action="full"]')?.dispatchEvent(new window.Event('click',{bubbles:true}));
document.querySelector('#smCount').value = 40;
document.querySelector('#smCount').dispatchEvent(new window.Event('input',{bubbles:true}));
document.querySelector('.sm-presets [data-course="75"]').dispatchEvent(new window.Event('click',{bubbles:true}));
document.querySelector('[data-feeling="good"]').dispatchEvent(new window.Event('click',{bubbles:true}));
console.log('  ورودی‌ها: count=40 course=75 feeling=good');
const conf = document.querySelector('#smConfirm');
conf.dispatchEvent(new window.Event('click',{bubbles:true}));
console.log('  دکمه غیرفعال شد:', conf.disabled ? '✓' : '(async)');
console.log('  مودال بسته شد:', document.querySelector('#taskStatusModal').classList.contains('open') ? '✗' : '✓');
setTimeout(()=>{
  const c = globalThis.__hooks.calls;
  const set = c.filter(x=>x.body?.action==='set_status');
  console.log('  تعداد فراخوانی api:', c.length);
  if (set.length) {
    console.log('  ✓ payload ثبت وضعیت:', JSON.stringify(set[set.length-1].body));
  } else {
    console.log('  ✗ هیچ فراخوانی set_status نبود');
  }
  
  // ============ اعتبارسنجی ============
  console.log('\n=== اعتبارسنجی ===');
  const toasts = [];
  window.toast = (m,t)=>toasts.push({m,t});
  const before = globalThis.__hooks.calls.length;

  // ۱) بدون انتخاب حال روی تسک خواندنی
  const row2 = document.querySelectorAll('.s-task')[1];
  console.log('  تسک دوم type=' + row2.dataset.type + ' (خواندنی؟ ' + ['study','review','textbook','reading','analysis','custom'].includes(row2.dataset.type) + ')');
  row2.querySelector('[data-status-action="full"]').dispatchEvent(new window.Event('click',{bubbles:true}));
  console.log('  کارت حال نمایش:', document.querySelector('#smFeelingWrap').style.display === 'none' ? '✗ مخفی' : '✓ نمایش');
  document.querySelector('#smConfirm').dispatchEvent(new window.Event('click',{bubbles:true}));
  console.log('  بدون حال → ثبت نشد:', globalThis.__hooks.calls.length === before ? '✓' : '✗');
  console.log('  پیام:', toasts.length ? JSON.stringify(toasts[toasts.length-1].m) : '—');


  // ============ اعتبارسنجی با تسک خواندنی مصنوعی ============
  console.log('\n=== اعتبارسنجی: تسک خواندنی بدون حال ===');
  const fake = document.createElement('div');
  fake.className = 's-task';
  fake.dataset.id = '999'; fake.dataset.type = 'reading';
  fake.dataset.target = '20'; fake.dataset.targetUnit = 'صفحه';
  fake.dataset.status = 'pending'; fake.dataset.done = '0';
  fake.innerHTML = '<div class="st-body"><div class="st-title-main">تست خواندنی</div></div><button class="task-action" data-status-action="full">x</button>';
  document.body.appendChild(fake);

  toasts.length = 0;
  const n0 = globalThis.__hooks.calls.length;
  fake.querySelector('[data-status-action="full"]').dispatchEvent(new window.Event('click',{bubbles:true}));
  console.log('  کارت حال نمایش:', document.querySelector('#smFeelingWrap').style.display === 'none' ? '✗ مخفی' : '✓ نمایش');
  console.log('  دکمه‌های حال:', document.querySelectorAll('[data-feeling]').length);

  document.querySelector('#smConfirm').dispatchEvent(new window.Event('click',{bubbles:true}));
  console.log('  بدون انتخاب حال → ارسال نشد:', globalThis.__hooks.calls.length === n0 ? '✓' : '✗');
  console.log('  toast:', toasts.length ? JSON.stringify(toasts[toasts.length-1]) : '—');

  // حال را انتخاب کن و دوباره
  document.querySelector('[data-feeling="hard"]').dispatchEvent(new window.Event('click',{bubbles:true}));
  document.querySelector('#smConfirm').dispatchEvent(new window.Event('click',{bubbles:true}));
  console.log('  با حال → ارسال شد:', globalThis.__hooks.calls.length > n0 ? '✓' : '✗');
  const last = globalThis.__hooks.calls.filter(x=>x.body?.action==='set_status').pop();
  console.log('  payload:', JSON.stringify(last?.body));
  document.querySelector('#smFeelingWrap').style.display='none';
  fake.remove();

  process.exit(0);
}, 150);


