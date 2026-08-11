<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/classes.php';
$apage = 'skillsentry'; $pageTitle = 'Skills & Remarks Entry';
require_role('admin', 'staff');
$u = current_user();
$myClasses = accessible_class_levels($pdo, $u);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $classLevel = $_POST['class_level'] ?? '';
    $term = $_POST['term'] ?? '';
    $session = trim($_POST['session'] ?? '');
    $studentId = (int)($_POST['student_id'] ?? 0);
    require_class_access($pdo, $u, $classLevel);

    $st = $pdo->prepare("SELECT id FROM students WHERE id = ? AND class_level = ?");
    $st->execute([$studentId, $classLevel]);

    if ($st->fetch() && $term && $session) {
        $categories = $pdo->query("SELECT id FROM skill_categories")->fetchAll(PDO::FETCH_COLUMN);
        $categories = array_flip($categories);

        $stmt = $pdo->prepare("INSERT INTO student_skills (student_id, category_id, term, session, rating, updated_by)
            VALUES (?,?,?,?,?,?)
            ON DUPLICATE KEY UPDATE rating = VALUES(rating), updated_by = VALUES(updated_by)");
        foreach (($_POST['rating'] ?? []) as $categoryId => $rating) {
            $categoryId = (int)$categoryId;
            if (!isset($categories[$categoryId]) || $rating === '') continue;
            $rating = max(1, min(5, (int)$rating));
            $stmt->execute([$studentId, $categoryId, $term, $session, $rating, $u['id']]);
        }

        $teacherRemark = trim($_POST['teacher_remark'] ?? '');
        $principalRemark = $u['role'] === 'admin' ? trim($_POST['principal_remark'] ?? '') : null;

        if ($u['role'] === 'admin') {
            $pdo->prepare("INSERT INTO report_remarks (student_id, term, session, teacher_remark, principal_remark, updated_by)
                VALUES (?,?,?,?,?,?)
                ON DUPLICATE KEY UPDATE teacher_remark = VALUES(teacher_remark), principal_remark = VALUES(principal_remark), updated_by = VALUES(updated_by)")
                ->execute([$studentId, $term, $session, $teacherRemark, $principalRemark, $u['id']]);
        } else {
            $pdo->prepare("INSERT INTO report_remarks (student_id, term, session, teacher_remark, updated_by)
                VALUES (?,?,?,?,?)
                ON DUPLICATE KEY UPDATE teacher_remark = VALUES(teacher_remark), updated_by = VALUES(updated_by)")
                ->execute([$studentId, $term, $session, $teacherRemark, $u['id']]);
        }
        flash('Skills and remarks saved.');
    } else {
        flash('Please select a valid student, term and session.');
    }
    redirect('/admin/skills-entry.php?class=' . urlencode($classLevel) . '&student=' . urlencode($studentId)
        . '&term=' . urlencode($term) . '&session=' . urlencode($session));
}

$selectedClass = $_GET['class'] ?? ($myClasses[0] ?? '');
if (!in_array($selectedClass, $myClasses, true)) $selectedClass = $myClasses[0] ?? '';

$sessions = $pdo->query("SELECT name FROM academic_sessions ORDER BY sort_order, name")->fetchAll(PDO::FETCH_COLUMN);
$selectedTerm = $_GET['term'] ?? 'First';
$selectedSession = $_GET['session'] ?? ($sessions[0] ?? '');

$classStudents = [];
if ($selectedClass) {
    $st = $pdo->prepare("SELECT id, name, admission_no FROM students WHERE class_level = ? AND status = 'active' ORDER BY name");
    $st->execute([$selectedClass]);
    $classStudents = $st->fetchAll();
}
$selectedStudent = (int)($_GET['student'] ?? ($classStudents[0]['id'] ?? 0));

$categories = $pdo->query("SELECT * FROM skill_categories ORDER BY domain, sort_order, name")->fetchAll();
$ratings = [];
$remark = null;
if ($selectedStudent && $selectedTerm && $selectedSession) {
    $st = $pdo->prepare("SELECT category_id, rating FROM student_skills WHERE student_id = ? AND term = ? AND session = ?");
    $st->execute([$selectedStudent, $selectedTerm, $selectedSession]);
    foreach ($st->fetchAll() as $row) $ratings[$row['category_id']] = $row['rating'];

    $st = $pdo->prepare("SELECT * FROM report_remarks WHERE student_id = ? AND term = ? AND session = ?");
    $st->execute([$selectedStudent, $selectedTerm, $selectedSession]);
    $remark = $st->fetch();
}
require __DIR__ . '/_layout.php';
?>
<h1 style="margin-bottom:1.5rem">Skills &amp; Remarks Entry</h1>

<?php if (!$myClasses): ?>
<div class="panel"><p>You are not assigned to any class yet.</p></div>
<?php elseif (!$categories): ?>
<div class="panel"><p>No skill categories defined yet.<?= $u['role'] === 'admin' ? ' Add some in <a href="/admin/skill-categories.php">Skill Categories</a>.' : '' ?></p></div>
<?php else: ?>

<div class="panel">
  <form method="get" style="display:grid;gap:1rem;grid-template-columns:repeat(4,1fr);align-items:end">
    <div><label>Class</label><select name="class" onchange="this.form.submit()">
      <?php foreach ($myClasses as $c): ?><option <?= $c === $selectedClass ? 'selected' : '' ?>><?= esc($c) ?></option><?php endforeach; ?>
    </select></div>
    <div><label>Student</label><select name="student" onchange="this.form.submit()">
      <?php foreach ($classStudents as $s): ?>
        <option value="<?= $s['id'] ?>" <?= $s['id'] == $selectedStudent ? 'selected' : '' ?>><?= esc($s['name']) ?></option>
      <?php endforeach; ?></select></div>
    <div><label>Term</label><select name="term" onchange="this.form.submit()">
      <?php foreach (['First', 'Second', 'Third'] as $t): ?><option <?= $t === $selectedTerm ? 'selected' : '' ?>><?= $t ?></option><?php endforeach; ?>
    </select></div>
    <div><label>Session</label><select name="session" onchange="this.form.submit()">
      <?php foreach ($sessions as $sess): ?><option <?= $sess === $selectedSession ? 'selected' : '' ?>><?= esc($sess) ?></option><?php endforeach; ?>
    </select></div>
  </form>
</div>

<?php if (!$classStudents): ?>
<div class="panel"><p>No students registered in <?= esc($selectedClass) ?> yet.</p></div>
<?php else: ?>
<div class="panel">
  <form method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="class_level" value="<?= esc($selectedClass) ?>">
    <input type="hidden" name="student_id" value="<?= $selectedStudent ?>">
    <input type="hidden" name="term" value="<?= esc($selectedTerm) ?>">
    <input type="hidden" name="session" value="<?= esc($selectedSession) ?>">

    <?php $domain = null; foreach ($categories as $cat): if ($cat['domain'] !== $domain): $domain = $cat['domain']; ?>
      <h3 style="margin:1.4rem 0 .6rem"><?= ucfirst($domain) ?> Skills</h3>
    <?php endif; ?>
      <div style="display:flex;justify-content:space-between;align-items:center;max-width:480px;margin-bottom:.6rem">
        <label style="font-weight:400;margin:0"><?= esc($cat['name']) ?></label>
        <select name="rating[<?= $cat['id'] ?>]" style="width:110px">
          <?php $cur = $ratings[$cat['id']] ?? 3; for ($i = 1; $i <= 5; $i++): ?>
            <option value="<?= $i ?>" <?= $cur == $i ? 'selected' : '' ?>><?= $i ?> — <?= ['Poor', 'Fair', 'Good', 'Very Good', 'Excellent'][$i - 1] ?></option>
          <?php endfor; ?>
        </select>
      </div>
    <?php endforeach; ?>

    <h3 style="margin:1.4rem 0 .6rem">Remarks</h3>
    <div style="max-width:600px">
      <label>Class Teacher's Remark</label>
      <textarea name="teacher_remark" rows="3"><?= esc($remark['teacher_remark'] ?? '') ?></textarea>
    </div>
    <?php if ($u['role'] === 'admin'): ?>
    <div style="max-width:600px;margin-top:1rem">
      <label>Head of School's Remark</label>
      <textarea name="principal_remark" rows="3"><?= esc($remark['principal_remark'] ?? '') ?></textarea>
    </div>
    <?php endif; ?>

    <div style="margin-top:1.4rem"><button class="btn btn-accent">Save Skills &amp; Remarks</button></div>
  </form>
</div>
<?php endif; ?>
<?php endif; ?>
<?php require __DIR__ . '/_layout_end.php'; ?>
