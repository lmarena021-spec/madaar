<?php
/**
 * مَدار · پروندهٔ دانش‌آموزان
 * ------------------------------------------------------------------
 * یک صفحهٔ سبک و جستجوپذیر برای دیدن همهٔ اطلاعات دانش‌آموز در یک نگاه.
 * تلاش شده پنل شلوغ نشود: جزئیات در یک کشوی کنارِ صفحه باز می‌شود،
 * نه در ده‌ها تب و باکس جدا.
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/models.php';
require_once __DIR__ . '/../includes/panel_layout.php';

boot_session();
require_role('advisor', 'admin');
$u = current_user();
$uid = (int)$u['id'];

/* ---------- دامنهٔ دسترسی ---------- */
$restricted = ($u['role'] === 'advisor' && ($u['access_mode'] ?? 'all') === 'restricted');
$scopeIds = [];
if ($restricted) {
    $st = db()->prepare("SELECT student_id FROM advisor_student_access WHERE advisor_id = ?");
    $st->execute([$uid]);
    $scopeIds = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
    if (!$scopeIds) $scopeIds = [0];
}
$scopeSql = $restricted ? (' AND id IN (' . implode(',', $scopeIds) . ')') : '';

/* ---------- آمار کلی ---------- */
$statRow = db()->query("
    SELECT
      COUNT(*) AS total,
      SUM(status = 'active')  AS active,
      SUM(status = 'pending') AS pending,
      SUM(status = 'suspended') AS suspended
    FROM users WHERE role = 'student' $scopeSql
")->fetch() ?: [];

/* ---------- فیلترها ---------- */
$q      = trim((string)($_GET['q'] ?? ''));
$field  = trim((string)($_GET['field'] ?? ''));
$grade  = trim((string)($_GET['grade'] ?? ''));
$status = trim((string)($_GET['status'] ?? ''));

$where = ["role = 'student'" . $scopeSql];
$args  = [];
if ($q !== '') {
    $where[] = '(full_name LIKE ? OR username LIKE ? OR phone LIKE ?)';
    $like = '%' . $q . '%';
    array_push($args, $like, $like, $like);
}
if ($field !== '')  { $where[] = 'field = ?';  $args[] = $field; }
if ($grade !== '')  { $where[] = 'grade = ?';  $args[] = $grade; }
if ($status !== '') { $where[] = 'status = ?'; $args[] = $status; }

$whereSql = implode(' AND ', $where);
$st = db()->prepare("
    SELECT id, full_name, username, phone, email, field, grade, advisor_id, status,
           streak, last_active, mood, created_at
    FROM users
    WHERE $whereSql
    ORDER BY (status = 'pending') DESC, full_name ASC
    LIMIT 300
");
$st->execute($args);
$students = $st->fetchAll();

/* ---------- نام مشاوران برای ستون «مشاور» ---------- */
$advisors = [];
foreach (db()->query("SELECT id, full_name FROM users WHERE role IN ('advisor','admin')") as $a) {
    $advisors[(int)$a['id']] = $a['full_name'];
}

/* ---------- گزینه‌های فیلتر ---------- */
$fields = db()->query("SELECT DISTINCT field FROM users WHERE role='student' AND field IS NOT NULL AND field <> '' ORDER BY field")->fetchAll(PDO::FETCH_COLUMN);
$grades = db()->query("SELECT DISTINCT grade FROM users WHERE role='student' AND grade IS NOT NULL AND grade <> '' ORDER BY grade")->fetchAll(PDO::FETCH_COLUMN);

panel_start('پروندهٔ دانش‌آموزان', 'همهٔ اطلاعات هر دانش‌آموز، در یک نگاه', 'admin', 'student_info');
?>

<div class="si-stat-row">
  <div class="si-stat"><span class="si-ico sage"><?= icon('users',18) ?></span><div><b><?= fa_num((int)($statRow['total'] ?? 0)) ?></b><small>کل دانش‌آموزان</small></div></div>
  <div class="si-stat"><span class="si-ico sage"><?= icon('check-circle',18) ?></span><div><b><?= fa_num((int)($statRow['active'] ?? 0)) ?></b><small>فعال</small></div></div>
  <div class="si-stat"><span class="si-ico gold"><?= icon('clock',18) ?></span><div><b><?= fa_num((int)($statRow['pending'] ?? 0)) ?></b><small>در انتظار تأیید</small></div></div>
  <div class="si-stat"><span class="si-ico danger"><?= icon('lock',18) ?></span><div><b><?= fa_num((int)($statRow['suspended'] ?? 0)) ?></b><small>مسدود</small></div></div>
</div>

<form method="get" class="si-filter-bar">
  <div class="input-group" style="flex:1;min-width:200px">
    <span class="ig-icon"><?= icon('search',18) ?></span>
    <input class="input" type="search" name="q" value="<?= e($q) ?>" placeholder="جستجو بر اساس نام، نام کاربری یا موبایل…">
  </div>
  <select class="select" name="field">
    <option value="">همهٔ رشته‌ها</option>
    <?php foreach ($fields as $f): ?><option value="<?= e($f) ?>" <?= $field === $f ? 'selected' : '' ?>><?= e($f) ?></option><?php endforeach; ?>
  </select>
  <select class="select" name="grade">
    <option value="">همهٔ پایه‌ها</option>
    <?php foreach ($grades as $g): ?><option value="<?= e($g) ?>" <?= $grade === $g ? 'selected' : '' ?>><?= e($g) ?></option><?php endforeach; ?>
  </select>
  <select class="select" name="status">
    <option value="">همهٔ وضعیت‌ها</option>
    <option value="active"    <?= $status === 'active' ? 'selected' : '' ?>>فعال</option>
    <option value="pending"   <?= $status === 'pending' ? 'selected' : '' ?>>در انتظار تأیید</option>
    <option value="suspended" <?= $status === 'suspended' ? 'selected' : '' ?>>مسدود</option>
  </select>
  <button class="btn btn-gold btn-sm" type="submit"><?= icon('search',16) ?> اعمال</button>
  <?php if ($q || $field || $grade || $status): ?>
  <a class="btn btn-ghost btn-sm" href="<?= url('admin/student_info.php') ?>">پاک کردن</a>
  <?php endif; ?>
</form>

<?php if (!$students): ?>
  <div class="panel"><div class="empty-state"><div class="es-ico"><?= icon('users',32) ?></div><p>دانش‌آموزی با این فیلترها پیدا نشد.</p></div></div>
<?php else: ?>
<div class="si-list">
  <?php foreach ($students as $s):
      $statusMap = ['active'=>['فعال','sage'], 'pending'=>['در انتظار','gold'], 'suspended'=>['مسدود','danger']];
      [$stLabel, $stTone] = $statusMap[$s['status']] ?? ['نامشخص',''];
      $moodMap = ['great'=>'happy','good'=>'smile','ok'=>'neutral','bad'=>'frown','awful'=>'sad'];
  ?>
  <button type="button" class="si-row" data-student="<?= (int)$s['id'] ?>">
    <span class="si-ava"><?= e(avatar_letters($s['full_name'])) ?></span>
    <span class="si-main">
      <b><?= e($s['full_name']) ?></b>
      <small><?= e($s['field'] ?: 'رشته نامشخص') ?> · <?= e($s['grade'] ?: 'پایه نامشخص') ?></small>
    </span>
    <span class="si-meta">
      <span class="si-chip"><?= icon('user',13) ?><?= e($s['username']) ?></span>
      <?php if ($s['phone']): ?><span class="si-chip dir-ltr"><?= e($s['phone']) ?></span><?php endif; ?>
    </span>
    <span class="si-meta si-hide-sm">
      <span class="si-chip"><?= icon('user-check',13) ?><?= e($advisors[(int)$s['advisor_id']] ?? 'بدون مشاور') ?></span>
    </span>
    <span class="badge badge-<?= $stTone === 'sage' ? 'sage' : ($stTone === 'gold' ? 'gold' : '') ?>" style="<?= $stTone === 'danger' ? 'background:rgba(217,116,116,.16);color:#ff9a9a' : '' ?>"><?= e($stLabel) ?></span>
    <span class="si-arrow"><?= icon('arrow-left',16) ?></span>
  </button>
  <?php endforeach; ?>
</div>
<div class="muted" style="font-size:.8rem;margin-top:10px"><?= fa_num(count($students)) ?> دانش‌آموز نمایش داده می‌شود<?= count($students) >= 300 ? ' (۳۰۰ مورد اول)' : '' ?>.</div>
<?php endif; ?>

<!-- ============ کشوی جزئیات ============ -->
<div class="si-drawer-back" id="siBack"></div>
<aside class="si-drawer" id="siDrawer" aria-hidden="true">
  <div class="si-drawer-head">
    <div class="flex gap-3" style="align-items:center">
      <span class="si-ava lg" id="siAva">—</span>
      <div>
        <b id="siName" style="font-size:1.05rem;display:block">—</b>
        <small class="muted" id="siSub">—</small>
      </div>
    </div>
    <button class="modal-close" type="button" id="siClose" aria-label="بستن"><?= icon('close',18) ?></button>
  </div>
  <div class="si-drawer-body" id="siBody">
    <div class="empty-state"><div class="es-ico"><?= icon('user',28) ?></div><p>یک دانش‌آموز را انتخاب کن.</p></div>
  </div>
</aside>

<script>
(function(){
  const drawer = document.getElementById('siDrawer');
  const back   = document.getElementById('siBack');
  const body   = document.getElementById('siBody');
  const nameEl = document.getElementById('siName');
  const subEl  = document.getElementById('siSub');
  const avaEl  = document.getElementById('siAva');
  const url    = <?= json_encode(url('api/student_info.php'), JSON_UNESCAPED_UNICODE) ?>;
  let lastFocus = null;

  function open(){ drawer.classList.add('open'); back.classList.add('open'); drawer.setAttribute('aria-hidden','false'); }
  function close(){ drawer.classList.remove('open'); back.classList.remove('open'); drawer.setAttribute('aria-hidden','true'); lastFocus?.focus(); }

  function esc(s){ return String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c])); }

  function row(label, value){
    return `<div class="si-kv"><span>${label}</span><b>${value}</b></div>`;
  }

  async function load(id){
    body.innerHTML = '<div class="si-loading">در حال بارگذاری…</div>';
    try {
      const r = await fetch(url + '?id=' + encodeURIComponent(id), { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
      const d = await r.json();
      if (!d.ok) throw new Error(d.error || 'خطا');
      const s = d.student;
      nameEl.textContent = s.full_name;
      subEl.textContent  = [s.field, s.grade].filter(Boolean).join(' · ') || '—';
      avaEl.textContent  = s.initials || '—';

      body.innerHTML = `
        <div class="si-section">
          <h4>مشخصات</h4>
          ${row('نام کاربری', `<span class="dir-ltr">${esc(s.username)}</span>`)}
          ${row('موبایل', s.phone ? `<span class="dir-ltr">${esc(s.phone)}</span>` : '—')}
          ${row('ایمیل', s.email ? `<span dir="ltr">${esc(s.email)}</span>` : '—')}
          ${row('مشاور', esc(s.advisor))}
          ${row('وضعیت', esc(s.status_label))}
          ${row('تاریخ عضویت', esc(s.joined))}
          ${row('آخرین فعالیت', esc(s.last_active))}
        </div>
        <div class="si-section">
          <h4>وضعیت مطالعه</h4>
          ${row('استریک', esc(s.streak))}
          ${row('حال امروز', esc(s.mood))}
          ${row('برنامهٔ فعال', esc(s.plan))}
        </div>
        <div class="si-section">
          <h4>آمار کلی</h4>
          <div class="si-metrics">
            <div><b>${esc(s.reports_count)}</b><small>گزارش</small></div>
            <div><b>${esc(s.exams_count)}</b><small>آزمون</small></div>
            <div><b>${esc(s.done_percent)}</b><small>تکمیل برنامه</small></div>
          </div>
        </div>
        <div class="si-section">
          <h4>دسترسی سریع</h4>
          <div class="si-quick">
            <a class="btn btn-ghost btn-sm" href="${esc(s.links.reports)}"><?= icon('edit',15) ?> گزارش‌ها</a>
            <a class="btn btn-ghost btn-sm" href="${esc(s.links.plan)}"><?= icon('calendar',15) ?> برنامه</a>
            <a class="btn btn-ghost btn-sm" href="${esc(s.links.messages)}"><?= icon('message',15) ?> پیام</a>
          </div>
        </div>`;
    } catch (e) {
      body.innerHTML = `<div class="empty-state"><p>اطلاعات این دانش‌آموز دریافت نشد.</p></div>`;
    }
  }

  document.querySelectorAll('.si-row').forEach(btn => {
    btn.addEventListener('click', () => {
      lastFocus = btn;
      open();
      load(btn.dataset.student);
    });
  });
  document.getElementById('siClose').addEventListener('click', close);
  back.addEventListener('click', close);
  document.addEventListener('keydown', e => { if (e.key === 'Escape' && drawer.classList.contains('open')) close(); });
})();
</script>

<?php panel_end(); ?>
