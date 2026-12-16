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
        <p class="muted" style="font-size:.82rem">ارسال متن، عکس، PDF/فایل و ویس پشتیبانی می‌شود.</p>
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
      <button type="button" class="modal-close" id="attachClear" aria-label="حذف فایل"><?= icon('close',16) ?></button>
    </div>

    <form class="chat-input" id="chatForm" style="display:none">
      <input type="file" id="chatCamera" accept="image/*" capture="environment" hidden>
      <input type="file" id="chatGallery" accept="image/jpeg,image/png,image/webp,image/gif" hidden>
      <input type="file" id="chatFile" accept="application/pdf,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.zip,.rar,.7z" hidden>
      <button class="chat-tool" type="button" id="attachBtn" aria-label="افزودن عکس یا فایل" data-tip="ارسال عکس یا فایل"><?= icon('paperclip',19) ?></button>
      <button class="chat-tool" type="button" id="voiceBtn" aria-label="ضبط ویس" data-tip="ضبط ویس"><?= icon('mic',19) ?></button>
      <textarea class="input" id="chatText" aria-label="متن پیام" placeholder="پیام بنویس…" autocomplete="off" maxlength="2000" rows="1"></textarea>
      <button class="btn btn-gold btn-icon" type="submit" id="chatSend" aria-label="ارسال پیام" data-tip="ارسال"><?= icon('send',18) ?></button>
    </form>
  </section>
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
        <span class="attach-ico camera"><?= icon('image',24) ?></span>
        <span><b>دوربین</b><small>گرفتن عکس جدید</small></span>
      </button>
      <button type="button" class="attach-option" data-pick="gallery">
        <span class="attach-ico gallery"><?= icon('image',24) ?></span>
        <span><b>گالری</b><small>انتخاب عکس از گوشی</small></span>
      </button>
      <button type="button" class="attach-option" data-pick="file">
        <span class="attach-ico file"><?= icon('paperclip',24) ?></span>
        <span><b>PDF و فایل</b><small>PDF، ورد، اکسل، پاورپوینت، txt و zip</small></span>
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
