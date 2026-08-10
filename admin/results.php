<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/classes.php';
$apage = 'results'; $pageTitle = 'Results Entry';
require_role('admin', 'staff');
$u = current_user();
$myClasses = accessible_class_levels($pdo, $u);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'add_subject') {
        require_role('admin');
        $classLevel = $_POST['class_level'] ?? '';
        $name = trim($_POST['name'] ?? '');
        if (in_array($classLevel, all_class_levels($pdo), true) && $name !== '') {
            try {
                $pdo->prepare("INSERT INTO subjects (class_level, name, sort_order) VALUES (?,?,?)")
                    ->execute([$classLevel, $name, (int)($_POST['sort_order'] ?? 0)]);
                flash('Subject added.');
            } catch (PDOException $e) { flash('That subject already exists for this class.'); }
        }
    } elseif ($action === 'delete_subject') {
        require_role('admin');
        $pdo->prepare("DELETE FROM subjects WHERE id = ?")->execute([(int)($_POST['id'] ?? 0)]);
        flash('Subject removed. Past results that used it are kept as-is.');
    } elseif ($action === 'add_result') {
        $classLevel = $_POST['class_level'] ?? '';
        require_class_access($pdo, $u, $classLevel);

        $studentId = (int)($_POST['student_id'] ?? 0);
        $st = $pdo->prepare("SELECT id FROM students WHERE id = ? AND class_level = ?");
        $st->execute([$studentId, $classLevel]);

        $subject = trim($_POST['subject'] ?? '');
        $validSubjects = array_column(class_subjects($pdo, $classLevel), 'name');

        if ($st->fetch() && in_array($subject, $validSubjects, true)) {
            $score = (float)$_POST['score'];
            $grade = $score >= 80 ? 'A' : ($score >= 65 ? 'B' : ($score >= 50 ? 'C' : ($score >= 40 ? 'D' : 'F')));
            $pdo->prepare("INSERT INTO results (student_id,term,session,subject,score,grade,remark) VALUES (?,?,?,?,?,?,?)")
                ->execute([$studentId, $_POST['term'], trim($_POST['session']), $subject, $score, $grade, trim($_POST['remark'] ?? '')]);
            flash('Result saved.');
        } else {
            flash('Please select a valid student and subject for this class.');
        }
    }
    redirect('/admin/results.php?class=' . urlencode($_POST['class_level'] ?? ''));
}

require_role('admin', 'staff');
if (($_GET['export'] ?? '') === 'csv') {
    if ($u['role'] === 'admin') {
        $rows = $pdo->query("SELECT s.admission_no, s.name, r.term, r.session, r.subject, r.score, r.grade, r.remark
            FROM results r JOIN students s ON s.id=r.student_id ORDER BY r.created_at DESC")->fetchAll();
    } else {
        $placeholders = implode(',', array_fill(0, max(count($myClasses), 1), '?'));
        $st = $pdo->prepare("SELECT s.admission_no, s.name, r.term, r.session, r.subject, r.score, r.grade, r.remark
            FROM results r JOIN students s ON s.id=r.student_id WHERE s.class_level IN ($placeholders) ORDER BY r.created_at DESC");
        $st->execute($myClasses ?: ['']);
        $rows = $st->fetchAll();
    }
    csv_export('results.csv',
        ['Admission No', 'Student', 'Term', 'Session', 'Subject', 'Score', 'Grade', 'Remark'],
        $rows);
}

$selectedClass = $_GET['class'] ?? ($myClasses[0] ?? '');
if (!in_array($selectedClass, $myClasses, true)) $selectedClass = $myClasses[0] ?? '';

$classStudents = [];
$subjects = [];
$recent = [];
if ($selectedClass) {
    $st = $pdo->prepare("SELECT id, name, admission_no FROM students WHERE class_level = ? ORDER BY name");
    $st->execute([$selectedClass]);
    $classStudents = $st->fetchAll();

    $subjects = class_subjects($pdo, $selectedClass);

    $st = $pdo->prepare("SELECT r.*, s.name sname FROM results r JOIN students s ON s.id = r.student_id
        WHERE s.class_level = ? ORDER BY r.created_at DESC LIMIT 20");
    $st->execute([$selectedClass]);
    $recent = $st->fetchAll();
}
require __DIR__ . '/_layout.php';
?>
<h1 style="margin-bottom:1.5rem">Results Entry</h1>

<?php if (!$myClasses): ?>
<div class="panel"><p>You are not assigned to any class yet. Ask an admin to assign you one in
  <a href="/admin/class-teachers.php">Class Teachers</a>.</p></div>
<?php else: ?>

<div class="panel">
  <form method="get" style="display:flex;justify-content:space-between;align-items:flex-end;flex-wrap:wrap;gap:1rem">
    <div><label>Class</label><select name="class" onchange="this.form.submit()">
      <?php foreach ($myClasses as $c): ?><option <?= $c === $selectedClass ? 'selected' : '' ?>><?= esc($c) ?></option><?php endforeach; ?>
    </select></div>
    <a href="?export=csv" class="btn btn-accent" style="padding:.5rem 1rem">Export CSV</a>
  </form>
</div>

<?php if ($selectedClass && !$subjects): ?>
<div class="panel"><p>No subjects defined for <?= esc($selectedClass) ?> yet.<?= $u['role'] === 'admin' ? ' Add some below.' : ' Ask an admin to add some.' ?></p></div>
<?php elseif ($selectedClass && !$classStudents): ?>
<div class="panel"><p>No students registered in <?= esc($selectedClass) ?> yet.</p></div>
<?php elseif ($selectedClass): ?>
<div class="panel">
  <h3>Enter a Result</h3>
  <form method="post" style="display:grid;gap:.9rem;grid-template-columns:repeat(3,1fr);margin-top:1rem">
    <?= csrf_field() ?><input type="hidden" name="action" value="add_result">
    <input type="hidden" name="class_level" value="<?= esc($selectedClass) ?>">
    <div><label>Student</label><select name="student_id" required>
      <option value="">— Select —</option>
      <?php foreach ($classStudents as $s): ?>
      <option value="<?= $s['id'] ?>"><?= esc($s['name']) ?> (<?= esc($s['admission_no']) ?>)</option>
      <?php endforeach; ?></select></div>
    <div><label>Subject</label><select name="subject" required>
      <option value="">— Select —</option>
      <?php foreach ($subjects as $sub): ?><option><?= esc($sub['name']) ?></option><?php endforeach; ?>
    </select></div>
    <div><label>Term</label><select name="term"><option>First</option><option>Second</option><option>Third</option></select></div>
    <div><label>Session</label><input name="session" placeholder="2026/2027" required></div>
    <div><label>Score (0–100)</label><input type="number" name="score" min="0" max="100" step="0.01" required></div>
    <div><label>Remark</label><input name="remark"></div>
    <div><button class="btn btn-accent">Save Result</button></div>
  </form>
</div>
<?php endif; ?>

<?php if ($u['role'] === 'admin'): ?>
<div class="panel">
  <h3>Manage Subjects — <?= esc($selectedClass) ?></h3>
  <form method="post" style="display:flex;gap:1rem;align-items:flex-end;margin:1rem 0;flex-wrap:wrap">
    <?= csrf_field() ?><input type="hidden" name="action" value="add_subject">
    <input type="hidden" name="class_level" value="<?= esc($selectedClass) ?>">
    <div><label>Subject Name</label><input name="name" placeholder="e.g. Mathematics" required></div>
    <div><label>Sort Order</label><input type="number" name="sort_order" value="<?= count($subjects) ?>" style="width:90px"></div>
    <div><button class="btn btn-accent">Add Subject</button></div>
  </form>
  <table class="table">
    <tr><th>Subject</th><th>Action</th></tr>
    <?php foreach ($subjects as $sub): ?>
    <tr><td><?= esc($sub['name']) ?></td>
    <td><form method="post" onsubmit="return confirm('Remove this subject?')">
      <?= csrf_field() ?><input type="hidden" name="action" value="delete_subject">
      <input type="hidden" name="id" value="<?= $sub['id'] ?>">
      <button style="background:none;border:none;color:#c62828;cursor:pointer">Remove</button></form></td></tr>
    <?php endforeach; ?>
    <?php if (!$subjects): ?><tr><td colspan="2">No subjects yet.</td></tr><?php endif; ?>
  </table>
</div>
<?php endif; ?>

<div class="panel"><h3>Recent Entries — <?= esc($selectedClass) ?></h3><table class="table">
<tr><th>Student</th><th>Term/Session</th><th>Subject</th><th>Score</th><th>Grade</th></tr>
<?php foreach ($recent as $r): ?>
<tr><td><?= esc($r['sname']) ?></td><td><?= esc($r['term']) ?> / <?= esc($r['session']) ?></td>
<td><?= esc($r['subject']) ?></td><td><?= esc($r['score']) ?></td><td><?= esc($r['grade']) ?></td></tr>
<?php endforeach; ?>
<?php if (!$recent): ?><tr><td colspan="5">No results entered yet.</td></tr><?php endif; ?>
</table></div>
<?php endif; ?>
<?php require __DIR__ . '/_layout_end.php'; ?>
