// Build a SQLite fixture DB from sql/schema.sql + synthetic demo data.
import { PHP } from '@php-wasm/universal';
import { loadNodeRuntime, useHostFilesystem } from '@php-wasm/node';
import fs from 'node:fs';

const repo = '/home/user/madaar';
const outDb = repo + '/harness/render.db';

const php = new PHP(await loadNodeRuntime('8.4', { emscriptenOptions: { processId: 1 } }));
useHostFilesystem(php);

const schema = fs.readFileSync(repo + '/sql/schema.sql', 'utf8');
const shim = fs.readFileSync(repo + '/harness/shim_db.php', 'utf8');

await php.writeFile('/tmp/schema.sql', schema);
await php.writeFile('/tmp/shim.php', shim);

const code = `<?php
error_reporting(0);
require '/tmp/shim.php';
define('DB_PATH', '/tmp/render.db');
@unlink('/tmp/render.db');
$pdo = new HxPDO();

$sql = file_get_contents('/tmp/schema.sql');
// strip comments, then split on ';' at end-of-statement
$sql = preg_replace('/^\\s*--.*$/m', '', $sql);
$sql = preg_replace('/\\/\\*.*?\\*\\//s', '', $sql);
$stmts = array_filter(array_map('trim', explode(';', $sql)));
$ok = 0; $bad = [];
foreach ($stmts as $st) {
    if ($st === '') continue;
    if (preg_match('/^SET\\s/i', $st)) continue;
    try { $pdo->exec($st); $ok++; }
    catch (Throwable $e) { $bad[] = substr($e->getMessage(),0,90) . ' || ' . substr(preg_replace('/\\s+/',' ',$st),0,70); }
}
echo "schema stmts ok=$ok bad=" . count($bad) . "\\n";
foreach (array_slice($bad, 0, 6) as $b) echo "  ! $b\\n";

// ---------- demo data ----------
$now = time();
$pw = password_hash('demo1234', PASSWORD_DEFAULT);

$pdo->exec("DELETE FROM users");
$ins = $pdo->prepare('INSERT INTO users (id,full_name,username,password,role,status,field,grade,phone,streak,advisor_id,created_at,activated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)');
$users = [
  [1,'دکتر سجاد صیادی','sajjad_sayyadi',$pw,'admin','active',null,null,'09120000001',0,null],
  [2,'سارا محمدی','sara.mohammadi',$pw,'student','active','علوم تجربی','دوازدهم','09120000002',7,1],
  [3,'امیررضا کریمی','amirreza.karimi',$pw,'student','active','ریاضی','یازدهم','09120000003',3,1],
  [4,'امید عباسپور','omid.app',$pw,'student','pending','ریاضی','یازدهم','09120000004',0,1],
  [5,'یاسین بیگی','yasinbeigy',$pw,'student','active','ریاضی','یازدهم','09120000005',5,1],
];
foreach ($users as $u) {
    $ins->execute([$u[0],$u[1],$u[2],$u[3],$u[4],$u[5],$u[6],$u[7],$u[8],$u[9],$u[10],
        date('Y-m-d H:i:s', $now - 86400*30), $u[0]===1?null:date('Y-m-d H:i:s', $now - 86400*20)]);
}

// subjects
$pdo->exec("DELETE FROM subjects");
$subj = $pdo->prepare('INSERT INTO subjects (id,name,color,icon,sort_order,advisor_id) VALUES (?,?,?,?,?,NULL)');
$subjects = [[1,'زیست‌شناسی','#8fd0a6','dna',1],[2,'شیمی','#e0b48a','flask',2],[3,'فیزیک','#8aa8d8','atom',3],
             [4,'ریاضی','#c9a8e0','sigma',4],[5,'ادبیات فارسی','#e0a8b8','book',5],[6,'عربی','#a8d8c9','globe',6],
             [7,'دین و زندگی','#d8cf8a','star',7],[8,'زبان انگلیسی','#8ad8d0','globe',8]];
foreach ($subjects as $s) $subj->execute($s);

// plans
$pdo->exec("DELETE FROM plans");
$planIns = $pdo->prepare('INSERT INTO plans (id,student_id,week_start,status,notes,published_at,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?)');
$weekStart = '2026-12-05'; // Saturday
foreach ([2,3,5] as $i => $sid) {
    $planIns->execute([$i+1, $sid, $weekStart, 'published', null, date('Y-m-d H:i:s'), date('Y-m-d H:i:s'), date('Y-m-d H:i:s')]);
}

// tasks
$pdo->exec("DELETE FROM tasks");
$taskIns = $pdo->prepare('INSERT INTO tasks (plan_id,student_id,subject_id,title,description,task_type,day_index,unit_index,target_count,target_unit,duration_min,priority,sort_order,completion_status,done_count,is_done) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
$types = ['study_test','study_test','study_test','review','book','test_analysis'];
$n = 0;
foreach ([1=>2, 2=>3, 3=>5] as $pid => $sid) {
    for ($d = 0; $d < 7; $d++) {
        for ($u = 1; $u <= 4; $u++) {
            if (($d + $u) % 3 === 0) continue;
            $sj = $subjects[($d*2 + $u) % count($subjects)];
            $t = $types[($d + $u) % count($types)];
            $status = ['full','partial','missed','pending','pending'][$n % 5];
            $done = $status === 'full' ? 1 : 0;
            $taskIns->execute([$pid, $sid, $sj[0], $sj[1] . ' ف' . (($u % 3) + 1), null, $t,
                $d, $u, 20 + ($n % 25), 'تست', 45 + ($n % 5)*15, 'normal', $u, $status, $done, $done]);
            $n++;
        }
    }
    // unit 8 = special
    for ($d = 0; $d < 3; $d++) {
        $taskIns->execute([$pid, $sid, 1, 'مرور ویژه', null, 'review', $d, 8, 30, 'تست', 50, 'high', 1, 'pending', 0, 0]);
    }
}
echo "tasks=$n users=" . count($users) . " plans=3\\n";

// achievements + advisor_settings + notifications tables may exist
foreach (['achievements','notifications','advisor_settings','moods','exams','reviews'] as $t) {
  try { $pdo->query("SELECT COUNT(*) FROM $t")->fetch(); } catch (Throwable $e) {
    echo "  (table missing: $t)\\n";
  }
}
@copy('/tmp/render.db', '${outDb}');
echo "DB_WRITTEN\\n";
`;

const r = await php.run({ code });
console.log((r.text || '').slice(0, 2000));
if (r.errors) console.log('ERR:', String(r.errors).slice(0, 400));
process.exit(0);
