#!/usr/bin/env python3
"""Copy the repo into a throwaway render tree with includes/db.php replaced by the SQLite shim."""
import os, shutil

REPO = '/home/user/madaar'
OUT = '/tmp/app_render'
SKIP = {'.git', '.devtools', 'harness', 'node_modules', 'uploads', '.arena', 'dist', '__pycache__'}

if os.path.isdir(OUT):
    shutil.rmtree(OUT)
for root, dirs, files in os.walk(REPO):
    dirs[:] = [d for d in dirs if d not in SKIP]
    rel = os.path.relpath(root, REPO)
    dst = os.path.join(OUT, rel) if rel != '.' else OUT
    os.makedirs(dst, exist_ok=True)
    for f in files:
        shutil.copy2(os.path.join(root, f), os.path.join(dst, f))

shutil.copy2(os.path.join(REPO, 'harness/shim_db.php'), os.path.join(OUT, 'includes/db.php'))

# dev-only: allowed BASE_URL to be forced so the tree can be opened from the filesystem
cfg_p = os.path.join(OUT, 'config/config.php')
cfg = open(cfg_p, encoding='utf-8').read()
needle = "define('BASE_URL', rtrim((function () {"
assert needle in cfg
cfg = cfg.replace(
    needle,
    needle + "\n    if (getenv('MADAR_HARNESS_BASE')) return getenv('MADAR_HARNESS_BASE');",
    1,
)
open(cfg_p, 'w', encoding='utf-8').write(cfg)

os.makedirs(os.path.join(OUT, 'out'), exist_ok=True)
print('synced ->', OUT)
