#!/usr/bin/env bash
# =============================================================================
#  مَدار — نصب خودکار در GitHub Codespaces
#  یک‌بار اجرا می‌شود (postCreateCommand) و همه‌چیز را آماده می‌کند:
#    ۱) افزونه‌های PHP
#    ۲) راه‌اندازی MySQL و ساخت دیتابیس
#    ۳) ساخت config/config.php با اطلاعات همان دیتابیس
#    ۴) اجرای install.php برای ساخت جداول و کاربر پیش‌فرض
# =============================================================================
set -euo pipefail
cd "$(dirname "$0")/.."

DB_NAME="madar_konkur"
DB_USER="madar"
DB_PASS="madar"

echo "▸ افزونه‌های PHP…"
sudo apt-get update -qq
sudo DEBIAN_FRONTEND=noninteractive apt-get install -y -qq \
  php8.2-mysql php8.2-mbstring php8.2-curl php8.2-gd php8.2-xml php8.2-zip php8.2-intl >/dev/null
sudo phpenmod -v 8.2 pdo_mysql mysqli mbstring curl gd xml zip intl

echo "▸ راه‌اندازی MySQL…"
sudo service mysql start >/dev/null 2>&1 || sudo mysqld_safe --skip-grant-tables=0 >/dev/null 2>&1 &

# منتظر بالا آمدن MySQL بمان (حداکثر ۶۰ ثانیه)
for i in $(seq 1 60); do
  if mysqladmin ping >/dev/null 2>&1; then break; fi
  sleep 1
done
mysqladmin ping >/dev/null 2>&1 || { echo "✗ MySQL بالا نیامد"; exit 1; }

echo "▸ ساخت کاربر و دیتابیس…"
sudo mysql <<SQL
CREATE DATABASE IF NOT EXISTS \`${DB_NAME}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '${DB_USER}'@'localhost' IDENTIFIED WITH mysql_native_password BY '${DB_PASS}';
GRANT ALL PRIVILEGES ON \`${DB_NAME}\`.* TO '${DB_USER}'@'localhost';
FLUSH PRIVILEGES;
SQL

echo "▸ نوشتن config/config.php…"
cat > config/config.php <<PHP
<?php
/**
 * مَدار — تنظیمات محیط Codespaces
 * این فایل به‌صورت خودکار توسط .devcontainer/setup.sh ساخته می‌شود.
 * اگر عوضش کنی، با ری‌استارت کدسپیس بازنویسی نمی‌شود (فقط یک‌بار ساخته می‌شود).
 */
declare(strict_types=1);

define('APP_ENV', 'development');
define('APP_DOMAIN', 'https://' . (\$_SERVER['HTTP_HOST'] ?? 'localhost'));
define('APP_NAME', 'مَدار');
define('APP_NAME_EN', 'madaar');
define('APP_TAGLINE', 'سامانه هوشمند برنامه‌ریزی کنکور');
define('APP_OWNER', 'دکتر سجاد صیادی');
define('APP_OWNER_EN', 'Dr. Sajjad Sayyadi');
define('APP_VERSION', '1.0.0');

// مسیر پایه — از همان دامنه‌ای که صفحه باز شده (سازگار با پیش‌نمایش کدسپیس)
define('BASE_URL', rtrim((function () {
    \$https  = (!empty(\$_SERVER['HTTPS']) && \$_SERVER['HTTPS'] !== 'off');
    \$host   = \$_SERVER['HTTP_HOST'] ?? 'localhost';
    \$script = str_replace('\\\\', '/', dirname(\$_SERVER['SCRIPT_NAME'] ?? ''));
    foreach (['/admin', '/student', '/auth', '/api'] as \$seg) {
        if (str_ends_with(\$script, \$seg)) { \$script = substr(\$script, 0, -strlen(\$seg)); }
    }
    return (\$https ? 'https' : 'http') . '://' . \$host . (\$script === '/' ? '' : \$script);
})(), '/'));

define('DB_HOST', 'localhost');
define('DB_NAME', '${DB_NAME}');
define('DB_USER', '${DB_USER}');
define('DB_PASS', '${DB_PASS}');
define('DB_CHARSET', 'utf8mb4');

define('SESSION_NAME', 'MADAR_SESS');
define('SESSION_LIFETIME', 60 * 60 * 8);
define('BCRYPT_COST', 12);
define('CSRF_TOKEN_NAME', '_csrf');

define('VAPID_PUBLIC_KEY', 'BLB-0UuL_wwDGfDzO5KGPtslum7oB_uR1NPXkoi49PKZgmZpCOXNdy15Al8SHRLCEempdYtNm48LJy93vDv-NlM');
define('VAPID_PRIVATE_KEY', 'SzBh4I-RnzKx4IUDlAjBFz0d6kAEZqVYh0YIEl1hc7E');
define('VAPID_SUBJECT', 'mailto:info@webmania.ir');

define('UPLOAD_DIR', __DIR__ . '/../uploads');
define('MAX_UPLOAD', 2 * 1024 * 1024);

define('SMS_ENABLED', false);
define('SMS_API_KEY', '');
define('SMS_API_URL', 'https://api.sms.ir/v1/send/bulk');
define('SMS_LINE_NUMBER', '');
define('SMS_TIMEOUT', 10);

date_default_timezone_set('Asia/Tehran');
error_reporting(E_ALL);
ini_set('display_errors', '1');
PHP

echo "▸ اجرای نصب (جداول + حساب مدیر)…"
php install.php > /tmp/install.log 2>&1 || { echo "--- install.log ---"; tail -40 /tmp/install.log; exit 1; }
grep -qiE "fatal|uncaught" /tmp/install.log && { echo "--- install.log ---"; tail -40 /tmp/install.log; exit 1; } || true

echo "▸ آماده‌سازی uploads…"
mkdir -p uploads
chmod -R 775 uploads || true

echo ""
echo "✔ نصب کامل شد."
echo "  نام کاربری: sajjad_sayyadi"
echo "  گذرواژه:   82437683Ss@"
