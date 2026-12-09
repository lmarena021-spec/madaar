/* ==========================================================================
   مَدار — اعتبارسنجی زندهٔ فرم‌های ورود و ثبت‌نام
   هیچ راهنمایی‌ای از اول نشان داده نمی‌شود؛ فقط وقتی کاربر شروع به تایپ
   کرد و مقدار ناقص/نادرست بود، پیام همان‌جا زیر فیلد ظاهر می‌شود.
   ========================================================================== */
(function () {
  'use strict';

  var OK_SVG  = '<svg class="i-ok" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6L9 17l-5-5"/></svg>';
  var BAD_SVG = '<svg class="i-bad" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M18 6L6 18M6 6l12 12"/></svg>';

  /* ---------- ساختار هر فیلد ---------- */
  function fieldOf(el) { return el.closest('[data-field]'); }
  function hintOf(f) { return f ? f.querySelector('[data-hint]') : null; }
  function markOf(f) {
    var m = f ? f.querySelector('.af-mark') : null;
    if (m && !m.dataset.ready) { m.innerHTML = OK_SVG + BAD_SVG; m.dataset.ready = '1'; }
    return m;
  }

  function setState(el, state, msg) {
    var f = fieldOf(el);
    if (!f) return;
    var hint = hintOf(f);
    if (state === 'idle') {
      delete f.dataset.state;
      if (hint) { hint.textContent = ''; hint.classList.remove('show'); }
      return;
    }
    f.dataset.state = state;
    if (hint && msg) { hint.textContent = msg; hint.classList.add('show'); }
    else if (hint) { hint.textContent = ''; hint.classList.remove('show'); }
    markOf(f);
  }

  /* ---------- قواعد ---------- */
  var EMAIL_LIKE = /^[a-zA-Z0-9_.]{4,30}$/;
  var PHONE = /^09\d{9}$/;
  var MOBILE_DIGITS = /^[0-9\u06F0-\u06F9\u0660-\u0669]+$/;

  function toLatinDigits(s) {
    return String(s)
      .replace(/[\u06F0-\u06F9]/g, function (d) { return String(d.charCodeAt(0) - 0x06F0); })
      .replace(/[\u0660-\u0669]/g, function (d) { return String(d.charCodeAt(0) - 0x0660); });
  }

  function validate(el) {
    var name = el.name;
    var v = (el.value || '').trim();
    var hasValue = v.length > 0;

    if (name === 'full_name') {
      if (!hasValue) return ['idle'];
      if (v.length < 3) return ['bad', 'نام و نام خانوادگی باید حداقل ۳ حرف باشد.'];
      if (!/\s/.test(v)) return ['bad', 'نام و نام خانوادگی را کامل بنویس (نام + نام خانوادگی).'];
      return ['ok', 'خوب است.'];
    }

    if (name === 'username') {
      if (!hasValue) return ['idle'];
      if (/[^a-zA-Z0-9_.]/.test(v)) return ['bad', 'فقط حروف انگلیسی، عدد، نقطه و زیرخط مجاز است.'];
      if (v.length < 4) return ['bad', 'حداقل ۴ کاراکتر لازم است.'];
      if (v.length > 30) return ['bad', 'حداکثر ۳۰ کاراکتر مجاز است.'];
      if (!EMAIL_LIKE.test(v)) return ['bad', 'نام کاربری معتبر نیست.'];
      return ['ok', 'این نام کاربری قابل استفاده است.'];
    }

    if (name === 'phone') {
      if (!hasValue) return ['idle'];
      var p = toLatinDigits(v).replace(/[\s-()]/g, '');
      if (!MOBILE_DIGITS.test(p)) return ['bad', 'فقط عدد بنویس؛ مثلاً 09123456789'];
      if (p.length !== 11) return ['bad', 'شمارهٔ موبایل باید ۱۱ رقم باشد.'];
      if (!PHONE.test(p)) return ['bad', 'شماره باید با ۰۹ شروع شود.'];
      return ['ok', 'شماره درست است.'];
    }

    if (name === 'password') {
      var meter = fieldOf(el) ? fieldOf(el).querySelector('[data-meter]') : null;
      if (meter) meter.hidden = !hasValue;
      if (!hasValue) { if (meter) meter.hidden = true; return ['idle']; }

      var score = 0;
      if (v.length >= 8) score++;
      if (v.length >= 12) score++;
      if (/[A-Za-z]/.test(v) && /\d/.test(v)) score++;
      if (/[^A-Za-z0-9]/.test(v)) score++;
      if (meter) meter.dataset.level = String(Math.min(4, Math.max(1, score)));

      if (v.length < 8) return ['bad', 'گذرواژه باید حداقل ۸ کاراکتر باشد.'];
      if (!/[A-Za-z]/.test(v) || !/\d/.test(v)) return ['bad', 'ترکیبی از حرف و عدد داشته باشد.'];

      // هم‌زمان فیلد تکرار را دوباره بسنج
      var p2 = document.getElementById('password2');
      if (p2 && p2.value) check(p2);

      return ['ok', score >= 3 ? 'گذرواژهٔ خوبی است.' : 'قابل قبول است؛ می‌توانی قوی‌ترش کنی.'];
    }

    if (name === 'password2') {
      if (!hasValue) return ['idle'];
      var p1 = document.getElementById('password');
      if (p1 && p1.value && v !== p1.value) return ['bad', 'با گذرواژهٔ بالا یکی نیست.'];
      if (v.length < 8) return ['bad', 'حداقل ۸ کاراکتر باشد.'];
      return ['ok', 'مطابقت دارد.'];
    }

    return ['idle'];
  }

  /* پیام خطا را فقط بعد از دست‌زدن کاربر نشان می‌دهیم */
  function check(el, force) {
    if (!el || !el.name) return true;
    var r = validate(el);
    var touched = el.dataset.touched === '1' || force;
    if (!touched) return r[0] !== 'bad';
    if (r[0] === 'idle') { setState(el, 'idle'); return true; }
    setState(el, r[0], r[1]);
    return r[0] !== 'bad';
  }

  /* ---------- اتصال ---------- */
  function bind(form) {
    if (!form || form.dataset.authBound) return;
    form.dataset.authBound = '1';

    form.querySelectorAll('.af-input').forEach(function (el) {
      if (!el.name) return;

      el.addEventListener('input', function () {
        el.dataset.touched = '1';
        check(el);
      });
      el.addEventListener('blur', function () {
        if ((el.value || '').length) el.dataset.touched = '1';
        check(el);
      });
      // فیلد عددی: تبدیل خودکار ارقام فارسی/عربی
      if (el.name === 'phone') {
        el.addEventListener('input', function () {
          var start = el.selectionStart;
          var fixed = toLatinDigits(el.value).replace(/[^\d]/g, '');
          if (fixed !== el.value) {
            el.value = fixed.slice(0, 11);
            try { el.setSelectionRange(start, start); } catch (e) {}
          }
        });
      }
      // نام کاربری: جلوگیری از فاصله و حروف فارسی
      if (el.name === 'username') {
        el.addEventListener('input', function () {
          var cleaned = el.value.replace(/[^a-zA-Z0-9_.]/g, '');
          if (cleaned !== el.value) el.value = cleaned;
        });
      }
    });

    form.addEventListener('submit', function (e) {
      var bad = null;
      form.querySelectorAll('.af-input').forEach(function (el) {
        if (!el.name) return;
        el.dataset.touched = '1';
        if (!check(el, true) && !bad) bad = el;
      });
      if (bad) {
        e.preventDefault();
        bad.focus();
        var f = fieldOf(bad);
        if (f) f.scrollIntoView({ block: 'center', behavior: 'smooth' });
      }
    });
  }

  /* ---------- چشم گذرواژه ---------- */
  document.querySelectorAll('[data-eye]').forEach(function (btn) {
    var input = document.getElementById(btn.getAttribute('data-eye'));
    if (!input) return;
    btn.addEventListener('click', function () {
      var show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      btn.classList.toggle('on', show);
      btn.setAttribute('aria-pressed', show ? 'true' : 'false');
      btn.setAttribute('aria-label', show ? 'پنهان‌کردن گذرواژه' : 'نمایش گذرواژه');
      input.focus();
    });
  });

  /* ---------- شمارش معکوس قفل ورود ---------- */
  var cd = document.querySelector('[data-countdown]');
  if (cd) {
    var left = parseInt(cd.getAttribute('data-countdown'), 10) || 0;
    var btn = document.querySelector('.auth-submit');
    cd.classList.add('show');
    function tick() {
      if (left <= 0) {
        if (btn) btn.disabled = false;
        cd.classList.remove('show');
        return;
      }
      var m = Math.floor(left / 60), s = left % 60;
      cd.textContent = 'برای امنیت، ' + (m > 0 ? m + ' دقیقه و ' : '') + s + ' ثانیه صبر کن.';
      left--;
      setTimeout(tick, 1000);
    }
    tick();
  }

  /* ---------- راه‌اندازی ---------- */
  bind(document.getElementById('loginForm'));
  bind(document.getElementById('regForm'));

  // اگر سرور خطا برگرداند، اولین فیلد مشکل‌دار را نشان بده
  var alertBox = document.querySelector('.auth-alert');
  if (alertBox) {
    var first = document.querySelector('.af-input');
    if (first) first.focus({ preventScroll: true });
  }
})();
