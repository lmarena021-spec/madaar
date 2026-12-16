/**
 * مَدار — اجرای محلی روی لپ‌تاپ خودت
 * -----------------------------------------------------------------
 * فقط Node لازم است. نه XAMPP، نه MySQL، نه PHP.
 * PHP 8.4 به‌صورت WebAssembly داخل Node اجرا می‌شود.
 *
 *   npm install      ← یک‌بار
 *   npm start        ← هر بار
 *   آدرس: http://localhost:3000
 *
 * فایل‌ها همان‌جا در همین پوشه‌اند و مستقیم ویرایش می‌شوند.
 * پورت را با PORT=8080 npm start هم می‌توانی عوض کنی.
 */
import { createServer } from 'node:http';
import { readFile, mkdir, rm, symlink, writeFile, copyFile } from 'node:fs/promises';
import { existsSync, statSync, readdirSync } from 'node:fs';
import { extname, join, normalize, dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import { tmpdir } from 'node:os';
import { randomUUID } from 'node:crypto';
import { PHP } from '@php-wasm/universal';
import { loadNodeRuntime, useHostFilesystem } from '@php-wasm/node';

// ریشهٔ اپ یک سطح بالاتر از local/ است
const HERE   = dirname(fileURLToPath(import.meta.url));
const ROOT   = resolve(HERE, '..');
const MIRROR = join(tmpdir(), 'madar_local');
const PORT   = Number(process.env.PORT || 3000);
const SKIP   = new Set(['.git', 'node_modules', 'harness', '.arena', 'dist', '__pycache__']);

const MIME = {
  '.css': 'text/css; charset=utf-8', '.js': 'application/javascript; charset=utf-8',
  '.json': 'application/json; charset=utf-8', '.png': 'image/png', '.jpg': 'image/jpeg',
  '.jpeg': 'image/jpeg', '.gif': 'image/gif', '.svg': 'image/svg+xml', '.ico': 'image/x-icon',
  '.webp': 'image/webp', '.woff': 'font/woff', '.woff2': 'font/woff2', '.ttf': 'font/ttf',
  '.otf': 'font/otf', '.pdf': 'application/pdf', '.webm': 'video/webm', '.mp3': 'audio/mpeg',
  '.txt': 'text/plain; charset=utf-8', '.xml': 'application/xml',
};

// ---------------------------------------------------------------------------
// درخت آینه: فایل‌های PHP کپی می‌شوند (تا __DIR__ درست باشد)، بقیه symlink
// ---------------------------------------------------------------------------
await rm(MIRROR, { recursive: true, force: true });
await mkdir(MIRROR, { recursive: true });

function mirror(src, dst) {
  for (const name of readdirSync(src)) {
    if (name.startsWith('.') && name !== '.htaccess') continue;
    if (SKIP.has(name)) continue;
    const s = join(src, name), d = join(dst, name);
    if (statSync(s).isDirectory()) {
      mkdir(d, { recursive: true }).then(() => mirror(s, d));
    } else if (name.endsWith('.php')) {
      copyFile(s, d).catch(() => {});
    } else {
      symlink(s, d).catch(() => {});
    }
  }
}
mirror(ROOT, MIRROR);
await new Promise(r => setTimeout(r, 300));

// ---------------------------------------------------------------------------
// پچ‌های محیط محلی
// ---------------------------------------------------------------------------
await mkdir(join(MIRROR, 'includes'), { recursive: true });

// db.php → شیم SQLite
await rm(join(MIRROR, 'includes/db.php'), { force: true });
await copyFile(join(HERE, 'shim_db.php'), join(MIRROR, 'includes/db.php'));

// auth.php → CSRF آزاد + کوکی Lax (روی localhost مشکل iframe نداریم)
{
  const p = join(MIRROR, 'includes/auth.php');
  const a = await readFile(p, 'utf8');
  await writeFile(p, a
    .replace('function verify_csrf(): bool\n{',
             "function verify_csrf(): bool\n{\n    if (getenv('MADAR_LOCAL')) return true;")
    .split('session_regenerate_id(true);')
    .join("if (!getenv('MADAR_LOCAL')) { session_regenerate_id(true); }")
    .split("'samesite' => 'Lax'")
    .join("'samesite' => (strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https' ? 'None' : 'Lax')"));
}

// بدنهٔ JSON در PHP-WASM از php://input در دسترس نیست؛ برای APIها از فایل موقتِ همین درخواست استفاده می‌کنیم.
{
  const p = join(MIRROR, 'includes/helpers.php');
  const h = await readFile(p, 'utf8');
  const from = "function body_json(): array\n{\n    $raw = file_get_contents('php://input');";
  const to = "function body_json(): array\n{\n    $raw = file_get_contents('php://input');\n    if (($raw === '' || $raw === false) && ($__f = getenv('MADAR_LOCAL_BODY_FILE')) && is_file($__f)) { $raw = (string)file_get_contents($__f); @unlink($__f); }";
  if (h.includes(from)) await writeFile(p, h.replace(from, to));
}

// BASE_URL نسبی
{
  const p = join(MIRROR, 'config/config.php');
  const cfg = await readFile(p, 'utf8');
  const BOILER = "define('BASE_URL', rtrim((function () {";
  const INSIDE = BOILER + "\n    if (getenv('MADAR_LOCAL')) return '';";
  if (cfg.includes(BOILER)) await writeFile(p, cfg.replace(BOILER, () => INSIDE));
}

// ---------------------------------------------------------------------------
// PHP runtime
// ---------------------------------------------------------------------------
let PHP_INSTANCE = null;
async function getPhp() {
  if (PHP_INSTANCE) return PHP_INSTANCE;
  const php = new PHP(await loadNodeRuntime('8.4', { emscriptenOptions: { processId: 1 } }));
  useHostFilesystem(php);
  await php.run({ code: `<?php @mkdir('${MIRROR}/_sessions',0777,true); session_save_path('${MIRROR}/_sessions'); echo 1;`, usePrimaryPhp: true });
  PHP_INSTANCE = php;
  return php;
}
const probe = await getPhp();
console.log('[madar] PHP ' + (await probe.run({ code: '<?php echo PHP_VERSION;', usePrimaryPhp: true })).text.trim());

// ---------------------------------------------------------------------------
// سرور
// ---------------------------------------------------------------------------
const server = createServer(async (req, res) => {
  const u = new URL(req.url, `http://localhost:${PORT}/`);
  const rel = u.pathname === '/' ? '/index.php' : u.pathname;
  const fp = join(MIRROR, normalize(decodeURIComponent(rel)).replace(/^(\.\.(\/|\\|$))+/, ''));

  try {
    // فایل‌های ایستا
    if (!rel.endsWith('.php')) {
      if (existsSync(fp) && statSync(fp).isFile()) {
        res.writeHead(200, { 'Content-Type': MIME[extname(fp).toLowerCase()] || 'application/octet-stream', 'Cache-Control': 'no-store' });
        return res.end(await readFile(fp));
      }
      res.writeHead(404, { 'Content-Type': 'text/plain; charset=utf-8' });
      return res.end('404');
    }
    if (!existsSync(fp)) {
      res.writeHead(404, { 'Content-Type': 'text/plain; charset=utf-8' });
      return res.end('404 ' + rel);
    }

    let body = '';
    for await (const c of req) body += c;
    const contentType = String(req.headers['content-type'] || '');
    const bodyFile = join(tmpdir(), `madar_local_body_${randomUUID()}.json`);

    // PHP تازه از منبع، تا ویرایش‌ها فوری دیده شوند
    copyFile(join(ROOT, rel), fp).catch(() => {});
    if (body && contentType.toLowerCase().includes('application/json')) await writeFile(bodyFile, body);

    const code = `<?php
error_reporting(E_ALL); ini_set('display_errors','1');
@mkdir('${MIRROR}/_sessions',0777,true); session_save_path('${MIRROR}/_sessions');
define('DB_PATH','${MIRROR}/madar.db');
define('HERE_SEED', ${JSON.stringify(join(HERE, 'seed.db'))});
if (!file_exists('${MIRROR}/madar.db')) { @copy(HERE_SEED, '${MIRROR}/madar.db'); }
$_SERVER["HTTP_COOKIE"]=${JSON.stringify(String(req.headers['cookie'] || ''))};
if (preg_match('/(?:^|;\\s*)MADAR_SESS=([^;]+)/', $_SERVER["HTTP_COOKIE"], $__sessionMatch)) {
  @session_id(rawurldecode($__sessionMatch[1]));
} else {
  @session_id('');
}
$_SERVER["REQUEST_URI"]=${JSON.stringify(rel + u.search)};
$_SERVER["SCRIPT_NAME"]=${JSON.stringify(rel)};
$_SERVER["PHP_SELF"]=${JSON.stringify(rel)};
$_SERVER["QUERY_STRING"]=${JSON.stringify(u.search.replace(/^\?/, ''))};
parse_str($_SERVER["QUERY_STRING"], $_GET);
$_SERVER["REQUEST_METHOD"]=${JSON.stringify(req.method)};
$_SERVER["CONTENT_TYPE"]=${JSON.stringify(contentType)};
$_SERVER["HTTP_HOST"]=${JSON.stringify(String(req.headers['x-forwarded-host'] || req.headers.host || ('localhost:' + PORT)))};
$_SERVER["SERVER_PORT"]="${PORT}";
$_SERVER["HTTP_X_FORWARDED_PROTO"]=${JSON.stringify(String(req.headers['x-forwarded-proto'] || ''))};
$_SERVER["HTTPS"]="off";
$_SERVER["SCRIPT_FILENAME"]=${JSON.stringify(fp)};
$_SERVER["HTTP_USER_AGENT"]=${JSON.stringify(String(req.headers['user-agent'] || ''))};
putenv("MADAR_LOCAL=1");
putenv("MADAR_LOCAL_BODY_FILE=${bodyFile}");
chdir(${JSON.stringify(MIRROR)});
if (${JSON.stringify(body || '')} !== '' && stripos(${JSON.stringify(contentType)}, 'application/json') === false) parse_str(${JSON.stringify(body || '')}, $_POST);
ob_start();
include ${JSON.stringify(fp)};
if (session_status() === PHP_SESSION_ACTIVE) { session_write_close(); }
$__o = ob_get_clean(); echo $__o;
`;
    let out;
    try {
      out = await (await getPhp()).run({ code, usePrimaryPhp: true });
    } catch {
      PHP_INSTANCE = null;
      out = await (await getPhp()).run({ code, usePrimaryPhp: true });
    }

    const headers = { 'Cache-Control': 'no-store' };
    for (const [k, v] of Object.entries(out.headers || {})) {
      const lk = k.toLowerCase();
      if (['content-length', 'transfer-encoding', 'connection', 'x-powered-by'].includes(lk)) continue;
      headers[k] = Array.isArray(v) ? v.join(', ') : v;
    }
    res.writeHead(out.httpStatusCode || 200, headers);
    res.end(Buffer.from(out.text ?? ''));
  } catch (e) {
    console.error('[madar]', e.message);
    res.writeHead(500, { 'Content-Type': 'text/plain; charset=utf-8' });
    res.end('Error: ' + e.message);
  }
});

process.on('uncaughtException', e => console.error('[uncaught]', String(e.message).slice(0, 200)));

server.listen(PORT, '0.0.0.0', () => {
  console.log('');
  console.log('  ✔ مَدار اجرا شد →  http://localhost:' + PORT);
  console.log('');
  console.log('    ادمین:      sajjad_sayyadi  /  demo1234');
  console.log('    دانش‌آموز:  sara.mohammadi  /  demo1234');
  console.log('');
});
