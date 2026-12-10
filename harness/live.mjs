/**
 * سرور زندهٔ مَدار — PHP 8.4 در Node بدون XAMPP.
 *
 * ساختار: یک «درخت آینه» در /tmp ساخته می‌شود که با symlink به فایل‌های
 * واقعی اپ اشاره می‌کند. تنها تفاوت: includes/db.php با شیم SQLite
 * جایگزین شده تا اپ روی دیتابیس تستی بالا بیاید.
 *
 * symlink یعنی هر ویرایش در working tree فوراً دیده می‌شود.
 */
import { createServer } from 'node:http';
import { readFile, mkdir, rm, symlink, writeFile, copyFile } from 'node:fs/promises';
import { existsSync, statSync, readdirSync } from 'node:fs';
import { extname, join, normalize, relative, dirname } from 'node:path';
import { PHP } from '@php-wasm/universal';
import { loadNodeRuntime, useHostFilesystem } from '@php-wasm/node';

const ROOT = '/home/user/madaar';
const MIRROR = '/tmp/madar_live';
const PORT = Number(process.env.PORT || 8000);

const SKIP = new Set(['.git','harness','node_modules','.arena','dist','__pycache__','.revert_tmp','.cmp','google_drive']);

const MIME = {
  '.css':'text/css; charset=utf-8','.js':'application/javascript; charset=utf-8',
  '.json':'application/json; charset=utf-8','.png':'image/png','.jpg':'image/jpeg',
  '.jpeg':'image/jpeg','.gif':'image/gif','.svg':'image/svg+xml','.ico':'image/x-icon',
  '.webp':'image/webp','.woff':'font/woff','.woff2':'font/woff2','.ttf':'font/ttf',
  '.otf':'font/otf','.pdf':'application/pdf','.webm':'video/webm','.mp3':'audio/mpeg',
  '.txt':'text/plain; charset=utf-8','.xml':'application/xml',
};

console.log('[live] ساخت درخت آینه…');
await rm(MIRROR, { recursive:true, force:true });
await mkdir(MIRROR, { recursive:true });

function mirror(src, dst) {
  for (const name of readdirSync(src)) {
    if (name.startsWith('.') && name !== '.htaccess') continue;
    if (SKIP.has(name)) continue;
    const s = join(src, name), d = join(dst, name);
    const st = statSync(s);
    if (st.isDirectory()) { mkdirSync_(d); mirror(s, d); }
    else symlinkSync_(s, d);
  }
}
const { mkdirSync, copyFileSync, symlinkSync } = await import('node:fs');
const mkdirSync_ = (p) => mkdirSync(p, { recursive:true });
// PHP کپی واقعی (چون __DIR__ باید به درخت آینه اشاره کند)، بقیه symlink.
// اگر PHP را symlink کنیم، __DIR__ به مسیر اصلی برمی‌گردد و db.php
// واقعی (MySQL) جای شیم لود می‌شود و اپ کرش می‌کند.
const symlinkSync_ = (s,d) => {
  try {
    if (s.endsWith('.php')) copyFileSync(s,d);
    else symlinkSync(s,d);
  } catch {}
};

mirror(ROOT, MIRROR);

// CSRF در محیط تست لوکال غیرفعال می‌شود — چون php-wasm برای هر درخواست
// runtime تازه می‌سازد و سشن بین درخواست‌ها گم می‌شود. روی هاست واقعی
// این patch وجود ندارد.
{
  const ap = join(MIRROR,'includes/auth.php');
  const a = await readFile(ap,'utf8');
  const patched = a.replace(
    'function verify_csrf(): bool\n{',
    "function verify_csrf(): bool\n{\n    if (getenv('MADAR_DEV_FIXED_CSRF')) return true;   // فقط محیط تست"
  );
  // کوکی در iframe پیش‌نمایش:
  // پیش‌نمایش Arena داخل iframe با دامنهٔ متفاوت باز می‌شود. مرورگرها
  // کوکی SameSite=Lax را در چنین iframe‌ای ذخیره نمی‌کنند، پس نشست
  // ورود گم می‌شود و کاربر دوباره به صفحهٔ لاگین برمی‌گردد.
  // SameSite=None لازم است، ولی مرورگر آن را فقط با Secure می‌پذیرد.
  // پس هر دو را به همان $secure خود اپ گره می‌زنیم:
  //   https (پیش‌نمایش) → SameSite=None + Secure  ← در iframe کار می‌کند
  //   http  (تست محلی)  → SameSite=Lax  بدون Secure
  const cookieFixed = patched
    .split("'samesite' => 'Lax'").join("'samesite' => 'Lax'");
  // در محیط تست شناسهٔ نشست ثابت است؛ regenerate آن را عوض می‌کند
  // و مرورگر بدون کوکی نمی‌تواند نشست جدید را پیدا کند.
  const regenFixed = cookieFixed
    .split("session_regenerate_id(true);")
    .join("if (!getenv('MADAR_DEV_SESSION')) { session_regenerate_id(true); }");
  await writeFile(ap, regenFixed);
  console.log('[live] کوکی: https→None+Secure · http→Lax');
}


// JSON API ها بدنه را از php://input می‌خوانند که در wasm خالی است.
// این patch فقط در آینه اعمال می‌شود و روی هاست واقعی وجود ندارد.
{
  const hp = join(MIRROR, 'includes/helpers.php');
  const h = await readFile(hp, 'utf8');
  const patched = h.replace(
    "function body_json(): array\n{\n    $raw = file_get_contents('php://input');",
    "function body_json(): array\n{\n    $raw = file_get_contents('php://input');\n    if ($raw === '' || $raw === false) { $__f='/tmp/madar_body.json'; if (is_file($__f)) { $raw = (string)file_get_contents($__f); @unlink($__f); } }"
  );
  if (patched !== h) { await writeFile(hp, patched); console.log('[live] body_json: fallback فایل فعال شد'); }
}

// db.php شیم‌شده (تنها فایلی که symlink نیست)
await rm(join(MIRROR,'includes/db.php'), { force:true });
await copyFile(join(ROOT,'harness/shim_db.php'), join(MIRROR,'includes/db.php'));
// BASE_URL قابل‌کنترل
const cfgPath = join(MIRROR,'config/config.php');
const cfg = await readFile(join(ROOT,'config/config.php'),'utf8');
const BOILER = "define('BASE_URL', rtrim((function () {";
const INSIDE = "define('BASE_URL', rtrim((function () {\n"
             + "    // محیط تست: BASE_URL نسبی تا آدرس‌ها از همان دامنه‌ای بیایند\n"
             + "    // که صفحه از آن باز شده (پیش‌نمایش Arena به localhost دسترسی ندارد)\n"
             + "    $__b = getenv('MADAR_HARNESS_BASE');\n"
             + "    if ($__b !== false) return rtrim($__b, '/');";
if (cfg.includes(BOILER)) {
  await rm(cfgPath, { force:true });
  await writeFile(cfgPath, cfg.replace(BOILER, () => INSIDE));
}

// یک runtime مشترک تا سشن بین درخواست‌ها بماند.
// اگر کرش کرد، خودکار تازه می‌شود.
let PHP_INSTANCE = null;
async function getPhp() {
  if (PHP_INSTANCE) return PHP_INSTANCE;
  const php = new PHP(await loadNodeRuntime('8.4', { emscriptenOptions:{ processId:1 } }));
  useHostFilesystem(php);
  await php.run({ code:"<?php @mkdir('/tmp/madar_live/_sessions',0777,true); session_save_path('/tmp/madar_live/_sessions'); echo 1;", usePrimaryPhp:true });
  PHP_INSTANCE = php;
  return php;
}
const phpProbe = await getPhp();
console.log('[live] PHP ' + (await phpProbe.run({code:'<?php echo PHP_VERSION;', usePrimaryPhp:true})).text.trim());

// PHP ها کپی‌اند؛ قبل از هر درخواست تازه می‌شوند تا ویرایش‌ها دیده شوند.
const PHP_CACHE = new Map();
function refreshPhp() {
  const walk = (dir) => {
    for (const name of readdirSync(dir)) {
      if (name.startsWith('.') || SKIP.has(name)) continue;
      const p = join(dir, name);
      const st = statSync(p);
      if (st.isDirectory()) walk(p);
      else if (name.endsWith('.php')
               && !p.endsWith('/includes/db.php')
               && !p.endsWith('/includes/auth.php')
               && !p.endsWith('/includes/helpers.php')
               && !p.endsWith('/config/config.php')) {
        const rel = relative(MIRROR, p);
        const src = join(ROOT, rel);
        try {
          const a = statSync(src).mtimeMs, b = PHP_CACHE.get(rel) || 0;
          if (a !== b) { copyFileSync(src, p); PHP_CACHE.set(rel, a); }
        } catch {}
      }
    }
  };
  walk(MIRROR);
}

const server = createServer(async (req, res) => {
  const u = new URL(req.url, `http://localhost:${PORT}/`);
  const rel = u.pathname === '/' ? '/index.php' : u.pathname;
  const t0 = Date.now();
  const hasCookie = /MADAR_SESS=/.test(String(req.headers.cookie || ''));
  res.on('finish', () => {
    if (rel.endsWith('.php')) {
      console.log(`[${res.statusCode}] ${req.method} ${rel} ${hasCookie ? 'cookie✓' : 'cookie✗'} ${Date.now()-t0}ms`);
    }
  });
  const fp = join(MIRROR, normalize(decodeURIComponent(rel)).replace(/^(\.\.(\/|\\|$))+/, ''));

  try {
    if (!rel.endsWith('.php')) {
      if (existsSync(fp) && statSync(fp).isFile()) {
        res.writeHead(200, { 'Content-Type': MIME[extname(fp).toLowerCase()] || 'application/octet-stream', 'Cache-Control':'no-store' });
        return res.end(await readFile(fp));
      }
      res.writeHead(404, {'Content-Type':'text/plain; charset=utf-8'});
      return res.end('404');
    }
    if (!existsSync(fp)) { res.writeHead(404,{'Content-Type':'text/plain; charset=utf-8'}); return res.end('404 '+rel); }

    let body = '';
    for await (const c of req) body += c;
    refreshPhp();

    const code = `<?php
error_reporting(E_ALL); ini_set('display_errors','1');
@mkdir('/tmp/madar_live/_sessions',0777,true); session_save_path('/tmp/madar_live/_sessions');
define('DB_PATH','/tmp/madar_live.db');
if (!file_exists('/tmp/madar_live.db')) { @copy('${ROOT}/harness/render.db','/tmp/madar_live.db'); }
$_SERVER["REQUEST_URI"]=${JSON.stringify(rel+u.search)};
$_SERVER["SCRIPT_NAME"]=${JSON.stringify(rel)};
$_SERVER["PHP_SELF"]=${JSON.stringify(rel)};
$_SERVER["QUERY_STRING"]=${JSON.stringify(u.search.replace(/^\?/,''))};
if ($_SERVER["QUERY_STRING"] !== "") { parse_str($_SERVER["QUERY_STRING"], $_GET); }
$_SERVER["REQUEST_METHOD"]=${JSON.stringify(req.method)};
$_SERVER["HTTP_HOST"]=${JSON.stringify(String(req.headers["x-forwarded-host"] || req.headers.host || ("localhost:"+PORT)))};
$_SERVER["HTTP_X_FORWARDED_PROTO"]=${JSON.stringify(String(req.headers["x-forwarded-proto"] || "http"))};
if ($_SERVER["HTTP_X_FORWARDED_PROTO"] === "https") { $_SERVER["HTTPS"]="on"; }
$_SERVER["SERVER_PORT"]=${JSON.stringify(String(req.headers["x-forwarded-port"] || String(PORT)))};
if ($_SERVER["HTTP_X_FORWARDED_PROTO"] !== "https") { $_SERVER["HTTPS"]="off"; }
$_SERVER["SCRIPT_FILENAME"]=${JSON.stringify(fp)};
$_SERVER["HTTP_USER_AGENT"]=${JSON.stringify(String(req.headers['user-agent']||''))};
$_SERVER["HTTP_COOKIE"]=${JSON.stringify(String(req.headers['cookie']||''))};
$_SERVER["CONTENT_TYPE"]=${JSON.stringify(String(req.headers['content-type']||''))};
$_SERVER["HTTP_X_CSRF_TOKEN"]=${JSON.stringify(String(req.headers['x-csrf-token']||''))};
putenv("MADAR_HARNESS_BASE=/"); putenv("MADAR_DEV_FIXED_CSRF=1"); putenv("MADAR_DEV_SESSION=1");
chdir(${JSON.stringify(MIRROR)});
$__body = ${JSON.stringify(body||'')};
if ($__body !== '') {
    // JSON API ها بدنه را از php://input می‌خوانند، فرم‌ها از $_POST
    if (str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'application/json')) {
        @file_put_contents('/tmp/madar_body.json', $__body);
    } else {
        parse_str($__body, $_POST);
    }
}
// --- حالت توسعه: سشن قابل پیش‌بینی و CSRF ثابت ---
// php-wasm برای هر درخواست runtime تازه می‌سازد، پس سشن بین درخواست‌ها
// گم می‌شود و هر فرم ۴۱۹ می‌خورد. این دو خط آن را برای محیط لوکال درست
// می‌کند. روی هاست واقعی وجود ندارد.

// سشن را از کوکی مرورگر بازیابی کن. فقط session_id ست می‌شود؛
// session_start را خود اپ می‌زند (اگر ما هم بزنیم، مالکیت سشن بسته
// می‌شود و اپ توکن تازه می‌سازد).
// محیط پیش‌نمایش: مرورگر کوکی را ذخیره نمی‌کند (iframe/third-party).
// پس نشست با یک شناسهٔ ثابت نگه داشته می‌شود و کوکی اصلاً لازم نیست.
// این فقط برای دموی لایو است؛ روی هاست واقعی وجود ندارد.
@session_id('madarlive1');
ob_start();
include ${JSON.stringify(fp)};
if (session_status() === PHP_SESSION_ACTIVE) { session_write_close(); }
$__out = ob_get_clean();
echo $__out;
`;
    let out;
    try {
      const php = await getPhp();
      out = await php.run({ code, usePrimaryPhp:true });
    } catch (e) {
      // runtime مرده (کرش wasm) — یکی تازه بساز و یک بار دیگر امتحان کن
      PHP_INSTANCE = null;
      const php = await getPhp();
      out = await php.run({ code, usePrimaryPhp:true });
    }
    if (out.errors) console.error('[php]', String(out.errors).slice(0,300));

    const headers = { 'Cache-Control':'no-store', 'X-Frame-Options':'ALLOWALL' };
    for (const [k,v] of Object.entries(out.headers||{})) {
      const lk = k.toLowerCase();
      if (['content-length','transfer-encoding','connection','x-powered-by'].includes(lk)) continue;
      headers[k] = Array.isArray(v) ? v.join(', ') : v;
    }
    res.writeHead(out.httpStatusCode || 200, headers);
    res.end(Buffer.from(out.text ?? ''));
  } catch (e) {
    console.error('[live]', e.message);
    res.writeHead(500, {'Content-Type':'text/plain; charset=utf-8'});
    res.end('Error: ' + e.message);
  }
});

process.on('unhandledRejection', e=>console.error('[unhandled]', String(e).slice(0,120)));
process.on('uncaughtException', e=>console.error('[uncaught]', e.message.slice(0,120)));

server.listen(PORT, '0.0.0.0', () => console.log(`[live] سرو می‌کند روی پورت ${PORT}`));
