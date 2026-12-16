<?php
/**
 * مَدار · Preflight Check
 * ------------------------------------------------------------
 * قبل از نصب، محیط را بررسی می‌کند و می‌گوید چه چیزی کم است.
 * در مرورگر:  http://localhost/madar/preflight.php
 * در CLI:     php scripts/preflight.php
 *
 * هیچ داده‌ای تغییر نمی‌دهد — فقط می‌خواند.
 */
declare(strict_types=1);

$cli = (PHP_SAPI === 'cli');
if (!$cli) { header('Content-Type: text/html; charset=utf-8'); }

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/db_errors.php';

$rows = [];
$fails = 0;
$warns = 0;

function add(array &$rows, string $name, string $status, string $detail): void
{
    // status: ok | warn | fail
    $rows[] = [$name, $status, $detail];
}

// --- ۱) نسخهٔ PHP ---
$phpOk = version_compare(PHP_VERSION, '8.1.0', '>=');
add($rows, 'PHP version', $phpOk ? 'ok' : 'fail',
    PHP_VERSION . ($phpOk ? '  (نیاز: 8.1 یا بالاتر)' : '  ← نیاز: 8.1 یا بالاتر. XAMPP جدید نصب کن.'));
if (!$phpOk) $fails++;

// --- ۲) اکستنشن‌های اجباری ---
$required = ['pdo_mysql' => 'اتصال به دیتابیس (اجباری)', 'mbstring' => 'متن فارسی (اجباری)'];
$optional = ['curl' => 'پیامک و Web Push', 'openssl' => 'Web Push', 'json' => 'همیشه فعال است'];

foreach ($required as $ext => $why) {
    $ok = extension_loaded($ext);
    add($rows, "extension: $ext", $ok ? 'ok' : 'fail', $ok ? $why : "غیرفعال ← در php.ini خط ;extension=$ext را از حالت کامنت دربیاور");
    if (!$ok) $fails++;
}
foreach ($optional as $ext => $why) {
    $ok = extension_loaded($ext);
    add($rows, "extension: $ext", $ok ? 'ok' : 'warn', $ok ? $why : "غیرفعال (اختیاری) ← $why کار نمی‌کند");
    if (!$ok) $warns++;
}

// --- ۲.۲) مسیر نصب: آیا آدرس درست است؟ ---
// بیشترین سردرگمی این است که کاربر فایل‌ها را در htdocs\madar می‌ریزد و
// بعد http://localhost/install.php را باز می‌کند و 404 می‌گیرد.
$docRoot  = isset($_SERVER['DOCUMENT_ROOT']) ? str_replace('\\', '/', (string)$_SERVER['DOCUMENT_ROOT']) : '';
$appRoot  = str_replace('\\', '/', dirname(__DIR__));
$inSubdir = ($docRoot !== '' && str_starts_with($appRoot, rtrim($docRoot, '/')));
$relPath  = $inSubdir ? trim(substr($appRoot, strlen(rtrim($docRoot, '/'))), '/') : '';
if ($inSubdir) {
    add($rows, 'Install path', 'ok',
        "htdocs" . ($relPath !== '' ? "/{$relPath}" : '') . "  ←  آدرس درست: "
        . ($relPath !== '' ? "http://localhost/{$relPath}/install.php" : 'http://localhost/install.php'));
    if ($relPath !== '') {
        add($rows, 'URL hint', 'warn',
            "فایل‌ها در زیرپوشه‌اند، پس  http://localhost/install.php  کار نمی‌کند (۴۰۴). "
            . "از  http://localhost/{$relPath}/install.php  استفاده کن.");
        $warns++;
    }
} else {
    add($rows, 'Install path', 'warn',
        "پوشهٔ اپ بیرون از htdocs است ← وِب‌سرور آن را سرو نمی‌کند. "
        . "کل پوشه را به C:/xampp/htdocs ببر.");
    $warns++;
}

// --- ۲.۵) پورت MySQL — علت رایج «MySQL shutdown unexpectedly» ---
$cfgPort = defined('DB_PORT') ? (int)DB_PORT : 3306;
$portOpen = @fsockopen('127.0.0.1', $cfgPort, $e1, $e2, 0.4) !== false;
if ($portOpen) {
    add($rows, 'MySQL port', 'ok', "پورت {$cfgPort} باز است ⬅ همین‌جا وصل می‌شود");
} else {
    $found = [];
    foreach ([3306, 3307, 3308] as $p) {
        if ($p === $cfgPort) continue;
        if (@fsockopen('127.0.0.1', $p, $e1, $e2, 0.3) !== false) $found[] = $p;
    }
    if ($found) {
        add($rows, 'MySQL port', 'warn',
            "پورت {$cfgPort} بسته است، اما MySQL روی پورت " . implode(', ', $found) . " باز است ⬅ "
            . "در config/local.php مقدار DB_PORT=" . $found[0] . " بگذار");
        $warns++;
    } else {
        add($rows, 'MySQL port', 'fail',
            "پورت {$cfgPort} بسته است و هیچ MySQL روی ۳۳۰۶/۳۳۰۷/۳۳۰۸ نیست ⬅ "
            . "XAMPP Control Panel → MySQL → Start. اگر خاموش می‌شود: mysql_error.log را ببین");
        $fails++;
    }
}

// --- ۳) اتصال به دیتابیس ---
$dbStatus = 'fail';
$dbDetail = '';
try {
    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', DB_HOST, DB_PORT, DB_NAME, DB_CHARSET);
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 4]);
    $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    $hasUsers = in_array('users', $tables, true);
    $dbStatus = 'ok';
    $dbDetail = sprintf('%s@%s:%d/%s — %d جدول%s', DB_USER, DB_HOST, DB_PORT, DB_NAME, count($tables),
        $hasUsers ? ' · نصب‌شده ✅' : ' · خالی — باید install.php را اجرا کنی');
} catch (Throwable $e) {
    $msg = $e->getMessage();
    if (str_contains($msg, 'Unknown database')) {
        $dbDetail = 'دیتابیس «' . DB_NAME . '» وجود ندارد — این طبیعی است، install.php می‌سازدش';
        $dbStatus = 'warn';
        $warns++;
    } elseif (str_contains($msg, 'Access denied')) {
        $dbDetail = 'نام کاربری یا رمز دیتابیس غلط است ← htdocs/config/local.php را چک کن';
        $dbStatus = 'fail';
        $fails++;
    } elseif (str_contains($msg, 'Connection refused') || str_contains($msg, '2002')) {
        $dbDetail = 'MySQL اجرا نشده ← در XAMPP Control Panel روی MySQL بزن Start';
        $dbStatus = 'fail';
        $fails++;
    } elseif (str_contains($msg, 'Unknown MySQL server host') || str_contains($msg, '2005')) {
        $dbDetail = 'DB_HOST اشتباه است ← باید 127.0.0.1 باشد';
        $dbStatus = 'fail';
        $fails++;
    } else {
        $dbDetail = $msg;
        $dbStatus = 'fail';
        $fails++;
    }
}
add($rows, 'Database connection', $dbStatus, $dbDetail);

// --- ۴) پوشهٔ آپلود ---
$upOk = is_dir(UPLOAD_DIR) && is_writable(UPLOAD_DIR);
add($rows, 'uploads/ writable', $upOk ? 'ok' : 'fail',
    $upOk ? UPLOAD_DIR : UPLOAD_DIR . ' ← قابل نوشتن نیست. روی ویندوز: راست‌کلیک → Properties → دسترسی نوشتن');
if (!$upOk) $fails++;

// --- ۵) فایل‌های ضروری ---
foreach (['install.php', 'index.php', 'includes/models.php', 'sql/schema.sql'] as $f) {
    $ok = is_file(__DIR__ . '/../' . $f);
    add($rows, "file: $f", $ok ? 'ok' : 'fail', $ok ? 'موجود' : 'پیدا نشد ← فایل‌ها کامل آپلود نشده‌اند');
    if (!$ok) $fails++;
}

// --- ۶) سقف آپلود PHP ---
$lim = ini_get('upload_max_filesize');
$post = ini_get('post_max_size');
add($rows, 'PHP upload limit', 'ok', "upload_max_filesize=$lim · post_max_size=$post" .
    (MAX_UPLOAD > 2 * 1024 * 1024 ? ' · برای PDF بزرگ، این دو را در php.ini زیاد کن' : ''));

// --- ۷) وضعیت HTTPS ---
$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
add($rows, 'HTTPS', $https ? 'ok' : 'warn',
    $https ? 'فعال' : 'غیرفعال — روی localhost مشکلی نیست، روی هاست واقعی SSL لازم است');

$ok = ($fails === 0);

// ============================== خروجی CLI ==============================
if ($cli) {
    echo "\n=== مَدار · Preflight ===\n\n";
    foreach ($rows as [$n, $s, $d]) {
        $mark = $s === 'ok' ? '[ OK ]' : ($s === 'warn' ? '[WARN]' : '[FAIL]');
        printf("%s %-26s %s\n", $mark, $n, $d);
    }
    echo "\n";
    echo $ok ? "همه‌چیز آماده است. install.php را اجرا کن.\n" : "$fails مورد باید درست شود.\n";
    exit($ok ? 0 : 1);
}

// ============================== خروجی HTML ==============================
$counts = ['ok' => 0, 'warn' => 0, 'fail' => 0];
foreach ($rows as [, $s,]) $counts[$s]++;
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>بررسی محیط — مَدار</title>
<style>
  :root{--bg:#0b0f0d;--card:#121815;--line:rgba(255,255,255,.08);--ok:#3ddc97;--warn:#f5c451;--fail:#ff6b6b;--txt:#e8efea;--mut:#8fa39a;--gold:#cbaa80}
  *{box-sizing:border-box}
  body{margin:0;background:var(--bg);color:var(--txt);font-family:Vazirmatn,system-ui,Tahoma,sans-serif;display:grid;place-items:start center;padding:40px 16px}
  .card{width:100%;max-width:760px;background:var(--card);border:1px solid var(--line);border-radius:20px;padding:28px}
  h1{margin:0 0 4px;font-size:1.4rem}
  .sub{color:var(--mut);font-size:.9rem;margin:0 0 22px}
  .row{display:grid;grid-template-columns:1fr auto;gap:10px;padding:11px 0;border-bottom:1px solid var(--line);align-items:start}
  .row:last-child{border-bottom:0}
  .n{font-weight:700;font-size:.92rem}
  .d{color:var(--mut);font-size:.83rem;margin-top:3px;line-height:1.6;word-break:break-word}
  .badge{font-size:.72rem;font-weight:900;padding:4px 10px;border-radius:999px;white-space:nowrap}
  .ok{background:rgba(61,220,151,.14);color:var(--ok)}
  .warn{background:rgba(245,196,81,.14);color:var(--warn)}
  .fail{background:rgba(255,107,107,.14);color:var(--fail)}
  .summary{margin-top:22px;padding:16px;border-radius:14px;font-weight:800;text-align:center}
  .summary.good{background:rgba(61,220,151,.10);border:1px solid rgba(61,220,151,.3);color:var(--ok)}
  .summary.bad{background:rgba(255,107,107,.10);border:1px solid rgba(255,107,107,.3);color:var(--fail)}
  .btn{display:inline-block;margin-top:16px;background:var(--gold);color:#10130f;text-decoration:none;font-weight:900;padding:12px 22px;border-radius:12px}
  code{background:rgba(255,255,255,.06);padding:2px 6px;border-radius:6px;font-size:.85em}
  .hint{margin-top:18px;color:var(--mut);font-size:.82rem;line-height:1.8}
</style>
</head>
<body>
<div class="card">
  <h1>بررسی محیط نصب</h1>
  <p class="sub">PHP <?= htmlspecialchars(PHP_VERSION) ?> · <?= htmlspecialchars(PHP_OS_FAMILY) ?> · <?= $counts['ok'] ?> سالم، <?= $counts['warn'] ?> هشدار، <?= $counts['fail'] ?> خطا</p>

  <?php foreach ($rows as [$name, $status, $detail]): ?>
    <div class="row">
      <div>
        <div class="n"><?= htmlspecialchars($name) ?></div>
        <div class="d"><?= htmlspecialchars($detail) ?></div>
      </div>
      <span class="badge <?= $status ?>"><?= $status === 'ok' ? 'سالم' : ($status === 'warn' ? 'هشدار' : 'خطا') ?></span>
    </div>
  <?php endforeach; ?>

  <?php if ($ok): ?>
    <div class="summary good">✓ محیط آماده است — نصب را شروع کن</div>
    <div style="text-align:center"><a class="btn" href="install.php">رفتن به نصب</a></div>
  <?php else: ?>
    <div class="summary bad">✗ <?= $counts['fail'] ?> مورد باید درست شود (بالا را بخوان)</div>
    <div class="hint">
      <strong>رایج‌ترین دو مشکل:</strong><br>
      ۱. MySQL اجرا نشده → XAMPP Control Panel → MySQL → Start<br>
      ۲. رمز دیتابیس غلط → <code>htdocs/config/local.php</code> را باز کن و <code>DB_PASS</code> را درست کن
    </div>
  <?php endif; ?>
</div>
</body>
</html>
