<?php
/**
 * عیب‌یابی MySQL — نسخهٔ تحت وب
 * ------------------------------------------------------------
 * فایل XAMPP_MYSQL_FIX.md در بستهٔ zip نیست (md ها حذف می‌شوند).
 * این صفحه همان محتوا را در مرورگر نشان می‌دهد:
 *   http://localhost/madar/xampp_mysql_fix.php
 */
$base = rtrim((string)(getenv('BASE_URL') ?: ''), '/');
$port = getenv('DB_PORT') ?: '3306';
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>رفع خطای MySQL — XAMPP</title>
<style>
  :root{ --bg:#0b0f0e; --card:#131a18; --soft:rgba(255,255,255,.08); --t1:#eef3f0; --t2:#b9c6c0; --t3:#7e8f88;
         --gold:#cbac80; --sage:#6b8872; --danger:#d97474; --warn:#d9b25f; }
  *{ box-sizing:border-box; }
  body{ margin:0; padding:28px 16px 70px; background:var(--bg); color:var(--t1);
        font-family:system-ui,'Segoe UI',Tahoma,sans-serif; line-height:1.85; }
  .wrap{ max-width:860px; margin:0 auto; }
  h1{ font-size:1.5rem; margin:0 0 6px; }
  .sub{ color:var(--t3); font-size:.9rem; margin-bottom:22px; }
  h2{ font-size:1.05rem; margin:30px 0 10px; padding-top:16px; border-top:1px solid var(--soft); }
  h2:first-of-type{ border-top:none; padding-top:0; }
  p,li{ color:var(--t2); font-size:.92rem; }
  code{ background:rgba(255,255,255,.07); padding:2px 6px; border-radius:6px;
        font-family:Consolas,monospace; font-size:.86em; direction:ltr; display:inline-block; color:var(--gold); }
  pre{ background:#070a09; border:1px solid var(--soft); border-radius:12px; padding:12px 14px;
       overflow-x:auto; direction:ltr; text-align:left; }
  pre code{ background:none; padding:0; color:#cfe3d8; }
  .box{ background:var(--card); border:1px solid var(--soft); border-radius:14px;
        padding:14px 16px; margin:14px 0; border-inline-start:3px solid var(--sage); }
  .box.warn{ border-inline-start-color:var(--warn); }
  .box.danger{ border-inline-start-color:var(--danger); }
  table{ width:100%; border-collapse:collapse; margin:12px 0; font-size:.86rem; }
  th,td{ text-align:right; padding:9px 10px; border-bottom:1px solid var(--soft); }
  th{ color:var(--t3); font-weight:800; font-size:.78rem; }
  .now{ background:rgba(203,172,128,.10); border:1px solid rgba(203,172,128,.28);
        border-radius:12px; padding:12px 14px; margin-bottom:20px; font-size:.88rem; }
  a{ color:var(--gold); }
  .ck{ list-style:none; padding:0; }
  .ck li{ padding:6px 0; border-bottom:1px dashed var(--soft); }
</style>
</head>
<body>
<div class="wrap">

<h1>خطای «MySQL shutdown unexpectedly»</h1>
<div class="sub">این خطا از XAMPP است، نه از مَدار. MySQL قبل از هر کاری خاموش می‌شود.</div>

<div class="now">
  پورت فعلی که مَدار استفاده می‌کند: <code><?= htmlspecialchars($port) ?></code>
  &nbsp;·&nbsp; بررسی زندهٔ وضعیت: <a href="preflight.php">preflight.php</a>
</div>

<h2>۱) اول علت واقعی را ببین (۲۰ ثانیه)</h2>
<p>این فایل را با Notepad باز کن و ۱۵ خط آخرش را بخوان:</p>
<pre><code>C:\xampp\mysql\data\mysql_error.log</code></pre>

<table>
  <tr><th>در لاگ چه می‌بینی</th><th>معنی</th><th>برو به</th></tr>
  <tr><td><code>Bind on TCP/IP port</code> یا <code>already have another mysqld</code></td><td>پورت ۳۳۰۶ اشغال است</td><td>راه‌حل ۱</td></tr>
  <tr><td><code>InnoDB</code> + <code>corrupt</code></td><td>فایل دیتابیس خراب شده</td><td>راه‌حل ۳</td></tr>
  <tr><td><code>Errcode: 13</code></td><td>آنتی‌ویروس یا دسترسی فایل</td><td>راه‌حل ۴</td></tr>
  <tr><td><code>Aborting</code> بعد از ویرایش my.ini</td><td>my.ini خراب شده</td><td>راه‌حل ۵</td></tr>
</table>

<div class="box warn">اگر لاگ خالی بود، MySQL خیلی زودتر از نوشتن لاگ مرده → راه‌حل ۱.</div>

<h2>۲) تعارض پورت — رایج‌ترین علت در ویندوز</h2>
<p>Win + R → بنویس <code>cmd</code> → Enter → این را بزن:</p>
<pre><code>netstat -ano | findstr :3306</code></pre>
<p>اگر خطی با <code>LISTENING</code> آمد، پورت اشغال است.</p>

<div class="box">
  <b>گزینهٔ الف — XAMPP را به پورت ۳۳۰۷ ببر (ساده‌ترین)</b>
  <p>۱. XAMPP Control Panel → MySQL → Config → <code>my.ini</code><br>
     ۲. هر دو <code>port=3306</code> را <code>port=3307</code> کن (زیر <code>[client]</code> و <code>[mysqld]</code>)<br>
     ۳. ذخیره، MySQL را Start کن<br>
     ۴. در <code>config/local.php</code> بگذار <code>putenv('DB_PORT=3307');</code></p>
  <p style="margin-top:8px;color:var(--sage);font-size:.86rem">
    مَدار خودش ۳۳۰۶/۳۳۰۷/۳۳۰۸ را امتحان می‌کند، پس معمولاً حتی بدون مرحلهٔ ۴ هم وصل می‌شود.</p>
</div>

<div class="box">
  <b>گزینهٔ ب — سرویس مزاحم را خاموش کن</b>
  <pre><code>net stop mysql</code></pre>
  <p>یا در <code>services.msc</code> دنبال MySQL بگرد و Stop کن.</p>
</div>

<div class="box">
  <b>گزینهٔ ج — پروسه را پیدا و ببند</b>
  <pre><code>netstat -ano | findstr :3306
taskkill /PID &lt;PID&gt; /F</code></pre>
</div>

<h2>۳) فایل‌های موقت باقی‌مانده</h2>
<p>اگر MySQL وسط کار کرش کرده، این فایل‌ها جلوی بالا آمدنش را می‌گیرند.
اول MySQL را <b>خاموش</b> کن، بعد برو به <code>C:\xampp\mysql\data\</code> و پاک کن:</p>
<ul>
  <li><code>ib_logfile0</code></li>
  <li><code>ib_logfile1</code></li>
  <li>پوشهٔ <code>#innodb_temp</code> و فایل <code>aria_log_control</code></li>
</ul>
<div class="box danger"><code>ibdata1</code> را پاک نکن — دیتابیس‌هایت داخلش است.</div>

<h2>۴) دیتابیس خراب شده</h2>
<p><b>اگر تازه نصب کرده‌ای (داده مهم نیست):</b></p>
<ol>
  <li>MySQL را Stop کن</li>
  <li>پوشهٔ <code>C:\xampp\mysql\data\</code> را به <code>data_old</code> تغییر نام بده</li>
  <li>پوشهٔ خالی <code>data</code> بساز و از <code>C:\xampp\mysql\backup\</code> داخلش کپی کن</li>
  <li>Start → بعد <a href="install.php">install.php</a> را اجرا کن</li>
</ol>
<p><b>اگر داده داری:</b> در <code>my.ini</code> زیر <code>[mysqld]</code> بگذار
<code>innodb_force_recovery = 1</code>، Start کن، فوراً از phpMyAdmin خروجی SQL بگیر،
بعد مقدار را <code>0</code> کن.</p>

<h2>۵) آنتی‌ویروس یا دسترسی فایل</h2>
<ul>
  <li>پوشهٔ <code>C:\xampp\</code> را به Exclusions ویندوز Defender اضافه کن</li>
  <li><code>xampp-control.exe</code> را Run as administrator کن</li>
  <li><pre><code>attrib -R C:\xampp\mysql\data\* /S</code></pre></li>
</ul>

<h2>۶) my.ini خراب شده</h2>
<p>فایل را با UTF-8 <b>بدون BOM</b> ذخیره کن، مسیرها با <code>/</code> باشند،
و اگر نسخهٔ بکاپ (<code>my.ini.bak</code>) هست از آن استفاده کن.</p>

<h2>بعد از اینکه MySQL بالا آمد</h2>
<ol>
  <li><a href="preflight.php">preflight.php</a> — سبز شد؟</li>
  <li><a href="install.php">install.php</a> — یک‌بار</li>
  <li><a href="auth/login.php">ورود به مَدار</a></li>
</ol>
<div class="box warn">بعد از نصب موفق، <code>install.php</code> را پاک کن.</div>

<h2>چک‌لیست</h2>
<ul class="ck">
  <li>☐ <code>mysql_error.log</code> را خواندم</li>
  <li>☐ <code>netstat -ano | findstr :3306</code> را زدم</li>
  <li>☐ اگر اشغال بود: سرویس را بستم یا پورت را ۳۳۰۷ کردم</li>
  <li>☐ اگر ۳۳۰۷ کردم: <code>DB_PORT</code> را در <code>config/local.php</code> هم عوض کردم</li>
  <li>☐ MySQL در Control Panel سبز شد</li>
  <li>☐ <code>preflight.php</code> سبز شد</li>
</ul>

</div>
</body>
</html>
