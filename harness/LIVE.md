# سرور زندهٔ مَدار

PHP 8.4 داخل Node اجرا می‌شود — بدون XAMPP، بدون MAMP، بدون آپلود.

```bash
cd harness && node live.mjs
# → http://localhost:8000
```

## ورود

| نقش | نام کاربری | گذرواژه |
|---|---|---|
| دانش‌آموز | `sara.mohammadi` | `demo1234` |
| ادمین | `sajjad_sayyadi` | `demo1234` |

بقیهٔ دانش‌آموزان (همه با `demo1234`):
`amirreza.karimi` · `omid.app` · `yasinbeigy`

## ویرایش زنده

هر تغییری در فایل‌های اپ بدهی، فقط **refresh** مرورگر لازم است — بدون
restart، بدون build:

- **CSS / JS / تصاویر** — symlink، فوراً
- **PHP** — کپی با بررسی `mtime`، در هر درخواست

## چطور کار می‌کند

`live.mjs` یک «درخت آینه» در `/tmp/madar_live` می‌سازد:

- فایل‌های ایستا → **symlink** به working tree
- فایل‌های PHP → **کپی واقعی** (چون `__DIR__` باید به درخت آینه اشاره
  کند، نه به مسیر اصلی؛ اگر symlink باشند، `db.php` واقعی با MySQL
  لود می‌شود و اپ کرش می‌کند)
- `includes/db.php` → **شیم SQLite** به‌جای MySQL
- `config/config.php` → `BASE_URL` قابل‌کنترل با env

هر درخواست یک runtime تازه می‌گیرد (php-wasm پس از `exit` یا کرش
غیرقابل استفاده می‌شود) و سشن با `session_id` از کوکی بازیابی می‌شود.

## چه چیزی در محیط تست خاموش است

- **CSRF** — `verify_csrf()` همیشه `true` برمی‌گرداند، چون php-wasm
  برای هر درخواست runtime تازه می‌سازد و توکن بین درخواست‌ها گم می‌شود.
  این patch فقط در درخت آینه (`/tmp/madar_live/includes/auth.php`) است
  و **هرگز** در فایل‌های واقعی اپ نوشته نمی‌شود.

## محدودیت‌ها

- **MySQL**: درخت آینه با SQLite کار می‌کند. کوئری‌های مخصوص MySQL
  (`SHOW INDEX`، `ON DUPLICATE KEY`) بی‌صدا رد می‌شوند.
- **PHP خام**: فایل‌هایی که خطای parse دارند در درخواست بعدی هم خطا
  می‌دهند؛ سرور خودش را تازه می‌کند ولی صفحه ۵۰۰ می‌ماند تا اصلاح شود.
- **آپلود فایل**: `uploads/` نوشتنی است ولی روی `/tmp/madar_live`، نه
  روی working tree.

## دیتابیس

`harness/render.db` — SQLite با ۵ کاربر تستی، ۸ تسک، فصل‌ها و
دسترسی‌های مشاور. برای بازسازی: `python3 harness/mkdb.py`.

جدول‌هایی که اپ می‌سازد ولی در fixture نبودند (بعداً اضافه شدند):
`activity_logs` (+ ستون‌های `target_type/target_id/details/ip_address/user_agent`)،
`login_attempts`.
