/* ============================================================================
   مَدار · برنامه‌ریز — نوار واحد برای موبایل
   ----------------------------------------------------------------------------
   روی گوشی، جدول ۷×۸ غیرقابل‌استفاده است و اسکرول افقی فقط سردرگمی می‌آورد.
   این فایل یک نوار چسبان «روز + واحد» می‌سازد و همان خانه‌های جدول را
   فیلتر می‌کند تا فقط یک خانه در تمام عرض دیده شود.
   چون همان DOM استفاده می‌شود، تمام منطق builder.js دست‌نخورده کار می‌کند.
   دسکتاپ (بیشتر از ۸۶۰px) هیچ تغییری نمی‌بیند.
   ============================================================================ */
(function () {
  'use strict';

  const grid = document.getElementById('planGrid');
  if (!grid) return;

  const DAY_NAMES  = window.DAY_NAMES  || ['شنبه','یک‌شنبه','دوشنبه','سه‌شنبه','چهارشنبه','پنج‌شنبه','جمعه'];
  const UNIT_NAMES = window.UNIT_NAMES || ['واحد اول','واحد دوم','واحد سوم','واحد چهارم','واحد پنجم','واحد ششم','واحد هفتم','واحد ویژه'];
  const TOTAL_UNITS = UNIT_NAMES.length;

  const mq = window.matchMedia('(max-width: 860px)');
  const STORE_DAY  = 'madar.builder.day';
  const STORE_UNIT = 'madar.builder.unit';

  let curDay  = clamp(parseInt(localStorage.getItem(STORE_DAY)  || '0', 10), 0, DAY_NAMES.length - 1);
  let curUnit = clamp(parseInt(localStorage.getItem(STORE_UNIT) || '1', 10), 1, TOTAL_UNITS);

  function clamp(n, lo, hi) { return Number.isFinite(n) ? Math.min(hi, Math.max(lo, n)) : lo; }

  /* ---------------------------------------------------------------- strip --- */
  const strip = document.createElement('div');
  strip.className = 'pm-strip';
  strip.innerHTML = '<div class="pm-row pm-days" role="tablist" aria-label="روز هفته"></div>' +
                    '<div class="pm-row pm-units" role="tablist" aria-label="واحد"></div>';
  const daysRow  = strip.querySelector('.pm-days');
  const unitsRow = strip.querySelector('.pm-units');

  DAY_NAMES.forEach(function (name, i) {
    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'pm-chip pm-day';
    btn.dataset.day = i;
    btn.setAttribute('role', 'tab');
    const num = grid.querySelector('.day-cell[data-day="' + i + '"] .dnum');
    const date = num ? num.textContent.trim() : '';
    btn.innerHTML = '<span class="pm-lab">' + name + '</span>' +
                    (date ? '<span class="pm-sub">' + date + '</span>' : '');
    btn.addEventListener('click', function () { curDay = i; render(); });
    daysRow.appendChild(btn);
  });

  UNIT_NAMES.forEach(function (name, i) {
    const ui = i + 1;
    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'pm-chip pm-unit';
    btn.dataset.unit = ui;
    btn.setAttribute('role', 'tab');
    btn.textContent = name.replace('واحد ', '');
    btn.addEventListener('click', function () { curUnit = ui; render(); });
    unitsRow.appendChild(btn);
  });

  const wrap = grid.closest('.plan-wrap') || grid;
  wrap.parentNode.insertBefore(strip, wrap);

  /* --------------------------------------------------------------- filter --- */
  const thead = grid.querySelector('thead');

  function show(el, visible) {
    if (!el) return;
    if (visible) el.style.removeProperty('display');
    else el.style.display = 'none';
  }

  function applyFilter() {
    const mobile = mq.matches;
    document.body.classList.toggle('pm-mobile', mobile);

    const rows = grid.querySelectorAll('tbody tr');

    if (!mobile) {
      // دسکتاپ: همه‌چیز به حالت اول برگردد
      show(thead, true);
      rows.forEach(function (tr) {
        show(tr, true);
        show(tr.querySelector('.day-cell'), true);
        tr.querySelectorAll('.cell').forEach(function (c) { show(c, true); });
      });
      return;
    }

    show(thead, false); // نوار خودش واحد را نشان می‌دهد

    rows.forEach(function (tr, i) {
      const isCurrentDay = (i === curDay);
      show(tr, isCurrentDay);
      show(tr.querySelector('.day-cell'), isCurrentDay);
      tr.querySelectorAll('.cell').forEach(function (cell) {
        // خانه‌های روزهای دیگر هم صریحاً مخفی می‌شوند تا وضعیت قبلی باقی نماند
        show(cell, isCurrentDay && parseInt(cell.dataset.unit, 10) === curUnit);
      });
    });
  }

  function centerChip(row) {
    const chip = row.querySelector('.pm-chip.active');
    if (!chip || typeof chip.scrollIntoView !== 'function') return;
    try { chip.scrollIntoView({ block: 'nearest', inline: 'center' }); } catch (_) {}
  }

  /* ----------------------------------------------- chip state + badges --- */
  function markActive() {
    daysRow.querySelectorAll('.pm-chip').forEach(function (c) {
      c.classList.toggle('active', parseInt(c.dataset.day, 10) === curDay);
      c.setAttribute('aria-selected', parseInt(c.dataset.day, 10) === curDay ? 'true' : 'false');
      // نشانهٔ روزهایی که تسک دارند
      const row = grid.querySelectorAll('tbody tr')[parseInt(c.dataset.day, 10)];
      const has = row && row.querySelector('.task-pill');
      c.classList.toggle('has-tasks', !!has);
    });
    unitsRow.querySelectorAll('.pm-chip').forEach(function (c) {
      const ui = parseInt(c.dataset.unit, 10);
      c.classList.toggle('active', ui === curUnit);
      c.setAttribute('aria-selected', ui === curUnit ? 'true' : 'false');
      const row = grid.querySelectorAll('tbody tr')[curDay];
      const cell = row && row.querySelector('.cell[data-unit="' + ui + '"]');
      c.classList.toggle('has-tasks', !!(cell && cell.querySelector('.task-pill')));
    });
    // چیپ فعال را وسط نوار بیاور
    if (mq.matches) {
      centerChip(daysRow);
      centerChip(unitsRow);
    }
  }

  function render() {
    try {
      localStorage.setItem(STORE_DAY, String(curDay));
      localStorage.setItem(STORE_UNIT, String(curUnit));
    } catch (_) { /* حالت خصوصی مرورگر */ }
    applyFilter();
    markActive();
  }

  mq.addEventListener('change', render);

  /* --- بعد از هر تغییر در جدول (افزودن/حذف تسک) دوباره اعمال کن --- */
  new MutationObserver(function () {
    if (mq.matches) { applyFilter(); markActive(); }
  }).observe(grid, { childList: true, subtree: true });

  /* --- بعد از ذخیرهٔ تسک، به روز/واحد همان تسک بپر --- */
  const taskForm = document.getElementById('taskForm');
  if (taskForm) {
    taskForm.addEventListener('submit', function () {
      const d = document.getElementById('taskDay');
      const u = document.getElementById('taskUnit');
      if (d && d.value !== '') curDay  = clamp(parseInt(d.value, 10), 0, DAY_NAMES.length - 1);
      if (u && u.value !== '') curUnit = clamp(parseInt(u.value, 10), 1, TOTAL_UNITS);
      setTimeout(render, 260);
    });
  }

  /* --- ناوبری با کلید جهت‌دار روی نوار --- */
  strip.addEventListener('keydown', function (e) {
    if (e.key === 'ArrowRight') { curUnit = clamp(curUnit + 1, 1, TOTAL_UNITS); render(); }
    else if (e.key === 'ArrowLeft') { curUnit = clamp(curUnit - 1, 1, TOTAL_UNITS); render(); }
  });

  /* --- پاک‌کردن روز، از داخل نوار (دکمهٔ اصلی روی موبایل مخفی است) --- */
  daysRow.addEventListener('dblclick', function () { /* no-op: حفظ رفتار ساده */ });

  render();
})();
