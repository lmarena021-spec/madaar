import { PHP } from '@php-wasm/universal';
import { loadNodeRuntime, useHostFilesystem } from '@php-wasm/node';
const files = JSON.parse(process.argv[2]);
const php = new PHP(await loadNodeRuntime('8.4', { emscriptenOptions: { processId: 1 } }));
useHostFilesystem(php);
let bad = 0;
for (const f of files) {
  const r = await php.run({ code: `<?php $f='/home/user/madaar/${f}'; $s=file_get_contents($f); try { token_get_all($s, TOKEN_PARSE); echo 'OK'; } catch (Throwable $e) { echo 'SYNTAX ' . $e->getMessage() . ' @L' . $e->getLine(); }` });
  const t = (r.text || '').trim();
  if (!t.startsWith('OK')) { console.log(f, '->', t.slice(0, 160)); bad++; }
}
console.log('checked', files.length, 'bad', bad);
process.exit(0);
