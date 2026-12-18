<?php
/**
 * مَدار · Madar Study OS — Central Configuration
 * ----------------------------------------------------
 * تنظیمات اصلی پروژه.
 *
 * روی هاست واقعی (Render / InfinityFree / cPanel) مقادیر از
 * متغیرهای محیطی (Environment Variables) خوانده می‌شوند و
 * مقدارهای پیش‌فرض پایین فقط برای اجرای محلی (XAMPP) هستند.
 *
 * متغیرهای پشتیبانی‌شده:
 *   APP_ENV, APP_DOMAIN, BASE_URL, APP_TIMEZONE
 *   DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS, DB_CHARSET
 *   DATABASE_URL | MYSQL_URL | DB_URL   (mysql://user:pass@host:port/db)
 *   SESSION_NAME, SESSION_LIFETIME, BCRYPT_COST
 *   VAPID_PUBLIC_KEY, VAPID_PRIVATE_KEY, VAPID_SUBJECT
 *   UPLOAD_DIR, MAX_UPLOAD
 *   SMS_ENABLED, SMS_API_KEY, SMS_API_URL, SMS_LINE_NUMBER, SMS_TIMEOUT
 */
declare(strict_types=1);

/** خواندن متغیر محیطی با fallback به مقدار پیش‌فرض (سازگار با Render و هاست سنتی) */
if (!function_exists('madar_env')) {
    function madar_env(string $key, mixed $default = null): mixed
    {
        $v = getenv($key);
        if ($v === false || $v === '') {
            $v = $_ENV[$key] ?? ($_SERVER[$key] ?? null);
        }
        if ($v === false || $v === null || $v === '') {
            return $default;
        }
        if (is_bool($default)) {
            return filter_var($v, FILTER_VALIDATE_BOOLEAN);
        }
        if (is_int($default)) {
            return (int)$v;
        }
        return $v;
    }
}

/**
 * تجزیه DATABASE_URL به اجزای دیتابیس (برای MySQLهای مدیریت‌شده مثل Aiven / TiDB).
 * فرمت: mysql://user:pass@host:port/dbname
 * @return array{host:?string,port:?int,name:?string,user:?string,pass:?string}
 */
if (!function_exists('madar_parse_database_url')) {
    function madar_parse_database_url(): array
    {
        $out = ['host' => null, 'port' => null, 'name' => null, 'user' => null, 'pass' => null];
        $url = madar_env('DATABASE_URL') ?? madar_env('MYSQL_URL') ?? madar_env('DB_URL');
        if (!is_string($url) || $url === '') {
            return $out;
        }
        $p = parse_url($url);
        if ($p === false) {
            return $out;
        }
        $out['host'] = $p['host'] ?? null;
        $out['port'] = isset($p['port']) ? (int)$p['port'] : null;
        $out['user'] = isset($p['user']) ? urldecode((string)$p['user']) : null;
        $out['pass'] = isset($p['pass']) ? urldecode((string)$p['pass']) : null;
        $out['name'] = isset($p['path']) ? ltrim(urldecode((string)$p['path']), '/') : null;
        if ($out['name'] === '') {
            $out['name'] = null;
        }
        return $out;
    }
}

// --- بازنویسی محلی (اختیاری، روی هاست) ---
// اگر فایل config/local.php وجود داشته باشد، قبل از خواندن تنظیمات بارگذاری می‌شود.
// برای هاست‌های اشتراکی (Byet/TinkerHost/...) که متغیر محیطی ندارند، مقادیر را
// با putenv در همان فایل بگذار. این فایل در .gitignore است و هرگز کامیت نمی‌شود،
// پس دیپلوی خودکار (GitHub Actions) آن را پاک نمی‌کند.
// مثال:
//   putenv('DB_HOST=sqlXXX.byet.org'); putenv('DB_NAME=...');
if (is_file(__DIR__ . '/local.php')) {
    require __DIR__ . '/local.php';
}

$dbUrl = madar_parse_database_url();

// --- محیط ---
// روی Render (متغیر RENDER خودکار ست می‌شود) پیش‌فرض production است.
$defaultEnv = getenv('RENDER') ? 'production' : 'development';
define('APP_ENV', (string)madar_env('APP_ENV', $defaultEnv));          // production | development
define('APP_DOMAIN', (string)madar_env('APP_DOMAIN', 'https://madaar-edu.ir'));
define('APP_NAME', 'مَدار');
define('APP_NAME_EN', 'madaar');
define('APP_TAGLINE', 'سامانه هوشمند برنامه‌ریزی کنکور');
define('APP_OWNER', 'دکتر سجاد صیادی');
define('APP_OWNER_EN', 'Dr. Sajjad Sayyadi');
define('APP_VERSION', (string)madar_env('APP_VERSION', '2.7.11'));

// --- مسیر پایه (اگر در زیرپوشه نصب شده تنظیم کنید، مثلا '/konkur') ---
// روی Render از هدرهای X-Forwarded-* پشت پروکسی استفاده می‌شود؛
// همچنین می‌توانید BASE_URL را صریح در متغیرهای محیطی ست کنید.
define('BASE_URL', rtrim((function () {
    $explicit = madar_env('BASE_URL');
    if (is_string($explicit) && $explicit !== '') {
        return $explicit;
    }
    $proto = 'http';
    $forwardedProto = strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        $proto = 'https';
    } elseif ($forwardedProto === 'https' || (($_SERVER['SERVER_PORT'] ?? '') === '443')) {
        $proto = 'https';
    }
    $host = $_SERVER['HTTP_X_FORWARDED_HOST'] ?? ($_SERVER['HTTP_HOST'] ?? null);
    if (!$host && getenv('RENDER_EXTERNAL_HOSTNAME')) {
        $host = getenv('RENDER_EXTERNAL_HOSTNAME');
        $proto = 'https';
    }
    $host = $host ?: 'localhost';
    $script = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
    // اگر اسکریپت داخل admin/ یا student/ ... است، یک سطح بالا برو تا ریشه
    foreach (['/admin', '/student', '/auth', '/api'] as $seg) {
        if (str_ends_with($script, $seg)) { $script = substr($script, 0, -strlen($seg)); }
    }
    return $proto . '://' . $host . ($script === '/' ? '' : $script);
})(), '/'));

// --- دیتابیس ---
// اولویت: متغیرهای تکی DB_*  ←  DATABASE_URL  ←  پیش‌فرض محلی
define('DB_HOST', (string)(madar_env('DB_HOST') ?? $dbUrl['host'] ?? 'localhost'));
define('DB_PORT', (int)(madar_env('DB_PORT') ?? $dbUrl['port'] ?? 3306));
define('DB_NAME', (string)(madar_env('DB_NAME') ?? $dbUrl['name'] ?? 'madar_konkur'));
define('DB_USER', (string)(madar_env('DB_USER') ?? $dbUrl['user'] ?? 'root'));
define('DB_PASS', (string)(madar_env('DB_PASS') ?? $dbUrl['pass'] ?? ''));
define('DB_CHARSET', (string)madar_env('DB_CHARSET', 'utf8mb4'));

// --- امنیت ---
define('SESSION_NAME', (string)madar_env('SESSION_NAME', 'MADAR_SESS'));
define('SESSION_LIFETIME', (int)madar_env('SESSION_LIFETIME', 60 * 60 * 8));  // 8h
define('BCRYPT_COST', (int)madar_env('BCRYPT_COST', 12));
define('CSRF_TOKEN_NAME', '_csrf');

// --- Web Push Notifications ---
// برای اعلان واقعی حتی وقتی وب‌اپ باز نیست، VAPID را فعال کنید.
// ساخت کلیدها: php scripts/generate_vapid_keys.php
// کلیدها را فقط از environment/config/local.php بگیرید؛ هیچ کلید خصوصی پیش‌فرضی
// نباید وارد Git شود. بدون کلید، Push به‌صورت امن غیرفعال می‌ماند.
define('VAPID_PUBLIC_KEY', (string)madar_env('VAPID_PUBLIC_KEY', ''));
define('VAPID_PRIVATE_KEY', (string)madar_env('VAPID_PRIVATE_KEY', ''));
define('VAPID_SUBJECT', (string)madar_env('VAPID_SUBJECT', 'mailto:info@webmania.ir'));

// --- آپلود ---
define('UPLOAD_DIR', (string)madar_env('UPLOAD_DIR', __DIR__ . '/../uploads'));
define('MAX_UPLOAD', (int)madar_env('MAX_UPLOAD', 2 * 1024 * 1024));

// --- پیامک (sms.ir) ---
// تنظیم اصلی پیامک از پنل مشاور > تنظیمات انجام می‌شود.
// این مقادیر فقط fallback سیستمی هستند.
define('SMS_ENABLED', (bool)madar_env('SMS_ENABLED', false));
define('SMS_API_KEY', (string)madar_env('SMS_API_KEY', ''));
define('SMS_API_URL', (string)madar_env('SMS_API_URL', 'https://api.sms.ir/v1/send/bulk'));
define('SMS_LINE_NUMBER', (string)madar_env('SMS_LINE_NUMBER', ''));
define('SMS_TIMEOUT', (int)madar_env('SMS_TIMEOUT', 10));

// --- منطقه‌زمانی ---
date_default_timezone_set((string)madar_env('APP_TIMEZONE', 'Asia/Tehran'));

// --- نمایش خطا بر اساس محیط ---
if (APP_ENV === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(0);
    ini_set('display_errors', '0');
}
