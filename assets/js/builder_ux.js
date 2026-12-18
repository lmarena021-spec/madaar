/* ============================================================================
   مَدار · برنامه‌ریز — بهبود تجربهٔ دسکتاپ
   ----------------------------------------------------------------------------
   ۱) راهنمای کلیدها (تا الان هیچ‌کس نمی‌دانست Ctrl+Enter یا Esc چه می‌کند)
   ۲) کپی سریع یک خانه به خانهٔ بعدی با Shift+کلیک
   ۳) دوبار کلیک روی واحد در هدر = کپی کل ستون به روز بعد
   ۴) نمایش «خانهٔ بعدی» بعد از ذخیره، تا سریع پشت‌سرهم کار کنی
   فقط دسکتاپ (بیشتر از ۸۶۰px) فعال می‌شود.
   ============================================================================ */
(function () {
  'use strict';

  const grid = document.getElementById('planGrid');
  if (!grid) return;

  const isDesktop = () => window.matchMedia('(min-width: 861px)').matches;
  const HINT_KEY = 'madar.builder.hintSeen';

  /* ---------------------------------------------------- 1) راهنمای کلیدها --- */
  const WRAP = grid.closest('.plan-wrap');
  if (WRAP) {
    const bar = document.createElement('div');
    bar.className = 'pb-hints';
    bar.innerHTML =
      '<span class="pb-hint"><kbd>Ctrl</kbd>+<kbd>Enter</kbd> ذخیره</span>' +
      '<span class="pb-hint"><kbd>Esc</kbd> بستن</span>' +
      '<span class="pb-hint"><kbd>Shift</kbd>+کلیک تکرار در خانهٔ بعد</span>' +
      '<span class="pb-hint">راست‌کلیک = منوی سریع</span>' +
      '<button type="button" class="pb-hints-close" aria-label="بستن راهنما">×</button>';
    WRAP.parentNode.insertBefore(bar, WRAP);

    if (localStorage.getItem(HINT_KEY) === '1') bar.classList.add('collapsed');
    bar.querySelector('.pb-hints-close').addEventListener('click', function () {
      bar.classList.add('collapsed');
      try { localStorage.setItem(HINT_KEY, '1'); } catch (_) {}
    });
  }

  /* ------------------------------------- 2) Shift+کلیک = تکرار در خانهٔ بعد --- */
  // کلیک روی یک تسک با Shift: همان تسک در خانهٔ سمت چپ (واحد بعدی) ساخته می‌شود
  grid.addEventListener('click', async function (e) {
    if (!e.shiftKey || !isDesktop()) return;
    const pill = e.target.closest('.task-pill');
    if (!pill) return;
    e.preventDefault();
    e.stopPropagation();

    let data;
    try { data = JSON.parse(pill.dataset.json); } catch (_) { return; }

    const day = parseInt(pill.closest('.cell').dataset.day, 10);
    let unit = parseInt(pill.closest('.cell').dataset.unit, 10) + 1;
    let targetDay = day;
    if (unit > 8) { unit = 1; targetDay = (day + 1) % 7; } // آخر هفته → اول هفته
    const cell = grid.querySelector('.cell[data-day="' + targetDay + '"][data-unit="' + unit + '"]');
    if (!cell) return;

    try {
      const payload = {
        action: 'create', plan_id: grid.dataset.plan,
        title: data.title || '', description: data.description || '', source: data.source || '',
        task_type: data.task_type || 'study',
        day_index: targetDay, unit_index: unit,
        target_count: data.target_count ?? '', target_unit: data.target_unit || 'تست',
        duration_min: data.duration_min ?? '', subject_id: data.subject_id || '',
        priority: data.priority || '', _no_learn: 1
      };
      const d = await window.api(window.API_TASKS, { method: 'POST', body: payload });
      if (d && d.task) {
        const box = cell.querySelector('.cell-tasks');
        const isSpecial = String(unit) === '8';
        if (!isSpecial && box) box.innerHTML = '';
        if (box) box.insertAdjacentHTML('beforeend', window.builderPillHTML ? window.builderPillHTML(d.task) : '');
        cell.classList.add('just-added');
        setTimeout(function () { cell.classList.remove('just-added'); }, 900);
        if (window.toast) window.toast('در خانهٔ بعدی تکرار شد', 'success', 1300);
        // شمارنده‌ها را به‌روز کن
        if (window.builderRecalc) window.builderRecalc();
      }
    } catch (err) {
      if (window.toast) window.toast((err && err.error) || 'خطا در تکرار', 'error');
    }
  }, true); // capture تا قبل از هندلر اصلی اجرا شود

  /* ---------------------------- 3) دوبار کلیک روی هدر واحد = کپی ستون --- */
  grid.querySelectorAll('thead th').forEach(function (th) {
    if (!th.querySelector('.unit-head')) return;
    th.title = 'دوبار کلیک: کپی این واحد برای همهٔ روزهای هفته';
    th.addEventListener('dblclick', async function (e) {
      if (!isDesktop()) return;
      e.preventDefault();
      const idx = [...grid.querySelectorAll('thead th')].indexOf(th);
      const unit = idx; // ستون ۰ = روز/واحد، پس unit = idx
      if (unit < 1 || unit > 8) return;

      const name = th.querySelector('.unit-name')?.textContent.trim() || ('واحد ' + unit);
      if (!confirm('تسک‌های «' + name + '» از روز اول به همهٔ روزهای هفته کپی شود؟')) return;

      const firstRow = grid.querySelector('tbody tr');
      const firstCell = firstRow && firstRow.querySelector('.cell[data-unit="' + unit + '"]');
      const pills = firstCell ? [...firstCell.querySelectorAll('.task-pill')] : [];
      if (!pills.length) {
        if (window.toast) window.toast('این واحد در روز اول خالی است', 'info');
        return;
      }

      let made = 0;
      for (let day = 1; day < 7; day++) {
        const cell = grid.querySelector('.cell[data-day="' + day + '"][data-unit="' + unit + '"]');
        if (!cell) continue;
        for (const pill of pills) {
          let data; try { data = JSON.parse(pill.dataset.json); } catch (_) { continue; }
          try {
            const d = await window.api(window.API_TASKS, {
              method: 'POST',
              body: {
                action: 'create', plan_id: grid.dataset.plan,
                title: data.title || '', description: data.description || '', source: data.source || '',
                task_type: data.task_type || 'study',
                day_index: day, unit_index: unit,
                target_count: data.target_count ?? '', target_unit: data.target_unit || 'تست',
                duration_min: data.duration_min ?? '', subject_id: data.subject_id || '',
                priority: data.priority || '', _no_learn: 1
              }
            });
            if (d && d.task) { made++; }
          } catch (_) { /* یکی شکست خورد، بقیه ادامه */ }
        }
      }
      if (window.toast) window.toast(made + ' تسک کپی شد — صفحه بازخوانی می‌شود', 'success', 1500);
      if (made) setTimeout(function () { location.reload(); }, 900);
    });
  });

  /* --------------------------------- 4) بعد از ذخیره، خانهٔ بعدی را نشان بده --- */
  const form = document.getElementById('taskForm');
  form?.addEventListener('submit', function () {
    if (!isDesktop()) return;
    setTimeout(function () {
      const day = document.getElementById('taskDay');
      const unit = document.getElementById('taskUnit');
      if (!day || !unit) return;
      const cell = grid.querySelector('.cell[data-day="' + day.value + '"][data-unit="' + unit.value + '"]');
      if (cell) {
        cell.classList.add('just-added');
        setTimeout(function () { cell.classList.remove('just-added'); }, 900);
      }
    }, 400);
  });
})();
