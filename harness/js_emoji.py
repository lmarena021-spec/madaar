#!/usr/bin/env python3
"""Replace emoji inside JS files with the shared MI() icon helper.

Rules:
  * inside a template literal  -> ${MI('name',16)}
  * inside a normal string     -> ' + MI('name',16) + '
  * inside a comment           -> glyph dropped
"""
import os
import re
import sys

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
    '[\U0001F000-\U0001FAFF\u2600-\u27BF\u2B00-\u2BFF\u2190-\u21FF\u25CF\u25CB\u2605\u2606\uFE0F]'
)

DEFAULT_SIZE = 15


def js_call(name):
    return "MI('%s',%d)" % (name, DEFAULT_SIZE)


def convert(text):
    out = []
    i = 0
    n = len(text)
    in_tpl = False
    in_s = None          # ' or " while inside that string
    in_block = False
    in_line = False
    while i < n:
        ch = text[i]
        nxt = text[i + 1] if i + 1 < n else ''

        # --- comments -------------------------------------------------
        if not in_tpl and not in_s:
            if in_line:
                if ch == '\n':
                    in_line = False
                out.append(ch)
                i += 1
                continue
            if in_block:
                if ch == '*' and nxt == '/':
                    in_block = False
                    out.append('*/')
                    i += 2
                    continue
                if EMOJI.match(ch):
                    i += 2 if nxt == '\uFE0F' else 1
                    continue
                out.append(ch)
                i += 1
                continue
            if ch == '/' and nxt == '/':
                in_line = True
                out.append('//')
                i += 2
                continue
            if ch == '/' and nxt == '*':
                in_block = True
                out.append('/*')
                i += 2
                continue
            if ch == '`':
                in_tpl = True
            elif ch in ('"', "'"):
                in_s = ch
        elif in_s:
            if ch == '\\':
                out.append(ch + nxt)
                i += 2
                continue
            if ch == in_s:
                in_s = None
        elif in_tpl:
            if ch == '\\':
                out.append(ch + nxt)
                i += 2
                continue
            if ch == '`':
                in_tpl = False

        # --- glyphs ---------------------------------------------------
        if EMOJI.match(ch):
            seq = ch + (nxt if nxt == '\uFE0F' else '')
            name = MAP.get(seq) or MAP.get(ch)
            if name:
                if in_tpl:
                    out.append('${' + js_call(name) + '}')
                elif in_s:
                    out.append(in_s + ' + ' + js_call(name) + ' + ' + in_s)
                elif in_block or in_line:
                    pass
                else:
                    out.append(js_call(name))
            i += len(seq)
            continue

        out.append(ch)
        i += 1
    return ''.join(out)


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
            new = convert(src)
            if new != src:
                open(p, 'w', encoding='utf-8').write(new)
                changed.append((os.path.relpath(p, ROOT),
                                len(EMOJI.findall(src)), len(EMOJI.findall(new))))
    for rel, b, a in sorted(changed):
        print('%-42s %3d -> %3d' % (rel, b, a))
    print('files:', len(changed), '| leftover:', sum(a for _, _, a in changed))


if __name__ == '__main__':
    main()
