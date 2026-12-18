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
const UPDATER_MAX_INCREMENTAL_FILES = 40;
const UPDATER_MAX_PARALLEL_BLOBS = 4;

// فایل‌ها و داده‌های نصب محلی در هیچ به‌روزرسانی دست‌کاری نمی‌شوند.
const UPDATER_GUARDED_FILES = [
    'config/config.php', 'config/local.php', '.htaccess', '.gitignore', '.dockerignore', 'storage/.gitkeep',
    'updater.php', 'local-update.json',
];
const UPDATER_GUARDED_DIRS = [
    'uploads', 'storage', '_backup', '.git', '.github', '.devcontainer', 'node_modules', 'harness', 'local', 'scripts',
];

function updater_branch(): string
{
    $candidate = trim((string)(getenv('MADAR_UPDATER_BRANCH') ?: ''));
    if ($candidate !== '' && preg_match('~^[A-Za-z0-9._/-]{1,100}$~', $candidate)
        && !str_contains($candidate, '..') && !str_contains($candidate, '//')
        && !str_starts_with($candidate, '/') && !str_ends_with($candidate, '/')) {
        return $candidate;
    }
    return UPDATER_BRANCH;
}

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
$latestVersion = 'در حال بررسی GitHub…';
$latestCommit = '';
$syncStatus = 'وضعیت نامشخص';
$syncStatusClass = '';
$action = (string)($_POST['action'] ?? '');
$logs = [];
$error = '';
$checkError = '';
$release = null;
$applySuccess = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    if (!in_array($action, ['preview', 'apply'], true)) {
        http_response_code(400);
        exit('درخواست نامعتبر است.');
    }
    if (!function_exists('curl_init')) {
        $error = 'افزونهٔ cURL در PHP فعال نیست. در php.ini گزینهٔ extension=curl را فعال و وب‌سرور را راه‌اندازی مجدد کنید.';
    } else {
        try {
            $release = updater_fetch_release((string)($state['last_commit'] ?? ''), $action === 'apply');
            $latestVersion = $release['version'];
            $latestCommit = $release['sha'];
            $logs[] = 'نسخهٔ نصب‌شده: ' . $installedVersion . '  ←  نسخهٔ GitHub: ' . $release['version'];
            $logs[] = 'Commit مقصد: ' . substr($release['sha'], 0, 12);
            if ($release['base_sha'] !== '') $logs[] = 'مبنای ثبت‌شده: ' . substr($release['base_sha'], 0, 12);

            if ($release['mode'] === 'current') {
                $logs[] = 'همین commit از قبل نصب است؛ هیچ فایلی دریافت نشد.';
            } elseif ($action === 'preview') {
                if ($release['mode'] === 'full') {
                    $logs[] = 'همگام‌سازی کامل لازم است؛ اجرای تأییدشده یک بستهٔ فشرده دانلود می‌کند (معمولاً فقط در نصب نخست یا وقتی تاریخچهٔ مبنا در GitHub در دسترس نباشد).';
                    $logs[] = 'پیش‌نمایش سبک بود؛ هنوز بسته یا فایل برنامه دانلود نشده است.';
                } else {
                    $updates = $release['updates'];
                    $deletions = $release['deletions'];
                    $logs[] = 'حالت افزایشی: فقط ' . count($updates) . ' فایل تغییرکرده/جدید و ' . count($deletions) . ' حذفِ ثبت‌شده بررسی می‌شود؛ ZIP کامل دانلود نمی‌شود.';
                    if ($release['protected']) $logs[] = 'مسیرهای محافظت‌شدهٔ نادیده‌گرفته‌شده: ' . count($release['protected']);
                    foreach (array_slice($updates, 0, 60) as $item) $logs[] = ($item['status'] === 'added' ? '+ ' : '~ ') . $item['path'];
                    foreach (array_slice($deletions, 0, 40) as $rel) $logs[] = '− ' . $rel;
                    if (count($updates) + count($deletions) > 100) $logs[] = '… فهرست برای نمایش کوتاه شده است.';
                }
                $logs[] = 'پیش‌نمایش است؛ هیچ فایلی تغییر نکرد.';
            } else {
                if ($release['mode'] === 'full' && !class_exists('ZipArchive')) {
                    throw new RuntimeException('این نصب به همگام‌سازی کامل نیاز دارد اما افزونهٔ ZIP فعال نیست. افزونهٔ ZIP را فعال کنید؛ در به‌روزرسانی‌های بعدیِ دارای مبنای معتبر، دانلود افزایشی به ZIP وابسته نیست.');
                }
                $result = updater_apply_release($release, $state);
                $applySuccess = true;
                $installedVersion = $release['version'];
                $logs[] = 'فایل جدید: ' . $result['new'] . ' · تغییرکرده: ' . $result['changed'] . ' · حذف‌شده طبق GitHub: ' . $result['deleted'];
                $logs[] = 'حجم فایل‌های دریافتی: ' . number_format($result['bytes']) . ' بایت';
                $logs[] = 'به‌روزرسانی موفق بود؛ commit نصب‌شده اکنون ' . substr($release['sha'], 0, 12) . ' است.';
                if ($result['backup'] !== '') $logs[] = 'نسخهٔ قبلی در _backup/' . $result['backup'] . '/ پشتیبان‌گیری شد.';
                $logs[] = 'در صورت نیاز به تغییر ساختار دیتابیس، راهنمای انتشار را بخوانید و install.php را اجرا کنید.';
            }
        } catch (Throwable $ex) {
            $error = $ex->getMessage();
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && function_exists('curl_init')) {
    try {
        // بررسی فقط metadata/فهرست تغییرات است؛ در بازکردن صفحه هیچ فایل یا ZIP دانلود نمی‌شود.
        $release = updater_fetch_release((string)($state['last_commit'] ?? ''), false);
        $latestVersion = $release['version'];
        $latestCommit = $release['sha'];
    } catch (Throwable $ex) {
        $checkError = $ex->getMessage();
        $latestVersion = 'بررسی ناموفق';
    }
}

if ($release !== null && $error === '' && $checkError === '') {
    if ($applySuccess) {
        $syncStatus = 'به‌روز شد';
        $syncStatusClass = 'good';
    } elseif ($release['mode'] === 'current') {
        $syncStatus = 'همگام و به‌روز';
        $syncStatusClass = 'good';
    } elseif ($release['mode'] === 'full') {
        $syncStatus = 'همگام‌سازی کامل لازم';
        $syncStatusClass = 'pending';
    } else {
        $pendingCount = count($release['updates']) + count($release['deletions']);
        $syncStatus = $pendingCount . ' تغییر آماده';
        $syncStatusClass = 'pending';
    }
} elseif ($checkError !== '' || $error !== '') {
    $syncStatus = 'بررسی/به‌روزرسانی ناموفق';
    $syncStatusClass = 'failed';
}


function updater_http(string $url, ?string $saveTo = null, ?int $maxBytes = null): array
{
    if (!function_exists('curl_init')) throw new RuntimeException('افزونهٔ cURL در PHP فعال نیست.');
    $ch = curl_init($url);
    if ($ch === false) throw new RuntimeException('آماده‌سازی اتصال امن به GitHub ناموفق بود.');
    $headers = ['User-Agent: Madar-Updater', 'Accept: application/vnd.github+json'];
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
    } elseif ($maxBytes !== null) {
        $memoryBody = '';
        $tooLarge = false;
        $options[CURLOPT_WRITEFUNCTION] = static function ($curl, string $chunk) use (&$memoryBody, &$tooLarge, $maxBytes): int {
            if (strlen($memoryBody) + strlen($chunk) > $maxBytes) { $tooLarge = true; return 0; }
            $memoryBody .= $chunk;
            return strlen($chunk);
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
    if ($tooLarge) $errorText = 'پاسخ GitHub از سقف اندازهٔ مجاز عبور کرد.';
    elseif ($errorCode !== 0 && $errorText === '') $errorText = 'خطای شبکه هنگام اتصال به GitHub.';
    $responseBody = isset($memoryBody) ? $memoryBody : (is_string($body) ? $body : '');
    return ['status' => $status, 'body' => $responseBody, 'error' => $errorText, 'bytes' => $written];
}

function updater_http_retry(string $url, ?string $saveTo = null, ?int $maxBytes = null): array
{
    $result = ['status'=>0,'body'=>'','error'=>'اتصال به GitHub برقرار نشد.','bytes'=>0];
    for ($attempt = 0; $attempt < 3; $attempt++) {
        $result = updater_http($url, $saveTo, $maxBytes);
        $status = (int)$result['status'];
        $transient = $status === 0 || $status === 429 || $status >= 500;
        if (!$transient || $attempt === 2) return $result;
        usleep(($attempt + 1) * 350000);
    }
    return $result;
}

/** @return array<string,mixed> */
function updater_fetch_release(string $baseSha = '', bool $withContent = false): array
{
    $ref = rawurlencode(updater_branch());
    $meta = updater_http_retry('https://api.github.com/repos/' . UPDATER_REPO . '/commits/' . $ref);
    if ($meta['status'] !== 200 || $meta['error'] !== '') {
        $details = (string)($meta['error'] ?: ((json_decode($meta['body'], true)['message'] ?? '') ?: ''));
        throw new RuntimeException('دریافت اطلاعات نسخه از GitHub ناموفق بود (HTTP ' . $meta['status'] . ')' . ($details !== '' ? ': ' . $details : '.'));
    }
    $commit = json_decode($meta['body'], true);
    $sha = strtolower((string)($commit['sha'] ?? ''));
    if (!preg_match('/^[a-f0-9]{40}$/', $sha)) throw new RuntimeException('پاسخ نسخهٔ GitHub معتبر نیست.');

    $versionResponse = updater_http_retry('https://api.github.com/repos/' . UPDATER_REPO . '/contents/VERSION?ref=' . $sha);
    if ($versionResponse['status'] !== 200 || $versionResponse['error'] !== '') {
        $details = (string)($versionResponse['error'] ?: ((json_decode($versionResponse['body'], true)['message'] ?? '') ?: ''));
        throw new RuntimeException('خواندن نسخه از GitHub ناموفق بود (HTTP ' . $versionResponse['status'] . ')' . ($details !== '' ? ': ' . $details : '.'));
    }
    $versionData = json_decode($versionResponse['body'], true);
    $encodedVersion = is_array($versionData) ? (string)($versionData['content'] ?? '') : '';
    $version = trim((string)base64_decode(preg_replace('/\s+/', '', $encodedVersion), true));
    if (!preg_match('/^\d+\.\d+\.\d+(?:[-+][A-Za-z0-9.-]+)?$/', $version)) {
        throw new RuntimeException('فایل VERSION در GitHub وجود ندارد یا قالب آن معتبر نیست.');
    }

    $baseSha = strtolower(trim($baseSha));
    $baseValid = preg_match('/^[a-f0-9]{40}$/', $baseSha) === 1;
    $mode = 'full';
    $changeList = [];
    if ($baseValid && hash_equals($baseSha, $sha)) {
        return ['version'=>$version,'sha'=>$sha,'base_sha'=>$baseSha,'mode'=>'current','updates'=>[],'deletions'=>[],'protected'=>[],'files'=>[],'download_bytes'=>0];
    }

    if ($baseValid) {
        $compare = updater_http_retry('https://api.github.com/repos/' . UPDATER_REPO . '/compare/' . $baseSha . '...' . $sha);
        if ($compare['status'] === 200 && $compare['error'] === '') {
            $compareData = json_decode($compare['body'], true);
            if (!is_array($compareData) || !is_array($compareData['files'] ?? null)) {
                throw new RuntimeException('فهرست تغییرات GitHub ناقص یا نامعتبر است.');
            }
            $compareStatus = (string)($compareData['status'] ?? '');
            $changeList = $compareData['files'];
            if (in_array($compareStatus, ['ahead', 'identical'], true)
                && count($changeList) < 300
                && count($changeList) <= UPDATER_MAX_INCREMENTAL_FILES) {
                $mode = 'incremental';
            }
        } elseif (!in_array($compare['status'], [404, 422], true)) {
            $details = (string)($compare['error'] ?: ((json_decode($compare['body'], true)['message'] ?? '') ?: ''));
            throw new RuntimeException('مقایسهٔ نسخه‌ها در GitHub ناموفق بود (HTTP ' . $compare['status'] . ')' . ($details !== '' ? ': ' . $details : '.'));
        }
        // تاریخچهٔ مبنا در دسترس نیست/شاخه بازنویسی شده/فهرست بسیار بزرگ است:
        // یک بستهٔ کامل و پین‌شده جایگزین می‌شود تا هیچ تغییر جا نماند.
    }

    $updates = [];
    $deletions = [];
    $protected = [];
    if ($mode === 'incremental') {
        foreach ($changeList as $change) {
            if (!is_array($change)) throw new RuntimeException('یکی از رکوردهای تغییر GitHub معتبر نیست.');
            $status = (string)($change['status'] ?? '');
            $rel = (string)($change['filename'] ?? '');
            if (!updater_valid_path($rel)) throw new RuntimeException('GitHub یک مسیر فایل ناامن یا نامعتبر برگرداند.');
            if ($status === 'renamed') {
                $previous = (string)($change['previous_filename'] ?? '');
                if ($previous !== '' && !updater_valid_path($previous)) throw new RuntimeException('مسیر قبلی فایل تغییرنام‌یافته نامعتبر است.');
                if ($previous !== '') {
                    if (updater_is_protected($previous)) $protected[] = $previous;
                    else $deletions[] = $previous;
                }
            }
            if ($status === 'removed') {
                if (updater_is_protected($rel)) $protected[] = $rel;
                else $deletions[] = $rel;
                continue;
            }
            if (updater_is_protected($rel)) { $protected[] = $rel; continue; }
            $blobSha = strtolower((string)($change['sha'] ?? ''));
            if (!preg_match('/^[a-f0-9]{40}$/', $blobSha)) throw new RuntimeException('شناسهٔ محتوای یکی از فایل‌های GitHub نامعتبر است: ' . $rel);
            $updates[] = ['path'=>$rel,'sha'=>$blobSha,'status'=>$status === 'added' ? 'added' : 'modified'];
        }
        $deletions = array_values(array_unique($deletions));
        $protected = array_values(array_unique($protected));
        $files = [];
        $downloadBytes = 0;
        if ($withContent && $updates) {
            [$files, $downloadBytes] = updater_fetch_blobs($updates);
        }
        return ['version'=>$version,'sha'=>$sha,'base_sha'=>$baseSha,'mode'=>'incremental','updates'=>$updates,'deletions'=>$deletions,'protected'=>$protected,'files'=>$files,'download_bytes'=>$downloadBytes];
    }

    if (!$withContent) {
        return ['version'=>$version,'sha'=>$sha,'base_sha'=>$baseValid ? $baseSha : '', 'mode'=>'full','updates'=>[],'deletions'=>[],'protected'=>[],'files'=>[],'download_bytes'=>0];
    }
    if (!class_exists('ZipArchive')) throw new RuntimeException('برای همگام‌سازی کامل، افزونهٔ ZIP در PHP فعال نیست. extension=zip را فعال کنید.');

    $zipPath = tempnam(sys_get_temp_dir(), 'madaar-update-');
    if ($zipPath === false) throw new RuntimeException('فایل موقت دانلود ساخته نشد.');
    try {
        $download = updater_http_retry('https://api.github.com/repos/' . UPDATER_REPO . '/zipball/' . $sha, $zipPath, UPDATER_MAX_ZIP_BYTES);
        $size = @filesize($zipPath) ?: 0;
        if ($download['status'] !== 200 || $download['error'] !== '' || $size < 100 || $size > UPDATER_MAX_ZIP_BYTES) {
            $details = (string)($download['error'] ?: '');
            throw new RuntimeException('دانلود بستهٔ کامل GitHub ناموفق بود (HTTP ' . $download['status'] . ', ' . $size . ' بایت)' . ($details !== '' ? ': ' . $details : '.'));
        }
        [$archiveFiles, $archiveVersion] = updater_read_zip($zipPath);
        if (!hash_equals($version, $archiveVersion)) throw new RuntimeException('نسخهٔ ZIP با فایل VERSION همان commit یکسان نیست؛ هیچ فایلی اعمال نشد.');
        $files = [];
        foreach ($archiveFiles as $rel => $content) {
            if (updater_is_protected($rel)) { $protected[] = $rel; continue; }
            $target = __DIR__ . '/' . $rel;
            if (is_file($target) && hash_file('sha256', $target) === hash('sha256', $content)) continue;
            $files[$rel] = $content;
            $updates[] = ['path'=>$rel,'sha'=>sha1('blob ' . strlen($content) . "\0" . $content),'status'=>is_file($target) ? 'modified' : 'added'];
        }
        return ['version'=>$version,'sha'=>$sha,'base_sha'=>$baseValid ? $baseSha : '', 'mode'=>'full','updates'=>$updates,'deletions'=>[],'protected'=>array_values(array_unique($protected)),'files'=>$files,'download_bytes'=>$size];
    } finally {
        @unlink($zipPath);
    }
}

/** @return array{0:array<string,string>,1:int} */
function updater_fetch_blobs(array $updates): array
{
    $files = [];
    $totalBytes = 0;
    $receivedBytes = 0;
    $responseLimit = UPDATER_MAX_FILE_BYTES * 2 + 2 * 1024 * 1024;
    if (!function_exists('curl_multi_init')) {
        // Compatibility fallback for hosting environments compiled without cURL multi support.
        foreach ($updates as $spec) {
            $response = updater_http_retry('https://api.github.com/repos/' . UPDATER_REPO . '/git/blobs/' . $spec['sha'], null, $responseLimit);
            if ($response['status'] !== 200 || $response['error'] !== '') {
                $details = (string)($response['error'] ?: ((json_decode($response['body'], true)['message'] ?? '') ?: ''));
                throw new RuntimeException('دریافت فایل ' . $spec['path'] . ' ناموفق بود (HTTP ' . $response['status'] . ')' . ($details !== '' ? ': ' . $details : '.'));
            }
            $files[$spec['path']] = updater_decode_blob($response['body'], $spec, $totalBytes);
            $receivedBytes += strlen($response['body']);
        }
        return [$files, $receivedBytes];
    }
    foreach (array_chunk($updates, UPDATER_MAX_PARALLEL_BLOBS) as $batch) {
        $multi = curl_multi_init();
        if ($multi === false) throw new RuntimeException('راه‌اندازی دانلود هم‌زمان فایل‌ها ناموفق بود.');
        $handles = [];
        try {
            foreach ($batch as $spec) {
                $sha = (string)$spec['sha'];
                $url = 'https://api.github.com/repos/' . UPDATER_REPO . '/git/blobs/' . $sha;
                $ch = curl_init($url);
                if ($ch === false) throw new RuntimeException('آماده‌سازی دانلود فایل ناموفق بود: ' . $spec['path']);
                $buffer = (object)['body'=>'','too_large'=>false];
                $options = [
                    CURLOPT_FOLLOWLOCATION=>true, CURLOPT_MAXREDIRS=>4,
                    CURLOPT_CONNECTTIMEOUT=>20, CURLOPT_TIMEOUT=>180,
                    CURLOPT_HTTPHEADER=>['User-Agent: Madar-Updater','Accept: application/vnd.github+json'],
                    CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS, CURLOPT_REDIR_PROTOCOLS=>CURLPROTO_HTTPS,
                    CURLOPT_SSL_VERIFYPEER=>true, CURLOPT_SSL_VERIFYHOST=>2,
                    CURLOPT_WRITEFUNCTION=>static function ($curl, string $chunk) use ($buffer, $responseLimit): int {
                        if (strlen($buffer->body) + strlen($chunk) > $responseLimit) { $buffer->too_large = true; return 0; }
                        $buffer->body .= $chunk;
                        return strlen($chunk);
                    },
                ];
                curl_setopt_array($ch, $options);
                $multiResult = curl_multi_add_handle($multi, $ch);
                if ($multiResult !== CURLM_OK) { curl_close($ch); throw new RuntimeException('افزودن فایل به صف دانلود ناموفق بود.'); }
                $handles[] = ['handle'=>$ch,'buffer'=>$buffer,'spec'=>$spec];
            }
            do {
                $multiStatus = curl_multi_exec($multi, $running);
                if ($multiStatus !== CURLM_OK) throw new RuntimeException('ارتباط هم‌زمان با GitHub قطع شد: ' . curl_multi_strerror($multiStatus));
                if ($running > 0) {
                    $selected = curl_multi_select($multi, 1.0);
                    if ($selected === -1) usleep(10000);
                }
            } while ($running > 0);

            foreach ($handles as $entry) {
                $ch = $entry['handle'];
                $spec = $entry['spec'];
                $buffer = $entry['buffer'];
                $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
                $curlError = curl_error($ch);
                $curlCode = curl_errno($ch);
                if ($buffer->too_large) $curlError = 'پاسخ یکی از فایل‌ها از سقف اندازهٔ مجاز عبور کرد.';
                if ($status !== 200 || $curlCode !== 0 || $curlError !== '') {
                    $details = (string)($curlError ?: ((json_decode($buffer->body, true)['message'] ?? '') ?: ''));
                    throw new RuntimeException('دریافت فایل ' . $spec['path'] . ' ناموفق بود (HTTP ' . $status . ')' . ($details !== '' ? ': ' . $details : '.'));
                }
                $files[(string)$spec['path']] = updater_decode_blob($buffer->body, $spec, $totalBytes);
                $receivedBytes += strlen($buffer->body);
            }
        } finally {
            foreach ($handles as $entry) {
                @curl_multi_remove_handle($multi, $entry['handle']);
                @curl_close($entry['handle']);
            }
            curl_multi_close($multi);
        }
    }
    return [$files, $receivedBytes];
}

function updater_decode_blob(string $body, array $spec, int &$totalBytes): string
{
    $blob = json_decode($body, true);
    if (!is_array($blob) || ($blob['encoding'] ?? '') !== 'base64') throw new RuntimeException('پاسخ محتوای فایل معتبر نیست: ' . $spec['path']);
    $encoded = preg_replace('/\\s+/', '', (string)($blob['content'] ?? ''));
    $content = base64_decode((string)$encoded, true);
    if (!is_string($content)) throw new RuntimeException('رمزگشایی فایل GitHub ناموفق بود: ' . $spec['path']);
    if (strlen($content) > UPDATER_MAX_FILE_BYTES || (isset($blob['size']) && (int)$blob['size'] !== strlen($content))) {
        throw new RuntimeException('اندازهٔ فایل با اطلاعات GitHub همخوان نیست: ' . $spec['path']);
    }
    $totalBytes += strlen($content);
    if ($totalBytes > UPDATER_MAX_TOTAL_BYTES) throw new RuntimeException('حجم فایل‌های تغییرکرده از سقف امن updater بیشتر است.');
    $actualSha = sha1('blob ' . strlen($content) . "\0" . $content);
    if (!hash_equals((string)$spec['sha'], $actualSha)) throw new RuntimeException('تأیید صحت SHA فایل ناموفق بود؛ فایل اعمال نشد: ' . $spec['path']);
    return $content;
}

function updater_apply_release(array $release, array &$state): array
{
    $files = $release['files'];
    $writePaths = array_keys($files);
    $deletions = [];
    foreach ($release['deletions'] as $rel) if (is_file(__DIR__ . '/' . $rel)) $deletions[] = $rel;
    $newCount = 0;
    $changedCount = 0;
    foreach ($writePaths as $rel) {
        if (is_file(__DIR__ . '/' . $rel)) $changedCount++;
        else $newCount++;
    }
    if (in_array('local-update.php', $writePaths, true)) {
        $writePaths = array_values(array_diff($writePaths, ['local-update.php']));
        $writePaths[] = 'local-update.php'; // خود updater همیشه آخرین فایل نوشته می‌شود.
    }
    $operations = array_values(array_unique(array_merge($writePaths, $deletions)));
    if ($operations) updater_preflight_paths($operations);

    $stamp = '';
    $backupMap = [];
    if ($operations) {
        $stamp = gmdate('Y-m-d_His') . '_' . bin2hex(random_bytes(3));
        $backupDir = UPDATER_BACKUPS . '/' . $stamp;
        if (!@mkdir($backupDir, 0750, true) && !is_dir($backupDir)) throw new RuntimeException('پوشهٔ پشتیبان ساخته نشد؛ دسترسی نوشتن پوشهٔ اصلی را بررسی کنید.');
        foreach ($operations as $rel) {
            $src = __DIR__ . '/' . $rel;
            if (!is_file($src)) continue;
            $dst = $backupDir . '/' . $rel;
            if (!@mkdir(dirname($dst), 0750, true) && !is_dir(dirname($dst))) throw new RuntimeException('ساخت مسیر پشتیبان ناموفق بود: ' . $rel);
            if (!@copy($src, $dst)) throw new RuntimeException('پشتیبان‌گیری ناموفق بود؛ هیچ فایلی تغییر نکرد: ' . $rel);
            $backupMap[$rel] = $dst;
        }
        $backupManifest = [
            'created_at'=>gmdate(DATE_ATOM),'repository'=>UPDATER_REPO,'branch'=>updater_branch(),
            'from_commit'=>(string)($state['last_commit'] ?? ''),'to_commit'=>$release['sha'],'version'=>$release['version'],
            'written_files'=>$writePaths,'deleted_files'=>$deletions,'backed_up_files'=>array_keys($backupMap),
        ];
        $json = json_encode($backupManifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (!is_string($json) || file_put_contents($backupDir . '/_manifest.json', $json, LOCK_EX) === false) throw new RuntimeException('فهرست پشتیبان ذخیره نشد؛ به‌روزرسانی لغو شد.');

        $attempted = [];
        try {
            foreach ($writePaths as $rel) {
                $attempted[] = $rel;
                updater_write_file($rel, $files[$rel]);
            }
            foreach ($deletions as $rel) {
                $attempted[] = $rel;
                if (is_file(__DIR__ . '/' . $rel) && !@unlink(__DIR__ . '/' . $rel)) throw new RuntimeException('حذف فایل حذف‌شده در GitHub ناموفق بود: ' . $rel);
            }
        } catch (Throwable $writeError) {
            foreach (array_reverse(array_unique($attempted)) as $rel) {
                $target = __DIR__ . '/' . $rel;
                if (isset($backupMap[$rel])) {
                    $old = @file_get_contents($backupMap[$rel]);
                    if (is_string($old)) { try { updater_write_file($rel, $old); } catch (Throwable $ignored) {} }
                } elseif (is_file($target)) {
                    @unlink($target);
                }
            }
            throw new RuntimeException('اعمال تغییرات کامل نشد؛ فایل‌های نوشته‌شده تا حد امکان rollback شدند. علت: ' . $writeError->getMessage(), 0, $writeError);
        }
    }

    $state['previous_commit'] = (string)($state['last_commit'] ?? '');
    $state['previous_version'] = (string)($state['last_version'] ?? '');
    $state['last_run'] = gmdate(DATE_ATOM);
    $state['last_commit'] = $release['sha'];
    $state['last_version'] = $release['version'];
    $stateJson = json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $stateTemp = @tempnam(__DIR__, '.madaar-state-');
    if ($stateTemp === false || !is_string($stateJson) || file_put_contents($stateTemp, $stateJson, LOCK_EX) === false) {
        if ($stateTemp !== false) @unlink($stateTemp);
        throw new RuntimeException('فایل‌ها اعمال شدند اما ثبت commit نصب‌شده ناموفق بود؛ اجرای بعدی امن است ولی ممکن است دوباره همگام‌سازی کامل لازم شود.');
    }
    @chmod($stateTemp, 0600);
    if (!@rename($stateTemp, UPDATER_STATE)) {
        @unlink($stateTemp);
        throw new RuntimeException('فایل‌ها اعمال شدند اما ثبت وضعیت updater ناموفق بود؛ اجرای بعدی امن است ولی ممکن است دوباره همگام‌سازی کامل لازم شود.');
    }
    return ['new'=>$newCount,'changed'=>$changedCount,'deleted'=>count($deletions),'bytes'=>(int)$release['download_bytes'],'backup'=>$stamp];
}

function updater_valid_path(string $rel): bool
{
    if ($rel === '' || str_starts_with($rel, '/') || str_contains($rel, "\0") || str_contains($rel, '\\') || str_contains($rel, ':')) return false;
    $parts = explode('/', $rel);
    foreach ($parts as $part) if ($part === '' || $part === '.' || $part === '..') return false;
    return true;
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
            if (!updater_valid_path($rel)) throw new RuntimeException('بسته شامل مسیر فایل ناامن است.');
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
    if (in_array(strtolower(pathinfo($rel, PATHINFO_EXTENSION)), ['db', 'sqlite', 'sqlite3'], true)) return true;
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
        if (!updater_valid_path($rel)) throw new RuntimeException('مسیر مقصد نامعتبر است: ' . $rel);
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
        if (file_exists($target) && !is_file($target)) throw new RuntimeException('مسیر مقصد فایل نیست یا قابل‌استفاده نیست: ' . $rel);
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
.card{background:linear-gradient(150deg,rgba(255,255,255,.035),transparent),var(--card);border:1px solid var(--line);border-radius:18px;padding:20px;margin:14px 0;box-shadow:0 18px 55px #0003}.versions{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}.version{border:1px solid var(--line);background:#0e151e;border-radius:13px;padding:13px 15px}.version span{display:block;color:var(--muted);font-size:.78rem}.version strong{font-size:1.1rem}.version code{direction:ltr;display:block;color:#cbd8e5;font-size:.72rem;overflow-wrap:anywhere}.sync.good{color:var(--green)}.sync.pending{color:var(--gold)}.sync.failed{color:var(--red)}
.actions{display:flex;flex-wrap:wrap;gap:10px;margin-top:16px}.btn{border:0;border-radius:11px;padding:11px 18px;font:inherit;font-weight:750;cursor:pointer;transition:.16s}.btn:hover{transform:translateY(-1px);filter:brightness(1.07)}.btn:focus-visible{outline:3px solid #fff8;outline-offset:2px}.primary{background:linear-gradient(135deg,#f1d16c,var(--gold));color:#241a05}.secondary{background:#263545;color:var(--text)}.note,.muted{color:var(--muted);font-size:.84rem}.log{margin:0;white-space:pre-wrap;overflow-wrap:anywhere;background:#0a1017;border:1px solid var(--line);border-radius:12px;padding:14px;font:13px/1.8 ui-monospace,SFMono-Regular,monospace;direction:ltr;text-align:left;color:#d6e2ee}.error{border-color:#793a42;color:#ffd9d9}.ok{color:var(--green)}ul{padding-right:21px;margin:8px 0}.danger-note{border-right:3px solid var(--gold);padding:8px 12px;background:#e0b74612;border-radius:7px}.small{font-size:.76rem;color:var(--muted)}a{color:var(--blue)}
@media(max-width:560px){body{padding:14px}.wrap{margin:8px auto}header{align-items:flex-start;flex-direction:column}.versions{grid-template-columns:repeat(2,minmax(0,1fr))}.card{padding:16px}.btn{width:100%}}
</style>
</head>
<body>
<main class="wrap">
  <header><div><h1>به‌روزرسان مَدار</h1><div class="sub">دریافت امن فایل‌ها از GitHub · فقط برای مدیر سامانه</div></div><span class="badge">نسخهٔ <?= $e($installedVersion) ?></span></header>

  <section class="card">
    <div class="versions">
      <div class="version"><span>نسخهٔ نصب‌شده</span><strong><?= $e($installedVersion) ?></strong></div>
      <div class="version"><span>نسخهٔ آمادهٔ دریافت</span><strong><?= $e($latestVersion) ?></strong></div>
      <div class="version"><span>وضعیت همگام‌سازی</span><strong class="sync <?= $e($syncStatusClass) ?>"><?= $e($syncStatus) ?></strong><code>نصب: <?= $e(substr((string)($state['last_commit'] ?? 'ثبت‌نشده'),0,12)) ?></code><code>هدف: <?= $e($latestCommit !== '' ? substr($latestCommit,0,12) : '—') ?></code></div>
      <div class="version"><span>کانال انتشار</span><strong>GitHub</strong><code><?= $e(UPDATER_REPO) ?></code><code><?= $e(updater_branch()) ?></code></div>
    </div>
    <p class="danger-note">پیش از اعمال، ابتدا «پیش‌نمایش تغییرات» را اجرا کنید. دانلود افزایشی فقط فایل‌های commitهای جدید را می‌گیرد؛ در نبود مبنای معتبر، updater با fallback امن بستهٔ کامل همان commit را می‌گیرد. پیکربندی، دیتابیس و uploads محافظت می‌شوند و فایل‌های جایگزین/حذف‌شونده پشتیبان دارند.</p>
    <div class="actions">
      <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="preview"><button class="btn secondary" type="submit">پیش‌نمایش تغییرات</button></form>
      <form method="post" onsubmit="return confirm('فایل‌های برنامه با نسخهٔ GitHub جایگزین شوند؟ قبل از ادامه مطمئن شوید پشتیبان دیتابیس دارید.');"><?= csrf_field() ?><input type="hidden" name="action" value="apply"><button class="btn primary" type="submit">دریافت و به‌روزرسانی</button></form>
    </div>
    <p class="small">نسخهٔ هدف و فهرست دقیق تغییرات از GitHub خوانده می‌شوند. فقط فایل‌های حذف‌شده در commitهای جدید حذف می‌شوند؛ فایل‌های اضافی نصب دست‌نخورده می‌مانند.</p>
    <p class="small">در همگام‌سازی افزایشی فقط فایل‌های ثبت‌شده در Compare API گیت‌هاب دریافت می‌شوند؛ تغییرات با SHA محتوای Git تأیید می‌شوند و خود updater هم در پایان، امن و اتمیک به‌روزرسانی می‌شود.</p>
  </section>

  <?php if ($checkError !== ''): ?><section class="card" role="status"><b style="color:var(--red)">بررسی GitHub ناموفق بود</b><pre class="log error" style="margin-top:10px"><?= $e($checkError) ?></pre></section><?php endif ?>
  <?php if ($error !== ''): ?><section class="card" role="alert"><b style="color:var(--red)">به‌روزرسانی انجام نشد</b><pre class="log error" style="margin-top:10px"><?= $e($error) ?></pre></section><?php endif ?>
  <?php if ($logs): ?><section class="card"><b><?= $action === 'preview' ? 'گزارش پیش‌نمایش' : 'گزارش به‌روزرسانی' ?></b><pre class="log" style="margin-top:10px"><?= $e(implode("\n", $logs)) ?></pre></section><?php endif ?>
  <?php if (!empty($state['last_run'])): ?><p class="small">آخرین به‌روزرسانی ثبت‌شده: <?= $e($state['last_run']) ?> · commit <code><?= $e(substr((string)($state['last_commit'] ?? ''), 0, 12)) ?></code></p><?php endif ?>
</main>
</body>
</html>
