<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/models.php';
require_once __DIR__ . '/../includes/panel_layout.php';
boot_session();
require_role('advisor','admin');
$u = current_user();

$studentId = (int)($_GET['student'] ?? 0);
$student = get_user($studentId);
if (!$student || $student['role'] !== 'student') { flash('error','دانش‌آموز یافت نشد'); redirect('admin/students.php'); }

$plannerCfg = planner_config_js((int)$u['id']);

// هفته (شنبه)
$weekStart = isset($_GET['week']) ? week_saturday($_GET['week']) : week_saturday();
$isGridAjax = ($_GET['ajax'] ?? '') === 'grid';
task_status_schema_ready();
$plan = find_or_create_plan($studentId, (int)$u['id'], $weekStart);
/* نوشتن‌های سنگین صفحه‌ای فقط یک‌بار در هر ~۱۰ دقیقه انجام می‌شوند،
   نه در هر بار بازکردن صفحه (که هر ناوبری را کند می‌کرد). */
if (!$isGridAjax) {
    $maintKey = 'pb_maint_' . $studentId . '_' . $weekStart;
    if (empty($_SESSION[$maintKey]) || (time() - (int)$_SESSION[$maintKey]) > 600) {
        $_SESSION[$maintKey] = time();
        auto_mark_missed_tasks($studentId);
        ensure_special_defaults_for_empty_plan((int)$plan['id']);
        normalize_builder_plan_capacity((int)$plan['id']);
    }
}
$grid = tasks_grid((int)$plan['id']);
$progress = plan_progress((int)$plan['id']);
$planTasks = plan_tasks((int)$plan['id']);
$normalTaskCount = count(array_filter($planTasks, fn($x)=>(int)$x['unit_index'] !== 8));
$specialTaskCount = count(array_filter($planTasks, fn($x)=>(int)$x['unit_index'] === 8));
$normalFillPct = min(100, round($normalTaskCount / (7*7) * 100));
$redTasks = array_values(array_filter($planTasks, fn($rt)=>task_status($rt)==='missed'));
$subjects = all_subjects();
$copyTargets = array_values(array_filter(advisor_students((int)$u['id'], 'active'), fn($s) => (int)$s['id'] !== $studentId));
$historyPlans = [];
try {
    $hp = db()->prepare('SELECT p.*, COUNT(t.id) task_count FROM plans p LEFT JOIN tasks t ON t.plan_id=p.id WHERE p.student_id=? AND p.id<>? GROUP BY p.id ORDER BY p.week_start DESC LIMIT 12');
    $hp->execute([$studentId, (int)$plan['id']]);
    $historyPlans = $hp->fetchAll();
} catch (Throwable $e) { $historyPlans = []; }

$prevWeek = date('Y-m-d', strtotime($weekStart.' -7 day'));
$nextWeek = date('Y-m-d', strtotime($weekStart.' +7 day'));
$weekEnd  = date('Y-m-d', strtotime($weekStart.' +6 day'));

/* ---- AJAX: بازسازی کل گرید بدون رفرش صفحه ---- */
if (($_GET['ajax'] ?? '') === 'grid') {
    header('Content-Type: application/json; charset=utf-8');
    $freshGrid = tasks_grid((int)$plan['id']);
    $cells = [];
    $normal = 0; $special = 0;
    for ($d = 0; $d < 7; $d++) {
        for ($ux = 0; $ux < 9; $ux++) {
            $list = $freshGrid[$d][$ux] ?? [];
            $html = '';
            foreach ($list as $t) { $html .= builder_task_pill($t); }
            $cells[] = ['d' => $d, 'u' => $ux, 'html' => $html];
            if ($ux === 8) $special += count($list); else $normal += count($list);
        }
    }
    echo json_encode(['ok' => true, 'cells' => $cells, 'normal' => $normal, 'special' => $special], JSON_UNESCAPED_UNICODE);
    exit;
}

panel_start('برنامه‌ریز هفتگی', '', 'admin', 'plans', ['form-bits.css','builder.css']);
?>
<div class="pb-bar">
  <div class="pb-ident">
    <a href="<?= url('admin/students.php') ?>" class="pb-back" data-tip="بازگشت به دانش‌آموزان" aria-label="بازگشت">
      <?= icon('arrow-right',18) ?>
    </a>
    <span class="u-ava"><?= e(avatar_letters($student['full_name'])) ?></span>
    <div class="pb-who">
      <b><?= e($student['full_name']) ?></b>
      <span><?= e($student['field'] ?: 'بدون رشته') ?><?= $student['grade'] ? ' · ' . e($student['grade']) : '' ?></span>
    </div>
  </div>

  <div class="pb-week">
    <a href="?student=<?= $studentId ?>&week=<?= $prevWeek ?>" class="pb-nav" data-tip="هفته قبل" aria-label="هفته قبل"><?= icon('chevron-right',17) ?></a>
    <div class="pb-week-lbl">
      <b><?= jalali_range($weekStart, $weekEnd) ?></b>
      <span><?= $plan['status']==='published' ? 'منتشر شده' : 'پیش‌نویس' ?> · <?= fa_num($progress['total']) ?> تسک</span>
    </div>
    <a href="?student=<?= $studentId ?>&week=<?= $nextWeek ?>" class="pb-nav" data-tip="هفته بعد" aria-label="هفته بعد"><?= icon('chevron-left',17) ?></a>
  </div>

  <div class="pb-actions">
    <span class="save-status" id="saveStatus"><?= icon('check-circle',15) ?> ذخیره خودکار</span>
    <button class="pb-tool-btn" id="pbToolsBtn" type="button" aria-expanded="false" aria-controls="pbTools">
      <?= icon('sliders',16) ?> <span>ابزار</span>
    </button>
    <button class="btn btn-<?= $plan['status']==='published' ? 'ghost' : 'gold' ?> btn-sm pb-publish" id="publishBtn" data-status="<?= e($plan['status']) ?>">
      <?= $plan['status']==='published' ? icon('edit',15).' بازگشت به پیش‌نویس' : icon('rocket',15).' انتشار' ?>
    </button>
  </div>
</div>

<div class="pb-tools" id="pbTools" hidden>
  <div class="pb-tool">
    <b><?= icon('copy',15) ?> کپی از هفته قبل</b>
    <span>تسک‌های هفته گذشته را در این هفته بازسازی می‌کند.</span>
    <button class="btn btn-ghost btn-sm" id="copyWeekBtn" type="button">اجرا</button>
  </div>
  <?php if ($historyPlans): ?>
  <div class="pb-tool">
    <b><?= icon('history',15) ?> حافظه برنامه‌ها</b>
    <span>یک برنامه قبلی را جایگزین این هفته کنید.</span>
    <div class="pb-tool-row">
      <select class="select" id="historyPlanSelect">
        <option value="">انتخاب برنامه…</option>
        <?php foreach ($historyPlans as $hp):
          $hpEnd = date('Y-m-d', strtotime($hp['week_start'].' +6 day')); ?>
        <option value="<?= (int)$hp['id'] ?>"><?= jalali_range($hp['week_start'], $hpEnd) ?> · <?= fa_num((int)$hp['task_count']) ?> تسک</option>
        <?php endforeach; ?>
      </select>
      <button class="btn btn-sage btn-sm" id="applyHistoryPlanBtn" type="button"><?= icon('download',14) ?> جایگذاری</button>
    </div>
  </div>
  <?php endif; ?>
  <?php if ($copyTargets): ?>
  <div class="pb-tool">
    <b><?= icon('users',15) ?> کپی برای دانش‌آموز دیگر</b>
    <span>همین هفته را برای دانش‌آموز دیگری پیش‌نویس می‌کند.</span>
    <div class="pb-tool-row">
      <select class="select" id="copyTargetStudent">
        <option value="">انتخاب دانش‌آموز…</option>
        <?php foreach ($copyTargets as $cs): ?>
        <option value="<?= (int)$cs['id'] ?>"><?= e($cs['full_name']) ?></option>
        <?php endforeach; ?>
      </select>
      <button class="btn btn-sage btn-sm" id="copyToStudentBtn" type="button"><?= icon('send',14) ?> انتقال</button>
    </div>
  </div>
  <?php endif; ?>
  <div class="pb-tool pb-tool--wide">
    <b><?= icon('zap',15) ?> درج سریع چندتسکی</b>
    <span>هر خط یک تسک. مثال: <code>زیست ۴۰ تست ۹۰ @شنبه</code> یا <code>شیمی ۳۰ تست</code></span>
    <textarea class="input pb-quick-input" id="bulkInput" rows="4" placeholder="زیست ۴۰ تست ۹۰ @شنبه
شیمی ۳۰ تست ۷۵
ریاضی ۳۵ تست ۷۰ @دوشنبه"></textarea>
    <div class="pb-tool-row">
      <span class="pb-quick-preview" id="bulkPreview">۰ تسک آماده</span>
      <button class="btn btn-gold btn-sm" id="bulkApplyBtn" type="button"><?= icon('check',14) ?> ثبت همه</button>
    </div>
  </div>
  <div class="pb-tool">
    <b><?= icon('sparkles',15) ?> واحد ویژه پیش‌فرض</b>
    <span>روزخوانی، مرور و آزمونک را برای روزهای خالی می‌سازد.</span>
    <button class="btn btn-ghost btn-sm" id="seedSpecialBtn" type="button">تکمیل</button>
  </div>
  <div class="pb-tool pb-tool--danger">
    <b><?= icon('trash',15) ?> حذف کل برنامه</b>
    <span>همه تسک‌های این هفته پاک می‌شود.</span>
    <button class="btn btn-ghost btn-sm" id="clearPlanBtn" type="button">حذف</button>
  </div>
</div>

<div class="pb-keys" aria-hidden="true">
  <span><kbd></kbd><kbd></kbd><kbd><?= icon('arrow-right',15) ?></kbd><kbd><?= icon('arrow-left',15) ?></kbd> جابه‌جایی خانه</span>
  <span><kbd>N</kbd> تسک جدید</span>
  <span><kbd>E</kbd> ویرایش</span>
  <span><kbd>C</kbd> کپی</span>
  <span><kbd>Delete</kbd> حذف</span>
  <span><kbd>Esc</kbd> لغو</span>
</div>

<span class="copy-hint" id="copyHint" style="display:none">
  <?= icon('copy',14) ?> <span id="copyHintText">برای کپی، خانه مقصد را بزنید</span>
  <button type="button" id="stopPasteBtn" class="copy-hint-stop" data-tip="پایان کپی (Esc)"><?= icon('close',13) ?></button>
</span>

<!-- grid -->
<div class="plan-wrap" data-density="<?= e($plannerCfg['gridDensity']) ?>">
  <table class="plan-grid" id="planGrid" data-plan="<?= (int)$plan['id'] ?>">
    <thead>
      <tr>
        <th class="day-col">روز / واحد</th>
        <?php
          // واحدهایی که هیچ روزی تسک ندارند کم‌رنگ می‌شوند تا چشم اول به خانه‌های واقعی برود
          $unitFilled = [];
          foreach (UNIT_NAMES as $ui0 => $un0) {
              $c0 = 0;
              for ($d0 = 0; $d0 < 7; $d0++) { $c0 += count($grid[$d0][$ui0] ?? []); }
              $unitFilled[$ui0] = $c0;
          }
        ?>
        <?php foreach (UNIT_NAMES as $ui=>$un): ?>
        <th class="<?= $ui===8?'special':'' ?><?= $unitFilled[$ui]===0 ? ' is-empty-unit' : '' ?>">
          <div class="unit-head">
            <span class="unit-name"><?= e($un) ?></span>
            <button type="button" class="unit-clear" data-clear-unit="<?= $ui ?>" data-tip="حذف این واحد در کل هفته" aria-label="حذف کل واحد">
              <?= icon('trash',13) ?>
            </button>
          </div>
        </th>
        <?php endforeach; ?>
      </tr>
    </thead>
    <tbody>
      <?php foreach (DAY_NAMES as $di=>$dn): ?>
      <tr>
        <td class="day-cell">
          <?= e($dn) ?>
          <span class="dnum"><?= jalali_date(date('Y-m-d', strtotime($weekStart." +$di day"))) ?></span>
          <button class="btn-icon btn btn-ghost btn-sm" style="margin-top:6px;width:26px;height:26px" data-clear-day="<?= $di ?>" data-tip="پاک‌کردن روز"><?= icon('trash',13) ?></button>
        </td>
        <?php foreach (UNIT_NAMES as $ui=>$un): ?>
        <td class="cell <?= $ui===8?'special':'' ?><?= empty($grid[$di][$ui]) ? ' is-empty' : '' ?>" data-day="<?= $di ?>" data-unit="<?= $ui ?>">
          <div class="cell-tasks">
          <?php foreach (($grid[$di][$ui] ?? []) as $t): ?>
            <?= builder_task_pill($t) ?>
          <?php endforeach; ?>
          </div>
          <div class="cell-add"><?= icon('plus',18) ?></div>
        </td>
        <?php endforeach; ?>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<div class="plan-summary">
  <div class="ps-item"><span class="icon-tile sage" style="width:38px;height:38px"><?= icon('list',18) ?></span><div><div class="v" id="sumTotal"><?= fa_num($progress['total']) ?></div><div class="k">کل تسک‌ها</div></div></div>
  <div class="ps-item"><span class="icon-tile" style="width:38px;height:38px"><?= icon('check-circle',18) ?></span><div><div class="v" id="sumDone"><?= fa_num($normalTaskCount) ?></div><div class="k">واحدهای عادی پرشده</div></div></div>
  <div class="ps-item" style="flex:1;min-width:200px"><div style="flex:1;width:100%"><div class="between" style="font-size:.78rem;margin-bottom:5px"><span class="k">تسک‌های واحد ویژه</span><span class="v" id="sumPct" style="font-size:.95rem"><?= fa_num($specialTaskCount) ?></span></div><div class="progress"><span id="sumBar" style="width:<?= $normalFillPct ?>%"></span></div></div></div>
</div>

<div class="copy-plan-panel red-tasks-mini red-tasks-closed">
  <div><b><span class="ico-inline"><?= icon('x',15) ?></span> تسک‌های قرمز این هفته</b><span class="muted">در یک پنجره مرتب نمایش داده می‌شود.</span></div>
  <button class="btn btn-ghost btn-sm red-modal-btn" type="button" data-modal="redTasksModal">مشاهده <span><?= fa_num(count($redTasks)) ?></span></button>
</div>

<div class="modal-backdrop" id="redTasksModal">
  <div class="modal red-modal">
    <div class="modal-head">
      <h3><span class="ico-inline"><?= icon('x',17) ?></span> تسک‌های قرمز</h3>
      <button class="modal-close" data-close><?= icon('close',18) ?></button>
    </div>
    <div class="red-modal-top">
      <a href="?student=<?= $studentId ?>&week=<?= $prevWeek ?>" class="btn btn-ghost btn-sm"><?= icon('chevron-right',15) ?> هفته قبل</a>
      <div class="red-range"><?= jalali_date($weekStart) ?> تا <?= jalali_date($weekEnd) ?></div>
      <a href="?student=<?= $studentId ?>&week=<?= $nextWeek ?>" class="btn btn-ghost btn-sm">هفته بعد <?= icon('chevron-left',15) ?></a>
    </div>
    <?php if(!$redTasks): ?>
      <div class="empty-state" style="padding:34px"><div class="es-ico"><?= icon('check',15) ?></div>برای این بازه تسک قرمزی ثبت نشده</div>
    <?php else: ?>
    <div class="compact-task-list red-modal-list">
      <?php foreach ($redTasks as $rt): ?>
        <div class="compact-task red"><b><?= e(DAY_NAMES[(int)$rt['day_index']]) ?> · <?= e($rt['title']) ?></b><span><?= e(TASK_TYPES[$rt['task_type']]['label']??'') ?><?= !empty($rt['source'])?' · '.e($rt['source']):'' ?></span></div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</div>

<!-- ===== task editor modal (full-screen, no-scroll) ===== -->
<div class="modal-backdrop" id="taskModal">
  <div class="modal tm2" role="dialog" aria-modal="true" aria-labelledby="taskModalTitle">
    <header class="tm2-head">
      <div class="tm2-head-id">
        <span class="tm2-ico" id="taskHeadIco"><?= icon('plus',18) ?></span>
        <div class="tm2-head-tx">
          <h3 id="taskModalTitle">افزودن تسک</h3>
          <span id="taskModalSub">روز و واحد مقصد در پایین مشخص است.</span>
        </div>
      </div>
      <div class="tm2-head-ctx">
        <span class="tm2-chip" id="tmDayChip"></span>
        <span class="tm2-chip" id="tmUnitChip"></span>
      </div>
      <button class="modal-close" data-close aria-label="بستن" data-tip="بستن (Esc)"><?= icon('close',18) ?></button>
    </header>

    <form id="taskForm" class="tm2-form">
      <input type="hidden" name="id" id="taskId">
      <input type="hidden" name="day_index" id="taskDay">
      <input type="hidden" name="unit_index" id="taskUnit">
      <input type="hidden" name="task_type" id="taskType" value="study_test">

      <div class="tm2-body">
        <!-- ============ ستون ۱: چه کاری ============ -->
        <section class="tm2-col tm2-col--main">
          <div class="tm2-step">
            <span class="tm2-step-n">۱</span>
            <label><?= icon('book',14) ?> درس</label>
          </div>
          <div class="subj-chips tm2-chips" id="subjChips">
            <?php // roving: کل گروه چیپ‌های درس یک توقف Tab است ?>
            <button type="button" class="subj-chip active" data-subject="" tabindex="0">بدون درس</button>
            <?php foreach ($subjects as $s): ?>
            <button type="button" class="subj-chip" data-subject="<?= (int)$s['id'] ?>" tabindex="-1">
              <span class="subj-dot" style="background:<?= e($s['color'] ?? '#6b8872') ?>"></span><?= e($s['name']) ?>
            </button>
            <?php endforeach; ?>
          </div>
          <select class="select" id="f_subject" name="subject_id" hidden>
            <option value="">— بدون درس —</option>
            <?php foreach ($subjects as $s): ?>
            <option value="<?= (int)$s['id'] ?>"><?= e($s['name']) ?></option>
            <?php endforeach; ?>
          </select>

          <div class="tm2-chapter" id="chapterStepField">
            <div class="chap-picker-wrap" id="chapPickerWrap" hidden>
              <button type="button" class="btn btn-sage btn-sm" id="chapPickerBtn"><?= icon('book-open',14) ?> انتخاب فصل / درس</button>
              <span class="tm2-note">فهرست فصل‌های رشته‌ی <?= e($student['field'] ?: '—') ?></span>
            </div>
            <div class="tm2-note no-chapter-hint">با انتخاب درس، فهرست فصل‌ها باز می‌شود.</div>
          </div>

          <div class="tm2-step tm2-step--tight">
            <span class="tm2-step-n">۲</span>
            <label for="f_title">عنوان تسک</label>
            <span class="tm2-hint" id="titleHint">خودکار پر می‌شود</span>
          </div>
          <input class="input" id="f_title" name="title" placeholder="مثلاً «زیست ف۴ — تست ترکیبی»" autocomplete="off" data-autofocus>

          <div class="tm2-step tm2-step--tight">
            <span class="tm2-step-n">۳</span>
            <label><?= icon('tasks',14) ?> نوع تسک</label>
          </div>
          <div class="type-grid tm2-types" id="typeGrid">
            <?php foreach (TASK_TYPES as $k=>$tt): ?>
            <?php // roving tabindex: فقط گزینه‌ی فعال در مسیر Tab است، بقیه با کلیدهای جهت‌دار
            ?><div class="type-opt <?= $k==='study_test'?'active':'' ?>" data-type="<?= $k ?>" role="radio" tabindex="<?= $k==='study_test'?'0':'-1' ?>" aria-checked="<?= $k==='study_test'?'true':'false' ?>">
              <span class="icon-tile <?= in_array($k,['test','exam'])?'':'sage' ?>"><?= icon($tt['icon'],16) ?></span>
              <div class="t"><?= e($tt['label']) ?></div>
            </div>
            <?php endforeach; ?>
          </div>
        </section>

        <!-- ============ ستون ۲: جزئیات و مقدار ============ -->
        <section class="tm2-col tm2-col--side">
          <div class="tm2-panel">
            <div class="tm2-panel-h"><?= icon('target',14) ?> مقدار و مدت</div>
            <div class="tm2-quick" id="quickTargets">
              <?php foreach ([10,20,30,40,50,60] as $qv): ?>
              <button type="button" class="tm2-qbtn" data-target="<?= $qv ?>"><?= fa_num($qv) ?></button>
              <?php endforeach; ?>
            </div>
            <div class="tm2-duo">
              <div class="field">
                <label for="f_target">مقدار هدف</label>
                <input class="input" id="f_target" name="target_count" type="number" min="0" inputmode="numeric" placeholder="۴۰">
              </div>
              <div class="field">
                <label for="f_unit">واحد</label>
                <select class="select" id="f_unit" name="target_unit">
                  <?php foreach (['تست','سوال','صفحه','درسنامه','دقیقه','ساعت','فصل','مبحث'] as $tu): ?>
                  <option><?= e($tu) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>
            <div class="tm2-quick" id="quickDurations">
              <?php foreach ([30,45,60,90,120] as $dv): ?>
              <button type="button" class="tm2-qbtn" data-dur="<?= $dv ?>"><?= fa_num($dv) ?><small>د</small></button>
              <?php endforeach; ?>
              <select class="select tm2-dursel" id="f_dur" name="duration_min">
                <option value="">مدت</option>
                <?php foreach ([15=>'۱۵ دقیقه',30=>'۳۰ دقیقه',45=>'۴۵ دقیقه',50=>'۵۰ دقیقه',60=>'۶۰ دقیقه',75=>'۷۵ دقیقه',90=>'۹۰ دقیقه',120=>'۱۲۰ دقیقه',150=>'۱۵۰ دقیقه',180=>'۱۸۰ دقیقه'] as $dm=>$dl): ?>
                <option value="<?= $dm ?>"><?= e($dl) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <div class="tm2-panel">
            <div class="tm2-panel-h"><?= icon('book',14) ?> منبع و توضیح</div>
            <input class="input" id="f_source" name="source" list="srcSuggest" placeholder="منبع — کتاب درسی، آزمون ماز…" autocomplete="off">
            <datalist id="srcSuggest">
              <option value="کتاب درسی"></option><option value="آزمون ماز"></option>
              <option value="آزمون قلم‌چی"></option><option value="آزمون گزینه دو"></option>
              <option value="جزوه کلاس"></option><option value="ویدیو/فیلم آموزشی"></option>
              <option value="کتاب تست"></option><option value="بانک تست"></option>
            </datalist>
            <textarea class="input tm2-desc" id="f_desc" name="description" rows="2" placeholder="توضیح کوتاه برای دانش‌آموز…"></textarea>
            <div class="tm2-prio">
              <span>اولویت</span>
              <select class="select" id="f_prio" name="priority">
                <option value="">عادی</option>
                <option value="high">بالا</option>
                <option value="low">پایین</option>
              </select>
            </div>
          </div>

          <div class="tm2-preview" id="taskPreview">
            <span class="tm2-preview-lbl"><?= icon('eye',13) ?> پیش‌نمایش</span>
            <div class="task-pill tm2-pvpill" id="previewPill">
              <span class="tp-title" id="pvTitle">تسک</span>
              <span class="tp-meta" id="pvMeta"></span>
              <span class="tp-type" id="pvType">درسنامه + تست</span>
            </div>
          </div>
        </section>
      </div>

      <footer class="tm2-foot">
        <button type="button" class="btn btn-ghost btn-sm tm2-del" id="deleteTaskBtn" style="display:none"><?= icon('trash',15) ?> حذف</button>
        <button type="button" class="btn btn-ghost btn-sm" id="saveNextBtn" data-tip="ذخیره در همین خانه و نوشتن تسک بعدی — درس و نوع فعلی حفظ می‌شوند"><?= icon('plus',15) ?> ذخیره و بعدی</button>
        <button type="button" class="btn btn-ghost btn-sm" id="saveRepeatBtn" data-tip="همین تسک را در چند روز دیگرِ همین واحد هم بگذار"><?= icon('calendar',15) ?> تکرار در روزهای…</button>
        <span class="tm2-foot-hint"><kbd>Enter</kbd> ذخیره · <kbd>Esc</kbd> بستن</span>
        <span class="tm2-foot-hint" id="tmFootNextHint"><kbd>Ctrl</kbd><kbd>Shift</kbd><kbd>Enter</kbd> ذخیره و بعدی</span>
        <button type="submit" class="btn btn-gold tm2-save"><?= icon('check',16) ?> ذخیره تسک</button>
      </footer>
    </form>
  </div>
</div>

<!-- ===== chapter picker modal ===== -->
<div class="modal-backdrop" id="chapterPickerModal">
  <div class="modal chapter-picker-modal">
    <div class="modal-head">
      <div>
        <h3><?= icon('book-open',20) ?> انتخاب فصل / درس</h3>
        <span class="muted" style="font-size:.78rem">کتاب و فصل یا درس‌های موردنظر را انتخاب کنید؛ عنوان تسک خودکار پر می‌شود</span>
      </div>
      <button class="modal-close" data-close><?= icon('close',18) ?></button>
    </div>
    <div class="chapter-picker-body" id="chapterPickerBody">
      <div class="empty-state" style="padding:40px"><span class="spinner" style="width:28px;height:28px"></span><span>در حال بارگذاری فصل‌ها…</span></div>
    </div>
    <div class="chapter-picker-footer">
      <button type="button" class="btn btn-ghost btn-sm" data-close>بستن</button>
      <button type="button" class="btn btn-gold btn-sm" id="applyChapterSelectionBtn"><?= icon('check',15) ?> ثبت انتخاب</button>
    </div>
  </div>
</div>

<!-- ===== right-click context menu ===== -->
<div class="ctx-menu" id="ctxMenu" role="menu" hidden>
  <button type="button" class="ctx-item" data-act="edit"><?= icon('edit',15) ?> ویرایش تسک</button>
  <button type="button" class="ctx-item" data-act="copy"><?= icon('copy',15) ?> کپی تسک</button>
  <button type="button" class="ctx-item" data-act="copy_next_day"><?= icon('copy',15) ?> کپی به روز بعد</button>
  <button type="button" class="ctx-item" data-act="move_next_day"><?= icon('arrow-left',15) ?> انتقال به روز بعد</button>
  <button type="button" class="ctx-item" data-act="move_special"><?= icon('sparkles',15) ?> انتقال به واحد ویژه</button>
  <button type="button" class="ctx-item" data-act="duplicate_week"><?= icon('calendar',15) ?> تکرار در همه روزهای هفته</button>
  <button type="button" class="ctx-item" data-act="move_day_pick"><?= icon('arrow-left',15) ?> انتقال به روز…</button>
  <div class="ctx-sep"></div>
  <button type="button" class="ctx-item danger" data-act="delete"><?= icon('trash',15) ?> حذف تسک</button>
</div>
<!-- ===== right-click menu for empty cell ===== -->
<div class="ctx-menu" id="ctxCell" role="menu" hidden>
  <button type="button" class="ctx-item" data-act="add"><?= icon('plus',15) ?> افزودن تسک</button>
  <button type="button" class="ctx-item" data-act="paste"><?= icon('copy',15) ?> پیست تسک کپی‌شده</button>
  <div class="ctx-sep"></div>
  <button type="button" class="ctx-item danger" data-act="clear_cell"><?= icon('trash',15) ?> خالی‌کردن این خانه</button>
</div>

<script>
  window.API_TASKS = '<?= url('api/tasks.php') ?>';
  window.BUILDER_REFRESH = '<?= url('admin/plan_builder.php?student='.(int)$studentId.'&week='.$weekStart.'&ajax=grid') ?>';
  window.API_CHAPTERS = '<?= url('api/chapters.php') ?>';
  window.STUDENT_ID = <?= (int)$studentId ?>;
  window.NOTIF_URL = '<?= url('api/notifications.php') ?>';
  window.NOTIF_READ_URL = '<?= url('api/notifications.php?read=1') ?>';
  window.TASK_TYPES = <?= json_encode(array_map(fn($k)=>['label'=>TASK_TYPES[$k]['label']], array_combine(array_keys(TASK_TYPES),array_keys(TASK_TYPES))), JSON_UNESCAPED_UNICODE) ?>;
  window.PLANNER_CFG = <?= json_encode($plannerCfg, JSON_UNESCAPED_UNICODE) ?>;
  window.PLANNER_UNITS = <?= json_encode(array_values(UNIT_NAMES), JSON_UNESCAPED_UNICODE) ?>;
  window.ICN_BOOK = <?= json_encode(icon('book-open',34), JSON_UNESCAPED_UNICODE) ?>;
  window.ICN_ALERT = <?= json_encode(icon('info',34), JSON_UNESCAPED_UNICODE) ?>;
  window.ICN_EDIT = <?= json_encode(icon('edit',15), JSON_UNESCAPED_UNICODE) ?>;
  window.ICN_ROCKET = <?= json_encode(icon('rocket',15), JSON_UNESCAPED_UNICODE) ?>;
  window.SUBJECTS = <?= json_encode(array_map(fn($s)=>[
      'id'=>(int)$s['id'],'name'=>$s['name'],'color'=>$s['color'] ?? '#6b8872',
      'testDefault'=>subject_test_default($s['name'])
  ], $subjects), JSON_UNESCAPED_UNICODE) ?>;
</script>
<?php
panel_end(['builder.js']);

/* ---- normalize current plan capacity for advisor builder ---- */
function normalize_builder_plan_capacity(int $planId): void {
    try {
        db()->prepare("DELETE t1 FROM tasks t1
            JOIN tasks t2 ON t1.plan_id=t2.plan_id
             AND t1.day_index=t2.day_index
             AND t1.unit_index=t2.unit_index
             AND t1.unit_index<>8
             AND t1.id>t2.id
            WHERE t1.plan_id=?")->execute([$planId]);
    } catch (Throwable $e) {}
    try {
        $st = db()->prepare('SELECT id, day_index FROM tasks WHERE plan_id=? AND unit_index=8 ORDER BY day_index, sort_order, id');
        $st->execute([$planId]);
        $seen = []; $del = [];
        foreach ($st->fetchAll() as $r) {
            $d = (int)$r['day_index']; $seen[$d] = ($seen[$d] ?? 0) + 1;
            if ($seen[$d] > 3) $del[] = (int)$r['id'];
        }
        if ($del) db()->prepare('DELETE FROM tasks WHERE id IN ('.implode(',', array_fill(0,count($del),'?')).')')->execute($del);
    } catch (Throwable $e) {}
}

/* ---- seed default special unit once for empty plans ---- */
function ensure_special_defaults_for_empty_plan(int $planId): void {
    $marker = '[special_defaults_seeded]';
    $p = db()->prepare('SELECT * FROM plans WHERE id=? LIMIT 1');
    $p->execute([$planId]);
    $plan = $p->fetch();
    if (!$plan) return;
    if (str_contains((string)($plan['note'] ?? ''), $marker)) return;
    $cnt = db()->prepare('SELECT COUNT(*) FROM tasks WHERE plan_id=?');
    $cnt->execute([$planId]);
    if ((int)$cnt->fetchColumn() > 0) return;
    $cfg = advisor_settings((int)($plan['advisor_id'] ?? 0));
    $rMin = min(45, (int)$cfg['special_reading_min']); $eMin = (int)$cfg['special_exam_min'];
    $ins = db()->prepare('INSERT INTO tasks (plan_id,student_id,title,task_type,day_index,unit_index,target_count,target_unit,duration_min,priority,sort_order) VALUES (?,?,?,?,?,?,?,?,?,?,?)');
    for ($day=0; $day<7; $day++) {
        $ins->execute([$planId,$plan['student_id'],'روزخوانی','reading',$day,8,1,'ساعت',$rMin,'normal',1]);
        $ins->execute([$planId,$plan['student_id'],'مرور ویژه','review',$day,8,15,'دقیقه',15,'normal',2]);
        $ins->execute([$planId,$plan['student_id'],'آزمونک','exam',$day,8,50,'دقیقه',$eMin,'normal',3]);
    }
    $note = trim((string)($plan['note'] ?? ''));
    $note = $note ? ($note . "\n" . $marker) : $marker;
    db()->prepare('UPDATE plans SET note=? WHERE id=?')->execute([$note,$planId]);
}

/* ---- تعداد تستِ پیش‌فرضِ هر درس (برگرفته از الگوی برنامه‌ی واقعی) ---- */
function subject_test_default(string $name): int {
    $n = trim($name);
    // زیست‌شناسی  ۴۰ تست
    if (strpos($n, 'زیست') !== false) return 40;
    // ریاضی/حسابان/هندسه/گسسته/ریاضی جامع  ۳۵ تست
    foreach (['ریاضی جامع','ریاضی','حسابان','هندسه','گسسته'] as $k) if (strpos($n, $k) !== false) return 35;
    // شیمی و فیزیک  ۳۰ تست
    foreach (['شیمی','فیزیک'] as $k) if (strpos($n, $k) !== false) return 30;
    // عمومی‌ها  ۲۰ تست
    foreach (['ادبیات','عربی','دینی','زبان','هویت','سلامت'] as $k) if (strpos($n, $k) !== false) return 20;
    return 30;
}

/* ---- helper: pill markup (server-side, mirrors JS) ---- */
function builder_task_pill(array $t): string {
    // در پنل مشاور، برنامه به‌صورت خام نمایش داده می‌شود و وضعیت اجرای دانش‌آموز روی رنگ/ظاهر تسک اثر نمی‌گذارد.
    $st = task_status($t);
    $done = '';
    $meta = [];
    if ($t['target_count']!==null) $meta[] = '<b>'.fa_num($t['target_count']).'</b> '.e($t['target_unit']);
    if ($t['duration_min']) $meta[] = '<b>'.fa_num($t['duration_min']).'</b> دقیقه';
    if (($t['course_percent'] ?? null) !== null) $meta[] = '<b>'.fa_num((int)$t['course_percent']).'٪</b> کورس';
    $metaStr = implode('<i class="tp-dot">·</i>', $meta);
    $src = trim((string)($t['source'] ?? ''));
    $type = TASK_TYPES[$t['task_type']]['label'] ?? $t['task_type'];
    return '<div class="task-pill type-'.e($t['task_type']).' '.$done.'" draggable="true" data-id="'.(int)$t['id'].'"'
        .' data-json="'.e(json_encode([
            'id'=>(int)$t['id'],'title'=>$t['title'],'description'=>$t['description'],'source'=>$src,'task_type'=>$t['task_type'],
            'day_index'=>(int)$t['day_index'],'unit_index'=>(int)$t['unit_index'],
            'target_count'=>$t['target_count']!==null?(int)$t['target_count']:'','target_unit'=>$t['target_unit'],
            'duration_min'=>$t['duration_min']!==null?(int)$t['duration_min']:'','priority'=>$t['priority'],
            'subject_id'=>$t['subject_id']!==null?(int)$t['subject_id']:'',
            'is_done'=>(int)$t['is_done'],'completion_status'=>$st,
        ], JSON_UNESCAPED_UNICODE)).'">'
        .'<div class="tp-actions">'
        .'<button class="tp-copy" data-copy data-tip="کپی تسک (C)" aria-label="کپی تسک">'.icon('copy',12).'</button>'
        .'<button class="tp-del" data-del data-tip="حذف (Delete)" aria-label="حذف تسک">'.icon('close',12).'</button>'
        .'</div>'
        .'<span class="tp-title">'.e($t['title']).'</span>'
        .($metaStr?'<span class="tp-meta">'.$metaStr.'</span>':'')
        .($src?'<span class="tp-src">'.icon('book',11).' '.e($src).'</span>':'')
        .'<span class="tp-type">'.e($type).'</span>'
        .'</div>';
}
