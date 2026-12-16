#!/usr/bin/env bash
# مَدار — ساخت بستهٔ قابل دانلود برای XAMPP
# ------------------------------------------------------------
# خروجی: madar-xampp.zip  (در ریشهٔ پروژه — در گیت نیست)
# اجرا:   bash scripts/build_xampp.sh
#
# بسته شامل: کل اپ PHP + assets + config آمادهٔ XAMPP + راهنما
# بسته بدون: فایل‌های توسعه، داکر، گیت، آپلودهای نمونهٔ سنگین
set -euo pipefail

cd "$(dirname "$0")/.."
ROOT="$(pwd)"
OUT="$ROOT/madar-xampp.zip"
STAGE="$(mktemp -d)"
trap 'rm -rf "$STAGE"' EXIT

APP="$STAGE/madar"
mkdir -p "$APP"

echo "[1/6] کپی فایل‌های اپ ..."
# rsync اگر بود، وگرنه cp --parents
if command -v rsync >/dev/null 2>&1; then
  rsync -a \
    --exclude='.git/' --exclude='.github/' --exclude='.devcontainer/' \
    --exclude='_backup/' --exclude='harness/' --exclude='local/' \
    --exclude='node_modules/' \
    --exclude='docker/' --exclude='Dockerfile' --exclude='.dockerignore' \
    --exclude='render.yaml' --exclude='local-update.php' --exclude='local-update.json' \
    --exclude='madar-xampp.zip' \
    --exclude='*.bak' --exclude='*.bak2' --exclude='*.fix' \
    --exclude='test_online.php' --exclude='test_simple_room.php' --exclude='onlineclass_raw.html' \
    --exclude='fix_date.py' \
    --exclude='_icons*.png' --exclude='_card.png' --exclude='_modal.png' --exclude='_iconsheet.html' \
    --exclude='config/local.php' \
    --exclude='.DS_Store' --exclude='Thumbs.db' \
    --exclude='*.md' \
    --exclude='sql/' \
    ./ "$APP/"
else
  # نسخهٔ بدون rsync (macOS قدیمی / محیط‌های کم‌ابزار)
  cp -R ./* "$APP"/ 2>/dev/null || true
  rm -rf "$APP/.git" "$APP/.github" "$APP/.devcontainer" "$APP/_backup" \
         "$APP/harness" "$APP/local" "$APP/node_modules" \
         "$APP/docker" "$APP/Dockerfile" "$APP/.dockerignore" "$APP/render.yaml" \
         "$APP/local-update.php" "$APP/local-update.json" "$APP/madar-xampp.zip"
fi

# بستهٔ ساختهٔ‌شدهٔ قبلی نباید داخل بستهٔ جدید برود
rm -f "$APP/madar-xampp.zip"

# --- پاک‌سازی مشترک (مستقل از rsync) ---
# فایل‌های توسعه/دیباگ که جزو اپ نیستند
rm -f "$APP"/*.bak "$APP"/*.bak2 "$APP"/*.fix "$APP"/*.py \
      "$APP"/test_online.php "$APP"/test_simple_room.php "$APP"/onlineclass_raw.html \
      "$APP"/_icons*.png "$APP"/_card.png "$APP"/_modal.png "$APP"/_iconsheet.html
find "$APP" \( -name '*.bak' -o -name '*.bak2' -o -name '*.fix' -o -name '*.orig' \) -delete 2>/dev/null || true
find "$APP" -name '*_raw*.html' -delete 2>/dev/null || true
# مستندات توسعه لازم نیست (راهنمای نصب جدا اضافه می‌شود)
find "$APP" -name '*.md' -delete 2>/dev/null || true
# آپلودهای نمونهٔ سنگین — اپ خودش پوشه‌ها را می‌سازد
find "$APP/uploads" -type f ! -name '.htaccess' ! -name '.gitkeep' -delete 2>/dev/null || true

echo "[2/6] افزودن فایل‌های لازم که عمداً حذف شدند ..."
mkdir -p "$APP/sql"
# install.php به این‌ها نیاز دارد
for f in sql/schema.sql; do
  [ -f "$ROOT/$f" ] && cp "$ROOT/$f" "$APP/$f"
done
# بقیهٔ فایل‌های sql هم لازم‌اند (upgrade/seed توسط install.php اجرا می‌شوند)
if command -v rsync >/dev/null 2>&1; then
  rsync -a "$ROOT/sql/" "$APP/sql/"
fi

echo "[3/6] افزودن preflight (بررسی محیط) ..."
mkdir -p "$APP/scripts"
cp "$ROOT/scripts/preflight.php" "$APP/scripts/preflight.php"
# نسخهٔ ریشه هم می‌گذاریم تا http://localhost/preflight.php ساده کار کند
cat > "$APP/preflight.php" <<'PHP'
<?php
/** پوستهٔ ساده: بررسی محیط */
require __DIR__ . '/scripts/preflight.php';
PHP

echo "[4/6] آماده‌سازی config برای XAMPP ..."
cp "$ROOT/config/local.xampp.php" "$APP/config/local.php"
# نمونهٔ تنظیمات هاست را لازم نداریم
rm -f "$APP/config/local.example.php" "$APP/config/local.xampp.php"

echo "[5/6] راهنما + پاک‌سازی ..."
cp "$ROOT/BUILD_XAMPP.md" "$APP/راهنمای-نصب.txt" 2>/dev/null || cp "$ROOT/BUILD_XAMPP.md" "$APP/README-INSTALL.txt"
rm -f "$APP/BUILD_XAMPP.md"
# پوشه‌های آپلود خالی ولی موجود
mkdir -p "$APP/uploads/exams" "$APP/uploads/messages"
# پوشهٔ storage برای فایل نشانهٔ مهاجرت — باید قابل نوشتن باشد
mkdir -p "$APP/storage"
[ -f "$APP/storage/.htaccess" ] || echo "Require all denied" > "$APP/storage/.htaccess"
[ -f "$APP/storage/.gitkeep" ] || touch "$APP/storage/.gitkeep"
[ -f "$APP/uploads/.htaccess" ] || echo "Require all denied" > "$APP/uploads/.htaccess"
# فایل‌های null/خالی ناخواسته
find "$APP" -type f -size 0 -name '*.php' -delete 2>/dev/null || true

echo "[6/6] ساخت ZIP ..."
rm -f "$OUT"
( cd "$STAGE" && zip -rq "$OUT" madar -x '*.DS_Store' '*Thumbs.db' )

# --- گزارش ---
FILES=$(find "$APP" -type f | wc -l)
SIZE=$(du -h "$OUT" | cut -f1)
echo
echo "✅ آماده شد:  madar-xampp.zip   ($SIZE · $FILES فایل)"
echo
echo "محتوای ریشهٔ بسته:"
ls "$APP" | head -20 | sed 's/^/   /'
echo
echo "مرحلهٔ بعد: فایل زیپ را دانلود کن و محتوای پوشهٔ madar/ را در"
echo "            C:\\xampp\\htdocs\\ بریز، بعد باز کن: http://localhost/preflight.php"
