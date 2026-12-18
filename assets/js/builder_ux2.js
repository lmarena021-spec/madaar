/* ============================================================================
   مَدار · برنامه‌ریز — لایهٔ تجربهٔ کاربری (نسخهٔ ۲)
   ----------------------------------------------------------------------------
   بر پایهٔ ممیزی اکتشافی (BUILDER_UX_AUDIT.md):
     ۱. منوی «بیشتر»        → Hick: از ۱۳ کنترل به ۵
     ۲. نوار پیشرفت         → اثر هدف: معلوم است چقدر مانده
     ۳. «ادامهٔ برنامه»     → اثر هدف: گام بعدی حاضر است
     ۴. خانهٔ بعدی پیشنهادی → Von Restorff: فقط یک نقطهٔ شروع
     ۵. Undo برای حذف       → نیلسن #۳: آزادی و کنترل
     ۶. راهنمای صفحهٔ خالی  → نیلسن #۱۰
   هیچ‌کدام رفتار قبلی را حذف نمی‌کند؛ فقط نمایان می‌کند.
   ============================================================================ */
(function () {
  'use strict';

  const grid = document.getElementById('planGrid');
  if (!grid) return;

  const planId = grid.dataset.plan;
  const TOTAL_DAYS = 7;
  const TOTAL_UNITS = 8;
  const NORMAL_CAPACITY = TOTAL_DAYS * 7; // واحد ویژه جدا حساب می‌شود

  const cells = () => [...grid.querySelectorAll('.cell')];

  // مرورگرهای قدیمی/محیط‌های بدون پشتیبانی نباید خطا بدهند
  function safeScroll(el, block) {
    if (!el || typeof el.scrollIntoView !== 'function') return;
    try { el.scrollIntoView({ behavior: 'smooth', block: block || 'center' }); } catch (_) {
      try { el.scrollIntoView(); } catch (__) {}
    }
  }

  /* ============================================================ ۱) منوی بیشتر */
  const moreBtn = document.getElementById('moreBtn');
  const moreMenu = document.getElementById('moreMenu');

  function closeMore() {
    if (!moreMenu) return;
    moreMenu.hidden = true;
    moreBtn?.setAttribute('aria-expanded', 'false');
  }

  if (moreBtn && moreMenu) {
    moreBtn.addEventListener('click', function (e) {
      e.stopPropagation();
      const open = moreMenu.hidden;
      moreMenu.hidden = !open;
      moreBtn.setAttribute('aria-expanded', String(open));
      if (open) moreMenu.querySelector('button')?.focus();
    });

    document.addEventListener('click', function (e) {
      if (!moreMenu.hidden && !moreMenu.contains(e.target) && e.target !== moreBtn) closeMore();
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && !moreMenu.hidden) { closeMore(); moreBtn.focus(); }
    });

    // پس از کلیک روی هر آیتم، منو بسته شود
    moreMenu.addEventListener('click', function (e) {
      const item = e.target.closest('button');
      if (!item) return;
      const jump = item.dataset.jump;
      if (jump) {
        const target = document.querySelector(jump);
        if (target) {
          target.hidden = false;
          safeScroll(target, 'center');
          target.classList.add('pb-flash');
          setTimeout(function () { target.classList.remove('pb-flash'); }, 1400);
        }
      }
      closeMore();
    });
  }

  document.addEventListener('click', function (e) {
    const close = e.target?.closest?.('[data-panel-close]');
    if (!close) return;
    const panel = close.closest('#planMemoryPanel, #planCopyPanel');
    if (panel) panel.hidden = true;
  });

  /* ====================================================== ۲) نوار پیشرفت */
  const barEl = document.getElementById('pbProgressBar');
  const labelEl = document.getElementById('pbProgressLabel');
  const hintEl = document.getElementById('pbProgressHint');

  function filledCount() {
    return cells().filter(function (c) {
      return parseInt(c.dataset.unit, 10) !== 8 && c.querySelector('.task-pill');
    }).length;
  }

  function updateProgress() {
    const filled = filledCount();
    const pct = Math.min(100, Math.round((filled / NORMAL_CAPACITY) * 100));

    if (barEl) barEl.style.width = pct + '%';

    if (labelEl) {
      if (filled === 0) {
        labelEl.textContent = 'هفته خالی است';
      } else if (filled >= NORMAL_CAPACITY) {
        labelEl.textContent = 'هفته کامل شد 🎉';
      } else {
        labelEl.textContent = toFa(filled) + ' از ' + toFa(NORMAL_CAPACITY) + ' واحد پر شد';
      }
    }
    if (hintEl) {
      hintEl.textContent = filled === 0
        ? 'از یک خانه شروع کن — هر روز ۷ واحد دارد'
        : (filled >= NORMAL_CAPACITY ? 'می‌توانی منتشر کنی' : toFa(NORMAL_CAPACITY - filled) + ' واحد باقی مانده');
    }

    markNextCell();
  }

  function toFa(n) {
    return (window.enNum ? window.enNum(n) : String(n).replace(/[۰-۹٠-٩]/g,d=>String.fromCharCode(d.charCodeAt(0)-(d>='۰'?0x6f0:0x660)+48)));
  }

  /* ============================================ ۴) خانهٔ بعدی پیشنهادی */
  // اولین خانهٔ خالی، به ترتیب خواندن: روز → واحد
  function firstEmptyCell() {
    const all = cells();
    for (let day = 0; day < TOTAL_DAYS; day++) {
      for (let unit = 1; unit <= 7; unit++) {
        const c = all.find(function (x) {
          return parseInt(x.dataset.day, 10) === day && parseInt(x.dataset.unit, 10) === unit;
        });
        if (c && !c.querySelector('.task-pill')) return c;
      }
    }
    return null;
  }

  function markNextCell() {
    cells().forEach(function (c) { c.classList.remove('pb-next'); });
    const next = firstEmptyCell();
    if (next) next.classList.add('pb-next');
    return next;
  }

  /* ================================================ ۳) دکمهٔ «ادامهٔ برنامه» */
  document.getElementById('continueBtn')?.addEventListener('click', function () {
    const next = firstEmptyCell();
    if (!next) {
      if (window.toast) window.toast('همهٔ واحدهای هفته پر شده — می‌توانی منتشر کنی', 'success');
      return;
    }
    safeScroll(next, 'center');
    next.classList.add('pb-flash');
    setTimeout(function () { next.classList.remove('pb-flash'); }, 1200);
    // باز کردن مستقیم مودال افزودن تسک، تا کاربر یک کلیک کمتر بزند (Fitts)
    setTimeout(function () { next.click(); }, 420);
  });

  /* ==================================================== ۵) Undo برای حذف */
  // حذف تسک دیگر «confirm» نمی‌پرسد؛ یک نوار بازگردانی ۵ ثانیه‌ای می‌آید.
  const undoBar = document.createElement('div');
  undoBar.className = 'pb-undo';
  undoBar.setAttribute('role', 'status');
  undoBar.setAttribute('aria-live', 'polite');
  undoBar.hidden = true;
  document.body.appendChild(undoBar);

  let undoState = null;
  let undoTimer = null;

  function showUndo(message, payload, restore) {
    clearTimeout(undoTimer);
    undoState = { payload: payload, restore: restore };
    undoBar.innerHTML =
      '<span class="pb-undo-msg">' + message + '</span>' +
      '<button type="button" class="pb-undo-btn">↩ بازگردانی</button>' +
      '<span class="pb-undo-time" aria-hidden="true">۵</span>';
    undoBar.hidden = false;

    let left = 5;
    const timeEl = undoBar.querySelector('.pb-undo-time');
    undoBar.querySelector('.pb-undo-btn').addEventListener('click', doUndo);

    undoTimer = setInterval(function () {
      left--;
      if (timeEl) timeEl.textContent = toFa(Math.max(0, left));
      if (left <= 0) dismissUndo();
    }, 1000);
  }

  function dismissUndo() {
    clearInterval(undoTimer);
    undoBar.hidden = true;
    undoState = null;
  }

  async function doUndo() {
    if (!undoState) return;
    const st = undoState;
    dismissUndo();
    try {
      await st.restore(st.payload);
      if (window.toast) window.toast('بازگردانی شد', 'success', 1400);
      updateProgress();
    } catch (err) {
      if (window.toast) window.toast((err && err.error) || 'بازگردانی ناموفق بود', 'error');
    }
  }

  /* --- رهگیری حذف تسک: روی دکمهٔ حذفِ خود پیل، پیش از هندلر اصلی --- */
  grid.addEventListener('click', function (e) {
    const delBtn = e.target.closest('[data-del]');
    if (!delBtn) return;
    const pill = delBtn.closest('.task-pill');
    if (!pill) return;

    // هندلر اصلی builder.js با confirm() کار می‌کند؛ جلوی آن را می‌گیریم
    e.preventDefault();
    e.stopImmediatePropagation();
    e.stopPropagation();

    removeWithUndo(pill);
  }, true); // capture

  async function removeWithUndo(pill) {
    const id = pill.dataset.id;
    let data = null;
    try { data = JSON.parse(pill.dataset.json); } catch (_) {}

    // حذف خوش‌بینانه: فوراً از دید کاربر برود (آستانهٔ Doherty، زیر ۴۰۰ms)
    const parentCell = pill.closest('.cell');
    pill.style.transition = 'opacity .18s, transform .18s';
    pill.style.opacity = '0';
    pill.style.transform = 'scale(.94)';
    setTimeout(function () { pill.remove(); updateProgress(); }, 180);

    try {
      await window.api(window.API_TASKS, { method: 'POST', body: { action: 'delete', id: id } });
    } catch (err) {
      // شکست: برگردان (نیلسن #۹ — خطا را نشان بده و امکان بازیابی بده)
      pill.style.opacity = '';
      pill.style.transform = '';
      if (window.toast) window.toast((err && err.error) || 'حذف انجام نشد', 'error');
      return;
    }

    const title = data && data.title ? data.title : 'تسک';
    showUndo('«' + title + '» حذف شد', data, async function (snapshot) {
      if (!snapshot) return;
      const payload = {
        action: 'create', plan_id: planId,
        title: snapshot.title || '', description: snapshot.description || '', source: snapshot.source || '',
        task_type: snapshot.task_type || 'study',
        day_index: snapshot.day_index, unit_index: snapshot.unit_index,
        target_count: snapshot.target_count ?? '', target_unit: snapshot.target_unit || 'تست',
        duration_min: snapshot.duration_min ?? '', subject_id: snapshot.subject_id || '',
        priority: snapshot.priority || '', _no_learn: 1
      };
      const d = await window.api(window.API_TASKS, { method: 'POST', body: payload });
      if (d && d.task && parentCell) {
        const box = parentCell.querySelector('.cell-tasks');
        if (box && window.builderPillHTML) box.insertAdjacentHTML('beforeend', window.builderPillHTML(d.task));
      }
    });
  }

  /* ============================================ ۶) راهنمای صفحهٔ خالی */
  function maybeShowOnboarding() {
    if (filledCount() > 0) return;
    if (localStorage.getItem('madar.builder.onboarded') === '1') return;

    const box = document.createElement('div');
    box.className = 'pb-onboarding';
    box.innerHTML =
      '<div class="pb-onb-head">هفته را چطور بچینم؟</div>' +
      '<ol class="pb-onb-steps">' +
        '<li><b>یک خانه را بزن</b><span>هر ستون یک واحد، هر ردیف یک روز</span></li>' +
        '<li><b>درس را انتخاب کن</b><span>بقیهٔ فیلدها خودکار پر می‌شوند</span></li>' +
        '<li><b>ذخیره کن</b><span>با <kbd>Ctrl</kbd>+<kbd>Enter</kbd> سریع‌تر است</span></li>' +
      '</ol>' +
      '<button type="button" class="pb-onb-close">فهمیدم، شروع می‌کنم</button>';

    const wrap = grid.closest('.plan-wrap') || grid;
    wrap.parentNode.insertBefore(box, wrap);

    box.querySelector('.pb-onb-close').addEventListener('click', function () {
      box.remove();
      try { localStorage.setItem('madar.builder.onboarded', '1'); } catch (_) {}
      document.getElementById('continueBtn')?.click();
    });
  }

  /* ============================================ راه‌اندازی */
  // بعد از هر تغییر در جدول، پیشرفت و «خانهٔ بعدی» بازمحاسبه شود
  new MutationObserver(function () { updateProgress(); })
    .observe(grid, { childList: true, subtree: true });

  updateProgress();
  maybeShowOnboarding();
})();
