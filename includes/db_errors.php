<?php
/**
 * ترجمهٔ خطاهای اتصال دیتابیس به زبان آدم
 * ============================================================
 * مشکل: وقتی MySQL خاموش است، کاربر این را می‌دید:
 *
 *   SQLSTATE[HY000] [2002] No connection could be made because
 *   the target machine actively refused it.
 *
 * این پیام برای برنامه‌نویس است، نه برای کسی که می‌خواهد سایتش را بالا بیاورد.
 * نه می‌گوید چه شده، نه می‌گوید چه کار کند، نه می‌گوید کجا را نگاه کند.
 *
 * این فایل هر خطای اتصال را به سه بخش ترجمه می‌کند:
 *   یعنی چه؟  /  چه کار کنم؟  /  کجا را نگاه کنم؟
 */
declare(strict_types=1);

/**
 * @return array{
 *   code:string, title:string, meaning:string,
 *   steps:list<string>, links:list<array{label:string,url:string}>, raw:string
 * }
 */
function madar_db_error_help(Throwable $e): array
{
    $raw = $e->getMessage();
    $port  = defined('DB_PORT')  ? (int)DB_PORT  : 3306;
    $name  = defined('DB_NAME')  ? (string)DB_NAME : 'madar_konkur';
    $user  = defined('DB_USER')  ? (string)DB_USER : 'root';
    $host  = defined('DB_HOST')  ? (string)DB_HOST : '127.0.0.1';
    $base  = defined('BASE_URL') ? rtrim((string)BASE_URL, '/') : '';

    // پورت‌هایی که واقعاً کسی رویشان گوش می‌دهد
    $open = [];
    foreach ([3306, 3307, 3308, $port] as $p) {
        $s = @fsockopen('127.0.0.1', $p, $en, $es, 0.3);
        if ($s !== false) { fclose($s); $open[$p] = true; }
    }
    $open = array_keys(array_unique($open));
    sort($open);

    // ---------- ۱) سرور بالا نیست (2002 / 2003) ----------
    if (str_contains($raw, '2002') || str_contains($raw, '2003')
        || stripos($raw, 'actively refused') !== false
        || stripos($raw, 'No connection could be made') !== false) {

        $steps = ['XAMPP Control Panel را باز کن و روی MySQL دکمهٔ Start بزن.'];
        if ($open) {
            $steps[] = 'MySQL روی پورت ' . implode(' یا ', $open) . ' باز است، ولی برنامه روی پورت ' . $port . ' می‌گردد.';
            $steps[] = 'فایل config/local.php را باز کن و DB_PORT را روی ' . $open[0] . ' بگذار.';
        } else {
            $steps[] = 'اگر Start می‌زنی و بلافاصله قرمز می‌شود: در پوشهٔ madar فایل xampp_mysql_diagnose.bat را دابل‌کلیک کن.';
            $steps[] = 'اگر چند ثانیه بعد از Start می‌میرد: xampp_mysql_rollback.bat را اجرا کن.';
        }
        return [
            'code'    => 'server-down',
            'title'   => 'MySQL اجرا نمی‌شود',
            'meaning' => 'سرور دیتابیس خاموش است. روی پورت ' . $port . ' هیچ چیزی جواب نمی‌دهد، '
                       . 'پس هیچ صفحه‌ای نمی‌تواند باز شود. این خطا مربوط به کد نیست.',
            'steps'   => $steps,
            'links'   => $base ? [
                ['label' => 'راهنمای تصویری عیب‌یابی', 'url' => $base . '/xampp_mysql_fix.php'],
                ['label' => 'بررسی محیط', 'url' => $base . '/preflight.php'],
            ] : [],
            'raw'     => $raw,
        ];
    }

    // ---------- ۲) دیتابیس ساخته نشده (1049) ----------
    if (str_contains($raw, '1049') || stripos($raw, 'Unknown database') !== false) {
        return [
            'code'    => 'no-database',
            'title'   => 'دیتابیس «' . $name . '» ساخته نشده',
            'meaning' => 'به MySQL وصل شدیم — خود سرور سالم است — ولی دیتابیسی با این نام وجود ندارد. '
                       . 'یعنی نصب‌کننده یک بار اجرا نشده.',
            'steps'   => [
                'یک بار این آدرس را باز کن و دکمهٔ نصب را بزن: ' . ($base ?: 'http://localhost/madar') . '/install.php',
                'بعد از پایان موفق، فایل install.php را پاک کن.',
            ],
            'links'   => $base ? [['label' => 'اجرای نصب', 'url' => $base . '/install.php']] : [],
            'raw'     => $raw,
        ];
    }

    // ---------- ۳) نام کاربری/رمز غلط (1045) ----------
    if (str_contains($raw, '1045') || stripos($raw, 'Access denied') !== false) {
        return [
            'code'    => 'bad-credentials',
            'title'   => 'نام کاربری یا رمز دیتابیس غلط است',
            'meaning' => 'MySQL بیدار است و جواب داد، ولی کاربر «' . $user . '» را با این رمز قبول نکرد.',
            'steps'   => [
                'فایل config/local.php را باز کن.',
                'در XAMPP پیش‌فرض، DB_USER باید root باشد و DB_PASS خالی.',
                'اگر رمز root را عوض کرده‌ای، همان را در DB_PASS بگذار.',
            ],
            'links'   => [],
            'raw'     => $raw,
        ];
    }

    // ---------- ۴) جدول نیست (1146) ----------
    if (str_contains($raw, '1146') || stripos($raw, "doesn't exist") !== false) {
        return [
            'code'    => 'no-tables',
            'title'   => 'جداول ساخته نشده‌اند',
            'meaning' => 'دیتابیس هست ولی جدول‌هایش خالی است. نصب نیمه‌کاره مانده.',
            'steps'   => [
                'آدرس install.php?update=1 را باز کن تا ساخت جداول کامل شود.',
                'اگر خطا داد، متن خطا را ببین؛ اغلب از قطع شدن وسط نصب است.',
            ],
            'links'   => $base ? [['label' => 'تکمیل نصب', 'url' => $base . '/install.php?update=1']] : [],
            'raw'     => $raw,
        ];
    }

    // ---------- ۵) نامشخص ----------
    return [
        'code'    => 'unknown',
        'title'   => 'خطای اتصال به دیتابیس',
        'meaning' => 'خطایی رخ داد که در دسته‌های شناخته‌شده نبود. متن اصلی پایین آمده تا بشود جست‌وجو کرد.',
        'steps'   => [
            'اول مطمئن شو MySQL در XAMPP Control Panel سبز است.',
            'اگر سبز است، xampp_mysql_diagnose.bat را اجرا کن.',
        ],
        'links'   => $base ? [['label' => 'عیب‌یابی', 'url' => $base . '/xampp_mysql_fix.php']] : [],
        'raw'     => $raw,
    ];
}

/**
 * صفحهٔ کامل خطای دیتابیس — مستقل و بدون وابستگی به layout،
 * تا حتی وقتی خودِ اپ بالا نمی‌آید هم درست نمایش داده شود.
 */
function madar_render_db_error_page(array $h, int $status = 503): void
{
    if (!headers_sent()) {
        http_response_code($status);
        header('Content-Type: text/html; charset=utf-8');
        header('Retry-After: 10');
    }
    $base = defined('BASE_URL') ? rtrim((string)BASE_URL, '/') : '';
    ?><!DOCTYPE html>
<html lang="fa" dir="rtl"><head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= htmlspecialchars($h['title']) ?> · مَدار</title>
<style>
  :root{--bg:#0c1512;--card:#16211c;--line:#283530;--t1:#eef2ee;--t2:#b9c4bd;--t3:#8d9a93;
        --gold:#cbac80;--danger:#d97474;--r:18px}
  *{box-sizing:border-box}
  body{margin:0;min-height:100vh;display:grid;place-items:center;padding:24px 16px;
       background:radial-gradient(circle at 20% 0%,rgba(203,172,128,.10),transparent 45%),var(--bg);
       color:var(--t1);font-family:system-ui,'Segoe UI',Tahoma,sans-serif;line-height:1.85;direction:rtl}
  .box{width:100%;max-width:620px;background:var(--card);border:1px solid var(--line);
       border-radius:var(--r);padding:26px 24px;border-inline-start:3px solid var(--danger)}
  .ico{width:46px;height:46px;border-radius:13px;display:grid;place-items:center;
       background:rgba(217,116,116,.14);color:var(--danger);font-size:1.4rem;margin-bottom:14px}
  h1{margin:0 0 8px;font-size:1.2rem;font-weight:900}
  p{margin:0 0 14px;color:var(--t2);font-size:.93rem}
  ol{margin:0 0 16px;padding-inline-start:20px;color:var(--t2);font-size:.92rem}
  li{margin-bottom:7px}
  a.btn{display:inline-flex;align-items:center;gap:7px;min-height:42px;padding:0 16px;
        border-radius:12px;border:1px solid var(--gold);color:var(--gold);
        text-decoration:none;font-size:.87rem;font-weight:800;margin-inline-end:8px;margin-bottom:8px}
  a.btn:hover{background:rgba(203,172,128,.12)}
  details{margin-top:6px;border-top:1px solid var(--line);padding-top:12px}
  summary{cursor:pointer;font-size:.78rem;color:var(--t3)}
  code{display:block;margin-top:8px;font-size:.76rem;color:var(--t3);
       direction:ltr;text-align:left;overflow-wrap:anywhere;line-height:1.6}
  .meta{font-size:.76rem;color:var(--t3);margin-top:14px}
</style></head>
<body>
<div class="box">
  <div class="ico">⚠</div>
  <h1><?= htmlspecialchars($h['title']) ?></h1>
  <p><?= htmlspecialchars($h['meaning']) ?></p>
  <?php if ($h['steps']): ?>
  <ol><?php foreach ($h['steps'] as $s): ?><li><?= htmlspecialchars($s) ?></li><?php endforeach; ?></ol>
  <?php endif; ?>
  <?php foreach ($h['links'] as $l): ?>
    <a class="btn" href="<?= htmlspecialchars($l['url']) ?>"><?= htmlspecialchars($l['label']) ?></a>
  <?php endforeach; ?>
  <?php if ($base): ?>
    <a class="btn" href="<?= htmlspecialchars($base) ?>/preflight.php">بررسی محیط</a>
  <?php endif; ?>
  <details>
    <summary>متن اصلی خطا (برای جست‌وجو)</summary>
    <code><?= htmlspecialchars($h['raw']) ?></code>
  </details>
  <div class="meta">این صفحه از خطای اتصال دیتابیس ساخته شده و به دیتابیس نیاز ندارد.</div>
</div>
</body></html><?php
    exit;
}
