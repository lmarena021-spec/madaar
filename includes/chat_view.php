<?php
/** نمای چت مشترک — برای پنل مدیر و دانش‌آموز */
declare(strict_types=1);

function render_chat(string $role): void
{
    $with = (int)($_GET['with'] ?? 0);
    ?>

<div class="chat-shell <?= $role==='student'?'student-mode':'' ?>">
  <button type="button" class="chat-mobile-scrim" id="chatMobileScrim" aria-label="بستن فهرست گفتگوها" tabindex="-1"></button>
  <aside class="chat-list" id="chatList" aria-label="فهرست گفتگوها">
    <div class="chat-list-head">
      <div class="chat-brand-mark" aria-hidden="true"><?= icon('message',20) ?></div>
      <div class="chat-brand-copy"><b>مَدار</b><span>پیام‌رسان</span></div>
      <span class="chat-list-count" id="chatCount">—</span>
    </div>
    <div class="chat-search-wrap">
      <div class="input-group">
        <span class="ig-icon"><?= icon('search',17) ?></span>
        <input class="input" id="chatSearch" type="search" aria-label="جستجوی گفتگوها" placeholder="جستجوی گفتگو…" autocomplete="off">
      </div>
    </div>
    <div class="chat-filter-tabs" role="group" aria-label="فیلتر گفتگوها">
      <button type="button" class="chat-filter active" data-chat-filter="all" aria-pressed="true">همه</button>
      <button type="button" class="chat-filter" data-chat-filter="unread" aria-pressed="false">خوانده‌نشده</button>
    </div>
    <div id="chatContacts" class="chat-contacts">
      <div class="empty-state" style="padding:30px"><span class="spinner"></span></div>
    </div>
  </aside>

  <section class="chat-main" id="chatMain">
    <div class="chat-head" id="chatHead">
      <span class="u-ava chat-ava" id="chatAva">—</span>
      <div class="chat-head-info">
        <div class="nm" id="chatName">یک گفتگو را انتخاب کنید</div>
        <div class="muted" id="chatSub">پیام، عکس، فایل و ویس را از همین‌جا ارسال کنید</div>
      </div>
      <span class="chat-state" id="chatState" role="status" aria-live="polite"></span>
      <button type="button" class="chat-contact-toggle" id="chatContactsToggle" aria-controls="chatList" aria-expanded="false"><?= icon('users',16) ?> گفتگوها</button>
    </div>

    <div class="chat-body" id="chatBody" aria-label="پیام‌های گفتگو">
      <div class="empty-state chat-empty">
        <div class="es-ico"><?= icon('message',30) ?></div>
        <p>برای شروع، یک گفتگو را از لیست انتخاب کن</p>
        <p class="muted" style="font-size:.82rem">عکس و ویدیو را ببین؛ ویس و فایل‌ها را هم همین‌جا بفرست.</p>
      </div>
    </div>

    <div class="voice-record-bar hidden" id="voiceRecordBar">
      <span class="record-dot"></span>
      <div class="vr-info">
        <b>در حال ضبط ویس</b>
        <span id="voiceTimer">۰۰:۰۰</span>
      </div>
      <button type="button" class="btn btn-ghost btn-sm" id="voiceCancel">لغو</button>
      <button type="button" class="btn btn-gold btn-sm" id="voiceStop"><?= icon('stop',14) ?> پایان ضبط</button>
    </div>

    <div class="chat-attach-preview hidden" id="attachPreview">
      <div class="ap-content" id="attachPreviewBody"></div>
      <button type="button" class="ap-remove" id="attachClear" aria-label="حذف فایل پیوست" title="حذف فایل" data-tip="حذف پیوست"><?= icon('close',16) ?></button>
    </div>
    <div class="chat-upload-progress" id="chatUploadProgress" hidden>
      <div class="upload-progress-copy"><span class="upload-progress-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 15V3m0 0L7.5 7.5M12 3l4.5 4.5M4 14v4.5A2.5 2.5 0 0 0 6.5 21h11a2.5 2.5 0 0 0 2.5-2.5V14"/></svg></span><span><b id="uploadProgressTitle" role="status" aria-live="polite">در حال آماده‌سازی</b><small id="uploadProgressDetail">لطفاً صفحه را نبندید</small></span></div>
      <div class="upload-progress-track" role="progressbar" aria-label="پیشرفت بارگذاری" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0"><span id="uploadProgressBar"></span></div>
      <b class="upload-progress-percent" id="uploadProgressPercent">۰٪</b>
      <button type="button" id="uploadCancel" class="upload-cancel" aria-label="لغو بارگذاری">لغو</button>
    </div>

    <form class="chat-input" id="chatForm" style="display:none">
      <input type="file" id="chatCamera" accept="image/*" capture="environment" hidden>
      <input type="file" id="chatGallery" accept="image/*,video/*" hidden>
      <input type="file" id="chatFile" accept="*/*" hidden>
      <button class="chat-tool attach-tool" type="button" id="attachBtn" aria-label="افزودن پیوست" title="عکس یا فایل" data-tip="پیوست عکس یا فایل"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m8.4 12.8 6.9-6.9a3.4 3.4 0 0 1 4.8 4.8L10 20.8a5.4 5.4 0 0 1-7.6-7.6L12.6 3"/><path d="m7.5 15.4 8.8-8.8"/></svg></button>
      <button class="chat-tool voice-tool" type="button" id="voiceBtn" aria-label="ضبط ویس" aria-pressed="false" title="ضبط ویس" data-tip="ضبط ویس"><svg class="voice-mic-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="9" y="2.8" width="6" height="12" rx="3"/><path d="M5.5 11.5a6.5 6.5 0 0 0 13 0M12 18v3.2M8.5 21.2h7"/></svg><svg class="voice-stop-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="6.5" y="6.5" width="11" height="11" rx="2.5"/></svg></button>
      <textarea class="input" id="chatText" aria-label="متن پیام" placeholder="پیامت را بنویس…" autocomplete="off" maxlength="2000" rows="1"></textarea>
      <button class="chat-send" type="submit" id="chatSend" aria-label="ارسال پیام" title="ارسال پیام" data-tip="ارسال پیام"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21.3 3.2 14.8 21a1 1 0 0 1-1.9 0l-2.3-6.8-6.8-2.3a1 1 0 0 1 0-1.9l17.5-6.8Z"/><path d="m10.7 14.2 5.2-5.2"/></svg><span class="chat-send-text" aria-hidden="true">ارسال</span></button>
    </form>
  </section>
</div>

<div class="modal-backdrop chat-lightbox" id="chatLightbox" role="dialog" aria-modal="true" aria-label="نمایش تصویر" aria-hidden="true">
  <div class="lightbox-toolbar">
    <div class="lightbox-caption"><span class="lightbox-image-mark" aria-hidden="true"><?= icon('image',16) ?></span><span id="lightboxName">تصویر</span></div>
    <div class="lightbox-actions">
      <a class="lightbox-action" id="lightboxDownload" href="#" download aria-label="دانلود تصویر" title="دانلود تصویر"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3.5v11m0 0 4-4m-4 4-4-4M4 16v3.2A1.8 1.8 0 0 0 5.8 21h12.4a1.8 1.8 0 0 0 1.8-1.8V16"/></svg></a>
      <button type="button" class="lightbox-action" data-close aria-label="بستن تصویر" title="بستن"><?= icon('close',18) ?></button>
    </div>
  </div>
  <div class="lightbox-stage"><img id="lightboxImage" alt="" src=""><span class="lightbox-hint">برای بستن روی پس‌زمینه کلیک کن</span></div>
</div>

<!-- attachment action sheet -->
<div class="modal-backdrop chat-sheet-backdrop" id="attachSheet">
  <div class="modal chat-attach-sheet">
    <div class="modal-head">
      <div>
        <h3><?= icon('paperclip',20) ?> پیوست</h3>
        <p class="muted" style="font-size:.82rem;margin-top:4px">عکس، ویس یا فایل را انتخاب کنید</p>
      </div>
      <button class="modal-close" data-close><?= icon('close',18) ?></button>
    </div>
    <div class="attach-options">
      <button type="button" class="attach-option" data-pick="camera">
        <span class="attach-ico camera" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 8.5h3l1.5-2h7l1.5 2h3A1.5 1.5 0 0 1 21.5 10v8A1.5 1.5 0 0 1 20 19.5H4A1.5 1.5 0 0 1 2.5 18v-8A1.5 1.5 0 0 1 4 8.5Z"/><circle cx="12" cy="13.5" r="3.5"/><path d="M17.5 11h.01"/></svg></span>
        <span><b>دوربین</b><small>گرفتن عکس جدید</small></span>
      </button>
      <button type="button" class="attach-option" data-pick="gallery">
        <span class="attach-ico gallery" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3" y="3.5" width="18" height="17" rx="3"/><circle cx="8.5" cy="9" r="1.5"/><path d="m4 17 5-5 3.5 3.5 2.5-2.5 5 5"/></svg></span>
        <span><b>عکس و ویدیو</b><small>انتخاب تصویر از گالری</small></span>
      </button>
      <button type="button" class="attach-option" data-pick="file">
        <span class="attach-ico file" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M13 3.5H6A2.5 2.5 0 0 0 3.5 6v12A2.5 2.5 0 0 0 6 20.5h12a2.5 2.5 0 0 0 2.5-2.5v-7L13 3.5Z"/><path d="M13 3.5V11h7.5M7.5 15h9M7.5 17.5h6"/></svg></span>
        <span><b>هر نوع فایل</b><small>تا ۲۰ مگابایت؛ فایل‌های اجرایی پذیرفته نمی‌شوند</small></span>
      </button>
    </div>
  </div>
</div>

<script>
  window.API_MSG = '<?= url('api/messages.php') ?>';
  window.NOTIF_URL='<?= url('api/notifications.php') ?>';
  window.NOTIF_READ_URL='<?= url('api/notifications.php?read=1') ?>';
  window.INIT_WITH = <?= $with ?: 'null' ?>;
  window.MY_ROLE = '<?= e($role) ?>';
  setTimeout(function(){
    if (!window.MADAR_CHAT_READY) {
      var el = document.getElementById('chatContacts');
      if (el) el.innerHTML = '<div class="empty-state" style="padding:30px">فایل chat.js لود نشده است. آدرس HTTPS/کش هاست را بررسی کنید.</div>';
    }
  }, 2500);
</script>
<?php
}
