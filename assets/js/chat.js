/* =================================================================
   Madar Chat — reliable text, camera/gallery image, PDF/file, voice
   ================================================================= */
(() => {
  'use strict';
  window.MADAR_CHAT_READY = true;
  if (!window.API_MSG) return;

  const contactsEl = document.getElementById('chatContacts') || document.getElementById('chatList');
  const bodyEl = document.getElementById('chatBody');
  const form = document.getElementById('chatForm');
  const text = document.getElementById('chatText');
  const attachBtn = document.getElementById('attachBtn');
  const voiceBtn = document.getElementById('voiceBtn');
  const cameraInput = document.getElementById('chatCamera');
  const galleryInput = document.getElementById('chatGallery');
  const fileInput = document.getElementById('chatFile');
  const sendBtn = document.getElementById('chatSend');
  const searchInput = document.getElementById('chatSearch');
  const attachPreview = document.getElementById('attachPreview');
  const attachPreviewBody = document.getElementById('attachPreviewBody');
  const attachClear = document.getElementById('attachClear');
  const attachSheet = document.getElementById('attachSheet');
  const chatShell = document.querySelector('.chat-shell');
  const contactsToggle = document.getElementById('chatContactsToggle');
  const mobileScrim = document.getElementById('chatMobileScrim');
  const chatState = document.getElementById('chatState');
  const voiceRecordBar = document.getElementById('voiceRecordBar');
  const voiceTimer = document.getElementById('voiceTimer');
  const voiceStop = document.getElementById('voiceStop');
  const voiceCancel = document.getElementById('voiceCancel');
  const uploadProgress = document.getElementById('chatUploadProgress');
  const uploadProgressBar = document.getElementById('uploadProgressBar');
  const uploadProgressTrack = uploadProgress?.querySelector('[role="progressbar"]');
  const uploadProgressTitle = document.getElementById('uploadProgressTitle');
  const uploadProgressDetail = document.getElementById('uploadProgressDetail');
  const uploadProgressPercent = document.getElementById('uploadProgressPercent');
  const uploadCancel = document.getElementById('uploadCancel');
  const lightbox = document.getElementById('chatLightbox');
  const lightboxImage = document.getElementById('lightboxImage');
  const lightboxName = document.getElementById('lightboxName');
  const lightboxDownload = document.getElementById('lightboxDownload');
  let activeUploadXHR = null;
  let lastImageTrigger = null;
  const fa = window.faNum || ((n)=>(window.enNum ? window.enNum(n) : String(n).replace(/[۰-۹٠-٩]/g,d=>String.fromCharCode(d.charCodeAt(0)-(d>='۰'?0x6f0:0x660)+48))));

  let active = null;
  let pollTimer = null;
  let contactPollTimer = null;
  let contactRequestBusy = false;
  let conversationToken = 0;
  let messageRequestBusy = false;
  let lastMessageSignature = '';
  let contacts = [];
  let contactFilter = 'all';
  const drafts = new Map();
  let currentAttachment = null; // {type, file, url?}

  let recorder = null;
  let recStream = null;
  let recChunks = [];
  let recording = false;
  let recordTimerId = null;
  let recordStartedAt = 0;
  let cancelRecord = false;
  const MAX_RECORD_SECONDS = 5 * 60;

  const esc = (s)=>String(s||'').replace(/[&<>"]/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
  const escAttr = (s)=>esc(s).replace(/'/g,'&#39;');
  const letters = (n)=>{ const p=String(n||'').trim().split(/\s+/); return (p[0]?.[0]||'')+(p[1]?.[0]||'') || 'م'; };
  const setState = (s)=>{ if(chatState) chatState.textContent = s || ''; };
  const extOf = (name)=>String(name||'').split('.').pop().toLowerCase();
  const isPdf = (file)=>extOf(file.name)==='pdf' || file.type === 'application/pdf';
  const humanSize = (bytes=0)=>{
    bytes = Number(bytes)||0;
    if (bytes < 1024) return fa(bytes) + ' بایت';
    if (bytes < 1024*1024) return fa(Math.round(bytes/1024)) + ' کیلوبایت';
    return fa((bytes/1024/1024).toFixed(bytes < 10*1024*1024 ? 1 : 0)) + ' مگابایت';
  };
  const fmtTime = (sec)=>{
    sec = Math.max(0, Math.floor(sec));
    const m = String(Math.floor(sec/60)).padStart(2,'0');
    const s = String(sec%60).padStart(2,'0');
    return fa(m + ':' + s);
  };

  function bindAttachmentAudioPreview(audio) {
    const controls = attachPreviewBody?.querySelector('.ap-audio-controls');
    const toggle = controls?.querySelector('[data-ap-audio-toggle]');
    const seek = controls?.querySelector('[data-ap-audio-seek]');
    const playedWave = controls?.querySelector('[data-ap-wave-played]');
    const clock = controls?.querySelector('[data-ap-audio-time]');
    if (!audio || !toggle || !seek || !clock) return;

    const paint = () => {
      const duration = Number.isFinite(audio.duration) ? audio.duration : 0;
      const current = Number.isFinite(audio.currentTime) ? audio.currentTime : 0;
      const progress = duration ? Math.min(100, current / duration * 100) : 0;
      seek.value = String(progress);
      controls.style.setProperty('--audio-progress', progress + '%');
      if (playedWave) playedWave.style.clipPath = `inset(0 ${100-progress}% 0 0)`;
      seek.setAttribute('aria-valuetext', duration ? `${fmtTime(current)} از ${fmtTime(duration)}` : fmtTime(current));
      clock.textContent = duration ? `${fmtTime(current)} / ${fmtTime(duration)}` : fmtTime(current);
      const playing = !audio.paused && !audio.ended;
      toggle.classList.toggle('is-playing', playing);
      toggle.setAttribute('aria-label', playing ? 'توقف پیش‌نمایش ویس' : 'پخش پیش‌نمایش ویس');
    };

    toggle.addEventListener('click', () => {
      if (audio.paused || audio.ended) audio.play().catch(() => toast('پخش پیش‌نمایش ویس ممکن نشد','error'));
      else audio.pause();
    });
    seek.addEventListener('input', () => {
      if (Number.isFinite(audio.duration) && audio.duration > 0) audio.currentTime = Number(seek.value) / 100 * audio.duration;
      paint();
    });
    ['loadedmetadata','durationchange','timeupdate','play','pause','ended'].forEach(type => audio.addEventListener(type, paint));
    paint();
  }

  function openSheet() {
    if (window.openModal) openModal('attachSheet');
    else attachSheet?.classList.add('open');
  }
  function closeSheet() {
    if (window.closeModal && attachSheet) closeModal(attachSheet);
    else attachSheet?.classList.remove('open');
  }
  function openContactsPanel() {
    const list = contactsEl.closest('.chat-list');
    list?.classList.add('open');
    chatShell?.classList.add('contacts-open');
    contactsToggle?.setAttribute('aria-expanded','true');
  }
  function closeContactsPanel() {
    const list = contactsEl.closest('.chat-list');
    list?.classList.remove('open');
    chatShell?.classList.remove('contacts-open');
    contactsToggle?.setAttribute('aria-expanded','false');
  }

  const normalizeSearch = value => String(value||'').toLocaleLowerCase().replace(/[يى]/g,'ی').replace(/ك/g,'ک').replace(/[\u064B-\u065F\u0670]/g,'').trim();
  function renderContacts() {
    const q = normalizeSearch(searchInput?.value || '');
    const rows = contacts.filter(c => (contactFilter !== 'unread' || Number(c.unread) > 0) && (!q || normalizeSearch(c.full_name).includes(q) || normalizeSearch(c.field).includes(q) || normalizeSearch(c.last).includes(q)));
    const countEl=document.getElementById('chatCount');
    if(countEl) countEl.textContent=fa(contacts.length);
    if (!rows.length) {
      contactsEl.innerHTML = '<div class="empty-state" style="padding:30px">گفتگویی پیدا نشد</div>';
      return;
    }
    contactsEl.innerHTML = rows.map(c => `
      <button type="button" class="chat-item ${active==c.id?'active':''}" aria-current="${active==c.id?'true':'false'}" data-id="${Number(c.id)}" data-name="${escAttr(c.full_name)}" data-sub="${escAttr(c.role_label==='chat_guest'?'مهمان چت':(c.field||''))}">
        <span class="u-ava" aria-hidden="true">${esc(c.avatar || letters(c.full_name))}</span>
        <span class="chat-item-copy">
          <span class="nm">${esc(c.full_name)}</span>
          <span class="lm">${c.role_label==='chat_guest'?'مهمان چت · ':''}${esc(c.last || 'بدون پیام')}</span>
        </span>
        <span class="chat-item-meta">
          ${c.last_ago?`<span class="meta-time">${esc(c.last_ago)}</span>`:''}
          ${c.unread>0?`<span class="badge-count" aria-label="${fa(c.unread)} پیام خوانده‌نشده">${fa(c.unread)}</span>`:''}
        </span>
      </button>`).join('');
  }

  async function loadContacts() {
    if (contactRequestBusy) return;
    contactRequestBusy = true;
    try {
      const d = await api(window.API_MSG + '?action=contacts');
      contacts = d.items || [];
      renderContacts();
      if (window.INIT_WITH && !active) await openChat(window.INIT_WITH);
      else if (!active && window.MY_ROLE === 'student' && contacts.length > 0) await openChat(contacts[0].id);
      else if (!active && window.matchMedia('(max-width: 900px)').matches) openContactsPanel();
      else if (!contacts.length) {
        contactsEl.innerHTML = '<div class="chat-empty-state"><b>هنوز گفتگویی نیست</b><div style="margin-top:5px;font-size:.78rem">وقتی گفتگویی در دسترس باشد، اینجا نمایش داده می‌شود.</div></div>';
      }
    } catch(e) {
      contactsEl.innerHTML = '<div class="chat-empty-state" role="alert"><b>دریافت گفتگوها ناموفق بود</b><div style="margin-top:5px;font-size:.78rem">اتصال را بررسی کنید؛ تلاش دوباره خودکار انجام می‌شود.</div></div>';
    } finally { contactRequestBusy = false; }
  }

  async function openChat(id) {
    const nextId = parseInt(id,10);
    if (!Number.isFinite(nextId) || nextId <= 0) return;
    if (recording) stopRecording(true);
    if (active && active !== nextId) drafts.set(active,{body:text?.value||'',attachment:currentAttachment?{file:currentAttachment.file,type:currentAttachment.type}:null});
    active = nextId;
    const token = ++conversationToken;
    clearInterval(pollTimer);
    lastMessageSignature = '';
    renderContacts();
    const item = contacts.find(c => parseInt(c.id,10) === active) || {};
    document.getElementById('chatName').textContent = item.full_name || 'گفتگو';
    document.getElementById('chatSub').textContent = item.role_label === 'chat_guest' ? 'مهمان چت' : (item.field || 'پیام بفرست؛ به‌محض آنلاین‌شدن پاسخ می‌دهد.');
    document.getElementById('chatAva').textContent = item.avatar || letters(item.full_name || 'م');
    document.getElementById('chatAva').setAttribute('aria-label',item.full_name || 'مخاطب گفتگو');
    form.style.display = 'flex';
    chatShell?.classList.add('has-active');
    closeContactsPanel();
    clearAttachment();
    const draft=drafts.get(active);
    text.value=draft?.body||'';
    resizeComposer();
    if(draft?.attachment) setAttachment(draft.attachment.file,draft.attachment.type);
    bodyEl.innerHTML = '<div class="chat-empty-state"><span class="spinner" aria-hidden="true"></span><p>در حال دریافت پیام‌ها…</p></div>';
    await loadMessages(true,token);
    if (token !== conversationToken) return;
    pollTimer = setInterval(()=>{if(!document.hidden) loadMessages(false,token);},3000);
  }

  function fileBubbleHTML(att) {
    const url = escAttr(att.url);
    const originalName = att.name || (att.type === 'pdf' ? 'document.pdf' : 'file');
    const name = esc(originalName);
    const extension = (att.type === 'pdf' ? 'PDF' : (extOf(originalName) || 'FILE').slice(0,5).toUpperCase());
    const iconClass = att.type === 'pdf' ? 'pdf' : 'generic';
    return `<a class="bubble-file" href="${url}" download="${escAttr(originalName)}" title="دانلود ${escAttr(originalName)}">
      <span class="file-ico ${iconClass}" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M13 3.5H6A2.5 2.5 0 0 0 3.5 6v12A2.5 2.5 0 0 0 6 20.5h12a2.5 2.5 0 0 0 2.5-2.5v-7L13 3.5Z"/><path d="M13 3.5V11h7.5M7.5 15h9"/></svg><small>${esc(extension)}</small></span>
      <span class="file-info"><b>${name}</b><small>${esc(extension)} ${att.size?`· ${humanSize(att.size)}`:''}</small></span>
      <span class="file-download-mark" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 4v10m0 0 4-4m-4 4-4-4M5 17v2.5h14V17"/></svg></span>
    </a>`;
  }

  function mediaHTML(att, messageId) {
    if (!att || !att.url) return '';
    const url = escAttr(att.url);
    if (att.type === 'image') {
      const name = escAttr(att.name || 'تصویر گفتگو');
      return `<button class="bubble-media" type="button" data-image-view data-image-url="${url}" data-image-name="${name}" aria-label="نمایش بزرگ تصویر: ${name}"><img class="bubble-img" src="${url}" alt="${name}" loading="lazy"><span class="image-zoom-mark" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="10.8" cy="10.8" r="6.3"/><path d="m15.5 15.5 5 5M10.8 7.5v6.6M7.5 10.8h6.6"/></svg></span></button>`;
    }
    if (att.type === 'file' && String(att.mime||'').startsWith('video/')) {
      return `<video class="bubble-video" controls preload="metadata" playsinline aria-label="ویدیوی پیوست‌شده"><source src="${url}" type="${escAttr(att.mime)}">مرورگر شما پخش ویدیو را پشتیبانی نمی‌کند؛ فایل را دانلود کنید.</video>`;
    }
    if (att.type === 'audio') {
      const uid = 'voice_' + Number(messageId || 0);
      return `<div class="bubble-voice" data-voice-id="${uid}" data-message-id="${Number(messageId || 0)}">
        <button class="voice-play-btn" type="button" data-voice-toggle="${uid}" aria-label="پخش ویس">
          <svg class="v-play" width="20" height="20" viewBox="0 0 24 24" aria-hidden="true"><path d="M8.5 5.5v13l11-6.5-11-6.5Z"/></svg>
          <svg class="v-pause" width="20" height="20" viewBox="0 0 24 24" aria-hidden="true" style="display:none"><path d="M8 5.5v13M16 5.5v13"/></svg>
        </button>
        <div class="voice-wave-wrap">
          <canvas class="voice-wave" data-voice-canvas="${uid}" width="180" height="36"></canvas>
          <div class="voice-progress-bar" data-voice-bar="${uid}"></div>
        </div>
        <span class="voice-dur" data-voice-dur="${uid}">--:--</span>
        <audio data-voice-audio="${uid}" preload="metadata" src="${url}"></audio>
      </div>`;
    }
    if (att.type === 'pdf' || att.type === 'file') return fileBubbleHTML(att);
    return '';
  }

  const messageRequests = new Set();
  async function loadMessages(scroll = false, token = conversationToken) {
    const conversationId = active;
    if (!conversationId || token !== conversationToken || messageRequests.has(token)) return;
    messageRequests.add(token);
    try {
      const d = await api(`${window.API_MSG}?action=list&with=${conversationId}`);
      if (token !== conversationToken || conversationId !== active) return;
      const items = d.items || [];
      const atBottom = bodyEl.scrollHeight - bodyEl.scrollTop - bodyEl.clientHeight < 90;
      const signature = JSON.stringify(items.map(m=>[m.id,m.mine,m.read,m.body,m.attachment?.url,m.attachment?.type]));
      const previous = lastMessageSignature ? JSON.parse(lastMessageSignature) : [];
      const previousLastId = previous.length ? Number(previous.at(-1)[0]) : 0;
      const newLastId = items.length ? Number(items.at(-1).id) : 0;
      if (!scroll && signature === lastMessageSignature) return;
      lastMessageSignature = signature;

      const playing = [...bodyEl.querySelectorAll('[data-voice-audio]')].find(audio=>!audio.paused);
      const playingMessageId = playing ? playing.closest('.bubble-voice')?.dataset.messageId : null;
      const playingTime = playingMessageId ? playing.currentTime : 0;
      if (!items.length) {
        bodyEl.innerHTML = '<div class="empty-state chat-empty"><div class="es-ico">💬</div><p>هنوز پیامی رد و بدل نشده</p><p class="muted" style="font-size:.82rem">اولین پیام را بفرست 🌿</p></div>';
      } else {
        let lastDate = '';
        bodyEl.innerHTML = items.map(m => {
          const sep = m.date !== lastDate ? `<div class="chat-day-sep">${esc(m.date)}</div>` : '';
          lastDate = m.date;
          const body = m.body ? `<div class="msg-text">${esc(m.body).replace(/\n/g,'<br>')}</div>` : '';
          const receipt = m.mine ? `<span class="msg-receipt ${m.read ? 'seen' : 'sent'}" title="${m.read ? 'دیده شده' : 'ارسال شده، هنوز دیده نشده'}" aria-label="${m.read ? 'دیده شده' : 'ارسال شده'}">${m.read ? '✓✓' : '✓'}</span>` : '';
          return `${sep}<div class="bubble ${m.mine?'me':'them'}" data-id="${Number(m.id)}">${mediaHTML(m.attachment,m.id)}${body}<span class="time">${esc(m.time)} ${receipt}</span></div>`;
        }).join('');
        if (playingMessageId) {
          const restoredAudio=bodyEl.querySelector(`[data-message-id="${Number(playingMessageId)}"] [data-voice-audio]`);
          if(restoredAudio){
            const resume=()=>{restoredAudio.currentTime=playingTime;restoredAudio.play().catch(()=>{});};
            if(restoredAudio.readyState>=1) resume(); else restoredAudio.addEventListener('loadedmetadata',resume,{once:true});
          }
        }
      }
      if (scroll || atBottom) bodyEl.scrollTop = bodyEl.scrollHeight;
      if (!scroll && items.length && newLastId > previousLastId && !items.at(-1).mine) playMsgSound();
      renderContacts();
    } catch(e) {
      if (token === conversationToken && !bodyEl.querySelector('.bubble')) {
        bodyEl.innerHTML='<div class="chat-empty-state" role="alert">اتصال برقرار نشد. پیام‌ها با تلاش بعدی دوباره دریافت می‌شوند.</div>';
      }
    } finally { messageRequests.delete(token); }
  }

  // صدای ملایم پیام جدید
  function playMsgSound() {
    try {
      const ctx = new (window.AudioContext || window.webkitAudioContext)();
      const osc = ctx.createOscillator();
      const gain = ctx.createGain();
      osc.connect(gain); gain.connect(ctx.destination);
      osc.frequency.value = 880; osc.type = 'sine';
      gain.gain.setValueAtTime(0.08, ctx.currentTime);
      gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.3);
      osc.start(ctx.currentTime); osc.stop(ctx.currentTime + 0.3);
    } catch(_){}
  }

  function clearAttachment(revoke = true) {
    const previewAudio = attachPreviewBody?.querySelector('audio');
    if (previewAudio) {
      previewAudio.pause();
      previewAudio.removeAttribute('src');
      previewAudio.load();
    }
    if (revoke && currentAttachment?.url) URL.revokeObjectURL(currentAttachment.url);
    currentAttachment = null;
    sendBtn?.classList.remove('has-attachment');
    sendBtn?.setAttribute('aria-label','ارسال پیام');
    sendBtn?.setAttribute('title','ارسال پیام');
    sendBtn?.setAttribute('data-tip','ارسال پیام');
    const sendLabel = sendBtn?.querySelector('.chat-send-text');
    if (sendLabel) sendLabel.textContent = 'ارسال';
    if (cameraInput) cameraInput.value = '';
    if (galleryInput) galleryInput.value = '';
    if (fileInput) fileInput.value = '';
    if (attachPreview) attachPreview.classList.add('hidden');
    if (attachPreviewBody) attachPreviewBody.innerHTML = '';
  }

  function setAttachment(file, type) {
    clearAttachment(true);
    currentAttachment = { file, type };
    const sendLabel = type === 'image' ? 'ارسال تصویر' : (type === 'audio' ? 'ارسال ویس' : 'ارسال فایل');
    sendBtn?.classList.add('has-attachment');
    sendBtn?.setAttribute('aria-label',sendLabel);
    sendBtn?.setAttribute('title',sendLabel);
    sendBtn?.setAttribute('data-tip',sendLabel);
    const sendText = sendBtn?.querySelector('.chat-send-text');
    if (sendText) sendText.textContent = 'ارسال';
    if (type === 'image') {
      const url = URL.createObjectURL(file);
      currentAttachment.url = url;
      const extension = (extOf(file.name) || file.type.split('/')[1] || 'IMG').toUpperCase();
      attachPreviewBody.innerHTML = `
        <div class="ap-image-ready">
          <div class="ap-image-frame"><img class="ap-image-thumb" src="${url}" alt="پیش‌نمایش ${esc(file.name||'تصویر')}"><span class="ap-image-mark" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 6.5A2.5 2.5 0 0 1 6.5 4h11A2.5 2.5 0 0 1 20 6.5v11a2.5 2.5 0 0 1-2.5 2.5h-11A2.5 2.5 0 0 1 4 17.5z"/><circle cx="9" cy="9" r="1.5"/><path d="m5 17 5-5 3 3 2-2 4 4"/></svg></span></div>
          <div class="ap-image-copy">
            <span class="ap-eyebrow">عکس انتخاب‌شده</span>
            <b class="ap-image-name" title="${escAttr(file.name||'تصویر')}">${esc(file.name||'تصویر')}</b>
            <div class="ap-image-facts"><span class="ap-ready-pill"><i></i> آمادهٔ ارسال</span><span>${esc(extension)}</span><span>${humanSize(file.size)}</span></div>
          </div>
        </div>`;
    } else if (type === 'audio') {
      const url = URL.createObjectURL(file);
      currentAttachment.url = url;
      attachPreviewBody.innerHTML = `
        <div class="ap-voice-ready">
          <div class="ap-voice-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="9" y="2.8" width="6" height="12" rx="3"/><path d="M5.5 11.5a6.5 6.5 0 0 0 13 0M12 18v3.2"/></svg></div>
          <div class="ap-voice-content">
            <div class="ap-voice-heading"><span><b>پیش‌شنیدن ویس</b><small>${humanSize(file.size)} · آمادهٔ ارسال</small></span><span class="ap-voice-badge">ویس</span></div>
            <div class="ap-audio-controls">
              <button type="button" class="ap-audio-toggle" data-ap-audio-toggle aria-label="پخش پیش‌نمایش ویس"><svg class="ap-play-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M8.5 5.5v13l11-6.5-11-6.5Z"/></svg><svg class="ap-pause-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5.5v13M16 5.5v13"/></svg></button>
              <div class="ap-wave-wrap"><svg class="ap-waveform" viewBox="0 0 180 28" preserveAspectRatio="none" aria-hidden="true"><path class="ap-wave-base" d="M3 15V13 M9 19V9 M15 16V12 M21 21V7 M27 14V14 M33 18V10 M39 22V6 M45 17V11 M51 14V14 M57 20V8 M63 17V11 M69 23V5 M75 15V13 M81 19V9 M87 22V6 M93 16V12 M99 20V8 M105 14V14 M111 18V10 M117 23V5 M123 16V12 M129 19V9 M135 14V14 M141 21V7 M147 17V11 M153 22V6 M159 15V13 M165 19V9 M171 16V12 M177 20V8"/><path class="ap-wave-played" data-ap-wave-played d="M3 15V13 M9 19V9 M15 16V12 M21 21V7 M27 14V14 M33 18V10 M39 22V6 M45 17V11 M51 14V14 M57 20V8 M63 17V11 M69 23V5 M75 15V13 M81 19V9 M87 22V6 M93 16V12 M99 20V8 M105 14V14 M111 18V10 M117 23V5 M123 16V12 M129 19V9 M135 14V14 M141 21V7 M147 17V11 M153 22V6 M159 15V13 M165 19V9 M171 16V12 M177 20V8"/></svg><input class="ap-audio-seek" type="range" min="0" max="100" value="0" step="0.1" data-ap-audio-seek aria-label="موقعیت پخش پیش‌نمایش ویس" aria-valuetext="۰۰:۰۰"></div>
              <span class="ap-audio-time" data-ap-audio-time>۰۰:۰۰</span>
            </div>
            <audio class="ap-audio-source" data-ap-audio-source preload="metadata" aria-label="فایل پیش‌نمایش ویس ${esc(file.name||'')}" src="${url}" hidden></audio>
          </div>
        </div>`;
      bindAttachmentAudioPreview(attachPreviewBody.querySelector('[data-ap-audio-source]'));
    } else {
      const pdf = isPdf(file);
      const extension=(extOf(file.name)||'FILE').slice(0,5).toUpperCase();
      currentAttachment.type = 'file';
      attachPreviewBody.innerHTML = `<span class="ap-file-ico ${pdf?'pdf':''}" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M13 3.5H6A2.5 2.5 0 0 0 3.5 6v12A2.5 2.5 0 0 0 6 20.5h12a2.5 2.5 0 0 0 2.5-2.5v-7L13 3.5Z"/><path d="M13 3.5V11h7.5"/></svg><small>${esc(extension)}</small></span><span class="ap-file"><b>${esc(file.name)}</b><small>${extension} · ${humanSize(file.size)}</small></span>`;
    }
    attachPreview?.classList.remove('hidden');
    text?.focus();
  }

  function validateImage(file) {
    if (!file) return false;
    const supported=['image/jpeg','image/png','image/webp','image/gif'];
    if (!supported.includes(file.type)) { toast('فرمت‌های عکس مجاز: JPG، PNG، WebP و GIF','error'); return false; }
    if (file.size <= 0 || file.size > 10 * 1024 * 1024) { toast('حداکثر حجم عکس ۱۰ مگابایت است','error'); return false; }
    return true;
  }
  function validateFile(file) {
    if (!file) return false;
    const blocked = ['php','php3','php4','php5','phtml','phar','html','htm','xhtml','shtml','svg','js','mjs','cjs','css','xml','xsl','exe','dll','so','dylib','msi','com','bat','cmd','sh','bash','ps1','vbs','wsf','jar','war','apk','app','swf'];
    const ext=extOf(file.name);
    if (blocked.includes(ext)) { toast('این نوع فایل به‌دلایل امنیتی قابل ارسال نیست','error'); return false; }
    if (file.size <= 0) { toast('فایل خالی قابل ارسال نیست','error'); return false; }
    if (file.size > 20 * 1024 * 1024) { toast('حداکثر حجم هر فایل ۲۰ مگابایت است','error'); return false; }
    return true;
  }

  attachBtn?.addEventListener('click', openSheet);
  attachSheet?.addEventListener('click', (e) => {
    const b = e.target.closest('[data-pick]');
    if (!b) return;
    closeSheet();
    const pick = b.dataset.pick;
    // باید در همان gesture کاربر باز شود تا موبایل‌ها file picker را بلاک نکنند.
    if (pick === 'camera') cameraInput?.click();
    else if (pick === 'gallery') galleryInput?.click();
    else if (pick === 'file') fileInput?.click();
  });
  cameraInput?.addEventListener('change', () => {
    const file = cameraInput.files?.[0];
    if (validateImage(file)) setAttachment(file, 'image');
    else cameraInput.value = '';
  });
  galleryInput?.addEventListener('change', () => {
    const file = galleryInput.files?.[0];
    if(file?.type?.startsWith('video/')){
      if(validateFile(file)) setAttachment(file,'file');
      else galleryInput.value='';
    }else if (validateImage(file)) setAttachment(file, 'image');
    else galleryInput.value = '';
  });
  fileInput?.addEventListener('change', () => {
    const file = fileInput.files?.[0];
    if (file?.type?.startsWith('image/')) {
      if (validateImage(file)) setAttachment(file, 'image');
      else fileInput.value = '';
      return;
    }
    if (validateFile(file)) setAttachment(file, 'file');
    else fileInput.value = '';
  });
  attachClear?.addEventListener('click', () => clearAttachment());

  function closeImageLightbox() {
    if (!lightbox?.classList.contains('open')) return;
    window.closeModal?.(lightbox);
    lightbox.setAttribute('aria-hidden','true');
    lastImageTrigger?.focus?.();
  }
  document.addEventListener('click', e => {
    const trigger=e.target.closest('[data-image-view]');
    if (trigger && lightbox) {
      e.preventDefault();
      lastImageTrigger=trigger;
      const src=trigger.dataset.imageUrl || trigger.querySelector('img')?.src || '';
      const name=trigger.dataset.imageName || 'تصویر گفتگو';
      lightboxImage.src=src;
      lightboxImage.alt=name;
      lightboxName.textContent=name;
      lightboxDownload.href=src;
      lightboxDownload.download=name;
      lightbox.setAttribute('aria-hidden','false');
      window.openModal?.('chatLightbox');
      lightbox.querySelector('[data-close]')?.focus();
      return;
    }
    if (e.target === lightbox || e.target.classList?.contains('lightbox-stage')) closeImageLightbox();
  });
  lightbox?.addEventListener('click',event=>{
    if(event.target===lightbox||event.target.classList?.contains('lightbox-stage')){lightbox.setAttribute('aria-hidden','true');lastImageTrigger?.focus?.();}
  });
  lightbox?.querySelector('[data-close]')?.addEventListener('click',()=>setTimeout(()=>{
    lightbox.setAttribute('aria-hidden','true');
    lastImageTrigger?.focus?.();
  },0));
  document.addEventListener('keydown',e=>{
    if(!lightbox?.classList.contains('open')) return;
    if(e.key==='Escape'){
      e.preventDefault();e.stopImmediatePropagation();closeImageLightbox();
      return;
    }
    if(e.key==='Tab'){
      const focusable=[...lightbox.querySelectorAll('a[href],button:not([disabled])')];
      const first=focusable[0],last=focusable.at(-1);
      if(e.shiftKey&&document.activeElement===first){e.preventDefault();last?.focus();}
      else if(!e.shiftKey&&document.activeElement===last){e.preventDefault();first?.focus();}
    }
  },true);

  function supportedRecorderOptions() {
    const candidates = ['audio/webm;codecs=opus', 'audio/webm', 'audio/ogg;codecs=opus', 'audio/mp4'];
    for (const mimeType of candidates) {
      if (window.MediaRecorder?.isTypeSupported?.(mimeType)) return { mimeType };
    }
    return {};
  }
  function startRecordTimer() {
    recordStartedAt = Date.now();
    voiceTimer.textContent = fmtTime(0);
    clearInterval(recordTimerId);
    recordTimerId = setInterval(() => {
      const sec = Math.floor((Date.now() - recordStartedAt) / 1000);
      voiceTimer.textContent = fmtTime(sec);
      if (sec >= MAX_RECORD_SECONDS) {
        toast('حداکثر زمان ویس ۵ دقیقه است؛ ضبط متوقف شد','info');
        stopRecording(false);
      }
    }, 250);
  }
  function resetRecordingUI() {
    clearInterval(recordTimerId);
    recordTimerId = null;
    recording = false;
    voiceBtn?.classList.remove('recording');
    voiceBtn?.setAttribute('aria-pressed','false');
    voiceBtn?.setAttribute('aria-label','ضبط ویس');
    voiceBtn?.setAttribute('title','ضبط ویس');
    voiceRecordBar?.classList.add('hidden');
    voiceBtn?.setAttribute('data-tip','ضبط ویس');
    setState('');
  }
  async function startRecording() {
    if (!navigator.mediaDevices?.getUserMedia || !window.MediaRecorder) {
      toast('مرورگر شما ضبط ویس را پشتیبانی نمی‌کند','error'); return;
    }
    const recordingFor=active;
    try {
      clearAttachment();
      recStream = await navigator.mediaDevices.getUserMedia({ audio: { echoCancellation:true, noiseSuppression:true } });
      if (!recordingFor || active !== recordingFor) { recStream.getTracks().forEach(t=>t.stop()); recStream=null; return; }
      recChunks = [];
      cancelRecord = false;
      recorder = new MediaRecorder(recStream, supportedRecorderOptions());
      recorder.ondataavailable = e => { if (e.data && e.data.size) recChunks.push(e.data); };
      recorder.onstop = () => {
        recStream?.getTracks().forEach(t=>t.stop());
        const wasCancelled = cancelRecord;
        resetRecordingUI();
        if (wasCancelled) { recChunks = []; return; }
        const mime = recorder.mimeType || recChunks[0]?.type || 'audio/webm';
        const blob = new Blob(recChunks, { type: mime });
        if (!blob.size) { toast('ویس ضبط نشد؛ دوباره تلاش کن','error'); return; }
        const ext = mime.includes('ogg') ? 'ogg' : (mime.includes('mp4') ? 'm4a' : 'webm');
        const file = new File([blob], 'voice_' + Date.now() + '.' + ext, { type: mime });
        if (file.size > 15 * 1024 * 1024) { toast('حجم ویس بیش از حد مجاز است','error'); return; }
        setAttachment(file, 'audio');
      };
      recorder.start(1000);
      recording = true;
      voiceBtn?.classList.add('recording');
      voiceBtn?.setAttribute('aria-pressed','true');
      voiceBtn?.setAttribute('aria-label','پایان ضبط ویس');
      voiceBtn?.setAttribute('title','پایان ضبط');
      voiceRecordBar?.classList.remove('hidden');
      voiceBtn?.setAttribute('data-tip','پایان ضبط');
      setState('در حال ضبط ویس…');
      startRecordTimer();
    } catch(e) {
      resetRecordingUI();
      recStream?.getTracks().forEach(t=>t.stop());
      toast('اجازه دسترسی به میکروفون داده نشد','error');
    }
  }
  function stopRecording(cancel = false) {
    if (!recorder || !recording) return;
    cancelRecord = cancel;
    try { recorder.stop(); } catch(_) { resetRecordingUI(); }
  }

  voiceBtn?.addEventListener('click', () => recording ? stopRecording(false) : startRecording());
  voiceStop?.addEventListener('click', () => stopRecording(false));
  voiceCancel?.addEventListener('click', () => stopRecording(true));

  contactsToggle?.addEventListener('click', () => {
    if (contactsEl.closest('.chat-list')?.classList.contains('open')) closeContactsPanel();
    else openContactsPanel();
  });
  mobileScrim?.addEventListener('click',closeContactsPanel);
  document.addEventListener('click', (e) => {
    const list = contactsEl.closest('.chat-list');
    if (!list?.classList.contains('open')) return;
    if (e.target.closest('.chat-list') || e.target.closest('#chatContactsToggle')) return;
    if (active) closeContactsPanel();
  });
  contactsEl.addEventListener('click', e => {
    const it = e.target.closest('.chat-item');
    if (it) openChat(it.dataset.id);
  });
  searchInput?.addEventListener('input', renderContacts);
  document.querySelectorAll('[data-chat-filter]').forEach(button=>button.addEventListener('click',()=>{
    contactFilter=button.dataset.chatFilter==='unread'?'unread':'all';
    document.querySelectorAll('[data-chat-filter]').forEach(tab=>{
      const selected=tab===button;
      tab.classList.toggle('active',selected);
      tab.setAttribute('aria-pressed',String(selected));
    });
    renderContacts();
  }));

  // Paste image directly like a native messenger
  text?.addEventListener('paste', (e) => {
    const files = [...(e.clipboardData?.files || [])];
    const img = files.find(f => f.type && f.type.startsWith('image/'));
    if (img && validateImage(img)) {
      e.preventDefault();
      setAttachment(img, 'image');
      toast('عکس آماده ارسال است','success',1200);
    }
  });

  // Drag & drop files into chat on desktop
  ['dragenter','dragover'].forEach(ev => bodyEl?.addEventListener(ev, e => { e.preventDefault(); bodyEl.classList.add('chat-drop-ready'); }));
  ['dragleave','drop'].forEach(ev => bodyEl?.addEventListener(ev, e => { e.preventDefault(); bodyEl.classList.remove('chat-drop-ready'); }));
  bodyEl?.addEventListener('drop', e => {
    const file = e.dataTransfer?.files?.[0];
    if (!file) return;
    if (file.type.startsWith('image/') && validateImage(file)) setAttachment(file, 'image');
    else if (validateFile(file)) setAttachment(file, 'file');
  });

  function resizeComposer(){
    if(!text) return;
    text.style.height='auto';
    text.style.height=Math.min(text.scrollHeight,120)+'px';
  }
  text?.addEventListener('input',()=>{
    resizeComposer();
    if(active) drafts.set(active,{body:text.value,attachment:currentAttachment?{file:currentAttachment.file,type:currentAttachment.type}:null});
  });
  text?.addEventListener('keydown', e => {
    if (e.key === 'Enter' && !e.shiftKey) {
      e.preventDefault();
      form.requestSubmit();
    }
  });

  function updateUploadProgress(loaded, total) {
    if(!total) return;
    const percent=Math.min(100,Math.max(0,Math.round(loaded/total*100)));
    if(uploadProgressBar) uploadProgressBar.style.width=percent+'%';
    uploadProgressTrack?.setAttribute('aria-valuenow',String(percent));
    if(uploadProgressPercent) uploadProgressPercent.textContent=fa(percent)+'%';
    if(uploadProgressTitle) uploadProgressTitle.textContent=percent>=100?'در حال نهایی‌سازی فایل':'در حال بارگذاری فایل';
    if(uploadProgressDetail) uploadProgressDetail.textContent=`${humanSize(loaded)} از ${humanSize(total)}`;
  }
  function sendChatRequest(fd, hasAttachment) {
    if(!hasAttachment) return api(window.API_MSG,{method:'POST',body:fd});
    return new Promise((resolve,reject)=>{
      const xhr=new XMLHttpRequest();
      activeUploadXHR=xhr;
      xhr.open('POST',window.API_MSG,true);
      xhr.withCredentials=true;
      xhr.setRequestHeader('X-CSRF-Token',window.MADAR?.csrf||document.querySelector('meta[name="csrf-token"]')?.content||'');
      xhr.upload.addEventListener('progress',event=>{if(event.lengthComputable) updateUploadProgress(event.loaded,event.total);});
      xhr.addEventListener('load',()=>{
        let result=null;try{result=JSON.parse(xhr.responseText);}catch(_){}
        activeUploadXHR=null;
        if(xhr.status>=200&&xhr.status<300&&result?.ok!==false) resolve(result);
        else reject(result||{error:`خطای ارتباط با سرور (${xhr.status||'نامشخص'})`});
      });
      xhr.addEventListener('error',()=>{activeUploadXHR=null;reject({error:'ارتباط هنگام بارگذاری قطع شد؛ فایل را دوباره ارسال کن'});});
      xhr.addEventListener('timeout',()=>{activeUploadXHR=null;reject({error:'بارگذاری بیش از حد طول کشید؛ دوباره تلاش کن'});});
      xhr.addEventListener('abort',()=>{activeUploadXHR=null;reject({error:'بارگذاری لغو شد',cancelled:true});});
      xhr.timeout=180000;
      xhr.send(fd);
    });
  }
  uploadCancel?.addEventListener('click',()=>activeUploadXHR?.abort());

  form.addEventListener('submit', async e => {
    e.preventDefault();
    if (!active || activeUploadXHR) return;
    if (recording) { toast('اول ضبط ویس را تمام کن','info'); return; }
    const body = text.value.trim();
    if (!body && !currentAttachment) return;
    const recipient = active;
    const attachment = currentAttachment;
    const token = conversationToken;

    const fd = new FormData();
    fd.append('action','send');
    fd.append('with',recipient);
    fd.append('body',body);
    if (attachment) {
      const field = attachment.type === 'image' ? 'image' : (attachment.type === 'audio' ? 'audio' : 'file');
      fd.append(field, attachment.file);
    }

    sendBtn.disabled = true;
    sendBtn.classList.add('is-sending');
    sendBtn.setAttribute('aria-label','در حال ارسال پیام');
    attachBtn.disabled = true;
    voiceBtn.disabled = true;
    if(attachClear) attachClear.disabled=Boolean(attachment);
    if(attachment){
      uploadProgress.hidden=false;
      if(uploadProgressTitle) uploadProgressTitle.textContent='در حال آماده‌سازی فایل';
      if(uploadProgressDetail) uploadProgressDetail.textContent=`${attachment.file.name} · ${humanSize(attachment.file.size)}`;
      if(uploadProgressPercent) uploadProgressPercent.textContent='۰%';
      if(uploadProgressBar) uploadProgressBar.style.width='0%';
      uploadProgressTrack?.setAttribute('aria-valuenow','0');
      setState('در حال بارگذاری…');
    } else setState('در حال ارسال…');
    try {
      await sendChatRequest(fd,Boolean(attachment));
      drafts.delete(recipient);
      if (active === recipient && token === conversationToken) {
        if (text.value.trim() === body) { text.value = ''; resizeComposer(); }
        if (attachment && currentAttachment === attachment) clearAttachment();
        if (text.value || currentAttachment) drafts.set(recipient,{body:text.value,attachment:currentAttachment?{file:currentAttachment.file,type:currentAttachment.type}:null});
        await loadMessages(true,token);
      }
      loadContacts();
    } catch(err) {
      if(err.cancelled) toast('بارگذاری لغو شد؛ پیوست برای ارسال دوباره باقی ماند','info');
      else toast(err.error || 'خطا در ارسال پیام','error');
    } finally {
      activeUploadXHR=null;
      if(uploadProgress) uploadProgress.hidden=true;
      sendBtn.disabled = false;
      sendBtn.classList.remove('is-sending');
      sendBtn.setAttribute('aria-label','ارسال پیام');
      attachBtn.disabled = false;
      voiceBtn.disabled = false;
      if(attachClear) attachClear.disabled=false;
      setState('');
      text.focus();
    }
  });

  loadContacts();
  contactPollTimer=setInterval(()=>{if(!document.hidden) loadContacts();},12000);
  document.addEventListener('visibilitychange',()=>{
    if(document.hidden) return;
    loadContacts();
    if(active) loadMessages(false,conversationToken);
  });

  // ======== Custom Voice Player ========
  function drawVoiceWave(canvas, progress = 0) {
    const ctx = canvas.getContext('2d');
    const w = canvas.width, h = canvas.height;
    ctx.clearRect(0, 0, w, h);
    const bars = 32;
    const gap = 2;
    const barW = (w - (bars-1)*gap) / bars;
    for (let i = 0; i < bars; i++) {
      // شبیه‌سازی waveform با ارتفاع‌های شبه‌رندوم ولی ثابت
      const seed = Math.sin(i * 12.9898 + 78.233) * 43758.5453;
      const barH = (Math.abs(seed - Math.floor(seed)) * 0.7 + 0.3) * h * 0.85;
      const x = i * (barW + gap);
      const y = (h - barH) / 2;
      const pct = i / bars;
      if (pct <= progress) {
        ctx.fillStyle = 'rgba(203,172,128,0.9)'; // طلایی
      } else {
        ctx.fillStyle = 'rgba(255,255,255,0.2)';
      }
      ctx.beginPath();
      // roundRect polyfill for older browsers
      if (ctx.roundRect) { ctx.roundRect(x, y, barW, barH, 2); }
      else { ctx.rect(x, y, barW, barH); }
      ctx.fill();
    }
  }

  document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-voice-toggle]');
    if (!btn) return;
    const uid = btn.dataset.voiceToggle;
    const audio = document.querySelector(`[data-voice-audio="${uid}"]`);
    if (!audio) return;

    const playIcon = btn.querySelector('.v-play');
    const pauseIcon = btn.querySelector('.v-pause');
    const canvas = document.querySelector(`[data-voice-canvas="${uid}"]`);
    const durEl = document.querySelector(`[data-voice-dur="${uid}"]`);
    const barEl = document.querySelector(`[data-voice-bar="${uid}"]`);

    if (audio.paused) {
      // Pause all other playing audios
      document.querySelectorAll('[data-voice-audio]').forEach(a => {
        if (a !== audio && !a.paused) {
          a.pause();
          const otherUid = a.dataset.voiceAudio;
          const otherBtn = document.querySelector(`[data-voice-toggle="${otherUid}"]`);
          if (otherBtn) {
            otherBtn.querySelector('.v-play').style.display = '';
            otherBtn.querySelector('.v-pause').style.display = 'none';
            otherBtn.setAttribute('aria-label','پخش ویس');
          }
        }
      });
      audio.play().catch(()=>{
        playIcon.style.display=''; pauseIcon.style.display='none';
        toast('پخش این ویس ممکن نشد؛ فایل را دوباره امتحان کن.','error',2200);
      });
      playIcon.style.display = 'none';
      pauseIcon.style.display = '';
      btn.setAttribute('aria-label','توقف پخش ویس');
    } else {
      audio.pause();
      playIcon.style.display = '';
      pauseIcon.style.display = 'none';
      btn.setAttribute('aria-label','ادامه پخش ویس');
    }

    // Update duration display on load
    audio.addEventListener('loadedmetadata', () => {
      if (durEl && audio.duration && isFinite(audio.duration)) {
        durEl.textContent = fmtTime(Math.floor(audio.duration));
      }
    }, { once: true });

    // Progress animation
    function updateProgress() {
      if (audio.paused) return;
      const pct = audio.duration ? audio.currentTime / audio.duration : 0;
      if (barEl) barEl.style.width = (pct * 100) + '%';
      if (canvas) drawVoiceWave(canvas, pct);
      if (durEl && audio.duration && isFinite(audio.duration)) {
        durEl.textContent = fmtTime(Math.floor(audio.currentTime)) + ' / ' + fmtTime(Math.floor(audio.duration));
      }
      requestAnimationFrame(updateProgress);
    }
    if (!audio.paused) requestAnimationFrame(updateProgress);

    audio.onended = () => {
      playIcon.style.display = '';
      pauseIcon.style.display = 'none';
      btn.setAttribute('aria-label','پخش دوباره ویس');
      if (barEl) barEl.style.width = '0%';
      if (canvas) drawVoiceWave(canvas, 0);
      if (durEl && audio.duration && isFinite(audio.duration)) {
        durEl.textContent = fmtTime(Math.floor(audio.duration));
      }
    };
  });

  // کلیک روی wave برای seek
  document.addEventListener('click', (e) => {
    const wrap = e.target.closest('.voice-wave-wrap');
    if (!wrap) return;
    const voice = wrap.closest('.bubble-voice');
    if (!voice) return;
    const uid = voice.dataset.voiceId;
    const audio = document.querySelector(`[data-voice-audio="${uid}"]`);
    if (!audio || !audio.duration) return;
    const rect = wrap.getBoundingClientRect();
    // RTL support
    const isRTL = getComputedStyle(wrap).direction === 'rtl';
    let pct = isRTL ? (rect.right - e.clientX) / rect.width : (e.clientX - rect.left) / rect.width;
    pct = Math.max(0, Math.min(1, pct));
    audio.currentTime = pct * audio.duration;
  });

  // اولین بار canvas ها رو رسم کن
  const observer = new MutationObserver(() => {
    document.querySelectorAll('[data-voice-canvas]').forEach(c => {
      if (!c.dataset.drawn) { drawVoiceWave(c, 0); c.dataset.drawn = '1'; }
    });
    // مدت ویس
    document.querySelectorAll('[data-voice-audio]').forEach(a => {
      if (a.dataset.durSet) return;
      a.dataset.durSet = '1';
      a.addEventListener('loadedmetadata', () => {
        const uid = a.dataset.voiceAudio;
        const durEl = document.querySelector(`[data-voice-dur="${uid}"]`);
        if (durEl && a.duration && isFinite(a.duration)) durEl.textContent = fmtTime(Math.floor(a.duration));
      });
    });
  });
  observer.observe(bodyEl, { childList: true, subtree: true });

})();
