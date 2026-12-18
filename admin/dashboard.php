<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/models.php';
require_once __DIR__ . '/../includes/panel_layout.php';
boot_session();
require_role('advisor','admin');
$u = current_user();
$stats = advisor_stats((int)$u['id']);
$students = advisor_students((int)$u['id']);
$pending = array_filter($students, fn($s)=>$s['status']==='pending');

// نمودار هفتگی از تسک‌ها
$weekChart = db()->query("SELECT day_index, COUNT(*) total, COALESCE(SUM(is_done),0) done FROM tasks GROUP BY day_index ORDER BY day_index")->fetchAll();
$chartData = array_fill(0,7,['total'=>0,'done'=>0]);
foreach ($weekChart as $w) { $chartData[(int)$w['day_index']] = ['total'=>(int)$w['total'],'done'=>(int)$w['done']]; }
$maxBar = max(1, max(array_map(fn($c)=>$c['total'], $chartData)));

// عملکرد دیروز دانش‌آموزان فعال
$activeStudents = array_values(array_filter($students, fn($s) => $s['status'] === 'active'));
$yesterday = date('Y-m-d', strtotime('-1 day'));
$yesterdayRows = [];
if ($activeStudents) {
    $ids = array_map(fn($s)=>(int)$s['id'], $activeStudents);
    $nameMap = [];
    foreach ($activeStudents as $s) $nameMap[(int)$s['id']] = $s;
    $ph = implode(',', array_fill(0, count($ids), '?'));
    $scoreSql = task_score_sql('t');
    try {
        $stY = db()->prepare("SELECT t.student_id,
            COUNT(*) total,
            COALESCE(SUM($scoreSql),0) score,
            SUM(t.completion_status='full' OR (t.completion_status IS NULL AND t.is_done=1)) full_count,
            SUM(t.completion_status='partial') partial_count,
            SUM(t.completion_status='missed') missed_count,
            SUM(t.completion_status='pending') pending_count,
            SUM(CASE WHEN t.status_updated_at IS NOT NULL AND DATE(t.status_updated_at)=? THEN 1 ELSE 0 END) updated_yesterday
            FROM tasks t
            JOIN plans p ON p.id=t.plan_id
            WHERE t.student_id IN ($ph)
              AND p.status='published'
              AND DATE_ADD(p.week_start, INTERVAL t.day_index DAY)=?
            GROUP BY t.student_id");
        $params = array_merge([$yesterday], $ids, [$yesterday]);
        $stY->execute($params);
        foreach ($stY->fetchAll() as $r) {
            $sid = (int)$r['student_id'];
            $total = (int)$r['total'];
            $score = (float)$r['score'];
            $pct = $total ? round($score / $total * 100) : 0;
            $yesterdayRows[] = [
                'student' => $nameMap[$sid] ?? ['full_name'=>'دانش‌آموز','field'=>''],
                'student_id' => $sid,
                'total' => $total,
                'score' => $score,
                'pct' => $pct,
                'full' => (int)$r['full_count'],
                'partial' => (int)$r['partial_count'],
                'missed' => (int)$r['missed_count'],
                'pending' => (int)$r['pending_count'],
                'updated' => (int)$r['updated_yesterday'],
            ];
        }
        usort($yesterdayRows, fn($a,$b) => [$b['missed'], $a['pct'], $b['partial']] <=> [$a['missed'], $b['pct'], $a['partial']]);
    } catch (Throwable $e) { error_log($e->getMessage()); }
}
$yTotal = array_sum(array_column($yesterdayRows, 'total'));
$yScore = array_sum(array_column($yesterdayRows, 'score'));
$yPct = $yTotal ? round($yScore / $yTotal * 100) : 0;
$yFull = array_sum(array_column($yesterdayRows, 'full'));
$yPartial = array_sum(array_column($yesterdayRows, 'partial'));
$yMissed = array_sum(array_column($yesterdayRows, 'missed'));

panel_start('داشبورد', 'سلام ' . explode(' ', (string)$u['full_name'])[0] . '، خلاصه‌ی امروز', 'admin', 'dashboard');

require_once __DIR__ . '/../includes/meetings.php';
meetings_schema_ready();
$todayMeetings = [];
try {
    $todayMeetings = db()->query('SELECT s.*, u.full_name student_name FROM consultation_sessions s JOIN users u ON u.id=s.student_id WHERE s.advisor_id='.(int)$u['id'].' AND s.session_date="'.date('Y-m-d').'" AND s.status="scheduled"')->fetchAll();
} catch (Throwable $e) {
    error_log($e->getMessage());
}

// بنر کلاس‌های آنلاین (LIVE / زمان‌بندی‌شدهٔ امروز) — به ویژگی «جلسات آنلاین»
// وابسته است که بازنشسته شده. اگر ONLINE_SESSIONS_RETIRED دوباره false شود،
// همان رفتار قبلی برمی‌گردد؛ تا آن موقع آرایه‌ها خالی‌اند و هیچ هشداری نمایش
// داده نمی‌شود. هر دو متغیر این‌جا مقداردهی می‌شوند تا undefined نمانند.
require_once __DIR__ . '/../includes/online_sessions.php';
try {
    if (ONLINE_SESSIONS_RETIRED) throw new RuntimeException('online sessions retired');
    online_sessions_schema_ready();
    $liveClasses = online_sessions_for_advisor((int)$u['id']);
    $liveNow = array_filter($liveClasses, fn($s) => ($s['status'] ?? '') === 'live');
    $todayScheduled = array_filter($liveClasses, fn($s) => ($s['status'] ?? '') === 'scheduled' && !empty($s['scheduled_at']) && substr((string)$s['scheduled_at'], 0, 10) === date('Y-m-d'));
} catch (Throwable $e) {
    $liveNow = [];
    $todayScheduled = [];
}
?>

<?php
// ── هشدارها: یک کامپوننت، سه سطح اهمیت (نه سه استایل متفاوت) ──
$hasAlerts = $todayMeetings || $liveNow || $todayScheduled;
?>
<?php if ($hasAlerts): ?>
<div class="dash-section"><h2><?= icon('bell',15) ?> نیازمند توجه</h2><span class="ds-line"></span></div>

<?php foreach($todayMeetings as $tm): ?>
<div class="dash-alert is-urgent">
  <div class="da-ico"><?= icon('calendar',20) ?></div>
  <div class="da-body">
    <span class="da-kicker"><span class="da-dot"></span> جلسهٔ امروز</span>
    <h3 class="da-title">جلسه با «<?= e($tm['student_name']) ?>»</h3>
    <p class="da-meta"><?= e($tm['title']) ?> · <?= $tm['session_time'] ? ('ساعت ' . fa_num(substr((string)$tm['session_time'], 0, 5))) : 'ساعت توافقی' ?></p>
  </div>
  <div class="da-cta"><a href="<?= url('admin/schedule_meeting.php') ?>" class="btn btn-gold btn-sm">مدیریت جلسات</a></div>
</div>
<?php endforeach; ?>

<?php foreach ($liveNow as $lc): ?>
<div class="dash-alert is-live">
  <div class="da-ico"><?= icon('video',20) ?></div>
  <div class="da-body">
    <span class="da-kicker"><span class="da-dot"></span> کلاس آنلاین · در حال اجرا</span>
    <h3 class="da-title"><?= e($lc['title']) ?></h3>
    <p class="da-meta">شروع <?= !empty($lc['started_at']) ? fa_num(substr((string)$lc['started_at'], 11, 5)) : 'اکنون' ?> · <?= fa_num((int)$lc['duration_min']) ?> دقیقه</p>
  </div>
  <div class="da-cta"><a href="<?= url('online_room.php?session='.(int)$lc['id']) ?>" class="btn btn-sage btn-sm">ورود به اتاق</a></div>
</div>
<?php endforeach; ?>

<?php foreach ($todayScheduled as $sc): ?>
<div class="dash-alert is-info">
  <div class="da-ico"><?= icon('video',19) ?></div>
  <div class="da-body">
    <span class="da-kicker">کلاس آنلاین امروز</span>
    <h3 class="da-title"><?= e($sc['title']) ?></h3>
    <p class="da-meta">ساعت <?= fa_num(substr((string)$sc['scheduled_at'], 11, 5)) ?> · <?= fa_num((int)$sc['duration_min']) ?> دقیقه</p>
  </div>
  <div class="da-cta"><a href="<?= url('admin/online_sessions.php') ?>" class="btn btn-ghost btn-sm">مدیریت</a></div>
</div>
<?php endforeach; ?>
<?php endif; ?>

<!-- نمای کلی مشاور: خلاصهٔ KPIها در یک چیدمان یکپارچه -->
<?php $overviewRate = min(100, max(0, (int)round((float)($stats['rate'] ?? 0)))); ?>
<section class="advisor-overview" aria-labelledby="advisorOverviewTitle">
  <header class="ao-heading">
    <div class="ao-heading-copy">
      <span class="ao-eyebrow">اتاق فرمان مشاور</span>
      <h2 id="advisorOverviewTitle">نمای کلی</h2>
      <p>تصویر سریع از وضعیت دانش‌آموزها و اجرای برنامه‌ها</p>
    </div>
    <span class="ao-live"><i></i>به‌روزرسانی زنده</span>
  </header>

  <div class="ao-grid">
    <article class="ao-feature">
      <div class="ao-feature-top">
        <span class="ao-feature-label"><span class="ao-feature-icon"><?= icon('target',18) ?></span> شاخص اجرای برنامه</span>
        <span class="ao-feature-chip">عملکرد کلی</span>
      </div>
      <div class="ao-feature-body">
        <div class="ao-ring" data-overview-ring style="--rate:<?= $overviewRate ?>%">
          <div class="ao-ring-center">
            <strong><span data-live-advisor="completion_rate"><?= fa_num($stats['rate']) ?></span><small>%</small></strong>
            <span>نرخ تکمیل</span>
          </div>
        </div>
        <div class="ao-feature-copy">
          <h3>نبض برنامه‌ها</h3>
          <p>میانگین اجرای تسک‌های ثبت‌شده میان دانش‌آموزان شما</p>
          <div class="ao-feature-stat">
            <span class="ao-stat-icon"><?= icon('check-circle',16) ?></span>
            <span>تسک‌های ثبت‌شده</span>
            <strong data-live-advisor="tasks_total"><?= fa_num($stats['tasksTotal']) ?></strong>
          </div>
          <div class="ao-track" data-overview-progress aria-hidden="true"><span style="width:<?= $overviewRate ?>%"></span></div>
        </div>
      </div>
      <div class="ao-feature-foot"><span>نمای لحظه‌ای از روند فعالیت</span><span class="ao-foot-mark"><?= icon('chart',14) ?> وضعیت سامانه</span></div>
    </article>

    <div class="ao-side" aria-label="آمار دانش‌آموزان">
      <article class="ao-metric ao-total">
        <span class="ao-metric-icon"><?= icon('users',19) ?></span>
        <div class="ao-metric-main"><span class="ao-metric-label">کل دانش‌آموزان</span><strong data-live-advisor="students_total"><?= fa_num($stats['total']) ?></strong></div>
        <div class="ao-metric-note"><span class="ao-note-dot"></span>در سامانهٔ مشاوره</div>
      </article>
      <article class="ao-metric ao-active">
        <span class="ao-metric-icon"><?= icon('check-circle',19) ?></span>
        <div class="ao-metric-main"><span class="ao-metric-label">دانش‌آموز فعال</span><strong data-live-advisor="students_active"><?= fa_num($stats['active']) ?></strong></div>
        <div class="ao-metric-note"><span class="ao-note-dot"></span>در حال پیگیری برنامه</div>
      </article>
      <article class="ao-metric ao-pending">
        <span class="ao-metric-icon"><?= icon('clock',19) ?></span>
        <div class="ao-metric-main"><span class="ao-metric-label">در انتظار تأیید</span><strong data-live-advisor="students_pending"><?= fa_num($stats['pending']) ?></strong></div>
        <a class="ao-metric-link" href="<?= url('admin/students.php?status=pending') ?>">بررسی درخواست‌ها <?= icon('arrow-left',13) ?></a>
      </article>
    </div>
  </div>
</section>

<!-- ── سطح ۳: فعالیت و اقدام‌ها ── -->
<div class="dash-section"><h2><?= icon('chart',15) ?> فعالیت و اقدام‌ها</h2><span class="ds-line"></span></div>

<div class="panel-grid cols-2">
  <!-- chart -->
  <div class="panel reveal" data-d="1">
    <div class="panel-head"><h3><?= icon('bar',20) ?> فعالیت هفتگی (همه دانش‌آموزان)</h3></div>
    <?php $hasWeekData = (bool)array_filter($chartData, fn($c) => $c['total'] > 0); ?>
    <?php if ($hasWeekData): ?>
    <div class="barchart">
      <?php foreach (DAY_NAMES as $i=>$dn): $c=$chartData[$i]; $h=round($c['total']/$maxBar*100); $dh=$c['total']?round($c['done']/$maxBar*100):0; ?>
      <div class="bcol">
        <div style="width:100%;display:flex;flex-direction:column;justify-content:flex-end;height:100%;gap:2px">
          <div class="bar gold" data-h="<?= $dh ?>" style="height:0" data-tip="<?= fa_num($c['done']) ?> انجام‌شده"></div>
        </div>
        <span class="blbl"><?= mb_substr($dn,0,3) ?></span>
      </div>
      <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div class="barchart-empty"><?= icon('bar',18) ?> هنوز فعالیتی ثبت نشده — با انجام اولین تسک، نمودار هفته این‌جا رسم می‌شود.</div>
    <?php endif; ?>
  </div>

  <!-- pending approvals -->
  <div class="panel reveal" data-d="2">
    <div class="panel-head"><h3><?= icon('user-plus',20) ?> درخواست‌های عضویت</h3>
      <a href="<?= url('admin/students.php?status=pending') ?>" class="badge badge-gold"><?= fa_num(count($pending)) ?></a></div>
    <?php if (!$pending): ?>
      <div class="empty-state" style="padding:30px"><div class="es-ico"><?= icon('check-circle',28) ?></div>همه تأیید شده‌اند 🎉</div>
    <?php else: foreach (array_slice($pending,0,5) as $s): ?>
      <div class="between" style="padding:11px 0;border-bottom:1px solid var(--border-soft)">
        <div class="u-row"><span class="u-ava gold"><?= e(avatar_letters($s['full_name'])) ?></span>
          <div><div style="font-weight:700;font-size:.9rem"><?= e($s['full_name']) ?></div><div class="muted" style="font-size:.78rem"><?= e($s['field'] ?: 'نامشخص') ?> · <?= time_ago($s['created_at']) ?></div></div>
        </div>
        <form method="post" action="<?= url('admin/student_action.php') ?>" style="display:inline">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$s['id'] ?>"><input type="hidden" name="action" value="approve">
          <button class="btn btn-sage btn-sm"><?= icon('check',15) ?> تأیید</button>
        </form>
      </div>
    <?php endforeach; endif; ?>
  </div>
</div>



<!-- ── سطح ۳: عملکرد دیروز ── -->
<div class="dash-section"><h2><?= icon('history',15) ?> عملکرد دیروز</h2><span class="ds-line"></span></div>

<div class="panel reveal" data-d="3" style="overflow:hidden">
  <div class="panel-head between wrap gap-3" style="align-items:center">
    <h3><?= icon('users',18) ?> وضعیت هر دانش‌آموز</h3>
    <span class="badge badge-gold"><?= jalali_date($yesterday) ?></span>
  </div>
  <style>
    .yd-summary{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:10px;margin-bottom:16px}.yd-card{background:var(--surface-2);border:1px solid var(--border-soft);border-radius:16px;padding:13px}.yd-card b{display:block;font-size:1.35rem;color:var(--text-1)}.yd-card span{font-size:.78rem;color:var(--text-3);font-weight:800}.yd-list{display:grid;gap:10px}.yd-row{display:grid;grid-template-columns:minmax(190px,1fr) 120px minmax(160px,240px) auto;gap:12px;align-items:center;background:linear-gradient(135deg,rgba(255,255,255,.025),var(--surface-2));border:1px solid var(--border-soft);border-radius:16px;padding:12px}.yd-row.warn{border-color:rgba(217,116,116,.34);background:linear-gradient(135deg,rgba(217,116,116,.08),var(--surface-2))}.yd-pills{display:flex;gap:6px;flex-wrap:wrap}.yd-pill{font-size:.72rem;font-weight:900;padding:4px 8px;border-radius:999px;background:var(--surface-1);border:1px solid var(--border-soft);color:var(--text-2)}.yd-pill.good{color:var(--sage-light);border-color:rgba(95,174,123,.32)}.yd-pill.bad{color:var(--danger);border-color:rgba(217,116,116,.34)}.yd-mini{height:8px;background:var(--surface-3);border-radius:99px;overflow:hidden}.yd-mini span{display:block;height:100%;background:linear-gradient(90deg,var(--sage),var(--gold));border-radius:99px}@media(max-width:760px){.yd-row{grid-template-columns:1fr}.yd-row .btn{width:100%}}
  </style>
  <div class="yd-summary">
    <div class="yd-card"><b><?= fa_num($yPct) ?>%</b><span>میانگین اجرای دیروز</span></div>
    <div class="yd-card"><b><?= fa_num($yFull) ?></b><span>تسک کامل</span></div>
    <div class="yd-card"><b><?= fa_num($yPartial) ?></b><span>تسک ناقص</span></div>
    <div class="yd-card"><b><?= fa_num($yMissed) ?></b><span>عدم اجرا</span></div>
  </div>
  <?php if (!$yesterdayRows): ?>
    <div class="empty-state" style="padding:34px"><div class="es-ico"><?= icon('inbox',30) ?></div>برای دیروز داده‌ای ثبت نشده است.</div>
  <?php else: ?>
    <div class="yd-list">
      <?php foreach(array_slice($yesterdayRows, 0, 10) as $r): $st=$r['student']; $warn = $r['missed']>0 || $r['pct']<50; ?>
      <div class="yd-row <?= $warn?'warn':'' ?>">
        <div class="u-row"><span class="u-ava <?= $warn?'gold':'' ?>"><?= e(avatar_letters($st['full_name'])) ?></span><div><b><?= e($st['full_name']) ?></b><div class="muted" style="font-size:.78rem"><?= e($st['field'] ?: '—') ?></div></div></div>
        <div><b style="font-size:1.05rem"><?= fa_num($r['pct']) ?>%</b><div class="yd-mini mt-1"><span style="width:<?= $r['pct'] ?>%"></span></div></div>
        <div class="yd-pills">
          <span class="yd-pill good">کامل <?= fa_num($r['full']) ?></span>
          <span class="yd-pill">ناقص <?= fa_num($r['partial']) ?></span>
          <span class="yd-pill bad">عدم اجرا <?= fa_num($r['missed']) ?></span>
        </div>
        <a class="btn btn-ghost btn-sm" href="<?= url('admin/plan_builder.php?student='.(int)$r['student_id']) ?>"><?= icon('calendar',14) ?> برنامه</a>
      </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<?php panel_end(); ?>
