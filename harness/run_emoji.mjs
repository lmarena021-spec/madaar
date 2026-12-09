import { PHP } from '@php-wasm/universal';
import { loadNodeRuntime, useHostFilesystem } from '@php-wasm/node';
import fs from 'node:fs';
const files = JSON.parse(process.argv[2]);
const php = new PHP(await loadNodeRuntime('8.4', { emscriptenOptions: { processId: 1 } }));
useHostFilesystem(php);
for (const f of files) {
  const r = await php.run({ code: `<?php
    $GLOBALS['argv'] = ['emoji_pass.php', '/home/user/madaar/${f}'];
    require '/home/user/madaar/harness/emoji_pass.php';
  ` });
  const txt = (r.text || '').trim();
  if (txt) console.log(txt.split('\n').slice(0, 2).join(' | '));
}
process.exit(0);
