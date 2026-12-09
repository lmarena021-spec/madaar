<?php
/** قطعات لایه‌بندی مشترک (head / toast / scripts) — نسخه Production SEO */
declare(strict_types=1);
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/icons.php';

/** آدرس کانونیکال (بدون دابل‌اسلش) */
function canonical_url(): string {
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '/';
    return rtrim(BASE_URL, '/') . $path;
}

function page_head(string $title, string $desc = '', array $extraCss = []): void
{
    $full = $title ? ($title . ' · ' . APP_NAME) : (APP_NAME . ' · ' . APP_TAGLINE);
    $desc = $desc ?: APP_TAGLINE . ' — ' . APP_OWNER;
    $canonical = canonical_url();
    $ogImage = url('assets/img/og-banner.jpg');
    $siteName = APP_NAME . ' · Madar Study OS';
    ?><!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <title><?= e($full) ?></title>
  <meta name="description" content="<?= e($desc) ?>">
  <meta name="keywords" content="برنامه ریزی کنکور, تسک منیجر کنکور, مَدار, دکتر سجاد صیادی, مشاور کنکور, برنامه ریزی هفتگی, آزمون آنلاین کنکور, مدار, madar, madaar, Spaced Repetition, کنکور سراسری, مشاوره کنکور, برنامه مطالعاتی">
  <meta name="author" content="دکتر سجاد صیادی">
  <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1">
  <meta name="theme-color" content="#0c1512">
  <link rel="canonical" href="<?= e($canonical) ?>">

  <!-- ===== Open Graph (Facebook, LinkedIn, Rubika, Telegram, WhatsApp, iMessage) ===== -->
  <meta property="og:site_name" content="<?= e($siteName) ?>">
  <meta property="og:title" content="<?= e($full) ?>">
  <meta property="og:description" content="<?= e($desc) ?>">
  <meta property="og:type" content="website">
  <meta property="og:url" content="<?= e($canonical) ?>">
  <meta property="og:image" content="<?= e($ogImage) ?>">
  <meta property="og:image:width" content="1200">
  <meta property="og:image:height" content="630">
  <meta property="og:image:type" content="image/jpeg">
  <meta property="og:image:alt" content="مَدار — سامانه هوشمند برنامه‌ریزی کنکور">
  <meta property="og:locale" content="fa_IR">

  <!-- ===== Twitter Card (X / Twitter) ===== -->
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="<?= e($full) ?>">
  <meta name="twitter:description" content="<?= e($desc) ?>">
  <meta name="twitter:image" content="<?= e($ogImage) ?>">
  <meta name="twitter:image:alt" content="مَدار — سامانه هوشمند برنامه‌ریزی کنکور">

  <!-- ===== Telegram specific ===== -->
  <meta name="telegram:channel" content="@madaar_edu">

  <!-- ===== Structured Data (Google Rich Results) ===== -->
  <script type="application/ld+json">
  {
    "@context": "https://schema.org",
    "@type": "WebApplication",
    "name": "مَدار — سامانه هوشمند برنامه‌ریزی کنکور",
    "alternateName": "Madar Study OS",
    "url": "https://madaar-edu.ir",
    "description": "سامانه هوشمند برنامه‌ریزی هفتگی، تسک منیجر، آزمون‌ساز آنلاین و تحلیل رفتاری آزمون‌های کنکور زیر نظر دکتر سجاد صیادی",
    "applicationCategory": "EducationalApplication",
    "operatingSystem": "All",
    "browserRequirements": "Requires JavaScript. Requires HTML5.",
    "softwareVersion": "<?= APP_VERSION ?>",
    "inLanguage": "fa",
    "image": "<?= e($ogImage) ?>",
    "screenshot": "<?= e($ogImage) ?>",
    "creator": {
      "@type": "Person",
      "name": "دکتر سجاد صیادی",
      "jobTitle": "مشاور کنکور"
    },
    "offers": {
      "@type": "Offer",
      "price": "0",
      "priceCurrency": "IRR"
    }
  }
  </script>
  <script type="application/ld+json">
  {
    "@context": "https://schema.org",
    "@type": "Organization",
    "name": "مَدار",
    "alternateName": "Madar Study OS",
    "url": "https://madaar-edu.ir",
    "logo": "https://madaar-edu.ir/assets/img/logo.png",
    "description": "سامانه هوشمند برنامه‌ریزی کنکور",
    "founder": {
      "@type": "Person",
      "name": "دکتر سجاد صیادی"
    }
  }
  </script>

  <!-- ===== Favicons (SVG + PNG + ICO برای همهٔ مرورگرها، بدون query تا هر جایی لود شود) ===== -->
  <link rel="icon" type="image/svg+xml" href="<?= url('assets/icons/favicon.svg') ?>">
  <link rel="icon" type="image/png" sizes="32x32" href="<?= url('assets/icons/favicon-32.png') ?>">
  <link rel="icon" type="image/png" sizes="16x16" href="<?= url('assets/icons/favicon-16.png') ?>">
  <link rel="shortcut icon" href="<?= url('favicon.ico') ?>">
  <link rel="apple-touch-icon" sizes="180x180" href="<?= url('assets/icons/icon-180.png') ?>">
  <link rel="manifest" href="<?= url('manifest.php') ?>">
  <meta name="sw-url" content="<?= url('sw.js') ?>">

  <!-- ===== Styles ===== -->
  <?php // وزن‌های واقعاً پرکاربرد: متن (۴۰۰)، عناوین (۷۰۰)، زیرعنوان‌ها (۶۰۰/۸۰۰)
  ?>
  <link rel="preload" href="<?= asset('fonts/Peyda-400.woff2') ?>" as="font" type="font/woff2" crossorigin>
  <link rel="preload" href="<?= asset('fonts/Peyda-800.woff2') ?>" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="<?= asset('css/fonts.css') ?>">
  <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
  <?php foreach ($extraCss as $c): ?>
  <link rel="stylesheet" href="<?= asset('css/' . $c) ?>">
  <?php endforeach; ?>
  <meta name="csrf-token" content="<?= function_exists('csrf_token') ? e(csrf_token()) : '' ?>">
  <script>
    window.MADAR_ICON='<?= asset('icons/icon-192.png') ?>';
    window.MADAR_BADGE='<?= asset('icons/favicon-64.png') ?>';
    window.MADAR_PUSH_PUBLIC_KEY='<?= defined('VAPID_PUBLIC_KEY') ? e((string)VAPID_PUBLIC_KEY) : '' ?>';
    window.MADAR_PUSH_SUB_URL='<?= url('api/push_subscription.php') ?>';
    window.MADAR_CHECK_USERNAME='<?= url('api/check_username.php') ?>';
  </script>
</head>
<body><?php
}

function logo_svg(int $size = 38): string
{
    // نسخهٔ سبک لوگو (۱۷KB به‌جای ۱.۲MB)؛ srcset برای نمایشگرهای پرچگالی
    // فقط ۱۲۸ و ۲۵۶ می‌فرستیم: نسخهٔ ۵۱۲ (۱۹۸KB) برای لوگویی که حداکثر
    // ۴۸px رندر می‌شود، اتلاف پهنای باند است.
    $src = asset('img/logo-128.png');
    $srcset = asset('img/logo-128.png') . ' 128w';
    if (is_file(__DIR__ . '/../assets/img/logo-256.png')) {
        $srcset .= ', ' . asset('img/logo-256.png') . ' 256w';
    }
    $sizes = $size <= 40 ? '64px' : '128px';
    return '<img class="brand-logo-img" src="' . $src . '" srcset="' . $srcset . '" sizes="' . $sizes . '"'
        . ' alt="' . e(APP_NAME) . ' — سامانه هوشمند برنامه‌ریزی کنکور"'
        . ' width="' . $size . '" height="' . $size . '" decoding="async" fetchpriority="high">';
}

function brand_block(): string
{
    return '<a href="' . url('') . '" class="brand">' . logo_svg(40)
        . '<span><span class="b-name gradient-text">' . e(APP_NAME) . '</span>'
        . '<span class="b-sub">STUDY OS</span></span></a>';
}

function page_foot(array $extraJs = []): void
{
    ?>
  <div id="toast-wrap"></div>
  <script src="<?= asset('js/icons.js') ?>"></script>
  <script src="<?= asset('js/app.js') ?>"></script>
  <script src="<?= asset('js/tooltip.js') ?>"></script>
  <?php foreach ($extraJs as $j): ?>
  <script src="<?= asset('js/' . $j) ?>"></script>
  <?php endforeach; ?>
</body>
</html><?php
}
