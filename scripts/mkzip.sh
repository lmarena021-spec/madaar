#!/usr/bin/env bash
# ساخت بستهٔ انتشار مَدار
# ------------------------------------------------------------
# فقط فایل‌های واقعی اپ داخل زیپ می‌روند: بدون harness/، بدون *.zip،
# بدون عکس‌های اسکرین‌شات و بدون فایل‌های موقت.
# ساختار: madar-<version>/ در ریشه، تا روی هاست مستقیم باز شود.
set -euo pipefail

cd "$(dirname "$0")/.."
ROOT="$(pwd)"

VERSION=$(php -r "require 'config/config.php'; echo APP_VERSION;" 2>/dev/null || \
  grep -oP "define\('APP_VERSION',\s*'\K[^']+" config/config.php)
NAME="madar-${VERSION}"
OUT="${ROOT}/${NAME}.zip"

echo "ساخت ${NAME}.zip …"
rm -f "$OUT"

# فایل‌های ریشهٔ اپ — فقط چیزهایی که واقعاً به سرور می‌روند
INCLUDE=(
  .gitignore .htaccess
  403.php 404.php
  CHANGELOG.md README.md RELEASE.md
  MEETING_DRAFT_DOCS.md MOBILE_FIXES_DOCS.md PROJECT_REVIEW.md
  SMS_INTEGRATION_DOCS.md SYSTEM_MAP.md
  about.php contact.php index.php install.php manifest.php offline.php
  privacy.php pwa_help.php robots.txt services.php sitemap.php sitemap.xml
  terms.php favicon.ico sw.js
  admin api assets auth config includes scripts sql student
)

STAGE="$(mktemp -d)"
trap 'rm -rf "$STAGE"' EXIT
mkdir -p "${STAGE}/${NAME}"
for item in "${INCLUDE[@]}"; do
  [ -e "${ROOT}/${item}" ] || { echo "  ⚠ نبود: ${item}"; continue; }
  cp -a "${ROOT}/${item}" "${STAGE}/${NAME}/"
done

# چیزهایی که هرگز نباید منتشر شوند
rm -rf "${STAGE}/${NAME}/config/local.php"
find "${STAGE}/${NAME}" -name '.env*' -delete 2>/dev/null || true
find "${STAGE}/${NAME}" -name '*.log' -delete 2>/dev/null || true
find "${STAGE}/${NAME}" -name '*.bak*' -delete 2>/dev/null || true
find "${STAGE}/${NAME}" -name '.DS_Store' -delete 2>/dev/null || true
find "${STAGE}/${NAME}/uploads" -mindepth 1 ! -name '.htaccess' ! -name '.gitkeep' -delete 2>/dev/null || true

( cd "$STAGE" && zip -rq "$OUT" "$NAME" )

COUNT=$(unzip -l "$OUT" | tail -1 | awk '{print $2}')
SIZE=$(stat -c%s "$OUT")
echo "✓ ${OUT}"
echo "  ${COUNT} فایل · ${SIZE} بایت"
