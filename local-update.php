<?php
/**
 * مَدار — به‌روزرسان خودکار
 * ================================================================
 *  نسخهٔ جدید را از گیت‌هاب می‌گیرد و فایل‌های اپ را به‌روز می‌کند.
 *  دیتابیس، config/config.php و uploads/ **هرگز** دست نمی‌خورند.
 *
 *  ── بار اول ──
 *     فایل  local-update.php  را کنار  index.php  بگذار و باز کن:
 *         http://localhost/madar/local-update.php
 *     دکمهٔ «ذخیرهٔ تنظیمات» را بزن. توکن فقط روی همین کامپیوتر
 *     ذخیره می‌شود (local-update.json) و در گیت نیست.
 *
 *  ── هر بار ──
 *     همان صفحه را باز کن، پیش‌نمایش را ببین، «به‌روزرسانی» را بزن.
 *     نسخهٔ قبلی در  _backup/  ذخیره می‌شود.
 *
 *  ── خودکار با git (بدون این فایل) ──
 *     git pull
 */

declare(strict_types=1);

// ---------------------------------------------------------------------------
//  تنظیمات — فقط همین چند خط
// ---------------------------------------------------------------------------
const REPO        = 'lmarena021-spec/madaar';
const BRANCH      = 'arena/479ab220-madaar';
const CONFIG_FILE = __DIR__ . '/local-update.json';   // توکن + وضعیت
const BACKUP_DIR  = __DIR__ . '/_backup';

// این‌ها هرگز overwrite نمی‌شوند
const GUARDED_FILES = [
    'config/config.php',
    'config/local.php',
    'local-update.php',
    'local-update.json',
    '.htaccess',
];

// این پوشه‌ها هرگز دست نمی‌خورند
const GUARDED_DIRS = ['uploads', '_backup', '.git', 'node_modules', 'harness', 'local'];

// این‌ها از نسخهٔ گیت‌هاب گرفته نمی‌شوند (فقط برای انتشار/توسعه‌اند)
const SKIP_DIRS = ['.devcontainer', '.git', 'harness', 'local', 'node_modules'];

// ---------------------------------------------------------------------------
//  مقدارهای امن
// ---------------------------------------------------------------------------
@ini_set('display_errors', '1');
error_reporting(E_ALL);
header('Content-Type: text/html; charset=utf-8');
header('X-Frame-Options: DENY');

if (!function_exists('curl_init')) {
    die('<p dir="rtl">افزونهٔ <b>curl</b> در PHP فعال نیست. در php.ini خط '
        . '<code>extension=curl</code> را از حالت کامنت خارج کن.</p>');
}
if (!class_exists('ZipArchive')) {
    die('<p dir="rtl">افزونهٔ <b>zip</b> در PHP فعال نیست. در php.ini خط '
        . '<code>extension=zip</code> را از حالت کامنت خارج کن و XAMPP را ری‌استارت کن.</p>');
}

$cfg = is_file(CONFIG_FILE)
    ? (json_decode((string)file_get_contents(CONFIG_FILE), true) ?: [])
    : [];

$action = (string)($_POST['action'] ?? $_GET['action'] ?? '');

// ---------------------------------------------------------------------------
//  ذخیرهٔ تنظیمات
// ---------------------------------------------------------------------------
if ($action === 'save') {
    $cfg['token'] = trim((string)($_POST['token'] ?? ''));
    $cfg['repo']  = trim((string)($_POST['repo'] ?? REPO));
    $cfg['branch'] = trim((string)($_POST['branch'] ?? BRANCH));
    file_put_contents(CONFIG_FILE, json_encode($cfg, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    @chmod(CONFIG_FILE, 0600);
    header('Location: local-update.php');
    exit;
}

$repo   = $cfg['repo']   ?? REPO;
$branch = $cfg['branch'] ?? BRANCH;
$token  = $cfg['token']  ?? '';

// ---------------------------------------------------------------------------
//  گفتگو با گیت‌هاب
// ---------------------------------------------------------------------------
function gh(string $url, string $token, ?string $saveTo = null): array
{
    $ch = curl_init($url);
    $headers = ['User-Agent: Madar-Updater', 'Accept: application/vnd.github+json'];
    if ($token !== '') $headers[] = 'Authorization: Bearer ' . $token;
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT        => 120,
        CURLOPT_HTTPHEADER     => $headers,
    ]);
    if ($saveTo !== null) {
        $fh = fopen($saveTo, 'wb');
        curl_setopt($ch, CURLOPT_FILE, $fh);
    }
    curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err  = curl_error($ch);
    curl_close($ch);
    if (isset($fh)) fclose($fh);
    return ['code' => $code, 'error' => $err];
}

// ---------------------------------------------------------------------------
//  خواندن zip در حافظه (بدون نیاز به استخراج روی دیسک)
// ---------------------------------------------------------------------------
/**
 * @return array{0:string,1:array<string,string>}  [sha, map(path=>content)]
 */
function read_zip(string $zipPath): array
{
    $zip = new ZipArchive();
    if ($zip->open($zipPath) !== true) {
        throw new RuntimeException('zip باز نشد');
    }
    // پوشهٔ ریشه در zip:  <repo>-<branch>/
    $root = '';
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $n = $zip->getNameIndex($i);
        if ($n !== false && str_contains($n, '/')) {
            $root = substr($n, 0, strpos($n, '/') + 1);
            break;
        }
    }
    $files = [];
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $name = (string)$zip->getNameIndex($i);
        if ($root !== '' && str_starts_with($name, $root)) {
            $name = substr($name, strlen($root));
        }
        if ($name === '' || str_ends_with($name, '/')) continue;
        $files[$name] = (string)$zip->getFromIndex($i);
    }
    $zip->close();

    // sha را از API می‌گیریم، اینجا لازم نیست
    return ['', $files];
}

/** آیا این مسیر محافظت‌شده است؟ */
function is_protected(string $rel): bool
{
    $rel = ltrim(str_replace('\\', '/', $rel), '/');
    if (in_array($rel, GUARDED_FILES, true)) return true;
    foreach (GUARDED_DIRS as $d) {
        if ($rel === $d || str_starts_with($rel, $d . '/')) return true;
    }
    foreach (SKIP_DIRS as $d) {
        if ($rel === $d || str_starts_with($rel, $d . '/')) return true;
    }
    return false;
}

// ---------------------------------------------------------------------------
//  اجرای به‌روزرسانی
// ---------------------------------------------------------------------------
$log   = [];
$fatal = '';
$dry   = ($action === 'update' && isset($_POST['dry']));

if ($action === 'update') {
    try {
        // ۱) آخرین کامیت
        $r = gh("https://api.github.com/repos/$repo/commits/" . rawurlencode($branch), $token);
        if ($r['code'] !== 200) {
            throw new RuntimeException("گیت‌هاب پاسخ {$r['code']} داد. "
                . ($r['code'] === 404 ? 'نام ریپو یا شاخه غلط است، یا توکن دسترسی ندارد.' : '')
                . ($r['code'] === 401 ? 'توکن نامعتبر یا منقضی است.' : ''));
        }

        // ۲) دانلود zip
        $zipPath = tempnam(sys_get_temp_dir(), 'madar') . '.zip';
        $r = gh("https://api.github.com/repos/$repo/zipball/" . rawurlencode($branch), $token, $zipPath);
        if ($r['code'] !== 200 || !is_file($zipPath) || filesize($zipPath) < 1000) {
            throw new RuntimeException("دانلود بسته شکست خورد (HTTP {$r['code']}).");
        }

        [, $files] = read_zip($zipPath);
        @unlink($zipPath);

        if (!$files) throw new RuntimeException('بستهٔ دانلودشده خالی است.');

        // ۳) مقایسه با فایل‌های فعلی
        $new = [];
        $changed = [];
        $same = 0;
        $skipped = 0;

        foreach ($files as $rel => $content) {
            if (is_protected($rel)) { $skipped++; continue; }
            $abs = __DIR__ . '/' . $rel;
            if (!is_file($abs)) {
                $new[] = $rel;
            } elseif (md5_file($abs) !== md5($content)) {
                $changed[] = $rel;
            } else {
                $same++;
            }
        }

        $log[] = 'فایل‌های بسته: ' . count($files);
        $log[] = 'جدید: ' . count($new) . ' · تغییرکرده: ' . count($changed)
               . ' · یکسان: ' . $same . ' · محافظت‌شده: ' . $skipped;

        if (!$dry && ($new || $changed)) {
            // ۴) پشتیبان
            $stamp = date('Y-m-d_His');
            $bk = BACKUP_DIR . '/' . $stamp;
            foreach ($changed as $rel) {
                $src = __DIR__ . '/' . $rel;
                $dst = $bk . '/' . $rel;
                @mkdir(dirname($dst), 0775, true);
                @copy($src, $dst);
            }
            file_put_contents($bk . '/_manifest.json', json_encode([
                'date'     => date('c'),
                'new'      => $new,
                'changed'  => $changed,
                'commit'   => trim((string)($r['commit'] ?? '')),
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            $log[] = 'پشتیبان: _backup/' . $stamp . '/ (' . count($changed) . ' فایل)';

            // ۵) نوشتن
            $wrote = 0; $failed = 0;
            foreach (array_merge($new, $changed) as $rel) {
                $abs = __DIR__ . '/' . $rel;
                @mkdir(dirname($abs), 0775, true);
                if (@file_put_contents($abs, $files[$rel]) !== false) $wrote++;
                else $failed++;
            }
            $log[] = "✅ نوشته شد: $wrote" . ($failed ? " · ❌ شکست: $failed" : '');
            $cfg['last_run'] = date('c');
            $cfg['last_commit'] = trim((string)($r['commit'] ?? ''));
            file_put_contents(CONFIG_FILE, json_encode($cfg, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        } elseif ($dry) {
            $log[] = '⏸ پیش‌نمایش — هیچ فایلی نوشته نشد.';
        } else {
            $log[] = '✅ از قبل به‌روز است.';
        }
    } catch (Throwable $e) {
        $fatal = $e->getMessage();
    }
}
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>به‌روزرسان مَدار</title>
<style>
  :root{--bg:#0f1419;--card:#171d25;--line:#242c36;--txt:#e6edf3;--dim:#8b98a6;
        --gold:#d4a92e;--green:#2ea043;--red:#d6554a;--blue:#4a9fd6}
  *{box-sizing:border-box}
  body{margin:0;background:var(--bg);color:var(--txt);
       font:15px/1.8 system-ui,'Segoe UI',Tahoma,sans-serif;padding:28px}
  .wrap{max-width:760px;margin:0 auto}
  h1{font-size:22px;margin:0 0 4px}
  .sub{color:var(--dim);font-size:13px;margin-bottom:22px}
  .card{background:var(--card);border:1px solid var(--line);border-radius:12px;
        padding:20px;margin-bottom:16px}
  label{display:block;font-size:13px;color:var(--dim);margin-bottom:6px}
  input{width:100%;background:#0d1219;border:1px solid var(--line);color:var(--txt);
        border-radius:8px;padding:10px 12px;font:inherit;direction:ltr}
  .row{display:grid;grid-template-columns:1fr 1fr;gap:12px}
  .btn{display:inline-block;border:0;border-radius:9px;padding:12px 22px;font:inherit;
       font-weight:600;cursor:pointer;color:#111}
  .btn.main{background:var(--gold)}
  .btn.sec{background:#22303d;color:var(--txt)}
  .btn:disabled{opacity:.5;cursor:not-allowed}
  .log{background:#0d1219;border:1px solid var(--line);border-radius:8px;
       padding:14px;font-family:ui-monospace,monospace;font-size:13px;
       white-space:pre-wrap;direction:ltr;text-align:left;margin-top:14px}
  .ok{color:var(--green)} .bad{color:var(--red)} .warn{color:var(--gold)}
  .hint{font-size:12px;color:var(--dim);margin-top:10px;line-height:1.9}
  code{background:#0d1219;padding:1px 6px;border-radius:4px;direction:ltr;
       display:inline-block;font-size:12px}
  a{color:var(--blue)}
</style>
</head>
<body>
<div class="wrap">
  <h1>به‌روزرسان مَدار</h1>
  <div class="sub">
    ریپو: <code><?= htmlspecialchars($repo) ?></code>
    · شاخه: <code><?= htmlspecialchars($branch) ?></code>
    <?php if (!empty($cfg['last_run'])): ?>
      · آخرین اجرا: <code><?= htmlspecialchars((string)$cfg['last_run']) ?></code>
    <?php endif ?>
  </div>

  <?php if ($fatal): ?>
    <div class="card" style="border-color:var(--red)">
      <b class="bad">خطا</b>
      <div class="log" style="color:var(--red)"><?= htmlspecialchars($fatal) ?></div>
    </div>
  <?php endif ?>

  <?php if ($log): ?>
    <div class="card">
      <div class="log"><?= htmlspecialchars(implode("\n", $log)) ?></div>
    </div>
  <?php endif ?>

  <?php if ($token === '' && !isset($_GET['token'])): ?>
    <div class="card">
      <b>آماده است</b>
      <div class="hint">
        ریپو عمومی است، پس <b>هیچ توکنی لازم نیست</b>.
        پایین «به‌روزرسانی» را بزن.
      </div>
    </div>
  <?php elseif ($token === ''): ?>
    <div class="card">
      <b>توکن (اختیاری)</b>
      <div class="hint">
        فقط اگر ریپو خصوصی شد یا به محدودیت نرخ گیت‌هاب خوردی لازم است.
      </div>
      <div style="height:14px"></div>
      <form method="post">
        <input type="hidden" name="action" value="save">
        <label>توکن (ghp_…)</label>
        <input name="token" placeholder="ghp_xxxxxxxxxxxxxxxxxxxx" autocomplete="off" required>
        <div style="height:12px"></div>
        <div class="row">
          <div><label>ریپو</label><input name="repo" value="<?= htmlspecialchars($repo) ?>"></div>
          <div><label>شاخه</label><input name="branch" value="<?= htmlspecialchars($branch) ?>"></div>
        </div>
        <div style="height:16px"></div>
        <button class="btn main">ذخیرهٔ تنظیمات</button>
      </form>
      <div class="hint">
        توکن در <code>local-update.json</code> روی همین کامپیوتر ذخیره می‌شود و
        در گیت نیست. اگر این فایل را پاک کنی، دوباره همین فرم می‌آید.
      </div>
    </div>
  <?php endif ?>
  <?php if ($token !== '' || !isset($_GET['token'])): ?>
    <div class="card">
      <b>به‌روزرسانی</b>
      <div class="hint">
        اول پیش‌نمایش بگیر تا ببینی چه چیزی عوض می‌شود. پوشهٔ
        <code>config/</code>، <code>uploads/</code> و دیتابیس
        <b>هرگز</b> دست نمی‌خورند. نسخهٔ قبلی در <code>_backup/</code> می‌ماند.
      </div>
      <div style="height:16px"></div>
      <form method="post" style="display:inline">
        <input type="hidden" name="action" value="update">
        <input type="hidden" name="dry" value="1">
        <button class="btn sec">پیش‌نمایش</button>
      </form>
      <form method="post" style="display:inline"
            onsubmit="return confirm('فایل‌های اپ به‌روز شوند؟ نسخهٔ قبلی در _backup ذخیره می‌شود.')">
        <input type="hidden" name="action" value="update">
        <button class="btn main">به‌روزرسانی کن</button>
      </form>
      <div class="hint" style="margin-top:16px">
        <?php if ($token !== ''): ?>
          <a href="?reset=1" onclick="return confirm('توکن پاک شود؟')">پاک کردن توکن</a>
        <?php else: ?>
          <a href="?token=1">افزودن توکن (اختیاری)</a>
        <?php endif ?>
      </div>
    </div>
  <?php endif ?>

  <div class="card">
    <b>راه جایگزین (بدون این صفحه)</b>
    <div class="hint">
      اگر Git نصب داری، ساده‌تر از همه:
      <div class="log">cd مسیرِ‌مَدار
git fetch origin
git checkout origin/<?= htmlspecialchars($branch) ?> -- .
</div>
      این هم فایل‌ها را می‌آورد، ولی پشتیبان خودکار ندارد.
    </div>
  </div>
</div>
<?php
if (isset($_GET['reset'])) {
    unset($cfg['token']);
    file_put_contents(CONFIG_FILE, json_encode($cfg, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    header('Location: local-update.php');
    exit;
}
?>
</body>
</html>
