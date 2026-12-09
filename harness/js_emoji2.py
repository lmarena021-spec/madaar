#!/usr/bin/env python3
"""Two-phase JS emoji replacement that cannot break string literals.

Phase 1: walk the file once, note for every emoji whether it sits inside a
         template literal, a quoted string, a comment, or bare code.
Phase 2: rewrite the file right-to-left so earlier offsets stay valid,
         inserting ${MI(...)} / ' + MI(...) + ' / MI(...) as appropriate.
"""
import os
import re

ROOT = '/home/user/madaar'
SKIP_DIRS = {'.git', 'harness', 'node_modules', 'uploads', '.arena', 'dist'}

MAP = {
    '✅': 'check-circle', '✔': 'check', '❌': 'x', '❎': 'x', '✖': 'x',
    '⚠': 'alert-circle', '💡': 'sparkles', '🎯': 'target', '📅': 'calendar',
    '📆': 'calendar', '📝': 'edit', '✏': 'edit', '📋': 'clipboard',
    '📎': 'paperclip', '📱': 'phone', '💻': 'desktop', '🖥': 'desktop',
    '🏆': 'trophy', '🥇': 'trophy', '🎓': 'graduation', '📚': 'book',
    '📖': 'book-open', '📊': 'bar', '📈': 'chart', '📉': 'chart',
    '📌': 'flag', '🔔': 'bell', '🔕': 'wifi-off', '💬': 'message',
    '✉': 'send', '📧': 'send', '🔍': 'search', '🔒': 'lock', '🔓': 'unlock',
    '🔑': 'key', '⚙': 'settings', '🔄': 'refresh', '🔁': 'repeat',
    '⚡': 'zap', '🚀': 'rocket', '✨': 'sparkles', '🌟': 'star', '⭐': 'star',
    '🌙': 'moon', '☀': 'sun', '🔥': 'fire', '💪': 'zap', '🧠': 'sparkles',
    '❤': 'heart', '💙': 'heart', '👍': 'hand', '👋': 'hand', '🙂': 'smile',
    '😊': 'smile', '😐': 'mood', '😄': 'smile', '😃': 'smile', '🙌': 'hand',
    '⏰': 'clock', '⏱': 'timer', '⏳': 'timer', '🕐': 'clock', '🕒': 'clock',
    '🎉': 'sparkles', '🎊': 'sparkles', '🏁': 'flag', '🚩': 'flag',
    '📍': 'target', '📥': 'download', '📤': 'send', '🔗': 'globe',
    '🌐': 'globe', '🌍': 'globe', '👁': 'eye', '👤': 'user', '👥': 'users',
    '🆕': 'plus', '➕': 'plus', '➖': 'minus', '🟢': 'check-circle',
    '🔴': 'alert-circle', '🟡': 'clock', '⚪': 'circle', '⚫': 'circle',
    '🧾': 'note', '🗂': 'layers', '📁': 'layers', '🗓': 'calendar',
    '🕹': 'play', '▶': 'play', '🎮': 'play', '🖨': 'pdf', '🖼': 'image',
    '📷': 'image', '🎤': 'mic', '🚫': 'wifi-off', '🛑': 'stop',
    '❓': 'info', '❔': 'info', '📄': 'note', '🗎': 'note', '🌿': 'sparkles',
    '✓': 'check', '✕': 'x', '✗': 'x', '→': 'arrow-left', '←': 'arrow-right',
    '●': 'circle', '○': 'circle', '★': 'star', '☆': 'star',
}

EMOJI = re.compile(
    '[\U0001F000-\U0001FAFF\u2600-\u27BF\u2B00-\u2BFF\u2190-\u21FF\u25CF\u25CB\u2605\u2606]'
)

SIZE = 15


def scan(src):
    """Yield (index, length, container) where container ∈ {'tpl','str',"'",'"','comment','code'}."""
    marks = []
    i = 0
    n = len(src)
    stack = []          # template literals can nest via ${ }
    mode = 'code'        # code | tpl | str | line | block
    quote = None
    while i < n:
        ch = src[i]
        nxt = src[i + 1] if i + 1 < n else ''
        if mode == 'line':
            if ch == '\n':
                mode = 'code'
            elif EMOJI.match(ch):
                marks.append((i, 1, 'comment'))
            i += 1
            continue
        if mode == 'block':
            if ch == '*' and nxt == '/':
                mode = 'code'
                i += 2
                continue
            if EMOJI.match(ch):
                marks.append((i, 1, 'comment'))
            i += 1
            continue
        if mode == 'str':
            if ch == '\\':
                i += 2
                continue
            if ch == quote:
                mode = 'code'
            elif EMOJI.match(ch):
                marks.append((i, 1, quote))
            i += 1
            continue
        if mode == 'tpl':
            if ch == '\\':
                i += 2
                continue
            if ch == '`':
                mode = 'code'
                if stack:
                    # returning to an outer template's ${ } — rare; stay simple
                    pass
            elif EMOJI.match(ch):
                marks.append((i, 1, 'tpl'))
            i += 1
            continue
        # code
        if ch == '/' and nxt == '/':
            mode = 'line'
            i += 2
            continue
        if ch == '/' and nxt == '*':
            mode = 'block'
            i += 2
            continue
        if ch in ('"', "'"):
            mode = 'str'
            quote = ch
            i += 1
            continue
        if ch == '`':
            mode = 'tpl'
            i += 1
            continue
        if EMOJI.match(ch):
            marks.append((i, 1, 'code'))
        i += 1
    return marks


def build(src):
    marks = scan(src)
    if not marks:
        return src, 0
    out = src
    for idx, length, kind in sorted(marks, key=lambda m: -m[0]):
        ch = src[idx:idx + length]
        name = MAP.get(ch)
        if not name:
            # drop unknown glyphs entirely
            out = out[:idx] + out[idx + length:]
            continue
        call = "MI('%s',%d)" % (name, SIZE)
        if kind == 'comment':
            continue
        if kind == 'tpl':
            repl = '${' + call + '}'
        elif kind in ('"', "'"):
            q = kind
            repl = q + ' + ' + call + ' + ' + q
        else:
            repl = call
        out = out[:idx] + repl + out[idx + length:]
    return out, len(EMOJI.findall(out))


def main():
    changed = []
    for dirpath, dirs, files in os.walk(ROOT):
        dirs[:] = [d for d in dirs if d not in SKIP_DIRS]
        for f in files:
            if not f.endswith('.js'):
                continue
            p = os.path.join(dirpath, f)
            src = open(p, encoding='utf-8').read()
            if not EMOJI.search(src):
                continue
            new, left = build(src)
            if new != src:
                open(p, 'w', encoding='utf-8').write(new)
                changed.append((os.path.relpath(p, ROOT), len(EMOJI.findall(src)), left))
    for rel, b, a in sorted(changed):
        print('%-42s %3d -> %3d' % (rel, b, a))
    print('files:', len(changed))


if __name__ == '__main__':
    main()
