<?php
/**
 * DEV-ONLY PDO shim: lets the app run against SQLite fixtures inside php-wasm.
 * Never loaded by the app itself — the render harness swaps includes/db.php for this.
 */
if (!defined('DB_PATH')) define('DB_PATH', '/tmp/render.db');

function _hx_dialect(string $q): string
{
    $q = preg_replace('/`/', '"', $q);
    $q = preg_replace('/GROUP_CONCAT\(\s*([^,)]+?)\s+SEPARATOR\s+[\'"]([^\'"]*)[\'"]\s*\)/i', "GROUP_CONCAT($1, '$2')", $q);
    // ON UPDATE CURRENT_TIMESTAMP باید قبل از DATETIME/CURRENT_TIMESTAMP حذف شود
    $q = preg_replace('/\s+ON\s+UPDATE\s+CURRENT_TIMESTAMP(\(\d*\))?/i', '', $q);
    $q = preg_replace('/\bDEFAULT\s+CURRENT_TIMESTAMP(\(\d*\))?/i', 'DEFAULT CURRENT_TIMESTAMP', $q);
    $q = preg_replace('/\bNOW\(\)/i', "datetime('now')", $q);
    $q = preg_replace('/\bUNIQUE\s+KEY\s+\w+\s*\(([^)]*)\)/i', 'UNIQUE ($1)', $q);
    // KEY/INDEX درون CREATE TABLE برای SQLite معنا ندارد — با کامای قبلی حذف شود
    $q = preg_replace('/,\s*\b(KEY|INDEX)\s+\w+\s*\([^)]*\)/i', '', $q);
    $q = preg_replace('/\b(KEY|INDEX)\s+\w+\s*\([^)]*\)\s*,?/i', '', $q);
    $q = preg_replace('/\bPRIMARY\s+KEY\s*\(([^)]*)\)/i', 'PRIMARY KEY ($1)', $q);
    $q = preg_replace('/\bCURDATE\(\)/i', "date('now')", $q);
    $q = preg_replace('/\bIFNULL\(/i', 'COALESCE(', $q);
    // MySQL-only syntaxes that SQLite rejects outright
    $q = preg_replace('/\bAFTER\s+\w+/i', '', $q);
    $q = preg_replace('/\bENUM\s*\([^)]*\)/i', 'TEXT', $q);
    $q = preg_replace('/\bTINYINT(\s+UNSIGNED)?/i', 'INTEGER', $q);
    $q = preg_replace('/\bDATETIME\b/i', 'TEXT', $q);
    $q = preg_replace('/\bENGINE\s*=\s*\w+/i', '', $q);
    $q = preg_replace('/\bDEFAULT\s+CHARSET\s*=\s*\w+/i', '', $q);
    $q = preg_replace('/\bCOLLATE\s*=\s*\w+/i', '', $q);
    $q = preg_replace('/\bCOLLATE\s+\w+/i', '', $q);
    $q = preg_replace('/\bUNSIGNED\b/i', '', $q);
    // SQLite accepts AUTOINCREMENT only on INTEGER PRIMARY KEY. Turn the usual
    // `id INT UNSIGNED NOT NULL AUTO_INCREMENT` into an INTEGER PRIMARY KEY.
    $q = preg_replace('/\bINT\s+UNSIGNED\s+NOT\s+NULL\s+AUTO_INCREMENT\b/i', 'INTEGER PRIMARY KEY AUTOINCREMENT', $q);
    $q = preg_replace('/\bINT\s+NOT\s+NULL\s+AUTO_INCREMENT\b/i', 'INTEGER PRIMARY KEY AUTOINCREMENT', $q);
    $q = preg_replace('/\bINT\s+UNSIGNED\s+AUTO_INCREMENT\b/i', 'INTEGER PRIMARY KEY AUTOINCREMENT', $q);
    $q = preg_replace('/\b[A-Z]+\s+UNSIGNED\s+NOT\s+NULL\s+AUTO_INCREMENT\b/i', 'INTEGER PRIMARY KEY AUTOINCREMENT', $q);
    // اگر ستون id به INTEGER PRIMARY KEY AUTOINCREMENT تبدیل شد،
    // PRIMARY KEY (id) جدول باید حذف شود وگرنه SQLite دو PK می‌بیند
    $hasAutoPk = (bool)preg_match('/INTEGER\s+PRIMARY\s+KEY/i', $q);
    if ($hasAutoPk) {
        $q = preg_replace('/,\s*PRIMARY\s+KEY\s*\([^)]*\)/i', '', $q);
    }
    // AUTOINCREMENT را نگه می‌داریم (SQLite قبولش می‌کند روی INTEGER PRIMARY KEY)
    $q = preg_replace('/AUTO_INCREMENT(?!\w)/i', '', $q);
    $q = preg_replace('/\bINT\s*\(\s*\d+\s*\)/i', 'INTEGER', $q);
    // GREATEST/LEAST -> MAX/MIN (scalar in SQLite)
    $q = preg_replace('/\bGREATEST\s*\(/i', 'MAX(', $q);
    $q = preg_replace('/\bLEAST\s*\(/i', 'MIN(', $q);
    // DATE_ADD(x, INTERVAL n DAY) -> date(x, '+n day')
    $q = preg_replace("/DATE_ADD\s*\(\s*(.+?)\s*,\s*INTERVAL\s+(.+?)\s+DAY\s*\)/i", "date($1, '+' || ($2) || ' day')", $q);
    $q = preg_replace("/DATE_SUB\s*\(\s*(.+?)\s*,\s*INTERVAL\s+(.+?)\s+DAY\s*\)/i", "date($1, '-' || ($2) || ' day')", $q);
    $q = preg_replace('/\bDATEDIFF\s*\(\s*(.+?)\s*,\s*(.+?)\s*\)/i', "(julianday($1) - julianday($2))", $q);
    // FIELD(a,'x',"y") -> CASE a WHEN 'x' THEN 1 WHEN "y" THEN 2 ELSE 99 END
    $q = preg_replace_callback('/\bFIELD\s*\(\s*([^,()]+?)\s*,((?:\s*["\'][^"\']*["\']\s*,?)+)\s*\)/i', function ($m) {
        preg_match_all('/["\']([^"\']*)["\']/', $m[2], $mm);
        $out = 'CASE ' . $m[1];
        foreach ($mm[1] as $i => $v) $out .= " WHEN '" . $v . "' THEN " . ($i + 1);
        return $out . ' ELSE 99 END';
    }, $q);
    return $q;
}

class HxPDO extends PDO
{
    public static $count = 0;
    public static $log = [];

    public function __construct($path = null)
    {
        parent::__construct('sqlite:' . (defined('DB_PATH') ? DB_PATH : '/tmp/render.db'), null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $this->exec('PRAGMA foreign_keys = ON');
    }

    #[ReturnTypeWillChange]
    public function prepare($q, $opts = [])
    {
        self::$count++;
        $d = _hx_dialect($q);
        if (count(self::$log) < 400) self::$log[] = preg_replace('/\s+/', ' ', $d);
        @file_put_contents('/tmp/qlog.txt', $d . "\n----\n", FILE_APPEND);
        return parent::prepare($d, $opts);
    }

    #[ReturnTypeWillChange]
    public function exec($q)
    {
        $d = _hx_dialect($q);
        @file_put_contents('/tmp/qlog.txt', $d . "\n----\n", FILE_APPEND);
        return parent::exec($d);
    }

    #[ReturnTypeWillChange]
    public function query($q, $mode = null, ...$args)
    {
        self::$count++;
        if (count(self::$log) < 400) self::$log[] = 'Q:' . substr(preg_replace('/\s+/', ' ', $q), 0, 130);
        return parent::query(_hx_dialect($q));
    }
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;
    $pdo = new HxPDO();
    return $pdo;
}

// ------------------------------------------------------------------
// حالت توسعهٔ لوکال: php-wasm برای هر درخواست runtime تازه می‌سازد و
// سشن بین درخواست‌ها پایدار نمی‌ماند، پس هر ارسال فرم ۴۱۹ (CSRF) می‌شد.
// اینجا توکن ثابت می‌شود. فقط در محیط تست فعال است و روی هاست واقعی
// هرگز بارگذاری نمی‌شود (این فایل جای db.php اصلی می‌نشیند فقط در mirror).
// ------------------------------------------------------------------
if (getenv('MADAR_DEV_FIXED_CSRF')) {
    if (!defined('MADAR_DEV_SKIP_CSRF')) define('MADAR_DEV_SKIP_CSRF', true);
}
