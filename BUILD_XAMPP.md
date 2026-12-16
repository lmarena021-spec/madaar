# نصب مَدار روی XAMPP — راهنمای داخل بسته

این بسته آمادهٔ اجراست. کافی است فایل‌ها را در `htdocs` بگذاری و دو آدرس را باز کنی.

---

## گام ۰ — پیش‌نیاز

[XAMPP](https://www.apachefriends.org/) نصب باشد. مسیر پیش‌فرض ویندوز:

```
C:\xampp\htdocs\
```

از XAMPP Control Panel این دو را **Start** کن:

- ✅ **Apache**
- ✅ **MySQL**

اگر MySQL روشن نشد، معمولاً یعنی پورت ۳۳۰۶ اشغال است (Skype یا یک MySQL دیگر).

---

## گام ۱ — کپی فایل‌ها

محتوای این ZIP را **داخل** `htdocs` بریز. دو حالت:

**حالت الف — ریشهٔ سایت** (آدرس ساده‌تر، پیشنهاد می‌شود)

```
C:\xampp\htdocs\
    index.php
    install.php
    config\
    includes\
    ...
```

آدرس سایت: `http://localhost`

**حالت ب — پوشهٔ جدا** (اگر چیزهای دیگری هم در htdocs داری)

محتوای ZIP را در `C:\xampp\htdocs\madar\` بریز:

```
C:\xampp\htdocs\madar\
    index.php
    ...
```

آدرس سایت: `http://localhost/madar`

> ⚠️ فایل‌ها را **داخل یک پوشهٔ اضافی** نریز. اگر `htdocs\madar\madar\index.php`
> شد، آدرس‌ها اشتباه می‌شوند.

---

## گام ۲ — تنظیم دیتابیس (۳۰ ثانیه)

فایل `config\local.php` را با Notepad باز کن. مقدارها از قبل برای XAMPP تنظیم شده‌اند:

```php
putenv('DB_HOST=127.0.0.1');
putenv('DB_PORT=3306');
putenv('DB_USER=root');
putenv('DB_PASS=');              // در XAMPP پیش‌فرض خالی است
putenv('DB_NAME=madar_konkur');
```

**اگر رمز MySQL داری** (بعضی‌ها موقع نصب گذاشته‌اند):

```php
putenv('DB_PASS=رمز-خودت');
```

**اگر آدرس سایت اشتباه نشان داده شد** (حالت ب):

```php
putenv('BASE_URL=http://localhost/madar');
```

> لازم نیست دیتابیس را از قبل بسازی. `install.php` خودش `madar_konkur` را می‌سازد.

---

## گام ۳ — بررسی محیط

در مرورگر باز کن:

```
http://localhost/preflight.php
```

(یا `http://localhost/madar/preflight.php`)

این صفحه می‌گوید چه چیزی کم است — نسخهٔ PHP، اکستنشن‌ها، اتصال دیتابیس، دسترسی پوشهٔ `uploads`.

- همه ✅ شد → گام ۴
- خطا داشت → همان بالا توضیح داده که چه کار کنی

---

## گام ۴ — نصب

```
http://localhost/install.php
```

دکمهٔ **«نصب / به‌روزرسانی»** را بزن. این کارها انجام می‌شود:

1. دیتابیس `madar_konkur` ساخته می‌شود
2. همهٔ جدول‌ها از `sql/schema.sql`
3. درس‌ها و فصل‌های کنکور
4. حساب مشاور اصلی

**حدود ۱۰ تا ۳۰ ثانیه** طول می‌کشد. صفحه را نبند.

---

## گام ۵ — ورود

```
http://localhost/auth/login.php
```

| | |
|---|---|
| نام کاربری | `sajjad_sayyadi` |
| رمز | `82437683Ss@` |

🔴 **همین اول رمز را عوض کن** — پنل → پروفایل.

---

## گام ۶ — پاک کردن نصب‌کننده

`install.php` را از `htdocs` **پاک کن** (یا اسمش را به `install.php.off` عوض کن).

چرا؟ هر بار که اجرا شود، رمز مشاور اصلی را **به مقدار پیش‌فرض برمی‌گرداند**.
یعنی اگر کسی آدرس `/install.php` را باز کند می‌تواند رمزت را ریست کند.

---

# استفادهٔ روزمره

| کار | آدرس |
|---|---|
| سایت | `http://localhost` |
| ورود | `/auth/login.php` |
| پنل مشاور | `/admin/dashboard.php` |
| پنل دانش‌آموز | `/student/dashboard.php` |
| بررسی سلامت | `/health.php` |

**برای روشن کردن دوباره:** XAMPP Control Panel → Apache + MySQL → Start. تمام.

---

# عیب‌یابی

### صفحهٔ سفید
1. `config\local.php` را باز کن، `APP_ENV` را `development` بگذار → refresh → خطای واقعی دیده می‌شود
2. یا لاگ را ببین: `C:\xampp\apache\logs\error.log`

### «خطا در اتصال به دیتابیس»
- MySQL در XAMPP روشن است؟ (چراغ سبز)
- `config\local.php` → `DB_USER` و `DB_PASS` درست است؟
- پورت ۳۳۰۶ در `DB_PORT` درست است؟

### «Access denied for user 'root'@'localhost'»
رمز MySQL را در `DB_PASS` بگذار. اگر رمز نداری و باز هم خطا می‌دهد، در
`C:\xampp\phpMyAdmin\config.inc.php` مقدار `$cfg['Servers'][$i]['password']` را ببین.

### سایت باز می‌شود ولی CSS ندارد
`BASE_URL` اشتباه است. حالت ب → `putenv('BASE_URL=http://localhost/madar');`

### آپلود PDF کار نمی‌کند
در `C:\xampp\php\php.ini` این دو خط را پیدا و بزرگ کن:

```ini
upload_max_filesize = 32M
post_max_size = 32M
```

Apache را restart کن.

### فارسی به‌هم‌ریخته
مطمئن شو فایل‌ها را با کدگذاری UTF-8 ذخیره/استخراج کرده‌ای (WinRAR/7-Zip پیش‌فرض درست است).

### پورت ۸۰ اشغال است
XAMPP Control Panel → Apache → Config → `httpd.conf` → `Listen 80` را `Listen 8080` کن.
آدرس می‌شود `http://localhost:8080`.

---

# چه چیزی در این بسته هست

| هست | نیست |
|---|---|
| کل اپ PHP + assets + SQL | فایل‌های توسعه (`.git`, `harness`, `_backup`) |
| `config/local.php` آمادهٔ XAMPP | `config/config.php` دستکاری‌شده (دست نزن) |
| `preflight.php` بررسی محیط | `sql/` جدا — فقط `install.php` به آن نیاز دارد و داخلش هست |
| `health.php` تست سلامت | آپلودهای نمونه (خیلی حجم کم‌تر) |
| ستون‌های Docker/Render | `local-update.php` (به‌روزرسان گیت) |

برای به‌روزرسانی نسخهٔ بعدی: بستهٔ جدید را بگیر و **همه‌چیز را جایگزین کن به‌جز**:

- `config\local.php`  ← تنظیمات خودت
- `uploads\`          ← فایل‌های آپلودشده

دیتابیس هم دست‌نخورده می‌ماند.
