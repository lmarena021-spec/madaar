<?php
/**
 * DEV TOOL — replace emoji with the project's own icon() SVG set.
 * Uses PHP's real tokenizer, so string literals and inline HTML are each
 * handled correctly (a string becomes a concatenation, HTML becomes <?= icon() ?>).
 *
 * usage: php emoji_pass.php <file> [--dry]
 */
$MAP = [
    '✅'=>['check-circle',16],'✔'=>['check',15],'❌'=>['x',15],'❎'=>['x',15],'✖'=>['x',15],
    '⚠'=>['alert-circle',16],'💡'=>['sparkles',16],'🎯'=>['target',16],'📅'=>['calendar',16],
    '📆'=>['calendar',16],'📝'=>['edit',16],'✏'=>['edit',15],'📋'=>['clipboard',16],
    '📎'=>['paperclip',16],'📱'=>['phone',16],'💻'=>['desktop',16],'🖥'=>['desktop',16],
    '🏆'=>['trophy',16],'🥇'=>['trophy',16],'🎓'=>['graduation',16],'📚'=>['book',16],
    '📖'=>['book-open',16],'📊'=>['bar',16],'📈'=>['chart',16],'📉'=>['chart',16],
    '📌'=>['flag',15],'🔔'=>['bell',16],'🔕'=>['wifi-off',16],'💬'=>['message',16],
    '🗨'=>['message',16],'✉'=>['send',16],'📧'=>['send',16],'📨'=>['send',16],
    '🔍'=>['search',16],'🔎'=>['search',16],'🔒'=>['lock',16],'🔓'=>['unlock',16],
    '🔑'=>['key',16],'⚙'=>['settings',16],'🛠'=>['settings',16],'🔄'=>['refresh',16],
    '🔁'=>['repeat',16],'♻'=>['repeat',15],'⚡'=>['zap',16],'🚀'=>['rocket',16],
    '✨'=>['sparkles',16],'🌟'=>['star',16],'⭐'=>['star',16],'🌙'=>['moon',16],
    '☀'=>['sun',16],'🔥'=>['fire',16],'💪'=>['zap',16],'🧠'=>['sparkles',16],
    '❤'=>['heart',16],'💙'=>['heart',16],'👍'=>['hand',16],'👋'=>['hand',16],
    '🙂'=>['smile',16],'😊'=>['smile',16],'😐'=>['mood',16],'😄'=>['smile',16],
    '😃'=>['smile',16],'🙌'=>['hand',16],'⏰'=>['clock',16],'⏱'=>['timer',16],
    '⏳'=>['timer',16],'🕐'=>['clock',16],'🎉'=>['sparkles',16],'🎊'=>['sparkles',16],
    '🏁'=>['flag',16],'🚩'=>['flag',16],'📍'=>['target',16],'📥'=>['download',16],
    '📤'=>['send',16],'🔗'=>['globe',16],'🌐'=>['globe',16],'👁'=>['eye',16],
    '👤'=>['user',16],'👥'=>['users',16],'🆕'=>['plus',15],'➕'=>['plus',15],
    '➖'=>['minus',15],'🟢'=>['check-circle',14],'🔴'=>['alert-circle',14],
    '🟡'=>['clock',14],'🟠'=>['clock',14],'🔵'=>['info',14],'⚪'=>['circle',13],
    '⚫'=>['circle',13],'🧾'=>['note',16],'🗂'=>['layers',16],'📁'=>['layers',16],
    '🗓'=>['calendar',16],'🕹'=>['play',16],'▶'=>['play',15],'🎮'=>['play',16],
    '🖨'=>['pdf',16],'🖼'=>['image',16],'📷'=>['image',16],'🎤'=>['mic',16],
    '🚫'=>['wifi-off',16],'⛔'=>['wifi-off',16],'🛑'=>['stop',16],'❓'=>['info',16],
    '❔'=>['info',16],
    // typographic marks used inline in sentences
    '✓'=>['check',15],'✕'=>['x',15],'✗'=>['x',15],'→'=>['arrow-left',15],
    '←'=>['arrow-right',15],'●'=>['circle',12],'○'=>['circle',12],
    '★'=>['star',15],'☆'=>['star',15],
];
$EMOJI = '/[\x{1F000}-\x{1FAFF}\x{2600}-\x{27BF}\x{2B00}-\x{2BFF}\x{2190}-\x{21FF}\x{2B50}\x{25CF}\x{25CB}\x{2605}\x{2606}\x{FE0F}]/u';

function icon_call(array $meta): string
{
    return "<?= icon('" . $meta[0] . "'," . $meta[1] . ") ?>";
}

/** Replace emoji in a *code* fragment (outside quotes) with an icon call. */
function code_replace(string $s, array $MAP, string $EMOJI): string
{
    return preg_replace_callback($EMOJI, function ($m) use ($MAP) {
        $ch = $m[0];
        $meta = $MAP[$ch] ?? null;
        if (!$meta && function_exists('mb_substr')) {
            $meta = $MAP[mb_substr($ch, 0, 1)] ?? null;
        }
        return $meta ? icon_call($meta) : '';
    }, $s);
}

/** Turn 'foo✓bar' into 'foo' . icon('check',15) . 'bar' keeping the quote style. */
function string_replace(string $token, array $MAP, string $EMOJI): string
{
    if (!preg_match($EMOJI, $token)) return $token;
    $q = $token[0];
    if ($q !== "'" && $q !== '"') return code_replace($token, $MAP, $EMOJI);
    $inner = substr($token, 1, -1);
    $parts = preg_split($EMOJI, $inner, -1, PREG_SPLIT_OFFSET_CAPTURE);
    // rebuild by walking matches so icons keep their order
    $out = [];
    $pos = 0;
    $len = strlen($inner);
    preg_match_all($EMOJI, $inner, $mm, PREG_OFFSET_CAPTURE);
    foreach ($mm[0] as $hit) {
        [$emojiChar, $off] = $hit;
        $meta = $MAP[$emojiChar] ?? null;
        if (!$meta) {
            $meta = $MAP[mb_substr($emojiChar, 0, 1)] ?? null;
        }
        if (!$meta) continue;
        $chunk = substr($inner, $pos, $off - $pos);
        if ($chunk !== '') $out[] = $q . $chunk . $q;
        $out[] = "icon('" . $meta[0] . "'," . $meta[1] . ")";
        $pos = $off + strlen($emojiChar);
    }
    $tail = substr($inner, $pos);
    if ($tail !== '') $out[] = $q . $tail . $q;
    if (!$out) return "''";
    return implode(' . ', $out);
}

$file = $argv[1] ?? '';
$dry  = in_array('--dry', $argv, true);
if (!$file || !is_file($file)) { fwrite(STDERR, "no such file\n"); exit(1); }
$src = file_get_contents($file);
if (!preg_match($EMOJI, $src)) { echo "clean $file\n"; exit(0); }

$tokens = token_get_all($src);
$out = '';
$n = 0;
foreach ($tokens as $t) {
    if (is_array($t)) {
        [$id, $text] = $t;
        if ($id === T_CONSTANT_ENCAPSED_STRING || $id === T_ENCAPSED_AND_WHITESPACE) {
            $new = string_replace($text, $MAP, $EMOJI);
        } elseif ($id === T_INLINE_HTML) {
            $new = preg_replace_callback($EMOJI, function ($m) use ($MAP) {
                $meta = $MAP[$m[0]] ?? ($MAP[mb_substr($m[0], 0, 1)] ?? null);
                return $meta ? '<?= icon(\'' . $meta[0] . '\',' . $meta[1] . ') ?>' : '';
            }, $text);
        } elseif ($id === T_COMMENT || $id === T_DOC_COMMENT) {
            $new = preg_replace($EMOJI, '', $text);   // comments: just drop the glyph
        } else {
            $new = $text;
        }
        $out .= $new;
    } else {
        $out .= $t;
    }
}
if ($dry) {
    echo "would change $file\n";
    exit(0);
}
file_put_contents($file, $out);
$left = preg_match_all($EMOJI, $out);
echo "fixed " . basename($file) . " leftover=$left\n";
