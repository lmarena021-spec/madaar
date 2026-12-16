#!/bin/sh
# مَدار — نقطهٔ ورود کانتینر (Render)
# ۱) آپاچی را روی پورت $PORT تنظیم می‌کند (Render پیش‌فرض 10000)
# ۲) پوشهٔ uploads را آماده و .htaccess آن را بازسازی می‌کند (دیسک خالی)
# ۳) اگر دیتابیس خالی است، نصب خودکار را اجرا می‌کند
# ۴) آپاچی را در foreground اجرا می‌کند
set -e

PORT="${PORT:-10000}"
export PORT

echo "[madar] Starting on port ${PORT} (APP_ENV=${APP_ENV:-development})"

# --- ۱) پورت آپاچی ---
if [ -f /etc/apache2/ports.conf ]; then
  sed -i "s/^Listen 80/Listen ${PORT}/" /etc/apache2/ports.conf || true
fi
if [ -f /etc/apache2/sites-available/000-default.conf ]; then
  sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf || true
fi

# --- ۲) آماده‌سازی uploads (روی Render دیسک دائمی روی همین مسیر سوار می‌شود) ---
UPLOAD_DIR="${UPLOAD_DIR:-/var/www/html/uploads}"
mkdir -p "${UPLOAD_DIR}/exams" "${UPLOAD_DIR}/messages"

# اگر دیسک خالی است، .htaccess امنیتی آپلودها را بازسازی کن
if [ ! -f "${UPLOAD_DIR}/.htaccess" ]; then
  cat > "${UPLOAD_DIR}/.htaccess" <<'HTACCESS'
# آپلودها: فقط فایل‌های استاتیک، هیچ اجرای کدی مجاز نیست
<IfModule mod_php.c>
    php_flag engine off
</IfModule>
<IfModule mod_php7.c>
    php_flag engine off
</IfModule>
<IfModule mod_php8.c>
    php_flag engine off
</IfModule>

RemoveHandler .php .phtml .php3 .php4 .php5 .php7 .phar .pl .py .cgi .shtml
RemoveType .php .phtml .php3 .php4 .php5 .php7 .phar
AddType text/plain .php .phtml .phar

<FilesMatch "\.(php|phtml|phar|php3|php4|php5|php7|pl|py|cgi|shtml|htaccess|sh)$">
    <IfModule mod_authz_core.c>
        Require all denied
    </IfModule>
    <IfModule !mod_authz_core.c>
        Order allow,deny
        Deny from all
    </IfModule>
</FilesMatch>

Options -Indexes -ExecCGI
HTACCESS
  echo "[madar] Seeded uploads/.htaccess"
fi

chown -R www-data:www-data "${UPLOAD_DIR}" 2>/dev/null || true
chmod 775 "${UPLOAD_DIR}" 2>/dev/null || true

# --- ۳) نصب خودکار فقط وقتی دیتابیس خالی است ---
# install.php روی هر اجرا گذرواژهٔ مشاور اصلی را به مقدار پیش‌فرض برمی‌گرداند،
# پس فقط در اولین بوت (بدون جدول users) اجرا می‌شود — نه در هر دیپلوی.
if [ "${AUTO_INSTALL:-1}" = "1" ] && [ -f /var/www/html/install.php ]; then
  echo "[madar] Checking database..."
  if php -r '
    require "/var/www/html/config/config.php";
    try {
      $port = defined("DB_PORT") ? (int)DB_PORT : 3306;
      $pdo = new PDO(sprintf("mysql:host=%s;port=%d;dbname=%s;charset=%s", DB_HOST, $port, DB_NAME, DB_CHARSET), DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 5]);
      $t = $pdo->query("SHOW TABLES LIKE '\''users'\''")->fetch();
      exit($t ? 1 : 0); // 0 = خالی → نصب کن | 1 = پر → رد کن
    } catch (Throwable $e) { exit(0); } // اگر وصل نشد، تلاش کن (در لاگ دیده می‌شود)
  '; then
    echo "[madar] Empty database detected — running installer..."
    php /var/www/html/install.php || echo "[madar] WARNING: installer failed (see log above). Visit /install.php in browser."
  else
    echo "[madar] Database already initialized — skipping installer."
  fi
fi

# --- ۴) اجرا ---
exec apache2-foreground
