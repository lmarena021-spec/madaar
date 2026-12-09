<?php
/**
 * بررسی زندهٔ آزاد بودن نام کاربری برای فرم ثبت‌نام.
 * پاسخ: {ok:true, available:bool}
 */
require_once __DIR__ . '/../includes/auth.php';
boot_session();

$u = trim((string)($_GET['u'] ?? ''));
if ($u === '' || !preg_match('/^[a-zA-Z0-9_.]{3,30}$/', $u)) {
    json_out(['ok' => true, 'available' => false, 'reason' => 'format']);
}

$st = db()->prepare('SELECT 1 FROM users WHERE username = ? LIMIT 1');
$st->execute([$u]);
$taken = (bool)$st->fetchColumn();

json_out(['ok' => true, 'available' => !$taken]);
