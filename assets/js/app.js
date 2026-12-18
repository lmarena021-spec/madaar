/* =================================================================
   مَدار · core JS — toast, reveal, modal, api, helpers
   ================================================================= */
(() => {
  'use strict';

  /* ---------- CSRF ---------- */
  const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';
  window.MADAR = { csrf: CSRF };

  /* ---------- Latin digits, consistent in all visible UI text ---------- */
  const DIGIT_MAP = {'۰':'0','۱':'1','۲':'2','۳':'3','۴':'4','۵':'5','۶':'6','۷':'7','۸':'8','۹':'9','٠':'0','١':'1','٢':'2','٣':'3','٤':'4','٥':'5','٦':'6','٧':'7','٨':'8','٩':'9'};
  const LOCAL_NUMERALS = /[۰-۹٠-٩٪]/;
  const normalizeDigits = value => String(value).replace(/[۰-۹٠-٩]/g, digit => DIGIT_MAP[digit]).replace(/٪/g, '%');
  // Keep the legacy global name so existing page scripts all get the same behavior.
  window.faNum = window.enNum = normalizeDigits;

  const skipDigitText = node => {
    const parent = node?.parentElement;
    return !parent || !!parent.closest('script,style,noscript,textarea,[contenteditable]:not([contenteditable="false"])');
  };
  const normalizeTextNode = node => {
    if (node?.nodeType !== Node.TEXT_NODE || skipDigitText(node) || !LOCAL_NUMERALS.test(node.nodeValue || '')) return;
    node.nodeValue = normalizeDigits(node.nodeValue);
  };
  const DISPLAY_DIGIT_ATTRS = ['title','placeholder','aria-label','alt','data-tip','data-tooltip'];
  const normalizeDisplayAttrs = element => {
    if (!element || element.nodeType !== Node.ELEMENT_NODE) return;
    for (const attr of DISPLAY_DIGIT_ATTRS) {
      const value = element.getAttribute(attr);
      if (value && LOCAL_NUMERALS.test(value)) element.setAttribute(attr, normalizeDigits(value));
    }
    if (element.matches('input[type="button"],input[type="submit"],input[type="reset"]')) {
      const value = element.getAttribute('value');
      if (value && LOCAL_NUMERALS.test(value)) element.setAttribute('value', normalizeDigits(value));
    }
  };
  const normalizeDigitTree = root => {
    if (!root) return;
    if (root.nodeType === Node.TEXT_NODE) { normalizeTextNode(root); return; }
    if (root.nodeType === Node.ELEMENT_NODE) {
      if (root.matches('script,style,noscript,textarea,[contenteditable]:not([contenteditable="false"])')) return;
      normalizeDisplayAttrs(root);
    }
    const walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, {
      acceptNode: node => skipDigitText(node) ? NodeFilter.FILTER_REJECT : NodeFilter.FILTER_ACCEPT
    });
    let node;
    while ((node = walker.nextNode())) normalizeTextNode(node);
    if (root.querySelectorAll) root.querySelectorAll('[title],[placeholder],[aria-label],[alt],[data-tip],[data-tooltip],input[type="button"],input[type="submit"],input[type="reset"]').forEach(normalizeDisplayAttrs);
  };
  normalizeDigitTree(document.body);
  if ('MutationObserver' in window && document.body) {
    const digitObserver = new MutationObserver(records => {
      for (const record of records) {
        if (record.type === 'characterData') normalizeTextNode(record.target);
        else if (record.type === 'attributes') normalizeDisplayAttrs(record.target);
        else record.addedNodes.forEach(normalizeDigitTree);
      }
    });
    digitObserver.observe(document.body, {subtree:true, childList:true, characterData:true, attributes:true, attributeFilter:[...DISPLAY_DIGIT_ATTRS,'value']});
  }

  /* ---------- Toast ---------- */
  const ICONS = {
    success: '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6L9 17l-5-5"/></svg>',
    error:   '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round"><path d="M18 6L6 18M6 6l12 12"/></svg>',
    info:    '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"><path d="M12 16v-5M12 8h.01"/></svg>'
  };
  window.toast = (msg, type = 'success', ms = 3200) => {
    const wrap = document.getElementById('toast-wrap');
    if (!wrap) return;

    // پیام باید به کاربر صفحه‌خوان هم برسد (WCAG 4.1.3 — Status Messages)
    if (!wrap.hasAttribute('role')) {
      wrap.setAttribute('role', 'status');
      wrap.setAttribute('aria-live', 'polite');
      wrap.setAttribute('aria-atomic', 'false');
    }

    const el = document.createElement('div');
    el.className = `toast ${type}`;
    if (type === 'error') el.setAttribute('role', 'alert');
    el.innerHTML = `<span class="t-ico" aria-hidden="true">${ICONS[type] || ICONS.info}</span><span>${msg}</span>`;
    wrap.appendChild(el);

    // مکث روی پیام: کاربری که می‌خواهد بخواند، با گذشتن ماوس از دستش ندهد
    let timer = null;
    const dismiss = () => {
      clearTimeout(timer);
      el.style.transition = '.3s';
      el.style.opacity = '0';
      el.style.transform = 'translateY(10px)';
      setTimeout(() => el.remove(), 300);
    };
    const arm = () => { clearTimeout(timer); timer = setTimeout(dismiss, ms); };
    el.addEventListener('mouseenter', () => clearTimeout(timer));
    el.addEventListener('mouseleave', arm);
    el.addEventListener('focusin', () => clearTimeout(timer));
    el.addEventListener('focusout', arm);
    arm();

    // بستن با کلیک — بدون نیاز به صبر کردن
    el.style.cursor = 'pointer';
    el.setAttribute('title', 'برای بستن کلیک کن');
    el.addEventListener('click', dismiss);

    // حداکثر ۳ پیام هم‌زمان؛ بیشتر از آن نویز است
    const all = wrap.querySelectorAll('.toast');
    if (all.length > 3) all[all.length - 4]?.remove();
  };

  /* ---------- حفظ موقعیت اسکرول بین صفحات ----------
     مشکل: از لیست دانش‌آموزان وارد پروفایل می‌شوی، برمی‌گردی، از اول لیست.
     کاربر مجبور است دوباره اسکرول کند. مرورگر این کار را برای back/forward
     انجام می‌دهد، ولی نه با لینک‌های معمولی؛ دستی انجامش می‌دهیم. */
  (() => {
    const KEY = 'madar:scroll:' + location.pathname + location.search;
    let restored = false;

    const save = () => {
      try { sessionStorage.setItem(KEY, String(Math.round(window.scrollY))); } catch (e) {}
    };

    // فقط وقتی برگشتیم (از حافظهٔ مرورگر) بازگردانی کن
    try {
      const saved = sessionStorage.getItem(KEY);
      if (saved && Number(saved) > 120) {
        // صبر برای چیدمان، بعد پرش
        requestAnimationFrame(() => {
          window.scrollTo({ top: Number(saved), behavior: 'instant' in window ? 'instant' : 'auto' });
          restored = true;
        });
      }
    } catch (e) {}

    if ('scrollRestoration' in history) history.scrollRestoration = 'manual';
    window.addEventListener('pagehide', save);
    document.addEventListener('visibilitychange', () => { if (document.hidden) save(); });
  })();

  /* ---------- Reveal on scroll ---------- */
  const revealEls = document.querySelectorAll('.reveal');
  if (revealEls.length) {
    if ('IntersectionObserver' in window) {
      const io = new IntersectionObserver((entries) => {
        entries.forEach(en => { if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); } });
      }, { threshold: 0.08, rootMargin: '0px 0px -30px 0px' });
      revealEls.forEach(el => io.observe(el));
      // ایمنی: اگر تا ۱.۵ ثانیه چیزی نمایان نشد، همه را نمایش بده (جلوگیری از محتوای نامرئی)
      setTimeout(() => { revealEls.forEach(el => el.classList.add('in')); }, 1500);
    } else {
      revealEls.forEach(el => el.classList.add('in'));
    }
  }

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

  /* ---------- Accessible, nested-safe modal manager ---------- */
  const modalFocusableSelector = [
    'a[href]', 'area[href]', 'button:not([disabled]):not([hidden])',
    'input:not([disabled]):not([type="hidden"]):not([hidden])',
    'select:not([disabled]):not([hidden])', 'textarea:not([disabled]):not([hidden])',
    '[tabindex]:not([tabindex="-1"])'
  ].join(',');
  let bodyOverflowBeforeModal = null;

  function modalDialog(modal) {
    const dialog = modal?.querySelector('[role="dialog"], .modal');
    if (!dialog) return null;
    dialog.setAttribute('role', 'dialog');
    dialog.setAttribute('aria-modal', 'true');
    if (!dialog.hasAttribute('tabindex')) dialog.setAttribute('tabindex', '-1');
    return dialog;
  }
  function modalFocusables(modal) {
    return [...(modal?.querySelectorAll(modalFocusableSelector) || [])]
      .filter(el => !el.closest('[hidden],[aria-hidden="true"]') && el.getClientRects().length > 0);
  }
  function focusModal(modal, preferred = null) {
    const dialog = modalDialog(modal);
    const focusables = modalFocusables(modal);
    const autofocus = modal.querySelector('[data-modal-autofocus]');
    const target = preferred && modal.contains(preferred) ? preferred
      : (autofocus && focusables.includes(autofocus) ? autofocus : focusables[0])
        || dialog;
    if (!target) return;
    try { target.focus({preventScroll:true}); } catch (_) { target.focus(); }
  }

  document.querySelectorAll('.modal-backdrop').forEach(modal => {
    modalDialog(modal);
    if (!modal.classList.contains('open')) modal.setAttribute('aria-hidden', 'true');
  });

  window.openModal = (id) => {
    const modal = document.getElementById(id);
    if (!modal) return;
    if (!modal.classList.contains('open')) {
      const openModals = [...document.querySelectorAll('.modal-backdrop.open')];
      const openCount = openModals.length;
      if (!openCount) bodyOverflowBeforeModal = document.body.style.overflow;
      else openModals[openCount - 1].setAttribute('aria-hidden', 'true');
      modal.__returnFocus = document.activeElement;
      // Move fixed dialogs out of scrolling/animated page layers so the viewport
      // (not an ancestor's overflow or transform) owns their positioning.
      if (modal.parentNode && modal.parentNode !== document.body) {
        modal.__originPlaceholder = document.createComment(`modal:${id}`);
        modal.parentNode.insertBefore(modal.__originPlaceholder, modal);
        document.body.appendChild(modal);
      }
      modal.setAttribute('aria-hidden', 'false');
      modal.style.zIndex = String(1000 + openCount * 2);
      modalDialog(modal);
      modal.classList.add('open');
      document.body.style.overflow = 'hidden';
      requestAnimationFrame(() => {
        if (modal.classList.contains('open') && !modal.contains(document.activeElement)) focusModal(modal);
      });
    }
  };
  window.closeModal = (el) => {
    const modal = el?.closest ? el.closest('.modal-backdrop') : document.getElementById(el);
    if (!modal || !modal.classList.contains('open')) return;
    modal.classList.remove('open');
    modal.setAttribute('aria-hidden', 'true');
    modal.style.removeProperty('z-index');
    if (modal.__originPlaceholder?.parentNode) {
      modal.__originPlaceholder.parentNode.insertBefore(modal, modal.__originPlaceholder);
      modal.__originPlaceholder.remove();
      delete modal.__originPlaceholder;
    }
    const openModals = [...document.querySelectorAll('.modal-backdrop.open')];
    if (openModals.length) {
      document.body.style.overflow = 'hidden';
      const topModal = openModals[openModals.length - 1];
      topModal.setAttribute('aria-hidden', 'false');
      if (modal.__returnFocus && topModal.contains(modal.__returnFocus)) focusModal(topModal, modal.__returnFocus);
      else focusModal(topModal);
      return;
    }
    document.body.style.overflow = bodyOverflowBeforeModal ?? '';
    bodyOverflowBeforeModal = null;
    if (modal.__returnFocus?.isConnected) {
      try { modal.__returnFocus.focus({preventScroll:true}); } catch (_) { modal.__returnFocus.focus(); }
    }
  };
  document.addEventListener('click', (e) => {
    if (e.target.classList?.contains('modal-backdrop')) closeModal(e.target);
    const opener = e.target.closest('[data-modal]');
    if (opener) { e.preventDefault(); openModal(opener.dataset.modal); }
    const closer = e.target.closest('[data-close]');
    if (closer) { e.preventDefault(); closeModal(closer); }
  });
  document.addEventListener('keydown', (e) => {
    const openModals = [...document.querySelectorAll('.modal-backdrop.open')];
    if (!openModals.length) return;
    const topModal = openModals[openModals.length - 1];
    if (e.key === 'Escape') {
      e.preventDefault(); closeModal(topModal); return;
    }
    if (e.key !== 'Tab') return;
    const focusables = modalFocusables(topModal);
    if (!focusables.length) { e.preventDefault(); focusModal(topModal); return; }
    const first = focusables[0], last = focusables[focusables.length - 1];
    if (e.shiftKey && (document.activeElement === first || !topModal.contains(document.activeElement))) {
      e.preventDefault(); last.focus();
    } else if (!e.shiftKey && (document.activeElement === last || !topModal.contains(document.activeElement))) {
      e.preventDefault(); first.focus();
    }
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

  /* ---------- shared tooltip portal: escape card/sidebar clipping ---------- */
  (() => {
    if (!document.body || document.getElementById('madarTooltip')) return;

    const tooltip = document.createElement('div');
    tooltip.id = 'madarTooltip';
    tooltip.className = 'madar-tooltip';
    tooltip.setAttribute('role', 'tooltip');
    tooltip.hidden = true;
    document.body.appendChild(tooltip);
    document.body.classList.add('madar-tooltips-ready');

    const selector = '[data-tip], [data-tooltip]';
    const titles = new WeakMap();
    let activeTarget = null;
    let pointerTarget = null;
    let focusedTarget = null;
    let previousDescription = '';
    let showTimer = 0;

    function labelFor(el) {
      if (!(el instanceof Element)) return '';
      const sidebar = el.closest('.sidebar');
      if (sidebar && el.matches('.side-link[data-tooltip]')) {
        if (!sidebar.classList.contains('collapsed') || !window.matchMedia('(min-width: 861px)').matches) return '';
      }
      return (el.getAttribute('data-tip') || el.getAttribute('data-tooltip') || '').trim();
    }

    function restoreTitle(el) {
      if (!el || !titles.has(el)) return;
      const title = titles.get(el);
      titles.delete(el);
      if (title !== null && !el.hasAttribute('title')) el.setAttribute('title', title);
    }

    function suppressTitle(el) {
      if (!el || !el.hasAttribute('title') || titles.has(el)) return;
      titles.set(el, el.getAttribute('title'));
      el.removeAttribute('title');
    }

    function place() {
      if (!activeTarget || tooltip.hidden) return;
      const text = labelFor(activeTarget);
      if (!text || !activeTarget.isConnected) { hide(); return; }
      tooltip.textContent = text;

      const rect = activeTarget.getBoundingClientRect();
      if (rect.bottom < 0 || rect.top > innerHeight || rect.right < 0 || rect.left > innerWidth) { hide(); return; }

      tooltip.style.maxWidth = Math.max(0, Math.min(340, innerWidth - 20)) + 'px';
      tooltip.style.left = '0px';
      tooltip.style.top = '0px';
      tooltip.hidden = false;
      const box = tooltip.getBoundingClientRect();
      const margin = 8;
      const centerX = rect.left + rect.width / 2;
      const isCollapsedSideLink = activeTarget.matches('.side-link[data-tooltip]') && activeTarget.closest('.sidebar.collapsed');
      let placement = 'top';
      let left;
      let top;
      if (isCollapsedSideLink) {
        placement = 'left';
        left = Math.max(margin, rect.left - box.width - 12);
        top = Math.max(margin, Math.min(innerHeight - box.height - margin, rect.top + (rect.height - box.height) / 2));
      } else {
        left = Math.max(margin, Math.min(innerWidth - box.width - margin, centerX - box.width / 2));
        const topCandidate = rect.top - box.height - 10;
        const bottomCandidate = rect.bottom + 10;
        top = topCandidate;
        if (topCandidate < margin && bottomCandidate + box.height <= innerHeight - margin) {
          placement = 'bottom';
          top = bottomCandidate;
        } else {
          top = Math.max(margin, Math.min(innerHeight - box.height - margin, topCandidate));
        }
      }
      tooltip.dataset.placement = placement;
      tooltip.style.left = left + 'px';
      tooltip.style.top = top + 'px';
    }

    function hide() {
      clearTimeout(showTimer);
      showTimer = 0;
      if (activeTarget) {
        const current = (activeTarget.getAttribute('aria-describedby') || '').split(/\s+/).filter(Boolean);
        const kept = current.filter(id => id !== tooltip.id);
        if (previousDescription.split(/\s+/).filter(Boolean).includes(tooltip.id)) kept.push(tooltip.id);
        if (kept.length) activeTarget.setAttribute('aria-describedby', [...new Set(kept)].join(' '));
        else activeTarget.removeAttribute('aria-describedby');
      }
      activeTarget = null;
      previousDescription = '';
      tooltip.hidden = true;
      tooltip.removeAttribute('data-placement');
    }

    function show(el, delay) {
      const label = labelFor(el);
      if (!label) { hide(); return; }
      clearTimeout(showTimer);
      if (activeTarget && activeTarget !== el) hide();
      const render = () => {
        showTimer = 0;
        if (!el.isConnected || labelFor(el) !== label) return;
        if (activeTarget !== el) {
          hide();
          activeTarget = el;
          previousDescription = el.getAttribute('aria-describedby') || '';
          const ids = previousDescription.split(/\s+/).filter(Boolean);
          if (!ids.includes(tooltip.id)) ids.push(tooltip.id);
          el.setAttribute('aria-describedby', ids.join(' '));
        }
        tooltip.textContent = label;
        tooltip.hidden = false;
        place();
      };
      if (delay > 0) showTimer = window.setTimeout(render, delay);
      else render();
    }

    document.addEventListener('pointerover', event => {
      if (event.pointerType === 'touch') return;
      const el = event.target instanceof Element ? event.target.closest(selector) : null;
      if (!el || el.contains(event.relatedTarget)) return;
      if (pointerTarget && pointerTarget !== el) restoreTitle(pointerTarget);
      pointerTarget = el;
      suppressTitle(el);
      show(el, 280);
    });

    document.addEventListener('pointerout', event => {
      if (event.pointerType === 'touch') return;
      const el = event.target instanceof Element ? event.target.closest(selector) : null;
      if (!el || el.contains(event.relatedTarget)) return;
      if (pointerTarget === el) { restoreTitle(el); pointerTarget = null; }
      if (activeTarget === el && focusedTarget !== el) hide();
      else if (showTimer && focusedTarget !== el) { clearTimeout(showTimer); showTimer = 0; }
    });

    document.addEventListener('focusin', event => {
      const el = event.target instanceof Element ? event.target.closest(selector) : null;
      if (!el) return;
      focusedTarget = el;
      show(el, 70);
    });

    document.addEventListener('focusout', event => {
      const el = event.target instanceof Element ? event.target.closest(selector) : null;
      if (!el || el.contains(event.relatedTarget)) return;
      if (focusedTarget === el) focusedTarget = null;
      if (pointerTarget !== el) hide();
    });

    document.addEventListener('pointerdown', hide, true);
    document.addEventListener('click', hide, true);
    document.addEventListener('scroll', place, { capture: true, passive: true });
    window.addEventListener('resize', place, { passive: true });
    window.addEventListener('blur', () => {
      restoreTitle(pointerTarget);
      pointerTarget = null;
      focusedTarget = null;
      hide();
    });
    document.addEventListener('keydown', event => {
      if (event.key === 'Escape' && activeTarget) hide();
    });
  })();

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
      toast('اعلان‌های وب‌اپ فعال شد', 'success');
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

  // هر ۱۵ ثانیه — قبلاً هر ۲ ثانیه بود با اینکه کامنت «۶۰ ثانیه» می‌گفت.
  // ۳۰ درخواست در دقیقه به ازای هر تبِ باز، و هر کدام یک اتصال MySQL می‌گرفت.
  // یک اعلان که ۱۵ ثانیه دیر برسد هیچ فرقی با ۲ ثانیه ندارد، ولی بار
  // سرور ۷.۵ برابر کمتر می‌شود.
  const NOTIF_EVERY_MS = 15000;

  // پایش فقط وقتی تب دیده می‌شود. تب پنهان (یا ۱۰ تب باز) نباید دیتابیس را بکوبد.
  function notifLoop() {
    if (document.hidden) return;
    pollNotifications();
  }

  window.addEventListener('load', () => {
    setTimeout(notifLoop, 2500);
    setInterval(notifLoop, NOTIF_EVERY_MS);
  });

  // وقتی صفحه دوباره visible می‌شود، یک بار تازه‌سازی کن
  document.addEventListener('visibilitychange', () => {
    if (!document.hidden) setTimeout(notifLoop, 800);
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
