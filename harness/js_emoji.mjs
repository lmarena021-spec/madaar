// Replace emoji in JS with MI() calls, driven by a real parser (acorn) so string
// boundaries are always exact. usage: node js_emoji.mjs file.js [--dry]
import * as acorn from 'acorn';
import fs from 'node:fs';

const MAP = {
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
};
const EMOJI = /[\u{1F000}-\u{1FAFF}\u{2600}-\u{27BF}\u{2B00}-\u{2BFF}\u{2190}-\u{21FF}\u{25CF}\u{25CB}\u{2605}\u{2606}]/gu;
const SIZE = 15;

const file = process.argv[2];
const dry = process.argv.includes('--dry');
const src = fs.readFileSync(file, 'utf8');
if (!EMOJI.test(src)) { console.log('clean', file); process.exit(0); }

const ast = acorn.parse(src, { ecmaVersion: 2022, sourceType: 'module', locations: true });
const edits = [];   // {start, end, kind}  kind: 'tpl' | 'str' | 'drop'
const drops = [];   // comment ranges to strip glyphs from

function pushStr(node) {
  if (!node.value || typeof node.value !== 'string') return;
  if (!EMOJI.test(node.value)) return;
  edits.push({ start: node.start, end: node.end, kind: 'str' });
}
(function walk(node) {
  if (!node || typeof node.type !== 'string') return;
  switch (node.type) {
    case 'Literal': if (typeof node.value === 'string') pushStr(node); break;
    case 'TemplateLiteral': {
      if (EMOJI.test(`${node.quasis.map(q => q.value.cooked).join('')}`)) {
        edits.push({ start: node.start, end: node.end, kind: 'tpl' });
      }
      break;
    }
    case 'Comment': drops.push(node); break;
    default: break;
  }
  for (const k of Object.keys(node)) {
    if (k === 'loc' || k === 'start' || k === 'end') continue;
    const v = node[k];
    if (Array.isArray(v)) v.forEach(walk);
    else if (v && typeof v === 'object' && typeof v.type === 'string') walk(v);
  }
})(ast);

// comments are not in the default AST walk
for (const c of (ast.comments || [])) drops.push(c);

// no overlap: literals inside template literals are skipped in favour of the template
edits.sort((a, b) => b.start - a.start);

function rewriteString(node) {
  const raw = src.slice(node.start, node.end);
  const q = raw[0];
  const inner = raw.slice(1, -1);
  const re = new RegExp(EMOJI.source, 'gu');
  const parts = [];
  let last = 0, m;
  while ((m = re.exec(inner))) {
    const name = MAP[m[0]];
    if (!name) continue;
    const before = inner.slice(last, m.index);
    if (before) parts.push(q + before + q);
    parts.push(`MI('${name}',${SIZE})`);
    last = m.index + m[0].length;
  }
  const tail = inner.slice(last);
  if (tail) parts.push(q + tail + q);
  return parts.length ? parts.join(' + ') : "''";
}

function rewriteTemplate(node) {
  // rebuild from the raw text, escaping ${ } correctly by offset
  const quasis = node.quasis;
  const exprs = node.expressions;
  let out = '`';
  let qi = 0, ei = 0;
  const rawSegs = [];
  // acorn gives us cooked values and ranges; use ranges to slice the raw template
  const segRanges = quasis.map(q => [q.start, q.end]);
  for (let i = 0; i < segRanges.length; i++) {
    let [s, e] = segRanges[i];
    // strip the backticks or ${ } that belong to the delimiter
    let txt = src.slice(s, e);
    txt = txt.replace(/^`/, '').replace(/`$/, '').replace(/^\$\{/, '').replace(/\}$/, '');
    const re = new RegExp(EMOJI.source, 'gu');
    let outTxt = '', last = 0, m;
    while ((m = re.exec(txt))) {
      const name = MAP[m[0]];
      outTxt += txt.slice(last, m.index);
      if (name) outTxt += '${MI(\'' + name + '\',' + SIZE + ')}';
      last = m.index + m[0].length;
    }
    outTxt += txt.slice(last);
    out += outTxt;
    if (i < exprs.length) out += '${' + src.slice(exprs[i].start, exprs[i].end) + '}';
  }
  return out + '`';
}

let out = src;
for (const ed of edits) {
  const node = { start: ed.start, end: ed.end };
  const repl = ed.kind === 'str' ? rewriteString(node) : rewriteTemplate({ ...node,
    quasis: [], expressions: [] });
  if (ed.kind === 'tpl') {
    // handled below with the real node
  }
}
// do it properly: rebuild using the real nodes so ranges match
const realEdits = [];
(function collect(node) {
  if (!node || typeof node.type !== 'string') return;
  if (node.type === 'Literal' && typeof node.value === 'string' && EMOJI.test(node.value)) {
    realEdits.push({ start: node.start, end: node.end, node, kind: 'str' });
  } else if (node.type === 'TemplateLiteral' && EMOJI.test(node.quasis.map(q => q.value.cooked || '').join(''))) {
    realEdits.push({ start: node.start, end: node.end, node, kind: 'tpl' });
  } else {
    for (const k of Object.keys(node)) {
      if (['loc', 'start', 'end', 'type'].includes(k)) continue;
      const v = node[k];
      if (Array.isArray(v)) v.forEach(collect);
      else if (v && typeof v === 'object' && typeof v.type === 'string') collect(v);
    }
  }
})(ast);
realEdits.sort((a, b) => b.start - a.start);
for (const ed of realEdits) {
  const repl = ed.kind === 'str' ? rewriteString(ed.node) : rewriteTemplate(ed.node);
  out = out.slice(0, ed.start) + repl + out.slice(ed.end);
}

// strip glyphs that live inside comments
out = out.replace(/(\/\*[\s\S]*?\*\/|\/\/[^\n]*)/g, (block) => block.replace(EMOJI, ''));

if (dry) { console.log('would fix', file, realEdits.length, 'nodes'); process.exit(0); }
fs.writeFileSync(file, out);
console.log('fixed', file.split('/').pop(), 'nodes=' + realEdits.length, 'left=' + (out.match(EMOJI) || []).length);
