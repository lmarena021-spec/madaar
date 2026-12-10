<?php /** مودال‌های مشترک پنل دانش‌آموز (ثبت وضعیت سه‌حالته + یادداشت) */ ?>
<!-- task status modal -->
<div class="modal-backdrop" id="taskStatusModal">
  <div class="modal status-modal" role="dialog" aria-modal="true" aria-labelledby="smTitle">

    <!-- دستگیرهٔ کشیدن — در موبایل نشان می‌دهد شیت پایینی است -->
    <div class="sheet-grip" aria-hidden="true"><span></span></div>

    <div class="modal-head sm-head">
      <div class="sm-head-main">
        <span class="sm-status-badge" id="smStatusBadge">
          <?= icon('status-full', 20) ?>
        </span>
        <div>
          <h3 id="smTitle" class="sm-title">ثبت وضعیت</h3>
          <span class="sm-sub" id="smSubtitle">وضعیت این تسک را مشخص کن</span>
        </div>
      </div>
      <button class="modal-close" data-close aria-label="بستن"><?= icon('close', 18) ?></button>
    </div>

    <input type="hidden" id="smTaskId">
    <input type="hidden" id="smStatus">

    <div class="sm-body">

      <!-- ============ تعداد انجام‌شده ============ -->
      <section class="sm-card" id="smAmountWrap">
        <div class="sm-card-head">
          <span class="sm-card-ico"><?= icon('repeat', 17) ?></span>
          <div class="sm-card-title">
            <b>چند تا زدی؟</b>
            <small id="smTargetText"></small>
          </div>
        </div>

        <div class="sm-stepper">
          <button type="button" class="sm-step" data-step="-1" aria-label="یکی کمتر">
            <?= icon('minus', 20) ?>
          </button>
          <div class="sm-step-mid">
            <input type="number" id="smCount" min="0" value="0" inputmode="numeric"
                   class="sm-step-input" required>
            <span class="sm-step-unit" id="smUnit"></span>
          </div>
          <button type="button" class="sm-step" data-step="1" aria-label="یکی بیشتر">
            <?= icon('plus', 20) ?>
          </button>
        </div>

        <!-- نوار پیشرفت نسبت به هدف -->
        <div class="sm-goal">
          <div class="sm-goal-bar"><i id="smGoalFill"></i></div>
          <div class="sm-goal-legend">
            <span id="smGoalPct">۰٪ از هدف</span>
            <span class="sm-goal-target" id="smGoalTarget"></span>
          </div>
        </div>

        <input type="range" id="smRange" min="0" value="0" step="1" class="sm-range" aria-label="تعداد">
      </section>

      <!-- ============ درصد کورس ============ -->
      <section class="sm-card">
        <div class="sm-card-head">
          <span class="sm-card-ico"><?= icon('gauge', 17) ?></span>
          <div class="sm-card-title">
            <b>چقدر تسلط داشتی؟</b>
            <small>درصد پوشش این مبحث</small>
          </div>
          <output class="sm-card-val" id="smCourseOut">۱۰۰٪</output>
        </div>

        <input type="range" id="smCourseRange" min="0" max="100" value="100" step="5"
               class="sm-range sm-range-course" aria-label="درصد کورس">
        <input type="number" id="smCourse" min="0" max="100" value="100"
               inputmode="numeric" required style="display:none">

        <div class="sm-presets" role="group" aria-label="درصدهای آماده">
          <button type="button" data-course="100">کامل</button>
          <button type="button" data-course="75">۷۵٪</button>
          <button type="button" data-course="50">نصف</button>
          <button type="button" data-course="25">کم</button>
          <button type="button" data-course="0">صفر</button>
        </div>
      </section>

      <!-- ============ حال ============ -->
      <section class="sm-card sm-feel-wrap" id="smFeelingWrap" style="display:none">
        <div class="sm-card-head">
          <span class="sm-card-ico"><?= icon('smile', 17) ?></span>
          <div class="sm-card-title">
            <b>حست چطور بود؟</b>
            <small>برای تسک‌های خواندنی اجباری است</small>
          </div>
        </div>
        <div class="sm-feelings" role="group" aria-label="حس نسبت به تسک">
          <button type="button" data-feeling="great">
            <span class="sm-feel-ico"><?= icon('feel-great', 26) ?></span><span>عالی</span>
          </button>
          <button type="button" data-feeling="good">
            <span class="sm-feel-ico"><?= icon('feel-good', 26) ?></span><span>خوب</span>
          </button>
          <button type="button" data-feeling="hard">
            <span class="sm-feel-ico"><?= icon('feel-hard', 26) ?></span><span>سخت</span>
          </button>
          <button type="button" data-feeling="tired">
            <span class="sm-feel-ico"><?= icon('feel-tired', 26) ?></span><span>خسته</span>
          </button>
          <button type="button" data-feeling="bad">
            <span class="sm-feel-ico"><?= icon('feel-bad', 26) ?></span><span>بد</span>
          </button>
        </div>
      </section>

    </div>

    <div class="sm-actions">
      <button class="btn btn-gold btn-block sm-confirm" id="smConfirm">
        <?= icon('check', 18) ?> ثبت وضعیت
      </button>
    </div>
  </div>
</div>

<!-- note modal -->
<div class="modal-backdrop" id="noteModal">
  <div class="modal note-modal" style="max-width:440px" role="dialog" aria-modal="true" aria-labelledby="noteTitle">
    <div class="sheet-grip" aria-hidden="true"><span></span></div>
    <div class="modal-head">
      <h3 id="noteTitle"><?= icon('note', 18) ?> یادداشت تسک</h3>
      <button class="modal-close" data-close aria-label="بستن"><?= icon('close', 18) ?></button>
    </div>
    <p class="muted" style="font-size:.84rem;margin-bottom:12px">می‌توانی نکته، سؤال یا مشکلت روی این تسک را بنویسی؛ مشاورت آن را می‌بیند.</p>
    <input type="hidden" id="noteTaskId">
    <textarea class="input" id="noteText" rows="4" placeholder="مثلاً: تست‌های ترکیبی این مبحث سخت بود…"></textarea>
    <button class="btn btn-gold btn-block mt-4" id="saveNoteBtn"><?= icon('check',16) ?> ذخیره یادداشت</button>
  </div>
</div>
