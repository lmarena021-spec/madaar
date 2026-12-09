// second pass: handle the few remainders by targeted replacement, and mood faces
import { PHP } from '@php-wasm/universal';
import { loadNodeRuntime, useHostFilesystem } from '@php-wasm/node';
const files = JSON.parse(process.argv[2]);
const php = new PHP(await loadNodeRuntime('8.4', { emscriptenOptions: { processId: 1 } }));
useHostFilesystem(php);
for (const f of files) {
  const r = await php.run({ code: `<?php $f='/home/user/madaar/${f}'; $GLOBALS['argv']=['x',$f]; require '/home/user/madaar/harness/emoji_pass.php';` });
  console.log((r.text||'').trim().split('\n').slice(0,1).join(''));
}
process.exit(0);
