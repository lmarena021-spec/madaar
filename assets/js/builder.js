/* =================================================================
   Plan Builder — fast, settings-driven planning
   - Defaults come from advisor settings (window.PLANNER_CFG)
   - Smart autofill from last choices (server memory)
   - Right-click context menu on pills and empty cells
   - Copy: single-paste or sticky multi-paste (configurable)
   - Clear day / clear whole-week unit
   ================================================================= */
(() => {
  'use strict';
  const grid = document.getElementById('planGrid');
  if (!grid) return;

  const CFG = Object.assign({
    defaultDuration: 90, defaultTestCount: 40, defaultPriority: 'normal',
    pasteMode: 'single', gridDensity: 'comfortable', smartAutofill: true,
    specialReading: 60, specialExam: 50,
  }, window.PLANNER_CFG || {});

  const planId = grid.dataset.plan;
  const form = document.getElementById('taskForm');
  const status = document.getElementById('saveStatus');
  const copyHint = document.getElementById('copyHint');
  const copyHintText = document.getElementById('copyHintText');
  const titleInput = document.getElementById('f_title');
  const titleHintEl = document.getElementById('titleHint');
  const subjectInput = document.getElementById('f_subject');
  const targetInput = document.getElementById('f_target');
  const unitInput = document.getElementById('f_unit');
  const durInput = document.getElementById('f_dur');
  const prioInput = document.getElementById('f_prio');
  const descInput = document.getElementById('f_desc');
  const srcInput = document.getElementById('f_source');
  const subjChips = document.getElementById('subjChips');
  const chapQuick = document.getElementById('chapQuick');

  const DAY_NAMES = ['شنبه','یکشنبه','دوشنبه','سه‌شنبه','چهارشنبه','پنجشنبه','جمعه'];
  const UNIT_NAMES_JS = (window.PLANNER_UNITS || ['واحد اول','واحد دوم','واحد سوم','واحد چهارم','واحد پنجم','واحد ششم','واحد هفتم','','واحد ویژه']);

  function paintCellChips() {
    const d = +document.getElementById('taskDay').value;
    const u = +document.getElementById('taskUnit').value;
    const dc = document.getElementById('tmDayChip');
    const uc = document.getElementById('tmUnitChip');
    if (dc) dc.textContent = DAY_NAMES[d] || '';
    if (uc) uc.textContent = String(u) === '8' ? 'واحد ویژه' : (UNIT_NAMES_JS[u] || '');
  }

  // quick number buttons inside the modal (target + duration)
  document.getElementById('quickTargets')?.addEventListener('click', (e) => {
    const b = e.target.closest('[data-target]'); if (!b) return;
    targetInput.value = b.dataset.target;
    document.querySelectorAll('#quickTargets .tm2-qbtn').forEach(x => x.classList.toggle('active', x === b));
    updatePreview();
  });
  document.getElementById('quickDurations')?.addEventListener('click', (e) => {
    const b = e.target.closest('[data-dur]'); if (!b) return;
    ensureSelectValue(durInput, b.dataset.dur);
    document.querySelectorAll('#quickDurations .tm2-qbtn').forEach(x => x.classList.toggle('active', x === b));
    updatePreview();
  });
  targetInput.addEventListener('input', () => {
    document.querySelectorAll('#quickTargets .tm2-qbtn').forEach(x =>
      x.classList.toggle('active', x.dataset.target === targetInput.value));
  });
  durInput.addEventListener('change', () => {
    document.querySelectorAll('#quickDurations .tm2-qbtn').forEach(x =>
      x.classList.toggle('active', x.dataset.dur === durInput.value));
  });

  const CLIP_KEY = 'madar_planner_task_clipboard_v1';
  let copiedTask = null;     // payload currently on the clipboard
  let stickyPaste = false;   // true => keep pasting until stopped
  let draggedId = null;
  let titleTouched = false;

  const closeIco = '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M18 6L6 18M6 6l12 12"/></svg>';
  const copyIco = '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>';
  const srcIco = '<svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="vertical-align:-1px"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>';

  const faNumLocal = (n)=>String(n).replace(/\d/g,d=>'۰۱۲۳۴۵۶۷۸۹'[d]);
  const esc = (s)=>String(s||'').replace(/[&<>"]/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
  const dataAttr = (obj)=>esc(JSON.stringify(obj)).replace(/'/g,'&#39;');
  const intOrEmpty = (v)=> (v===null||v===undefined||v==='') ? '' : parseInt(v,10);

  const updateDurationHot = () => durInput?.classList.toggle('duration-hot', ['45','60','90'].includes(String(durInput.value)));
  // keep the quick chips in sync even when the value was set programmatically
  function syncQuickChips() {
    document.querySelectorAll('#quickTargets .tm2-qbtn').forEach(x =>
      x.classList.toggle('active', x.dataset.target === String(targetInput.value)));
    document.querySelectorAll('#quickDurations .tm2-qbtn').forEach(x =>
      x.classList.toggle('active', x.dataset.dur === String(durInput.value)));
  }
  durInput?.addEventListener('change', updateDurationHot);

  /* --- type defaults; duration & test-count pull from advisor settings --- */
  const DUR = CFG.defaultDuration || 90;
  const TESTS = CFG.defaultTestCount || 40;
  const PRIO = CFG.defaultPriority || 'normal';
  const TYPE_DEFAULTS = {
    study:       { target:'',    unit:'درسنامه', dur:DUR, title:'مطالعه',      priority:'', desc:'' },
    test:        { target:TESTS, unit:'تست',     dur:DUR, title:'تست',         priority:'', desc:'' },
    review:      { target:'',    unit:'مبحث',    dur:45,  title:'مرور',        priority:'', desc:'' },
    textbook:    { target:20,    unit:'صفحه',    dur:DUR, title:'کتاب درسی',   priority:'', desc:'خواندن متن کتاب + نکات و شکل‌ها' },
    descriptive: { target:10,    unit:'سوال',    dur:DUR, title:'سوال تشریحی', priority:'', desc:'' },
    reading:     { target:1,     unit:'ساعت',    dur:CFG.specialReading||60, title:'روزخوانی', priority:'', desc:'' },
    exam:        { target:50,    unit:'دقیقه',   dur:CFG.specialExam||50,    title:'آزمونک',  priority:'', desc:'' },
    analysis:    { target:'',    unit:'دقیقه',   dur:60,  title:'تحلیل آزمون', priority:'', desc:'بررسی پاسخ‌نامه، علت غلط‌ها و درصدها' },
    special:     { target:'',    unit:'دقیقه',   dur:CFG.specialReading||60, title:'واحد ویژه', priority:'', desc:'' },
    mock:        { target:'',    unit:'دقیقه',   dur:120, title:'آزمون',       priority:'', desc:'' },
    custom:      { target:'',    unit:'تست',     dur:DUR, title:'تسک دلخواه',  priority:'', desc:'' },
  };
  // پیش‌فرض تعداد تست هر درس (مثل برنامه‌ی واقعی): زیست ۴۰، ریاضی ۳۵، شیمی/فیزیک ۳۰
  const SUBJECTS = window.SUBJECTS || [];
  const subjMap = {}; SUBJECTS.forEach(s=>subjMap[String(s.id)] = s);
  function subjectTestDefault(id){ const s = subjMap[String(id)]; return s ? (s.testDefault||TESTS) : TESTS; }

  const PRESETS = {
    // ترکیبیِ پرکاربرد: درسنامه + تست (مطابق برنامه‌ی واقعی)
    study_test30: { type:'study', target:30, unit:'تست', dur:DUR, title:'درسنامه + تست', combo:true },
    study_test35: { type:'study', target:35, unit:'تست', dur:DUR, title:'درسنامه + تست', combo:true },
    study_test40: { type:'study', target:40, unit:'تست', dur:DUR, title:'درسنامه + تست', combo:true },
    test20:   { type:'test',        target:20,    unit:'تست',   dur:45,  title:'تست' },
    test30:   { type:'test',        target:30,    unit:'تست',   dur:50,  title:'تست' },
    test40:   { type:'test',        target:40,    unit:'تست',   dur:60,  title:'تست' },
    test50:   { type:'test',        target:50,    unit:'تست',   dur:75,  title:'تست' },
    study60:  { type:'study',       target:'',    unit:'درسنامه', dur:60, title:'مطالعه' },
    study90:  { type:'study',       target:'',    unit:'درسنامه', dur:90, title:'مطالعه' },
    textbook: { type:'textbook',    target:20,    unit:'صفحه',  dur:60,  title:'کتاب درسی' },
    errorbook:{ type:'review',      target:'',    unit:'مبحث',  dur:45,  title:'غلط‌نامه' },
    review45: { type:'review',      target:'',    unit:'مبحث',  dur:45,  title:'مرور' },
    review15: { type:'review',      target:'',    unit:'مبحث',  dur:15,  title:'مرور ویژه' },
    desc:     { type:'descriptive', target:10,    unit:'سوال',  dur:60,  title:'سوال تشریحی' },
    reading:  { type:'reading',     target:1,     unit:'ساعت',  dur:CFG.specialReading||60, title:'روزخوانی' },
    exam:     { type:'exam',        target:50,    unit:'دقیقه', dur:CFG.specialExam||50,    title:'آزمونک' },
    class_video: { type:'study',    target:'',    unit:'درسنامه', dur:90, title:'مطابق کلاس/ویدیو', source:'کلاس/ویدیو' },
    test_bank:   { type:'test',     target:30,    unit:'تست',  dur:60,  title:'بانک تست', source:'بانک تست' },
    analysis:    { type:'analysis', target:'',    unit:'دقیقه', dur:60,  title:'تحلیل آزمون' },
    mock:        { type:'mock',     target:'',    unit:'دقیقه', dur:120, title:'آزمون' },
  };

  const setStatus = (state, text) => {
    if (!status) return;
    status.className = 'save-status ' + state;
    status.innerHTML = (state==='saving'?'<span class="spinner" style="width:14px;height:14px"></span>':
      '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 6L9 17l-5-5"/></svg>') + ' ' + text;
  };

  function ensureSelectValue(sel, val) {
    if (val === null || val === undefined) val = '';
    val = String(val);
    if (val !== '' && ![...sel.options].some(o => o.value === val)) {
      const opt = document.createElement('option');
      opt.value = val; opt.textContent = faNumLocal(val) + ' دقیقه';
      sel.appendChild(opt);
    }
    sel.value = val;
    if (sel === durInput) updateDurationHot();
  }

  function pillHTML(t) {
    const meta = [];
    if (t.target_count!==null && t.target_count!=='') meta.push('<b>'+faNumLocal(t.target_count)+'</b> '+(t.target_unit||''));
    if (t.duration_min) meta.push('<b>'+faNumLocal(t.duration_min)+'</b> دقیقه');
    const typeLabel = (window.TASK_TYPES?.[t.task_type]?.label) || t.type_label || t.task_type;
    const src = t.source || '';
    const data = {
      id:t.id, title:t.title, description:t.description||'', source:src, task_type:t.task_type,
      day_index:t.day_index, unit_index:t.unit_index,
      target_count:t.target_count??'', target_unit:t.target_unit||'تست',
      duration_min:t.duration_min??'', priority:t.priority||'normal', subject_id:t.subject_id??'',
      is_done:t.is_done?1:0
    };
    return `<div class="task-pill type-${esc(t.task_type)}" draggable="true" data-id="${t.id}" data-json='${dataAttr(data)}'>
      <div class="tp-actions">
        <button class="tp-copy" data-copy data-tip="کپی تسک (C)" aria-label="کپی تسک">${copyIco}</button>
        <button class="tp-del" data-del data-tip="حذف (Delete)" aria-label="حذف تسک">${closeIco}</button>
      </div>
      <span class="tp-title">${esc(t.title)}</span>
      ${meta.length?`<span class="tp-meta">${meta.map(m=>`<span>${m}</span>`).join('<i class="tp-dot">·</i>')}</span>`:''}
      ${src?`<span class="tp-src">${srcIco} ${esc(src)}</span>`:''}
      <span class="tp-type">${esc(typeLabel)}</span>
    </div>`;
  }

  function cellTasks(cell) { return cell.querySelector('.cell-tasks'); }
  function findCell(day, unit) { return grid.querySelector(`.cell[data-day="${day}"][data-unit="${unit}"]`); }
  function insertTaskIntoCell(t, cell){
    if (!cell) return;
    const box = cellTasks(cell);
    if (String(t.unit_index ?? cell.dataset.unit) !== '8') {
      // یک خانه، یک تسک — همیشه جایگزین می‌شود (قاعده‌ی برنامه‌ریز).
      box.innerHTML = '';
    } else {
      // واحد ویژه ظرفیت ۳ دارد؛ قدیمی‌ترین اضافه‌ها حذف می‌شوند تا از قلم نیفتند.
      const pills = [...box.querySelectorAll('.task-pill')];
      if (pills.length >= 3) pills.slice(2).forEach(p => p.remove());
    }
    box.insertAdjacentHTML('beforeend', pillHTML(t));
    const added = box.lastElementChild;
    if (added) { added.tabIndex = 0; added.classList.add('tp-just-added'); }
    cell.classList.remove('is-empty');
  }

  /* ---------------- copy / paste ---------------- */
  function clearCopyMode() {
    copiedTask = null; stickyPaste = false;
    try { localStorage.removeItem(CLIP_KEY); } catch(_) {}
    document.body.classList.remove('copy-mode');
    if (copyHint) copyHint.style.display = 'none';
    document.querySelectorAll('.task-pill.copy-source').forEach(p=>p.classList.remove('copy-source'));
  }
  function setCopyMode(pill) {
    copiedTask = JSON.parse(pill.dataset.json);
    try { localStorage.setItem(CLIP_KEY, JSON.stringify(copiedTask)); } catch(_) {}
    stickyPaste = (CFG.pasteMode === 'sticky');
    document.body.classList.add('copy-mode');
    if (copyHint) copyHint.style.display = 'inline-flex';
    if (copyHintText) copyHintText.textContent = stickyPaste
      ? 'حالت چسبان: روی هر خانه بزنید تا پیست شود (Esc = پایان)'
      : 'برای پیست، خانه مقصد را بزنید';
    document.querySelectorAll('.task-pill.copy-source').forEach(p=>p.classList.remove('copy-source'));
    pill.classList.add('copy-source');
    toast(stickyPaste ? 'کپی شد؛ چند خانه پشت‌سرهم پیست کنید' : 'کپی شد؛ خانه مقصد را بزنید', 'info', 2400);
  }

  // نگه‌داری کلیپ‌بورد تسک بین هفته‌ها؛ می‌توان یک تسک را در هفته بعد پیست کرد.
  try {
    const saved = localStorage.getItem(CLIP_KEY);
    if (saved) {
      copiedTask = JSON.parse(saved);
      stickyPaste = (CFG.pasteMode === 'sticky');
      document.body.classList.add('copy-mode');
      if (copyHint) copyHint.style.display = 'inline-flex';
      if (copyHintText) copyHintText.textContent = 'تسک کپی‌شده آماده پیست است؛ خانه مقصد را بزنید (Esc = لغو)';
    }
  } catch(_) {}


  /* ---------------- subject helpers ---------------- */
  function currentSubjectId(){ return subjectInput.value || ''; }
  function currentSubjectName(){
    const s = subjMap[String(subjectInput.value)];
    return s ? s.name : '';
  }
  function setSubject(id){
    subjectInput.value = id || '';
    if (subjChips) subjChips.querySelectorAll('.subj-chip').forEach(c=>{
      const on = (c.dataset.subject||'') === String(id||'');
      c.classList.toggle('active', on);
      c.tabIndex = on ? 0 : -1;        // roving tabindex روی کل گروه
      c.setAttribute('aria-pressed', on ? 'true' : 'false');
    });
    // فصل سریع فقط وقتی درس انتخاب شده معنی دارد
    if (chapQuick) chapQuick.hidden = !id;
    // chapter picker button visibility
    const cpWrap = document.getElementById('chapPickerWrap');
    if (cpWrap) cpWrap.hidden = !id;
  }

  /* ---------------- modal helpers ---------------- */
  function setType(type, applyDefaults = true, force = false) {
    document.getElementById('taskType').value = type;
    const opts = [...document.querySelectorAll('.type-opt')];
    opts.forEach(o=>{
      const on = o.dataset.type === type;
      o.classList.toggle('active', on);
      o.setAttribute('aria-checked', on ? 'true' : 'false');
      o.tabIndex = on ? 0 : -1;          // roving: یک توقف Tab برای کل گروه
    });
    if (applyDefaults) applyTypeDefaults(type, force);
    updatePreview();
  }

  // عنوان هوشمند: «نام‌درس فصل» اگر فصلی نوشته نشده، فقط نام درس
  function buildTitle(type, fallback){
    const name = currentSubjectName();
    if (['reading','exam'].includes(type)) return fallback || (TYPE_DEFAULTS[type]?.title || 'تسک');
    if (name) {
      // اگر کاربر فصلی در عنوان داشته، نگه‌دار
      const cur = titleInput.value.trim();
      const m = cur.match(/(ف[\u06F0-\u06F9\d]+|فصل\s*[\u06F0-\u06F9\d]+)/);
      const chap = m ? ' ' + m[0] : '';
      return name + chap;
    }
    return fallback || (TYPE_DEFAULTS[type]?.title || 'تسک');
  }

  function applyTypeDefaults(type, force = false) {
    const d = TYPE_DEFAULTS[type] || TYPE_DEFAULTS.study;
    // برای تست: تعداد را بر اساس درس انتخاب‌شده دقیق کن
    let target = d.target;
    if (type === 'test') target = currentSubjectId() ? subjectTestDefault(currentSubjectId()) : (d.target || TESTS);
    targetInput.value = target ?? '';
    unitInput.value = d.unit || 'تست';
    ensureSelectValue(durInput, d.dur ?? '');
    if (prioInput) prioInput.value = (d.priority && d.priority !== 'normal') ? d.priority : '';
    if (d.desc !== undefined) descInput.value = d.desc || '';
    if (srcInput && !document.getElementById('taskId').value) srcInput.value = '';
    if (!titleTouched || force) { titleInput.value = buildTitle(type, d.title); titleTouched = false; }
    updatePreview();
  }

  // وقتی درس عوض می‌شود: عنوان و تعداد تست بر اساس درس به‌روز شوند (بدون پاک‌کردن دستکاری کاربر)
  function onSubjectChange(){
    const type = document.getElementById('taskType').value;
    if (!titleTouched) titleInput.value = buildTitle(type);
    if (type === 'test' && currentSubjectId()) {
      // فقط اگر مقدار، همان پیش‌فرض عمومی بوده (یعنی کاربر دستی عوض نکرده)
      targetInput.value = subjectTestDefault(currentSubjectId());
    }
    updatePreview();
  }

  function applyPreset(key) {
    const p = PRESETS[key]; if (!p) return;
    setType(p.type, false);
    // برای ترکیبی، اگر درس انتخاب شده تعداد تستش را دقیق کن
    let target = p.target;
    if (p.combo && currentSubjectId()) target = subjectTestDefault(currentSubjectId());
    targetInput.value = target ?? '';
    unitInput.value = p.unit || 'تست';
    ensureSelectValue(durInput, p.dur ?? '');
    const d = TYPE_DEFAULTS[p.type] || {};
    if (prioInput) prioInput.value = '';
    descInput.value = p.combo ? 'درسنامه + تست' : (d.desc || '');
    if (srcInput) srcInput.value = '';
    titleInput.value = buildTitle(p.type, p.title);
    titleTouched = false;
    updatePreview();
  }

  /* ---------------- live preview ---------------- */
  function updatePreview(){
    const pill = document.getElementById('previewPill');
    if (!pill) return;
    const type = document.getElementById('taskType').value;
    pill.className = 'task-pill type-' + type;
    pill.style.cursor = 'default'; pill.style.paddingTop = '9px';
    document.getElementById('pvTitle').textContent = titleInput.value.trim() || buildTitle(type) || 'تسک';
    const meta = [];
    if (targetInput.value !== '') meta.push(faNumLocal(targetInput.value) + ' ' + (unitInput.value || ''));
    if (durInput.value) meta.push(faNumLocal(durInput.value) + ' دقیقه');
    if (srcInput && srcInput.value.trim()) meta.push('منبع: ' + srcInput.value.trim());
    document.getElementById('pvMeta').textContent = meta.join(' · ');
    document.getElementById('pvMeta').style.display = meta.length ? '' : 'none';
    document.getElementById('pvType').textContent = (window.TASK_TYPES?.[type]?.label) || type;
    // header icon/sub
    const sub = document.getElementById('taskModalSub');
    if (sub && !document.getElementById('taskId').value) {
      sub.textContent = currentSubjectName()
        ? ('درس: ' + currentSubjectName() + ' — بقیه موارد خودکار پر شد، در صورت نیاز ویرایش کنید.')
        : 'درس و نوع را انتخاب کنید؛ بقیه‌ی موارد خودکار پر می‌شوند.';
    }
  }

  /* ---------- apply a server "smart suggestion" into the modal ---------- */
  function applySuggestion(s) {
    if (!s) return false;
    if (s.subject_id) setSubject(String(s.subject_id));
    setType(s.task_type || 'study', false);
    targetInput.value = (s.target_count ?? '') === '' ? '' : s.target_count;
    unitInput.value = s.target_unit || (TYPE_DEFAULTS[s.task_type]?.unit) || 'تست';
    ensureSelectValue(durInput, s.duration_min ?? CFG.defaultDuration);
    if (prioInput) prioInput.value = (s.priority && s.priority !== 'normal') ? s.priority : '';
    if (srcInput) srcInput.value = '';
    if (!titleTouched) titleInput.value = buildTitle(s.task_type || 'study');
    updatePreview();
    return true;
  }

  // ساجست کش می‌شود: باز کردن مودال هرگز منتظر شبکه نمی‌ماند.
  const suggestCache = new Map();
  function suggestionKey(unit, subjectId) { return String(unit) + ':' + String(subjectId || ''); }

  function fetchSuggestion(unit, subjectId) {
    if (!CFG.smartAutofill) return null;
    const key = suggestionKey(unit, subjectId);
    if (suggestCache.has(key)) return Promise.resolve(suggestCache.get(key));
    return api(window.API_TASKS, { method:'POST', body:{ action:'suggest', unit_index:unit, subject_id:subjectId||'' } })
      .then(d => { const s = d.suggestion || null; suggestCache.set(key, s); return s; })
      .catch(() => null);
  }

  // پیش‌بارگذاری ساجست‌ها بعد از لود صفحه (بی‌صدا، در زمان بیکاری)
  function prefetchSuggestions() {
    const idle = window.requestIdleCallback || ((fn) => setTimeout(fn, 900));
    idle(() => { for (let u = 0; u < 8; u++) fetchSuggestion(u, ''); });
  }

  function openNew(day, unit, keep) {
    // keep = { subject, type } → «ذخیره و بعدی» درس و نوع را نگه می‌دارد تا
    // مشاور برای تسک‌های هم‌درس، دوباره چیپ درس را نزند.
    const keepSubject = keep?.subject || '';
    const keepType = keep?.type || '';
    form.reset();
    titleTouched = false;
    if (titleHintEl) titleHintEl.textContent = 'خودکار پر می‌شود';
    setSubject(keepSubject);
    document.getElementById('taskId').value = '';
    document.getElementById('taskDay').value = day;
    document.getElementById('taskUnit').value = unit;
    const defaultType = keepType || (String(unit) === '8' ? 'reading' : 'test');
    setType(defaultType, true, true);
    document.getElementById('taskModalTitle').textContent = 'افزودن تسک';
    document.getElementById('taskHeadIco') && (document.getElementById('taskHeadIco').innerHTML = document.querySelector('.type-opt.active .icon-tile')?.innerHTML || document.getElementById('taskHeadIco').innerHTML);
    document.getElementById('deleteTaskBtn').style.display = 'none';
    document.getElementById('saveNextBtn').hidden = false;  // new task: allow "save & next"
    const nxHint = document.getElementById('tmFootNextHint'); if (nxHint) nxHint.hidden = false;
    const repBtn = document.getElementById('saveRepeatBtn'); if (repBtn) repBtn.hidden = false;
    if (keepSubject) { setSubject(keepSubject); onSubjectChange(); }
    paintCellChips();
    syncQuickChips();
    openModal('taskModal');
    // focus the title field immediately — the modal never waits on the network
    setTimeout(() => titleInput.focus(), 60);

    // «ذخیره و بعدی» درس و نوع را از قبل دارد؛ ساجست فقط مزاحم است و
    // ممکن است عنوانِ نیمه‌نوشته‌ی مشاور را عوض کند.
    if (keep) return;

    // smart autofill arrives late and only fills fields the advisor hasn't touched
    if (CFG.smartAutofill && String(unit) !== '8') {
      fetchSuggestion(unit, '').then((s) => {
        if (s && document.getElementById('taskId').value === '' &&
            String(document.getElementById('taskUnit').value) === String(unit) && !titleTouched &&
            document.getElementById('taskModal').classList.contains('open')) {
          applySuggestion(s);
          syncQuickChips();
        }
      });
    }
  }

  function openEdit(pill) {
    const t = JSON.parse(pill.dataset.json);
    form.reset();
    titleTouched = true;
    document.getElementById('taskId').value = t.id;
    document.getElementById('taskDay').value = t.day_index ?? '';
    document.getElementById('taskUnit').value = t.unit_index ?? '';
    titleInput.value = t.title || '';
    descInput.value = t.description || '';
    if (srcInput) srcInput.value = t.source || '';
    targetInput.value = t.target_count===''?'':t.target_count;
    unitInput.value = t.target_unit || 'تست';
    ensureSelectValue(durInput, t.duration_min===''?'':t.duration_min);
    if (prioInput) prioInput.value = (t.priority && t.priority !== 'normal') ? t.priority : '';
    setSubject(t.subject_id || '');
    setType(t.task_type, false);
    document.getElementById('taskModalTitle').textContent = 'ویرایش تسک';
    document.getElementById('deleteTaskBtn').style.display = '';
    document.getElementById('deleteTaskBtn').dataset.id = t.id;
    paintCellChips();
    syncQuickChips();
    updatePreview();
    document.getElementById('saveNextBtn').hidden = true;   // editing: no "save & next"
    const nxHint2 = document.getElementById('tmFootNextHint'); if (nxHint2) nxHint2.hidden = true;
    const repBtn2 = document.getElementById('saveRepeatBtn'); if (repBtn2) repBtn2.hidden = true;
    openModal('taskModal');
    setTimeout(() => titleInput.focus(), 60);
  }

  async function createInCell(data, cell, learn=false) {
    const payload = {
      action:'create', plan_id:planId,
      title:data.title || '', description:data.description || '', source:data.source || '', task_type:data.task_type || 'study',
      day_index:cell.dataset.day, unit_index:cell.dataset.unit,
      target_count:data.target_count ?? '', target_unit:data.target_unit || 'تست', duration_min:data.duration_min ?? '',
      subject_id:data.subject_id || '', priority:data.priority || '',
    };
    if (!learn) payload._no_learn = 1;
    setStatus('saving','در حال کپی…');
    const d = await api(window.API_TASKS, { method:'POST', body: payload });
    insertTaskIntoCell(d.task, cell);
    setStatus('saved','ذخیره شد');
    recalc();
    return d.task;
  }

  async function pasteInto(cell) {
    if (!copiedTask) return;
    try {
      await createInCell(copiedTask, cell);
      toast('تسک پیست شد','success',1200);
      if (!stickyPaste) clearCopyMode();
    } catch(err){ toast(err.error||'خطا در کپی','error'); }
  }

  async function moveToCell(id, cell) {
    setStatus('saving','در حال جابه‌جایی…');
    const d = await api(window.API_TASKS, { method:'POST', body:{ action:'move', id, day_index:cell.dataset.day, unit_index:cell.dataset.unit } });
    document.querySelector(`.task-pill[data-id="${id}"]`)?.remove();
    insertTaskIntoCell(d.task, cell);
    setStatus('saved','جابه‌جا شد');
    recalc();
    return d.task;
  }

  /* ---------------- grid clicks ---------------- */
  grid.addEventListener('click', async (e) => {
    hideCtx();
    const copy = e.target.closest('[data-copy]');
    if (copy) { e.stopPropagation(); setCopyMode(copy.closest('.task-pill')); return; }
    const del = e.target.closest('[data-del]');
    if (del) { e.stopPropagation(); deleteTask(del.closest('.task-pill')); return; }
    const pill = e.target.closest('.task-pill');
    if (pill) { e.stopPropagation(); if (copiedTask) { /* clicking pill while pasting still pastes into its cell */ }
      openEdit(pill); return; }
    const cell = e.target.closest('.cell');
    if (!cell) return;
    if (copiedTask) { await pasteInto(cell); return; }
    openNew(cell.dataset.day, cell.dataset.unit);
  });

  /* ---------------- right-click context menu ---------------- */
  const ctxMenu = document.getElementById('ctxMenu');
  const ctxCell = document.getElementById('ctxCell');
  let ctxPill = null, ctxCellEl = null;

  function showCtx(menu, x, y) {
    hideCtx();
    menu.hidden = false;
    const w = menu.offsetWidth || 200, h = menu.offsetHeight || 200;
    const px = Math.min(x, window.innerWidth - w - 8);
    const py = Math.min(y, window.innerHeight - h - 8);
    menu.style.left = px + 'px';
    menu.style.top = py + 'px';
    menu.classList.add('open');
  }
  function hideCtx() {
    [ctxMenu, ctxCell].forEach(m=>{ if(m){ m.hidden = true; m.classList.remove('open'); } });
  }

  grid.addEventListener('contextmenu', (e) => {
    const pill = e.target.closest('.task-pill');
    const cell = e.target.closest('.cell');
    if (pill) {
      e.preventDefault();
      ctxPill = pill; ctxCellEl = cell;
      const doneBtn = ctxMenu.querySelector('[data-act="done"]');
      const isDone = JSON.parse(pill.dataset.json).is_done;
      if (doneBtn) doneBtn.style.display = '';
      showCtx(ctxMenu, e.clientX, e.clientY);
    } else if (cell) {
      e.preventDefault();
      ctxCellEl = cell; ctxPill = null;
      const pasteBtn = ctxCell.querySelector('[data-act="paste"]');
      if (pasteBtn) pasteBtn.style.display = copiedTask ? '' : 'none';
      showCtx(ctxCell, e.clientX, e.clientY);
    }
  });

  ctxMenu?.addEventListener('click', async (e) => {
    const btn = e.target.closest('.ctx-item'); if (!btn || !ctxPill) return;
    const act = btn.dataset.act; const pill = ctxPill; hideCtx();
    if (act === 'edit') openEdit(pill);
    else if (act === 'copy') setCopyMode(pill);
    else if (act === 'copy_next_day') {
      const data = JSON.parse(pill.dataset.json);
      const cell = pill.closest('.cell');
      const nextDay = parseInt(cell.dataset.day || '0', 10) + 1;
      if (nextDay > 6) { toast('روز بعدی در این هفته وجود ندارد','info'); return; }
      const target = findCell(nextDay, cell.dataset.unit);
      try { await createInCell(data, target); toast('برای روز بعد کپی شد','success',1200); }
      catch(err){ toast(err.error||'خطا در کپی','error'); }
    }
    else if (act === 'move_next_day') {
      const cell = pill.closest('.cell');
      const nextDay = parseInt(cell.dataset.day || '0', 10) + 1;
      if (nextDay > 6) { toast('روز بعدی در این هفته وجود ندارد','info'); return; }
      try { await moveToCell(pill.dataset.id, findCell(nextDay, cell.dataset.unit)); toast('به روز بعد منتقل شد','success',1200); }
      catch(err){ toast(err.error||'خطا در انتقال','error'); }
    }
    else if (act === 'move_special') {
      const cell = pill.closest('.cell');
      try { await moveToCell(pill.dataset.id, findCell(cell.dataset.day, 8)); toast('به واحد ویژه منتقل شد','success',1200); }
      catch(err){ toast(err.error||'خطا در انتقال','error'); }
    }
    else if (act === 'done') toggleDoneAdvisor(pill);
    else if (act === 'delete') deleteTask(pill);
    else if (act === 'duplicate_week') {
      const data = JSON.parse(pill.dataset.json);
      const cell = pill.closest('.cell');
      const day = +cell.dataset.day, unit = +cell.dataset.unit;
      if (!await askConfirm('همین تسک در بقیه روزهای هفته (۶ روز) هم ثبت شود؟', 'تکرار کن', { danger: false })) return;
      const items = [];
      for (let d = 0; d < 7; d++) {
        if (d === day) continue;
        items.push({
          title: data.title, subject_id: data.subject_id, task_type: data.task_type,
          target_count: data.target_count, target_unit: data.target_unit || 'تست',
          duration_min: data.duration_min, source: data.source || '',
          day_index: d, unit_index: unit,
        });
      }
      try {
        const r = await api(window.API_TASKS, { method:'POST', body:{ action:'bulk_create', plan_id: planId, items } });
        await refreshGrid();
        toast(fromLatin(String(r.created)) + ' تسک در بقیه هفته ثبت شد', 'success', 2200);
      } catch (err) { toast(err.error || 'خطا در تکرار', 'error'); }
    }
    else if (act === 'move_day_pick') {
      const cell = pill.closest('.cell');
      const dayNames = ['شنبه','یکشنبه','دوشنبه','سه‌شنبه','چهارشنبه','پنجشنبه','جمعه'];
      // a tiny inline picker keeps this one keystroke away
      const sheet = document.createElement('div');
      sheet.className = 'day-picker-sheet';
      sheet.innerHTML = '<b>انتقال به کدام روز؟</b>' + dayNames.map((n, i) =>
        `<button type="button" data-day="${i}" ${i === +cell.dataset.day ? 'disabled' : ''}>${n}</button>`).join('')
        + '<button type="button" class="dp-cancel">انصراف</button>';
      document.body.appendChild(sheet);
      sheet.addEventListener('click', async (ev) => {
        const b = ev.target.closest('[data-day]');
        if (b) {
          sheet.remove();
          try { await moveToCell(pill.dataset.id, findCell(+b.dataset.day, cell.dataset.unit)); toast('منتقل شد','success',1200); }
          catch (err) { toast(err.error || 'خطا در انتقال', 'error'); }
        } else if (ev.target.closest('.dp-cancel')) sheet.remove();
      });
    }
  });

  ctxCell?.addEventListener('click', async (e) => {
    const btn = e.target.closest('.ctx-item'); if (!btn || !ctxCellEl) return;
    const act = btn.dataset.act; const cell = ctxCellEl; hideCtx();
    if (act === 'add') openNew(cell.dataset.day, cell.dataset.unit);
    else if (act === 'paste') pasteInto(cell);
    else if (act === 'clear_cell') {
      const pills = [...cell.querySelectorAll('.task-pill')];
      if (!pills.length) return;
      if (!await askConfirm('همه‌ی تسک‌های این خانه حذف شود؟','پاک کن')) return;
      for (const p of pills) {
        try { await api(window.API_TASKS,{method:'POST',body:{action:'delete',id:p.dataset.id}}); p.remove(); }
        catch(_) {}
      }
      recalc(); toast('خانه خالی شد','success',1200);
    }
  });

  document.addEventListener('click', (e)=>{ if(!e.target.closest('.ctx-menu')) hideCtx(); });
  document.addEventListener('scroll', hideCtx, true);
  window.addEventListener('resize', hideCtx);

  // advisor-side done toggle (visual + persisted as a simple flag)
  async function toggleDoneAdvisor(pill){
    const data = JSON.parse(pill.dataset.json);
    pill.classList.toggle('done');
    data.is_done = pill.classList.contains('done') ? 1 : 0;
    pill.dataset.json = JSON.stringify(data);
    recalc();
    toast('وضعیت نمایش تغییر کرد (نهایی‌سازی با دانش‌آموز است)','info',1800);
  }

  /* ---------------- drag & drop ---------------- */
  grid.addEventListener('dragstart', (e) => {
    const pill = e.target.closest('.task-pill'); if (!pill) return;
    draggedId = pill.dataset.id;
    e.dataTransfer.effectAllowed = 'move';
    e.dataTransfer.setData('text/plain', draggedId);
    setTimeout(()=>pill.classList.add('dragging'),0);
  });
  grid.addEventListener('dragend', () => {
    draggedId = null;
    document.querySelectorAll('.task-pill.dragging').forEach(p=>p.classList.remove('dragging'));
    document.querySelectorAll('.cell.drop-target').forEach(c=>c.classList.remove('drop-target'));
  });
  grid.addEventListener('dragover', (e) => {
    const cell = e.target.closest('.cell'); if (!cell || !draggedId) return;
    e.preventDefault(); e.dataTransfer.dropEffect = 'move';
    document.querySelectorAll('.cell.drop-target').forEach(c=>{ if(c!==cell)c.classList.remove('drop-target'); });
    cell.classList.add('drop-target');
  });
  grid.addEventListener('dragleave', (e) => {
    const cell = e.target.closest('.cell'); if (cell && !cell.contains(e.relatedTarget)) cell.classList.remove('drop-target');
  });
  grid.addEventListener('drop', async (e) => {
    const cell = e.target.closest('.cell'); if (!cell) return;
    e.preventDefault(); cell.classList.remove('drop-target');
    const id = draggedId || e.dataTransfer.getData('text/plain'); if (!id) return;
    try { await moveToCell(id, cell); }
    catch(err){ toast(err.error||'خطا در جابه‌جایی','error'); setStatus('saved','ذخیره خودکار فعال'); }
  });

  /* ---------------- touch drag (pointer events, long-press) ----------------
     HTML5 drag & drop only fires with a mouse; on a phone/tablet the advisor
     could not move tasks at all. This is a lightweight pointer fallback. */
  (function pointerDrag() {
    let pressTimer = null, ghost = null, srcPill = null, startX = 0, startY = 0;
    const clearPress = () => { clearTimeout(pressTimer); pressTimer = null; };

    grid.addEventListener('pointerdown', (e) => {
      if (e.pointerType === 'mouse') return;           // mouse keeps native DnD
      const pill = e.target.closest('.task-pill');
      if (!pill || e.target.closest('button')) return;
      srcPill = pill; startX = e.clientX; startY = e.clientY;
      pressTimer = setTimeout(() => {
        pill.classList.add('dragging');
        if (navigator.vibrate) navigator.vibrate(12);
        ghost = pill.cloneNode(true);
        ghost.className = 'task-pill drag-ghost';
        ghost.style.width = pill.offsetWidth + 'px';
        document.body.appendChild(ghost);
        moveGhost(startX, startY);
      }, 320);
    }, { passive: true });

    function moveGhost(x, y) {
      if (!ghost) return;
      ghost.style.transform = `translate(${x - 40}px, ${y - 30}px)`;
    }

    grid.addEventListener('pointermove', (e) => {
      if (!pressTimer && !ghost) return;
      if (ghost && Math.hypot(e.clientX - startX, e.clientY - startY) < 4) return;
      if (pressTimer && Math.hypot(e.clientX - startX, e.clientY - startY) > 14) { clearPress(); return; }
      if (!ghost) return;
      moveGhost(e.clientX, e.clientY);
      grid.querySelectorAll('.cell.drop-target').forEach(c => c.classList.remove('drop-target'));
      document.elementFromPoint(e.clientX, e.clientY)?.closest('.cell')?.classList.add('drop-target');
    }, { passive: true });

    async function finish(e) {
      const wasDragging = !!ghost;
      clearPress();
      if (!wasDragging) { srcPill = null; return; }
      e.preventDefault?.();
      const target = document.elementFromPoint(e.clientX, e.clientY)?.closest('.cell');
      ghost.remove(); ghost = null;
      srcPill?.classList.remove('dragging');
      grid.querySelectorAll('.cell.drop-target').forEach(c => c.classList.remove('drop-target'));
      if (target && srcPill && !target.contains(srcPill)) {
        try { await moveToCell(srcPill.dataset.id, target); }
        catch (err) { toast(err.error || 'خطا در جابه‌جایی', 'error'); }
      }
      srcPill = null;
    }
    grid.addEventListener('pointerup', finish);
    grid.addEventListener('pointercancel', () => { clearPress(); ghost?.remove(); ghost = null; srcPill?.classList.remove('dragging'); });
  })();

  document.addEventListener('keydown', (e)=>{ if(e.key==='Escape'){ clearCopyMode(); hideCtx(); } });
  document.getElementById('typeGrid').addEventListener('click', e=>{
    const o=e.target.closest('.type-opt'); if(!o) return;
    setType(o.dataset.type, true, true);
    const hi = document.getElementById('taskHeadIco');
    if (hi) hi.innerHTML = o.querySelector('.icon-tile')?.innerHTML || hi.innerHTML;
    // مسیر پیشنهادی: نوع تسک → درس → فصل. اجبار نیست، فقط تمرکز را به قدم بعد می‌برد.
    setTimeout(()=>subjChips?.querySelector('.subj-chip[data-subject]:not([data-subject=""])')?.focus(), 80);
  });
  document.getElementById('quickPresets')?.addEventListener('click', e=>{
    const b=e.target.closest('[data-preset]'); if(b) applyPreset(b.dataset.preset);
  });
  // عنوان «خودکار» فقط یک پیشنهاد است: با فوکوس کامل انتخاب می‌شود تا اولین
  // تایپ مشاور جایگزینش شود (اگر خودش دستی نوشته باشد، انتخاب نمی‌شود).
  titleInput.addEventListener('focus', () => {
    const isEdit = !!document.getElementById('taskId').value;
    if (!isEdit && !titleTouched && titleInput.value) { try { titleInput.select(); } catch (_) {} }
  });
  titleInput.addEventListener('input', () => {
    titleTouched = true;
    if (titleHintEl) titleHintEl.textContent = titleInput.value.trim() ? '' : 'خودکار پر می‌شود';
    updatePreview();
  });
  targetInput.addEventListener('input', updatePreview);
  unitInput.addEventListener('change', updatePreview);
  durInput.addEventListener('change', updatePreview);
  srcInput?.addEventListener('input', updatePreview);

  // subject chips → set hidden select + smart refresh
  subjChips?.addEventListener('click', (e)=>{
    const chip = e.target.closest('.subj-chip'); if(!chip) return;
    const sid = chip.dataset.subject || '';
    setSubject(sid);
    onSubjectChange();
    // فصل خودکار باز نمی‌شود؛ اگر مشاور فصل می‌خواهد یک‌بار دکمه را می‌زند.
    // (باز شدن اجباری، جریان تایپ سریع را قطع می‌کرد.)
  });
  // quick chapter buttons append/replace «فX» in the title
  chapQuick?.addEventListener('click', (e)=>{
    const b = e.target.closest('[data-chap]'); if(!b) return;
    const name = currentSubjectName();
    titleInput.value = (name ? name : titleInput.value.replace(/\s*(ف[\u06F0-\u06F9\d]+).*$/, '').trim())
                       + ' ' + b.dataset.chap;
    titleTouched = true; updatePreview(); titleInput.focus();
  });

  /* ---------- chapter picker modal ---------- */
  const chapterPickerModal = document.getElementById('chapterPickerModal');
  const chapterPickerBody = document.getElementById('chapterPickerBody');
  const chapterPickerBtn = document.getElementById('chapPickerBtn');

  chapterPickerBtn?.addEventListener('click', async ()=>{
    const sid = currentSubjectId();
    if (!sid) { toast('ابتدا یک درس انتخاب کنید','error'); return; }
    if (!window.API_CHAPTERS) { toast('سیستم فصل‌ها فعال نشده','error'); return; }
    openModal('chapterPickerModal');
    chapterPickerBody.innerHTML = '<div class="empty-state" style="padding:40px"><span class="spinner" style="width:28px;height:28px"></span><span>در حال بارگذاری فصل‌ها…</span></div>';
    try {
      const d = await api(window.API_CHAPTERS, { method:'POST', body: { action:'fetch', subject_id: sid, student_id: window.STUDENT_ID } });
      if (!d.ok || !Object.keys(d.chapters||{}).length) {
        chapterPickerBody.innerHTML = '<div class="empty-state" style="padding:40px"><div class="es-ico">' + (window.ICN_BOOK || '') + '</div><p>فصلی برای این درس و رشته/پایه‌ی دانش‌آموز یافت نشد.</p><p class="muted" style="font-size:.84rem">از فصل‌های سریع بالا یا عنوان دستی استفاده کنید.</p></div>';
        return;
      }
      renderChapterPicker(d.chapters, d.subject_name, d.field);
    } catch(err) {
      chapterPickerBody.innerHTML = '<div class="empty-state" style="padding:40px"><div class="es-ico">' + (window.ICN_ALERT || '') + '</div><p>' + (err.error || 'خطا در بارگذاری فصل‌ها') + '</p></div>';
    }
  });

  function renderChapterPicker(chapters, subjectName, field) {
    const fieldLabels = { tajrobi:'تجربی', riazi:'ریاضی', omumi:'عمومی' };
    let html = '<div class="cp-meta"><span class="badge badge-sage">' + esc(subjectName) + '</span>';
    html += '<span class="badge">' + (fieldLabels[field] || field) + '</span>';
    html += '<span class="badge badge-gold">همه پایه‌ها</span></div>';
    html += '<div class="cp-books">';
    let bookIndex = 0;
    for (const [bookName, items] of Object.entries(chapters)) {
      bookIndex++;
      html += '<div class="cp-book"><div class="cp-book-head"><span class="cp-book-num">' + faNumLocal(bookIndex) + '</span>';
      html += '<span class="cp-book-name">' + esc(bookName) + '</span><span class="badge">' + faNumLocal(items.length) + ' فصل</span></div>';
      html += '<div class="cp-chapters-grid">';
      for (const ch of items) {
        const chTitle = ch.chapter_name || '';
        const fullTitle = subjectName + ' ' + chTitle;
        html += '<button type="button" class="cp-chapter" data-chapter-title="' + esc(chTitle) + '" data-full-title="' + esc(fullTitle) + '">';
        html += '<span class="cp-chap-num">' + faNumLocal(ch.sort_order + 1) + '</span>';
        html += '<span class="cp-chap-name">' + esc(chTitle) + '</span>';
        html += '</button>';
      }
      html += '</div></div>';
    }
    html += '</div>';
    chapterPickerBody.innerHTML = html;

    chapterPickerBody.querySelectorAll('.cp-chapter').forEach(btn=>{
      btn.addEventListener('click', ()=>{
        const fullTitle = btn.dataset.fullTitle || (subjectName + ' ' + btn.dataset.chapterTitle);
        titleInput.value = fullTitle;
        titleTouched = true;
        updatePreview();
        closeModal('chapterPickerModal');
        setTimeout(()=>targetInput?.focus(), 80);
      });
    });
  }
  // ذخیره سریع: Ctrl+Enter همه‌جا، و Enter تنها در فیلدهای تک‌خطی.
  // (در textarea و select، Enter کار عادی خودش را می‌کند.)
  form.addEventListener('keydown', (e)=>{
    if (e.key !== 'Enter') return;
    // Ctrl+Shift+Enter = ذخیره و بعدی (باید قبل از Ctrl+Enter بررسی شود)
    if ((e.ctrlKey || e.metaKey) && e.shiftKey) {
      e.preventDefault();
      document.getElementById('saveNextBtn')?.click();
      return;
    }
    if (e.ctrlKey || e.metaKey) { e.preventDefault(); form.requestSubmit(); return; }
    if (e.altKey || e.shiftKey) return;
    const el = e.target;
    const tag = (el?.tagName || '').toLowerCase();
    const single = tag === 'input' && !['checkbox','radio','file'].includes((el.type||'').toLowerCase());
    if (single) { e.preventDefault(); form.requestSubmit(); }
  });
  // کلیدهای جهت‌دار داخل چیپ‌های درس
  document.getElementById('subjChips')?.addEventListener('keydown', (e) => {
    if (!['ArrowRight','ArrowLeft','Home','End'].includes(e.key)) return;
    const chips = [...document.querySelectorAll('#subjChips .subj-chip')];
    const cur = chips.indexOf(document.activeElement);
    if (cur < 0) return;
    e.preventDefault();
    let next = cur;
    if (e.key === 'ArrowRight') next = (cur + 1) % chips.length;
    else if (e.key === 'ArrowLeft') next = (cur - 1 + chips.length) % chips.length;
    else if (e.key === 'Home') next = 0;
    else if (e.key === 'End') next = chips.length - 1;
    chips[next].focus();
    chips[next].click();
  });

  // کلیدهای جهت‌دار داخل گروه «نوع تسک»: مثل یک radio group واقعی
  document.querySelector('.tm2-types')?.addEventListener('keydown', (e) => {
    if (!['ArrowRight','ArrowLeft','ArrowUp','ArrowDown','Home','End'].includes(e.key)) return;
    const opts = [...document.querySelectorAll('.type-opt')];
    if (!opts.length) return;
    const cur = opts.indexOf(document.activeElement);
    if (cur < 0) return;
    e.preventDefault();
    let next = cur;
    if (e.key === 'ArrowRight' || e.key === 'ArrowDown') next = (cur + 1) % opts.length;
    else if (e.key === 'ArrowLeft' || e.key === 'ArrowUp') next = (cur - 1 + opts.length) % opts.length;
    else if (e.key === 'Home') next = 0;
    else if (e.key === 'End') next = opts.length - 1;
    opts[next].focus();
    setType(opts[next].dataset.type, true, true);
  });

  document.getElementById('stopPasteBtn')?.addEventListener('click', clearCopyMode);

  /* ---------------- save (create/update) ---------------- */
  async function saveTask() {
    const id = document.getElementById('taskId').value;
    const fd = new FormData(form);
    fd.append('action', id ? 'update' : 'create');
    fd.append('plan_id', planId);
    setStatus('saving','در حال ذخیره…');
    const d = await api(window.API_TASKS, { method:'POST', body: fd });
    const t = d.task;
    if (id) document.querySelector(`.task-pill[data-id="${t.id}"]`)?.remove();
    const targetCell = findCell(t.day_index, t.unit_index);
    insertTaskIntoCell(t, targetCell);
    setStatus('saved','ذخیره شد');
    recalc();
    return t;
  }

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const editing = !!document.getElementById('taskId').value;
    try {
      await saveTask();
      closeModal('taskModal');
      toast(editing?'تسک ویرایش شد':'تسک اضافه شد','success',1400);
    } catch(err) {
      setStatus('saved','ذخیره خودکار فعال');
      toast(err.error||'خطا در ذخیره','error');
    }
  });

  /* ذخیره و بعدی: همان خانه، فرم تازه، ماوس لازم نیست */
  document.getElementById('saveNextBtn')?.addEventListener('click', async () => {
    const day = document.getElementById('taskDay').value;
    const unit = document.getElementById('taskUnit').value;
    try {
      const keepSubject = document.getElementById('f_subject')?.value || '';
      const keepType = document.getElementById('taskType')?.value || '';
      await saveTask();
      // عنوانِ تسک قبلی نباید به تسک بعدی بچسبد؛ درس و نوع حفظ می‌شوند نه متنِ
      // عنوان. عنوان خودکار از درس ساخته می‌شود و انتخاب می‌ماند تا اولین
      // کلید مشاور کل آن را جایگزین کند.
      openNew(+day, +unit, { subject: keepSubject, type: keepType });   // same cell, same lesson
      titleInput.value = keepSubject ? buildTitle(document.getElementById('taskType').value) : '';
      titleTouched = false;
      if (titleHintEl) titleHintEl.textContent = 'خودکار پر می‌شود';
      // select() بدون فوکوس بی‌اثر است، و اندکی بعد از openNew فوکوس هنوز
      // روی این فیلد نرسیده. صریحاً فوکوس کن و بعد انتخاب کن.
      requestAnimationFrame(() => {
        try { titleInput.focus({ preventScroll: true }); titleInput.select(); } catch (_) {}
      });
      toast('ذخیره شد — تسک بعدی را بنویسید','success',1500);
    } catch (err) { toast(err.error||'خطا در ذخیره','error'); }
  });

  /* ذخیره + تکرار در چند روز: ستون فقرات برنامه‌نویسی هفتگی */
  function openRepeatPicker(savedTask) {
    const curDay = +savedTask.day_index;
    const curUnit = +savedTask.unit_index;
    const sheet = document.createElement('div');
    sheet.className = 'day-picker-sheet';
    sheet.dir = 'rtl';
    sheet.innerHTML =
      '<b>در کدام روزها هم گذاشته شود؟ <span style="font-weight:500;color:var(--text-3)">(همین واحد)</span></b>' +
      '<div class="dp-days">' + DAY_NAMES.map((n, i) =>
        `<button type="button" data-day="${i}" aria-pressed="false" ${i === curDay ? 'disabled title="همین روز"' : ''}>${n}</button>`).join('') +
      '</div>' +
      '<button type="button" class="dp-all">انتخاب بقیه هفته (۶ روز)</button>' +
      '<button type="button" class="dp-go" disabled>ثبت در روزهای انتخاب‌شده</button>';
    document.body.appendChild(sheet);

    const days = [...sheet.querySelectorAll('[data-day]')];
    const go = sheet.querySelector('.dp-go');
    const chosen = () => days.filter(b => b.getAttribute('aria-pressed') === 'true').map(b => +b.dataset.day);
    const sync = () => {
      const n = chosen().length;
      go.disabled = n === 0;
      go.textContent = n ? `ثبت در ${fromLatin(String(n))} روز` : 'ثبت در روزهای انتخاب‌شده';
    };

    const onKey = (ev) => { if (ev.key === 'Escape') { sheet.remove(); document.removeEventListener('keydown', onKey); } };
    document.addEventListener('keydown', onKey);

    sheet.addEventListener('click', async (ev) => {
      const dayBtn = ev.target.closest('[data-day]');
      if (dayBtn && !dayBtn.disabled) {
        dayBtn.setAttribute('aria-pressed', dayBtn.getAttribute('aria-pressed') === 'true' ? 'false' : 'true');
        sync(); return;
      }
      if (ev.target.closest('.dp-all')) {
        days.forEach(b => { if (!b.disabled) b.setAttribute('aria-pressed', 'true'); });
        sync(); return;
      }
      if (ev.target.closest('.dp-go')) {
        const picked = chosen();
        if (!picked.length) return;
        go.disabled = true; go.textContent = 'در حال ثبت…';
        // همان تسک (عنوان + درس) در خانه‌ی هدف هست؟ پس دوباره نساز.
        const norm = (v) => String(v || '').replace(/[يى]/g, 'ی').replace(/ك/g, 'ک').replace(/\s+/g, ' ').trim();
        const dupDays = new Set();
        picked.forEach(d => {
          const cell = findCell(d, curUnit);
          if (!cell) return;
          const wantTitle = norm(savedTask.title), wantSubj = String(savedTask.subject_id || '');
          cell.querySelectorAll('.task-pill').forEach(p => {
            let j = {}; try { j = JSON.parse(p.dataset.json || '{}'); } catch (_) {}
            if (norm(j.title) === wantTitle && String(j.subject_id || '') === wantSubj) dupDays.add(d);
          });
        });
        const todo = picked.filter(d => !dupDays.has(d));
        if (!todo.length) {
          sheet.remove(); document.removeEventListener('keydown', onKey);
          toast('همه‌ی روزهای انتخابی از قبل همین تسک را داشتند', 'info', 2400);
          return;
        }
        const items = todo.map(d => ({
          title: savedTask.title, subject_id: savedTask.subject_id, task_type: savedTask.task_type,
          target_count: savedTask.target_count, target_unit: savedTask.target_unit || 'تست',
          duration_min: savedTask.duration_min, source: savedTask.source || '',
          description: savedTask.description || '',
          day_index: d, unit_index: curUnit,
        }));
        try {
          const r = await api(window.API_TASKS, { method:'POST', body:{ action:'bulk_create', plan_id: planId, items, append: 1 } });
          sheet.remove(); document.removeEventListener('keydown', onKey);
          await refreshGrid();
          const made = fromLatin(String(r.created));
          const dup = (r.skipped || []).length + dupDays.size;
          toast(dup
            ? `${made} تسک ثبت شد · ${fromLatin(String(dup))} روز از قبل داشت`
            : `${made} تسک در روزهای دیگر ثبت شد`, 'success', 2400);
        } catch (err) {
          go.disabled = false; sync();
          toast(err.error || 'خطا در تکرار', 'error');
        }
        return;
      }
      if (ev.target === sheet) sheet.remove();
    });
  }

  document.getElementById('saveRepeatBtn')?.addEventListener('click', async () => {
    try {
      const t = await saveTask();
      // تسک همین حالا ذخیره شده: مودال را ببند تا Enter دوباره تسک نسازد،
      // بعد فقط روزهای دیگر را انتخاب کن.
      closeModal('taskModal');
      openRepeatPicker(t);
    } catch (err) { toast(err.error || 'خطا در ذخیره', 'error'); }
  });

  /* Ctrl+Shift+Enter = save & next */
  document.addEventListener('keydown', (e) => {
    if (e.defaultPrevented) return;   // the form handler already saved — never save twice
    if (!document.getElementById('taskModal')?.classList.contains('open')) return;
    if ((e.ctrlKey||e.metaKey) && e.shiftKey && e.key === 'Enter') {
      e.preventDefault(); document.getElementById('saveNextBtn')?.click();
    }
  });

  document.getElementById('deleteTaskBtn').addEventListener('click', async function(){
    const id = this.dataset.id;
    const pill = document.querySelector(`.task-pill[data-id="${id}"]`);
    closeModal('taskModal');
    await deleteTask(pill);
  });
  async function deleteTask(pill){
    if(!pill) return;
    const id = pill.dataset.id;
    let snapshot = null;
    try { snapshot = JSON.parse(pill.dataset.json); } catch (e) {}
    try {
      await api(window.API_TASKS,{method:'POST',body:{action:'delete',id}});
      pill.remove(); recalc();
      // undo: recreate the exact same task in the same cell
      toast('تسک حذف شد','info',6000, snapshot ? {
        label:'بازگردانی',
        run: async () => {
          try {
            const r = await api(window.API_TASKS,{method:'POST',body:{
              action:'create', plan_id:planId, title:snapshot.title, description:snapshot.description||'',
              source:snapshot.source||'', task_type:snapshot.task_type,
              day_index:snapshot.day_index, unit_index:snapshot.unit_index,
              target_count:snapshot.target_count, target_unit:snapshot.target_unit||'تست',
              duration_min:snapshot.duration_min, subject_id:snapshot.subject_id||'',
              priority:snapshot.priority||'', _no_learn:1
            }});
            insertTaskIntoCell(r.task, findCell(r.task.day_index, r.task.unit_index));
            recalc(); toast('تسک بازگردانده شد','success',1400);
          } catch (e) { toast(e.error||'بازگردانی ناموفق بود','error'); }
        }
      } : null);
    }
    catch(e){ toast(e.error||'خطا','error'); }
  }

  /* ---------------- clear day ---------------- */
  document.querySelectorAll('[data-clear-day]').forEach(b=>{
    b.addEventListener('click', async (e)=>{
      e.stopPropagation();
      const day=b.dataset.clearDay;
      if(!await askConfirm('همه تسک‌های این روز پاک شود؟','پاک کن')) return;
      try{ await api(window.API_TASKS,{method:'POST',body:{action:'clear_day',plan_id:planId,day_index:day}});
        grid.querySelectorAll(`.cell[data-day="${day}"] .task-pill`).forEach(p=>p.remove());
        recalc(); toast('روز پاک شد','success',1200);
      }catch(e){ toast(e.error||'خطا','error'); }
    });
  });

  /* ---------------- clear whole-week unit ---------------- */
  document.querySelectorAll('[data-clear-unit]').forEach(b=>{
    b.addEventListener('click', async (e)=>{
      e.stopPropagation();
      const unit=b.dataset.clearUnit;
      if(!await askConfirm('این واحد در همه‌ی روزهای هفته حذف شود؟','پاک کن')) return;
      try{
        const d = await api(window.API_TASKS,{method:'POST',body:{action:'clear_unit',plan_id:planId,unit_index:unit}});
        grid.querySelectorAll(`.cell[data-unit="${unit}"] .task-pill`).forEach(p=>p.remove());
        recalc(); toast(faNumLocal(d.removed||0)+' تسک حذف شد','success',1400);
      }catch(e){ toast(e.error||'خطا','error'); }
    });
  });

  /* ---------------- publish ---------------- */
  const pubBtn = document.getElementById('publishBtn');
  pubBtn?.addEventListener('click', async ()=>{
    const cur = pubBtn.dataset.status;
    const next = cur==='published' ? 'draft' : 'published';
    try {
      const d = await api(window.API_TASKS,{method:'POST',body:{action:'publish',plan_id:planId,status:next}});
      pubBtn.dataset.status = d.status;
      const wkSpan = document.querySelector('.pb-week-lbl span');
      if (wkSpan) wkSpan.textContent = (d.status === 'published' ? 'منتشر شده' : 'پیش‌نویس')
        + ' · ' + faNumLocal(grid.querySelectorAll('.task-pill').length) + ' تسک';
      if(d.status==='published'){
        pubBtn.innerHTML=(window.ICN_EDIT||'')+' بازگشت به پیش‌نویس';
        pubBtn.classList.remove('btn-gold'); pubBtn.classList.add('btn-ghost');
        toast('برنامه منتشر شد و به دانش‌آموز اطلاع داده شد','success');
      } else {
        pubBtn.innerHTML=(window.ICN_ROCKET||'')+' انتشار';
        pubBtn.classList.add('btn-gold'); pubBtn.classList.remove('btn-ghost');
        toast('برنامه به پیش‌نویس بازگشت','info');
      }
    } catch(e){ toast(e.error||'خطا','error'); }
  });

  document.getElementById('clearPlanBtn')?.addEventListener('click', async function(){
    if(!await askConfirm('همه تسک‌های این برنامه حذف شوند؟ این عملیات قابل بازگشت نیست.','حذف همه')) return;
    try{
      const d = await api(window.API_TASKS,{method:'POST',body:{action:'clear_plan',plan_id:planId}});
      grid.querySelectorAll('.task-pill').forEach(p=>p.remove());
      recalc();
      toast(faNumLocal(d.removed||0)+' تسک حذف شد','success',1600);
    }catch(e){ toast(e.error||'خطا در حذف برنامه','error'); }
  });

  document.getElementById('applyHistoryPlanBtn')?.addEventListener('click', async function(){
    const sel = document.getElementById('historyPlanSelect');
    const sourceId = sel?.value || '';
    if(!sourceId){ toast('یک برنامه قبلی را انتخاب کنید','error'); return; }
    const label = sel.options[sel.selectedIndex]?.textContent || 'برنامه قبلی';
    if(!await askConfirm('برنامه فعلی با «'+label+'» جایگزین شود؟')) return;
    try{
      const d = await api(window.API_TASKS,{method:'POST',body:{action:'copy_from_plan',plan_id:planId,source_plan_id:sourceId}});
      await refreshGrid();
      toast(faNumLocal(d.copied||0)+' تسک از «'+label+'» جایگذاری شد','success',1800);
    }catch(e){ toast(e.error||'خطا در جایگذاری برنامه قبلی','error'); }
  });

  document.getElementById('copyWeekBtn')?.addEventListener('click', async function(){
    // چند تسک همین حالا روی تقویم هست؟ عدد را بگو تا پاک‌شدن ناخواسته رخ ندهد.
    const existing = grid.querySelectorAll('.task-pill').length;
    const msg = existing
      ? `${faNumLocal(existing)} تسک الان روی این هفته است و با کپی هفته قبل جایگزین می‌شود. ادامه می‌دهید؟`
      : 'تسک‌های این هفته با کپی هفته قبل جایگزین شوند؟';
    if(!await askConfirm(msg,'کپی هفته قبل')) return;
    try{
      const d = await api(window.API_TASKS,{method:'POST',body:{action:'copy_week',plan_id:planId}});
      await refreshGrid();
      toast(faNumLocal(d.copied)+' تسک از هفته قبل کپی شد','success');
    }catch(e){ toast(e.error||'خطا','error'); }
  });

  document.getElementById('seedSpecialBtn')?.addEventListener('click', async function(){
    try{
      const d = await api(window.API_TASKS,{method:'POST',body:{action:'seed_special',plan_id:planId}});
      if (d.added > 0) {
        await refreshGrid();
        toast(faNumLocal(d.added)+' تسک واحد ویژه اضافه شد','success');
      } else toast('واحد ویژه از قبل کامل است','info');
    }catch(e){ toast(e.error||'خطا','error'); }
  });

  document.getElementById('copyToStudentBtn')?.addEventListener('click', async function(){
    const sel = document.getElementById('copyTargetStudent');
    const sid = sel?.value || '';
    if (!sid) { toast('دانش‌آموز مقصد را انتخاب کنید','error'); return; }
    const name = sel.options[sel.selectedIndex]?.textContent || 'دانش‌آموز مقصد';
    if (!await askConfirm('کل برنامه این هفته برای «'+name+'» کپی شود؟ برنامه مقصد جایگزین و به پیش‌نویس تبدیل می‌شود.','کپی کن')) return;
    try{
      const d = await api(window.API_TASKS,{method:'POST',body:{action:'copy_to_student',plan_id:planId,student_id:sid}});
      toast(faNumLocal(d.copied)+' تسک برای '+name+' کپی شد','success',2600);
    }catch(e){ toast(e.error||'خطا در کپی برنامه','error'); }
  });

  /* ---------------- command bar: tools tray ---------------- */
  const toolsBtn = document.getElementById('pbToolsBtn');
  const tools = document.getElementById('pbTools');
  const TOOLS_KEY = 'madar_builder_tools_open';
  const setTools = (open) => {
    if (!tools) return;
    tools.hidden = !open;
    toolsBtn?.setAttribute('aria-expanded', String(open));
    try { localStorage.setItem(TOOLS_KEY, open ? '1' : '0'); } catch (_) {}
  };
  // restore the last state; first visit starts closed to keep the grid high
  try { if (localStorage.getItem(TOOLS_KEY) === '1') setTools(true); } catch (_) {}
  toolsBtn?.addEventListener('click', () => {
    if (!tools) return;
    const open = tools.hidden;
    setTools(open);
    if (open) tools.querySelector('.btn')?.focus();
  });
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && tools && !tools.hidden) {
      tools.hidden = true; toolsBtn?.setAttribute('aria-expanded', 'false'); toolsBtn?.focus();
    }
  });

  /* ---------------- keyboard-first grid navigation ---------------- */
  // Arrow keys move between cells, Enter opens the editor, "n" adds a task.
  (function gridKeyboard() {
    const cells = [...grid.querySelectorAll('.cell')];
    let focusIdx = -1;
    function markCell(cell) {
      grid.querySelectorAll('.cell.kb-focus').forEach(c => c.classList.remove('kb-focus'));
      cell.classList.add('kb-focus');
    }
    cells.forEach(c => { c.tabIndex = -1; });
    grid.addEventListener('keydown', (e) => {
      const cell = e.target.closest('.cell');
      if (!cell) return;
      const day = +cell.dataset.day, unit = +cell.dataset.unit;
      let nd = day, nu = unit;
      if (e.key === 'ArrowDown') nd = Math.min(6, day + 1);
      else if (e.key === 'ArrowUp') nd = Math.max(0, day - 1);
      else if (e.key === 'ArrowLeft') nu = Math.min(8, unit + 1);
      else if (e.key === 'ArrowRight') nu = Math.max(0, unit - 1);
      else if (e.key === 'Enter') { e.preventDefault(); openNew(day, unit); return; }
      else return;
      e.preventDefault();
      const next = findCell(nd, nu);
      if (next) { next.focus(); markCell(next); focusIdx = cells.indexOf(next); }
    });
    cells.forEach(c => c.addEventListener('focus', () => markCell(c)));
  })();

  /* ---------------- quick multi-task entry ----------------
     One line per task, e.g. «زیست ۴۰ تست ۹۰ @شنبه»:
       subject name · target count · target unit · duration · @day · #unit
     Anything that is not recognised stays part of the title, so a plain
     sentence like «مرور فصل ۳ ادبیات» still works. */
  const FA_DIGITS = '۰۱۲۳۴۵۶۷۸۹';
  function toLatinDigits(str) {
    return String(str).replace(/[۰-۹]/g, d => FA_DIGITS.indexOf(d)).replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d));
  }
  function fromLatin(str) { return String(str).replace(/\d/g, d => FA_DIGITS[+d]); }

  const QUICK_DAY_WORDS = {
    'شنبه':0,'یکشنبه':1,'یک‌شنبه':1,'يكشنبه':1,'دوشنبه':2,'دو‌شنبه':2,'سه‌شنبه':3,'سه شنبه':3,
    'چهارشنبه':4,'چهار‌شنبه':4,'پنجشنبه':5,'پنج‌شنبه':5,'جمعه':6
  };
  const QUICK_UNIT_WORDS = {
    'یک':1,'اول':1,'دو':2,'دوم':2,'سه':3,'سوم':3,'چهار':4,'چهارم':4,
    'پنج':5,'پنجم':5,'شش':6,'ششم':6,'هفت':7,'هفتم':7,'ویژه':8
  };
  const QUICK_TYPE_WORDS = [
    [/\bتست\b|تست[‌ ]?زنی/, 'test'],
    [/درسنامه|مطالعه|خواندن/, 'study'],
    [/مرور/, 'review'],
    [/آزمون(?!ک)/, 'exam'],
    [/آزمونک/, 'exam_quiz'],
    [/تحلیل/, 'exam_review'],
    [/روزخوانی|روزانه/, 'reading'],
    [/جمع‌?بندی|جمع بندی/, 'summary'],
    [/تدریس|کلاس/, 'class'],
  ];

  // نام کوتاه رایج → نام واقعی درس
  const SUBJECT_ALIASES = {
    'زیست': 'زیست', 'شیمی': 'شیمی', 'فیزیک': 'فیزیک', 'ریاضی': 'ریاضی',
    'ادبیات': 'ادبیات', 'دینی': 'دین', 'دین': 'دین', 'عربی': 'عربی',
    'زبان': 'زبان', 'هویت': 'هویت', 'سلامت': 'سلامت', 'زمین': 'زمین',
  };

  function matchSubject(text) {
    // longest real name first, then common short aliases
    const byReal = SUBJECTS
      .filter(sj => sj.name && text.includes(sj.name))
      .sort((a, b) => b.name.length - a.name.length)[0];
    if (byReal) return byReal;
    for (const [alias, startsWith] of Object.entries(SUBJECT_ALIASES)) {
      if (!text.includes(alias)) continue;
      const hit = SUBJECTS.find(sj => String(sj.name).startsWith(startsWith));
      if (hit) return hit;
    }
    return null;
  }

  function parseQuickLine(raw) {
    const line = String(raw).trim();
    if (!line) return null;
    let rest = toLatinDigits(line);
    const item = { title: '', subject_id: '', target_count: '', target_unit: 'تست', duration_min: '', task_type: '', day_index: null, unit_index: null };

    // @day
    rest = rest.replace(/@\s*([^\s@#]+)/g, (m, w) => {
      const d = QUICK_DAY_WORDS[w.replace(/\s/g, '')];
      if (d !== undefined) { item.day_index = d; return ' '; }
      return m;
    });
    // #unit
    rest = rest.replace(/#\s*([^\s@#]+)/g, (m, w) => {
      const u = QUICK_UNIT_WORDS[w];
      if (u !== undefined) { item.unit_index = u; return ' '; }
      return m;
    });

    // task type keywords (آزمونک before آزمون)
    for (const [re, type] of QUICK_TYPE_WORDS) {
      if (re.test(rest)) { item.task_type = type; break; }
    }

    // subject (real name or alias)
    const matchedSubject = matchSubject(rest);
    if (matchedSubject) {
      item.subject_id = matchedSubject.id;
      rest = rest.replace(matchedSubject.name, ' ');
      for (const alias of Object.keys(SUBJECT_ALIASES)) {
        if (rest.includes(alias) && String(matchedSubject.name).startsWith(SUBJECT_ALIASES[alias])) {
          rest = rest.replace(alias, ' '); break;
        }
      }
    }

    // «۵۰ دقیقه» / «۲ ساعت» → duration, not a target count
    rest = rest.replace(/(\d{1,3})\s*(دقیقه|ساعت)/, (m, n, unit) => {
      item.duration_min = String(+n * (unit === 'ساعت' ? 60 : 1));
      return ' ';
    });

    const numbers = [...rest.matchAll(/(\d{1,3})/g)].map(m => ({ v: +m[1], idx: m.index, raw: m[0] }));
    if (numbers.length) {
      const first = numbers[0];
      // a bare number directly before «فصل/درس» is chapter info, keep it in the title
      const before = rest.slice(Math.max(0, first.idx - 5), first.idx);
      const after = rest.slice(first.idx + first.raw.length);
      const isChapterNum = /(فصل|درس|صفحه|مبحث)\s*$/.test(before);
      if (!isChapterNum && item.duration_min === '') {
        item.target_count = String(first.v);
        const unitMatch = after.trimStart().match(/^(تست|سوال|صفحه|درسنامه|فصل|مبحث)/);
        if (unitMatch) item.target_unit = unitMatch[1];
        rest = rest.replace(first.raw, ' ');
        const second = [...rest.matchAll(/(\d{1,3})/g)][0];
        if (second && !/(فصل|درس|صفحه|مبحث)\s*$/.test(rest.slice(0, second.index))) {
          item.duration_min = String(+second[1]);
          rest = rest.slice(0, second.index) + ' ' + rest.slice(second.index + second[0].length);
        }
      }
    }

    item.title = rest.replace(/\s+/g, ' ').trim();
    if (!item.title && matchedSubject) item.title = matchedSubject.name;
    if (!item.title) return null;
    // a task with a subject but a generic title reads better with the subject name
    if (matchedSubject && item.title.length <= 3) item.title = matchedSubject.name + ' ' + item.title;
    return item;
  }

  function quickPreviewLines() {
    const box = document.getElementById('bulkInput');
    if (!box) return [];
    return box.value.split('\n').map(parseQuickLine).filter(Boolean);
  }

  function updateQuickPreview() {
    const el = document.getElementById('bulkPreview');
    if (!el) return;
    const n = quickPreviewLines().length;
    el.textContent = n ? fromLatin(String(n)) + ' تسک آماده' : 'هیچ خط معتبری نیست';
    el.classList.toggle('is-empty', !n);
  }

  document.getElementById('bulkInput')?.addEventListener('input', updateQuickPreview);

  document.getElementById('bulkApplyBtn')?.addEventListener('click', async function () {
    const items = quickPreviewLines();
    if (!items.length) { toast('حداقل یک خط معتبر بنویسید', 'error'); return; }
    // default target cell: the last focused cell, otherwise Saturday/first unit
    const focusedCell = document.querySelector('.cell.kb-focus') || grid.querySelector('.cell');
    const defDay = focusedCell ? +focusedCell.dataset.day : 0;
    const defUnit = focusedCell ? +focusedCell.dataset.unit : 1;
    const payload = items.map(it => ({
      title: it.title,
      subject_id: it.subject_id,
      task_type: it.task_type || 'study_test',
      target_count: it.target_count,
      target_unit: it.target_unit,
      duration_min: it.duration_min,
      day_index: it.day_index === null ? defDay : it.day_index,
      unit_index: it.unit_index === null ? defUnit : it.unit_index,
    }));
    this.disabled = true;
    const label = this.innerHTML;
    this.innerHTML = 'در حال ثبت…';
    try {
      const d = await api(window.API_TASKS, { method: 'POST', body: { action: 'bulk_create', plan_id: planId, items: payload } });
      await refreshGrid();
      document.getElementById('bulkInput').value = '';
      updateQuickPreview();
      toast(fromLatin(String(d.created)) + ' تسک ثبت شد' + (d.skipped?.length ? ' · ' + fromLatin(String(d.skipped.length)) + ' رد شد' : ''), 'success', 2600);
    } catch (e) {
      toast(e.error || 'خطا در درج سریع', 'error');
    } finally {
      this.disabled = false;
      this.innerHTML = label;
    }
  });

  /* ---------------- no-reload grid refresh ---------------- */
  async function refreshGrid() {
    // بازخورد بصری ظریف: جدول محو می‌شود تا کاربر بداند تازه‌سازی در جریان است
    grid.classList.add('is-refreshing');
    let d = null;
    try { d = await api(window.BUILDER_REFRESH, { method: 'GET' }); }
    finally { grid.classList.remove('is-refreshing'); }
    if (!d || !d.ok) return false;
    for (const c of d.cells) {
      const cell = findCell(c.d, c.u);
      if (!cell) continue;
      const box = cell.querySelector('.cell-tasks') || cell;
      box.innerHTML = c.html;
      cell.classList.toggle('is-empty', !c.html.trim());
    }
    recalc();
    return true;
  }

  /* ---------------- global keyboard shortcuts ---------------- */
  document.addEventListener('keydown', (e) => {
    // typer-safety: never steal keys from form fields
    const tag = (e.target.tagName || '').toLowerCase();
    const typing = tag === 'input' || tag === 'textarea' || tag === 'select' || e.target.isContentEditable;
    if (typing) return;
    if (document.querySelector('.modal-backdrop.open')) return;

    // Esc cancels copy/paste mode
    if (e.key === 'Escape') {
      if (copiedTask) { e.preventDefault(); clearCopyMode(); toast('کپی لغو شد', 'info', 1200); return; }
      hideCtx();
      return;
    }

    const focused = document.querySelector('.cell.kb-focus');
    if (!focused) return;
    const pillsInCell = [...focused.querySelectorAll('.task-pill')];
    const active = document.activeElement?.closest?.('.task-pill');

    // N = new task in the focused cell
    if ((e.key === 'n' || e.key === 'N') && !e.ctrlKey && !e.metaKey) {
      e.preventDefault(); openNew(+focused.dataset.day, +focused.dataset.unit); return;
    }
    // Enter on a cell with a single pill = edit it
    if (e.key === 'Enter' && !active && pillsInCell.length === 1) {
      e.preventDefault(); openEdit(pillsInCell[0]); return;
    }
    if (!active) return;
    // C = copy, Delete/Backspace = delete (with undo), E = edit
    if ((e.key === 'c' || e.key === 'C') && !e.ctrlKey && !e.metaKey) {
      e.preventDefault(); setCopyMode(active); return;
    }
    if (e.key === 'Delete' || e.key === 'Backspace') {
      e.preventDefault(); deleteTask(active); return;
    }
    if ((e.key === 'e' || e.key === 'E') && !e.ctrlKey && !e.metaKey) {
      e.preventDefault(); openEdit(active); return;
    }
  });

  // make pills focusable so keyboard selection is possible
  const focusableObserver = new MutationObserver(() => {
    grid.querySelectorAll('.task-pill').forEach(p => { if (p.tabIndex !== 0) p.tabIndex = 0; });
  });
  focusableObserver.observe(grid, { childList: true, subtree: true });
  grid.querySelectorAll('.task-pill').forEach(p => { p.tabIndex = 0; });

  // keyboard focus target starts on the first cell so arrow keys work right away
  grid.querySelector('.cell')?.setAttribute('tabindex', '0');

  function recalc(){
    const all = grid.querySelectorAll('.task-pill');
    const normalFilled = grid.querySelectorAll('.cell:not(.special) .task-pill').length;
    const specialCount = grid.querySelectorAll('.cell.special .task-pill').length;
    const normalCapacity = 7 * 7;
    const pct = Math.round(Math.min(100, normalFilled / normalCapacity * 100));
    document.getElementById('sumTotal').textContent = faNumLocal(all.length);
    document.getElementById('sumDone').textContent = faNumLocal(normalFilled);
    document.getElementById('sumPct').textContent = faNumLocal(specialCount);
    document.getElementById('sumBar').style.width = pct+'%';
  }

  prefetchSuggestions();

  // exposed for the advisor tour + automated smoke tests
  window.MadarBuilder = { openNew, openEdit, paint: (t) => t, reload: () => location.reload() };
})();
