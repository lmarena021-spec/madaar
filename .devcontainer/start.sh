#!/usr/bin/env bash
# مَدار — اجرای سرور در Codespaces (هر بار Codespace باز می‌شود)
set -uo pipefail
cd "$(dirname "$0")/.."

# اگر MySQL خوابیده باشد، بیدارش کن
sudo service mysql start >/dev/null 2>&1 || true

# اگر پورت ۸۰۰۰ قبلاً باز است، دوباره اجرا نکن
if (curl -sf -o /dev/null --max-time 2 http://127.0.0.1:8000/health.php); then
  echo "[madar] already running on :8000"
  exit 0
fi

# سرور داخلی PHP — ساده‌ترین راه برای دیدن اپ.
# نکته: سرور داخلی PHP فایل .htaccess را نمی‌خواند، ولی این پروژه به
# mod_rewrite وابسته نیست؛ همهٔ مسیرها فایل واقعی PHP هستند.
echo "[madar] starting PHP built-in server on 0.0.0.0:8000"
nohup php -S 0.0.0.0:8000 -t . > /tmp/madar-server.log 2>&1 &
sleep 2
curl -sf -o /dev/null --max-time 3 http://127.0.0.1:8000/health.php \
  && echo "[madar] up → http://localhost:8000" \
  || { echo "[madar] failed, log:"; tail -20 /tmp/madar-server.log; }
