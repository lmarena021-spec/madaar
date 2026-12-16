# راهنمای بالا آوردن مَدار روی هاست واقعی

سه راه داری. از بالا به پایین ساده‌تر می‌شوند:

| راه | زحمت | سرعت | مناسب برای |
|---|---|---|---|
| **[۱. هاست رایگان InfinityFree](#۱-هاست-رایگان-infinityfree)** | ۲۰ دقیقه، بدون ترمینال | کمی کند | دیدن واقعی با دامنه، ارسال لینک به دیگران |
| **[۲. GitHub Codespaces](#۲-github-codespaces)** | ۲ کلیک | سریع، PHP/MySQL واقعی | کار با کد، دیباگ، هر تغییر سریع دیده می‌شود |
| **[۳. هاست واقعی داشتن](#۳-هاست-خودت-مثل-madaar-eduir)** | بستگی به هاستت | خیلی سریع | نسخهٔ نهایی روی دامنهٔ خودت |
| **[Render (Docker)](DEPLOY_RENDER.md)** | ۱۵ دقیقه | متوسط | اجرای کامل PHP+MySQL روی Render (نه Static Site) |

> ⚠️ **اگر ثبت‌نام InfinityFree باز نشد** (فیلتر Cloudflare از بعضی IP ها)،
> راه‌های جایگزین در **[DEPLOY_HOST.md](DEPLOY_HOST.md)** آماده است:
> ByetHost، TinkerHost، Oracle Cloud و Codespaces — با همان دیپلوی خودکار.

> **واژهٔ مهم:** PHP روی GitHub Pages اجرا نمی‌شود. GitHub Pages فقط HTML/CSS/JS
> ثابت سرو می‌کند. پس «هاست روی گیت‌هاب» یعنی **Codespaces**، نه Pages. کد
> بدون تغییر روی هر سه‌تا کار می‌کند.

---

## ۱. هاست رایگان InfinityFree

PHP 8.4 · MySQL 8 · SSL رایگان · بدون تبلیغ · بدون تاریخ انقضا
[ثبت‌نام](https://dash.infinityfree.com/register) — می‌توانی با گوگل یا گیت‌هاب وارد شوی.

### گام ۱ — حساب و هاست

1. ثبت‌نام کن، برو **Create Account**.
2. یک زیردامنه انتخاب کن، مثلاً `madar-demo.rf.gd` یا `madar-demo.great-site.net`.
   ─ اگر دامنهٔ خودت را داری، بعداً از **Addon Domains** اضافه کن.
3. روی **Create Account** بزن و صبر کن تا ساخته شود (۱ تا ۵ دقیقه).

### گام ۲ — دیتابیس

در پنل هاست → **MySQL Databases** → **Create Database**:

- نام دیتابیس: `madar` → کاملش می‌شود چیزی مثل `if0_40412345_madar`
- رمز: یک رمز قوی

این سه مقدار را نگه دار، در گام ۴ لازم می‌شوند:

```
DB_HOST  = sqlXXX.infinityfree.com   ← پنل نشانت می‌دهد
DB_NAME  = if0_40412345_madar
DB_USER  = if0_40412345
DB_PASS  = (رمزی که گذاشتی)
```

> ⚠️ `DB_HOST` اینجا `localhost` **نیست**. حتماً همان چیزی که پنل می‌نویسد
> را بگذار، وگرنه خطای «Connection refused» می‌گیری.

### گام ۳ — آپلود فایل‌ها

**الف) انتخاب فایل‌ها** — از ریشهٔ پروژه، این‌ها را آپلود کن:

```
admin/  api/  assets/  auth/  config/  includes/  scripts/  sql/  student/
uploads/
403.php  404.php  about.php  contact.php  index.php  install.php
manifest.php  offline.php  online_room.php  pwa_help.php  privacy.php
robots.txt  services.php  sitemap.php  sitemap.xml  sw.js  terms.php
.htaccess
```

**آپلود نکن:** `harness/`, `*.zip`, `*.md`, `.git/`, `.devcontainer/`,
`test_online.php`, `test_simple_room.php`, `onlineclass_raw.html`, `fix_date.py`.

**ب) چطور آپلود کنم؟**

- **File Manager** پنل: فایل‌ها را zip کن، آپلود کن، بعد Extract بزن. سریع‌ترین راه.
- **FTP** با FileZilla: میزبان و یوزر/پسورد در پنل زیر **FTP Accounts** است.

مقصد: پوشهٔ `htdocs/` (ریشهٔ سایت). یعنی `htdocs/index.php` باید وجود داشته باشد،
نه `htdocs/madar/index.php`.

### گام ۴ — کانفیگ و نصب

1. فایل `config/config.php` را از پنل ویرایش کن — چهار خط بالای دیتابیس:

```php
define('DB_HOST', 'sqlXXX.infinityfree.com');
define('DB_NAME', 'if0_40412345_madar');
define('DB_USER', 'if0_40412345');
define('DB_PASS', 'رمزت');
```

2. برو به `https://زیردامنه‌ات/install.php`
3. دکمهٔ **شروع نصب / به‌روزرسانی** را بزن.
4. نوشت «نصب کامل شد» → **`install.php` را پاک کن**.

### گام ۵ — ورود

```
https://زیردامنه‌ات/auth/login.php

نام کاربری: sajjad_sayyadi
گذرواژه:    82437683Ss@
```

**همین اول گذرواژه را از پنل مشاور > پروفایل عوض کن.**

### اگر خطا گرفتی

| خطا | علت | راه حل |
|---|---|---|
| `Connection refused` / `Unknown MySQL server` | `DB_HOST` اشتباه | `localhost` را با `sqlXXX.infinityfree.com` عوض کن |
| `Access denied for user` | یوزر/رمز | از پنل MySQL دوباره کپی کن؛ دقت کن پیشوند `if0_...` را نگذاری جا |
| صفحهٔ سفید | خطای PHP پنهان شده | موقتاً در `config/config.php` مقدار `APP_ENV` را `development` کن |
| `419` هنگام ثبت‌نام/ورود | کوکی ذخیره نمی‌شود | SSL را از پنل فعال کن (**SSL Certificates** → Free SSL) و با `https` باز کن |
| `502` / `504` | هاست رایگان کند است | ۱ دقیقه صبر کن، دوباره بزن |

---

## ۲. GitHub Codespaces

یک محیط کامل با PHP 8.2 و MySQL 8 **که خودکار نصب می‌شود**. مناسب وقتی
می‌خواهی تغییرات را سریع ببینی، نه برای ارسال لینک به دیگران.

### چطور؟

1. برو به [github.com/lmarena021-spec/madaar](https://github.com/lmarena021-spec/madaar)
2. شاخهٔ **`arena/479ab220-madaar`** را انتخاب کن (نه `main`)
3. دکمهٔ سبز **Code** → تب **Codespaces** → **Create codespace on arena/479ab220-madaar**
4. صبر کن (۲ تا ۴ دقیقه اول). خودش PHP، MySQL، دیتابیس و جداول را می‌سازد.
5. پایین‌راست یک پنجرهٔ **Ports** باز می‌شود — کنار پورت `8080` روی
   **Open in Browser** بزن. سایت بالا می‌آید.

### ورود

```
نام کاربری: sajjad_sayyadi
گذرواژه:    82437683Ss@
```

### هر بار که برمی‌گردی

کدسپیس بعد از ۳۰ دقیقه بی‌کاری خواب می‌رود. وقتی بیدارش کردی، سرور خودکار
روشن می‌شود (`start.sh`). اگر پایین‌راست پیام «سرور بالا آمد» را دیدی، فقط
تب Ports → 8080 را باز کن.

اگر بالا نیامد، در ترمینال بزن:

```bash
bash .devcontainer/start.sh
```

### محدودیت‌های نسخهٔ رایگان

- ۶۰ ساعت در ماه برای هستهٔ ۲
- ۳۰ دقیقه بعد از بستن تب، کدسپیس خواب می‌رود
- پورت پیش‌نمایش **خصوصی** است — دیگران با لینک نمی‌توانند باز کنند،
  مگر اینکه در تنظیمات پورت `Public` کنی

---

## ۳. هاست خودت (مثل madaar-edu.ir)

فرقش با راه ۱ فقط این است که دیتابیس را خودت می‌سازی و `DB_HOST` معمولاً
`localhost` می‌ماند.

1. در cPanel/DirectAdmin → **MySQL Databases** → کاربر و دیتابیس بساز و به هم وصلشان کن.
2. فایل‌ها را در `public_html/` آپلود کن.
3. `config/config.php` را با چهار مقدار دیتابیس ویرایش کن و `APP_ENV` را
   `production` بگذار.
4. `https://دامنه‌ات/install.php` را باز کن، نصب کن، پاکش کن.
5. `uploads/` و `config/` را `755`، فایل‌ها را `644` کن.

---

## نکات مشترک هر سه راه

**SSL/https اجباری است.** بدون https، کوکی نشست با پرچم `SameSite=Lax`
و `Secure` ذخیره نمی‌شود و هر ورودی به خطای `419` می‌خورد. اگر هاستت
SSL رایگان دارد (Let's Encrypt)، فعالش کن.

**پس از نصب، `install.php` را پاک کن.** این فایل با هر POST کل ساختار
را از نو همگام می‌کند و حساب مدیر را به گذرواژهٔ پیش‌فرض برمی‌گرداند.

**`config/config.php` را در گیت نگه ندار.** رمز دیتابیس داخلش است.
روی هاست خودش را بساز و از کنترل نسخه بیرونش بگذار.
