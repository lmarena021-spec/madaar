<?php
/**
 * مَدار — به‌روزرسان امن و دستی
 * این فایل را کنار index.php قرار دهید و پس از ورود به پنل مدیر باز کنید.
 * config/, uploads/, local/ و دیتابیس هرگز از ریپو جایگزین نمی‌شوند.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
boot_session();
require_login();
$updaterUser = current_user();
if (($updaterUser['role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('فقط مدیر سامانه اجازهٔ اجرای به‌روزرسان را دارد.');
}

const UPDATER_REPO = 'lmarena021-spec/madaar';
const UPDATER_BRANCH = 'arena/96209a55-madaar';
const UPDATER_STATE = __DIR__ . '/local-update.json';
const UPDATER_BACKUPS = __DIR__ . '/_backup';
const UPDATER_MAX_ZIP_BYTES = 100 * 1024 * 1024;
const UPDATER_MAX_FILE_BYTES = 30 * 1024 * 1024;
const UPDATER_MAX_TOTAL_BYTES = 256 * 1024 * 1024;

// فایل‌ها و داده‌های نصب محلی در هیچ به‌روزرسانی دست‌کاری نمی‌شوند.
const UPDATER_GUARDED_FILES = [
    'config/config.php', 'config/local.php', '.htaccess', '.gitignore', '.dockerignore', 'storage/.gitkeep',
    'local-update.php', 'updater.php', 'local-update.json',
];
const UPDATER_GUARDED_DIRS = [
    'uploads', '_backup', '.git', '.github', '.devcontainer', 'node_modules', 'harness', 'local', 'scripts',
];

header('Content-Type: text/html; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Cache-Control: no-store, private');

$e = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$state = [];
if (is_file(UPDATER_STATE)) {
    $decoded = json_decode((string)file_get_contents(UPDATER_STATE), true);
    if (is_array($decoded)) $state = $decoded;
}
$installedVersion = trim((string)@file_get_contents(__DIR__ . '/VERSION')) ?: 'نامشخص';
$latestVersion = 'برای بررسی، پیش‌نمایش را بزنید';
$action = (string)($_POST['action'] ?? '');
$logs = [];
$error = '';
$release = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    if (!in_array($action, ['preview', 'apply'], true)) {
        http_response_code(400);
        exit('درخواست نامعتبر است.');
    }
    if (!function_exists('curl_init')) {
        $error = 'افزونهٔ cURL در PHP فعال نیست. در php.ini گزینهٔ extension=curl را فعال و وب‌سرور را راه‌اندازی مجدد کنید.';
    } elseif (!class_exists('ZipArchive')) {
        $error = 'افزونهٔ ZIP در PHP فعال نیست. در php.ini گزینهٔ extension=zip را فعال و وب‌سرور را راه‌اندازی مجدد کنید.';
    } else {
        try {
            $release = updater_fetch_release();
            $latestVersion = $release['version'];
            $files = $release['files'];
            $newFiles = [];
            $changedFiles = [];
            $sameCount = 0;
            $protectedCount = 0;
            foreach ($files as $rel => $content) {
                if (updater_is_protected($rel)) { $protectedCount++; continue; }
                $path = __DIR__ . '/' . $rel;
                if (!is_file($path)) $newFiles[] = $rel;
                elseif (hash_file('sha256', $path) !== hash('sha256', $content)) $changedFiles[] = $rel;
                else $sameCount++;
            }

            $logs[] = 'نسخهٔ GitHub: ' . $release['version'];
            $logs[] = 'Commit: ' . substr($release['sha'], 0, 12);
            $logs[] = 'فایل جدید: ' . count($newFiles) . ' · تغییرکرده: ' . count($changedFiles)
                . ' · بدون تغییر: ' . $sameCount . ' · محافظت‌شده: ' . $protectedCount;

            if ($action === 'preview') {
                foreach (array_slice($newFiles, 0, 40) as $rel) $logs[] = '+ ' . $rel;
                foreach (array_slice($changedFiles, 0, 40) as $rel) $logs[] = '~ ' . $rel;
                if (count($newFiles) + count($changedFiles) > 80) $logs[] = '… فهرست برای نمایش کوتاه شده است.';
                $logs[] = 'پیش‌نمایش است؛ هیچ فایلی تغییر نکرد.';
            } elseif (!$newFiles && !$changedFiles) {
                $logs[] = 'این نصب از قبل با همین فایل‌های GitHub هماهنگ است.';
            } else {
                $toWrite = array_merge($newFiles, $changedFiles);
                updater_preflight_paths($toWrite);
                $stamp = gmdate('Y-m-d_His');
                $backupDir = UPDATER_BACKUPS . '/' . $stamp;
                if (!@mkdir($backupDir, 0750, true) && !is_dir($backupDir)) {
                    throw new RuntimeException('پوشهٔ پشتیبان ساخته نشد؛ دسترسی نوشتن پوشهٔ اصلی را بررسی کنید.');
                }
                $changedBackup = [];
                foreach ($changedFiles as $rel) {
                    $src = __DIR__ . '/' . $rel;
                    $dst = $backupDir . '/' . $rel;
                    if (!@mkdir(dirname($dst), 0750, true) && !is_dir(dirname($dst))) {
                        throw new RuntimeException('ساخت مسیر پشتیبان ناموفق بود: ' . $rel);
                    }
                    if (!@copy($src, $dst)) throw new RuntimeException('پشتیبان‌گیری ناموفق بود: ' . $rel);
                    $changedBackup[$rel] = $dst;
                }
                $manifest = [
                    'created_at' => gmdate(DATE_ATOM),
                    'repository' => UPDATER_REPO,
                    'branch' => UPDATER_BRANCH,
                    'version' => $release['version'],
                    'commit' => $release['sha'],
                    'new_files' => $newFiles,
                    'changed_files' => $changedFiles,
                ];
                if (file_put_contents($backupDir . '/_manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX) === false) {
                    throw new RuntimeException('فایل فهرست پشتیبان ذخیره نشد؛ به‌روزرسانی لغو شد.');
                }

                $written = [];
                try {
                    foreach ($toWrite as $rel) {
                        // ثبت پیش از نوشتن تا اگر نوشتن نیمه‌کاره ماند rollback همین فایل را هم برگرداند.
                        $written[] = $rel;
                        updater_write_file($rel, $files[$rel]);
                    }
                } catch (Throwable $writeError) {
                    foreach (array_reverse($written) as $rel) {
                        $target = __DIR__ . '/' . $rel;
                        if (isset($changedBackup[$rel])) @copy($changedBackup[$rel], $target);
                        else @unlink($target);
                    }
                    throw new RuntimeException('به‌روزرسانی کامل نشد؛ فایل‌های نوشته‌شده تا حد امکان به نسخهٔ قبل برگردانده شدند. علت: ' . $writeError->getMessage(), 0, $writeError);
                }

                $state['last_run'] = gmdate(DATE_ATOM);
                $state['last_commit'] = $release['sha'];
                $state['last_version'] = $release['version'];
                @file_put_contents(UPDATER_STATE, json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
                @chmod(UPDATER_STATE, 0600);
                $logs[] = 'به‌روزرسانی با موفقیت انجام شد؛ نسخهٔ قبلی در _backup/' . $stamp . '/ نگهداری شد.';
                $logs[] = 'در صورت نیاز به تغییر ساختار دیتابیس، راهنمای انتشار را بخوانید و install.php را اجرا کنید.';
                $installedVersion = $release['version'];
            }
        } catch (Throwable $ex) {
            $error = $ex->getMessage();
        }
    }
}

function updater_http(string $url, ?string $saveTo = null, ?int $maxBytes = null): array
{
    if (!function_exists('curl_init')) throw new RuntimeException('افزونهٔ cURL در PHP فعال نیست.');
    $ch = curl_init($url);
    if ($ch === false) throw new RuntimeException('آماده‌سازی اتصال امن به GitHub ناموفق بود.');
    $headers = ['User-Agent: Madar-Updater/2.6.8', 'Accept: application/vnd.github+json'];
    $options = [
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 4,
        CURLOPT_CONNECTTIMEOUT => 20,
        CURLOPT_TIMEOUT => 180,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
        CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ];
    $handle = null;
    $written = 0;
    $tooLarge = false;
    if ($saveTo !== null) {
        $handle = @fopen($saveTo, 'wb');
        if (!$handle) { curl_close($ch); throw new RuntimeException('فایل موقت برای دانلود ساخته نشد.'); }
        $options[CURLOPT_WRITEFUNCTION] = static function ($curl, string $chunk) use ($handle, &$written, &$tooLarge, $maxBytes): int {
            $length = strlen($chunk);
            if ($maxBytes !== null && $length > $maxBytes - $written) {
                $tooLarge = true;
                return 0;
            }
            $count = fwrite($handle, $chunk);
            if ($count === false) return 0;
            $written += $count;
            return $count;
        };
    } else {
        $options[CURLOPT_RETURNTRANSFER] = true;
    }
    curl_setopt_array($ch, $options);
    $body = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $errorText = curl_error($ch);
    $errorCode = curl_errno($ch);
    curl_close($ch);
    if (is_resource($handle)) fclose($handle);
    if ($tooLarge) $errorText = 'بستهٔ دانلودی از سقف اندازهٔ مجاز عبور کرد.';
    elseif ($errorCode !== 0 && $errorText === '') $errorText = 'خطای شبکه هنگام اتصال به GitHub.';
    return ['status' => $status, 'body' => is_string($body) ? $body : '', 'error' => $errorText, 'bytes' => $written];
}

/** @return array{version:string,sha:string,files:array<string,string>} */
function updater_fetch_release(): array
{
    $ref = rawurlencode(UPDATER_BRANCH);
    $meta = updater_http('https://api.github.com/repos/' . UPDATER_REPO . '/commits/' . $ref);
    if ($meta['status'] !== 200 || $meta['error'] !== '') {
        $details = (string)($meta['error'] ?: ((json_decode($meta['body'], true)['message'] ?? '') ?: ''));
        throw new RuntimeException('دریافت اطلاعات نسخه از GitHub ناموفق بود (HTTP ' . $meta['status'] . ')' . ($details !== '' ? ': ' . $details : '.'));
    }
    $commit = json_decode($meta['body'], true);
    $sha = (string)($commit['sha'] ?? '');
    if (!preg_match('/^[a-f0-9]{40}$/i', $sha)) throw new RuntimeException('پاسخ نسخهٔ GitHub معتبر نیست.');

    $zipPath = tempnam(sys_get_temp_dir(), 'madaar-update-');
    if ($zipPath === false) throw new RuntimeException('فایل موقت دانلود ساخته نشد.');
    try {
        // دریافت ZIP با SHA ثابت؛ اگر branch هنگام دانلود جلو برود، metadata و فایل‌ها قاطی نمی‌شوند.
        $download = updater_http('https://api.github.com/repos/' . UPDATER_REPO . '/zipball/' . $sha, $zipPath, UPDATER_MAX_ZIP_BYTES);
        $size = @filesize($zipPath) ?: 0;
        if ($download['status'] !== 200 || $download['error'] !== '' || $size < 100 || $size > UPDATER_MAX_ZIP_BYTES) {
            $details = (string)($download['error'] ?: '');
            throw new RuntimeException('دانلود بستهٔ GitHub ناموفق بود (HTTP ' . $download['status'] . ', ' . $size . ' بایت)' . ($details !== '' ? ': ' . $details : '.'));
        }
        [$files, $version] = updater_read_zip($zipPath);
        return ['version' => $version, 'sha' => $sha, 'files' => $files];
    } finally {
        @unlink($zipPath);
    }
}

/** @return array{0:array<string,string>,1:string} */
function updater_read_zip(string $zipPath): array
{
    $zip = new ZipArchive();
    if ($zip->open($zipPath, ZipArchive::CHECKCONS) !== true) throw new RuntimeException('بستهٔ ZIP خراب یا ناخواناست.');
    try {
        if ($zip->numFiles < 1 || $zip->numFiles > 20000) throw new RuntimeException('تعداد فایل‌های بسته نامعتبر است.');
        $root = '';
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entry = (string)$zip->getNameIndex($i);
            if (str_contains($entry, '/')) { $root = substr($entry, 0, strpos($entry, '/') + 1); break; }
        }
        if ($root === '') throw new RuntimeException('ساختار ZIP گیت‌هاب شناخته نشد.');
        $files = [];
        $totalBytes = 0;
        foreach (range(0, $zip->numFiles - 1) as $i) {
            $entry = (string)$zip->getNameIndex($i);
            if (!str_starts_with($entry, $root)) throw new RuntimeException('مسیر فایل خارج از پوشهٔ اصلی بسته است.');
            $rel = substr($entry, strlen($root));
            if ($rel === '' || str_ends_with($rel, '/')) continue;
            $rel = str_replace('\\', '/', $rel);
            $parts = explode('/', $rel);
            if (str_starts_with($rel, '/') || in_array('..', $parts, true) || in_array('', $parts, true) || str_contains($rel, "\0")) {
                throw new RuntimeException('بسته شامل مسیر فایل ناامن است.');
            }
            $opsys = 0; $attributes = 0;
            if ($zip->getExternalAttributesIndex($i, $opsys, $attributes) && $opsys === ZipArchive::OPSYS_UNIX) {
                $kind = ($attributes >> 16) & 0170000;
                if ($kind === 0120000) throw new RuntimeException('لینک نمادین در بسته پذیرفته نمی‌شود.');
            }
            $stat = $zip->statIndex($i);
            $entrySize = (int)($stat['size'] ?? 0);
            $totalBytes += $entrySize;
            if ($entrySize > UPDATER_MAX_FILE_BYTES || $totalBytes > UPDATER_MAX_TOTAL_BYTES) {
                throw new RuntimeException('اندازهٔ بازشدهٔ بسته از سقف ایمن بیشتر است.');
            }
            $content = $zip->getFromIndex($i);
            if (!is_string($content)) throw new RuntimeException('خواندن فایل ZIP ناموفق بود: ' . $rel);
            $files[$rel] = $content;
        }
        $version = trim((string)($files['VERSION'] ?? ''));
        if (!preg_match('/^\d+\.\d+\.\d+(?:[-+][A-Za-z0-9.-]+)?$/', $version)) {
            throw new RuntimeException('فایل VERSION در نسخهٔ GitHub وجود ندارد یا قالب آن معتبر نیست.');
        }
        return [$files, $version];
    } finally {
        $zip->close();
    }
}

function updater_is_protected(string $rel): bool
{
    if (in_array($rel, UPDATER_GUARDED_FILES, true)) return true;
    foreach (UPDATER_GUARDED_DIRS as $dir) {
        if ($rel === $dir || str_starts_with($rel, $dir . '/')) return true;
    }
    return false;
}

function updater_preflight_paths(array $paths): void
{
    $root = realpath(__DIR__);
    if ($root === false || !is_writable($root)) throw new RuntimeException('پوشهٔ اصلی برنامه قابل نوشتن نیست.');
    foreach ($paths as $rel) {
        if (updater_is_protected($rel)) throw new RuntimeException('تلاش برای جایگزینی مسیر محافظت‌شده رد شد.');
        $parts = explode('/', $rel);
        $walk = $root;
        foreach ($parts as $index => $part) {
            $walk .= DIRECTORY_SEPARATOR . $part;
            if (is_link($walk)) throw new RuntimeException('مسیر دارای symlink است و برای ایمنی به‌روزرسانی لغو شد: ' . $rel);
            if ($index < count($parts) - 1 && file_exists($walk) && !is_dir($walk)) {
                throw new RuntimeException('در مسیر فایل، یک فایل به‌جای پوشه وجود دارد: ' . $rel);
            }
        }
        $parent = dirname($root . DIRECTORY_SEPARATOR . $rel);
        if (is_dir($parent) && !is_writable($parent)) throw new RuntimeException('دسترسی نوشتن این پوشه کافی نیست: ' . $rel);
        $target = $root . DIRECTORY_SEPARATOR . $rel;
        if (is_file($target) && !is_writable($target)) throw new RuntimeException('دسترسی نوشتن فایل کافی نیست: ' . $rel);
    }
}

function updater_write_file(string $rel, string $content): void
{
    $target = __DIR__ . '/' . $rel;
    $parent = dirname($target);
    if (!is_dir($parent) && !@mkdir($parent, 0755, true) && !is_dir($parent)) {
        throw new RuntimeException('ساخت پوشهٔ مقصد ناموفق بود: ' . $rel);
    }
    $tmp = @tempnam($parent, '.madaar-update-');
    if ($tmp === false) throw new RuntimeException('ساخت فایل موقت ناموفق بود: ' . $rel);
    try {
        if (file_put_contents($tmp, $content, LOCK_EX) !== strlen($content)) throw new RuntimeException('نوشتن فایل ناموفق بود: ' . $rel);
        $mode = is_file($target) ? (fileperms($target) & 0777) : 0644;
        @chmod($tmp, $mode);
        if (!@rename($tmp, $target)) {
            if (is_file($target) && !@unlink($target)) throw new RuntimeException('جایگزینی فایل ناموفق بود: ' . $rel);
            if (!@rename($tmp, $target)) throw new RuntimeException('جایگزینی فایل ناموفق بود: ' . $rel);
        }
    } finally {
        if (is_file($tmp)) @unlink($tmp);
    }
}

// نمایش نسخهٔ مقصد بدون دانلود ZIP؛ در صورت قطع اینترنت دکمهٔ پیش‌نمایش همچنان خطای دقیق می‌دهد.
if ($_SERVER['REQUEST_METHOD'] !== 'POST' && function_exists('curl_init')) {
    $versionCheck = updater_http('https://api.github.com/repos/' . UPDATER_REPO . '/contents/VERSION?ref=' . rawurlencode(UPDATER_BRANCH));
    $versionData = $versionCheck['status'] === 200 ? json_decode($versionCheck['body'], true) : null;
    $encodedVersion = is_array($versionData) ? (string)($versionData['content'] ?? '') : '';
    $candidateVersion = trim((string)base64_decode(str_replace("\n", '', $encodedVersion), true));
    if ($versionCheck['status'] === 200 && preg_match('/^\\d+\\.\\d+\\.\\d+(?:[-+][A-Za-z0-9.-]+)?$/', $candidateVersion)) {
        $latestVersion = $candidateVersion;
    }
}
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>به‌روزرسان مَدار</title>
<style>
:root{color-scheme:dark;--bg:#0c1118;--card:#141c26;--line:#263342;--text:#edf2f7;--muted:#9aa9b8;--gold:#e0b746;--green:#58c987;--red:#ff7777;--blue:#74baf0}
*{box-sizing:border-box}body{margin:0;padding:24px;background:radial-gradient(ellipse at top,#172536,var(--bg) 60%);color:var(--text);font:15px/1.8 system-ui,-apple-system,"Segoe UI",Tahoma,sans-serif}
.wrap{width:min(820px,100%);margin:24px auto}header{display:flex;align-items:center;justify-content:space-between;gap:16px;margin-bottom:20px}h1{margin:0;font-size:clamp(1.3rem,3vw,1.8rem)}.sub{color:var(--muted);font-size:.9rem}.badge{border:1px solid #685932;background:#3a301a;color:#f4d988;border-radius:999px;padding:4px 12px;font-size:.78rem;white-space:nowrap}
.card{background:linear-gradient(150deg,rgba(255,255,255,.035),transparent),var(--card);border:1px solid var(--line);border-radius:18px;padding:20px;margin:14px 0;box-shadow:0 18px 55px #0003}.versions{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px}.version{border:1px solid var(--line);background:#0e151e;border-radius:13px;padding:13px 15px}.version span{display:block;color:var(--muted);font-size:.78rem}.version strong{font-size:1.1rem}.version code{direction:ltr;display:block;color:#cbd8e5;font-size:.78rem;overflow-wrap:anywhere}
.actions{display:flex;flex-wrap:wrap;gap:10px;margin-top:16px}.btn{border:0;border-radius:11px;padding:11px 18px;font:inherit;font-weight:750;cursor:pointer;transition:.16s}.btn:hover{transform:translateY(-1px);filter:brightness(1.07)}.btn:focus-visible{outline:3px solid #fff8;outline-offset:2px}.primary{background:linear-gradient(135deg,#f1d16c,var(--gold));color:#241a05}.secondary{background:#263545;color:var(--text)}.note,.muted{color:var(--muted);font-size:.84rem}.log{margin:0;white-space:pre-wrap;overflow-wrap:anywhere;background:#0a1017;border:1px solid var(--line);border-radius:12px;padding:14px;font:13px/1.8 ui-monospace,SFMono-Regular,monospace;direction:ltr;text-align:left;color:#d6e2ee}.error{border-color:#793a42;color:#ffd9d9}.ok{color:var(--green)}ul{padding-right:21px;margin:8px 0}.danger-note{border-right:3px solid var(--gold);padding:8px 12px;background:#e0b74612;border-radius:7px}.small{font-size:.76rem;color:var(--muted)}a{color:var(--blue)}
@media(max-width:560px){body{padding:14px}.wrap{margin:8px auto}header{align-items:flex-start;flex-direction:column}.versions{grid-template-columns:1fr}.card{padding:16px}.btn{width:100%}}
</style>
</head>
<body>
<main class="wrap">
  <header><div><h1>به‌روزرسان مَدار</h1><div class="sub">دریافت امن فایل‌ها از GitHub · فقط برای مدیر سامانه</div></div><span class="badge">نسخهٔ <?= $e($installedVersion) ?></span></header>

  <section class="card">
    <div class="versions">
      <div class="version"><span>نسخهٔ نصب‌شده</span><strong><?= $e($installedVersion) ?></strong></div>
      <div class="version"><span>نسخهٔ آمادهٔ دریافت</span><strong><?= $e($latestVersion) ?></strong></div>
      <div class="version"><span>منبع به‌روزرسانی</span><strong>GitHub</strong><code><?= $e(UPDATER_REPO . ' · ' . UPDATER_BRANCH) ?></code></div>
    </div>
    <p class="danger-note">پیش از اعمال، ابتدا «پیش‌نمایش تغییرات» را اجرا کنید. فایل‌های پیکربندی، دیتابیس و uploads محافظت می‌شوند؛ فایل‌های تغییرکرده در <code>_backup/</code> پشتیبان‌گیری می‌شوند.</p>
    <div class="actions">
      <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="preview"><button class="btn secondary" type="submit">پیش‌نمایش تغییرات</button></form>
      <form method="post" onsubmit="return confirm('فایل‌های برنامه با نسخهٔ GitHub جایگزین شوند؟ قبل از ادامه مطمئن شوید پشتیبان دیتابیس دارید.');"><?= csrf_field() ?><input type="hidden" name="action" value="apply"><button class="btn primary" type="submit">دریافت و به‌روزرسانی</button></form>
    </div>
    <p class="small">نسخهٔ هدف از فایل VERSION شاخهٔ بالا خوانده می‌شود. فایل‌های اضافی نصب حذف نمی‌شوند؛ این ابزار فقط فایل‌های جدید و تغییرکردهٔ برنامه را می‌نویسد.</p>
    <p class="small">خود فایل <code>local-update.php</code> و تنظیمات نصب عمداً جایگزین نمی‌شوند؛ برای ارتقای ابزار، نسخهٔ جدید updater را جداگانه در ریشهٔ سایت نصب کنید.</p>
  </section>

  <?php if ($error !== ''): ?><section class="card" role="alert"><b style="color:var(--red)">به‌روزرسانی انجام نشد</b><pre class="log error" style="margin-top:10px"><?= $e($error) ?></pre></section><?php endif ?>
  <?php if ($logs): ?><section class="card"><b><?= $action === 'preview' ? 'گزارش پیش‌نمایش' : 'گزارش به‌روزرسانی' ?></b><pre class="log" style="margin-top:10px"><?= $e(implode("\n", $logs)) ?></pre></section><?php endif ?>
  <?php if (!empty($state['last_run'])): ?><p class="small">آخرین به‌روزرسانی ثبت‌شده: <?= $e($state['last_run']) ?> · commit <code><?= $e(substr((string)($state['last_commit'] ?? ''), 0, 12)) ?></code></p><?php endif ?>
</main>
</body>
</html>
