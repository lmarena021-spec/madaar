# رفع خطای «MySQL shutdown unexpectedly» در XAMPP

> این خطا مربوط به **XAMPP** است، نه به کد مَدار. MySQL قبل از اینکه مَدار
> هیچ کاری بکند خاموش می‌شود. تا این درست نشود، هیچ صفحه‌ای از مَدار باز نمی‌شود.

## اول: علت واقعی را ببین (۲۰ ثانیه)

پیام «Press the Logs button» را جدی بگیر. فایل را باز کن:

```
C:\xampp\mysql\data\mysql_error.log
```

آخرین ۱۵ خط را بخوان. یکی از این چهار چیز است:

| چیزی که در لاگ می‌بینی | معنی | راه‌حل |
|---|---|---|
| `InnoDB: ... ibdata1 ...` یا `corrupt` | فایل‌های دیتابیس خراب شده‌اند | ← راه‌حل ۳ |
| `Can't start server: Bind on TCP/IP port: No such file` یا `Do you already have another mysqld server running on port: 3306` | پورت ۳۳۰۶ اشغال است | ← راه‌حل ۱ |
| `Cannot create/write to file ... (Errcode: 13)` | آنتی‌ویروس یا دسترسی فایل | ← راه‌حل ۴ |
| `unknown variable` / `Aborting` بعد از ویرایش my.ini | my.ini خراب شده | ← راه‌حل ۵ |

اگر لاگ خالی بود، یعنی MySQL خیلی زودتر از نوشتن لاگ مرده → **راه‌حل ۱** را امتحان کن.

---

## راه‌حل ۱ — تعارض پورت (رایج‌ترین علت در ویندوز)

اکثر مواقع یک MySQL دیگر (از یک XAMPP قدیمی، WAMP، یا سرویس ویندوز) پورت
۳۳۰۶ را گرفته است.

**تشخیص:** `Win + R` → بنویس `cmd` → Enter → این را بزن:

```
netstat -ano | findstr :3306
```

اگر یک خط با `LISTENING` آمد، پورت اشغال است و شمارهٔ آخر (`PID`) را بگیر، بعد:

```
tasklist | findstr <PID>
```

### گزینهٔ الف: XAMPP را به پورت ۳۳۰۷ ببر (ساده‌ترین)

1. XAMPP Control Panel → MySQL → **Config** → `my.ini`
2. این دو خط را پیدا کن و `3306` را `3307` کن:

   ```ini
   [client]
   port=3307
   [mysqld]
   port=3307
   ```

3. ذخیره، سپس MySQL را Start کن.
4. در مَدار فایل `config/local.php` را باز کن و این خط را عوض کن:

   ```php
   putenv('DB_PORT=3306');   →   putenv('DB_PORT=3307');
   ```

   > مَدار از نسخهٔ فعلی خودش پورت‌های ۳۳۰۶/۳۳۰۷/۳۳۰۸ را امتحان می‌کند، پس
   > حتی اگر این خط را عوض نکنی هم وصل می‌شود. ولی صریح گذاشتن بهتر است.

### گزینهٔ ب: سرویس مزاحم را خاموش کن

```
net stop mysql
```

یا در `services.msc` دنبال `MySQL` بگرد و Stop کن. بعد XAMPP را Start کن.

### گزینهٔ ج: کسی پورت را گرفته — پیدا و ببند

```
netstat -ano | findstr :3306
taskkill /PID <PID> /F
```

⚠️ اگر آن پروسه `mysqld.exe` از یک XAMPP دیگر است، اول آن را از Control Panel
همان نصب Stop کن، نه با `taskkill`.

---

## راه‌حل ۲ — فایل‌های موقت باقی‌مانده (بعد از خاموشی ناگهانی)

اگر MySQL وسط کار کرش کرده باشد، فایل‌های موقت جلوی بالا آمدنش را می‌گیرند.

1. اول مطمئن شو MySQL **خاموش** است (Control Panel → Stop).
2. برو به `C:\xampp\mysql\data\`
3. این‌ها را پاک کن (اگر بودند):
   - `ib_logfile0`
   - `ib_logfile1`
   - `ibdata1` ← **این را پاک نکن!** دیتابیس‌هایت داخلش است
4. فایل `aria_log_control` و پوشهٔ `#innodb_temp` را هم اگر بود پاک کن (بی‌خطرند).
5. MySQL را Start کن.

> اگر `ib_logfile0/1` را پاک کردی و MySQL بالا آمد، احتمال کمی دارد که چند
> تراکنش آخر از دست رفته باشد. معمولاً بی‌خطر است، ولی بکاپ داشته باش.

---

## راه‌حل ۳ — دیتابیس خراب شده (`InnoDB corrupt`)

اگر در لاگ کلمهٔ `corrupt` یا `Database page corruption` دیدی:

### اگر داده برایت مهم نیست (تازه نصب کرده‌ای) — سریع‌ترین راه

1. MySQL را Stop کن.
2. پوشهٔ `C:\xampp\mysql\data\` را به `data_old` تغییر نام بده.
3. پوشهٔ خالی `data` بساز و از `C:\xampp\mysql\backup\` محتوایش را کپی کن.
   (XAMPP یک `backup` آماده دارد — همان ساختار اولیه است)
4. MySQL را Start کن.
5. `http://localhost/install.php` را دوباره اجرا کن. مَدار همه‌چیز را از نو می‌سازد.

### اگر داده داری (دانش‌آموزان، برنامه‌ها) — اول بکاپ

با `innodb_force_recovery`:

1. `my.ini` → زیر `[mysqld]` این خط را اضافه کن:
   ```ini
   innodb_force_recovery = 1
   ```
2. Start کن. اگر بالا آمد، فوراً با phpMyAdmin از `madar_konkur` export بگیر
   (Export → SQL).
3. بعد `innodb_force_recovery` را به `0` برگردان یا حذف کن و ری‌استارت.

اگر با `1` هم بالا نیامد، `2` و بعد `3` را امتحان کن. از `4` به بالا فقط
برای export است، نه کار روزمره.

---

## راه‌حل ۴ — آنتی‌ویروس یا دسترسی فایل (`Errcode: 13`)

ویندوز یا آنتی‌ویروس دسترسی MySQL به فایل‌هایش را می‌بندد.

1. پوشهٔ `C:\xampp\` را به استثناهای آنتی‌ویروس (Defender → Exclusions) اضافه کن.
2. کلیک راست روی `C:\xampp\xampp-control.exe` → **Run as administrator**.
3. اگر فایل‌ها Read-only شده‌اند:
   ```cmd
   attrib -R C:\xampp\mysql\data\* /S
   ```

---

## راه‌حل ۵ — my.ini خراب شده

اگر بعد از دست‌زدن به `my.ini` این اتفاق افتاد، احتمالاً یک تایپ یا کاراکتر بد
داخلش هست.

1. `C:\xampp\mysql\bin\my.ini` را باز کن.
2. نسخهٔ سالم: در `C:\xampp\mysql\` معمولاً `my.ini` بکاپ (`my.ini.bak`) هست.
3. مطمئن شو فایل با **UTF-8 بدون BOM** ذخیره شده (Notepad++ → Encoding → UTF-8).
4. مسیرها با `/` باشند، نه `\`.

---

## بعد از اینکه MySQL بالا آمد

```
http://localhost/preflight.php
```

مَدار حالا خودش پورت را چک می‌کند و می‌گوید:

- **سبز**: پورت باز است، برو مرحلهٔ بعد
- **زرد**: پورت بسته ولی MySQL روی ۳۳۰۷ یا ۳۳۰۸ باز است — دقیقاً می‌گوید چه
  عددی را در `config/local.php` بگذاری
- **قرمز**: هیچ MySQL‌ای روی هیچ پورتی نیست — دوباره همین سند

اگر سبز شد:

```
http://localhost/install.php      ← یک‌بار
http://localhost/auth/login.php   ← ورود
```

سپس `install.php` را پاک کن.

---

## چک‌لیست سریع

| # | کار | ✅ |
|---|---|---|
| ۱ | `mysql_error.log` را خواندم | ☐ |
| ۲ | `netstat -ano \| findstr :3306` را زدم | ☐ |
| ۳ | اگر اشغال بود: سرویس مزاحم را بستم **یا** پورت را ۳۳۰۷ کردم | ☐ |
| ۴ | اگر ۳۳۰۷ کردم: `DB_PORT` را در `config/local.php` هم عوض کردم | ☐ |
| ۵ | MySQL در Control Panel سبز شد | ☐ |
| ۶ | `preflight.php` سبز شد | ☐ |
