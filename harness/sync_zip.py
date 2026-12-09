#!/usr/bin/env python3
"""Render tree built from the RELEASE ZIP (not the repo) — proves the shipped artifact works."""
import os, shutil, subprocess, sys

ZIP = sys.argv[1] if len(sys.argv) > 1 else '/home/user/madaar/madar-2.5.0.zip'
OUT = '/tmp/app_render'
REPO = '/home/user/madaar'

if os.path.isdir(OUT):
    shutil.rmtree(OUT)
os.makedirs(OUT)

# unpack inside OUT, then flatten the single top dir
subprocess.run(['unzip', '-q', ZIP, '-d', OUT], check=True)
tops = [d for d in os.listdir(OUT) if os.path.isdir(os.path.join(OUT, d))]
assert len(tops) == 1, tops
top = os.path.join(OUT, tops[0])
for item in os.listdir(top):
    shutil.move(os.path.join(top, item), os.path.join(OUT, item))
os.rmdir(top)

# swap in the SQLite shim (the real app expects MySQL)
shutil.copy2(os.path.join(REPO, 'harness/shim_db.php'), os.path.join(OUT, 'includes/db.php'))

cfg_p = os.path.join(OUT, 'config/config.php')
cfg = open(cfg_p, encoding='utf-8').read()
needle = "define('BASE_URL', rtrim((function () {"
assert needle in cfg, 'BASE_URL needle missing'
cfg = cfg.replace(needle, needle + "\n    if (getenv('MADAR_HARNESS_BASE')) return getenv('MADAR_HARNESS_BASE');", 1)
open(cfg_p, 'w', encoding='utf-8').write(cfg)

os.makedirs(os.path.join(OUT, 'out'), exist_ok=True)
print('synced from', os.path.basename(ZIP), '->', OUT)
