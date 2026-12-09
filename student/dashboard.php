<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/models.php';
require_once __DIR__ . '/../includes/reporting.php';
require_once __DIR__ . '/../includes/review_scheduler.php';
require_once __DIR__ . '/../includes/panel_layout.php';
boot_session();
require_role('student');
user_mood_schema_ready();
$u = get_user((int)current_user()['id']);
$webNotifEnabled = advisor_feature_enabled((int)($u['advisor_id'] ?? 0), 'web_notifications');
$todayMood = current_mood_key($u);

$todayTasks = student_today_tasks((int)$u['id']);
$week = student_week_stats((int)$u['id']);
$chart = student_week_chart((int)$u['id']);
if (advisor_feature_enabled((int)($u['advisor_id'] ?? 0), 'review_enabled')) {
    review_due_notifications((int)$u['id']);
    $reviewCounts = review_counts((int)$u['id']);
} else { $reviewCounts = ['due'=>0,'upcoming'=>0,'done'=>0]; }
$pendingReports = report_pending_items((int)$u['id']);
$todayIdx = persian_day_index(date('Y-m-d'));
$todayScore = array_sum(array_map(fn($t)=>task_score($t), $todayTasks));
$todayDone = count(array_filter($todayTasks, fn($t)=>task_status($t)==='full'));
$todayPartial = count(array_filter($todayTasks, fn($t)=>task_status($t)==='partial'));
$todayTotal = count($todayTasks);
$todayPct = $todayTotal ? round($todayScore/$todayTotal*100) : 0;

$hour = (int)date('H');
$greet = $hour<12 ? 'صبح بخیر' : ($hour<17 ? 'ظهر بخیر' : ($hour<20 ? 'عصر بخیر' : 'شب بخیر'));
$first = explode(' ', (string)$u['full_name'])[0];

$maxBar = max(1, max(array_map(fn($c)=>max((float)$c['total'], (float)$c['done']),$chart))); 

require_once __DIR__ . '/../includes/meetings.php';
meetings_schema_ready();
$todayMeetings = [];
try {
    $todayMeetings = db()->query('SELECT * FROM consultation_sessions WHERE student_id='.(int)$u['id'].' AND session_date="'.date('Y-m-d').'" AND status="scheduled"')->fetchAll();
} catch (Throwable $e) {
    error_log($e->getMessage());
}

panel_start('خانه', jalali_date('now'), 'student', 'dashboard', ['student.css']);
?>

<?php foreach($todayMeetings as $tm):
  $tmIsClass = ($tm['session_type'] ?? 'consultation') === 'class';
  $tmTypeLabel = $tmIsClass ? 'کلاس درسی' : 'جلسه مشاوره';
?>
<div class="notice notice--gold notice--today">
  <span class="notice-ico"><?= icon($tmIsClass ? 'board' : 'clock', 20) ?></span>
  <div class="notice-body">
    <b><?= e($tmTypeLabel) ?> امروز: «<?= e($tm['title']) ?>»</b>
    <span class="notice-sub">
      <?php if ($tm['session_time']): ?>
        ساعت <bdi><?= fa_num(substr((string)$tm['session_time'], 0, 5)) ?></bdi>
      <?php else: ?>
        ساعت توافقی
      <?php endif; ?>
      — لطفاً آماده باشید.
    </span>
  </div>
  <a href="<?= url('student/meetings.php') ?>" class="btn btn-gold btn-sm">مشاهده جلسه</a>
</div>
<?php endforeach; ?>

<!-- greeting -->
<section class="hero-greet reveal in" aria-label="خلاصه امروز">
  <div class="hg-head">
    <div class="hg-id">
      <span class="hg-greet"><?= e($greet) ?></span>
      <h2 class="hg-name"><?= e($first) ?> عزیز</h2>
    </div>
    <span class="hg-streak" data-tip="روزهای پیوسته مطالعه">
      <?= icon('fire', 14) ?>
      <bdi><?= fa_num($u['streak']) ?></bdi>
      <span>روز پیاپی</span>
    </span>
  </div>

  <div class="hg-progress">
    <div class="hg-progress-row">
      <span class="hg-progress-lbl">پیشرفت امروز</span>
      <div class="progress hg-bar"><span data-w="<?= $todayPct ?>" style="width:0"></span></div>
      <span class="hg-progress-val"><?= fa_pct($todayPct) ?></span>
    </div>
    <div class="hg-progress-legend">
      <span class="lg lg--full"><?= icon('check-circle', 13) ?> کامل <b><?= fa_num($todayDone) ?></b></span>
      <span class="lg lg--partial"><?= icon('circle', 13) ?> ناقص <b><?= fa_num($todayPartial) ?></b></span>
      <span class="lg lg--rest">باقی‌مانده <b><?= fa_num(max(0, $todayTotal - $todayDone - $todayPartial)) ?></b></span>
    </div>
  </div>

  <div class="hg-mood">
    <span class="hg-mood-label">حال امروزت چطوره؟</span>
    <div class="mood-row" id="moodRow" role="group" aria-label="حال امروز">
      <?php foreach (['happy'=>'عالی','ok'=>'خوب','meh'=>'معمولی','tired'=>'خسته','stressed'=>'پراسترس'] as $key=>$lbl): ?>
      <button class="mood-btn <?= $todayMood===$key ? 'active' : '' ?>" data-mood="<?= $key ?>" type="button"
              aria-label="<?= e($lbl) ?>" title="<?= e($lbl) ?>">
        <?= mood_face_icon($key) ?>
        <span class="mood-tip"><?= e($lbl) ?></span>
      </button>
      <?php endforeach; ?>
    </div>
  </div>
</section>




<?php if($webNotifEnabled): ?>
<div class="panel notif-permission mb-4" style="display:none">
  <div><b><?= icon('bell', 16) ?> اعلان مرورها را فعال کن</b><span>برای اینکه وب‌اپ زمان مرورهای مهم را روی گوشی یادآوری کند، اجازه اعلان را فعال کن.</span></div>
  <button class="btn btn-gold btn-sm" type="button" data-notif-enable>فعال‌سازی اعلان</button>
</div>
<script>if('Notification' in window && Notification.permission==='default') document.currentScript.previousElementSibling.style.display='flex';</script>
<?php endif; ?>

<?php if(($reviewCounts['due'] ?? 0) > 0): ?>
<div class="panel review-due-banner reveal" data-d="1" style="margin-bottom:18px">
  <div><b><?= icon('repeat',16) ?> وقت مرور فاصله‌دار</b><span><?= fa_num($reviewCounts['due']) ?> مبحث برای مرور آماده است.</span></div>
  <a class="btn btn-gold btn-sm" href="<?= url('student/reviews.php') ?>">مشاهده مرورها</a>
</div>
<?php endif; ?>



<!-- ==== TODAY'S TASKS (most important — first) ==== -->
<div class="panel reveal" data-d="1" style="margin-bottom:18px">
  <div class="panel-head">
    <h3><?= icon('calendar',20) ?> تسک‌های امروز · <?= e(DAY_NAMES[$todayIdx]) ?></h3>
    <a href="<?= url('student/plan.php') ?>" class="btn btn-ghost btn-sm">هفته کامل <?= icon('arrow-left',15) ?></a>
  </div>
  <?php if (!$todayTasks): ?>
    <div class="empty-state"><div class="es-ico"><?= icon('inbox',30) ?></div><p>برای امروز تسکی ثبت نشده است</p><p class="muted" style="font-size:.84rem">از یک روز استراحت لذت ببر یا برنامه‌ی کامل هفته را ببین.</p></div>
  <?php else: ?>
    <?php $todayMissed = count(array_filter($todayTasks, fn($t)=>task_status($t)==='missed')); ?>
    <?php if (($todayDone + $todayPartial + $todayMissed) < $todayTotal): ?>
    <div class="hint-bar"><?= icon('info',16) ?><span>از سه دکمه‌ی <b>کامل</b>، <b>ناقص</b> یا <b>عدم اجرا</b> استفاده کن. <bdi><?= fa_num($todayTotal-$todayDone-$todayPartial-$todayMissed) ?></bdi> تسک باقی مانده است</span></div>
    <?php else: ?>
    <div class="hint-bar done"><?= icon('check-circle',16) ?><span>همه‌ی تسک‌های امروز انجام شد. عالی بود.</span></div>
    <?php endif; ?>
    <div class="task-list" id="todayTasks">
      <?php foreach ($todayTasks as $t): ?>
        <?= student_task_card($t) ?>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<!-- ==== compact stats ==== -->
<div class="stat-cards">
  <div class="panel stat reveal" data-d="2"><span class="icon-tile"><?= icon('check-circle',24) ?></span><div><div class="v"><bdi><?= fa_num($week['done_display']) ?>/<?= fa_num($week['total']) ?></bdi></div><div class="k">تسک‌های هفته</div></div></div>
  <div class="panel stat reveal" data-d="3"><span class="icon-tile sage"><?= icon('target',24) ?></span><div><div class="v"><?= fa_num($week['percent']) ?>٪</div><div class="k">پیشرفت هفته</div></div></div>
  <div class="panel stat reveal" data-d="4"><span class="icon-tile" style="background:rgba(217,178,95,.14);color:var(--warn)"><?= icon('fire',24) ?></span><div><div class="v"><?= fa_num($u['streak']) ?></div><div class="k">استریک</div></div></div>
  <div class="panel stat reveal" data-d="5"><span class="icon-tile sage"><?= icon('trophy',24) ?></span><div><div class="v"><?= fa_num($todayPct) ?>٪</div><div class="k">امروز</div></div></div>
</div>

<!-- ==== week chart ==== -->
<div class="panel reveal" data-d="3">
  <div class="panel-head"><h3><?= icon('bar',20) ?> نمودار هفته</h3>
    <a href="<?= url('student/progress.php') ?>" class="btn btn-ghost btn-sm">گزارش <?= icon('arrow-left',15) ?></a></div>
  <?php
    // ارتفاع هر میله = درصد اجرای همان روز، نه نسبت به بلندترین روز.
    // (پیش‌تر با round() روی نمرهٔ کسری، peak صفر می‌شد و همهٔ میله‌ها ۵px می‌ماندند.)
    $peak = 0;
    foreach ($chart as $c) { $peak = max($peak, (int)$c['pct']); }
    $trackH = $peak > 0 ? 96 : 40;
  ?>
  <div class="barchart" style="--track-h:<?= $trackH ?>px">
    <?php foreach ($chart as $i=>$c): $h = round($c['done']/$maxBar*100); ?>
    <div class="bcol">
      <span class="bval"><?= fa_num($c['done_display']) ?></span>
      <?php
        // روزِ بدون اجرا میله ندارد؛ در غیر این صورت حداقل ۶px که دیده شود.
        $dayPct = (int)$c['pct'];
        $barH = $dayPct <= 0 ? 0 : max(6, (int)round($dayPct / 100 * $trackH));
      ?>
      <div class="btrack">
        <div class="bar <?= $i===$todayIdx?'gold':'' ?>" style="height:<?= $barH ?>px" data-tip="<?= fa_num($c['done_display']) ?>/<?= fa_num($c['total']) ?>"></div>
      </div>
      <span class="blbl"><?= mb_substr($c['day'],0,3) ?></span>
    </div>
    <?php endforeach; ?>
  </div>
  <div class="bchart-legend">
    <span class="lg lg--done">اجرا شده</span>
    <span class="lg lg--rest">باقی‌مانده</span>
  </div>
</div>

<?php require __DIR__ . '/_modals.php'; ?>

<script>
  window.API_TASKS = '<?= url('api/tasks.php') ?>';
  window.NOTIF_URL = '<?= url('api/notifications.php') ?>';
  window.NOTIF_READ_URL = '<?= url('api/notifications.php?read=1') ?>';
  window.API_MOOD = '<?= url('api/mood.php') ?>';

  // ===== لایو داشبورد — آپدیت خودکار هر ۲ ثانیه =====
  (function(){
    let lastHash = '';
    async function liveRefresh(){
      try {
        const res = await fetch(window.API_TASKS + '?action=live_status&_t=' + Date.now(), {headers:{'X-CSRF-Token':window.MADAR?.csrf||''}});
        const d = await res.json();
        if(!d.ok) return;
        const hash = JSON.stringify(d);
        if(hash === lastHash) return; // هیچ تغییری نبوده
        lastHash = hash;
        // آپدیت streak
        const streakEl = document.querySelector('.badge');
        if(streakEl && d.streak !== undefined) {
          const fa = window.faNum || (n=>String(n));
          streakEl.innerHTML = streakEl.innerHTML.replace(/[\u06F0-\u06F9\d]+(?=\s*روز)/, fa(d.streak));
        }
        // آپدیت progress bar
        if(d.today_pct !== undefined) {
          const bar = document.querySelector('.greet-progress .progress > span');
          if(bar) bar.style.width = d.today_pct + '%';
          const lbl = document.querySelector('.greet-progress .between span:last-child');
          if(lbl && d.today_done !== undefined) {
            const fa = window.faNum || (n=>String(n));
            lbl.textContent = fa(d.today_pct) + '٪ · کامل ' + fa(d.today_done) + ' / ناقص ' + fa(d.today_partial||0);
          }
        }
        // آپدیت اعلان badge
        const dot = document.querySelector('#notifBtn .dot');
        if(d.unread_notif > 0 && !dot) {
          const nd = document.createElement('span'); nd.className='dot';
          document.getElementById('notifBtn')?.appendChild(nd);
        } else if(d.unread_notif <= 0 && dot) dot.remove();
        // آپدیت پیام badge
        const msgDot = document.querySelector('.tb-btn[data-tip="پیام‌ها"] .dot');
        if(d.unread_msg > 0 && !msgDot) {
          const md = document.createElement('span'); md.className='dot';
          document.querySelector('.tb-btn[data-tip="پیام‌ها"]')?.appendChild(md);
        } else if(d.unread_msg <= 0 && msgDot) msgDot.remove();
      } catch(_){}
    }
    window.addEventListener('madar:student-live', (ev)=>{
      const d = ev.detail || {};
      if(d.today_pct !== undefined) {
        const bar = document.querySelector('.greet-progress .progress > span');
        if(bar) bar.style.width = d.today_pct + '%';
        const lbl = document.querySelector('.greet-progress .between span:last-child');
        if(lbl) {
          const fa = window.faNum || (n=>String(n));
          lbl.textContent = fa(d.today_pct) + '٪ · کامل ' + fa(d.today_full||0) + ' / ناقص ' + fa(d.today_partial||0);
        }
      }
    });
    setInterval(liveRefresh, 2000);
    // وقتی visible شد فوری چک کن
    document.addEventListener('visibilitychange',()=>{ if(!document.hidden) setTimeout(liveRefresh, 800); });
  })();
</script>
<?php
panel_end(['student.js']);

/* ---- student task card markup ---- */
function student_task_card(array $t): string {
    $status = task_status($t);
    $color = $t['subj_color'] ?? '#6b8872';
    $meta = [];
    if ($t['target_count']!==null) {
        $dc = (int)$t['done_count']; $tc=(int)$t['target_count'];
        $meta[] = '<span class="st-prog st-prog-count" data-unit="'.e($t['target_unit']).'">'.fa_num($dc).'/'.fa_num($tc).' '.e($t['target_unit']).'</span>';
    } elseif ($t['duration_min']) {
        $meta[] = '<span class="st-prog">'.fa_num($t['duration_min']).' دقیقه</span>';
    }
    // فقط وقتی درصد کورس واقعاً وجود دارد نشان داده می‌شود؛
    // قبلاً یک span خالی همیشه اضافه می‌شد و در RTL ستون مرده می‌ساخت.
    if (isset($t['course_percent']) && $t['course_percent'] !== null) {
        $meta[] = '<span class="st-prog st-course">'.fa_num((int)$t['course_percent']).'٪ کورس</span>';
    }
    $typeLabel = TASK_TYPES[$t['task_type']]['label'] ?? $t['task_type'];
    $subjTag = $t['subj_name'] ? '<span class="st-subj" style="background:'.e($color).'22;color:'.e($color).'">'.e($t['subj_name']).'</span>' : '';
    $feel = feeling_info($t['student_feeling'] ?? null);
    $feelTag = $feel ? '<span class="st-feel">'.$feel['emoji'].' '.e($feel['label']).'</span>' : '';
    $fb = $t['advisor_feedback'] ? '<div class="st-feedback"><span class="ico">'.icon('message',15).'</span><span><b>بازخورد مشاور:</b> '.e($t['advisor_feedback']).'</span></div>' : '';
    $noteBlock = $t['student_note']
      ? '<div class="st-note-box"><span class="st-note-text" data-raw="'.e($t['student_note']).'">'.icon('note',13).' '.e($t['student_note']).'</span> <button class="st-note-edit" data-note="'.(int)$t['id'].'">ویرایش</button></div>'
      : '<button class="st-note-btn" data-note="'.(int)$t['id'].'">'.icon('note',14).' افزودن یادداشت</button>';
    $actions = '<div class="task-actions" aria-label="ثبت وضعیت">'
      .'<button type="button" class="task-action full '.($status==='full'?'active':'').'" data-status-action="full" title="اجرای کامل">' . icon('check',15) . '</button>'
      .'<button type="button" class="task-action partial '.($status==='partial'?'active':'').'" data-status-action="partial" title="اجرای ناقص">' . icon('circle',12) . '</button>'
      .'<button type="button" class="task-action missed '.($status==='missed'?'active':'').'" data-status-action="missed" title="عدم اجرا">' . icon('x',15) . '</button>'
      .'</div>';
    return '<div class="s-task '.($status==='full'?'done':$status).'" data-id="'.(int)$t['id'].'" data-status="'.$status.'" data-type="'.e($t['task_type']).'" data-target="'.($t['target_count']!==null?(int)$t['target_count']:'').'" data-target-unit="'.e($t['target_unit'] ?? '').'" data-done="'.(int)$t['done_count'].'" data-course="'.(isset($t['course_percent'])&&$t['course_percent']!==null?(int)$t['course_percent']:'').'" data-feeling="'.e($t['student_feeling'] ?? '').'">'
      .$actions
      .'<div class="st-body">'
        .'<div class="st-title"><span class="st-title-main">'.e($t['title']).'</span> '.$subjTag.' <span class="st-status-text">'.e(TASK_STATUS_LABELS[$status] ?? '').'</span></div>'
        .'<div class="st-meta"><span class="badge" style="font-size:.7rem;padding:2px 8px">'.e($typeLabel).'</span>'.implode('',$meta).$feelTag.(!empty($t['source'])?'<span class="st-src">'.icon('book',12).' '.e($t['source']).'</span>':'').'</div>'
        .$noteBlock
        .$fb
      .'</div>'
    .'</div>';
}
