<?php
/** اتصال PDO تک‌نمونه (singleton) */
declare(strict_types=1);
require_once __DIR__ . '/../config/config.php';

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;

    $port = defined('DB_PORT') ? (int)DB_PORT : 3306;
    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', DB_HOST, $port, DB_NAME, DB_CHARSET);

    // اگر MySQL روی پورت پیش‌فرض بالا نیامده باشد (تعارض پورت — رایج‌ترین
    // علت «MySQL shutdown unexpectedly» در XAMPP)، پرت‌های رایج را امتحان می‌کنیم.
    $altPort = db_detect_mysql_port($port);
    if ($altPort !== null && $altPort !== $port) {
        $port = $altPort;
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', DB_HOST, $port, DB_NAME, DB_CHARSET);
        error_log("Madar: MySQL روی پورت {$port} پیدا شد (نه " . (defined('DB_PORT') ? DB_PORT : 3306) . ").");
    }

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci, time_zone = '+03:30'",
        ]);
    } catch (PDOException $e) {
        require_once __DIR__ . '/db_errors.php';
        $h = madar_db_error_help($e);

        // در حالت توسعه، صفحهٔ کامل توضیح؛ در production فقط پیام کوتاه.
        if (defined('APP_ENV') && APP_ENV === 'development') {
            madar_render_db_error_page($h);
        }
        http_response_code(503);
        die('خطا در اتصال به پایگاه داده. لطفاً کمی بعد دوباره تلاش کنید.');
    }
    return $pdo;
}

/**
 * پورت‌هایی که MySQL ممکن است روی آن‌ها بالا آمده باشد.
 * ۳۳۰۶ پیش‌فرض، ۳۳۰۷ رایج‌ترین جایگزین در XAMPP (وقتی ۳۳۰۶ اشغال است).
 */
function db_mysql_port_candidates(): array
{
    $list = [3306, 3307, 3308];
    if (defined('DB_PORT')) {
        $p = (int)DB_PORT;
        if (!in_array($p, $list, true)) array_unshift($list, $p);
    }
    return $list;
}

/** آیا روی این پورت کسی گوش می‌دهد؟ (بدون اتصال واقعی به دیتابیس) */
function db_port_open(int $port, float $timeout = 0.35): bool
{
    $sock = @fsockopen('127.0.0.1', $port, $errno, $errstr, $timeout);
    if ($sock) { fclose($sock); return true; }
    return false;
}

/** فهرست پورت‌های باز از میان نامزدها */
function db_listening_mysql_ports(): array
{
    $open = [];
    foreach (db_mysql_port_candidates() as $p) {
        if (db_port_open($p)) $open[] = $p;
    }
    return $open;
}

/**
 * اگر پورت تنظیم‌شده بسته بود ولی MySQL روی پورت دیگری باز بود، آن را برمی‌گرداند.
 * اگر پورت تنظیم‌شده باز باشد، null برمی‌گرداند (یعنی «همان را استفاده کن»).
 */
function db_detect_mysql_port(int $configured): ?int
{
    static $resolved = false, $cache = null;
    if ($resolved) return $cache;
    $resolved = true;

    if (db_port_open($configured)) return $cache = null;
    foreach (db_mysql_port_candidates() as $p) {
        if ($p !== $configured && db_port_open($p)) return $cache = $p;
    }
    return $cache = null;
}
