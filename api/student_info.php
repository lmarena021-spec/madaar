<?php
/**
 * API پروندهٔ دانش‌آموز — دادهٔ یک دانش‌آموز برای کشوی «پروندهٔ دانش‌آموزان».
 * دسترسی: مشاور/مدیر، با احترام به محدودهٔ دسترسی مشاور.
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/models.php';
boot_session();
require_login();
$u = current_user();
if (!in_array($u['role'] ?? '', ['advisor', 'admin'], true)) {
    json_out(['ok' => false, 'error' => 'دسترسی ندارید'], 403);
}

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) json_out(['ok' => false, 'error' => 'شناسهٔ نامعتبر'], 422);

// محدودهٔ دسترسی مشاور محدود
if (($u['role'] ?? '') === 'advisor' && ($u['access_mode'] ?? 'all') === 'restricted') {
    $st = db()->prepare('SELECT 1 FROM advisor_student_access WHERE advisor_id = ? AND student_id = ?');
    $st->execute([(int)$u['id'], $id]);
    if (!$st->fetchColumn()) {
        json_out(['ok' => false, 'error' => 'این دانش‌آموز در محدودهٔ دسترسی شما نیست'], 403);
    }
}

$st = db()->prepare("SELECT * FROM users WHERE id = ? AND role = 'student' LIMIT 1");
$st->execute([$id]);
$s = $st->fetch();
if (!$s) json_out(['ok' => false, 'error' => 'دانش‌آموز پیدا نشد'], 404);

$advisorName = 'بدون مشاور';
if (!empty($s['advisor_id'])) {
    $a = db()->prepare("SELECT full_name FROM users WHERE id = ?");
    $a->execute([(int)$s['advisor_id']]);
    $advisorName = $a->fetchColumn() ?: 'بدون مشاور';
}

$statusLabel = match ((string)$s['status']) {
    'active'    => 'فعال',
    'pending'   => 'در انتظار تأیید',
    'suspended' => 'مسدود',
    default     => 'نامشخص',
};

$moodLabel = match ((string)($s['mood'] ?? '')) {
    'great' => 'خیلی خوب',
    'good'  => 'خوب',
    'ok'    => 'معمولی',
    'bad'   => 'بد',
    'awful' => 'خیلی بد',
    default => 'ثبت نشده',
};

/* آمار */
$reportsCount = 0; $donePercent = 0; $examsCount = 0; $planTitle = 'برنامه‌ای ثبت نشده';

try {
    $c = db()->prepare('SELECT COUNT(*) FROM student_reports WHERE student_id = ?');
    $c->execute([$id]);
    $reportsCount = (int)$c->fetchColumn();
} catch (Throwable $e) {}

try {
    $c = db()->prepare("SELECT COUNT(*) FROM exams WHERE id IN (SELECT exam_id FROM exam_attempts WHERE student_id = ?)");
    $c->execute([$id]);
    $examsCount = (int)$c->fetchColumn();
} catch (Throwable $e) {}

try {
    $p = db()->prepare("SELECT title FROM weekly_plans WHERE student_id = ? ORDER BY id DESC LIMIT 1");
    $p->execute([$id]);
    $planTitle = (string)($p->fetchColumn() ?: 'برنامه‌ای ثبت نشده');
} catch (Throwable $e) {}

// درصد تکمیل: بر اساس آخرین گزارش، اگر موجود بود
try {
    $p = db()->prepare("SELECT progress_percent FROM student_reports WHERE student_id = ? ORDER BY id DESC LIMIT 1");
    $p->execute([$id]);
    $donePercent = (int)($p->fetchColumn() ?: 0);
} catch (Throwable $e) {}

function si_initials(string $name): string {
    $parts = preg_split('/\s+/u', trim($name));
    $out = mb_substr($parts[0] ?? '', 0, 1);
    if (count($parts) > 1) $out .= mb_substr($parts[1], 0, 1);
    return $out ?: '—';
}

json_out([
    'ok' => true,
    'student' => [
        'id'             => (int)$s['id'],
        'full_name'      => $s['full_name'],
        'initials'       => si_initials($s['full_name']),
        'username'       => $s['username'],
        'phone'          => $s['phone'] ?? '',
        'email'          => $s['email'] ?? '',
        'field'          => $s['field'] ?? '',
        'grade'          => $s['grade'] ?? '',
        'advisor'        => $advisorName,
        'status_label'   => $statusLabel,
        'joined'         => function_exists('jalali_date') ? jalali_date($s['created_at']) : (string)$s['created_at'],
        'last_active'    => !empty($s['last_active']) ? (function_exists('time_ago') ? time_ago($s['last_active']) : $s['last_active']) : 'ثبت نشده',
        'streak'         => fa_num((int)($s['streak'] ?? 0)) . ' روز',
        'mood'           => $moodLabel,
        'plan'           => $planTitle,
        'reports_count'  => fa_num($reportsCount),
        'exams_count'    => fa_num($examsCount),
        'done_percent'   => fa_num($donePercent) . '٪',
        'links' => [
            'reports'  => url('admin/student_reports.php?student=' . $id),
            'plan'     => url('admin/plans.php'),
            'messages' => url('admin/messages.php?with=' . $id),
        ],
    ],
]);
