#!/usr/bin/env python3
"""Convert sql/schema.sql (MySQL) into a SQLite-compatible schema + seed demo data."""
import re, sqlite3, os, hashlib

SRC = '/home/user/madaar/sql/schema.sql'
OUT = '/home/user/madaar/harness/render.db'

sql = open(SRC, encoding='utf-8').read()
# drop block comments first, then ANY -- comment (inline too), then collapse blank lines
sql = re.sub(r'/\*.*?\*/', '', sql, flags=re.S)
sql = re.sub(r'--[^\n]*', '', sql)
sql = re.sub(r'\n\s*\n', '\n', sql)
stmts = [s.strip() for s in sql.split(';') if s.strip()]

def conv(q: str) -> str:
    q = q.replace('`', '"')
    if re.match(r'^SET\s', q, re.I):
        return ''
    # auto-increment id  ->  INTEGER PRIMARY KEY AUTOINCREMENT
    q = re.sub(r'\bid\s+[A-Z]+\s*(?:UNSIGNED)?\s+NOT\s+NULL\s+AUTO_INCREMENT',
               'id INTEGER PRIMARY KEY AUTOINCREMENT', q, flags=re.I)
    q = re.sub(r'\bid\s+[A-Z]+\s*(?:UNSIGNED)?\s+AUTO_INCREMENT',
               'id INTEGER PRIMARY KEY AUTOINCREMENT', q, flags=re.I)
    q = re.sub(r'\bAUTO_INCREMENT\b', '', q, flags=re.I)
    # types
    q = re.sub(r'\bTINYINT(\s*\(\d+\))?(\s+UNSIGNED)?(?!\w)', 'INTEGER', q, flags=re.I)
    q = re.sub(r'\bSMALLINT(\s*\(\d+\))?(\s+UNSIGNED)?(?!\w)', 'INTEGER', q, flags=re.I)
    q = re.sub(r'\bMEDIUMINT(\s*\(\d+\))?(\s+UNSIGNED)?(?!\w)', 'INTEGER', q, flags=re.I)
    q = re.sub(r'\bBIGINT(\s*\(\d+\))?(\s+UNSIGNED)?(?!\w)', 'INTEGER', q, flags=re.I)
    q = re.sub(r'\bINT(?!EGER)(\s*\(\d+\))?(\s+UNSIGNED)?(?!\w)', 'INTEGER', q, flags=re.I)
    q = re.sub(r'\bENUM\s*\([^)]*\)', 'TEXT', q, flags=re.I)
    q = re.sub(r'\bDATETIME\b', 'TEXT', q, flags=re.I)
    q = re.sub(r'\bTIMESTAMP\b', 'TEXT', q, flags=re.I)
    q = re.sub(r'\bLONGTEXT\b|\bMEDIUMTEXT\b|\bTINYTEXT\b', 'TEXT', q, flags=re.I)
    q = re.sub(r'\bLONGBLOB\b|\bBLOB\b', 'BLOB', q, flags=re.I)
    q = re.sub(r'\bDOUBLE(\s*\(\d+,\d+\))?', 'REAL', q, flags=re.I)
    q = re.sub(r'\bFLOAT(\s*\(\d+,\d+\))?', 'REAL', q, flags=re.I)
    q = re.sub(r'\bDECIMAL\s*\(\d+,\d+\)', 'REAL', q, flags=re.I)
    q = re.sub(r'\bVARCHAR\(\d+\)', 'TEXT', q, flags=re.I)
    q = re.sub(r'\bCHAR\(\d+\)', 'TEXT', q, flags=re.I)
    # defaults / modifiers
    q = re.sub(r'CURRENT_TIMESTAMP(\(\d*\))?', "(datetime('now'))", q, flags=re.I)
    q = re.sub(r'\bNOW\(\)', "(datetime('now'))", q, flags=re.I)
    q = re.sub(r'\s+ON\s+UPDATE\s+\(?datetime\(.now.\)\)?', '', q, flags=re.I)
    q = re.sub(r'\bCHARACTER\s+SET\s+\w+', '', q, flags=re.I)
    q = re.sub(r'\bCOLLATE\s*=?\s*\w+', '', q, flags=re.I)
    q = re.sub(r'\bENGINE\s*=\s*\w+', '', q, flags=re.I)
    q = re.sub(r'\bDEFAULT\s+CHARSET\s*=\s*\w+', '', q, flags=re.I)
    q = re.sub(r'\bUNSIGNED\b', '', q, flags=re.I)
    q = re.sub(r'\bZEROFILL\b', '', q, flags=re.I)
    q = re.sub(r'\bCOMMENT\s+\'[^\']*\'', '', q, flags=re.I)
    q = re.sub(r'\bAFTER\s+\w+', '', q, flags=re.I)
    # indexes
    q = re.sub(r'\bUNIQUE\s+KEY\s+\w+\s*\(([^)]*)\)', r'UNIQUE (\1)', q, flags=re.I)
    q = re.sub(r'\bFULLTEXT\s+KEY\s+\w+\s*\(([^)]*)\)', '', q, flags=re.I)
    q = re.sub(r'\b(?:KEY|INDEX)\s+\w+\s*\(([^)]*)\)', '', q, flags=re.I)
    # trailing commas before )
    # SQLite struggles with named FK constraints written after the columns; drop them
    q = re.sub(r',\s*CONSTRAINT\s+\w+\s+FOREIGN\s+KEY\s*\([^)]*\)\s*REFERENCES\s+\w+\s*\([^)]*\)(\s+ON\s+DELETE\s+\w+(\s+\w+)?)?', '', q, flags=re.I)
    q = re.sub(r',\s*FOREIGN\s+KEY\s*\([^)]*\)\s*REFERENCES\s+\w+\s*\([^)]*\)(\s+ON\s+DELETE\s+\w+(\s+\w+)?)?', '', q, flags=re.I)
    # auto-increment already gave us the primary key; drop the table-level duplicate
    if 'AUTOINCREMENT' in q.upper():
        q = re.sub(r',?\s*PRIMARY\s+KEY\s*\(\s*id\s*\)', '', q, flags=re.I)
    q = re.sub(r'\bENGINE\b.*$', '', q, flags=re.I)
    # collapse dangling commas:  ", ,"  or  ", )"
    for _ in range(4):
        q = re.sub(r',\s*(?=[,)])', '', q)
        q = re.sub(r',\s*\)', ')', q)
    q = re.sub(r'\(\s*,', '(', q)
    q = re.sub(r'\s+', ' ', q)
    q = q.strip().rstrip(',')
    return q.strip()

if os.path.exists(OUT):
    os.remove(OUT)
con = sqlite3.connect(OUT)
cur = con.cursor()

ok = bad = 0
errors = []
for st in stmts:
    q = conv(st)
    if not q:
        continue
    try:
        cur.execute(q)
        ok += 1
    except Exception as e:
        bad += 1
        errors.append(f'{str(e)[:70]} || {q[:80]}')
print(f'schema: ok={ok} bad={bad}')
for e in errors[:8]:
    print('  !', e)

print('tables:', [r[0] for r in cur.execute("SELECT name FROM sqlite_master WHERE type='table' ORDER BY name")])

# ---------- demo data ----------
now = '2026-12-09 12:00:00'
pw = 'demo1234'
# php-compatible bcrypt is unnecessary; app verifies with password_verify which needs real hash.
# Use a known bcrypt hash for "demo1234".
import subprocess
try:
    out = subprocess.run(['php', '-r', 'echo password_hash("demo1234", PASSWORD_DEFAULT);'],
                         capture_output=True, text=True, timeout=20)
    pw = out.stdout.strip()
except Exception:
    pw = '$2y$10$abcdefghijklmnopqrstuuJ0hRPXHXwOO/1oBIpQvC2.9KJ0mXQxC'

cur.execute('DELETE FROM users')
users = [
    (1, 'دکتر سجاد صیادی', 'sajjad_sayyadi', pw, 'admin', 'active', None, None, '09120000001', 0),
    (2, 'سارا محمدی', 'sara.mohammadi', pw, 'student', 'active', 'علوم تجربی', 'دوازدهم', '09120000002', 7),
    (3, 'امیررضا کریمی', 'amirreza.karimi', pw, 'student', 'active', 'ریاضی', 'یازدهم', '09120000003', 3),
    (4, 'امید عباسپور', 'omid.app', pw, 'student', 'pending', 'ریاضی', 'یازدهم', '09120000004', 0),
    (5, 'یاسین بیگی', 'yasinbeigy', pw, 'student', 'active', 'ریاضی', 'یازدهم', '09120000005', 5),
]
cols = [r[1] for r in cur.execute('PRAGMA table_info(users)')]
for uid, name, uname, p, role, status, field, grade, phone, streak in users:
    row = {c: None for c in cols}
    row.update(id=uid, full_name=name, username=uname, password_hash=p, role=role, status=status,
               email=f'{uname}@madar.test',
               field=field, grade=grade, phone=phone, streak=streak,
               created_at='2026-11-01 10:00:00', updated_at='2026-11-01 10:00:00',
               activated_at=None if role == 'admin' else '2026-11-02 10:00:00',
               advisor_id=None, avatar=None, mood=None, mood_date=None, last_active='2026-12-09 09:00:00',
               remember_token=None)
    if 'advisor_id' in cols and role == 'student':
        row['advisor_id'] = 1
    if 'access_mode' in cols and role != 'student':
        row['access_mode'] = 'all'
    keys = [k for k in row if k in cols]
    cur.execute(f'INSERT INTO users ({",".join(keys)}) VALUES ({",".join("?" * len(keys))})',
                [row[k] for k in keys])

subjects = [(1, 'زیست‌شناسی', '#8fd0a6', 'dna'), (2, 'شیمی', '#e0b48a', 'flask'),
            (3, 'فیزیک', '#8aa8d8', 'atom'), (4, 'ریاضی', '#c9a8e0', 'sigma'),
            (5, 'ادبیات فارسی', '#e0a8b8', 'book'), (6, 'عربی', '#a8d8c9', 'globe'),
            (7, 'دین و زندگی', '#d8cf8a', 'star'), (8, 'زبان انگلیسی', '#8ad8d0', 'globe')]
cur.execute('DELETE FROM subjects')
scols = [r[1] for r in cur.execute('PRAGMA table_info(subjects)')]
for i, (sid, nm, col, ic) in enumerate(subjects, 1):
    row = {'id': sid, 'name': nm, 'color': col, 'icon': ic, 'sort_order': i, 'advisor_id': None}
    keys = [k for k in row if k in scols]
    cur.execute(f'INSERT INTO subjects ({",".join(keys)}) VALUES ({",".join("?" * len(keys))})',
                [row[k] for k in keys])

cur.execute('DELETE FROM plans')
pcols = [r[1] for r in cur.execute('PRAGMA table_info(plans)')]
plan_map = {}
for pid, sid in [(1, 2), (2, 3), (3, 5)]:
    row = {'id': pid, 'student_id': sid, 'week_start': '2026-12-05', 'status': 'published',
           'notes': None, 'published_at': now, 'created_at': now, 'updated_at': now, 'advisor_id': 1}
    keys = [k for k in row if k in pcols]
    cur.execute(f'INSERT INTO plans ({",".join(keys)}) VALUES ({",".join("?" * len(keys))})',
                [row[k] for k in keys])

cur.execute('DELETE FROM tasks')
tcols = [r[1] for r in cur.execute('PRAGMA table_info(tasks)')]
types = ['study_test', 'study_test', 'study_test', 'review', 'book', 'analysis']
statuses = ['full', 'partial', 'missed', 'pending', 'pending']
n = 0
for pid, sid in plan_map.items() if plan_map else []:
    pass
for pid, sid in [(1, 2), (2, 3), (3, 5)]:
    for d in range(7):
        for u in range(1, 5):
            if (d + u) % 3 == 0:
                continue
            sj = subjects[(d * 2 + u) % len(subjects)]
            t = types[(d + u) % len(types)]
            st = statuses[n % 5]
            done = 1 if st == 'full' else 0
            row = {'plan_id': pid, 'student_id': sid, 'subject_id': sj[0],
                   'title': f'{sj[1]} ف{(u % 3) + 1}', 'description': None, 'source': None,
                   'task_type': t, 'day_index': d, 'unit_index': u,
                   'target_count': 20 + (n % 25), 'target_unit': 'تست',
                   'duration_min': 45 + (n % 5) * 15, 'priority': 'normal', 'sort_order': u,
                   'completion_status': st, 'done_count': done, 'is_done': done,
                   'completed_at': now if done else None, 'created_at': now}
            keys = [k for k in row if k in tcols]
            cur.execute(f'INSERT INTO tasks ({",".join(keys)}) VALUES ({",".join("?" * len(keys))})',
                        [row[k] for k in keys])
            n += 1
    for d in range(3):
        row = {'plan_id': pid, 'student_id': sid, 'subject_id': 1, 'title': 'مرور ویژه',
               'task_type': 'review', 'day_index': d, 'unit_index': 8, 'target_count': 30,
               'target_unit': 'تست', 'duration_min': 50, 'priority': 'high', 'sort_order': 1,
               'completion_status': 'pending', 'done_count': 0, 'is_done': 0, 'created_at': now}
        keys = [k for k in row if k in tcols]
        cur.execute(f'INSERT INTO tasks ({",".join(keys)}) VALUES ({",".join("?" * len(keys))})',
                    [row[k] for k in keys])

con.commit()
print(f'tasks={n}')
print('users:', cur.execute('SELECT COUNT(*) FROM users').fetchone()[0])
con.close()
print('DB_WRITTEN', os.path.getsize(OUT), 'bytes')
