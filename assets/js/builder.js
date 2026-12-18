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
  const taskModal = document.getElementById('taskModal');
  const status = document.getElementById('saveStatus');
  const copyHint = document.getElementById('copyHint');
  const copyHintText = document.getElementById('copyHintText');
  const titleInput = document.getElementById('f_title');
  const subjectInput = document.getElementById('f_subject');
  const targetInput = document.getElementById('f_target');
  const unitInput = document.getElementById('f_unit');
  const durInput = document.getElementById('f_dur');
  const prioInput = document.getElementById('f_prio');
  const descInput = document.getElementById('f_desc');
  const srcInput = document.getElementById('f_source');
  const subjChips = document.getElementById('subjChips');
  const chapQuick = document.getElementById('chapQuick');

  const CLIP_KEY = 'madar_planner_task_clipboard_v1';
  let copiedTask = null;     // clipboard داخلی برنامه برای Ctrl/Cmd+C و Ctrl/Cmd+V
  let stickyPaste = false;   // true => keep pasting until stopped
  let activeCell = null;
  let draggedId = null;
  let titleTouched = false;
  let targetTouched = false;
  const undoHistory = [];
  let moveUndoBusy = false;
  const undoMoveBtn = document.getElementById('undoMoveBtn');
  const saveNextBtn = document.getElementById('saveNextBtn');
  let saveAndNext = false;
  let modalOpenToken = 0;
  let suggestionTouched = false;
  let selectedChapterSubjectId = '';
  let selectedChapterTitle = '';
  let chapterFetchToken = 0;

  const closeIco = '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M18 6L6 18M6 6l12 12"/></svg>';
  const copyIco = '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>';
  const srcIco = '<svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="vertical-align:-1px"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>';

  const faNumLocal = (n)=>(window.enNum ? window.enNum(n) : String(n).replace(/[۰-۹٠-٩]/g,d=>String.fromCharCode(d.charCodeAt(0)-(d>='۰'?0x6f0:0x660)+48)));
  const esc = (s)=>String(s||'').replace(/[&<>"]/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
  const dataAttr = (obj)=>esc(JSON.stringify(obj)).replace(/'/g,'&#39;');
  const intOrEmpty = (v)=> (v===null||v===undefined||v==='') ? '' : parseInt(v,10);

  const updateDurationHot = () => durInput?.classList.toggle('duration-hot', ['45','60','90'].includes(String(durInput.value)));
  durInput?.addEventListener('change', updateDurationHot);

  /* --- type defaults; duration & test-count pull from advisor settings --- */
  const DUR = CFG.defaultDuration || 90;
  const TESTS = CFG.defaultTestCount || 40;
  const PRIO = CFG.defaultPriority || 'normal';
  const TYPE_DEFAULTS = {
    study_test:  { target:TESTS,  unit:'تست',     dur:DUR, title:'درسنامه + تست', priority:'', desc:'درسنامه + تست' },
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
    if (t.target_count!==null && t.target_count!=='') meta.push(faNumLocal(t.target_count)+' '+(t.target_unit||''));
    if (t.duration_min) meta.push(faNumLocal(t.duration_min)+' دقیقه');
    const typeLabel = (window.TASK_TYPES?.[t.task_type]?.label) || t.type_label || t.task_type;
    const src = t.source || '';
    const data = {
      id:t.id, title:t.title, description:t.description||'', source:src, task_type:t.task_type,
      day_index:t.day_index, unit_index:t.unit_index, sort_order:t.sort_order??0,
      target_count:t.target_count??'', target_unit:t.target_unit||'تست',
      duration_min:t.duration_min??'', priority:t.priority||'normal', subject_id:t.subject_id??'',
      is_done:t.is_done?1:0, done_count:t.done_count??0, completion_status:t.completion_status||'pending',
      course_percent:t.course_percent??null, student_feeling:t.student_feeling??null,
      student_note:t.student_note??null, completed_at:t.completed_at??null,
      status_updated_at:t.status_updated_at??null, advisor_feedback:t.advisor_feedback??null,
      feedback_at:t.feedback_at??null
    };
    return `<div class="task-pill type-${esc(t.task_type)}" draggable="true" tabindex="0" role="group" aria-label="تسک: ${esc(t.title)} · ${esc(typeLabel)}" data-id="${t.id}" title="${esc(t.title)}" data-json='${dataAttr(data)}'>
      <div class="tp-actions">
        <button class="tp-copy" data-copy title="کپی این تسک">${copyIco}</button>
        <button class="tp-del" data-del title="حذف">${closeIco}</button>
      </div>
      <span class="tp-title">${esc(t.title)}</span>
      ${meta.length?`<span class="tp-meta">${meta.join(' · ')}</span>`:''}
      ${src?`<span class="tp-src">${srcIco} ${esc(src)}</span>`:''}
      <span class="tp-type">${esc(typeLabel)}</span>
    </div>`;
  }

  function cellTasks(cell) { return cell.querySelector('.cell-tasks'); }
  function findCell(day, unit) { return grid.querySelector(`.cell[data-day="${day}"][data-unit="${unit}"]`); }
  function taskSnapshot(pill) {
    if (!pill) return null;
    try { return { ...JSON.parse(pill.dataset.json), plan_id:Number(planId) }; }
    catch (_) { return null; }
  }
  function updateCellAccessibility(cell) {
    if (!cell) return;
    const dayCell = grid.querySelector(`.day-cell[data-day="${cell.dataset.day}"]`);
    const dayName = dayCell?.childNodes?.[0]?.textContent?.trim() || 'روز';
    const unitHead = grid.querySelectorAll('thead th')[Number(cell.dataset.unit)];
    const unitName = unitHead?.querySelector('.unit-name')?.textContent?.trim() || 'واحد';
    const count = cell.querySelectorAll('.task-pill').length;
    cell.setAttribute('aria-label', `${dayName}، ${unitName}، ${count ? faNumLocal(count) + ' تسک' : 'خالی'}`);
    cell.setAttribute('aria-keyshortcuts', 'ArrowUp ArrowDown ArrowLeft ArrowRight Enter Delete Control+C Control+V Meta+C Meta+V');
  }
  function setActiveCell(cell, focus = false) {
    if (!cell || !cell.isConnected) return;
    activeCell = cell;
    grid.querySelectorAll('.cell').forEach(c=>{
      const active = c === cell;
      c.tabIndex = active ? 0 : -1;
      c.classList.toggle('pb-cell-active', active);
      c.classList.toggle('pb-paste-target', active && Boolean(copiedTask));
      updateCellAccessibility(c);
    });
    if (focus) {
      try { cell.focus({preventScroll:true}); } catch (_) { cell.focus(); }
    }
  }
  const firstFocusableCell = [...grid.querySelectorAll('.cell')].find(c=>c.getClientRects().length) || grid.querySelector('.cell');
  if (firstFocusableCell) setActiveCell(firstFocusableCell);

  function pushUndo(action) {
    undoHistory.push(action);
    if (undoHistory.length > 50) undoHistory.shift();
    updateUndoButton();
  }
  function insertTaskIntoCell(t, cell){
    if (!cell) return;
    if (String(t.unit_index ?? cell.dataset.unit) !== '8') cellTasks(cell).innerHTML = '';
    else {
      const pills = [...cellTasks(cell).querySelectorAll('.task-pill')];
      if (pills.length >= 3) pills.slice(2).forEach(p=>p.remove());
    }
    cellTasks(cell).insertAdjacentHTML('beforeend', pillHTML(t));
  }

  /* ---------------- copy / paste ---------------- */
  function clearCopyMode() {
    copiedTask = null; stickyPaste = false;
    try { localStorage.removeItem(CLIP_KEY); } catch(_) {}
    document.body.classList.remove('copy-mode');
    if (copyHint) copyHint.style.display = 'none';
    document.querySelectorAll('.task-pill.copy-source').forEach(p=>p.classList.remove('copy-source'));
    grid.querySelectorAll('.cell.pb-paste-target').forEach(c=>c.classList.remove('pb-paste-target'));
  }
  function setCopyMode(pill) {
    copiedTask = JSON.parse(pill.dataset.json);
    try { localStorage.setItem(CLIP_KEY, JSON.stringify(copiedTask)); } catch(_) {}
    stickyPaste = (CFG.pasteMode === 'sticky');
    document.body.classList.add('copy-mode');
    if (copyHint) copyHint.style.display = 'inline-flex';
    document.querySelectorAll('.task-pill.copy-source').forEach(p=>p.classList.remove('copy-source'));
    pill.classList.add('copy-source');
    const sourceCell = pill.closest('.cell');
    const suggested = sourceCell ? findNextEmptyCell(sourceCell.dataset.day, sourceCell.dataset.unit) : null;
    if (suggested) setActiveCell(suggested, true);
    else if (sourceCell) setActiveCell(sourceCell, true);
    if (copyHintText) copyHintText.textContent = stickyPaste
      ? 'کپی آماده است؛ خانه را انتخاب کن و Ctrl/Cmd+V بزن · Esc پایان'
      : 'خانهٔ مقصد روشن است؛ Ctrl/Cmd+V یا کلیک · Esc لغو';
    toast(stickyPaste ? 'کپی شد؛ خانهٔ پیشنهادی روشن است، برای چند مقصد Ctrl/Cmd+V بزن' : 'کپی شد؛ خانهٔ مقصد روشن است، Ctrl/Cmd+V بزن', 'info', 2400);
  }

  // نگه‌داری کلیپ‌بورد تسک بین هفته‌ها؛ می‌توان یک تسک را در هفته بعد پیست کرد.
  try {
    const saved = localStorage.getItem(CLIP_KEY);
    if (saved) {
      copiedTask = JSON.parse(saved);
      stickyPaste = (CFG.pasteMode === 'sticky');
      document.body.classList.add('copy-mode');
      if (copyHint) copyHint.style.display = 'inline-flex';
      if (copyHintText) copyHintText.textContent = 'کپی قبلی آماده است؛ خانهٔ مقصد را انتخاب کن و Ctrl/Cmd+V بزن · Esc لغو';
      const suggested = findNextEmptyCell(copiedTask.day_index, copiedTask.unit_index);
      if (suggested) setActiveCell(suggested);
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
      const active = (c.dataset.subject||'') === String(id||'');
      c.classList.toggle('active', active);
      c.setAttribute('aria-pressed', String(active));
    });
    // فصل سریع فقط وقتی درس انتخاب شده معنی دارد
    if (chapQuick) chapQuick.hidden = !id;
    // chapter picker button visibility
    const cpWrap = document.getElementById('chapPickerWrap');
    if (cpWrap) cpWrap.hidden = !id;
    const chapterField = document.getElementById('chapterStepField');
    if (chapterField) chapterField.hidden = !id;
  }

  /* ---------------- modal helpers ---------------- */
  const typeMoreBox = document.getElementById('typeMore');
  const typeMoreToggle = document.getElementById('typeMoreToggle');
  const tmMoreBox = document.getElementById('tmMore');
  const tmMoreToggle = document.getElementById('tmMoreToggle');
  const primaryTypeKeys = new Set(['study_test','test','study','review','reading']);

  function setTypeMoreOpen(open) {
    if (!typeMoreBox || !typeMoreToggle) return;
    typeMoreBox.hidden = !open;
    typeMoreToggle.setAttribute('aria-expanded', String(open));
    typeMoreToggle.classList.toggle('open', open);
    const label = typeMoreToggle.querySelector('[data-type-more-label]');
    if (label) label.textContent = open ? 'پنهان‌کردن انواع دیگر' : `انواع دیگر (${faNumLocal(typeMoreBox.querySelectorAll('.type-opt').length)})`;
  }

  function setOptionalDetailsOpen(open) {
    if (!tmMoreBox || !tmMoreToggle) return;
    tmMoreBox.hidden = !open;
    tmMoreToggle.setAttribute('aria-expanded', String(open));
    tmMoreToggle.classList.toggle('open', open);
    const label = tmMoreToggle.querySelector('[data-more-label]');
    if (label) label.textContent = open ? 'بستن جزئیات اختیاری' : 'منبع و توضیحات اختیاری';
  }

  function setTaskGuidance(text) {
    const sub = document.getElementById('taskModalSub');
    if (sub && text) sub.textContent = text;
  }

  function setType(type, applyDefaults = true, force = false) {
    document.getElementById('taskType').value = type;
    document.querySelectorAll('.type-opt').forEach(o=>{
      const active = o.dataset.type === type;
      o.classList.toggle('active', active);
      o.setAttribute('aria-pressed', String(active));
    });
    if (!primaryTypeKeys.has(type)) setTypeMoreOpen(true);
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
    targetTouched = false;
    // برای تست: تعداد را بر اساس درس انتخاب‌شده دقیق کن
    let target = d.target;
    if (['test','study_test'].includes(type)) target = currentSubjectId() ? subjectTestDefault(currentSubjectId()) : (d.target || TESTS);
    targetInput.value = target ?? '';
    unitInput.value = d.unit || 'تست';
    ensureSelectValue(durInput, d.dur ?? '');
    if (prioInput) prioInput.value = d.priority ?? '';
    if (d.desc !== undefined) descInput.value = d.desc || '';
    if (srcInput && !document.getElementById('taskId').value) srcInput.value = '';
    if (!titleTouched || force) { titleInput.value = buildTitle(type, d.title); titleTouched = false; }
    updatePreview();
  }

  // وقتی درس عوض می‌شود: عنوان و تعداد تست بر اساس درس به‌روز شوند (بدون پاک‌کردن دستکاری کاربر)
  function onSubjectChange(){
    const type = document.getElementById('taskType').value;
    if (!titleTouched) titleInput.value = buildTitle(type);
    if (['test','study_test'].includes(type) && currentSubjectId() && !targetTouched) {
      targetInput.value = subjectTestDefault(currentSubjectId());
    }
    updatePreview();
  }

  function applyPreset(key) {
    const p = PRESETS[key]; if (!p) return;
    targetTouched = false;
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
    selectedChapterSubjectId = '';
    selectedChapterTitle = '';
    updatePreview();
    setTaskGuidance('الگوی «' + p.title + '» اعمال شد؛ اگر درس را انتخاب کنی، فصل‌های همان کتاب باز می‌شوند.');
  }

  /* ---------------- live preview ---------------- */
  function updatePreview(){
    const type = document.getElementById('taskType').value;

    // ── خلاصهٔ یک‌خطی جای کارت پیش‌نمایش را گرفت:
    // کاربر پیش از کلیک می‌بیند چه ساخته می‌شود، بدون کارت تکراری.
    const sumEl = document.getElementById('tmSummaryText');
    if (sumEl) {
      const parts = [];
      const title = titleInput.value.trim();
      const subject = currentSubjectName();
      const typeLabel = (window.TASK_TYPES?.[type]?.label) || type;
      if (title) parts.push(title);
      if (subject && !title.toLocaleLowerCase().includes(subject.toLocaleLowerCase())) parts.push(subject);
      if (!title.toLocaleLowerCase().includes(typeLabel.toLocaleLowerCase())) parts.push('نوع: ' + typeLabel);
      if (targetInput.value !== '') parts.push(faNumLocal(targetInput.value) + ' ' + (unitInput.value || ''));
      if (durInput.value) parts.push(faNumLocal(durInput.value) + ' دقیقه');
      if (srcInput && srcInput.value.trim()) parts.push('منبع: ' + srcInput.value.trim());
      sumEl.textContent = parts.join(' · ');
    }

    // ── شمارندهٔ تنظیماتی که کاربر دستی عوض کرده (تا بداند چیزی پنهان نمانده)
    const countEl = document.getElementById('tmMoreCount');
    if (countEl) {
      let n = 0;
      if (srcInput && srcInput.value.trim()) n++;
      if (descInput && descInput.value.trim()) n++;
      countEl.textContent = n ? (faNumLocal(n) + ' مورد آماده') : 'اختیاری';
    }

    // ── مقصد را نشان بده: کاربر باید بداند کدام خانه را پر می‌کند
    renderDest();

  }

  /* ---------------- مقصد (روز / واحد) ---------------- */
  const DAY_LABELS = window.DAY_NAMES || ['شنبه','یک‌شنبه','دوشنبه','سه‌شنبه','چهارشنبه','پنج‌شنبه','جمعه'];
  const UNIT_LABELS = window.UNIT_NAMES || ['واحد اول','واحد دوم','واحد سوم','واحد چهارم','واحد پنجم','واحد ششم','واحد هفتم','واحد ویژه'];

  function renderDest(){
    const txt = document.getElementById('tmDestText');
    if (!txt) return;
    const d = parseInt(document.getElementById('taskDay').value, 10);
    const u = parseInt(document.getElementById('taskUnit').value, 10);
    if (isNaN(d) || isNaN(u)) { txt.textContent = '—'; return; }
    txt.textContent = (DAY_LABELS[d] || 'روز') + ' · ' + (UNIT_LABELS[u - 1] || 'واحد');

    // چیپ‌های انتخابگر مقصد
    const daysBox = document.getElementById('tmDestDays');
    if (daysBox && !daysBox.dataset.built) {
      daysBox.dataset.built = '1';
      DAY_LABELS.forEach((name, i) => {
        const b = document.createElement('button');
        b.type = 'button'; b.className = 'tm-dest-chip'; b.dataset.day = i;
        b.textContent = name;
        b.addEventListener('click', () => {
          document.getElementById('taskDay').value = i;
          renderDest();
        });
        daysBox.appendChild(b);
      });
    }
    const unitsBox = document.getElementById('tmDestUnits');
    if (unitsBox && !unitsBox.dataset.built) {
      unitsBox.dataset.built = '1';
      UNIT_LABELS.forEach((name, i) => {
        const b = document.createElement('button');
        b.type = 'button'; b.className = 'tm-dest-chip'; b.dataset.unit = i + 1;
        b.textContent = name.replace('واحد ', '');
        b.addEventListener('click', () => {
          document.getElementById('taskUnit').value = i + 1;
          renderDest();
        });
        unitsBox.appendChild(b);
      });
    }
    daysBox?.querySelectorAll('.tm-dest-chip').forEach(c =>
      c.classList.toggle('active', parseInt(c.dataset.day, 10) === d));
    unitsBox?.querySelectorAll('.tm-dest-chip').forEach(c =>
      c.classList.toggle('active', parseInt(c.dataset.unit, 10) === u));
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
    setTaskGuidance('مقدار و زمان بر اساس برنامهٔ مشاور پیشنهاد شد؛ اگر لازم است تغییرشان بده.');
    return true;
  }

  async function fetchSuggestion(unit, subjectId) {
    if (!CFG.smartAutofill) return null;
    try {
      const d = await api(window.API_TASKS, { method:'POST', body:{ action:'suggest', unit_index:unit, subject_id:subjectId||'' } });
      return d.suggestion || null;
    } catch(_) { return null; }
  }

  form.addEventListener('input', () => {
    if (!document.getElementById('taskId').value) suggestionTouched = true;
  }, true);
  form.addEventListener('change', () => {
    if (!document.getElementById('taskId').value) suggestionTouched = true;
  }, true);
  form.addEventListener('click', (e) => {
    if (e.target.closest('.type-opt,.subj-chip,.tm-preset')) suggestionTouched = true;
  }, true);

  async function openNew(day, unit) {
    const requestToken = ++modalOpenToken;
    suggestionTouched = false;
    selectedChapterSubjectId = '';
    selectedChapterTitle = '';
    targetTouched = false;
    saveAndNext = false;
    if (saveNextBtn) { saveNextBtn.hidden = false; saveNextBtn.disabled = false; }
    const submitButton = form.querySelector('.tm-save');
    if (submitButton) submitButton.disabled = false;
    form.reset();
    titleTouched = false;
    setSubject('');
    document.getElementById('taskId').value = '';
    document.getElementById('taskDay').value = day;
    document.getElementById('taskUnit').value = unit;
    const defaultType = String(unit) === '8' ? 'reading' : 'test';
    setType(defaultType, true, true);
    document.getElementById('taskModalTitle').textContent = 'افزودن تسک';
    setTaskGuidance('نوع و درس را انتخاب کن؛ بعد از انتخاب درس، فصل مرتبط خودکار باز می‌شود. بقیهٔ مقدارها پیشنهاد می‌شوند.');
    document.getElementById('taskHeadIco') && (document.getElementById('taskHeadIco').innerHTML = document.querySelector('.type-opt.active .icon-tile')?.innerHTML || document.getElementById('taskHeadIco').innerHTML);
    document.getElementById('deleteTaskBtn').style.display = 'none';

    // ── بازنشانی وضعیت مودال در هر بار باز شدن ──
    const sInput = document.getElementById('subjSearch');
    if (sInput) { sInput.value = ''; }
    const sEmpty = document.getElementById('subjEmpty');
    if (sEmpty) sEmpty.hidden = true;
    filterSubjects('');

    // اطلاعات اختیاری را پیش‌فرض جمع می‌کنیم؛ خلاصهٔ خودکار همچنان قابل‌مشاهده است.
    setOptionalDetailsOpen(false);
    const destPicker = document.getElementById('tmDestPicker');
    if (destPicker) destPicker.hidden = true;
    const destChange = document.getElementById('tmDestChange');
    if (destChange) { destChange.disabled = false; destChange.title = 'تغییر خانهٔ مقصد'; }
    // پنج نوع رایج پیش‌رو هستند؛ بقیه فقط با درخواست کاربر باز می‌شوند.
    setTypeMoreOpen(!primaryTypeKeys.has(defaultType));
    setTaskGuidance('نوع و درس را انتخاب کن؛ بعد از انتخاب درس، فصل مرتبط خودکار باز می‌شود. بقیهٔ مقدارها پیشنهاد می‌شوند.');

    openModal('taskModal');
    renderDest();
    subjSearch?.focus();

    // پیشنهاد سرور فقط تا وقتی واردکردن کاربر شروع نشده اعمال می‌شود؛ پاسخ دیررس فرم فعال را دست‌کاری نمی‌کند.
    if (CFG.smartAutofill && String(unit) !== '8') {
      const s = await fetchSuggestion(unit, '');
      if (s && requestToken === modalOpenToken && document.getElementById('taskId').value === '' && !suggestionTouched) {
        applySuggestion(s);
      }
    }
  }

  function openEdit(pill) {
    const t = JSON.parse(pill.dataset.json);
    ++modalOpenToken;
    selectedChapterSubjectId = '';
    selectedChapterTitle = '';
    suggestionTouched = true;
    form.reset();
    titleTouched = true;
    targetTouched = true;
    document.getElementById('taskId').value = t.id;
    document.getElementById('taskDay').value = t.day_index ?? '';
    document.getElementById('taskUnit').value = t.unit_index ?? '';
    const destPicker = document.getElementById('tmDestPicker');
    if (destPicker) destPicker.hidden = true;
    const destChange = document.getElementById('tmDestChange');
    if (destChange) { destChange.disabled = true; destChange.title = 'برای جابه‌جایی، تسک را در جدول بکشید'; }
    titleInput.value = t.title || '';
    descInput.value = t.description || '';
    if (srcInput) srcInput.value = t.source || '';
    targetInput.value = t.target_count===''?'':t.target_count;
    unitInput.value = t.target_unit || 'تست';
    ensureSelectValue(durInput, t.duration_min===''?'':t.duration_min);
    if (prioInput) prioInput.value = t.priority || PRIO;
    setSubject(t.subject_id || '');
    if (subjSearch) { subjSearch.value = ''; filterSubjects(''); }
    setType(t.task_type, false);
    setTypeMoreOpen(!primaryTypeKeys.has(t.task_type));
    setOptionalDetailsOpen(Boolean(t.source || t.description));
    const activeOpt = document.querySelector('.type-opt.active');
    if (saveNextBtn) { saveNextBtn.hidden = true; saveNextBtn.disabled = false; }
    const submitButton = form.querySelector('.tm-save');
    if (submitButton) submitButton.disabled = false;
    document.getElementById('taskModalTitle').textContent = 'ویرایش تسک';
    setTaskGuidance('پیشنهادها و جزئیات این تسک را بررسی کن؛ فقط چیزهایی را که لازم است تغییر بده.');
    const editIcon = activeOpt?.querySelector('.icon-tile');
    if (editIcon) document.getElementById('taskHeadIco').innerHTML = editIcon.innerHTML;
    document.getElementById('deleteTaskBtn').style.display = '';
    document.getElementById('deleteTaskBtn').dataset.id = t.id;
    updatePreview();
    openModal('taskModal');
    titleInput.focus();
  }

  async function createInCell(data, cell, learn=false, options={}) {
    if (!cell) throw new Error('خانهٔ مقصد پیدا نشد');
    const isSpecial = Number(cell.dataset.unit) === 8;
    const occupants = cell.querySelectorAll('.task-pill');
    if (isSpecial && occupants.length >= 3) {
      toast('واحد ویژهٔ این روز پر است؛ یک خانهٔ دیگر انتخاب کن','error',2200);
      return null;
    }
    const displacedPill = !isSpecial ? cell.querySelector('.task-pill') : null;
    const displaced = displacedPill ? taskSnapshot(displacedPill) : null;
    if (displaced && options.confirmedReplace !== true) {
      const title = displacedPill.querySelector('.tp-title')?.textContent?.trim() || 'تسک موجود';
      if (!confirm(`«${title}» در مقصد هست. با تکرار جایگزین می‌شود و با Ctrl/Cmd+Z برمی‌گردد. ادامه؟`)) return null;
    }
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
    pushUndo({ type:'create', task:d.task, displaced });
    insertTaskIntoCell(d.task, cell);
    setStatus('saved','ذخیره شد');
    recalc();
    return d.task;
  }

  async function pasteInto(cell) {
    if (!copiedTask || !cell) return;
    const sameSourceCell = String(copiedTask.day_index) === String(cell.dataset.day)
      && String(copiedTask.unit_index) === String(cell.dataset.unit);
    if (sameSourceCell && String(cell.dataset.unit) !== '8') {
      toast('این همان خانهٔ مبدأ است؛ با کلیدهای جهت یک مقصد دیگر انتخاب کن.','info',2200);
      return;
    }
    if (String(cell.dataset.unit) !== '8') {
      const occupant = cell.querySelector('.task-pill');
      if (occupant) {
        const title = occupant.querySelector('.tp-title')?.textContent?.trim() || 'تسک موجود';
        if (!window.confirm(`«${title}» در مقصد هست. با چسباندن جایگزین می‌شود و با Ctrl/Cmd+Z برمی‌گردد. ادامه؟`)) return;
      }
    }
    try {
      const pasted = await createInCell(copiedTask, cell, false, {confirmedReplace:true});
      if (!pasted) return;
      setActiveCell(cell, true);
      toast('تسک چسبانده شد · Ctrl/Cmd+Z برای واگرد','success',1800);
      if (!stickyPaste) clearCopyMode();
    } catch(err){ toast(err.error||'خطا در چسباندن تسک','error'); }
  }

  function updateUndoButton() {
    if (!undoMoveBtn) return;
    const count = undoHistory.length;
    const last = undoHistory.at(-1);
    const labels = { create:'افزودن تسک', update:'ویرایش تسک', delete:'حذف تسک', move:'جابه‌جایی تسک', bulk_delete:'حذف چند تسک', bulk_create:'افزودن چند تسک', replace_plan:'جایگزینی هفته', done:'تغییر وضعیت نمایش' };
    undoMoveBtn.disabled = count === 0 || moveUndoBusy;
    undoMoveBtn.title = count
      ? `واگرد ${labels[last.type] || 'آخرین تغییر'} · ${faNumLocal(count)} عمل در سابقه · Ctrl/Cmd+Z`
      : 'هنوز تغییری برای واگرد وجود ندارد';
    undoMoveBtn.setAttribute('aria-label', count
      ? `واگرد ${labels[last.type] || 'آخرین تغییر'}؛ ${faNumLocal(count)} عمل در سابقه`
      : 'واگرد آخرین تغییر برنامه');
  }

  async function moveToCell(id, cell) {
    const pill = document.querySelector(`.task-pill[data-id="${id}"]`);
    const sourceCell = pill?.closest('.cell');
    if (!pill || !sourceCell || !cell) throw new Error('تسک یا خانهٔ مبدأ پیدا نشد');

    const fromDay = Number(sourceCell.dataset.day), fromUnit = Number(sourceCell.dataset.unit);
    const toDay = Number(cell.dataset.day), toUnit = Number(cell.dataset.unit);
    if (fromDay === toDay && fromUnit === toUnit) return JSON.parse(pill.dataset.json);

    let displaced = null;
    if (toUnit !== 8) {
      const existing = cell.querySelector('.task-pill:not([data-id="' + id + '"])');
      if (existing) displaced = taskSnapshot(existing);
    }

    setStatus('saving','در حال جابه‌جایی…');
    const d = await api(window.API_TASKS, { method:'POST', body:{ action:'move', id, day_index:toDay, unit_index:toUnit } });
    pill.remove();
    insertTaskIntoCell(d.task, cell);
    pushUndo({ type:'move', id:String(id), fromDay, fromUnit, toDay, toUnit, displaced });
    setStatus('saved','جابه‌جا شد');
    recalc();
    return d.task;
  }

  async function undoLastAction() {
    if (!undoHistory.length || !undoMoveBtn || moveUndoBusy) return;
    const action = undoHistory.at(-1);
    moveUndoBusy = true;
    updateUndoButton();
    undoMoveBtn.classList.add('is-loading');
    undoMoveBtn.setAttribute('aria-busy','true');
    try {
      if (action.type === 'move') {
        const movedPill = document.querySelector(`.task-pill[data-id="${action.id}"]`);
        const oldCell = findCell(action.fromDay, action.fromUnit);
        const currentCell = findCell(action.toDay, action.toUnit);
        if (!movedPill || !oldCell || !currentCell || movedPill.closest('.cell') !== currentCell) throw new Error('تسک از زمان جابه‌جایی تغییر کرده؛ برای جلوگیری از ازدست‌رفتن داده، واگرد متوقف شد.');
        const d = await api(window.API_TASKS, { method:'POST', body:{
          action:'undo_move', id:action.id, from_day:action.toDay, from_unit:action.toUnit,
          to_day:action.fromDay, to_unit:action.fromUnit, displaced:action.displaced
        }});
        movedPill.remove(); insertTaskIntoCell(d.task, oldCell);
        if (d.restored) insertTaskIntoCell(d.restored, currentCell);
      } else if (action.type === 'create') {
        const d = await api(window.API_TASKS, { method:'POST', body:{ action:'undo_create', id:action.task.id, expected_day:action.task.day_index, expected_unit:action.task.unit_index, displaced:action.displaced } });
        document.querySelector(`.task-pill[data-id="${action.task.id}"]`)?.remove();
        if (d.restored) insertTaskIntoCell(d.restored, findCell(d.restored.day_index,d.restored.unit_index));
      } else if (action.type === 'update') {
        const before = action.before;
        const fd = new FormData();
        Object.entries({ action:'update', id:before.id, title:before.title, description:before.description || '', source:before.source || '', task_type:before.task_type, target_count:before.target_count ?? '', target_unit:before.target_unit || 'تست', duration_min:before.duration_min ?? '', subject_id:before.subject_id ?? '', priority:before.priority || 'normal', _no_learn:1 }).forEach(([k,v])=>fd.append(k,v));
        const d = await api(window.API_TASKS,{method:'POST',body:fd});
        document.querySelector(`.task-pill[data-id="${before.id}"]`)?.remove();
        insertTaskIntoCell(d.task,findCell(d.task.day_index,d.task.unit_index));
      } else if (action.type === 'delete') {
        const d = await api(window.API_TASKS,{method:'POST',body:{action:'restore_task',plan_id:planId,task:action.task}});
        insertTaskIntoCell(d.task,findCell(d.task.day_index,d.task.unit_index));
      } else if (action.type === 'bulk_delete') {
        const d = await api(window.API_TASKS,{method:'POST',body:{action:'restore_tasks',plan_id:planId,tasks:action.tasks}});
        d.tasks.forEach(t=>insertTaskIntoCell(t,findCell(t.day_index,t.unit_index)));
      } else if (action.type === 'bulk_create') {
        await api(window.API_TASKS,{method:'POST',body:{action:'undo_creates',plan_id:planId,tasks:action.tasks}});
        action.tasks.forEach(t=>document.querySelector(`.task-pill[data-id="${t.id}"]`)?.remove());
      } else if (action.type === 'replace_plan') {
        const d = await api(window.API_TASKS,{method:'POST',body:{action:'undo_replace_plan',plan_id:planId,expected_ids:action.after.map(t=>t.id),tasks:action.before,prior_plan:action.priorPlan||null}});
        grid.querySelectorAll('.task-pill').forEach(p=>p.remove());
        d.tasks.forEach(t=>insertTaskIntoCell(t,findCell(t.day_index,t.unit_index)));
        if (d.prior_plan?.status && pubBtn) {
          pubBtn.dataset.status=d.prior_plan.status;
          pubBtn.innerHTML=d.prior_plan.status==='published'?'بازگشت به پیش‌نویس':'انتشار برنامه';
          const badge=document.getElementById('statusBadge');
          if(badge){badge.className=d.prior_plan.status==='published'?'badge badge-sage':'badge badge-gold';badge.textContent=d.prior_plan.status==='published'?'منتشر شده':'پیش‌نویس';}
        }
      } else if (action.type === 'done') {
        const pill = document.querySelector(`.task-pill[data-id="${action.task.id}"]`);
        if (!pill) throw new Error('تسک تغییر وضعیت‌یافته دیگر در برنامه نیست.');
        pill.dataset.json = JSON.stringify(action.task);
        pill.classList.toggle('done', Boolean(action.task.is_done));
      }
      undoHistory.pop();
      setStatus('saved','تغییر برنامه واگرد شد');
      recalc();
      toast('آخرین تغییر برنامه برگردانده شد','success',1400);
    } catch(err) {
      toast(err.error || err.message || 'واگرد انجام نشد','error',3000);
    } finally {
      moveUndoBusy = false;
      undoMoveBtn.classList.remove('is-loading');
      undoMoveBtn.removeAttribute('aria-busy');
      updateUndoButton();
    }
  }

  undoMoveBtn?.addEventListener('click', undoLastAction);
  taskModal?.addEventListener('keydown', (e) => {
    if (e.key !== 'Tab' || !taskModal.classList.contains('open')) return;
    const topModal = [...document.querySelectorAll('.modal-backdrop.open')].at(-1);
    if (topModal !== taskModal) return;
    const focusable = [...taskModal.querySelectorAll('button:not([disabled]),input:not([disabled]):not([type="hidden"]),select:not([disabled]),textarea:not([disabled]),[tabindex]:not([tabindex="-1"])')]
      .filter(el => !el.hidden && el.getClientRects().length);
    if (!focusable.length) return;
    const first = focusable[0], last = focusable.at(-1);
    if (e.shiftKey && (document.activeElement === first || !taskModal.contains(document.activeElement))) { e.preventDefault(); last.focus(); }
    else if (!e.shiftKey && (document.activeElement === last || !taskModal.contains(document.activeElement))) { e.preventDefault(); first.focus(); }
  });
  document.addEventListener('keydown', (e) => {
    const isUndoKey = e.code === 'KeyZ' || ['z','Z','ظ'].includes(e.key);
    if (!(e.ctrlKey || e.metaKey) || !isUndoKey || e.shiftKey || !undoHistory.length || e.repeat) return;
    const field = e.target?.closest?.('input,textarea,select,[contenteditable="true"]');
    if (field?.closest('.modal-backdrop.open')) return; // نگه‌داشتن Undo بومیِ تایپ داخل فیلدها
    e.preventDefault();
    undoLastAction();
  });
  updateUndoButton();

  /* ---------------- grid clicks ---------------- */
  grid.addEventListener('click', async (e) => {
    hideCtx();
    const copy = e.target.closest('[data-copy]');
    if (copy) { e.stopPropagation(); setCopyMode(copy.closest('.task-pill')); return; }
    const del = e.target.closest('[data-del]');
    if (del) { e.stopPropagation(); deleteTask(del.closest('.task-pill')); return; }
    const pill = e.target.closest('.task-pill');
    if (pill) {
      e.stopPropagation();
      const cell = pill.closest('.cell');
      setActiveCell(cell, true);
      if (copiedTask) { await pasteInto(cell); return; }
      openEdit(pill); return;
    }
    const cell = e.target.closest('.cell');
    if (!cell) return;
    setActiveCell(cell, true);
    if (copiedTask) { await pasteInto(cell); return; }
    openNew(cell.dataset.day, cell.dataset.unit);
  });

  grid.addEventListener('focusin', e=>{
    const cell = e.target.closest('.cell');
    if (cell && cell !== activeCell) setActiveCell(cell);
  });

  grid.addEventListener('keydown', e=>{
    const cell = e.target.closest('.cell') || activeCell;
    if (!cell) return;
    const pill = e.target.closest('.task-pill');
    const modified = e.ctrlKey || e.metaKey;
    const keyCode = e.code || '';

    if (modified && !e.altKey && (keyCode === 'KeyC' || e.key.toLowerCase() === 'c')) {
      const source = pill || (cell.querySelectorAll('.task-pill').length === 1 ? cell.querySelector('.task-pill') : null);
      if (source) {
        e.preventDefault();
        setCopyMode(source);
      } else if (cell.querySelectorAll('.task-pill').length > 1) {
        e.preventDefault();
        toast('این خانه چند تسک دارد؛ با Tab به تسک موردنظر برو و Ctrl/Cmd+C بزن.','info',2600);
      }
      return;
    }
    if (modified && !e.altKey && (keyCode === 'KeyV' || e.key.toLowerCase() === 'v')) {
      e.preventDefault();
      if (!copiedTask) { toast('اول یک تسک را انتخاب و Ctrl/Cmd+C بزن.','info',2200); return; }
      pasteInto(activeCell || cell);
      return;
    }

    if (e.altKey || modified || e.target.closest('button')) return;
    if (e.key === 'Delete' && (pill || cell.querySelectorAll('.task-pill').length === 1)) {
      e.preventDefault();
      deleteTask(pill || cell.querySelector('.task-pill'));
      return;
    }
    const day = Number(cell.dataset.day), unit = Number(cell.dataset.unit);
    let nextDay = day, nextUnit = unit;
    const rtl = getComputedStyle(grid).direction === 'rtl';
    if (e.key === 'ArrowUp') nextDay--;
    else if (e.key === 'ArrowDown') nextDay++;
    else if (e.key === 'ArrowLeft') nextUnit += rtl ? 1 : -1;
    else if (e.key === 'ArrowRight') nextUnit += rtl ? -1 : 1;
    else if (e.key === 'Home') nextUnit = 1;
    else if (e.key === 'End') nextUnit = 8;
    else if (e.key === 'Enter') {
      e.preventDefault();
      if (copiedTask) { pasteInto(cell); return; }
      if (pill) { openEdit(pill); return; }
      const existing = cell.querySelector('.task-pill');
      if (existing) openEdit(existing);
      else openNew(cell.dataset.day, cell.dataset.unit);
      return;
    } else return;

    const next = findCell(nextDay, nextUnit);
    if (!next || !next.getClientRects().length) return;
    e.preventDefault();
    setActiveCell(next, true);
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
  });

  ctxCell?.addEventListener('click', async (e) => {
    const btn = e.target.closest('.ctx-item'); if (!btn || !ctxCellEl) return;
    const act = btn.dataset.act; const cell = ctxCellEl; hideCtx();
    if (act === 'add') openNew(cell.dataset.day, cell.dataset.unit);
    else if (act === 'paste') pasteInto(cell);
    else if (act === 'clear_cell') {
      const pills = [...cell.querySelectorAll('.task-pill')];
      if (!pills.length) return;
      if (pills.length > 1 && !confirm(`همهٔ ${faNumLocal(pills.length)} تسک این خانه حذف شود؟ با Ctrl/Cmd+Z قابل بازگردانی است.`)) return;
      const removed = [];
      for (const p of pills) {
        try {
          const snapshot = taskSnapshot(p);
          await api(window.API_TASKS,{method:'POST',body:{action:'delete',id:p.dataset.id}});
          if (snapshot) removed.push(snapshot);
          p.remove();
        } catch(_) {}
      }
      if (removed.length) pushUndo({type:'bulk_delete',tasks:removed});
      recalc(); toast('خانه خالی شد · Ctrl/Cmd+Z برای بازگردانی','success',2200);
    }
  });

  document.addEventListener('click', (e)=>{ if(!e.target.closest('.ctx-menu')) hideCtx(); });
  document.addEventListener('scroll', hideCtx, true);
  window.addEventListener('resize', hideCtx);

  // advisor-side done toggle (visual + persisted as a simple flag)
  async function toggleDoneAdvisor(pill){
    const data = taskSnapshot(pill);
    if (data) pushUndo({ type:'done', task:data });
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

  document.addEventListener('keydown', (e)=>{ if(e.key==='Escape'){ clearCopyMode(); hideCtx(); } });
  // نوع تسک: هم شبکهٔ اصلی (۵ نوع) و هم «انواع بیشتر» (افشای تدریجی)
  function onTypePick(e){
    const o = e.target.closest('.type-opt'); if (!o) return;
    suggestionTouched = true;
    setType(o.dataset.type, true, true);
    setTaskGuidance('نوع «' + (window.TASK_TYPES?.[o.dataset.type]?.label || 'تسک') + '» انتخاب شد؛ حالا درس را بزن تا فصل‌هایش را پیدا کنم.');
    document.querySelectorAll('.type-opt').forEach(opt => opt.setAttribute('aria-pressed', String(opt === o)));
    const hi = document.getElementById('taskHeadIco');
    if (hi) hi.innerHTML = o.querySelector('.icon-tile')?.innerHTML || hi.innerHTML;
    setTimeout(()=>subjSearch?.focus(), 60);
  }
  document.getElementById('typeGrid')?.addEventListener('click', onTypePick);
  document.getElementById('typeMore')?.addEventListener('click', onTypePick);

  // باز/بستن «انواع بیشتر» — و اگر نوع فعال در بخش دوم بود، باز بماند
  if (typeMoreToggle && typeMoreBox) {
    typeMoreToggle.addEventListener('click', () => setTypeMoreOpen(typeMoreBox.hidden));
  }
  document.getElementById('quickPresets')?.addEventListener('click', e=>{
    const b=e.target.closest('[data-preset]'); if(b) applyPreset(b.dataset.preset);
  });
  titleInput.addEventListener('input', ()=>{ titleTouched = true; selectedChapterSubjectId = ''; selectedChapterTitle = ''; updatePreview(); });
  targetInput.addEventListener('input', () => { targetTouched = true; updatePreview(); });
  unitInput.addEventListener('change', updatePreview);
  durInput.addEventListener('change', updatePreview);
  srcInput?.addEventListener('input', updatePreview);

  // انتخاب درس، گام بعدی را روشن می‌کند و فهرست فصل همان کتاب را خودکار باز می‌کند.
  subjChips?.addEventListener('click', (e)=>{
    const chip = e.target.closest('.subj-chip'); if(!chip) return;
    const previousId = currentSubjectId();
    const sid = chip.dataset.subject || '';
    const changed = sid !== previousId;

    // اگر عنوان هنوز همان عنوان فصلِ انتخاب‌شدهٔ قبلی است، نام درس قبلی را حمل نکن.
    if (changed && selectedChapterSubjectId === previousId && selectedChapterTitle && titleInput.value.trim() === selectedChapterTitle) {
      titleInput.value = '';
      titleTouched = false;
    }
    if (changed) { selectedChapterSubjectId = ''; selectedChapterTitle = ''; }

    setSubject(sid);
    if (subjSearch) subjSearch.value = '';
    filterSubjects('');
    onSubjectChange();

    if (sid && changed) {
      setTaskGuidance(`درس «${currentSubjectName()}» انتخاب شد؛ حالا فصل مناسبش را انتخاب کن. اگر فصل لازم نیست، ادامه بده.`);
      const openNext = () => {
        if (currentSubjectId() === sid && taskModal?.classList.contains('open')) openChapterPicker(true);
      };
      if (window.requestAnimationFrame) requestAnimationFrame(openNext);
      else setTimeout(openNext, 0);
    } else if (!sid) {
      setTaskGuidance('بدون انتخاب درس هم می‌توانی ادامه بدهی؛ عنوان و پیشنهادها را هر وقت خواستی ویرایش کن.');
    }
  });
  /* ---------- جستجوی درس + «تنظیمات بیشتر» + انتخابگر مقصد ---------- */
  const subjSearch = document.getElementById('subjSearch');
  const subjEmpty = document.getElementById('subjEmpty');

  const normalizeSubjectSearch = value => String(value || '').toLowerCase()
    .replace(/[يى]/g,'ی').replace(/ك/g,'ک').replace(/[\u064B-\u065F\u0670\u200c\u200e\u200f]/g,'').trim();
  const subjectOptions = subjChips
    ? Array.from(subjChips.querySelectorAll('.subj-chip')).map(chip => ({
        chip,
        id: chip.dataset.subject || '',
        name: normalizeSubjectSearch(chip.dataset.name || chip.textContent || ''),
      }))
    : [];
  let queuedSubjectQuery = '';
  let subjectFilterFrame = 0;

  function applySubjectFilter() {
    subjectFilterFrame = 0;
    const q = queuedSubjectQuery;
    let shown = 0;
    subjectOptions.forEach(({chip, id, name}) => {
      const match = !q || (id !== '' && name.includes(q));
      chip.hidden = !match;
      if (match && id !== '') shown++;
    });
    if (subjEmpty) {
      subjEmpty.hidden = !(q && shown === 0);
      subjEmpty.textContent = 'درسی با این نام پیدا نشد.';
    }
    subjChips?.classList.toggle('searching', Boolean(q));
  }

  function filterSubjects(term) {
    queuedSubjectQuery = normalizeSubjectSearch(term);
    if (!queuedSubjectQuery) {
      if (subjectFilterFrame) {
        if (window.cancelAnimationFrame) window.cancelAnimationFrame(subjectFilterFrame);
        else window.clearTimeout(subjectFilterFrame);
      }
      subjectFilterFrame = 0;
      applySubjectFilter();
      return;
    }
    if (subjectFilterFrame) return;
    subjectFilterFrame = window.requestAnimationFrame
      ? window.requestAnimationFrame(applySubjectFilter)
      : window.setTimeout(applySubjectFilter, 0);
  }

  subjSearch?.addEventListener('input', (e) => filterSubjects(e.target.value));
  subjSearch?.addEventListener('keydown', (e) => {
    if (e.key === 'ArrowDown' || e.key === 'Enter') applySubjectFilter();
    const matches = subjectOptions
      .filter(({chip, id}) => id !== '' && !chip.hidden)
      .map(({chip}) => chip);
    if (e.key === 'ArrowDown' && matches.length) {
      e.preventDefault(); matches[0].focus();
      return;
    }
    if (e.key === 'Enter') {
      e.preventDefault();
      if (matches.length) matches[0].click();
    }
  });
  subjChips?.addEventListener('keydown', e => {
    if (e.key !== 'ArrowDown' && e.key !== 'ArrowUp') return;
    const matches = subjectOptions.filter(({chip}) => !chip.hidden).map(({chip}) => chip);
    const index = matches.indexOf(e.target.closest('.subj-chip'));
    const next = matches[index + (e.key === 'ArrowDown' ? 1 : -1)];
    if (next) { e.preventDefault(); next.focus(); }
    else if (e.key === 'ArrowUp') { e.preventDefault(); subjSearch?.focus(); }
  });

  // انتخابگر مقصد
  document.getElementById('tmDestChange')?.addEventListener('click', () => {
    const picker = document.getElementById('tmDestPicker');
    if (!picker) return;
    picker.hidden = !picker.hidden;
    renderDest();
  });

  // «تنظیمات بیشتر»
  if (tmMoreToggle && tmMoreBox) {
    tmMoreToggle.addEventListener('click', () => setOptionalDetailsOpen(tmMoreBox.hidden));
  }

  // با تغییر مقدار هدف/مدت/منبع، خلاصه و شمارنده به‌روز شود
  [targetInput, durInput, srcInput, descInput, unitInput].forEach((el) => {
    el?.addEventListener('input', updatePreview);
    el?.addEventListener('change', updatePreview);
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

  async function openChapterPicker(automatic = false) {
    const sid = currentSubjectId();
    if (!sid) { toast('اول یک درس انتخاب کن','info'); return; }
    if (!window.API_CHAPTERS) {
      setTaskGuidance('فهرست فصل‌ها در دسترس نیست؛ با همین درس ادامه بده یا عنوان را دستی بنویس.');
      return;
    }
    const requestId = ++chapterFetchToken;
    const subjectName = currentSubjectName();
    const heading = document.getElementById('chapterPickerTitle');
    const hint = document.getElementById('chapterPickerHint');
    if (heading) heading.textContent = 'فصل مناسبِ ' + subjectName;
    if (hint) hint.textContent = 'یک فصل را بزن تا عنوان خودکار کامل شود؛ انتخاب فصل اختیاری است.';
    chapterPickerBody.innerHTML = '<div class="cp-loading" role="status"><span class="spinner"></span><div><b>دارم فصل‌های همین درس را پیدا می‌کنم…</b><span>بر اساس رشته و پایهٔ دانش‌آموز</span></div></div>';
    openModal('chapterPickerModal');
    if (automatic) setTaskGuidance('در حال پیدا کردن فصل‌های «' + subjectName + '»…');
    try {
      const d = await api(window.API_CHAPTERS, { method:'POST', body: { action:'fetch', subject_id: sid, student_id: window.STUDENT_ID } });
      if (requestId !== chapterFetchToken || !chapterPickerModal?.classList.contains('open')) return;
      if (!d.ok || !Object.keys(d.chapters||{}).length) {
        chapterPickerBody.innerHTML = '<div class="cp-empty"><span class="cp-empty-icon">📚</span><b>برای این درس فصلی پیدا نشد</b><p>اشکالی ندارد؛ عنوان درس انتخاب شده و پیشنهادهای تسک آماده‌اند.</p></div>';
        if (hint) hint.textContent = 'می‌توانی بدون فصل ادامه بدهی؛ عنوان درس حفظ می‌شود.';
        setTaskGuidance('فصلی پیدا نشد؛ با همین درس ادامه بده. مقدار و زمان پیشنهادی آماده‌اند.');
        return;
      }
      renderChapterPicker(d.chapters, d.subject_name || subjectName, d.field);
      if (automatic) setTaskGuidance('فصل مناسب را انتخاب کن؛ با یک کلیک به فرم برمی‌گردی.');
    } catch(err) {
      if (requestId !== chapterFetchToken || !chapterPickerModal?.classList.contains('open')) return;
      chapterPickerBody.innerHTML = '<div class="cp-empty cp-empty-error"><span class="cp-empty-icon">!</span><b>فهرست فصل‌ها بارگذاری نشد</b><p>اتصال را بررسی کن یا فعلاً با همین درس ادامه بده.</p></div>';
      if (hint) hint.textContent = 'اگر فهرست در دسترس نبود، می‌توانی بدون فصل ادامه بدهی.';
      setTaskGuidance('فهرست فصل‌ها در دسترس نبود؛ با همین درس ادامه بده یا عنوان را دستی بنویس.');
    }
  }

  chapterPickerBtn?.addEventListener('click', ()=>openChapterPicker(false));

  const chapterSkipBtn = document.getElementById('chapterSkipBtn');
  chapterSkipBtn?.addEventListener('click', ()=>{
    ++chapterFetchToken;
    closeModal(chapterPickerModal);
    setTaskGuidance('فصل اختیاری است؛ عنوان درس و مقدارهای پیشنهادی آماده‌اند. بازبینی کن و ذخیره کن.');
    setTimeout(()=>targetInput?.focus(), 80);
  });

  function normalizeChapterSearch(value) {
    return String(value || '').toLowerCase()
      .replace(/[يى]/g,'ی').replace(/ك/g,'ک')
      .replace(/[\u064B-\u065F\u0670\u200c\u200e\u200f]/g,'').trim();
  }

  function renderChapterPicker(chapters, subjectName, field) {
    const fieldLabels = { tajrobi:'تجربی', riazi:'ریاضی', omumi:'عمومی' };
    let html = '<div class="cp-search"><label for="cpSearch">نام فصل یا کتاب</label>';
    html += '<input class="input" id="cpSearch" type="search" placeholder="مثلاً فصل ۲ یا زیست دهم" autocomplete="off">';
    html += '<span class="cp-count" id="cpCount"></span></div>';
    html += '<div class="cp-empty-results" id="cpEmptyResults" hidden>چیزی با این عبارت پیدا نشد؛ عبارت دیگری را امتحان کن.</div>';
    html += '<div class="cp-meta"><span class="badge badge-sage">' + esc(subjectName) + '</span>';
    html += '<span class="badge">' + esc(fieldLabels[field] || field || 'رشتهٔ دانش‌آموز') + '</span>';
    html += '<span class="badge badge-gold">فهرست کتاب‌ها</span></div><div class="cp-books">';
    let bookIndex = 0;
    for (const [bookName, items] of Object.entries(chapters)) {
      bookIndex++;
      html += '<section class="cp-book" data-book="' + esc(bookName) + '"><div class="cp-book-head"><span class="cp-book-num">' + faNumLocal(bookIndex) + '</span>';
      html += '<span class="cp-book-name">' + esc(bookName) + '</span><span class="badge">' + faNumLocal(items.length) + ' فصل</span></div>';
      html += '<div class="cp-chapters-grid">';
      for (const ch of items) {
        const chTitle = ch.chapter_name || '';
        const fullTitle = subjectName + ' ' + chTitle;
        html += '<button type="button" class="cp-chapter" data-chapter-title="' + esc(chTitle) + '" data-full-title="' + esc(fullTitle) + '">';
        html += '<span class="cp-chap-num">' + faNumLocal((Number(ch.sort_order) || 0) + 1) + '</span>';
        html += '<span class="cp-chap-name">' + esc(chTitle) + '</span>';
        html += '</button>';
      }
      html += '</div></section>';
    }
    html += '</div>';
    chapterPickerBody.innerHTML = html;

    const search = chapterPickerBody.querySelector('#cpSearch');
    const count = chapterPickerBody.querySelector('#cpCount');
    const empty = chapterPickerBody.querySelector('#cpEmptyResults');
    const books = [...chapterPickerBody.querySelectorAll('.cp-book')];
    const filter = () => {
      const query = normalizeChapterSearch(search.value);
      let visibleChapters = 0;
      books.forEach(book=>{
        const bookMatches = normalizeChapterSearch(book.dataset.book).includes(query);
        let inBook = 0;
        book.querySelectorAll('.cp-chapter').forEach(button=>{
          const matches = !query || bookMatches || normalizeChapterSearch(button.textContent).includes(query);
          button.hidden = !matches;
          if (matches) inBook++;
        });
        book.hidden = inBook === 0;
        visibleChapters += inBook;
      });
      if (count) count.textContent = faNumLocal(visibleChapters) + ' فصل';
      if (empty) empty.hidden = visibleChapters > 0;
    };
    search?.addEventListener('input', filter);
    filter();
    requestAnimationFrame(()=>search?.focus());

    chapterPickerBody.querySelectorAll('.cp-chapter').forEach(btn=>{
      btn.addEventListener('click', ()=>{
        const fullTitle = btn.dataset.fullTitle || (subjectName + ' ' + btn.dataset.chapterTitle);
        titleInput.value = fullTitle;
        titleTouched = true;
        selectedChapterSubjectId = currentSubjectId();
        selectedChapterTitle = fullTitle;
        updatePreview();
        ++chapterFetchToken;
        closeModal('chapterPickerModal');
        setTaskGuidance('فصل انتخاب شد؛ مقدار و زمان پیشنهادی آماده‌اند. عنوان را بررسی کن و ذخیره را بزن.');
        setTimeout(()=>targetInput?.focus(), 80);
      });
    });
  }
  function findNextEmptyCell(day, unit) {
    if (Number(unit) === 8) {
      for (let offset = 0; offset < 7; offset++) {
        const d = (Number(day) + offset) % 7;
        const cell = findCell(d, 8);
        if (cell && cell.querySelectorAll('.task-pill').length < 3) return cell;
      }
      return null;
    }
    for (let offset = 0; offset < 7; offset++) {
      const d = (Number(day) + offset) % 7;
      const start = offset === 0 ? Number(unit) + 1 : 1;
      for (let u = start; u <= 7; u++) {
        const cell = findCell(d, u);
        if (cell && !cell.querySelector('.task-pill')) return cell;
      }
    }
    return null;
  }

  saveNextBtn?.addEventListener('click', () => {
    if (saveNextBtn.disabled || document.getElementById('taskId').value) return;
    saveAndNext = true;
    form.requestSubmit();
  });

  // Ctrl+Enter ذخیره و بستن؛ Ctrl+Shift+Enter ثبت و آماده‌سازی خانهٔ بعدی
  form.addEventListener('keydown', (e)=>{
    if (!(e.ctrlKey || e.metaKey) || (e.key !== 'Enter' && e.code !== 'Enter')) return;
    e.preventDefault();
    saveAndNext = Boolean(e.shiftKey && !document.getElementById('taskId').value);
    form.requestSubmit();
  });
  document.getElementById('stopPasteBtn')?.addEventListener('click', clearCopyMode);

  /* ---------------- save (create/update) ---------------- */
  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const id = document.getElementById('taskId').value;
    const continueAfterSave = saveAndNext && !id;
    saveAndNext = false;
    let displaced = null;
    const before = id ? taskSnapshot(document.querySelector(`.task-pill[data-id="${id}"]`)) : null;
    if (!id) {
      const day = Number(document.getElementById('taskDay').value);
      const unit = Number(document.getElementById('taskUnit').value);
      const destCell = findCell(day, unit);
      if (unit === 8 && destCell && destCell.querySelectorAll('.task-pill').length >= 3) {
        toast('واحد ویژهٔ این روز پر است؛ یک خانهٔ دیگر انتخاب کن','error',2200);
        return;
      }
      const occupant = unit !== 8 && destCell?.querySelector('.task-pill');
      if (occupant) {
        displaced = taskSnapshot(occupant);
        let oldTitle = 'یک تسک';
        try { oldTitle = JSON.parse(occupant.dataset.json).title || oldTitle; } catch (_) {}
        if (!confirm(`خانهٔ انتخاب‌شده «${oldTitle}» را دارد. با ذخیره، آن تسک جایگزین می‌شود. ادامه بدهم؟`)) return;
      }
    }
    const saveButton = form.querySelector('.tm-save');
    const fd = new FormData(form);
    fd.append('action', id ? 'update' : 'create');
    fd.append('plan_id', planId);
    if (saveButton) saveButton.disabled = true;
    if (saveNextBtn) saveNextBtn.disabled = true;
    setStatus('saving','در حال ذخیره…');
    try {
      const d = await api(window.API_TASKS, { method:'POST', body: fd });
      const t = d.task;
      if (id && before) pushUndo({ type:'update', before });
      else if (!id) pushUndo({ type:'create', task:t, displaced });
      if (id) document.querySelector(`.task-pill[data-id="${t.id}"]`)?.remove();
      const targetCell = findCell(t.day_index, t.unit_index);
      insertTaskIntoCell(t, targetCell);
      setStatus('saved','ذخیره شد');
      recalc();

      if (continueAfterSave) {
        const nextCell = findNextEmptyCell(t.day_index, t.unit_index);
        if (nextCell) {
          if (saveButton) saveButton.disabled = false;
          if (saveNextBtn) saveNextBtn.disabled = false;
          toast('ثبت شد؛ مقصد خالی بعدی آماده است','success',1200);
          await openNew(nextCell.dataset.day, nextCell.dataset.unit);
          return;
        }
        closeModal('taskModal');
        toast('تسک ثبت شد؛ خانهٔ خالی دیگری در این هفته نمانده','success',2200);
      } else {
        closeModal('taskModal');
        toast(id?'تسک ویرایش شد':'تسک اضافه شد','success',1400);
      }
    } catch(err) {
      if (saveButton) saveButton.disabled = false;
      if (saveNextBtn) saveNextBtn.disabled = false;
      setStatus('saved','ذخیره نشد');
      toast(err.error||'خطا در ذخیره','error');
    }
  });

  document.getElementById('deleteTaskBtn').addEventListener('click', async function(){
    const id = this.dataset.id;
    try {
      const pill = document.querySelector(`.task-pill[data-id="${id}"]`);
      const snapshot = taskSnapshot(pill);
      await api(window.API_TASKS,{method:'POST',body:{action:'delete',id}});
      if (snapshot) pushUndo({ type:'delete', task:snapshot });
      pill?.remove();
      closeModal('taskModal'); recalc(); toast('تسک حذف شد · Ctrl/Cmd+Z برای بازگردانی','success',2200);
    } catch(e){ toast(e.error||'خطا','error'); }
  });
  async function deleteTask(pill){
    if(!pill) return;
    const id = pill.dataset.id;
    try {
      const snapshot = taskSnapshot(pill);
      await api(window.API_TASKS,{method:'POST',body:{action:'delete',id}});
      if (snapshot) pushUndo({ type:'delete', task:snapshot });
      pill.remove(); recalc(); toast('تسک حذف شد · Ctrl/Cmd+Z برای بازگردانی','success',2200);
    } catch(e){ toast(e.error||'خطا','error'); }
  }

  /* ---------------- clear day ---------------- */
  document.querySelectorAll('[data-clear-day]').forEach(b=>{
    b.addEventListener('click', async (e)=>{
      e.stopPropagation();
      const day=b.dataset.clearDay;
      const count = grid.querySelectorAll(`.cell[data-day="${day}"] .task-pill`).length;
      if (count && !confirm(`همهٔ ${faNumLocal(count)} تسک این روز حذف شود؟ با Ctrl/Cmd+Z قابل بازگردانی است.`)) return;
      try{
        const snapshots = [...grid.querySelectorAll(`.cell[data-day="${day}"] .task-pill`)].map(taskSnapshot).filter(Boolean);
        await api(window.API_TASKS,{method:'POST',body:{action:'clear_day',plan_id:planId,day_index:day}});
        if (snapshots.length) pushUndo({type:'bulk_delete',tasks:snapshots});
        grid.querySelectorAll(`.cell[data-day="${day}"] .task-pill`).forEach(p=>p.remove());
        recalc(); toast('روز پاک شد · Ctrl/Cmd+Z برای بازگردانی','success',2200);
      }catch(e){ toast(e.error||'خطا','error'); }
    });
  });

  /* ---------------- clear whole-week unit ---------------- */
  document.querySelectorAll('[data-clear-unit]').forEach(b=>{
    b.addEventListener('click', async (e)=>{
      e.stopPropagation();
      const unit=b.dataset.clearUnit;
      const count = grid.querySelectorAll(`.cell[data-unit="${unit}"] .task-pill`).length;
      if (count && !confirm(`همهٔ ${faNumLocal(count)} تسک این واحد در هفته حذف شود؟ با Ctrl/Cmd+Z قابل بازگردانی است.`)) return;
      try{
        const snapshots = [...grid.querySelectorAll(`.cell[data-unit="${unit}"] .task-pill`)].map(taskSnapshot).filter(Boolean);
        const d = await api(window.API_TASKS,{method:'POST',body:{action:'clear_unit',plan_id:planId,unit_index:unit}});
        if (snapshots.length) pushUndo({type:'bulk_delete',tasks:snapshots});
        grid.querySelectorAll(`.cell[data-unit="${unit}"] .task-pill`).forEach(p=>p.remove());
        recalc(); toast(faNumLocal(d.removed||0)+' تسک حذف شد · Ctrl/Cmd+Z برای بازگردانی','success',2400);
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
      const badge = document.getElementById('statusBadge');
      if(d.status==='published'){
        pubBtn.innerHTML='بازگشت به پیش‌نویس'; badge.className='badge badge-sage'; badge.textContent='منتشر شده';
        toast('برنامه منتشر شد و به دانش‌آموز اطلاع داده شد','success');
      } else {
        pubBtn.innerHTML='انتشار برنامه'; badge.className='badge badge-gold'; badge.textContent='پیش‌نویس';
        toast('برنامه به پیش‌نویس بازگشت','info');
      }
    } catch(e){ toast(e.error||'خطا','error'); }
  });

  document.getElementById('clearPlanBtn')?.addEventListener('click', async function(){
    if(!confirm('همه تسک‌های این برنامه حذف شوند؟ تا وقتی صفحه باز است می‌توانی با Ctrl/Cmd+Z برگردانی.')) return;
    try{
      const snapshots = [...grid.querySelectorAll('.task-pill')].map(taskSnapshot).filter(Boolean);
      const d = await api(window.API_TASKS,{method:'POST',body:{action:'clear_plan',plan_id:planId}});
      if (snapshots.length) pushUndo({type:'bulk_delete',tasks:snapshots});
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
    if(!confirm('برنامه فعلی با «'+label+'» جایگزین شود؟')) return;
    try{
      const before = [...grid.querySelectorAll('.task-pill')].map(taskSnapshot).filter(Boolean);
      const d = await api(window.API_TASKS,{method:'POST',body:{action:'copy_from_plan',plan_id:planId,source_plan_id:sourceId}});
      const after = (d.created_tasks||[]).map(t=>({...t,plan_id:Number(planId)}));
      pushUndo({type:'replace_plan',before,after,priorPlan:d.prior_plan||null});
      grid.querySelectorAll('.task-pill').forEach(p=>p.remove());
      after.forEach(t=>insertTaskIntoCell(t,findCell(t.day_index,t.unit_index)));
      if(pubBtn){pubBtn.dataset.status='draft';pubBtn.innerHTML='انتشار برنامه';}
      const badge=document.getElementById('statusBadge');
      if(badge){badge.className='badge badge-gold';badge.textContent='پیش‌نویس';}
      recalc();
      toast(faNumLocal(d.copied||0)+' تسک جایگذاری شد؛ با Ctrl/Cmd+Z برمی‌گردد','success',1800);
    }catch(e){ toast(e.error||'خطا در جایگذاری برنامه قبلی','error'); }
  });

  document.getElementById('copyWeekBtn')?.addEventListener('click', async function(){
    if(!confirm('تسک‌های این هفته با کپی هفته قبل جایگزین شوند؟ تا وقتی صفحه باز است با Ctrl/Cmd+Z قابل بازگشت است.')) return;
    try{
      const before = [...grid.querySelectorAll('.task-pill')].map(taskSnapshot).filter(Boolean);
      const d = await api(window.API_TASKS,{method:'POST',body:{action:'copy_week',plan_id:planId}});
      const after = (d.created_tasks || []).map(t=>({...t,plan_id:Number(planId)}));
      pushUndo({type:'replace_plan',before,after});
      grid.querySelectorAll('.task-pill').forEach(p=>p.remove());
      after.forEach(t=>insertTaskIntoCell(t,findCell(t.day_index,t.unit_index)));
      recalc();
      toast(faNumLocal(d.copied)+' تسک از هفته قبل کپی شد؛ قابل واگرد است','success',1800);
    }catch(e){ toast(e.error||'خطا','error'); }
  });

  document.getElementById('seedSpecialBtn')?.addEventListener('click', async function(){
    try{
      const d = await api(window.API_TASKS,{method:'POST',body:{action:'seed_special',plan_id:planId}});
      if (d.added > 0) {
        const created = d.created_tasks || [];
        created.forEach(t=>insertTaskIntoCell(t,findCell(t.day_index,t.unit_index)));
        if (created.length) pushUndo({type:'bulk_create',tasks:created});
        recalc();
        toast(faNumLocal(d.added)+' تسک واحد ویژه اضافه شد؛ با Ctrl/Cmd+Z قابل واگرد است','success',1800);
      } else toast('واحد ویژه از قبل کامل است','info');
    }catch(e){ toast(e.error||'خطا','error'); }
  });

  document.getElementById('copyToStudentBtn')?.addEventListener('click', async function(){
    const sel = document.getElementById('copyTargetStudent');
    const sid = sel?.value || '';
    if (!sid) { toast('دانش‌آموز مقصد را انتخاب کنید','error'); return; }
    const name = sel.options[sel.selectedIndex]?.textContent || 'دانش‌آموز مقصد';
    if (!confirm('کل برنامه این هفته برای «'+name+'» کپی شود؟ برنامه مقصد جایگزین و به پیش‌نویس تبدیل می‌شود.')) return;
    try{
      const d = await api(window.API_TASKS,{method:'POST',body:{action:'copy_to_student',plan_id:planId,student_id:sid}});
      toast(faNumLocal(d.copied)+' تسک برای '+name+' کپی شد','success',2600);
    }catch(e){ toast(e.error||'خطا در کپی برنامه','error'); }
  });

  // در دسترس گذاشتن برای اسکریپت‌های کمکی (builder_ux / builder_mobile)
  window.builderPillHTML = pillHTML;
  window.builderRecalc = recalc;
  window.builderCreateTask = async (data, cell, options={}) => {
    if (!cell || !grid.contains(cell)) throw new Error('خانهٔ مقصد پیدا نشد');
    const task = await createInCell(data, cell, false, options);
    if (task && options.focus !== false) setActiveCell(cell, true);
    return task;
  };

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
    grid.querySelectorAll('.cell').forEach(updateCellAccessibility);

    const daily = Array.from({length:7}, (_,day)=>{
      const pills = grid.querySelectorAll(`.cell[data-day="${day}"] .task-pill`);
      let minutes = 0, timed = 0;
      pills.forEach(p=>{
        try {
          const duration = Number(JSON.parse(p.dataset.json).duration_min);
          if (Number.isFinite(duration) && duration > 0) { minutes += duration; timed++; }
        } catch (_) {}
      });
      return {day, count:pills.length, minutes, unknown:pills.length-timed};
    });
    const maxMinutes = Math.max(0, ...daily.map(d=>d.minutes));
    daily.forEach(d=>{
      const dayCell = grid.querySelector(`.day-cell[data-day="${d.day}"]`);
      if (!dayCell) return;
      let summary = dayCell.querySelector('.cell-day-summary');
      if (!summary) {
        summary = document.createElement('span');
        summary.className = 'cell-day-summary';
        summary.innerHTML = '<span class="cell-day-summary-text"></span><span class="cell-day-load" aria-hidden="true"><span></span></span>';
        dayCell.appendChild(summary);
      }
      const text = d.count
        ? `${faNumLocal(d.count)} تسک · ${faNumLocal(d.minutes)} دقیقه${d.unknown ? ` · ${faNumLocal(d.unknown)} بدون زمان` : ''}`
        : 'بدون تسک';
      summary.querySelector('.cell-day-summary-text').textContent = text;
      summary.setAttribute('aria-label', d.count
        ? `جمع زمان ثبت‌شده ${faNumLocal(d.minutes)} دقیقه از ${faNumLocal(d.count)} تسک؛ ${faNumLocal(d.unknown)} تسک بدون زمان`
        : 'بدون تسک برنامه‌ریزی‌شده');
      summary.title = 'جمع زمان ثبت‌شدهٔ تسک‌ها؛ نوار فقط مقایسهٔ نسبی روزهای همین هفته است.';
      summary.querySelector('.cell-day-load > span').style.width = `${maxMinutes ? Math.round(d.minutes/maxMinutes*100) : 0}%`;
    });
  }
  recalc();
})();
