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
   موکاپ گوشی — نمای امروز دانش‌آموز (HTML/CSS خالص، بدون تصویر)
   ============================================================ */
/* ============================================================
   پنلِ «یک روز واقعی» — جایگزین موکاپ گوشی
   یک کارتِ تخت با همان زبان بصری داشبورد؛ نه قاب گوشی، نه جعبهٔ شناور.
   ============================================================ */
function hero_day_panel(): string
{
    $tasks = [
        ['زیست‌شناسی · فصل ۴', '۴۰ تست · ۶۰ دقیقه', 'تست', 'done', 4, 'زیست'],
        ['شیمی · استوکیومتری', 'درسنامه + ۳۰ تست', 'مطالعه', 'done', 1, 'شیمی'],
        ['ریاضی · تابع و مشتق', '۳۵ تست · ۵۰ دقیقه', 'تست', 'doing', 2, 'ریاضی'],
        ['مرور فاصله‌دار · زیست ف۳', '۱۵ دقیقه', 'مرور', 'next', 3, 'زیست'],
    ];
    ob_start(); ?>
    <div class="day-panel" role="img" aria-label="نمونهٔ برنامهٔ یک روز دانش‌آموز در مقدار">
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
          <span class="dp-ring-txt">۷۵٪</span>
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
        <?php foreach ($tasks as [$title, $meta, $type, $state, $num, $subj]): ?>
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
        <span><?= icon('target', 13) ?> ۷۶٪ اجرای این هفته</span>
        <span class="dp-foot-sep"></span>
        <span><?= icon('chart', 13) ?> گزارش شفاف مشاور</span>
      </div>
    </div>
    <?php
    return (string)ob_get_clean();
}

function mock_phone(): string
{
    ob_start(); ?>
    <div class="phone">
      <div class="phone-notch"></div>
      <div class="phone-screen">
        <div class="mock-top">
          <div>
            <div class="mt-name">سلام، آرمان</div>
            <div class="mt-sub">شنبه ۲۴ خرداد</div>
          </div>
          <span class="mock-ava">آ</span>
        </div>

        <div class="mock-ring-card">
          <div class="mock-ring"><span>۷۵٪</span></div>
          <div>
            <div class="mh-t">پیشرفت امروز</div>
            <div class="mh-d">۶ از ۸ تسک انجام شد</div>
            <div class="mh-streak">۱۲ روز پیوسته</div>
          </div>
        </div>

        <div class="mock-day">امروز · ۲۴ خرداد</div>

        <div class="mock-task done">
          <span class="mock-check on"><?= icon('check', 13) ?></span>
          <div class="mtk-body">
            <div class="mtk-title">زیست‌شناسی · فصل ۴</div>
            <div class="mtk-meta">۴۰ تست · ۶۰ دقیقه</div>
          </div>
          <span class="mtk-pill">تست</span>
        </div>

        <div class="mock-task done gold">
          <span class="mock-check on"><?= icon('check', 13) ?></span>
          <div class="mtk-body">
            <div class="mtk-title">شیمی · استوکیومتری</div>
            <div class="mtk-meta">درسنامه + ۳۰ تست</div>
          </div>
          <span class="mtk-pill">مطالعه</span>
        </div>

        <div class="mock-task">
          <span class="mock-check"></span>
          <div class="mtk-body">
            <div class="mtk-title">ریاضی · تابع و مشتق</div>
            <div class="mtk-meta">۳۵ تست · ۵۰ دقیقه</div>
          </div>
          <span class="mtk-pill">تست</span>
        </div>

        <div class="mock-task">
          <span class="mock-check"></span>
          <div class="mtk-body">
            <div class="mtk-title">مرور فاصله‌دار · زیست ف۳</div>
            <div class="mtk-meta">۱۵ دقیقه</div>
          </div>
          <span class="mtk-pill">مرور</span>
        </div>

        <div class="mock-tabs">
          <span class="on"><?= icon('home', 18) ?></span>
          <span><?= icon('calendar', 18) ?></span>
          <span><?= icon('chart', 18) ?></span>
          <span><?= icon('user', 18) ?></span>
        </div>
      </div>
    </div>
    <?php return ob_get_clean();
}

/* ============================================================
   موکاپ پنل — نمای مشاور از هفته‌ی یک دانش‌آموز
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
        مشاورت هفته‌ات را می‌چیند، تو فقط تسک امروز را می‌بینی — و هر شب
        دقیقاً می‌دانی کجای مسیر ایستاده‌ای.
      </p>

      <div class="hero-cta">
        <a href="<?= url('auth/register.php') ?>" class="btn btn-gold btn-lg hero-btn-main">
          <?= icon('arrow-left', 17) ?> حساب من را بساز
        </a>
        <a href="#how" class="btn hero-btn-ghost">
          مَدار چطور کار می‌کند؟
          <span class="hero-btn-arrow"><?= icon('chevron-down', 15) ?></span>
        </a>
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
          <b>۷۶٪</b>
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
        <div><b>برنامهٔ هفتگی</b><span>چیده‌شده توسط مشاور</span></div>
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
        <div><b>ارتباط با مشاور</b><span>همیشه در دسترس</span></div>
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
          می‌شکند، انجام‌شدنشان را می‌بیند و نتیجه را به مشاورت نشان می‌دهد.
        </p>

        <!-- سه عدد که ادعا را زمینی می‌کند؛ ستون متن را هم‌قد کارت‌های کنارش می‌کند -->
        <div class="pb-stats">
          <div class="pb-stat">
            <b>۸۰٪</b>
            <span>تسک‌های هفته که به انجام می‌رسد</span>
          </div>
          <div class="pb-stat">
            <b>۳</b>
            <span>قدم تا اولین تسک</span>
          </div>
          <div class="pb-stat">
            <b>۱</b>
            <span>برنامهٔ مشترک با مشاور</span>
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
          <div><b>پیشرفت را می‌بینی، حدس نمی‌زنی</b><span>هر تسک ثبت می‌شود، پس هم تو هم مشاورت با داده حرف می‌زنید نه با حس.</span></div>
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
        <p>نام، رشته و پایه‌ات را وارد می‌کنی. مشاورت درخواستت را می‌بیند و تأیید می‌کند.</p>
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
            مشاور می‌چیند، تو می‌بینی — و هر تغییری همان لحظه روی گوشی‌ات می‌نشیند.
          </p>
          <ul class="ic-points">
            <li><?= icon('check', 13) ?> هر خانه: نام درس، نوع کار و مقدار</li>
            <li><?= icon('check', 13) ?> مشاور ساختار را می‌سازد، تو فقط اجرا می‌کنی</li>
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
        <span class="ic-tag"><?= icon('message', 14) ?> ارتباط با مشاور</span>
        <h3>سوال روی همان تسک، همان‌جا</h3>
        <p>یادداشت می‌نویسی یا حسابی می‌گویی کجا گیر کردی؛ مشاور روی همان تسک بازخورد می‌دهد.</p>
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
      <h2 class="section-title">دو طرف یک مسیر.</h2>
      <p>مَدار برای دانش‌آموز ساده است و برای مشاور، دقیق.</p>
    </div>
    <div class="who-grid">
      <div class="who-card student">
        <span class="who-badge"><?= icon('user', 16) ?> دانش‌آموز</span>
        <h3>اگر فقط می‌خواهی بدانی امروز چه بخوانی</h3>
        <ul>
          <li><?= icon('check', 15) ?> لیست کوتاه و روشن برای هر روز</li>
          <li><?= icon('check', 15) ?> ثبت یک‌لمسی انجام یا عدم انجام</li>
          <li><?= icon('check', 15) ?> دیدن درصد پیشرفت و رشته‌ی روزها</li>
          <li><?= icon('check', 15) ?> پرسیدن سوال مستقیم از مشاور</li>
        </ul>
        <a href="<?= url('auth/register.php') ?>" class="btn btn-gold"><?= icon('rocket', 16) ?> شروع به‌عنوان دانش‌آموز</a>
      </div>
      <div class="who-card advisor">
        <span class="who-badge"><?= icon('graduation', 16) ?> مشاور</span>
        <h3>اگر می‌خواهی همه‌ی دانش‌آموزانت را یک‌جا ببینی</h3>
        <ul>
          <li><?= icon('check', 15) ?> ساخت برنامه‌ی هفتگی در چند دقیقه</li>
          <li><?= icon('check', 15) ?> تأیید ثبت‌نام و مدیریت دانش‌آموزان</li>
          <li><?= icon('check', 15) ?> گزارش زنده از عملکرد هر نفر</li>
          <li><?= icon('check', 15) ?> بازخورد و پیام روی همان تسک</li>
        </ul>
        <a href="<?= url('contact.php') ?>" class="btn btn-ghost"><?= icon('message', 16) ?> گفتگو با تیم</a>
      </div>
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
        <span>ورود امن و دسترسی فقط برای مشاور خودت.</span>
      </div>
    </div>
  </div>
</section>

<!-- ============ FAQ ============ -->
<?php
$faq = [
    ['شروع مَدار چقدر طول می‌کشد؟',
     'حسابت را در کمتر از یک دقیقه می‌سازی. بعد از تأیید مشاور، برنامهٔ همان هفته برایت آماده می‌شود.'],
    ['برنامه‌ها شخصی‌سازی‌شده‌اند یا آماده؟',
     'هر برنامه برای سطح، رشته و هدف همان دانش‌آموز نوشته می‌شود؛ هیچ برنامه‌ای بین دو نفر کپی نمی‌شود.'],
    ['اگر یک روز نتوانم تسک‌ها را انجام دهم چه می‌شود؟',
     'همان روز را «انجام‌نشده» ثبت می‌کنی و مَدار آن را در گزارش هفته نشان می‌دهد. مشاور با همین داده برنامه را بازتنظیم می‌کند.'],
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
      <p class="lead">حسابت را بساز؛ بعد از تأیید مشاور، برنامه‌ی همین هفته‌ات آماده است.</p>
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
        <span class="tech-tag">نسخه <?= fa_num(APP_VERSION) ?></span>
      </span>
    </div>
  </div>
</footer>
<?php page_foot(); ?>
