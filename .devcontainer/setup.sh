#!/usr/bin/env bash
# مَدار — نصب خودکار محیط Codespaces (یک‌بار در اولین ساخت اجرا می‌شود)
set -euo pipefail

cd "$(dirname "$0")/.."
ROOT="$(pwd)"
echo "[madar] root = $ROOT"

# --- ۱) اکستنشن‌های PHP ---
if ! php -m | grep -qi '^pdo_mysql$'; then
  echo "[madar] installing pdo_mysql + mbstring ..."
  sudo apt-get update -qq
  sudo apt-get install -y -qq libmariadb-dev libonig-dev >/dev/null
  sudo docker-php-ext-install pdo_mysql mysqli mbstring >/dev/null 2>&1 || {
    # اگر ایمیج اجازهٔ docker-php-ext-install نداد، از deb استفاده کن
    sudo apt-get install -y -qq php8.2-mysql php8.2-mbstring >/dev/null
  }
  echo "[madar] extensions installed"
else
  echo "[madar] pdo_mysql already present"
fi

# --- ۲) فایل تنظیمات محلی (کامیت نمی‌شود) ---
# Codespaces با کاربر vscode اجرا می‌شود؛ Apache/سرور داخلی هم با همین کاربر
# بالا می‌آید، پس اعتبارنامهٔ ساده کافی است.
if [ ! -f config/local.php ]; then
  cat > config/local.php <<'PHP'
<?php
// Codespaces — خودکار ساخته شده. این فایل در گیت نیست.
putenv('DB_HOST=127.0.0.1');
putenv('DB_PORT=3306');
putenv('DB_NAME=madar_konkur');
putenv('DB_USER=madar');
putenv('DB_PASS=madar');
putenv('APP_ENV=development');
PHP
  echo "[madar] config/local.php created"
fi

# --- ۳) صبر تا MySQL بالا بیاید ---
echo "[madar] waiting for MySQL ..."
for i in $(seq 1 60); do
  if php -r 'try{new PDO("mysql:host=127.0.0.1;port=3306","madar","madar");exit(0);}catch(Throwable $e){exit(1);}' 2>/dev/null; then
    echo "[madar] MySQL ready (${i}s)"; break
  fi
  sleep 2
  [ "$i" = "60" ] && echo "[madar] WARNING: MySQL not reachable yet"
done

# --- ۴) نصب دیتابیس فقط اگر خالی است ---
php -r '
require "config/config.php";
try {
  $pdo = new PDO(sprintf("mysql:host=%s;port=%d;dbname=%s;charset=%s", DB_HOST, DB_PORT, DB_NAME, DB_CHARSET), DB_USER, DB_PASS);
  $t = $pdo->query("SHOW TABLES LIKE \x27users\x27")->fetch();
  exit($t ? 1 : 0);
} catch (Throwable $e) { exit(0); }
' && php install.php || echo "[madar] database already initialized — skipping installer"

# --- ۵) پوشه‌های آپلود قابل نوشتن ---
mkdir -p uploads/exams uploads/messages
chmod -R 775 uploads

echo "[madar] setup done — running at port 8000"
