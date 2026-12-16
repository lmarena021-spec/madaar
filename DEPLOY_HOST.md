# دیپلوی مَدار روی هاست رایگان — راه‌های جایگزین

> **push به `main` → سایت خودکار آپدیت می‌شود.** سه فایل workflow در
> `.github/workflows/` همین را انجام می‌دهند. کافی است یکی را با هاست خودت
> ست کنی — کد اپ هیچ تغییری لازم ندارد.
>
> نکته: `config/local.php` (اطلاعات دیتابیس) در گیت نیست و دیپلوی هرگز
> به آن دست نمی‌زند، پس آپدیت‌ها رمز دیتابیس را پاک نمی‌کنند.

---

## انتخاب سریع

| اگر می‌خواهی… | برو به | زمان | رمز FTP لازم؟ |
|---|---|---|---|
| **همین حالا لینک بفرستم، بدون ثبت‌نام جایی** | [۱. GitHub Codespaces](#۱-github-codespaces--سریعترین-بدون-ثبتنام-جایی) | ۳ دقیقه | نه |
| هاست رایگان واقعی با دامنه | [۲. ByetHost](#۲-byethost--رایگان-با-ftp-و-php-83) | ۲۰ دقیقه | بله |
| هاست رایگان واقعی، پنل بهتر | [۳. TinkerHost](#۳-tinkerhost--پنل-مدرنتر) | ۲۰ دقیقه | بله |
| SSH و کنترل کامل، همیشه رایگان | [۴. Oracle Cloud](#۴-oracle-cloud--همیشه-رایگان-قویترین) | ۴۵ دقیقه | نه (SFTP/SSH) |
| هاست خودت داری (FastPanel/cPanel) | [۵. Git Deploy هاست](#۵-هاست-خودت--اتمیکترین-روش) | ۱۰ دقیقه | نه |

> **InfinityFree کار نکرد؟** مشکل خود سایت نیست — ثبت‌نامش از ایران و از
> بعضی IP ها به Cloudflare گیر می‌کند. ByetHost و TinkerHost همان سرورها را
> با پنل مشابه و ثبت‌نام ساده‌تر می‌دهند.

---

## ۱. GitHub Codespaces — سریع‌ترین، بدون ثبت‌نام جایی

**۴۵ ساعت در ماه رایگان** (حساب GitHub رایگان: ۱۲۰ core-hour). برای دیدن اپ،
تست، و فرستادن لینک به دیگران عالی است. ولی **همیشه روشن نمی‌ماند** — بعد از
۳۰ دقیقه بی‌کاری خود Codespace خواب می‌رود.

در همین ریپو آماده است: `.devcontainer/` (PHP 8.2 + MySQL 8 + نصب خودکار).

1. برو به ریپو در GitHub → دکمهٔ سبز **Code** → تب **Codespaces** → **Create codespace on main**
2. صبر کن (۲ تا ۴ دقیقه بار اول). خودش: اکستنشن‌های PHP را نصب می‌کند،
   دیتابیس MySQL را می‌سازد، `install.php` را اجرا می‌کند، سرور را روی ۸۰۰۰ بالا می‌آورد.
3. VS Code باز می‌شود؛ تب **Ports** → روی پورت ۸۰۰۰ → **Visibility: Public**
4. لینکی مثل `https://xxxx-8000.app.github.dev` می‌گیری — همین را به مشتری بده.

**محدودیت‌ها که باید بدانی:**
- Codespace بسته شود، سایت پایین است. برای دمو خوب است، برای کاربر واقعی نه.
- دیتابیس با هر `Rebuild` از نو ساخته می‌شود (داده‌ها می‌روند).
- لینک عمومی است — رمز پیش‌فرض مشاور را همان اول عوض کن.

---

## ۲. ByetHost — رایگان، با FTP و PHP 8.3

همان زیرساخت InfinityFree، ثبت‌نام ساده‌تر. **۵ GB فضا، MySQL 8 / MariaDB 11.4،
PHP 8.3، SSL رایگان، بدون تبلیغ روی سایت، بدون کارت بانکی.**

- ثبت‌نام: `byet.host` → **Sign Up** → زیردامنهٔ رایگان انتخاب کن (مثل `madar.byet.org`)
- پنل: **VistaPanel** (همان پنل InfinityFree)

### گام ۱ — دیتابیس
پنل → **MySQL Databases** → **Create Database** → نام `madar` → رمز قوی.
این چهار مقدار را نگه دار:

```
DB_HOST = sqlXXX.byet.org        ← پنل نشانت می‌دهد (نه localhost)
DB_NAME = if0_XXXXXXXX_madar
DB_USER = if0_XXXXXXXX
DB_PASS = ...
```

### گام ۲ — `config/local.php` روی سرور
پنل → **File Manager** → پوشهٔ `htdocs` → پوشهٔ `config` → **New File** → نام: `local.php`

```php
<?php
putenv('DB_HOST=sqlXXX.byet.org');
putenv('DB_NAME=if0_XXXXXXXX_madar');
putenv('DB_USER=if0_XXXXXXXX');
putenv('DB_PASS=رمز-دیتابیس');
putenv('APP_ENV=production');
// اگر سایت در زیرپوشه است (مثل /madar)، این را هم باز کن:
// putenv('BASE_URL=https://madar.byet.org/madar');
```

> این فایل در `.gitignore` است — هیچ دیپلویی آن را پاک نمی‌کند.

### گام ۳ — سلکت‌های GitHub
ریپو → **Settings** → **Secrets and variables** → **Actions** → **New repository secret**

| نام | مقدار |
|---|---|
| `FTP_SERVER` | `ftpupload.net` (یا هاست FTP پنل) |
| `FTP_USERNAME` | `if0_XXXXXXXX` |
| `FTP_PASSWORD` | رمز FTP (همان رمز حساب) |
| `FTP_SERVER_DIR` | `/htdocs/` |

و برای تست خودکار بعد از دیپلوی: تب **Variables** → `SITE_URL` = `https://madar.byet.org`

### گام ۴ — دیپلوی و نصب
1. این برنچ را merge کن به `main` → تب **Actions** → workflow «Deploy Madar» اجرا می‌شود.
2. یک‌بار در مرورگر `https://madar.byet.org/install.php` را باز کن → دکمهٔ نصب.
3. `install.php` را از سرور **پاک کن** (پنل → File Manager → Delete).

از این به بعد: **هر push روی `main` → سایت آپدیت می‌شود، حدود ۱ تا ۲ دقیقه.**

### محدودیت‌های ByetHost که به کار مَدار می‌خورد
| محدودیت | اثر |
|---|---|
| فایل PHP/HTML حداکثر **۱ MB** | بزرگ‌ترین فایل PHP پروژه ۵۲ KB است ✅ |
| آپلود حداکثر **۱۰ MB** | سقف آپلود اپ ۲ MB است ✅ |
| بدون cron، بدون SSH | پروژه به هیچ‌کدام نیاز ندارد ✅ |
| `mail()` محدود | ورود با پیامک (sms.ir) کار می‌کند؛ ایمیل نمی‌فرستیم ✅ |
| بدون تبلیغ روی سایت | ✅ |

---

## ۳. TinkerHost — پنل مدرن‌تر

اگر پنل VistaPanel اذیتت کرد. **۱ GB فضا، ۵ GB ترافیک ماهانه، یک دیتابیس MySQL،
PHP 8.x، SSL رایگان.** ثبت‌نام: `tinkerhost.net`.

مثل ByetHost: `/htdocs/` را در `FTP_SERVER_DIR` بگذار و `config/local.php` را بساز.
فرق اصلی: فضای کمتر (۱ GB) و ترافیک ماهانه محدود — برای مَدار با ~۶ MB آپلود کافی است.

---

## ۴. Oracle Cloud — همیشه رایگان، قوی‌ترین

اگر می‌خواهی سایت **۲۴ ساعته و سال‌ها** بالا بماند بدون یک ریال: Oracle Cloud
**Always Free** یک ماشین `VM.Standard.E2.1.Micro` (AMD, 1 GB RAM) و
`VM.Standard.A1.Flex` (ARM, تا ۴ هسته / ۲۴ GB) رایگان و **بدون تاریخ انقضا** می‌دهد.
فقط برای تأیید هویت کارت بانکی می‌خواهد (شارژ نمی‌شود).

این جدی‌ترین گزینهٔ رایگان است: SSH داری، پس می‌توانی Docker همان `Dockerfile`
موجود را اجرا کنی و دیتابیس را هم روی همان ماشین بگذاری.

```bash
# روی سرور (Ubuntu 22.04)
sudo apt update && sudo apt install -y docker.io docker-compose-plugin git mysql-server
sudo mysql -e "CREATE DATABASE madar_konkur CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
sudo mysql -e "CREATE USER 'madar'@'localhost' IDENTIFIED BY 'رمز-قوی'; GRANT ALL ON madar_konkur.* TO 'madar'@'localhost';"

git clone https://github.com/yasinbeigyyasin/madaar.git /opt/madar && cd /opt/madar
cat > config/local.php <<'PHP'
<?php
putenv('DB_HOST=127.0.0.1'); putenv('DB_NAME=madar_konkur');
putenv('DB_USER=madar');     putenv('DB_PASS=رمز-قوی');
putenv('APP_ENV=production');
PHP

sudo docker build -t madar .
sudo docker run -d --name madar --restart=always \
  -p 80:10000 -e PORT=10000 -e AUTO_INSTALL=1 \
  -v /opt/madar/uploads:/var/www/html/uploads \
  --add-host=host.docker.internal:host-gateway madar
```

نکتهٔ دیتابیس: داخل کانتینر `DB_HOST` باید IP میزبان باشد، نه `127.0.0.1`.
در `config/local.php` مقدار `host.docker.internal` را بگذار.

**آپدیت خودکار:** در GitHub یک self-hosted runner برای این ماشین ثبت کن
(`Settings → Actions → Runners → New self-hosted runner`)، یا ساده‌تر:
روی سرور یک `cron` بگذار که هر ۱۰ دقیقه `git pull` کند:

```bash
(crontab -l 2>/dev/null; echo "*/10 * * * * cd /opt/madar && git pull -q && sudo docker restart madar >> /var/log/madar-deploy.log 2>&1") | crontab -
```

هر push روی `main` → حداکثر ۱۰ دقیقه بعد سایت آپدیت است، بدون هیچ رمزی در GitHub.

---

## ۵. هاست خودت — اتمیک‌ترین روش

اگر FastPanel، cPanel، Plesk یا RunCloud داری، از FTP استفاده نکن — هاست‌ها
همه «Git Deploy» دارند:

- **FastPanel**: سایت → **Git** → ریپو را وصل کن → شاخه `main` → **Deploy webhook** را کپی کن
- **cPanel**: **Git™ Version Control** → Create → Clone from GitHub → **Pull or Deploy** → webhook
- **Plesk**: **Git** → Add repository → webhook

سپس در GitHub: **Settings → Secrets → Actions** → `DEPLOY_HOOK_URL` = آن webhook.
فایل `.github/workflows/deploy-hook.yml` بقیهٔ کار را می‌کند.

با این روش:
- دیپلوی **اتمیک** است (کاربر هرگز سایت نیمه‌کاره نمی‌بیند)
- کاراکترهای فارسی و فایل‌های PDF سالم می‌رسند
- `uploads/` و دیتابیس دست‌نخورده می‌مانند
- دیگر رمز FTP در GitHub نداری

بعد از اولین دیپلوی، یک‌بار `install.php` را در مرورگر باز کن و بعد پاکش کن.

---

## عیب‌یابی

| نشانه | علت | راه‌حل |
|---|---|---|
| صفحهٔ سفید | خطای PHP | `config/local.php` را موقتاً `putenv('APP_ENV=development')` کن تا خطا دیده شود |
| «خطا در اتصال به دیتابیس» | `DB_HOST` اشتباه | روی هاست اشتراکی `localhost` کار نمی‌کند؛ `sqlXXX.byet.org` را از پنل بردار |
| سایت بالا می‌آید ولی CSS ندارد | `BASE_URL` اشتباه | اگر در زیرپوشه است، `BASE_URL` را ست کن |
| ورود نمی‌شود، صفحه رفرش می‌شود | کوکی سشن روی HTTP | SSL را فعال کن (پنل → SSL → Let's Encrypt) |
| Actions خطای FTP می‌دهد | `FTP_SERVER_DIR` | مسیر باید با `/` شروع و تمام شود: `/htdocs/` |
| فارسی به‌هم‌ریخته | آپلود با کاراکترست غلط | از SFTP یا Git Deploy استفاده کن، نه FTP ساده |
| بعد از دیپلوی نصب دوباره اجرا می‌شود | `install.php` روی سرور مانده | پاکش کن؛ در workflow از آپلود مستثنی است |

---

## خلاصهٔ فنی: چه چیزی روی هر هاست لازم است

| نیاز | مقدار |
|---|---|
| PHP | **۸.۱ یا بالاتر** (کد از `match`, `never`, `mixed` استفاده می‌کند) |
| دیتابیس | MySQL 5.7+ / MariaDB 10.3+ (کد به JSON type و collation خاصی وابسته نیست) |
| اکستنشن‌ها | `pdo_mysql` (اجباری) · `mbstring` (اجباری) · `curl` (پیامک/پوش) |
| `mod_rewrite` | لازم **نیست** — همهٔ مسیرها فایل واقعی PHP هستند |
| دیسک | حداقل **۱۰ MB** (۶ MB آپلود نمونه + کد) |
| SSL | برای کوکی امن سشن لازم است |
