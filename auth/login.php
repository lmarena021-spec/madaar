<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/log.php';
boot_session();

if (is_logged_in()) {
    $cu = current_user();
    if (user_role() === 'student') redirect('student/dashboard.php');
    redirect(($cu['role'] ?? '') === 'advisor' ? advisor_first_allowed_admin_path((int)$cu['id']) : 'admin/dashboard.php');
}

/*
 |------------------------------------------------------------------
 | محدودیت تلاش ورود
 |------------------------------------------------------------------
 | علاوه بر شمارندهٔ نشست (که با پاک‌کردن کوکی دور زده می‌شود)،
 | تلاش‌ها بر اساس IP + نام کاربری در دیتابیس هم ثبت می‌شوند تا
 | حملهٔ حدس رمز کند شود.
 */
$err  = '';
$old  = ['username' => ''];
$lock = 0;          // ثانیه‌های باقی‌مانده تا پایان قفل
$cooldownLeft = 0;

function login_throttle_table(): void
{
    static $done = false;
    if ($done) return;
    try {
        db()->exec("CREATE TABLE IF NOT EXISTS login_attempts (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            ip VARCHAR(64) NOT NULL,
            username VARCHAR(80) NOT NULL DEFAULT '',
            ok TINYINT(1) NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_la_ip (ip, created_at),
            KEY idx_la_user (username, created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    } catch (Throwable $e) {}
    $done = true;
}

function login_ip(): string
{
    return substr((string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 64);
}

/** چند تلاش ناموفق در بازهٔ اخیر؟ */
function login_fail_counts(string $username): array
{
    $ip = login_ip();
    $window = date('Y-m-d H:i:s', time() - 900); // ۱۵ دقیقه
    try {
        $st = db()->prepare('SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND ok = 0 AND created_at > ?');
        $st->execute([$ip, $window]);
        $byIp = (int)$st->fetchColumn();

        $st = db()->prepare('SELECT COUNT(*) FROM login_attempts WHERE username = ? AND ok = 0 AND created_at > ?');
        $st->execute([$username, $window]);
        $byUser = (int)$st->fetchColumn();

        $st = db()->prepare('SELECT MAX(created_at) FROM login_attempts WHERE (ip = ? OR username = ?) AND ok = 0 AND created_at > ?');
        $st->execute([$ip, $username, $window]);
        $last = $st->fetchColumn();
        return ['ip' => $byIp, 'user' => $byUser, 'last' => $last];
    } catch (Throwable $e) {
        return ['ip' => 0, 'user' => 0, 'last' => null];
    }
}

function login_log_attempt(string $username, bool $ok): void
{
    try {
        db()->prepare('INSERT INTO login_attempts (ip, username, ok) VALUES (?,?,?)')
            ->execute([login_ip(), mb_substr($username, 0, 80), $ok ? 1 : 0]);
        // نگهداری: پاک‌کردن رکوردهای قدیمی‌تر از یک روز
        if (random_int(1, 20) === 1) {
            db()->exec("DELETE FROM login_attempts WHERE created_at < '" . date('Y-m-d H:i:s', time() - 86400) . "'");
        }
    } catch (Throwable $e) {}
}

login_throttle_table();

$postedUsername = trim((string)input('username'));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $old['username'] = $postedUsername;
    $password = (string)input('password');
    $remember = (bool)input('remember');

    $counts = login_fail_counts($postedUsername);
    if ($counts['ip'] >= 12 || $counts['user'] >= 6) {
        $last = $counts['last'] ? strtotime($counts['last']) : time();
        $cooldownLeft = max(0, 900 - (time() - $last));
        $err = 'تلاش‌های ورود بیش از حد مجاز. لطفاً چند دقیقهٔ دیگر دوباره امتحان کنید.';
    } elseif ($postedUsername === '' || $password === '') {
        $err = 'نام کاربری و گذرواژه را وارد کنید.';
        login_log_attempt($postedUsername, false);
    } else {
        $st = db()->prepare('SELECT * FROM users WHERE username = ? LIMIT 1');
        $st->execute([$postedUsername]);
        $u = $st->fetch();

        // همیشه password_verify صدا زده می‌شود تا زمان پاسخ، وجود کاربر را لو ندهد
        $dummyHash = '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG';
        $ok = password_verify($password, $u['password_hash'] ?? $dummyHash);

        if ($u && $ok) {
            if (($u['status'] ?? '') === 'suspended') {
                $err = 'حساب شما مسدود شده است. با مشاور خود تماس بگیرید.';
                login_log_attempt($postedUsername, false);
                log_activity((int)$u['id'], 'login_failed', 'user', (int)$u['id'], ['علت' => 'حساب کاربری مسدود است']);
            } else {
                login_log_attempt($postedUsername, true);
                $_SESSION['login_attempts'] = 0;

                if (password_needs_rehash($u['password_hash'], PASSWORD_BCRYPT, ['cost' => BCRYPT_COST])) {
                    db()->prepare('UPDATE users SET password_hash=? WHERE id=?')
                       ->execute([password_hash($password, PASSWORD_BCRYPT, ['cost' => BCRYPT_COST]), $u['id']]);
                }

                login_user($u, $remember);
                log_activity((int)$u['id'], 'user_login', 'user', (int)$u['id'], [
                    'نقش' => $u['role'] === 'admin' ? 'مشاور ارشد' : ($u['role'] === 'advisor' ? 'مشاور تحصیلی' : 'دانش‌آموز')
                ]);

                if ($u['role'] === 'student' && $u['status'] === 'pending') redirect('auth/pending.php');
                if ($u['role'] === 'student') redirect('student/dashboard.php');
                redirect($u['role'] === 'advisor' ? advisor_first_allowed_admin_path((int)$u['id']) : 'admin/dashboard.php');
            }
        } else {
            login_log_attempt($postedUsername, false);
            $failUid = $u ? (int)$u['id'] : 0;
            log_activity($failUid, 'login_failed', 'user', $failUid, [
                'نام کاربری وارد شده' => $postedUsername,
                'خطا' => 'رمز عبور یا نام کاربری نادرست'
            ]);
            $c2 = login_fail_counts($postedUsername);
            $left = max(0, 6 - max($c2['user'], (int)ceil($c2['ip'] / 2)));
            $err = 'نام کاربری یا گذرواژه نادرست است.' . ($left > 0 && $left <= 3 ? ' ' . fa_num($left) . ' تلاش دیگر باقی مانده.' : '');
        }
    }
}

page_head('ورود', 'وارد حساب مَدار شو', ['auth.css']);
?>
<div class="auth-shell" dir="rtl">
  <main class="auth-pane">
    <div class="auth-pane-head">
      <a href="<?= url('') ?>" class="auth-back" aria-label="بازگشت به خانه"><?= icon('arrow-right',17) ?></a>
      <a href="<?= url('') ?>" class="auth-brand"><?= logo_svg(34) ?></a>
    </div>

    <div class="auth-form-wrap">
      <header class="auth-title">
        <h1>خوش برگشتی</h1>
        <p>برای ادامه، وارد حساب خودت شو.</p>
      </header>

      <?php if ($err): ?>
      <div class="auth-alert" role="alert"><?= icon('info',18) ?><span><?= e($err) ?></span></div>
      <?php endif; ?>
      <?php foreach (get_flashes() as $f): ?>
      <div class="auth-alert <?= $f['type'] === 'success' ? 'good' : '' ?>" role="status"><?= icon('info',18) ?><span><?= e($f['msg']) ?></span></div>
      <?php endforeach; ?>

      <form method="post" class="auth-form" id="loginForm" novalidate autocomplete="on">
        <?= csrf_field() ?>

        <div class="af" data-field>
          <label for="username">نام کاربری</label>
          <div class="af-box">
            <span class="af-ico"><?= icon('user',18) ?></span>
            <input class="af-input" id="username" name="username" value="<?= e($old['username']) ?>"
                   placeholder="مثلاً sara_m" autocomplete="username" spellcheck="false"
                   autocapitalize="none" dir="ltr" required>
            <span class="af-mark" aria-hidden="true"></span>
          </div>
          <p class="af-hint" data-hint></p>
        </div>

        <div class="af" data-field>
          <label for="password">گذرواژه</label>
          <div class="af-box">
            <span class="af-ico"><?= icon('lock',18) ?></span>
            <input class="af-input" id="password" name="password" type="password"
                   placeholder="گذرواژه‌ات را وارد کن" autocomplete="current-password"
                   dir="ltr" required>
            <button type="button" class="af-eye" data-eye="password" aria-label="نمایش گذرواژه" aria-pressed="false">
              <span class="eye-on"><?= icon('eye',18) ?></span>
              <span class="eye-off"><?= icon('eye-off',18) ?></span>
            </button>
          </div>
          <p class="af-hint" data-hint></p>
        </div>

        <div class="auth-row">
          <label class="auth-check">
            <input type="checkbox" name="remember" value="1" <?= !empty($_POST['remember']) ? 'checked' : '' ?>>
            <span>مرا به خاطر بسپار</span>
          </label>
          <span class="auth-muted" style="font-size:.82rem">ورود امن · بدون افشای رمز</span>
        </div>

        <button type="submit" class="auth-submit" <?= $cooldownLeft > 0 ? 'disabled' : '' ?>>
          <span>ورود به حساب</span>
          <?= icon('arrow-left',18) ?>
        </button>
        <?php if ($cooldownLeft > 0): ?>
        <p class="af-hint show" data-countdown="<?= (int)$cooldownLeft ?>">برای امنیت، تا پایان شمارش صبر کن.</p>
        <?php endif; ?>
      </form>

      <p class="auth-switch">
        حساب نداری؟ <a href="<?= url('auth/register.php') ?>">ساخت حساب جدید</a>
      </p>
    </div>
  </main>

  <aside class="auth-art" aria-hidden="true">
    <div class="auth-art-inner">
      <span class="auth-kicker"><?= icon('sparkles',15) ?> مَدار</span>
      <h2>هر روز،<br><em>یک قدم</em> نزدیک‌تر.</h2>
      <p>برنامهٔ هفتگی، گزارش‌های روزانه و مسیر مطالعه‌ات همه یک‌جا — بدون به‌هم‌ریختگی.</p>
      <div class="auth-art-list">
        <span><?= icon('check',15) ?> برنامهٔ هفتگی اختصاصی</span>
        <span><?= icon('check',15) ?> پیگیری روزانه و گزارش</span>
        <span><?= icon('check',15) ?> ارتباط مستقیم با مشاور</span>
      </div>
    </div>
  </aside>
</div>
<?php page_foot(['auth.js']); ?>
