// Render in-repo PHP pages to static HTML via php-wasm + the SQLite fixture.
// usage: node render.mjs '[{"page":"admin/students.php","uid":1,"name":"students","qs":""}]'
import { PHP } from '@php-wasm/universal';
import { loadNodeRuntime, useHostFilesystem } from '@php-wasm/node';
import fs from 'node:fs';
import path from 'node:path';

const repo = '/home/user/madaar';
const app = '/tmp/app_render';
const out = path.join(app, 'out');
const base = 'file://' + app;
const dbSrc = path.join(repo, 'harness/render.db');
fs.mkdirSync(out, { recursive: true });

const jobs = JSON.parse(process.argv[2] || '[]');
for (const j of jobs) {
  const php = new PHP(await loadNodeRuntime('8.4', { emscriptenOptions: { processId: 1 } }));
  useHostFilesystem(php);
  const qs = j.qs || '';
  const code = `<?php
error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors','0');
@mkdir('/tmp/sess', 0777, true);
session_save_path('/tmp/sess');
@copy('${dbSrc}', '/tmp/render.db');
define('DB_PATH', '/tmp/render.db');
// $_SERVER + BASE_URL must be in place BEFORE config.php is evaluated
$_SERVER["REQUEST_URI"] = "/${j.page}?${qs}";
$_SERVER["SCRIPT_NAME"] = "/${j.page}";
$_SERVER["PHP_SELF"] = "/${j.page}";
$_SERVER["QUERY_STRING"] = "${qs}";
$_SERVER["REQUEST_METHOD"] = "GET";
$_SERVER["HTTP_HOST"] = "localhost";
$_SERVER["SERVER_NAME"] = "localhost";
$_SERVER["HTTPS"] = "off";
$_SERVER["SERVER_PORT"] = "80";
$_SERVER["HTTP_X_FORWARDED_PROTO"] = "https";
$_SERVER["SCRIPT_FILENAME"] = "${app}/${j.page}";
putenv("MADAR_HARNESS_BASE=${base}");
parse_str("${qs}", $_GET);
chdir("${app}");
require "${app}/includes/auth.php";
boot_session();
$_SESSION["uid"] = ${j.uid};
$_SESSION["_init"] = time();
ob_start();
register_shutdown_function(function () {
    $h = '';
    while (ob_get_level() > 0) { $h = (string)ob_get_clean() . $h; }
    $h = preg_replace('#<br />\\s*<b>(Warning|Notice|Deprecated)</b>:.*?<br />#s', '', $h);
    @file_put_contents("${out}/${j.name}.html", $h);
});
try { include "${app}/${j.page}"; }
catch (Throwable $e) { echo "<!--ERR: " . $e->getMessage() . " @ " . basename($e->getFile()) . ":" . $e->getLine() . " -->"; }
`;
  const r = await php.run({ code });
  if (r.errors && /Fatal|Uncaught/.test(String(r.errors))) console.log('ERR', j.name, String(r.errors).slice(0, 260));
  const f = path.join(out, j.name + '.html');
  if (fs.existsSync(f)) {
    const s = fs.readFileSync(f, 'utf8');
    const err = s.match(/<!--ERR: [^>]{0,200}/);
    console.log(`OK ${j.name} ${s.length}${err ? '  ' + err[0] : ''}`);
  } else console.log('MISS', j.name);
}
process.exit(0);
