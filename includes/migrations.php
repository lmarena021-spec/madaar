<?php
/**
 * نگهبان مهاجرت (Migration Guard)
 * ============================================================
 * مشکل اصلی که MySQL را می‌کشت:
 *
 *   هر بار که یک صفحه باز می‌شد، این‌ها اجرا می‌شدند:
 *     - ۲۰ بار  SHOW COLUMNS            (قفل متادیتا روی جدول)
 *     - چند ALTER TABLE                  (بازسازی جدول، فقط اگر ستون کم بود)
 *     - UPDATE tasks SET completion_status=...   ← هر بار، روی کل جدول
 *     - UPDATE plans SET published_at=...        ← هر بار، روی کل جدول
 *
 *   با ۲۰۰۰ تسک این UPDATEها در چند میلی‌ثانیه تمام می‌شوند، ولی هر کدام یک
 *   تراکنش نوشتنی و لاگ InnoDB تولید می‌کنند. دو تایمر ۲ ثانیه‌ای در پنل
 *   (panel.js و app.js) این را تبدیل می‌کند به ده‌ها تراکنش در دقیقه.
 *   در InnoDB با لاگ کوچک پیش‌فرض XAMPP (ib_logfile ۵ مگابایت) این باعث
 *   checkpoint storm می‌شود — و mysqld یا کند می‌شود یا می‌میرد.
 *   نتیجه: «MySQL keeps stopping after I load the web page».
 *
 * راه‌حل:
 *   نتیجهٔ مهاجرت در یک فایل نشانه (flag file) ذخیره می‌شود. اگر نسخهٔ اسکیما
 *   درست باشد، هیچ SHOW COLUMNS و هیچ UPDATE ای اجرا نمی‌شود.
 *   اگر install.php دوباره اجرا شود یا اسکیما ارتقا یابد، فقط یک بار.
 *
 * استفاده در هر تابع *_schema_ready() که از قبل static دارد:
 *
 *     function foo_schema_ready(): bool {
 *         static $ok = null;
 *         if ($ok !== null) return $ok;
 *         if (madar_migrations_done('foo')) return $ok = true;   // ← مسیر سریع
 *         ... کارهای مهاجرت ...
 *         madar_migrations_mark('foo');
 *         return $ok = true;
 *     }
 */
declare(strict_types=1);

/**
 * نسخهٔ اسکیما. هر وقت ساختار جداول عوض شد این را یکی زیاد کن تا
 * مهاجرت‌ها یک بار دیگر اجرا شوند.
 */
const MADAR_SCHEMA_VERSION = '2026-12-13.1';

/** مسیر فایل نشانه — کنار config، قابل نوشتن روی XAMPP */
function madar_migration_flag_path(): string
{
    $dir = __DIR__ . '/../storage';
    if (!is_dir($dir)) @mkdir($dir, 0775, true);
    if (!is_dir($dir) || !is_writable($dir)) {
        $dir = sys_get_temp_dir();
    }
    return rtrim($dir, '/\\') . DIRECTORY_SEPARATOR . 'madar_schema_' . md5(__DIR__ . MADAR_SCHEMA_VERSION) . '.flag';
}

/**
 * آیا مهاجرتِ این بخش قبلاً با همین نسخهٔ اسکیما انجام شده؟
 * اگر فایل نشانه سالم باشد، هیچ کوئری‌ای به دیتابیس زده نمی‌شود.
 */
function madar_migrations_done(string $key): bool
{
    static $cache = [];
    if (isset($cache[$key])) return $cache[$key];

    $file = madar_migration_flag_path();
    if (!is_file($file)) return $cache[$key] = false;

    $body = @file_get_contents($file);
    if ($body === false) return $cache[$key] = false;

    $done = json_decode($body, true);
    if (!is_array($done)) return $cache[$key] = false;

    return $cache[$key] = !empty($done[$key]) && ($done['__version'] ?? '') === MADAR_SCHEMA_VERSION;
}

/** ثبت اینکه مهاجرتِ این بخش انجام شد. */
function madar_migrations_mark(string $key): void
{
    static $loaded = false, $done = [];

    if (!$loaded) {
        $file = madar_migration_flag_path();
        if (is_file($file)) {
            $raw = @file_get_contents($file);
            $parsed = $raw !== false ? json_decode($raw, true) : null;
            if (is_array($parsed)) $done = $parsed;
        }
        $loaded = true;
    }

    $done[$key] = true;
    $done['__version'] = MADAR_SCHEMA_VERSION;
    $done['__at'] = date('c');

    // نوشتن اتمی: فایل موقت بعد rename، تا اگر وسط کار قطع شد فایل نیمه‌کاره نماند
    $file = madar_migration_flag_path();
    $tmp  = $file . '.' . getmypid() . '.tmp';
    if (@file_put_contents($tmp, json_encode($done, JSON_UNESCAPED_UNICODE)) !== false) {
        @rename($tmp, $file);
    } else {
        @unlink($tmp);
    }
}

/** پاک‌کردن نشانه‌ها — install.php صدا می‌زند تا مهاجرت‌ها یک بار دیگر اجرا شوند. */
function madar_migrations_reset(): void
{
    @unlink(madar_migration_flag_path());
}
