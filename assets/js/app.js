/* =================================================================
   مَدار · core JS — toast, reveal, modal, api, helpers
   ================================================================= */
(() => {
  'use strict';

  /* ---------- CSRF ---------- */
  const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';
  window.MADAR = { csrf: CSRF };

  /* ---------- Persian digits ---------- */
  const FA = ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'];
  window.faNum = (n) => String(n).replace(/\d/g, d => FA[d]);

  /* ---------- Toast ---------- */
  const ICONS = {
    success: '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6L9 17l-5-5"/></svg>',
    error:   '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round"><path d="M18 6L6 18M6 6l12 12"/></svg>',
    info:    '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"><path d="M12 16v-5M12 8h.01"/></svg>'
  };
  window.toast = (msg, type = 'success', ms = 3200, action = null) => {
    const wrap = document.getElementById('toast-wrap');
    if (!wrap) return;
    const el = document.createElement('div');
    el.className = `toast ${type}${action ? ' has-action' : ''}`;
    el.innerHTML = `<span class="t-ico">${ICONS[type] || ICONS.info}</span><span class="t-msg">${msg}</span>`;
    let timer = null;
    const close = () => {
      clearTimeout(timer);
      el.style.transition = '.22s'; el.style.opacity = '0'; el.style.transform = 'translateY(10px)';
      setTimeout(() => el.remove(), 240);
    };
    if (action) {
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 't-act';
      btn.textContent = action.label;
      btn.addEventListener('click', () => { close(); action.run(); });
      el.appendChild(btn);
      ms = Math.max(ms, 7000);
    }
    wrap.appendChild(el);
    timer = setTimeout(close, ms);
    return el;
  };

  /* ---------- Non-blocking confirm (replaces window.confirm) ---------- */
  window.askConfirm = (message, okLabel = 'تأیید', { danger = true } = {}) => new Promise((resolve) => {
    const wrap = document.getElementById('toast-wrap');
    let done = false;
    const finish = (v) => { if (done) return; done = true; el.remove(); document.removeEventListener('keydown', onKey, true); resolve(v); };
    const el = document.createElement('div');
    el.className = 'confirm-card';
    el.innerHTML = `<div class="cc-msg">${message}</div>
      <div class="cc-row"><button type="button" class="btn btn-ghost btn-sm cc-no">انصراف</button>
      <button type="button" class="btn btn-sm cc-yes ${danger ? 'btn-danger' : 'btn-gold'}">${okLabel}</button></div>`;
    const onKey = (e) => {
      if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); finish(false); }
      else if (e.key === 'Enter') { e.preventDefault(); e.stopPropagation(); finish(true); }
    };
    el.querySelector('.cc-yes').addEventListener('click', () => finish(true));
    el.querySelector('.cc-no').addEventListener('click', () => finish(false));
    document.addEventListener('keydown', onKey, true);
    (wrap || document.body).appendChild(el);
    setTimeout(() => el.querySelector('.cc-yes')?.focus(), 30);
  });

  /* ---------- Reveal ----------
     حذف شد: کلاس .reveal در CSS دیگر opacity:0 ندارد، پس محتوا
     از همان فریم اول دیده می‌شود. (قبلاً هر ناوبری یک fade-up 0.7s +
     تأخیر پله‌ای داشت که محتوا را لحظه‌ای نامرئی می‌کرد.) */

  /* ---------- Sticky nav ---------- */
  const nav = document.querySelector('.site-nav');
  if (nav) {
    const onScroll = () => nav.classList.toggle('scrolled', window.scrollY > 20);
    onScroll(); window.addEventListener('scroll', onScroll, { passive: true });
  }
  const navToggle = document.querySelector('.nav-toggle');
  const navLinks = document.querySelector('.nav-links');
  navToggle?.addEventListener('click', () => navLinks.classList.toggle('open'));
  navLinks?.querySelectorAll('a').forEach(a => a.addEventListener('click', () => navLinks.classList.remove('open')));

  /* ---------- Animated counters ---------- */
  const counters = document.querySelectorAll('[data-count]');
  if (counters.length) {
    const cio = new IntersectionObserver((entries) => {
      entries.forEach(en => {
        if (!en.isIntersecting) return;
        const el = en.target, target = parseFloat(el.dataset.count), suf = el.dataset.suffix || '';
        const pre = el.dataset.prefix || '';
        let cur = 0; const step = target / 45;
        const tick = () => {
          cur += step;
          if (cur >= target) { el.textContent = pre + faNum(target) + suf; }
          else { el.textContent = pre + faNum(Math.floor(cur)) + suf; requestAnimationFrame(tick); }
        };
        tick(); cio.unobserve(el);
      });
    }, { threshold: 0.5 });
    counters.forEach(c => cio.observe(c));
  }

  /* ---------- Modal (with focus trap + focus restore) ---------- */
  let lastFocus = null;
  const FOCUSABLE = 'a[href],button:not([disabled]),input:not([type=hidden]),select,textarea,[tabindex]:not([tabindex="-1"])';

  window.openModal = (id) => {
    const m = document.getElementById(id);
    if (!m) return;
    lastFocus = document.activeElement;
    m.classList.add('open');
    m.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden';
    // فوکوس باید بعد از پایان transition انجام شود: تا وقتی
    // visibility از hidden به visible نرسیده، focus() بی‌اثر است و
    // مشاور مجبور می‌شد خودش روی فیلد کلیک کند.
    const target = () => m.querySelector('[data-autofocus]') || m.querySelector(FOCUSABLE);
    const grab = () => {
      const t = target();
      if (t && document.activeElement !== t) { try { t.focus({ preventScroll: true }); } catch (_) { t.focus(); } }
      if (t && t.select && t.tagName === 'INPUT' && !t.value) { /* caret at start, like a fresh form */ }
    };
    // فوکوس را هرچه زودتر بچسبان و تا وقتی نگرفته، در هر فریم دوباره تلاش کن
    const t0 = performance.now();
    const attempt = () => {
      grab();
      if (document.activeElement !== target() && performance.now() - t0 < 700) requestAnimationFrame(attempt);
    };
    requestAnimationFrame(grab);
    requestAnimationFrame(attempt);
  };
  window.closeModal = (el) => {
    const m = el?.closest ? el.closest('.modal-backdrop') : document.getElementById(el);
    if (!m) return;
    m.classList.remove('open');
    m.setAttribute('aria-hidden', 'true');
    document.body.style.overflow = '';
    if (lastFocus && document.contains(lastFocus)) { try { lastFocus.focus(); } catch (_) {} }
    lastFocus = null;
  };

  // Tab / Shift+Tab cycle inside the open dialog
  document.addEventListener('keydown', (e) => {
    if (e.key !== 'Tab') return;
    const open = document.querySelector('.modal-backdrop.open');
    if (!open) return;
    const items = [...open.querySelectorAll(FOCUSABLE)].filter(el => el.offsetParent !== null);
    if (!items.length) return;
    const first = items[0], last = items[items.length - 1];
    if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
    else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
  });
  document.addEventListener('click', (e) => {
    if (e.target.classList?.contains('modal-backdrop')) closeModal(e.target);
    const opener = e.target.closest('[data-modal]');
    if (opener) { e.preventDefault(); openModal(opener.dataset.modal); }
    const closer = e.target.closest('[data-close]');
    if (closer) { e.preventDefault(); closeModal(closer); }
  });
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') document.querySelectorAll('.modal-backdrop.open').forEach(m => closeModal(m));
  });

  /* ---------- API helper ---------- */
  window.api = async (url, { method = 'GET', body = null, json = true } = {}) => {
    const opts = { method, headers: { 'X-CSRF-Token': CSRF } };
    if (body) {
      if (body instanceof FormData) { opts.body = body; }
      else { opts.headers['Content-Type'] = 'application/json'; opts.body = JSON.stringify(body); }
    }
    const res = await fetch(url, opts);
    let data = null;
    try { data = await res.json(); } catch (_) {}
    if (!res.ok) throw (data || { ok: false, error: 'خطای ارتباط با سرور (' + res.status + ')' });
    return data;
  };

  /* ---------- password toggle ---------- */
  document.addEventListener('click', (e) => {
    const t = e.target.closest('[data-toggle-pass]');
    if (!t) return;
    const input = document.getElementById(t.dataset.togglePass);
    if (input) {
      const show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      t.classList.toggle('showing', show);
    }
  });

  /* ---------- form loading state ---------- */
  document.querySelectorAll('form[data-loading]').forEach(f => {
    f.addEventListener('submit', () => {
      const btn = f.querySelector('button[type="submit"]');
      if (btn) { btn.disabled = true; btn.dataset.label = btn.innerHTML; btn.innerHTML = '<span class="spinner"></span>'; }
    });
  });

  /* ---------- register SW + periodic sync ---------- */
  if ('serviceWorker' in navigator) {
    window.addEventListener('load', async () => {
      try {
        const reg = await navigator.serviceWorker.register(
          document.querySelector('meta[name="sw-url"]')?.content || './sw.js'
        );
        // ثبت Periodic Background Sync (Chrome Android)
        if ('periodicSync' in reg) {
          const status = await navigator.permissions.query({ name: 'periodic-background-sync' }).catch(()=>null);
          if (status && status.state === 'granted') {
            try {
              await reg.periodicSync.register('madar-notif-check', { minInterval: 60 * 60 * 1000 }); // هر ۱ ساعت
            } catch (_) {}
          }
        }
      } catch (_) {}
    });
  }

  /* ---------- online/offline indicator ---------- */
  const updateNet = () => {
    if (!navigator.onLine) toast('اتصال اینترنت قطع شد — حالت آفلاین', 'info', 2600);
  };
  window.addEventListener('offline', updateNet);
  window.addEventListener('online', () => toast('دوباره آنلاین شدید', 'success', 2000));
})();

/* ---------- PWA Push Notifications — polling + display ---------- */
(() => {
  const canNotify = () => 'Notification' in window && 'serviceWorker' in navigator;

  async function showPushNotification(n) {
    if (!canNotify() || Notification.permission !== 'granted') return;
    const key = 'madar_notif_shown_' + n.id;
    if (localStorage.getItem(key)) return;
    localStorage.setItem(key, '1');
    const reg = await navigator.serviceWorker.ready.catch(() => null);
    const title = n.title || 'مَدار';
    const opts = {
      body: n.body || '',
      icon: window.MADAR_ICON || '/assets/icons/icon-192.png',
      badge: window.MADAR_BADGE || '/assets/icons/favicon-64.png',
      data: { url: n.link || '/student/dashboard.php' },
      tag: 'madar-' + n.id,
      renotify: true,
      requireInteraction: n.type === 'calendar' || n.type === 'warning',
      dir: 'rtl',
      lang: 'fa'
    };
    try {
      if (reg?.showNotification) await reg.showNotification(title, opts);
      else new Notification(title, opts);
    } catch (_) {}
  }

  window.requestMadarNotifications = async () => {
    if (!canNotify()) {
      toast('مرورگر این دستگاه اعلان وب‌اپ را پشتیبانی نمی‌کند', 'error');
      return false;
    }
    const perm = await Notification.requestPermission();
    if (perm === 'granted') {
      toast('اعلان‌های وب‌اپ فعال شد ' + MI('bell',15), 'success');
      document.querySelectorAll('[data-notif-enable]').forEach(b => b.closest('.notif-permission')?.remove());
      // بلافاصله یک‌بار چک کن
      pollNotifications();
      return true;
    }
    if (perm === 'denied') {
      toast('اعلان بلاک شده! از تنظیمات مرورگر/گوشی رفع بلاک کن', 'error', 5000);
    } else {
      toast('برای دریافت یادآوری، باید اجازه اعلان را فعال کنی', 'info');
    }
    return false;
  };

  document.addEventListener('click', e => {
    const b = e.target.closest('[data-notif-enable]');
    if (b) window.requestMadarNotifications();
  });

  // Polling — هر ۲ ثانیه اعلان‌های جدید رو چک کن و Push بزن
  let lastPollId = parseInt(localStorage.getItem('madar_last_poll_id') || '0');

  async function pollNotifications() {
    if (!canNotify() || Notification.permission !== 'granted' || !window.NOTIF_URL) return;
    try {
      const r = await fetch(window.NOTIF_URL);
      const d = await r.json();
      const items = (d.items || []).filter(n => !Number(n.is_read));

      // فقط اعلان‌های جدید (id بالاتر از آخرین)
      const newItems = items.filter(n => parseInt(n.id) > lastPollId);
      if (newItems.length > 0) {
        // حداکثر ۵ تا نوتیفیکیشن یک‌جا
        for (const n of newItems.slice(0, 5)) {
          await showPushNotification(n);
        }
        lastPollId = Math.max(...newItems.map(n => parseInt(n.id)));
        localStorage.setItem('madar_last_poll_id', String(lastPollId));
      }

      // آپدیت badge عدد اعلان‌ها (dot قرمز)
      const unread = items.length;
      document.querySelectorAll('#notifBtn .dot').forEach(d => d.style.display = unread > 0 ? '' : 'none');
      if (unread === 0) document.querySelectorAll('#notifBtn .dot').forEach(d => d.remove());
    } catch (_) {}
  }

  // اجرای اولیه با تأخیر ۳ ثانیه + بعد هر ۶۰ ثانیه
  window.addEventListener('load', () => {
    setTimeout(pollNotifications, 2000);
    setInterval(pollNotifications, 2000);
  });

  // وقتی صفحه دوباره visible می‌شه (مثلاً برگشت از اپ دیگه)
  document.addEventListener('visibilitychange', () => {
    if (!document.hidden) setTimeout(pollNotifications, 1000);
  });
})();

/* ---------- PWA install prompt ---------- */
(() => {
  let deferredPrompt = null;
  window.addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault(); deferredPrompt = e;
    document.querySelectorAll('[data-pwa-install]').forEach(b=>{ b.disabled=false; b.classList.add('ready'); });
  });
  window.installMadarPWA = async () => {
    if (!deferredPrompt) { toast('اگر دکمه نصب نمایش داده نشد، از منوی مرورگر گزینه نصب یا Add to Home Screen را بزن','info',4200); return false; }
    deferredPrompt.prompt();
    const choice = await deferredPrompt.userChoice.catch(()=>null);
    deferredPrompt = null;
    if (choice?.outcome === 'accepted') toast('وب‌اپ مَدار در حال نصب است','success');
    return choice?.outcome === 'accepted';
  };
  document.addEventListener('click', e=>{ if(e.target.closest('[data-pwa-install]')) window.installMadarPWA(); });
})();

/* ------------------------------------------------------------------
   محو شدن نرم هنگام رفتن به صفحهٔ بعد
   فقط برای لینک‌های داخلی و وقتی کاربر حرکت کمتر نخواسته است.
   ------------------------------------------------------------------ */
(function smoothLeave(){
  if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

  document.addEventListener('click', function (e) {
    const a = e.target.closest('a');
    if (!a) return;

    const href = a.getAttribute('href') || '';
    // لینک‌های خارجی، لنگر، دانلود و تب جدید را دست نزن
    if (!href || href.startsWith('#') || href.startsWith('mailto:') || href.startsWith('tel:')) return;
    if (a.target && a.target !== '_self') return;
    if (a.hasAttribute('download') || a.dataset.noTransition) return;
    if (e.metaKey || e.ctrlKey || e.shiftKey || e.button !== 0) return;

    const url = new URL(a.href, location.href);
    if (url.origin !== location.origin) return;

    document.body.classList.add('is-leaving');
  });

  // اگر از حافظهٔ مرورگر برگشتیم، کلاس را پاک کن
  window.addEventListener('pageshow', function () {
    document.body.classList.remove('is-leaving');
  });
})();
