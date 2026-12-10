#!/usr/bin/env bash
# =============================================================================
#  مَدار — روشن کردن سرور در Codespaces
#  هر بار که کدسپیس روشن می‌شود اجرا می‌شود و پیش‌نمایش را باز می‌کند.
# =============================================================================
set -uo pipefail
cd "$(dirname "$0")/.."

# MySQL ممکن است بعد از خواب کدسپیس خاموش شده باشد
if ! mysqladmin ping >/dev/null 2>&1; then
  echo "▸ روشن کردن MySQL…"
  sudo service mysql start >/dev/null 2>&1 || true
  for i in $(seq 1 40); do mysqladmin ping >/dev/null 2>&1 && break; sleep 1; done
fi

# اگر پورت ۸۰۸۰ اشغال است، سرور قبلی هنوز زنده است
if (exec 3<>/dev/tcp/127.0.0.1/8080) 2>/dev/null; then
  echo "▸ سرور از قبل در حال اجراست: پورت ۸۰۸۰"
  exit 0
fi

echo "▸ اجرای سرور روی پورت ۸۰۸۰…"
# 0.0.0.0 لازم است تا پیش‌نمایش کدسپیس بتواند وصل شود
nohup php -S 0.0.0.0:8080 -t "$PWD" > /tmp/madar-server.log 2>&1 &
sleep 2
if (exec 3<>/dev/tcp/127.0.0.1/8080) 2>/dev/null; then
  echo "✔ سرور بالا آمد."
else
  echo "✗ سرور بالا نیامد — /tmp/madar-server.log را ببین:"
  tail -20 /tmp/madar-server.log
fi
