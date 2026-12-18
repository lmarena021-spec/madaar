/* =============== Panel interactions + live heartbeat =============== */
(() => {
  'use strict';
  const sb = document.getElementById('sidebar');
  const shell = document.querySelector('.app-shell');
  const ov = document.querySelector('.sidebar-overlay');
  const mobileOpen = document.querySelector('[data-side-open]');
  const collapseBtn = document.getElementById('sidebarCollapse');
  const COLLAPSE_KEY = 'madaar.sidebar.collapsed';
  const isDesktop = () => window.matchMedia('(min-width: 861px)').matches;
  const setCollapsed = (collapsed, persist = true) => {
    if (!shell || !sb || !isDesktop()) return;
    shell.classList.toggle('sidebar-collapsed', collapsed);
    sb.classList.toggle('collapsed', collapsed);
    collapseBtn?.setAttribute('aria-expanded', String(!collapsed));
    collapseBtn?.setAttribute('aria-label', collapsed ? 'باز کردن نوار کناری' : 'جمع کردن نوار کناری');
    collapseBtn?.setAttribute('title', collapsed ? 'باز کردن نوار کناری' : 'جمع کردن نوار کناری');
    if (persist) { try { localStorage.setItem(COLLAPSE_KEY, collapsed ? '1' : '0'); } catch (_) {} }
  };
  try { setCollapsed(localStorage.getItem(COLLAPSE_KEY) === '1', false); } catch (_) {}
  collapseBtn?.addEventListener('click', () => setCollapsed(!shell?.classList.contains('sidebar-collapsed')));
  const open = () => { sb?.classList.add('open'); ov?.classList.add('open'); mobileOpen?.setAttribute('aria-expanded','true'); document.body.classList.add('sidebar-is-open'); };
  const close = () => { sb?.classList.remove('open'); ov?.classList.remove('open'); mobileOpen?.setAttribute('aria-expanded','false'); document.body.classList.remove('sidebar-is-open'); };
  mobileOpen?.addEventListener('click', open);
  document.querySelector('[data-side-close]')?.addEventListener('click', close);
  ov?.addEventListener('click', close);
  sb?.querySelectorAll('.side-link').forEach(link => link.addEventListener('click', () => { if (!isDesktop()) close(); }));
  document.addEventListener('keydown', e => { if (e.key === 'Escape') close(); });

  // Keep route changes lightweight: fade only the main content, then request the next document.
  const navProgress = document.getElementById('page-navigation-progress');
  const pageContent = document.getElementById('main-content');
  if (navProgress) {
    let progress = 0;
    let progressTimer = 0;
    let safetyTimer = 0;
    let finishTimer = 0;
    let navigationTimer = 0;
    let recoveryTimer = 0;
    let pendingHref = '';
    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const clearProgress = () => {
      if (!navProgress.classList.contains('is-active')) return;
      window.clearInterval(progressTimer);
      window.clearTimeout(safetyTimer);
      window.clearTimeout(finishTimer);
      progressTimer = safetyTimer = 0;
      navProgress.classList.add('is-complete');
      navProgress.style.setProperty('--nav-progress', '1');
      finishTimer = window.setTimeout(() => {
        navProgress.classList.remove('is-active', 'is-complete');
        navProgress.style.removeProperty('--nav-progress');
        navProgress.setAttribute('aria-hidden', 'true');
        progress = 0;
        finishTimer = 0;
      }, 210);
    };
    document.addEventListener('click', event => {
      if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
      const clickTarget = event.target instanceof Element ? event.target : event.target?.parentElement;
      const link = clickTarget?.closest('a[href]');
      if (!link || link.hasAttribute('download') || (link.target && link.target !== '_self') || link.relList.contains('external')) return;
      let target;
      try { target = new URL(link.href, location.href); } catch (_) { return; }
      if (target.origin !== location.origin || target.href === location.href) return;
      if (target.pathname === location.pathname && target.search === location.search) return;

      event.preventDefault();
      pendingHref = target.href;
      if (!navProgress.classList.contains('is-active') || navProgress.classList.contains('is-complete')) {
        window.clearTimeout(finishTimer);
        progress = prefersReducedMotion ? .32 : .08;
        navProgress.setAttribute('aria-hidden', 'false');
        navProgress.classList.remove('is-complete');
        navProgress.classList.add('is-active');
        navProgress.style.setProperty('--nav-progress', String(progress));
        window.clearInterval(progressTimer);
        if (!prefersReducedMotion) {
          progressTimer = window.setInterval(() => {
            progress += Math.max(.012, (0.9 - progress) * .12);
            progress = Math.min(progress, .9);
            navProgress.style.setProperty('--nav-progress', String(progress));
            if (progress >= .9) { window.clearInterval(progressTimer); progressTimer = 0; }
          }, 180);
        }
      }
      window.clearTimeout(safetyTimer);
      safetyTimer = window.setTimeout(clearProgress, 15000);

      if (prefersReducedMotion || !pageContent) {
        window.location.assign(pendingHref);
        return;
      }
      if (!pageContent.classList.contains('page-leaving')) {
        pageContent.classList.add('page-leaving');
        navigationTimer = window.setTimeout(() => {
          navigationTimer = 0;
          const destination = pendingHref;
          pendingHref = '';
          if (destination) window.location.assign(destination);
        }, 90);
      }
      window.clearTimeout(recoveryTimer);
      recoveryTimer = window.setTimeout(() => {
        pageContent.classList.remove('page-leaving');
        recoveryTimer = 0;
      }, 1100);
    });
    window.addEventListener('pageshow', () => {
      clearProgress();
      window.clearTimeout(navigationTimer);
      window.clearTimeout(recoveryTimer);
      navigationTimer = recoveryTimer = 0;
      pendingHref = '';
      pageContent?.classList.remove('page-leaving');
    });
  }
  window.addEventListener('resize', () => {
    close();
    if (isDesktop()) {
      try { setCollapsed(localStorage.getItem(COLLAPSE_KEY) === '1', false); } catch (_) {}
    } else {
      shell?.classList.remove('sidebar-collapsed');
      sb?.classList.remove('collapsed');
      collapseBtn?.setAttribute('aria-expanded','true');
    }
  });

  // bars animate
  document.querySelectorAll('.bar[data-h]').forEach(b => {
    requestAnimationFrame(() => setTimeout(() => { b.style.height = b.dataset.h + '%'; }, 100));
  });
  // rings
  document.querySelectorAll('.ring[data-p]').forEach(r => {
    requestAnimationFrame(() => setTimeout(() => { r.style.setProperty('--p', r.dataset.p); }, 120));
  });
  // progress bars
  document.querySelectorAll('.progress > span[data-w]').forEach(s => {
    requestAnimationFrame(() => setTimeout(() => { s.style.width = s.dataset.w + '%'; }, 120));
  });

  const nb = document.getElementById('notifBtn');
  const nl = document.getElementById('notifList');

  function setDot(container, on, cls='dot') {
    if (!container) return;
    let dot = container.querySelector(':scope > .' + cls) || container.querySelector('.' + cls);
    if (on && !dot) {
      dot = document.createElement('span');
      dot.className = cls;
      container.appendChild(dot);
    } else if (!on && dot) dot.remove();
  }
  function setBadge(link, count) {
    if (!link) return;
    let b = link.querySelector('.badge-count');
    if (count > 0 && !b) {
      b = document.createElement('span');
      b.className = 'badge-count';
      link.appendChild(b);
    }
    if (b) b.textContent = window.faNum ? window.faNum(count) : String(count);
    if (count <= 0 && b) b.remove();
  }
  function updateLiveBadges(d) {
    const notifCount = parseInt(d.notif_count || 0, 10);
    const msgCount = parseInt(d.msg_count || 0, 10);
    setDot(nb, notifCount > 0);

    document.querySelectorAll('a[href*="/messages.php"], a[href$="messages.php"], a[href*="admin/messages.php"], a[href*="student/messages.php"]').forEach(a => {
      if (a.classList.contains('tb-btn')) setDot(a, msgCount > 0);
      if (a.classList.contains('side-link')) setBadge(a, msgCount);
      if (a.classList.contains('bn-item')) {
        const ico = a.querySelector('.bn-ico') || a;
        let dot = ico.querySelector('.bn-dot');
        if (msgCount > 0 && !dot) { dot = document.createElement('span'); dot.className = 'bn-dot'; ico.appendChild(dot); }
        if (msgCount <= 0 && dot) dot.remove();
      }
    });

    if (d.student) {
      window.dispatchEvent(new CustomEvent('madar:student-live', {detail:d.student}));
      const streakEls = document.querySelectorAll('[data-live-streak]');
      streakEls.forEach(el => el.textContent = window.faNum ? window.faNum(d.student.streak || 0) : String(d.student.streak || 0));
    }
    if (d.advisor) {
      document.querySelectorAll('[data-live-advisor]').forEach(el => {
        const key = el.dataset.liveAdvisor;
        if (key && d.advisor[key] !== undefined) el.textContent = window.faNum ? window.faNum(d.advisor[key]) : String(d.advisor[key]);
      });
      if (d.advisor.completion_rate !== undefined) {
        const rate = Math.max(0, Math.min(100, Number(d.advisor.completion_rate) || 0));
        document.querySelectorAll('[data-overview-ring]').forEach(el => el.style.setProperty('--rate', `${rate}%`));
        document.querySelectorAll('[data-overview-progress]').forEach(el => {
          const fill = el.querySelector('span');
          if (fill) fill.style.width = `${rate}%`;
        });
      }
      window.dispatchEvent(new CustomEvent('madar:advisor-live', {detail:d.advisor}));
    }
    window.dispatchEvent(new CustomEvent('madar:live', {detail:d}));
  }

  // notifications drawer
  async function loadNotifications(markRead = false) {
    if (!nl) return;
    try {
      const d = await api(window.NOTIF_URL);
      if (!d.items || !d.items.length) {
        nl.innerHTML = '<div class="empty-state"><div class="es-ico"><svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/></svg></div>اعلان جدیدی نداری</div>';
      } else {
        nl.innerHTML = d.items.map(n => `
          <div class="flex gap-3" style="padding:13px 6px;border-bottom:1px solid var(--border-soft);align-items:flex-start">
            <span class="icon-tile ${n.is_read==0?'':'sage'}" style="width:38px;height:38px;border-radius:11px">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><circle cx="12" cy="12" r="9"/><path d="M12 16v-5M12 8h.01"/></svg>
            </span>
            <div style="flex:1">
              <div style="font-weight:700;font-size:.92rem">${n.title}</div>
              ${n.body?`<div style="font-size:.84rem;color:var(--text-3)">${n.body}</div>`:''}
              <div style="font-size:.74rem;color:var(--text-faint);margin-top:3px">${n.ago}</div>
            </div>
          </div>`).join('');
      }
      if (markRead) {
        api(window.NOTIF_READ_URL, { method:'POST' }).then(()=> setDot(nb, false)).catch(()=>{});
      }
    } catch(e) {
      nl.innerHTML = '<div class="empty-state">خطا در دریافت اعلان‌ها</div>';
    }
  }

  nb?.addEventListener('click', async () => {
    openModal('notifModal');
    await loadNotifications(true);
  });

  // Global live heartbeat — every 2 seconds, paused while tab is hidden.
  let liveBusy = false;
  let liveTimer = null;
  async function liveTick() {
    if (liveBusy || document.hidden || !window.PANEL_LIVE_URL) return;
    liveBusy = true;
    try {
      const d = await api(window.PANEL_LIVE_URL);
      if (d && d.ok) updateLiveBadges(d);
      if (document.getElementById('notifModal')?.classList.contains('open')) loadNotifications(false);
    } catch(_) {}
    finally { liveBusy = false; }
  }
  // پایش زندهٔ شمارنده‌ها. قبلاً هر ۲ ثانیه بود — در هر تبِ باز، بی‌توقف،
  // حتی وقتی کاربر جای دیگری بود. این تنها منبع پیوستهٔ اتصال به MySQL در
  // پنل بود. حالا: هر ۸ ثانیه، و کاملاً متوقف وقتی تب پنهان است.
  const LIVE_EVERY_MS = 8000;

  function startLive() {
    clearInterval(liveTimer);
    liveTick();
    liveTimer = setInterval(() => { if (!document.hidden) liveTick(); }, LIVE_EVERY_MS);
  }
  startLive();

  // با برگشتن به تب، فوراً تازه کن (کاربر انتظار دادهٔ تازه دارد)
  document.addEventListener('visibilitychange', () => { if (!document.hidden) liveTick(); });
})();
