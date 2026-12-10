#!/usr/bin/env bash
# =============================================================================
#  مَدار — نصب خودکار در GitHub Codespaces
#  یک‌بار اجرا می‌شود (postCreateCommand) و همه‌چیز را آماده می‌کند:
#    ۱) افزونه‌های PHP
#    ۲) راه‌اندازی MySQL و ساخت دیتابیس
#    ۳) ساخت config/config.php با اطلاعات همان دیتابیس
#    ۴) اجرای install.php برای ساخت جداول و کاربر پیش‌فرض
# =============================================================================
set -uo pipefail
cd "$(dirname "$0")/.."

DB_NAME="madar_konkur"
DB_USER="madar"
DB_PASS="madar"

fail() { echo ""; echo "✗ $*"; exit 1; }

# ---------------------------------------------------------------------------
echo "▸ بررسی PHP…"
php -v | head -1 || fail "PHP نصب نیست"
PHPMAJ=$(php -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;')
echo "  نسخهٔ PHP: $PHPMAJ"

# ---------------------------------------------------------------------------
echo "▸ نصب افزونه‌های PHP…"
# devcontainer رسمی php معمولاً pdo_mysql و mbstring را از قبل دارد.
need_mysql=$(php -r 'echo extension_loaded("pdo_mysql")?"0":"1";')

if [ "$need_mysql" = "1" ]; then
  # نام پکیج‌ها به نسخه و توزیع بستگی دارد؛ چند حالت را امتحان کن.
  sudo apt-get update -qq
  for pkg in "php${PHPMAJ}-mysql" "php-mysql" "php-mysqlnd"; do
    if sudo DEBIAN_FRONTEND=noninteractive apt-get install -y -qq "$pkg" >/dev/null 2>&1; then
      echo "  ✓ $pkg"
      break
    fi
  done
  # داکر ایمیج ممکن است php از source یا با apache داشته باشد
  if ! php -r 'exit(extension_loaded("pdo_mysql")?0:1);'; then
    echo "  ⚠ pdo_mysql با apt نصب نشد — با docker-php-ext-install تلاش می‌کنم"
    sudo docker-php-ext-install pdo_mysql >/dev/null 2>&1 || true
  fi
fi

for ext in mbstring curl gd xml zip intl; do
  php -r "exit(extension_loaded('$ext')?0:1);" || \
    echo "  ⚠ افزونهٔ $ext نیست (برای این پروژه اختیاری است)"
done

php -r 'exit(extension_loaded("pdo_mysql")?0:1);' \
  || fail "بدون pdo_mysql نمی‌شود به MySQL وصل شد. در ترمینال بزن: sudo apt install php-mysql"

# ---------------------------------------------------------------------------
echo "▸ راه‌اندازی MySQL…"
if ! mysqladmin ping >/dev/null 2>&1; then
  sudo service mysql start >/dev/null 2>&1 || sudo mysqld_safe >/dev/null 2>&1 &
fi

for i in $(seq 1 60); do
  mysqladmin ping >/dev/null 2>&1 && break
  sleep 1
done
mysqladmin ping >/dev/null 2>&1 || fail "MySQL بالا نیامد. لاگ: /var/log/mysql/error.log"

# ---------------------------------------------------------------------------
echo "▸ ساخت کاربر و دیتابیس…"
sudo mysql <<SQL || fail "ساخت دیتابیس شکست خورد"
CREATE DATABASE IF NOT EXISTS \`${DB_NAME}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '${DB_USER}'@'localhost' IDENTIFIED WITH mysql_native_password BY '${DB_PASS}';
ALTER USER '${DB_USER}'@'localhost' IDENTIFIED WITH mysql_native_password BY '${DB_PASS}';
GRANT ALL PRIVILEGES ON \`${DB_NAME}\`.* TO '${DB_USER}'@'localhost';
FLUSH PRIVILEGES;
SQL

# ---------------------------------------------------------------------------
# اگر config/config.php قبلاً ساخته شده (کدسپیس بازساخته شد)، دست نزن.
if [ -f config/config.php ] && grep -q "madar_konkur" config/config.php; then
  echo "▸ config/config.php از قبل هست — رد شد"
else
  echo "▸ نوشتن config/config.php…"
  cat > config/config.php <<PHP
<?php
/**
 * مَدار — تنظیمات محیط Codespaces
 * این فایل خودکار توسط .devcontainer/setup.sh ساخته می‌شود.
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
    \$https  = (!empty(\$_SERVER['HTTPS']) && \$_SERVER['HTTPS'] !== 'off')
        || ((\$_SERVER['SERVER_PORT'] ?? '') === '443')
        || (strtolower(\$_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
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

  echo "▸ بررسی نحوی config…"
  php -l config/config.php || fail "config/config.php خطای نحوی دارد"

  # اجرای نصب بدون وب‌سرور: install.php مسیر CLI را پشتیبانی می‌کند
  echo "▸ اجرای نصب (جداول + حساب مدیر)…"
  php install.php > /tmp/install.log 2>&1
  if grep -qiE "fatal error|uncaught" /tmp/install.log; then
    tail -30 /tmp/install.log
    fail "نصب شکست خورد (لاگ بالا)"
  fi

  # چند جدول کلیدی را چک کن — فقط «خطا نداد» کافی نیست
  CNT=$(mysql -N -B -u"${DB_USER}" -p"${DB_PASS}" "${DB_NAME}" \
        -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='${DB_NAME}';" 2>/dev/null)
  echo "  جداول ساخته‌شده: ${CNT:-0}"
  [ "${CNT:-0}" -ge 15 ] || { tail -40 /tmp/install.log; fail "جدول‌ها ساخته نشدند"; }

  ADM=$(mysql -N -B -u"${DB_USER}" -p"${DB_PASS}" "${DB_NAME}" \
        -e "SELECT COUNT(*) FROM users WHERE role IN ('admin','advisor');" 2>/dev/null)
  [ "${ADM:-0}" -ge 1 ] || fail "حساب مدیر ساخته نشد"
  echo "  حساب مدیر: ${ADM}"
fi

# ---------------------------------------------------------------------------
mkdir -p uploads
chmod -R 775 uploads 2>/dev/null || true

echo ""
echo "✔ نصب کامل شد."
echo ""
echo "   ورود:  sajjad_sayyadi"
echo "   رمز:   82437683Ss@"
echo ""
echo "   پورت ۸۰۸۰ را از تب Ports باز کن."
