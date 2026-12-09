#!/usr/bin/env python3
"""Strip emoji from PHP views and replace each with the site's own SVG icon set.

Strategy:
  * decorative glyphs that carry meaning  -> <?= icon('name', size) ?>
  * plain decorations (✓ ✕ ● →) inside pure-text contexts -> the icon helper
  * anything left that is a bare symbol in a string -> removed
Every replacement is written back only when the file changed.
"""
import re
import os
import sys

ROOT = '/home/user/madaar'
SKIP_DIRS = {'.git', 'harness', 'node_modules', 'uploads', '.arena', 'dist'}

# emoji / dingbat -> (icon name, size)
MAP = {
    '✅': ('check-circle', 16),
    '✔': ('check', 15),
    '❌': ('x', 15),
    '❎': ('x', 15),
    '✖': ('x', 15),
    '⚠': ('alert-circle', 16),
    '⚠️': ('alert-circle', 16),
    '💡': ('sparkles', 16),
    '🎯': ('target', 16),
    '📅': ('calendar', 16),
    '📆': ('calendar', 16),
    '📝': ('edit', 16),
    '✏': ('edit', 15),
    '✏️': ('edit', 15),
    '📋': ('clipboard', 16),
    '📎': ('paperclip', 16),
    '📱': ('phone', 16),
    '💻': ('desktop', 16),
    '🖥': ('desktop', 16),
    '🏆': ('trophy', 16),
    '🥇': ('trophy', 16),
    '🎓': ('graduation', 16),
    '📚': ('book', 16),
    '📖': ('book-open', 16),
    '📊': ('bar', 16),
    '📈': ('chart', 16),
    '📉': ('chart', 16),
    '📌': ('flag', 15),
    '🔔': ('bell', 16),
    '🔕': ('wifi-off', 16),
    '💬': ('message', 16),
    '🗨': ('message', 16),
    '✉': ('send', 16),
    '📧': ('send', 16),
    '📨': ('send', 16),
    '🔍': ('search', 16),
    '🔎': ('search', 16),
    '🔒': ('lock', 16),
    '🔓': ('unlock', 16),
    '🔑': ('key', 16),
    '⚙': ('settings', 16),
    '⚙️': ('settings', 16),
    '🛠': ('settings', 16),
    '🔄': ('refresh', 16),
    '🔁': ('repeat', 16),
    '♻': ('repeat', 15),
    '⚡': ('zap', 16),
    '🚀': ('rocket', 16),
    '✨': ('sparkles', 16),
    '🌟': ('star', 16),
    '⭐': ('star', 16),
    '🌙': ('moon', 16),
    '☀': ('sun', 16),
    '☀️': ('sun', 16),
    '🔥': ('fire', 16),
    '💪': ('zap', 16),
    '🧠': ('sparkles', 16),
    '❤': ('heart', 16),
    '❤️': ('heart', 16),
    '💙': ('heart', 16),
    '👍': ('hand', 16),
    '👋': ('hand', 16),
    '🙂': ('smile', 16),
    '😊': ('smile', 16),
    '😐': ('mood', 16),
    '😄': ('smile', 16),
    '😃': ('smile', 16),
    '🙌': ('hand', 16),
    '⏰': ('clock', 16),
    '⏱': ('timer', 16),
    '⏳': ('timer', 16),
    '🕐': ('clock', 16),
    '🎉': ('sparkles', 16),
    '🎊': ('sparkles', 16),
    '🏁': ('flag', 16),
    '🚩': ('flag', 16),
    '📍': ('target', 16),
    '📥': ('download', 16),
    '📤': ('send', 16),
    '⬇': ('arrow-right', 15),
    '⬆': ('arrow-left', 15),
    '🔗': ('globe', 16),
    '🌐': ('globe', 16),
    '👁': ('eye', 16),
    '👤': ('user', 16),
    '👥': ('users', 16),
    '🆕': ('plus', 15),
    '➕': ('plus', 15),
    '➖': ('minus', 15),
    '✔️': ('check', 15),
    '🟢': ('check-circle', 14),
    '🔴': ('alert-circle', 14),
    '🟡': ('clock', 14),
    '🟠': ('clock', 14),
    '🔵': ('info', 14),
    '⚪': ('circle', 13),
    '⚫': ('circle', 13),
    '🧾': ('note', 16),
    '🗂': ('layers', 16),
    '📁': ('layers', 16),
    '🗓': ('calendar', 16),
    '🕹': ('play', 16),
    '▶': ('play', 15),
    '🎮': ('play', 16),
    '🖨': ('pdf', 16),
    '🖼': ('image', 16),
    '📷': ('image', 16),
    '🎤': ('mic', 16),
    '🚫': ('wifi-off', 16),
    '⛔': ('wifi-off', 16),
    '🛑': ('stop', 16),
    '❓': ('info', 16),
    '❔': ('info', 16),
    '🔥️': ('fire', 16),
}

# bare typographic marks used inside plain sentences -> same icon set
MARK = {
    '✓': ('check', 15),
    '✔': ('check', 15),
    '✕': ('x', 15),
    '✖': ('x', 15),
    '✗': ('x', 15),
    '→': ('arrow-left', 15),
    '←': ('arrow-right', 15),
    '●': ('circle', 12),
    '○': ('circle', 12),
    '★': ('star', 15),
    '☆': ('star', 15),
}

ALL = dict(MARK)
ALL.update(MAP)

EMOJI = re.compile(
    '[' '\U0001F000-\U0001FAFF' '\u2600-\u27BF' '\u2B00-\u2BFF' '\u2190-\u21FF'
    '\u2B50' '\u2705' '\u274C' '\u2714' '\u2716' '\u2717' '\u2757' '\u2753' '\u2699'
    '\u25CF' '\u25CB' '\u2605' '\u2606' '\uFE0F' ']'
)


def icon_php(name, size):
    return "<?= icon('%s',%d) ?>" % (name, size)


def js_icon(name, size):
    # JS side receives the raw paths; MadarIcon is defined in layout.php
    return ""  # handled separately


def string_map(text):
    """Return a list[bool] flagging each char index that sits inside a PHP string literal.

    A real scanner: honours backslash escapes and PHP interpolation of "..." only
    to the extent that it matters for quote counting.
    """
    flags = [False] * len(text)
    quote = None
    i = 0
    n = len(text)
    while i < n:
        ch = text[i]
        if quote:
            flags[i] = True
            if ch == '\\' and i + 1 < n:
                flags[i + 1] = True
                i += 2
                continue
            if ch == quote:
                quote = None
        else:
            if ch in ("'", '"'):
                quote = ch
        i += 1
    return flags


def convert_php(text):
    """Replace emoji with the site icon set; keep PHP string literals valid."""
    flags = string_map(text)
    out = []
    i = 0
    n = len(text)
    while i < n:
        ch = text[i]
        if EMOJI.match(ch):
            seq = ch
            j = i + 1
            if j < n and text[j] == '\uFE0F':
                seq += text[j]
                j += 1
            info = ALL.get(seq) or ALL.get(ch)
            if info:
                if flags[i]:
                    quote = "'" if text.rfind(ch := "'", 0, i) > text.rfind('"', 0, i) else '"'
                    out.append(quote + ' . ' + icon_php(*info) + ' . ' + quote)
                else:
                    out.append(icon_php(*info))
            i = j
        else:
            out.append(ch)
            i += 1
    return ''.join(out)


def main():
    changed = []
    for dirpath, dirs, files in os.walk(ROOT):
        dirs[:] = [d for d in dirs if d not in SKIP_DIRS]
        for f in files:
            if not f.endswith('.php'):
                continue
            p = os.path.join(dirpath, f)
            try:
                src = open(p, encoding='utf-8').read()
            except Exception:
                continue
            if not EMOJI.search(src):
                continue
            before = len(EMOJI.findall(src))
            new = convert_php(src)
            if new != src:
                open(p, 'w', encoding='utf-8').write(new)
                after = len(EMOJI.findall(new))
                changed.append((os.path.relpath(p, ROOT), before, after))
    for rel, b, a in sorted(changed):
        print('%-46s %3d -> %3d' % (rel, b, a))
    print('files changed:', len(changed), '| leftover:', sum(a for _, _, a in changed))


if __name__ == '__main__':
    main()
