<?php
/**
 * مَدار · نمونهٔ تنظیمات محلی سرور
 * ------------------------------------------------------------
 * روی هاست اشتراکی (Byet / TinkerHost / هر هاست بدون متغیر محیطی)
 * این فایل را به config/local.php کپی کن و مقادیر واقعی را بگذار.
 *
 * چرا این فایل؟
 *   دیپلوی خودکار (GitHub Actions) روی هر push فایل‌های ریپو را
 *   جایگزین می‌کند. اگر اطلاعات دیتابیس را داخل config/config.php
 *   بگذاری، هر دیپلوی آن را از بین می‌برد. اما config/local.php
 *   در .gitignore است، در ریپو نیست، و دیپلوی هرگز به آن دست نمی‌زند.
 *
 * ⚠️ این فایل را هرگز کامیت نکن.
 */
declare(strict_types=1);

// --- دیتابیس (از پنل هاست) ---
putenv('DB_HOST=sqlXXX.byet.org');      // ← هاست دیتابیس
putenv('DB_NAME=if0_1234567_madar');    // ← نام کامل دیتابیس
putenv('DB_USER=if0_1234567');          // ← نام کاربری دیتابیس
putenv('DB_PASS=your-password');        // ← رمز دیتابیس
putenv('DB_PORT=3306');

// --- محیط ---
putenv('APP_ENV=production');
// اگر سایت در زیرپوشه است (مثلاً /madar)، این را باز کن:
// putenv('BASE_URL=https://your-site.byet.host/madar');

// --- اختیاری: کلیدهای تازهٔ Web Push ---
// با php scripts/generate_vapid_keys.php بساز و این‌ها را بگذار:
// putenv('VAPID_PUBLIC_KEY=...');
// putenv('VAPID_PRIVATE_KEY=...');
// putenv('VAPID_SUBJECT=mailto:you@example.com');

// --- اختیاری ---
// putenv('SESSION_LIFETIME=28800');
// putenv('MAX_UPLOAD=5242880');   // ۵ مگابایت
