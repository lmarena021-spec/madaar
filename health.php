<?php
/**
 * مَدار — Health check (برای Render و مانیتورینگ)
 * ----------------------------------------------------
 * سبک و بدون نشست (session) است تا Render بتواند وضعیت سرویس را
 * بدون نیاز به دیتابیس سالم بررسی کند. همیشه 200 برمی‌گرداند و
 * وضعیت دیتابیس/آپلود را فقط به‌صورت اطلاعاتی گزارش می‌دهد.
 */
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

$checks = [
    'php'     => PHP_VERSION,
    'db'      => 'unknown',
    'uploads' => 'unknown',
];

try {
    require_once __DIR__ . '/config/config.php';
    $port = defined('DB_PORT') ? (int)DB_PORT : 3306;
    $pdo = new PDO(
        sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', DB_HOST, $port, DB_NAME, DB_CHARSET),
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 3]
    );
    $pdo->query('SELECT 1');
    $checks['db'] = 'ok';
} catch (Throwable $e) {
    // جزئیات خطا در production لو نمی‌رود.
    $checks['db'] = 'down';
}

try {
    $checks['uploads'] = is_writable(UPLOAD_DIR) ? 'ok' : 'not-writable';
} catch (Throwable $e) {
    $checks['uploads'] = 'unknown';
}

echo json_encode([
    'status' => 'ok',
    'app'    => 'madar',
    'time'   => date('c'),
    'checks' => $checks,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
