<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';
boot_session();

// اگر وارد شده، به داشبورد مربوطه برو
if (is_logged_in()) {
    $r = user_role();
    if ($r === 'student') redirect('student/dashboard.php');
    if ($r === 'admin') redirect('admin/dashboard.php');
    if ($r === 'advisor') redirect(advisor_first_allowed_admin_path((int)current_user()['id']));
}


/* ============================================================
   پنلِ «یک روز واقعی» در هیرو
   یک کارتِ تخت با همان زبان بصری داشبورد؛ نه قاب گوشی، نه جعبهٔ شناور.
   ============================================================ */
function hero_day_panel(): string
{
    $tasks = [
        ['زیست‌شناسی · فصل ۴', '۴۰ تست · ۶۰ دقیقه', 'تست', 'done'],
        ['شیمی · استوکیومتری', 'درسنامه + ۳۰ تست', 'مطالعه', 'done'],
        ['ریاضی · تابع و مشتق', '۳۵ تست · ۵۰ دقیقه', 'تست', 'doing'],
        ['مرور فاصله‌دار · زیست ف۳', '۱۵ دقیقه', 'مرور', 'next'],
    ];
    ob_start(); ?>
    <div class="day-panel" role="img" aria-label="نمونهٔ برنامهٔ یک روز دانش‌آموز در مَدار">
      <div class="dp-head">
        <div class="dp-who">
          <span class="dp-ava">آ</span>
          <div>
            <b>سلام، آرمان</b>
            <small>شنبه ۲۴ خرداد</small>
          </div>
        </div>
        <span class="dp-pill"><?= icon('calendar', 13) ?> امروز</span>
      </div>

      <div class="dp-progress">
        <div class="dp-ring-wrap">
          <div class="dp-ring" style="--p:75"></div>
          <span class="dp-ring-txt">۷۵%</span>
        </div>
        <div class="dp-prog-body">
          <div class="dp-prog-top">
            <b>۶ از ۸ تسک انجام شد</b>
            <span>۱۲ روز پیوسته</span>
          </div>
          <div class="dp-bar"><i style="width:75%"></i></div>
          <div class="dp-prog-foot">
            <span><?= icon('check', 12) ?> ۶ کامل</span>
            <span><?= icon('circle', 10) ?> ۱ ناقص</span>
            <span><?= icon('circle', 10) ?> ۱ مانده</span>
          </div>
        </div>
      </div>

      <div class="dp-list">
        <?php foreach ($tasks as [$title, $meta, $type, $state]): ?>
        <div class="dp-task is-<?= $state ?>">
          <span class="dp-mark"><?= $state === 'done' ? icon('check', 12) : '' ?></span>
          <div class="dp-task-body">
            <div class="dp-task-title"><?= e($title) ?></div>
            <div class="dp-task-meta"><?= e($meta) ?></div>
          </div>
          <span class="dp-type"><?= e($type) ?></span>
        </div>
        <?php endforeach; ?>
      </div>

      <div class="dp-foot">
        <span><?= icon('target', 13) ?> ۷۶% اجرای این هفته</span>
        <span class="dp-foot-sep"></span>
        <span><?= icon('chart', 13) ?> گزارش شفاف هر روز</span>
      </div>
    </div>
    <?php
    return (string)ob_get_clean();
}

/* ============================================================
   پنجرهٔ دسکتاپ — نمای برنامه‌ی هفتگی از هفته‌ی یک دانش‌آموز
   ============================================================ */
function mock_window(): string
{
    ob_start(); ?>
    <div class="win">
      <div class="win-bar">
        <span class="win-dot r"></span><span class="win-dot y"></span><span class="win-dot g"></span>
        <span class="win-url">مَدار · برنامه‌ی هفتگی</span>
      </div>
      <div class="win-body">
        <div class="win-side">
          <div class="ws-logo"></div>
          <div class="ws-i on"></div><div class="ws-i"></div><div class="ws-i"></div><div class="ws-i"></div>
        </div>
        <div class="win-main">
          <div class="win-head">
            <div>
              <div class="win-title">هفته‌ی ۲۴ تا ۳۰ خرداد</div>
              <div class="win-sub">سارا محمدی · تجربی</div>
            </div>
            <span class="win-chip">منتشر شده</span>
          </div>
          <div class="win-days">
            <span class="wd on">ش</span><span class="wd">ی</span><span class="wd">د</span>
            <span class="wd">س</span><span class="wd">چ</span><span class="wd">پ</span><span class="wd">ج</span>
          </div>
          <div class="win-grid">
            <div class="win-cell f-sage">زیست ف۴</div>
            <div class="win-cell f-gold">شیمی</div>
            <div class="win-cell empty"></div>
            <div class="win-cell f-gold">ریاضی</div>
            <div class="win-cell empty"></div>
            <div class="win-cell f-sage">فیزیک</div>
            <div class="win-cell f-gold">مرور</div>
            <div class="win-cell empty"></div>
            <div class="win-cell f-sage">ادبیات</div>
            <div class="win-cell f-gold">تست زیست</div>
            <div class="win-cell empty"></div>
            <div class="win-cell f-sage">عربی</div>
          </div>
          <div class="win-foot">
            <span class="wf-dot"></span> ۱۸ تسک · ۹۴ واحد مطالعاتی
          </div>
        </div>
      </div>
    </div>
    <?php return ob_get_clean();
}

page_head('', '', ['landing.css']);
?>

<!-- ============ NAV ============ -->
<nav class="site-nav">
  <div class="container inner">
    <?= brand_block() ?>
    <ul class="nav-links">
      <li><a href="#how">چطور کار می‌کند</a></li>
      <li><a href="#inside">داخل مَدار</a></li>
      <li><a href="#who">برای چه کسی</a></li>
      <li><a href="<?= url('services.php') ?>">خدمات</a></li>
      <li><a href="<?= url('about.php') ?>">درباره ما</a></li>
    </ul>
    <div class="nav-actions">
      <a href="<?= url('auth/login.php') ?>" class="btn btn-ghost btn-sm">ورود</a>
      <a href="<?= url('auth/register.php') ?>" class="btn btn-gold btn-sm">شروع کن</a>
      <button class="nav-toggle btn btn-icon btn-ghost" aria-label="منو"><?= icon('menu') ?></button>
    </div>
  </div>
</nav>

<!-- ============ HERO ============ -->
<header class="hero">
  <div class="hero-halo h1"></div>
  <div class="hero-halo h2"></div>
  <div class="container hero-grid">

    <div class="hero-copy">
      <span class="hero-badge"><?= icon('leaf', 14) ?> زیر نظر <?= e(APP_OWNER) ?></span>

      <h1 class="hero-title">
        هر روز بدانی<br>
        <em>دقیقاً چه بخوانی.</em>
      </h1>

      <p class="hero-lead">
        مَدار فاصلهٔ «برنامه‌ی روی کاغذ» و «کاری که واقعاً انجام می‌شود» را برمی‌دارد.
        برنامه‌ی هفته از قبل آماده است، تو فقط تسک امروز را می‌بینی — و هر شب
        دقیقاً می‌دانی کجای مسیر ایستاده‌ای.
      </p>

      <div class="hero-cta">
        <a href="<?= url('auth/register.php') ?>" class="btn btn-gold btn-lg hero-btn-main" data-ripple>
          <?= icon('arrow-left', 17) ?> حساب من را بساز
        </a>
        <button type="button" class="btn hero-btn-ghost js-try-demo" data-ripple aria-live="polite">
          <span class="tb-label">مَدار را امتحان کن</span>
          <span class="hero-btn-arrow"><?= icon('chevron-down', 15) ?></span>
        </button>
      </div>

      <!-- دموی زنده: کاربر بدون ثبت‌نام یک تسک را تیک می‌زند و پیشرفت را می‌بیند -->
      <div class="try-demo" id="tryDemo" aria-hidden="true" aria-live="polite">
        <div class="td-inner">
          <div class="td-task">
            <button type="button" class="td-check" data-td-check aria-label="انجام شد">
              <?= icon('check', 16) ?>
            </button>
            <div class="td-body">
              <div class="td-title">۴۰ تست زیست · فصل ۴</div>
              <div class="td-meta">۶۰ دقیقه · امروز</div>
            </div>
            <span class="td-pill">تست</span>
          </div>
          <div class="td-progress">
            <span class="td-pct" data-td-pct>۰%</span>
            <div class="td-bar"><i data-td-bar></i></div>
            <span class="td-hint" data-td-hint>این تسک را تیک بزن</span>
          </div>
        </div>
      </div>

      <ul class="hero-proof">
        <li><?= icon('check', 15) ?> برنامهٔ اختصاصی، نه قالب آماده</li>
        <li><?= icon('check', 15) ?> روی گوشی مثل یک اپ</li>
        <li><?= icon('check', 15) ?> گزارش پیشرفت هر شب</li>
      </ul>
    </div>

    <div class="hero-visual">
      <div class="hero-stage">
        <div class="hero-stage-glow"></div>
        <?= hero_day_panel() ?>
      </div>

      <div class="hero-cards">
        <div class="mini-stat">
          <b>۱۲</b>
          <span>روز پیوسته</span>
        </div>
        <div class="mini-stat">
          <b>۷۶%</b>
          <span>اجرای این هفته</span>
        </div>
      </div>
    </div>

  </div>

  <!-- نوار اعتماد: پرکنندهٔ فضای پایین هیرو بدون شلوغی -->
  <div class="container">
    <div class="hero-strip">
      <div class="hs-item">
        <span class="hs-ico"><?= icon('calendar', 18) ?></span>
        <div><b>برنامهٔ هفتگی</b><span>آماده برای هر روز</span></div>
      </div>
      <div class="hs-item">
        <span class="hs-ico"><?= icon('check-circle', 18) ?></span>
        <div><b>ثبت روزانه</b><span>سه دکمه، پنج ثانیه</span></div>
      </div>
      <div class="hs-item">
        <span class="hs-ico"><?= icon('chart', 18) ?></span>
        <div><b>گزارش شفاف</b><span>داده، نه حدس</span></div>
      </div>
      <div class="hs-item">
        <span class="hs-ico"><?= icon('message', 18) ?></span>
        <div><b>همیشه همراهت</b><span>روی هر دستگاهی</span></div>
      </div>
    </div>
  </div>
</header>

<!-- ============ THE PROBLEM WE SOLVE ============ -->
<section class="section section-problem">
  <div class="container">
    <div class="problem-band">
      <div class="pb-copy">
        <span class="eyebrow">چرا مَدار</span>
        <h2>برنامه داشتن سخت نیست؛<br><span class="grad-text-soft">پای برنامه ماندن سخت است.</span></h2>
        <p>
          بیشتر دانش‌آموزها هفتهٔ اول با انگیزه شروع می‌کنند و هفتهٔ سوم دیگر نمی‌دانند
          عقب‌اند یا جلو. مَدار همین‌جا وارد می‌شود: کارها را به قدم‌های روزانهٔ کوچک
          می‌شکند و انجام‌شدنشان را می‌بیند.
        </p>

        <!-- سه عدد که ادعا را زمینی می‌کند؛ ستون متن را هم‌قد کارت‌های کنارش می‌کند -->
        <div class="pb-stats">
          <div class="pb-stat">
            <b>۸۰%</b>
            <span>تسک‌های هفته که به انجام می‌رسد</span>
          </div>
          <div class="pb-stat">
            <b>۳</b>
            <span>قدم تا اولین تسک</span>
          </div>
          <div class="pb-stat">
            <b>۱</b>
            <span>برنامهٔ آمادهٔ هر هفته</span>
          </div>
        </div>
      </div>
      <div class="pb-list">
        <div class="pb-item">
          <span class="pb-ico"><?= icon('clock', 19) ?></span>
          <div><b>وقتی تصمیم می‌گیری، انرژی کمتری می‌سوزانی</b><span>صبح که بیدار می‌شوی، لیست امروز آماده است — بدون فکر کردن به «از کجا شروع کنم».</span></div>
        </div>
        <div class="pb-item">
          <span class="pb-ico"><?= icon('target', 19) ?></span>
          <div><b>مقدار هر کار مشخص است</b><span>«زیست بخوان» کافی نیست؛ «۴۰ تست فصل ۴ در ۶۰ دقیقه» یک هدف واقعی است.</span></div>
        </div>
        <div class="pb-item">
          <span class="pb-ico"><?= icon('chart', 19) ?></span>
          <div><b>پیشرفت را می‌بینی، حدس نمی‌زنی</b><span>هر تسک ثبت می‌شود، پس با داده پیش می‌روی نه با حس.</span></div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ============ HOW IT WORKS ============ -->
<section class="section" id="how">
  <div class="container">
    <div class="section-head">
      <span class="eyebrow">مسیر کوتاه تا شروع</span>
      <h2 class="section-title">سه قدم، بعد فقط درس.</h2>
      <p>از ثبت‌نام تا اولین تسک انجام‌شده، کمتر از چند دقیقه.</p>
    </div>
    <div class="how-grid">
      <div class="how-step">
        <span class="hs-n">۱</span>
        <h3>حساب بساز</h3>
        <p>نام، رشته و پایه‌ات را وارد می‌کنی و برنامه‌ات آماده می‌شود.</p>
      </div>
      <div class="how-step">
        <span class="hs-n">۲</span>
        <h3>برنامه‌ات را بگیر</h3>
        <p>برنامه‌ی هفته به هفته، دقیقاً برای سطح و هدف تو — نه یک نسخه‌ی عمومی برای همه.</p>
      </div>
      <div class="how-step">
        <span class="hs-n">۳</span>
        <h3>هر روز فقط انجام بده</h3>
        <p>تسک امروز را می‌بینی، انجام می‌دهی، وضعیتش را ثبت می‌کنی. بقیه‌اش با مَدار.</p>
      </div>
    </div>
  </div>
</section>

<!-- ============ INSIDE ============ -->
<section class="section section-inside" id="inside">
  <div class="container">
    <div class="section-head">
      <span class="eyebrow">داخل مَدار</span>
      <h2 class="section-title">همان چیزی که هر روز لازم داری — نه بیشتر.</h2>
      <p>هر بخش برای یک کار مشخص ساخته شده و سر راهت سبز نمی‌شود.</p>
    </div>

    <div class="inside-grid">
      <article class="inside-card big">
        <div class="ic-visual"><?= mock_window() ?></div>
        <div class="ic-copy">
          <span class="ic-tag"><?= icon('calendar', 14) ?> برنامه‌ی هفتگی</span>
          <h3>جدول روز و واحد، دقیقاً مثل دفتر برنامه‌ریزی</h3>
          <p>
            هفت روز، چند واحد مطالعاتی در هر روز، هر خانه با درس و مقدار مشخص.
            برنامه از قبل آماده است و هر تغییری همان لحظه روی گوشی‌ات می‌نشیند.
          </p>
          <ul class="ic-points">
            <li><?= icon('check', 13) ?> هر خانه: نام درس، نوع کار و مقدار</li>
            <li><?= icon('check', 13) ?> ساختار از قبل آماده است، تو فقط اجرا می‌کنی</li>
            <li><?= icon('check', 13) ?> تغییر برنامه، بدون گم شدن بین کاغذها</li>
          </ul>
        </div>
      </article>

      <article class="inside-card">
        <span class="ic-tag"><?= icon('tasks', 14) ?> تسک‌های امروز</span>
        <h3>فقط کار امروز</h3>
        <p>سه وضعیت ساده: کامل، ناقص، انجام‌نشده. با یک لمس ثبت می‌شود و پیشرفت همان لحظه به‌روز می‌شود.</p>
        <div class="ic-chips">
          <span class="chip chip-sage"><?= icon('check', 13) ?> کامل</span>
          <span class="chip chip-gold"><?= icon('circle', 11) ?> ناقص</span>
          <span class="chip chip-danger"><?= icon('x', 12) ?> انجام نشد</span>
        </div>
      </article>

      <article class="inside-card">
        <span class="ic-tag"><?= icon('repeat', 14) ?> مرور فاصله‌دار</span>
        <h3>مَدار یادت می‌اندازد کِی مرور کنی</h3>
        <p>مباحثی که خوانده‌ای در زمان درست برمی‌گردند تا فراموش نشوند — بدون اینکه خودت جدول مرور بسازی.</p>
        <div class="ic-bars">
          <span style="--h:38%"></span><span style="--h:62%"></span><span style="--h:48%"></span>
          <span style="--h:84%"></span><span style="--h:70%"></span><span style="--h:94%"></span>
        </div>
      </article>

      <article class="inside-card">
        <span class="ic-tag"><?= icon('message', 14) ?> یادداشت روی هر تسک</span>
        <h3>سوال روی همان تسک، همان‌جا</h3>
        <p>هرجا گیر کردی روی همان تسک یادداشت می‌نویسی و جواب می‌گیری.</p>
        <div class="ic-chat">
          <div class="cbubble them">این فصل سخت بود، از کدام تست شروع کنم؟</div>
          <div class="cbubble me">از تست‌های ۱۵ تا ۳۰ شروع کن، بعد تحلیل جلسه را ببین.</div>
        </div>
      </article>

      <article class="inside-card wide">
        <div class="ic-wide-flex">
          <div>
            <span class="ic-tag"><?= icon('trophy', 14) ?> انگیزه‌ی روزانه</span>
            <h3>رشته‌ی روزهای پیوسته</h3>
            <p>
              هر روز که تسک‌هایت را ثبت می‌کنی، یک حلقه به زنجیره‌ات اضافه می‌شود.
              زنجیره‌ای که نسوزد، خودش بزرگ‌ترین انگیزه است.
            </p>
          </div>
          <div class="streak-demo">
            <span class="sd on"></span><span class="sd on"></span><span class="sd on"></span>
            <span class="sd on"></span><span class="sd on"></span><span class="sd on"></span>
            <span class="sd today"></span><span class="sd"></span>
            <b>۱۲ روز</b>
          </div>
        </div>
      </article>
    </div>
  </div>
</section>

<!-- ============ WHO ============ -->
<section class="section" id="who">
  <div class="container">
    <div class="section-head">
      <span class="eyebrow">برای چه کسی</span>
      <h2 class="section-title">یک مسیر، ساده و روشن.</h2>
      <p>برای دانش‌آموزی که می‌خواهد بداند امروز دقیقاً چه بخواند.</p>
    </div>
    <div class="who-single">
      <ul class="who-points">
        <li><?= icon('check', 15) ?> لیست کوتاه و روشن برای هر روز</li>
        <li><?= icon('check', 15) ?> ثبت یک‌لمسی انجام یا عدم انجام</li>
        <li><?= icon('check', 15) ?> دیدن درصد پیشرفت و رشته‌ی روزها</li>
        <li><?= icon('check', 15) ?> پرسیدن سوال مستقیم از پشتیبانت</li>
      </ul>
      <a href="<?= url('auth/register.php') ?>" class="btn btn-gold hero-cta-btn"><?= icon('rocket', 16) ?> شروع کن</a>
    </div>
  </div>
</section>

<!-- ============ QUIET PROMISES ============ -->
<section class="section">
  <div class="container">
    <div class="promise-row">
      <div class="promise">
        <span class="pr-ico"><?= icon('desktop', 20) ?></span>
        <b>روی هر دستگاهی</b>
        <span>موبایل، تبلت، لپ‌تاپ — بدون نصب چیزی.</span>
      </div>
      <div class="promise">
        <span class="pr-ico"><?= icon('pwa', 20) ?></span>
        <b>مثل یک اپ روی گوشی</b>
        <span>یک‌بار اضافه کن، همیشه در دسترس است.</span>
      </div>
      <div class="promise">
        <span class="pr-ico"><?= icon('moon', 20) ?></span>
        <b>چشم را خسته نمی‌کند</b>
        <span>تم تیره‌ی ملایم برای مطالعه‌ی شبانه.</span>
      </div>
      <div class="promise">
        <span class="pr-ico"><?= icon('shield', 20) ?></span>
        <b>اطلاعاتت پیش خودت</b>
        <span>ورود امن و دادهٔ فقط برای خودت.</span>
      </div>
    </div>
  </div>
</section>

<!-- ============ FAQ ============ -->
<?php
$faq = [
    ['شروع مَدار چقدر طول می‌کشد؟',
     'حسابت را در کمتر از یک دقیقه می‌سازی. برنامهٔ همان هفته برایت آماده می‌شود.'],
    ['برنامه‌ها شخصی‌سازی‌شده‌اند یا آماده؟',
     'هر برنامه برای سطح، رشته و هدف همان دانش‌آموز نوشته می‌شود؛ هیچ برنامه‌ای بین دو نفر کپی نمی‌شود.'],
    ['اگر یک روز نتوانم تسک‌ها را انجام دهم چه می‌شود؟',
     'همان روز را «انجام‌نشده» ثبت می‌کنی و مَدار آن را در گزارش هفته نشان می‌دهد. و برنامهٔ هفتهٔ بعد بر همان اساس تنظیم می‌شود.'],
    ['روی گوشی هم خوب کار می‌کند؟',
     'بله. مَدار موبایل‌محور طراحی شده و می‌توانی آن را مثل یک اپ روی صفحهٔ اصلی گوشی اضافه کنی.'],
];
$faqJson = ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => []];
foreach ($faq as [$q, $a]) {
    $faqJson['mainEntity'][] = [
        '@type' => 'Question',
        'name' => $q,
        'acceptedAnswer' => ['@type' => 'Answer', 'text' => $a],
    ];
}
?>
<section class="section" id="faq">
  <div class="container faq-wrap">
    <div class="section-head">
      <span class="eyebrow">سوالات پرتکرار</span>
      <h2 class="section-title">قبل از شروع، این را بدان.</h2>
    </div>
    <div class="faq-list">
      <?php foreach ($faq as $k => [$q, $a]): ?>
      <details class="faq-item"<?= $k === 0 ? ' open' : '' ?>>
        <summary>
          <span><?= e($q) ?></span>
          <span class="faq-ico"><?= icon('chevron-down', 17) ?></span>
        </summary>
        <p><?= e($a) ?></p>
      </details>
      <?php endforeach; ?>
    </div>
    <script type="application/ld+json"><?= json_encode($faqJson, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
  </div>
</section>

<!-- ============ CTA ============ -->
<section class="section section-cta">
  <div class="container">
    <div class="cta-band">
      <span class="badge badge-gold"><?= icon('leaf', 13) ?> چند دقیقه تا شروع</span>
      <h2>همین امروز، قدم اول را بردار.</h2>
      <p class="lead">حسابت را بساز؛ برنامه‌ی همین هفته‌ات آماده است.</p>
      <div class="cta-actions">
        <a href="<?= url('auth/register.php') ?>" class="btn btn-gold btn-lg"><?= icon('rocket', 17) ?> ساخت حساب دانش‌آموزی</a>
        <a href="<?= url('auth/login.php') ?>" class="btn btn-ghost btn-lg"><?= icon('login', 16) ?> قبلاً حساب دارم</a>
      </div>
    </div>
  </div>
</section>

<!-- ============ FOOTER ============ -->
<footer class="site-footer">
  <div class="container">
    <div class="footer-grid">
      <div class="footer-brand">
        <?= brand_block() ?>
        <p><?= e(APP_TAGLINE) ?> — ساخته‌شده برای دانش‌آموزان کنکور زیر نظر <?= e(APP_OWNER) ?>.</p>
      </div>
      <div>
        <h4>مَدار</h4>
        <a href="#how">چطور کار می‌کند</a>
        <a href="#inside">داخل مَدار</a>
        <a href="#who">برای چه کسی</a>
        <a href="<?= url('services.php') ?>">خدمات</a>
      </div>
      <div>
        <h4>درباره</h4>
        <a href="<?= url('about.php') ?>">درباره ما</a>
        <a href="<?= url('contact.php') ?>">تماس با ما</a>
        <a href="<?= url('privacy.php') ?>">حریم خصوصی</a>
        <a href="<?= url('terms.php') ?>">قوانین استفاده</a>
      </div>
      <div>
        <h4>حساب</h4>
        <a href="<?= url('auth/login.php') ?>">ورود</a>
        <a href="<?= url('auth/register.php') ?>">ثبت‌نام دانش‌آموز</a>
      </div>
    </div>
    <div class="footer-bottom">
      <span>© <?= fa_num(date('Y')) ?> · <?= e(APP_OWNER) ?> — همه‌ی حقوق محفوظ است.</span>
      <span class="footer-meta">
        <a href="https://webmania.ir" target="_blank" rel="noopener" class="credit">
          طراحی و توسعه: تیم وب مانیا
        </a>
        <span class="credit credit-authors">توسعه و طراحی توسط امید عباس‌پور و یاسین بیگی</span>
        <span class="tech-tag">نسخه <?= fa_num(app_version()) ?></span>
      </span>
    </div>
  </div>
</footer>
<script>
(function () {
  'use strict';

  /* ---------- ۱. موج کلیک روی دکمه‌های هیرو ---------- */
  function ripple(el, ev) {
    var r = el.getBoundingClientRect();
    var size = Math.max(r.width, r.height);
    var x = (ev && ev.clientX ? ev.clientX - r.left : r.width / 2) - size / 2;
    var y = (ev && ev.clientY ? ev.clientY - r.top  : r.height / 2) - size / 2;
    var w = document.createElement('span');
    w.className = 'ripple-wave';
    w.style.cssText = 'width:' + size + 'px;height:' + size + 'px;left:' + x + 'px;top:' + y + 'px';
    el.appendChild(w);
    setTimeout(function () { w.remove(); }, 640);
    el.classList.add('pressed');
    setTimeout(function () { el.classList.remove('pressed'); }, 240);
  }
  document.addEventListener('click', function (e) {
    var t = e.target.closest('[data-ripple]');
    if (t) ripple(t, e);
  }, { passive: true });

  /* ---------- ۲. دموی زندهٔ هیرو ---------- */
  var demo = document.getElementById('tryDemo');
  var openBtn = document.querySelector('.js-try-demo');
  if (!demo || !openBtn) return;

  var check   = demo.querySelector('[data-td-check]');
  var bar     = demo.querySelector('[data-td-bar]');
  var pct     = demo.querySelector('[data-td-pct]');
  var hint    = demo.querySelector('[data-td-hint]');
  var label   = openBtn.querySelector('.tb-label');
  var done    = false;

  function faNum(n) {
    return String(n).replace(/[۰-۹٠-٩]/g, function (d) { return String.fromCharCode(d.charCodeAt(0) - (d >= '۰' ? 0x6f0 : 0x660) + 48); });
  }

  function setState(isDone) {
    done = isDone;
    demo.classList.toggle('done', isDone);
    bar.style.width = isDone ? '100%' : '0';
    pct.textContent = faNum(isDone ? 100 : 0) + '%';
    hint.textContent = isDone ? 'همین یک تیک، پیشرفت را ساخت' : 'این تسک را تیک بزن';
    if (label) label.textContent = isDone ? 'این‌طوری کار می‌کند' : 'مَدار را امتحان کن';
  }

  openBtn.addEventListener('click', function () {
    var willOpen = !demo.classList.contains('open');
    demo.classList.toggle('open', willOpen);
    demo.setAttribute('aria-hidden', willOpen ? 'false' : 'true');
    openBtn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
    if (willOpen) {
      setTimeout(function () {
        check.focus({ preventScroll: true });
        demo.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
      }, 340);
    }
  });

  check.addEventListener('click', function (e) {
    ripple(check, e);
    setState(!done);
  });

  // یک‌بار تیک خودکار بعد از باز شدن، تا کاربر ببیند چه اتفاقی می‌افتد
  var autoTimer = null;
  openBtn.addEventListener('click', function () {
    clearTimeout(autoTimer);
    if (!demo.classList.contains('open') || done) return;
    autoTimer = setTimeout(function () { if (!done) setState(true); }, 2200);
  });
})();
</script>
<?php page_foot(); ?>
