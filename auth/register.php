<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/log.php';
boot_session();

if (is_logged_in()) {
    redirect(user_role() === 'student' ? 'student/dashboard.php' : 'admin/dashboard.php');
}

$err = '';
$old = ['full_name'=>'','username'=>'','phone'=>'','field'=>'','grade'=>''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $old['full_name'] = trim((string)input('full_name'));
    $old['username']  = trim((string)input('username'));
    $old['phone']     = trim((string)input('phone'));
    $old['field']     = trim((string)input('field'));
    $old['grade']     = trim((string)input('grade'));
    $pass  = (string)input('password');
    $pass2 = (string)input('password2');

    // اعتبارسنجی سمت سرور (همان قواعدی که جاوااسکریپت هم چک می‌کند)
    $bareName = preg_replace('/[\s.\-_=+*#@!?\/\\|<>()\[\]{}\'",;:]/u', '', $old['full_name']);
    $nameOk = preg_match('/^[\x{0600}-\x{06FF}\x{FB50}-\x{FDFF}\x{FE70}-\x{FEFF}a-zA-Z\s.\-]+$/u', $old['full_name']);
    $unameBare = preg_replace('/[._]/', '', $old['username']);

    if (mb_strlen((string)$bareName) < 2 || !$nameOk) {
        $err = 'نام و نام خانوادگی را با حروف واقعی بنویس (علامت‌هایی مثل = یا # مجاز نیست).';
    } elseif (mb_strlen($old['full_name']) < 3) {
        $err = 'نام و نام خانوادگی را کامل وارد کن (حداقل ۳ حرف).';
    } elseif (!preg_match('/^[a-zA-Z0-9_.]{4,30}$/', $old['username'])) {
        $err = 'نام کاربری باید ۴ تا ۳۰ کاراکتر انگلیسی، عدد، نقطه یا زیرخط باشد.';
    } elseif (strlen($unameBare) < 3) {
        $err = 'نام کاربری باید حداقل ۳ حرف یا رقم داشته باشد، نه فقط نقطه و خط تیره.';
    } elseif (preg_match('/^[._]|[._]$/', $old['username'])) {
        $err = 'نام کاربری نباید با نقطه یا زیرخط شروع یا تمام شود.';
    } elseif ($old['phone'] !== '' && !preg_match('/^09\d{9}$/', $old['phone'])) {
        $err = 'شمارهٔ موبایل باید با ۰۹ شروع شود و ۱۱ رقم باشد.';
    } elseif (mb_strlen($pass) < 8) {
        $err = 'گذرواژه باید حداقل ۸ کاراکتر باشد.';
    } elseif (!preg_match('/[A-Za-z]/', $pass) || !preg_match('/\d/', $pass)) {
        $err = 'گذرواژه باید هم حرف و هم عدد داشته باشد.';
    } elseif ($pass !== $pass2) {
        $err = 'تکرار گذرواژه با آن یکی یکی نیست.';
    } else {
        $chk = db()->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
        $chk->execute([$old['username']]);
        if ($chk->fetch()) {
            $err = 'این نام کاربری قبلاً گرفته شده. یکی دیگر انتخاب کن.';
        } else {
            $adv = db()->query("SELECT id FROM users WHERE role IN ('advisor','admin') ORDER BY id ASC LIMIT 1")->fetchColumn();
            $hash = password_hash($pass, PASSWORD_BCRYPT, ['cost' => BCRYPT_COST]);
            $ins = db()->prepare('INSERT INTO users (role,full_name,username,phone,field,grade,advisor_id,password_hash,status) VALUES ("student",?,?,?,?,?,?,?,"pending")');
            $ins->execute([$old['full_name'],$old['username'],$old['phone'] ?: null,$old['field'] ?: null,$old['grade'] ?: null,$adv ?: null,$hash]);
            $newId = (int)db()->lastInsertId();
            if ($adv) notify((int)$adv, 'درخواست عضویت جدید', $old['full_name'] . ' منتظر تأیید شماست.', 'user', 'admin/students.php');
            log_activity($newId, 'student_registered', 'user', $newId, ['نام' => $old['full_name'], 'رشته' => $old['field'], 'پایه' => $old['grade']]);
            login_user(['id'=>$newId,'role'=>'student','status'=>'pending']);
            flash('success', 'حساب ساخته شد. حالا منتظر تأیید مشاور باش.');
            redirect('auth/pending.php');
        }
    }
}

page_head('ساخت حساب', 'ثبت‌نام دانش‌آموز در مَدار', ['auth.css']);
?>
<div class="auth-shell" dir="rtl">
  <main class="auth-pane">
    <div class="auth-pane-head">
      <a href="<?= url('') ?>" class="auth-back" aria-label="بازگشت به خانه"><?= icon('arrow-right',17) ?></a>
      <a href="<?= url('') ?>" class="auth-brand"><?= logo_svg(34) ?></a>
    </div>

    <div class="auth-form-wrap wide">
      <header class="auth-title">
        <h1>ساخت حساب</h1>
        <p>چند فیلد کوتاه تا شروع مسیرت.</p>
      </header>

      <?php if ($err): ?>
      <div class="auth-alert" role="alert"><?= icon('info',18) ?><span><?= e($err) ?></span></div>
      <?php endif; ?>

      <form method="post" class="auth-form" id="regForm" novalidate autocomplete="on">
        <?= csrf_field() ?>

        <div class="af" data-field>
          <label for="full_name">نام و نام خانوادگی</label>
          <div class="af-box">
            <span class="af-ico"><?= icon('user',18) ?></span>
            <input class="af-input" id="full_name" name="full_name" value="<?= e($old['full_name']) ?>"
                   placeholder="مثلاً نگار رستمی" autocomplete="name" required>
            <span class="af-mark" aria-hidden="true"></span>
          </div>
          <p class="af-hint" data-hint></p>
        </div>

        <div class="af" data-field>
          <label for="username">نام کاربری <span class="af-opt">برای ورود</span></label>
          <div class="af-box">
            <span class="af-ico"><?= icon('at',18) ?></span>
            <input class="af-input" id="username" name="username" value="<?= e($old['username']) ?>"
                   placeholder="negar.rostami" autocomplete="username" spellcheck="false"
                   autocapitalize="none" dir="ltr" required>
            <span class="af-mark" aria-hidden="true"></span>
          </div>
          <p class="af-hint" data-hint></p>
        </div>

        <div class="af-row">
          <div class="af" data-field>
            <label for="field">رشته</label>
            <div class="af-box">
              <select class="af-input af-select" id="field" name="field">
                <option value="">انتخاب کن…</option>
                <?php foreach (['تجربی','ریاضی','انسانی','هنر','زبان'] as $f): ?>
                <option <?= $old['field']===$f?'selected':'' ?>><?= e($f) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="af" data-field>
            <label for="grade">پایه</label>
            <div class="af-box">
              <select class="af-input af-select" id="grade" name="grade">
                <option value="">انتخاب کن…</option>
                <?php foreach (['دهم','یازدهم','دوازدهم','کنکوری'] as $g): ?>
                <option <?= $old['grade']===$g?'selected':'' ?>><?= e($g) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
        </div>

        <div class="af" data-field>
          <label for="phone">شمارهٔ موبایل <span class="af-opt">اختیاری</span></label>
          <div class="af-box">
            <span class="af-ico"><?= icon('phone',18) ?></span>
            <input class="af-input" id="phone" name="phone" dir="ltr" inputmode="numeric"
                   value="<?= e($old['phone']) ?>" placeholder="0912 345 6789" autocomplete="tel">
            <span class="af-mark" aria-hidden="true"></span>
          </div>
          <p class="af-hint" data-hint></p>
        </div>

        <div class="af" data-field>
          <label for="password">گذرواژه</label>
          <div class="af-box">
            <span class="af-ico"><?= icon('lock',18) ?></span>
            <input class="af-input" id="password" name="password" type="password"
                   placeholder="حداقل ۸ کاراکتر" autocomplete="new-password" dir="ltr" required>
            <button type="button" class="af-eye" data-eye="password" aria-label="نمایش گذرواژه" aria-pressed="false">
              <span class="eye-on"><?= icon('eye',18) ?></span><span class="eye-off"><?= icon('eye-off',18) ?></span>
            </button>
          </div>
          <div class="af-meter" data-meter hidden><span></span><span></span><span></span><span></span></div>
          <p class="af-hint" data-hint></p>
        </div>

        <div class="af" data-field>
          <label for="password2">تکرار گذرواژه</label>
          <div class="af-box">
            <span class="af-ico"><?= icon('lock',18) ?></span>
            <input class="af-input" id="password2" name="password2" type="password"
                   placeholder="همان گذرواژه را دوباره بنویس" autocomplete="new-password" dir="ltr" required>
            <span class="af-mark" aria-hidden="true"></span>
          </div>
          <p class="af-hint" data-hint></p>
        </div>

        <button type="submit" class="auth-submit">
          <span>ساخت حساب</span>
          <?= icon('arrow-left',18) ?>
        </button>
        <p class="auth-note">با ساخت حساب، تأیید مشاور برای فعال‌شدن برنامه لازم است.</p>
      </form>

      <p class="auth-switch">
        قبلاً حساب داشتی؟ <a href="<?= url('auth/login.php') ?>">وارد شو</a>
      </p>
    </div>
  </main>

  <aside class="auth-art" aria-hidden="true">
    <div class="auth-art-inner">
      <span class="auth-kicker"><?= icon('leaf',15) ?> شروع مسیر</span>
      <h2>منظم شروع کن،<br><em>آرام</em> پیش برو.</h2>
      <p>پس از تأیید مشاور، برنامهٔ هفتگی اختصاصی‌ات آماده می‌شود.</p>
      <div class="auth-art-list">
        <span><?= icon('check',15) ?> بدون هزینه، بدون پیچیدگی</span>
        <span><?= icon('check',15) ?> برنامه بر اساس وضعیت خودت</span>
        <span><?= icon('check',15) ?> پیگیری پیشرفت هر هفته</span>
      </div>
    </div>
  </aside>
</div>
<?php page_foot(['auth.js']); ?>
