/* ==========================================================================
   مَدار — tooltip positioning
   یک عنصر واحد روی body می‌سازد و مختصاتش را نسبت به viewport حساب می‌کند،
   بنابراین هیچ tooltipی از کادر صفحه بیرون نمی‌زند و اندازه‌اش همیشه به اندازهٔ
   متن است (عرض max-content، و در صورت لزوم چندخطی).
   ========================================================================== */
(function () {
  if (!document.body) return;
  var tipEl = null;
  var current = null;
  var SHOW_DELAY = 220;

  function box() {
    if (!tipEl) {
      tipEl = document.createElement('div');
      tipEl.className = 'mt-tip';
      tipEl.setAttribute('role', 'tooltip');
      document.body.appendChild(tipEl);
    }
    return tipEl;
  }

  function place(el) {
    var label = el.getAttribute('data-tip');
    if (!label) return;
    var t = box();
    t.textContent = label;
    t.classList.remove('is-on');
    t.style.left = '0px';
    t.style.top = '0px';
    // measure first, then position — prevents a flash at the old coordinates
    var tw = t.offsetWidth;
    var th = t.offsetHeight;
    var r = el.getBoundingClientRect();
    var gap = 9;
    var pad = 8;
    var vw = window.innerWidth;
    var vh = window.innerHeight;

    // بالاتر از عنصر؛ اگر جا نبود پایین‌تر
    var top = r.top - th - gap;
    if (top < pad) top = r.bottom + gap;
    if (top + th > vh - pad) top = Math.max(pad, vh - th - pad);

    // مرکز افقی روی عنصر، سپس clamp داخل صفحه
    var left = r.left + r.width / 2 - tw / 2;
    left = Math.max(pad, Math.min(left, vw - tw - pad));

    t.style.left = Math.round(left) + 'px';
    t.style.top = Math.round(top) + 'px';
    t.classList.add('is-on');
  }

  function hide() {
    current = null;
    clearTimeout(hide._t);
    if (tipEl) tipEl.classList.remove('is-on');
  }

  var showTimer = null;

  document.addEventListener(
    'mouseover',
    function (e) {
      var el = e.target && e.target.closest ? e.target.closest('[data-tip]') : null;
      if (!el || el === current) return;
      current = el;
      clearTimeout(showTimer);
      showTimer = setTimeout(function () {
        if (current === el) place(el);
      }, SHOW_DELAY);
    },
    { passive: true }
  );

  document.addEventListener(
    'mouseout',
    function (e) {
      var el = e.target && e.target.closest ? e.target.closest('[data-tip]') : null;
      if (!el) return;
      if (e.relatedTarget && el.contains(e.relatedTarget)) return;
      clearTimeout(showTimer);
      hide();
    },
    { passive: true }
  );

  // لمس: tooltip روی موبایل نمایش داده نمی‌شود (CSS هم مخفی‌اش می‌کند)
  window.addEventListener('scroll', hide, { passive: true });
  window.addEventListener('resize', hide);
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') hide();
  });
})();
