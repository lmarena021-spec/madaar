<?php
/**
 * API تسک‌ها — CRUD + toggle
 * actions: list, create, update, delete, move, seed_special, toggle, feedback, publish, copy_week, copy_from_plan, clear_day, clear_plan
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/models.php';
require_once __DIR__ . '/../includes/reporting.php';
require_once __DIR__ . '/../includes/review_scheduler.php';
require_once __DIR__ . '/../includes/log.php';
boot_session();
require_login();
require_csrf();

/** نوع‌هایی که در ENUM پایه‌ی قدیمی نبوده‌اند و نیاز به مهاجرت دارند */
const EXTENDED_TASK_TYPES = ['study_test','textbook','descriptive','analysis','special','mock'];

$u = current_user();
$me = (int)$u['id'];
$role = $u['role'];
$json = str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') ? body_json() : [];
$action = (string)(input('action') ?: ($json['action'] ?? ''));
$in = array_merge($_POST, $json);
task_status_schema_ready();

/* ---- مجوز: مشاور صاحب برنامه؟ یا دانش‌آموز صاحب تسک؟ ---- */
function plan_owned_by_advisor(int $planId, int $advisorId, string $role): bool {
    $st = db()->prepare('SELECT advisor_id FROM plans WHERE id=?');
    $st->execute([$planId]);
    $p = $st->fetch();
    if (!$p) return false;
    return $role === 'admin' || (int)$p['advisor_id'] === $advisorId;
}
function task_row(int $id): ?array {
    $st = db()->prepare('SELECT t.*, p.advisor_id, p.status plan_status FROM tasks t JOIN plans p ON p.id=t.plan_id WHERE t.id=?');
    $st->execute([$id]);
    return $st->fetch() ?: null;
}
function rendered_plan_tasks(int $planId): array {
    $st = db()->prepare('SELECT id FROM tasks WHERE plan_id=? ORDER BY day_index,unit_index,sort_order,id');
    $st->execute([$planId]);
    $tasks=[];
    foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $id) $tasks[] = render_task(task_row((int)$id));
    return $tasks;
}
/** Restore a task snapshot without changing its original ID. */
function restore_task_snapshot(array $snapshot, int $planId, int $studentId): array {
    if (isset($snapshot['plan_id']) && (int)$snapshot['plan_id'] !== $planId) throw new RuntimeException('این تسک متعلق به برنامهٔ دیگری است.');
    $id = (int)($snapshot['id'] ?? 0);
    if ($id < 1) throw new RuntimeException('شناسهٔ تسک برای بازگردانی معتبر نیست.');
    $type = in_array($snapshot['task_type'] ?? '', array_keys(TASK_TYPES), true) ? $snapshot['task_type'] : 'study';
    if (in_array($type, EXTENDED_TASK_TYPES, true) && !ensure_extended_task_types()) throw new RuntimeException('ساختار دیتابیس برای نوع این تسک آماده نیست.');
    $day = max(0, min(6, (int)($snapshot['day_index'] ?? 0)));
    $unit = max(1, min(8, (int)($snapshot['unit_index'] ?? 1)));
    $existingId = db()->prepare('SELECT COUNT(*) FROM tasks WHERE id=?');
    $existingId->execute([$id]);
    if ((int)$existingId->fetchColumn() > 0) throw new RuntimeException('این تسک از قبل وجود دارد؛ بازگردانی متوقف شد.');
    $occupied = db()->prepare('SELECT COUNT(*) FROM tasks WHERE plan_id=? AND day_index=? AND unit_index=?');
    $occupied->execute([$planId, $day, $unit]);
    $occupiedCount = (int)$occupied->fetchColumn();
    if ($unit !== 8 && $occupiedCount > 0) throw new RuntimeException('خانهٔ اصلی دیگر خالی نیست؛ تسک دیگری بازنویسی نشد.');
    if ($unit === 8 && $occupiedCount >= 3) throw new RuntimeException('واحد ویژه پر است؛ ابتدا یک تسک را جابه‌جا کنید.');

    $subject = !empty($snapshot['subject_id']) ? (int)$snapshot['subject_id'] : null;
    $title = trim((string)($snapshot['title'] ?? '')) ?: default_task_title($type, $subject);
    $description = trim((string)($snapshot['description'] ?? '')) ?: null;
    $source = trim((string)($snapshot['source'] ?? '')) ?: null;
    $target = ($snapshot['target_count'] ?? '') !== '' && ($snapshot['target_count'] ?? null) !== null ? max(0, (int)$snapshot['target_count']) : null;
    $targetUnit = trim((string)($snapshot['target_unit'] ?? 'تست')) ?: 'تست';
    $duration = ($snapshot['duration_min'] ?? '') !== '' && ($snapshot['duration_min'] ?? null) !== null ? max(0, (int)$snapshot['duration_min']) : null;
    $priority = in_array($snapshot['priority'] ?? '', ['low','normal','high'], true) ? $snapshot['priority'] : 'normal';
    $sort = max(0, (int)($snapshot['sort_order'] ?? 0));
    $hasSource = ensure_source_column();
    $values = [
        $id, $planId, $studentId, $subject, $title, $description,
        $type, $day, $unit, $target, $targetUnit, $duration, $priority, $sort,
        max(0, (int)($snapshot['done_count'] ?? 0)), !empty($snapshot['is_done']) ? 1 : 0,
        in_array($snapshot['completion_status'] ?? '', ['pending','full','partial','missed'], true) ? $snapshot['completion_status'] : 'pending',
        isset($snapshot['course_percent']) && $snapshot['course_percent'] !== '' ? max(0, min(100, (int)$snapshot['course_percent'])) : null,
        $snapshot['student_feeling'] ?? null, $snapshot['student_note'] ?? null,
        $snapshot['completed_at'] ?? null, $snapshot['status_updated_at'] ?? null,
        $snapshot['advisor_feedback'] ?? null, $snapshot['feedback_at'] ?? null,
    ];
    if ($hasSource) {
        array_splice($values, 6, 0, [$source]);
        $ins = db()->prepare('INSERT INTO tasks (id,plan_id,student_id,subject_id,title,description,source,task_type,day_index,unit_index,target_count,target_unit,duration_min,priority,sort_order,done_count,is_done,completion_status,course_percent,student_feeling,student_note,completed_at,status_updated_at,advisor_feedback,feedback_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
    } else {
        $ins = db()->prepare('INSERT INTO tasks (id,plan_id,student_id,subject_id,title,description,task_type,day_index,unit_index,target_count,target_unit,duration_min,priority,sort_order,done_count,is_done,completion_status,course_percent,student_feeling,student_note,completed_at,status_updated_at,advisor_feedback,feedback_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
    }
    $ins->execute($values);
    return render_task(task_row($id));
}
function default_task_title(string $type, ?int $subjectId = null): string {
    if ($type === 'reading') return 'روزخوانی';
    if ($type === 'exam') return 'آزمونک';
    if ($subjectId) {
        $st = db()->prepare('SELECT name FROM subjects WHERE id=?');
        $st->execute([$subjectId]);
        $name = trim((string)$st->fetchColumn());
        if ($name !== '') {
            return match ($type) {
                'test' => $name . ' تست',
                'study_test' => $name . ' درسنامه + تست',
                'study' => $name . ' درسنامه',
                'review' => $name . ' مرور',
                'textbook' => $name . ' کتاب درسی',
                'descriptive' => $name . ' سوال تشریحی',
                'analysis' => $name . ' تحلیل آزمون',
                'mock' => $name . ' آزمون',
                'special' => $name,
                default => $name,
            };
        }
    }
    return TASK_TYPES[$type]['label'] ?? 'تسک';
}
function seed_special_tasks(int $planId, int $readingMin = 45, int $examMin = 50): int {
    $st = db()->prepare('SELECT * FROM plans WHERE id=? LIMIT 1');
    $st->execute([$planId]);
    $plan = $st->fetch();
    if (!$plan) return 0;
    $readingMin = max(0, min(600, $readingMin));
    $examMin    = max(0, min(600, $examMin));
    $ins = db()->prepare('INSERT INTO tasks (plan_id,student_id,title,task_type,day_index,unit_index,target_count,target_unit,duration_min,priority,sort_order) VALUES (?,?,?,?,?,?,?,?,?,?,?)');
    $added = 0;
    for ($day=0; $day<7; $day++) {
        $chk = db()->prepare('SELECT title, task_type FROM tasks WHERE plan_id=? AND day_index=? AND unit_index=8');
        $chk->execute([$planId,$day]);
        $hasReading = false; $hasExam = false; $hasReview = false;
        foreach ($chk->fetchAll() as $r) {
            if ($r['task_type']==='reading' || trim((string)$r['title'])==='روزخوانی') $hasReading = true;
            if ($r['task_type']==='exam' || trim((string)$r['title'])==='آزمونک') $hasExam = true;
            if ($r['task_type']==='review' || trim((string)$r['title'])==='مرور ویژه') $hasReview = true;
        }
        $sortq = db()->prepare('SELECT COALESCE(MAX(sort_order),0)+1 FROM tasks WHERE plan_id=? AND day_index=? AND unit_index=8');
        $sortq->execute([$planId,$day]);
        $sort = (int)$sortq->fetchColumn();
        if (!$hasReading) { $ins->execute([$planId,$plan['student_id'],'روزخوانی','reading',$day,8,1,'ساعت',$readingMin,'normal',$sort++]); $added++; }
        if (!$hasReview)  { $ins->execute([$planId,$plan['student_id'],'مرور ویژه','review',$day,8,15,'دقیقه',15,'normal',$sort++]); $added++; }
        if (!$hasExam)    { $ins->execute([$planId,$plan['student_id'],'آزمونک','exam',$day,8,50,'دقیقه',$examMin,'normal',$sort++]); $added++; }
    }
    return $added;
}


function normalize_plan_unit_capacity(int $planId): void {
    try {
        // واحدهای عادی: از هر روز/واحد فقط یک تسک باقی بماند.
        db()->prepare("DELETE t1 FROM tasks t1
            JOIN tasks t2 ON t1.plan_id=t2.plan_id
             AND t1.day_index=t2.day_index
             AND t1.unit_index=t2.unit_index
             AND t1.unit_index<>8
             AND t1.id>t2.id
            WHERE t1.plan_id=?")->execute([$planId]);
    } catch (Throwable $e) {}

    // واحد ویژه: حداکثر سه تسک در هر روز؛ سازگار با MySQL 5.7 و 8.
    try {
        $st = db()->prepare('SELECT id, day_index FROM tasks WHERE plan_id=? AND unit_index=8 ORDER BY day_index, sort_order, id');
        $st->execute([$planId]);
        $seen = [];
        $deleteIds = [];
        foreach ($st->fetchAll() as $r) {
            $d = (int)$r['day_index'];
            $seen[$d] = ($seen[$d] ?? 0) + 1;
            if ($seen[$d] > 3) $deleteIds[] = (int)$r['id'];
        }
        if ($deleteIds) {
            $ph = implode(',', array_fill(0, count($deleteIds), '?'));
            db()->prepare("DELETE FROM tasks WHERE id IN ($ph)")->execute($deleteIds);
        }
    } catch (Throwable $e) {}
}

function ensure_extended_task_types(): bool {
    static $checked = null;
    if ($checked !== null) return $checked;
    try {
        $st = db()->query("SHOW COLUMNS FROM tasks LIKE 'task_type'");
        $col = $st->fetch();
        $type = (string)($col['Type'] ?? '');
        $hasAll = str_contains($type, "'study_test'") && str_contains($type, "'textbook'") && str_contains($type, "'descriptive'")
               && str_contains($type, "'analysis'") && str_contains($type, "'special'") && str_contains($type, "'mock'");
        if (!$hasAll) {
            db()->exec("ALTER TABLE tasks MODIFY task_type ENUM('test','study','study_test','review','textbook','descriptive','exam','reading','custom','analysis','special','mock') NOT NULL DEFAULT 'study'");
        }
        return $checked = true;
    } catch (Throwable $e) {
        return $checked = false;
    }
}

/** اطمینان از وجود ستون «منبع» (source) */
function ensure_source_column(): bool {
    static $ok = null;
    if ($ok !== null) return $ok;
    try {
        $st = db()->query("SHOW COLUMNS FROM tasks LIKE 'source'");
        if ($st->fetch()) return $ok = true;
        db()->exec("ALTER TABLE tasks ADD COLUMN source VARCHAR(120) DEFAULT NULL AFTER description");
        return $ok = true;
    } catch (Throwable $e) {
        return $ok = false;
    }
}

try {
switch ($action) {

/* ============ ساخت تسک (مشاور) ============ */
case 'create': {
    if (!in_array($role, ['advisor','admin'], true)) json_out(['ok'=>false,'error'=>'دسترسی ندارید'],403);
    $planId  = (int)($in['plan_id'] ?? 0);
    if (!plan_owned_by_advisor($planId, $me, $role)) json_out(['ok'=>false,'error'=>'برنامه نامعتبر'],403);
    $st = db()->prepare('SELECT student_id FROM plans WHERE id=?'); $st->execute([$planId]);
    $studentId = (int)$st->fetchColumn();

    $day  = clamp_int($in['day_index'] ?? 0, 0, 6);
    $unit = clamp_int($in['unit_index'] ?? 1, 1, 8);
    $type = in_array($in['task_type'] ?? '', array_keys(TASK_TYPES), true) ? $in['task_type'] : 'study';
    if (in_array($type, EXTENDED_TASK_TYPES, true) && !ensure_extended_task_types()) json_out(['ok'=>false,'error'=>'برای نوع‌های جدید، فایل sql/upgrade_task_types2.sql را یک‌بار اجرا کنید (یا install.php را باز کنید).'],500);
    $hasSource = ensure_source_column();
    $target = isset($in['target_count']) && $in['target_count']!=='' ? max(0,(int)$in['target_count']) : null;
    $tunit  = trim((string)($in['target_unit'] ?? 'تست')) ?: 'تست';
    $dur    = isset($in['duration_min']) && $in['duration_min']!=='' ? max(0,(int)$in['duration_min']) : null;
    $subj   = isset($in['subject_id']) && $in['subject_id'] ? (int)$in['subject_id'] : null;
    $title = trim((string)($in['title'] ?? ''));
    if ($title === '') $title = default_task_title($type, $subj);
    $desc   = trim((string)($in['description'] ?? '')) ?: null;
    $source = trim((string)($in['source'] ?? '')) ?: null;
    $prio   = in_array($in['priority'] ?? '', ['low','normal','high'], true) ? $in['priority'] : 'normal';

    if ($unit !== 8) {
        // در هر روز/واحد عادی فقط یک تسک مجاز است؛ تسک قبلی همان خانه جایگزین می‌شود.
        db()->prepare('DELETE FROM tasks WHERE plan_id=? AND day_index=? AND unit_index=?')->execute([$planId,$day,$unit]);
    } else {
        $cntSpecial = db()->prepare('SELECT COUNT(*) FROM tasks WHERE plan_id=? AND day_index=? AND unit_index=8');
        $cntSpecial->execute([$planId,$day]);
        if ((int)$cntSpecial->fetchColumn() >= 3) json_out(['ok'=>false,'error'=>'در واحد ویژه هر روز حداکثر سه تسک قابل ثبت است'],422);
    }

    $sortq = db()->prepare('SELECT COALESCE(MAX(sort_order),0)+1 FROM tasks WHERE plan_id=? AND day_index=? AND unit_index=?');
    $sortq->execute([$planId,$day,$unit]); $sort=(int)$sortq->fetchColumn();

    if ($hasSource) {
        $ins = db()->prepare('INSERT INTO tasks (plan_id,student_id,subject_id,title,description,source,task_type,day_index,unit_index,target_count,target_unit,duration_min,priority,sort_order) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
        $ins->execute([$planId,$studentId,$subj,$title,$desc,$source,$type,$day,$unit,$target,$tunit,$dur,$prio,$sort]);
    } else {
        $ins = db()->prepare('INSERT INTO tasks (plan_id,student_id,subject_id,title,description,task_type,day_index,unit_index,target_count,target_unit,duration_min,priority,sort_order) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)');
        $ins->execute([$planId,$studentId,$subj,$title,$desc,$type,$day,$unit,$target,$tunit,$dur,$prio,$sort]);
    }
    $id = (int)db()->lastInsertId();
    // یادگیری انتخاب برای پرکردن خودکار هوشمند (فقط برای ساخت دستی، نه کپی)
    if (empty($in['_no_learn'])) {
        remember_task_choice($me, ['task_type'=>$type,'unit_index'=>$unit,'subject_id'=>$subj,
            'target_count'=>$target,'target_unit'=>$tunit,'duration_min'=>$dur,'priority'=>$prio,'source'=>$source]);
    }
    log_activity($me, 'plan_updated', 'task', $id, ['عملیات' => 'افزودن تسک', 'عنوان' => $title, 'دانش‌آموز' => db()->query("SELECT full_name FROM users WHERE id=$studentId")->fetchColumn()]);
    json_out(['ok'=>true,'task'=>render_task(task_row($id))]);
}

/* ============ ویرایش تسک (مشاور) ============ */
case 'update': {
    if (!in_array($role, ['advisor','admin'], true)) json_out(['ok'=>false,'error'=>'دسترسی ندارید'],403);
    $id = (int)($in['id'] ?? 0); $t = task_row($id);
    if (!$t || !plan_owned_by_advisor((int)$t['plan_id'],$me,$role)) json_out(['ok'=>false,'error'=>'تسک یافت نشد'],404);
    $type = in_array($in['task_type'] ?? '', array_keys(TASK_TYPES), true) ? $in['task_type'] : $t['task_type'];
    if (in_array($type, EXTENDED_TASK_TYPES, true) && !ensure_extended_task_types()) json_out(['ok'=>false,'error'=>'برای نوع‌های جدید، فایل sql/upgrade_task_types2.sql را یک‌بار اجرا کنید (یا install.php را باز کنید).'],500);
    $hasSource = ensure_source_column();
    $target = ($in['target_count'] ?? '')!=='' ? max(0,(int)$in['target_count']) : null;
    $tunit  = trim((string)($in['target_unit'] ?? $t['target_unit'])) ?: 'تست';
    $dur    = ($in['duration_min'] ?? '')!=='' ? max(0,(int)$in['duration_min']) : null;
    $subj   = isset($in['subject_id']) && $in['subject_id'] ? (int)$in['subject_id'] : null;
    $title = trim((string)($in['title'] ?? $t['title']));
    if ($title === '') $title = default_task_title($type, $subj);
    $desc   = trim((string)($in['description'] ?? '')) ?: null;
    $source = isset($in['source']) ? (trim((string)$in['source']) ?: null) : ($t['source'] ?? null);
    $prio   = in_array($in['priority'] ?? '', ['low','normal','high'], true) ? $in['priority'] : $t['priority'];
    if ($hasSource) {
        $up = db()->prepare('UPDATE tasks SET title=?,description=?,source=?,task_type=?,target_count=?,target_unit=?,duration_min=?,subject_id=?,priority=? WHERE id=?');
        $up->execute([$title,$desc,$source,$type,$target,$tunit,$dur,$subj,$prio,$id]);
    } else {
        $up = db()->prepare('UPDATE tasks SET title=?,description=?,task_type=?,target_count=?,target_unit=?,duration_min=?,subject_id=?,priority=? WHERE id=?');
        $up->execute([$title,$desc,$type,$target,$tunit,$dur,$subj,$prio,$id]);
    }
    if (empty($in['_no_learn'])) {
        remember_task_choice($me, ['task_type'=>$type,'unit_index'=>(int)$t['unit_index'],'subject_id'=>$subj,
            'target_count'=>$target,'target_unit'=>$tunit,'duration_min'=>$dur,'priority'=>$prio,'source'=>$source]);
    }
    log_activity($me, 'plan_updated', 'task', $id, ['عملیات' => 'ویرایش مشخصات تسک', 'عنوان' => $title]);
    json_out(['ok'=>true,'task'=>render_task(task_row($id))]);
}

/* ============ بازگردانی حذف / ایجاد ============ */
case 'restore_task': {
    if (!in_array($role, ['advisor','admin'], true)) json_out(['ok'=>false,'error'=>'دسترسی ندارید'],403);
    $snapshot = $in['task'] ?? null;
    $planId = (int)($in['plan_id'] ?? (is_array($snapshot) ? ($snapshot['plan_id'] ?? 0) : 0));
    if (!is_array($snapshot) || !$planId || !plan_owned_by_advisor($planId,$me,$role)) json_out(['ok'=>false,'error'=>'اطلاعات بازگردانی معتبر نیست'],403);
    $p = db()->prepare('SELECT student_id FROM plans WHERE id=?'); $p->execute([$planId]); $studentId=(int)$p->fetchColumn();
    try {
        $restored = restore_task_snapshot($snapshot,$planId,$studentId);
        json_out(['ok'=>true,'task'=>$restored]);
    } catch (Throwable $e) { json_out(['ok'=>false,'error'=>$e->getMessage()],409); }
}
case 'restore_tasks': {
    if (!in_array($role, ['advisor','admin'], true)) json_out(['ok'=>false,'error'=>'دسترسی ندارید'],403);
    $planId = (int)($in['plan_id'] ?? 0); $snapshots = $in['tasks'] ?? null;
    if (!$planId || !is_array($snapshots) || count($snapshots) > 300 || !plan_owned_by_advisor($planId,$me,$role)) json_out(['ok'=>false,'error'=>'اطلاعات بازگردانی معتبر نیست'],403);
    $p = db()->prepare('SELECT student_id FROM plans WHERE id=?'); $p->execute([$planId]); $studentId=(int)$p->fetchColumn();
    try {
        db()->beginTransaction(); $restored=[];
        foreach ($snapshots as $snapshot) {
            if (!is_array($snapshot)) throw new RuntimeException('ساختار یکی از تسک‌ها معتبر نیست.');
            $restored[] = restore_task_snapshot($snapshot,$planId,$studentId);
        }
        db()->commit();
        json_out(['ok'=>true,'tasks'=>$restored]);
    } catch (Throwable $e) {
        if (db()->inTransaction()) db()->rollBack();
        json_out(['ok'=>false,'error'=>'بازگردانی کامل نشد؛ تغییرات نیمه‌کاره ذخیره نشد. '.$e->getMessage()],409);
    }
}
case 'undo_replace_plan': {
    if (!in_array($role, ['advisor','admin'], true)) json_out(['ok'=>false,'error'=>'دسترسی ندارید'],403);
    $planId=(int)($in['plan_id']??0); $snapshots=$in['tasks']??null; $expectedIds=$in['expected_ids']??null;
    if (!$planId || !is_array($snapshots) || count($snapshots)>300 || !is_array($expectedIds) || count($expectedIds)>300 || !plan_owned_by_advisor($planId,$me,$role)) json_out(['ok'=>false,'error'=>'اطلاعات بازگردانی معتبر نیست'],403);
    $p=db()->prepare('SELECT student_id FROM plans WHERE id=?'); $p->execute([$planId]); $studentId=(int)$p->fetchColumn();
    try {
        db()->beginTransaction();
        $st=db()->prepare('SELECT id FROM tasks WHERE plan_id=? ORDER BY id'); $st->execute([$planId]);
        $current=array_map('intval',$st->fetchAll(PDO::FETCH_COLUMN));
        $expected=array_map('intval',$expectedIds); sort($expected);
        if ($current !== $expected) throw new RuntimeException('برنامه پس از کپی تغییر کرده؛ برای جلوگیری از حذف تغییرات جدید، واگرد متوقف شد.');
        db()->prepare('DELETE FROM tasks WHERE plan_id=?')->execute([$planId]);
        foreach ($snapshots as $snapshot) {
            if (!is_array($snapshot)) throw new RuntimeException('ساختار یکی از تسک‌ها معتبر نیست.');
            restore_task_snapshot($snapshot,$planId,$studentId);
        }
        $priorPlan = $in['prior_plan'] ?? null;
        if (is_array($priorPlan)) {
            $status = in_array($priorPlan['status'] ?? '', ['draft','published'], true) ? $priorPlan['status'] : 'draft';
            $title = trim((string)($priorPlan['title'] ?? ''));
            $note = isset($priorPlan['note']) ? (string)$priorPlan['note'] : null;
            $publishedAt = $priorPlan['published_at'] ?? null;
            db()->prepare('UPDATE plans SET title=?,status=?,note=?,published_at=? WHERE id=?')->execute([$title,$status,$note,$publishedAt,$planId]);
        }
        db()->commit();
        json_out(['ok'=>true,'tasks'=>rendered_plan_tasks($planId),'prior_plan'=>$priorPlan]);
    } catch (Throwable $e) {
        if (db()->inTransaction()) db()->rollBack();
        json_out(['ok'=>false,'error'=>'برگرداندن برنامه انجام نشد؛ تغییر نیمه‌کاره ذخیره نشد. '.$e->getMessage()],409);
    }
}
case 'undo_creates': {
    if (!in_array($role, ['advisor','admin'], true)) json_out(['ok'=>false,'error'=>'دسترسی ندارید'],403);
    $tasks = $in['tasks'] ?? null; $planId = (int)($in['plan_id'] ?? 0);
    if (!$planId || !is_array($tasks) || count($tasks) > 300 || !plan_owned_by_advisor($planId,$me,$role)) json_out(['ok'=>false,'error'=>'اطلاعات واگرد معتبر نیست'],403);
    try {
        foreach ($tasks as $expected) {
            if (!is_array($expected)) throw new RuntimeException('اطلاعات یکی از تسک‌ها معتبر نیست.');
            $row = task_row((int)($expected['id'] ?? 0));
            if (!$row || (int)$row['plan_id'] !== $planId || (int)$row['day_index'] !== (int)($expected['day_index'] ?? -1) || (int)$row['unit_index'] !== (int)($expected['unit_index'] ?? -1)) {
                throw new RuntimeException('یکی از تسک‌ها از زمان ایجاد تغییر کرده؛ واگرد امن متوقف شد.');
            }
        }
        db()->beginTransaction();
        $del = db()->prepare('DELETE FROM tasks WHERE id=? AND plan_id=?');
        foreach ($tasks as $expected) $del->execute([(int)$expected['id'],$planId]);
        db()->commit();
        json_out(['ok'=>true,'removed'=>count($tasks)]);
    } catch (Throwable $e) {
        if (db()->inTransaction()) db()->rollBack();
        json_out(['ok'=>false,'error'=>$e->getMessage()],409);
    }
}
case 'undo_create': {
    if (!in_array($role, ['advisor','admin'], true)) json_out(['ok'=>false,'error'=>'دسترسی ندارید'],403);
    $id = (int)($in['id'] ?? 0); $created = task_row($id);
    if (!$created || !plan_owned_by_advisor((int)$created['plan_id'],$me,$role)) json_out(['ok'=>false,'error'=>'تسک ایجادشده یافت نشد'],404);
    if ((isset($in['expected_day']) && (int)$created['day_index'] !== (int)$in['expected_day']) || (isset($in['expected_unit']) && (int)$created['unit_index'] !== (int)$in['expected_unit'])) {
        json_out(['ok'=>false,'error'=>'این تسک از زمان ایجاد جابه‌جا شده؛ برای جلوگیری از حذف، واگرد متوقف شد.'],409);
    }
    $snapshot = $in['displaced'] ?? null;
    if ($snapshot !== null && (!is_array($snapshot) || (int)($snapshot['plan_id'] ?? 0) !== (int)$created['plan_id'] || (int)($snapshot['day_index'] ?? -1) !== (int)$created['day_index'] || (int)($snapshot['unit_index'] ?? -1) !== (int)$created['unit_index'])) {
        json_out(['ok'=>false,'error'=>'اطلاعات تسک جایگزین معتبر نیست.'],422);
    }
    try {
        db()->beginTransaction();
        db()->prepare('DELETE FROM tasks WHERE id=?')->execute([$id]);
        $restored = $snapshot === null ? null : restore_task_snapshot($snapshot,(int)$created['plan_id'],(int)$created['student_id']);
        db()->commit();
        json_out(['ok'=>true,'restored'=>$restored]);
    } catch (Throwable $e) {
        if (db()->inTransaction()) db()->rollBack();
        json_out(['ok'=>false,'error'=>'واگرد انجام نشد؛ تغییری از دست نرفته است. '.$e->getMessage()],409);
    }
}

/* ============ حذف تسک ============ */
case 'delete': {
    if (!in_array($role, ['advisor','admin'], true)) json_out(['ok'=>false,'error'=>'دسترسی ندارید'],403);
    $id = (int)($in['id'] ?? 0); $t = task_row($id);
    if (!$t || !plan_owned_by_advisor((int)$t['plan_id'],$me,$role)) json_out(['ok'=>false,'error'=>'تسک یافت نشد'],404);
    db()->prepare('DELETE FROM tasks WHERE id=?')->execute([$id]);
    log_activity($me, 'plan_updated', 'task', $id, ['عملیات' => 'حذف تسک درسی', 'عنوان' => $t['title']]);
    json_out(['ok'=>true]);
}

/* ============ پاک‌کردن یک روز ============ */
case 'clear_day': {
    if (!in_array($role, ['advisor','admin'], true)) json_out(['ok'=>false,'error'=>'دسترسی ندارید'],403);
    $planId=(int)($in['plan_id']??0); $day=clamp_int($in['day_index']??0,0,6);
    if (!plan_owned_by_advisor($planId,$me,$role)) json_out(['ok'=>false,'error'=>'برنامه نامعتبر'],403);
    db()->prepare('DELETE FROM tasks WHERE plan_id=? AND day_index=?')->execute([$planId,$day]);
    json_out(['ok'=>true]);
}

/* ============ پاک‌کردن یک واحد در کل هفته ============ */
case 'clear_unit': {
    if (!in_array($role, ['advisor','admin'], true)) json_out(['ok'=>false,'error'=>'دسترسی ندارید'],403);
    $planId=(int)($in['plan_id']??0); $unit=clamp_int($in['unit_index']??1,1,8);
    if (!plan_owned_by_advisor($planId,$me,$role)) json_out(['ok'=>false,'error'=>'برنامه نامعتبر'],403);
    $del = db()->prepare('DELETE FROM tasks WHERE plan_id=? AND unit_index=?');
    $del->execute([$planId,$unit]);
    json_out(['ok'=>true,'removed'=>$del->rowCount()]);
}


/* ============ حذف کل تسک‌های برنامه ============ */
case 'clear_plan': {
    if (!in_array($role, ['advisor','admin'], true)) json_out(['ok'=>false,'error'=>'دسترسی ندارید'],403);
    $planId=(int)($in['plan_id']??0);
    if (!plan_owned_by_advisor($planId,$me,$role)) json_out(['ok'=>false,'error'=>'برنامه نامعتبر'],403);
    $del = db()->prepare('DELETE FROM tasks WHERE plan_id=?');
    $del->execute([$planId]);
    json_out(['ok'=>true,'removed'=>$del->rowCount()]);
}

/* ============ پیشنهاد هوشمند برای پرکردن خودکار خانه ============ */
case 'suggest': {
    if (!in_array($role, ['advisor','admin'], true)) json_out(['ok'=>false,'error'=>'دسترسی ندارید'],403);
    $unit = isset($in['unit_index']) && $in['unit_index']!=='' ? (int)$in['unit_index'] : null;
    $subj = isset($in['subject_id']) && $in['subject_id']!=='' ? (int)$in['subject_id'] : null;
    json_out(['ok'=>true,'suggestion'=>suggest_task_defaults($me, $unit, $subj)]);
}

/* ============ انتشار / پیش‌نویس برنامه ============ */
case 'publish': {
    if (!in_array($role, ['advisor','admin'], true)) json_out(['ok'=>false,'error'=>'دسترسی ندارید'],403);
    $planId=(int)($in['plan_id']??0); $status = ($in['status']??'published')==='draft'?'draft':'published';
    if (!plan_owned_by_advisor($planId,$me,$role)) json_out(['ok'=>false,'error'=>'برنامه نامعتبر'],403);
    task_status_schema_ready();
    db()->prepare("UPDATE plans SET status=?, published_at=IF(?='published', COALESCE(published_at, NOW()), published_at) WHERE id=?")->execute([$status,$status,$planId]);
    $pInfo = db()->query("SELECT title, student_id FROM plans WHERE id=$planId")->fetch();
    $stName = db()->query("SELECT full_name FROM users WHERE id=" . (int)$pInfo['student_id'])->fetchColumn();
    log_activity($me, $status === 'published' ? 'plan_published' : 'plan_updated', 'plan', $planId, [
        'عنوان برنامه' => $pInfo['title'], 'دانش‌آموز' => $stName, 'وضعیت' => $status === 'published' ? 'انتشار رسمی' : 'پیش‌نویس'
    ]);
    if ($status==='published') {
        $st=db()->prepare('SELECT student_id FROM plans WHERE id=?'); $st->execute([$planId]); $sid=(int)$st->fetchColumn();
        notify($sid,'برنامه‌ی جدید شما آماده شد 📅','مشاور برنامه‌ی این هفته را منتشر کرد.','calendar','student/plan.php');
    }
    json_out(['ok'=>true,'status'=>$status]);
}

/* ============ کپی از هفته قبل ============ */
case 'copy_week': {
    if (!in_array($role, ['advisor','admin'], true)) json_out(['ok'=>false,'error'=>'دسترسی ندارید'],403);
    $planId=(int)($in['plan_id']??0);
    if (!plan_owned_by_advisor($planId,$me,$role)) json_out(['ok'=>false,'error'=>'برنامه نامعتبر'],403);
    $p = db()->prepare('SELECT * FROM plans WHERE id=?'); $p->execute([$planId]); $plan=$p->fetch();
    $prevWeek = date('Y-m-d', strtotime($plan['week_start'].' -7 day'));
    $prev = db()->prepare('SELECT id FROM plans WHERE student_id=? AND week_start=?');
    $prev->execute([$plan['student_id'],$prevWeek]); $prevId=(int)$prev->fetchColumn();
    if (!$prevId) json_out(['ok'=>false,'error'=>'برنامه‌ی هفته‌ی قبل یافت نشد'],404);
    db()->beginTransaction();
    try {
    db()->prepare('DELETE FROM tasks WHERE plan_id=?')->execute([$planId]);
    $rows = plan_tasks($prevId); $n=0;
    $hasSource = ensure_source_column();
    if ($hasSource) {
        $ins = db()->prepare('INSERT INTO tasks (plan_id,student_id,subject_id,title,description,source,task_type,day_index,unit_index,target_count,target_unit,duration_min,priority,sort_order) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
        foreach ($rows as $r) { $ins->execute([$planId,$plan['student_id'],$r['subject_id'],$r['title'],$r['description'],$r['source']??null,$r['task_type'],$r['day_index'],$r['unit_index'],$r['target_count'],$r['target_unit'],$r['duration_min'],$r['priority'],$r['sort_order']]); $n++; }
    } else {
        $ins = db()->prepare('INSERT INTO tasks (plan_id,student_id,subject_id,title,description,task_type,day_index,unit_index,target_count,target_unit,duration_min,priority,sort_order) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)');
        foreach ($rows as $r) { $ins->execute([$planId,$plan['student_id'],$r['subject_id'],$r['title'],$r['description'],$r['task_type'],$r['day_index'],$r['unit_index'],$r['target_count'],$r['target_unit'],$r['duration_min'],$r['priority'],$r['sort_order']]); $n++; }
    }
    normalize_plan_unit_capacity($planId);
    db()->commit();
    } catch (Throwable $e) {
        if (db()->inTransaction()) db()->rollBack();
        throw $e;
    }
    json_out(['ok'=>true,'copied'=>$n,'created_tasks'=>rendered_plan_tasks($planId)]);
}


/* ============ جایگذاری از یکی از برنامه‌های قبلی همین دانش‌آموز ============ */
case 'copy_from_plan': {
    if (!in_array($role, ['advisor','admin'], true)) json_out(['ok'=>false,'error'=>'دسترسی ندارید'],403);
    $planId=(int)($in['plan_id']??0); $sourcePlanId=(int)($in['source_plan_id']??0);
    if (!plan_owned_by_advisor($planId,$me,$role)) json_out(['ok'=>false,'error'=>'برنامه مقصد نامعتبر است'],403);
    if (!plan_owned_by_advisor($sourcePlanId,$me,$role)) json_out(['ok'=>false,'error'=>'برنامه مبدا نامعتبر است'],403);
    $p = db()->prepare('SELECT * FROM plans WHERE id=?'); $p->execute([$planId]); $dest=$p->fetch();
    $p->execute([$sourcePlanId]); $src=$p->fetch();
    if (!$dest || !$src || (int)$dest['student_id'] !== (int)$src['student_id']) json_out(['ok'=>false,'error'=>'برنامه مبدا برای این دانش‌آموز نیست'],422);
    db()->beginTransaction();
    try {
        db()->prepare('DELETE FROM tasks WHERE plan_id=?')->execute([$planId]);
        $rows = plan_tasks($sourcePlanId); $n=0;
        $hasSource = ensure_source_column();
        if ($hasSource) {
            $ins = db()->prepare('INSERT INTO tasks (plan_id,student_id,subject_id,title,description,source,task_type,day_index,unit_index,target_count,target_unit,duration_min,priority,sort_order) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
            foreach ($rows as $r) { $ins->execute([$planId,$dest['student_id'],$r['subject_id'],$r['title'],$r['description'],$r['source']??null,$r['task_type'],$r['day_index'],$r['unit_index'],$r['target_count'],$r['target_unit'],$r['duration_min'],$r['priority'],$r['sort_order']]); $n++; }
        } else {
            $ins = db()->prepare('INSERT INTO tasks (plan_id,student_id,subject_id,title,description,task_type,day_index,unit_index,target_count,target_unit,duration_min,priority,sort_order) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)');
            foreach ($rows as $r) { $ins->execute([$planId,$dest['student_id'],$r['subject_id'],$r['title'],$r['description'],$r['task_type'],$r['day_index'],$r['unit_index'],$r['target_count'],$r['target_unit'],$r['duration_min'],$r['priority'],$r['sort_order']]); $n++; }
        }
        normalize_plan_unit_capacity($planId);
        db()->prepare('UPDATE plans SET status="draft" WHERE id=?')->execute([$planId]);
        db()->commit();
    } catch (Throwable $e) { db()->rollBack(); throw $e; }
    json_out(['ok'=>true,'copied'=>$n,'created_tasks'=>rendered_plan_tasks($planId),'prior_plan'=>[
        'title'=>(string)$dest['title'],'status'=>(string)$dest['status'],'note'=>$dest['note']??null,'published_at'=>$dest['published_at']??null
    ]]);
}

/* ============ کپی کل برنامه به دانش‌آموز دیگر ============ */
case 'copy_to_student': {
    if (!in_array($role, ['advisor','admin'], true)) json_out(['ok'=>false,'error'=>'دسترسی ندارید'],403);
    $planId=(int)($in['plan_id']??0); $targetStudent=(int)($in['student_id']??0);
    if (!plan_owned_by_advisor($planId,$me,$role)) json_out(['ok'=>false,'error'=>'برنامه مبدا نامعتبر است'],403);
    $target = get_user($targetStudent);
    if (!$target || $target['role']!=='student') json_out(['ok'=>false,'error'=>'دانش‌آموز مقصد یافت نشد'],404);
    if ($role !== 'admin' && !empty($target['advisor_id']) && (int)$target['advisor_id'] !== $me) json_out(['ok'=>false,'error'=>'این دانش‌آموز متعلق به شما نیست'],403);
    $p = db()->prepare('SELECT * FROM plans WHERE id=?'); $p->execute([$planId]); $src=$p->fetch();
    if (!$src) json_out(['ok'=>false,'error'=>'برنامه مبدا یافت نشد'],404);
    $targetPlan = find_or_create_plan($targetStudent, (int)$src['advisor_id'], $src['week_start']);
    db()->beginTransaction();
    try {
        db()->prepare('DELETE FROM tasks WHERE plan_id=?')->execute([$targetPlan['id']]);
        $rows = plan_tasks($planId); $n=0;
        $hasSource = ensure_source_column();
        if ($hasSource) {
            $ins = db()->prepare('INSERT INTO tasks (plan_id,student_id,subject_id,title,description,source,task_type,day_index,unit_index,target_count,target_unit,duration_min,priority,sort_order) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
            foreach ($rows as $r) {
                $ins->execute([$targetPlan['id'],$targetStudent,$r['subject_id'],$r['title'],$r['description'],$r['source']??null,$r['task_type'],$r['day_index'],$r['unit_index'],$r['target_count'],$r['target_unit'],$r['duration_min'],$r['priority'],$r['sort_order']]);
                $n++;
            }
        } else {
            $ins = db()->prepare('INSERT INTO tasks (plan_id,student_id,subject_id,title,description,task_type,day_index,unit_index,target_count,target_unit,duration_min,priority,sort_order) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)');
            foreach ($rows as $r) {
                $ins->execute([$targetPlan['id'],$targetStudent,$r['subject_id'],$r['title'],$r['description'],$r['task_type'],$r['day_index'],$r['unit_index'],$r['target_count'],$r['target_unit'],$r['duration_min'],$r['priority'],$r['sort_order']]);
                $n++;
            }
        }
        normalize_plan_unit_capacity((int)$targetPlan['id']);
        db()->prepare('UPDATE plans SET title=?, status="draft", note=? WHERE id=?')->execute([$src['title'], $src['note'], $targetPlan['id']]);
        db()->commit();
    } catch (Throwable $e) { db()->rollBack(); throw $e; }
    json_out(['ok'=>true,'copied'=>$n,'target_plan'=>(int)$targetPlan['id']]);
}

/* ============ جابه‌جایی تسک با Drag & Drop (مشاور) ============ */
case 'move': {
    if (!in_array($role, ['advisor','admin'], true)) json_out(['ok'=>false,'error'=>'دسترسی ندارید'],403);
    $id = (int)($in['id'] ?? 0); $t = task_row($id);
    if (!$t || !plan_owned_by_advisor((int)$t['plan_id'],$me,$role)) json_out(['ok'=>false,'error'=>'تسک یافت نشد'],404);
    $day = clamp_int($in['day_index'] ?? $t['day_index'], 0, 6);
    $unit = clamp_int($in['unit_index'] ?? $t['unit_index'], 1, 8);
    if ($unit !== 8) {
        db()->prepare('DELETE FROM tasks WHERE plan_id=? AND day_index=? AND unit_index=? AND id<>?')->execute([$t['plan_id'],$day,$unit,$id]);
    } else {
        $cntSpecial = db()->prepare('SELECT COUNT(*) FROM tasks WHERE plan_id=? AND day_index=? AND unit_index=8 AND id<>?');
        $cntSpecial->execute([$t['plan_id'],$day,$id]);
        if ((int)$cntSpecial->fetchColumn() >= 3) json_out(['ok'=>false,'error'=>'در واحد ویژه هر روز حداکثر سه تسک قابل ثبت است'],422);
    }
    $sortq = db()->prepare('SELECT COALESCE(MAX(sort_order),0)+1 FROM tasks WHERE plan_id=? AND day_index=? AND unit_index=?');
    $sortq->execute([$t['plan_id'],$day,$unit]); $sort=(int)$sortq->fetchColumn();
    db()->prepare('UPDATE tasks SET day_index=?, unit_index=?, sort_order=? WHERE id=?')->execute([$day,$unit,$sort,$id]);
    json_out(['ok'=>true,'task'=>render_task(task_row($id))]);
}

/* ============ بازگردانی یک جابه‌جایی (اتمی، بدون از دست‌رفتن تسک مقصد) ============ */
case 'undo_move': {
    if (!in_array($role, ['advisor','admin'], true)) json_out(['ok'=>false,'error'=>'دسترسی ندارید'],403);

    $id = (int)($in['id'] ?? 0);
    $t = task_row($id);
    if (!$t || !plan_owned_by_advisor((int)$t['plan_id'],$me,$role)) json_out(['ok'=>false,'error'=>'تسک یافت نشد'],404);

    if (!isset($in['from_day'],$in['from_unit'],$in['to_day'],$in['to_unit'])) {
        json_out(['ok'=>false,'error'=>'نشانی خانهٔ اصلی یا مقصد ارسال نشده است.'],422);
    }
    $fromDay = clamp_int($in['from_day'], 0, 6);
    $fromUnit = clamp_int($in['from_unit'], 1, 8);
    $toDay = clamp_int($in['to_day'], 0, 6);
    $toUnit = clamp_int($in['to_unit'], 1, 8);
    if ((int)$t['day_index'] !== $fromDay || (int)$t['unit_index'] !== $fromUnit) {
        json_out(['ok'=>false,'error'=>'این تسک بعد از جابه‌جایی تغییر کرده؛ برای جلوگیری از حذف داده، بازگردانی انجام نشد.'],409);
    }

    $displaced = $in['displaced'] ?? null;
    if ($displaced !== null && (!is_array($displaced) || $fromUnit === 8)) {
        json_out(['ok'=>false,'error'=>'اطلاعات تسک جایگزین برای بازگردانی معتبر نیست.'],422);
    }

    // مقصد قبلی باید همچنان خالی باشد؛ هیچ تسک تازه‌ای را بی‌صدا حذف نمی‌کنیم.
    $occupied = db()->prepare('SELECT COUNT(*) FROM tasks WHERE plan_id=? AND day_index=? AND unit_index=? AND id<>?');
    $occupied->execute([(int)$t['plan_id'],$toDay,$toUnit,$id]);
    $occupiedCount = (int)$occupied->fetchColumn();
    if ($toUnit !== 8 && $occupiedCount > 0) {
        json_out(['ok'=>false,'error'=>'خانهٔ قبلی دیگر خالی نیست؛ ابتدا تسک آن خانه را جابه‌جا کن.'],409);
    }
    if ($toUnit === 8 && $occupiedCount >= 3) {
        json_out(['ok'=>false,'error'=>'واحد ویژهٔ روز قبلی پر شده؛ ابتدا یک تسک را جابه‌جا کن.'],409);
    }

    try {
        db()->beginTransaction();
        $sortq = db()->prepare('SELECT COALESCE(MAX(sort_order),0)+1 FROM tasks WHERE plan_id=? AND day_index=? AND unit_index=?');
        $sortq->execute([(int)$t['plan_id'],$toDay,$toUnit]);
        $sort = (int)$sortq->fetchColumn();
        db()->prepare('UPDATE tasks SET day_index=?, unit_index=?, sort_order=? WHERE id=?')
            ->execute([$toDay,$toUnit,$sort,$id]);

        $restored = null;
        if ($displaced !== null) {
            $type = in_array($displaced['task_type'] ?? '', array_keys(TASK_TYPES), true) ? $displaced['task_type'] : 'study';
            $hasSource = ensure_source_column();
            $priority = in_array($displaced['priority'] ?? '', ['low','normal','high'], true) ? $displaced['priority'] : 'normal';
            $status = in_array($displaced['completion_status'] ?? '', ['pending','full','partial','missed'], true) ? $displaced['completion_status'] : 'pending';
            $target = ($displaced['target_count'] ?? '') !== '' && $displaced['target_count'] !== null ? max(0,(int)$displaced['target_count']) : null;
            $duration = ($displaced['duration_min'] ?? '') !== '' && $displaced['duration_min'] !== null ? max(0,(int)$displaced['duration_min']) : null;
            $subject = !empty($displaced['subject_id']) ? (int)$displaced['subject_id'] : null;
            $title = trim((string)($displaced['title'] ?? '')) ?: default_task_title($type,$subject);
            $description = trim((string)($displaced['description'] ?? '')) ?: null;
            $source = trim((string)($displaced['source'] ?? '')) ?: null;
            $targetUnit = trim((string)($displaced['target_unit'] ?? 'تست')) ?: 'تست';
            $restoreSort = max(0,(int)($displaced['sort_order'] ?? $sort));
            $restoreId = !empty($displaced['id']) ? (int)$displaced['id'] : null;

            $restoredValues = [
                $restoreId,(int)$t['plan_id'],(int)$t['student_id'],$subject,$title,$description,
                $type,$fromDay,$fromUnit,$target,$targetUnit,$duration,$priority,$restoreSort,
                max(0,(int)($displaced['done_count'] ?? 0)),!empty($displaced['is_done'])?1:0,$status,
                isset($displaced['course_percent']) && $displaced['course_percent'] !== '' ? max(0,min(100,(int)$displaced['course_percent'])) : null,
                trim((string)($displaced['student_feeling'] ?? '')) ?: null,
                trim((string)($displaced['student_note'] ?? '')) ?: null,
                $displaced['completed_at'] ?? null,$displaced['status_updated_at'] ?? null,
                trim((string)($displaced['advisor_feedback'] ?? '')) ?: null,$displaced['feedback_at'] ?? null,
            ];
            if ($hasSource) {
                array_splice($restoredValues, 6, 0, [$source]);
                $ins = db()->prepare('INSERT INTO tasks
                    (id,plan_id,student_id,subject_id,title,description,source,task_type,day_index,unit_index,target_count,target_unit,duration_min,priority,sort_order,done_count,is_done,completion_status,course_percent,student_feeling,student_note,completed_at,status_updated_at,advisor_feedback,feedback_at)
                    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
            } else {
                $ins = db()->prepare('INSERT INTO tasks
                    (id,plan_id,student_id,subject_id,title,description,task_type,day_index,unit_index,target_count,target_unit,duration_min,priority,sort_order,done_count,is_done,completion_status,course_percent,student_feeling,student_note,completed_at,status_updated_at,advisor_feedback,feedback_at)
                    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
            }
            $ins->execute($restoredValues);
            $restored = render_task(task_row((int)db()->lastInsertId()));
        }

        db()->commit();
        log_activity($me, 'plan_updated', 'task', $id, ['عملیات'=>'بازگردانی جابه‌جایی']);
        json_out(['ok'=>true,'task'=>render_task(task_row($id)),'restored'=>$restored]);
    } catch (Throwable $e) {
        if (db()->inTransaction()) db()->rollBack();
        error_log('Madar undo_move error: '.$e->getMessage());
        json_out(['ok'=>false,'error'=>'بازگردانی انجام نشد؛ تغییری از دست نرفته است.'],500);
    }
}

/* ============ افزودن/ترمیم واحد ویژه پیش‌فرض ============ */
case 'seed_special': {
    if (!in_array($role, ['advisor','admin'], true)) json_out(['ok'=>false,'error'=>'دسترسی ندارید'],403);
    $planId=(int)($in['plan_id']??0);
    if (!plan_owned_by_advisor($planId,$me,$role)) json_out(['ok'=>false,'error'=>'برنامه نامعتبر'],403);
    $before = db()->prepare('SELECT id FROM tasks WHERE plan_id=?');
    $before->execute([$planId]);
    $beforeIds = array_fill_keys(array_map('intval',$before->fetchAll(PDO::FETCH_COLUMN)),true);
    $cfg = advisor_settings($me);
    $added = seed_special_tasks($planId, (int)$cfg['special_reading_min'], (int)$cfg['special_exam_min']);
    normalize_plan_unit_capacity($planId);
    $ids = db()->prepare('SELECT id FROM tasks WHERE plan_id=? AND unit_index=8');
    $ids->execute([$planId]);
    $created = [];
    foreach ($ids->fetchAll(PDO::FETCH_COLUMN) as $id) {
        $id = (int)$id;
        if (!isset($beforeIds[$id])) $created[] = render_task(task_row($id));
    }
    json_out(['ok'=>true,'added'=>$added,'created_tasks'=>$created]);
}

/* ============ ثبت وضعیت سه‌حالته تسک توسط دانش‌آموز ============ */
case 'toggle':
case 'set_status': {
    if ($role!=='student') json_out(['ok'=>false,'error'=>'دسترسی ندارید'],403);
    $id=(int)($in['id']??0); $t=task_row($id);
    if (!$t || (int)$t['student_id']!==$me) json_out(['ok'=>false,'error'=>'تسک یافت نشد'],404);
    if ($t['plan_status']!=='published') json_out(['ok'=>false,'error'=>'این برنامه هنوز منتشر نشده'],403);

    $status = (string)($in['status'] ?? '');
    if ($status === '') {
        if (isset($in['done'])) $status = ((string)$in['done']==='1' || $in['done']===true || $in['done']===1) ? 'full' : 'pending';
        else $status = task_status($t)==='full' ? 'pending' : 'full';
    }
    if (!in_array($status, ['pending','full','partial','missed'], true)) json_out(['ok'=>false,'error'=>'وضعیت نامعتبر است'],422);

    $target = $t['target_count']!==null ? (int)$t['target_count'] : 0;
    $doneCount = 0;
    $coursePercent = null;
    $feeling = null;

    if ($status === 'full' || $status === 'partial') {
        if (!isset($in['course_percent']) || $in['course_percent']==='') json_out(['ok'=>false,'error'=>'درصد پوشش/کورس را وارد کن'],422);
        $coursePercent = clamp_int($in['course_percent'], 0, 100);
        if ($target > 0) {
            if (!isset($in['done_count']) || $in['done_count']==='') json_out(['ok'=>false,'error'=>'تعداد انجام‌شده را وارد کن'],422);
            $doneCount = max(0, (int)$in['done_count']);
        } else {
            $doneCount = $status === 'full' ? 1 : 0;
        }
        if (is_feeling_task((string)$t['task_type'])) {
            $feeling = (string)($in['student_feeling'] ?? '');
            if ($feeling === '' || !isset(TASK_FEELINGS[$feeling])) json_out(['ok'=>false,'error'=>'حست نسبت به این تسک را انتخاب کن'],422);
        }
    } elseif ($status === 'missed') {
        $doneCount = 0; $coursePercent = 0;
    } else { // pending / reset
        $doneCount = 0; $coursePercent = null;
    }

    $isDone = $status === 'full' ? 1 : 0;
    $completedAt = in_array($status, ['full','partial'], true) ? date('Y-m-d H:i:s') : null;
    $note = isset($in['student_note']) ? trim((string)$in['student_note']) : $t['student_note'];

    $up=db()->prepare('UPDATE tasks SET completion_status=?, is_done=?, done_count=?, course_percent=?, student_feeling=?, student_note=?, completed_at=?, status_updated_at=? WHERE id=?');
    $now = date('Y-m-d H:i:s');
    $up->execute([$status,$isDone,$doneCount,$coursePercent,$feeling ?: null,$note ?: null,$completedAt,$now,$id]);

    if (in_array($status, ['full','partial'], true)) { review_create_for_task($id); }
    
    $statusPersian = match($status) {
        'full'    => 'کامل انجام شد',
        'partial' => 'ناقص (تا حدودی)',
        'missed'  => 'انجام نشد (از دست رفت)',
        default   => 'در انتظار انجام …'
    };
    log_activity($me, 'task_status_updated', 'task', $id, ['عنوان' => $t['title'], 'وضعیت تسک' => $statusPersian, 'درصد کورس' => $coursePercent !== null ? "{$coursePercent}%" : '-']);

    if ($status === 'full') {
        touch_streak($me);
        notify((int)$t['advisor_id'],'تسک کامل انجام شد', ($u['full_name'].' «'.$t['title'].'» را کامل انجام داد.'),'check','admin/reports.php?student='.$me);
        evaluate_achievements($me);
    } elseif ($status === 'partial') {
        notify((int)$t['advisor_id'],'تسک ناقص ثبت شد', ($u['full_name'].' «'.$t['title'].'» را ناقص انجام داد.'),'info','admin/reports.php?student='.$me);
    } elseif ($status === 'missed') {
        notify((int)$t['advisor_id'],'تسک قرمز شد ✕', ($u['full_name'].' «'.$t['title'].'» را انجام نداده ثبت کرد.'),'warning','admin/reports.php?student='.$me);
    }
    $week = student_week_stats($me);
    // فقط وقتی تمام تسک‌های امروز تعیین‌وضعیت شدن → پیشنهاد گزارش امروز
    $todayReport = null;
    $todayDate = date('Y-m-d');
    [$todayStart,$todayEnd] = report_period('daily', $todayDate);
    if (report_period_has_tasks($me, $todayStart, $todayEnd)
        && report_period_is_closed($me, $todayStart, $todayEnd)
        && !report_is_submitted($me, 'daily', $todayStart)) {
        $todayReport = ['url' => url('student/reports.php?type=daily&date='.$todayStart), 'label' => 'روزانه'];
    }
    json_out(['ok'=>true,'status'=>$status,'is_done'=>$isDone,'done_count'=>$doneCount,'course_percent'=>$coursePercent,
        'student_feeling'=>$feeling,'target'=>$target?:null,'week'=>$week,'streak'=>get_user($me)['streak'],
        'needs_report'=>(bool)$todayReport,'report_url'=>$todayReport['url'] ?? null,'report_label'=>$todayReport['label'] ?? null]);
}

/* ============ یادداشت دانش‌آموز ============ */
case 'note': {
    if ($role!=='student') json_out(['ok'=>false,'error'=>'دسترسی ندارید'],403);
    $id=(int)($in['id']??0); $t=task_row($id);
    if (!$t || (int)$t['student_id']!==$me) json_out(['ok'=>false,'error'=>'تسک یافت نشد'],404);
    $note=trim((string)($in['student_note']??''));
    db()->prepare('UPDATE tasks SET student_note=? WHERE id=?')->execute([$note ?: null,$id]);
    json_out(['ok'=>true]);
}

/* ============ بازخورد مشاور ============ */
case 'feedback': {
    if (!in_array($role, ['advisor','admin'], true)) json_out(['ok'=>false,'error'=>'دسترسی ندارید'],403);
    $id=(int)($in['id']??0); $t=task_row($id);
    if (!$t || !plan_owned_by_advisor((int)$t['plan_id'],$me,$role)) json_out(['ok'=>false,'error'=>'تسک یافت نشد'],404);
    $fb=trim((string)($in['feedback']??''));
    db()->prepare('UPDATE tasks SET advisor_feedback=?, feedback_at=? WHERE id=?')->execute([$fb ?: null,$fb?date('Y-m-d H:i:s'):null,$id]);
    if ($fb) notify((int)$t['student_id'],'بازخورد جدید 💬','مشاور روی «'.$t['title'].'» نظر گذاشت.','message','student/plan.php');
    json_out(['ok'=>true]);
}

/* ============ لایو استاتوس — برای داشبورد ============ */
case 'live_status': {
    if ($role !== 'student') json_out(['ok'=>false,'error'=>'فقط دانش‌آموز'],403);
    $user = get_user($me);
    $todayTasks = student_today_tasks($me);
    $total = count($todayTasks);
    $score = 0; $done = 0; $partial = 0;
    foreach ($todayTasks as $t) {
        $s = task_status($t);
        $sc = task_score($t);
        $score += $sc;
        if ($s === 'full') $done++;
        elseif ($s === 'partial') $partial++;
    }
    $pct = $total ? round($score/$total*100) : 0;
    json_out([
        'ok' => true,
        'streak' => (int)($user['streak'] ?? 0),
        'today_pct' => $pct,
        'today_done' => $done,
        'today_partial' => $partial,
        'today_total' => $total,
        'unread_notif' => unread_notif_count($me),
        'unread_msg' => unread_msg_count($me),
    ]);
}

default:
    json_out(['ok'=>false,'error'=>'عملیات نامعتبر'],400);
}
} catch (Throwable $ex) {
    json_out(['ok'=>false,'error'=> APP_ENV==='development' ? $ex->getMessage() : 'خطای داخلی سرور'],500);
}

/* ---- رندر JSON یک تسک برای فرانت ---- */
function render_task(array $t): array {
    return [
        'id'=>(int)$t['id'],'title'=>$t['title'],'description'=>$t['description'],'source'=>$t['source']??null,
        'task_type'=>$t['task_type'],'type_label'=>TASK_TYPES[$t['task_type']]['label']??$t['task_type'],
        'day_index'=>(int)$t['day_index'],'unit_index'=>(int)$t['unit_index'],
        'target_count'=>$t['target_count']!==null?(int)$t['target_count']:null,'target_unit'=>$t['target_unit'],
        'duration_min'=>$t['duration_min']!==null?(int)$t['duration_min']:null,'priority'=>$t['priority'],
        'is_done'=>(int)$t['is_done'],'done_count'=>(int)$t['done_count'],
        'completion_status'=>task_status($t),'course_percent'=>$t['course_percent']!==null?(int)$t['course_percent']:null,
        'student_feeling'=>$t['student_feeling']??null,'student_note'=>$t['student_note']??null,
        'completed_at'=>$t['completed_at']??null,'status_updated_at'=>$t['status_updated_at']??null,
        'advisor_feedback'=>$t['advisor_feedback']??null,'feedback_at'=>$t['feedback_at']??null,
        'sort_order'=>(int)($t['sort_order']??0),
        'subject_id'=>$t['subject_id']!==null?(int)$t['subject_id']:null,
    ];
}
