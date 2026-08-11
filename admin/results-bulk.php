<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/classes.php';
$apage = 'results'; $pageTitle = 'Bulk Grade Entry';
require_role('admin', 'staff');
$u = current_user();
$myClasses = accessible_class_levels($pdo, $u);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $classLevel = $_POST['class_level'] ?? '';
    $subject = $_POST['subject'] ?? '';
    $term = $_POST['term'] ?? '';
    $session = trim($_POST['session'] ?? '');
    require_class_access($pdo, $u, $classLevel);

    $validSubjects = array_column(class_subjects($pdo, $classLevel), 'name');
    if (in_array($subject, $validSubjects, true) && $term && $session) {
        $validIds = $pdo->prepare("SELECT id FROM students WHERE class_level = ? AND status = 'active'");
        $validIds->execute([$classLevel]);
        $validIds = array_flip($validIds->fetchAll(PDO::FETCH_COLUMN));

        $stmt = $pdo->prepare("INSERT INTO results (student_id,term,session,subject,ca_score,exam_score,score,grade,remark)
            VALUES (?,?,?,?,?,?,?,?,?)
            ON DUPLICATE KEY UPDATE ca_score = VALUES(ca_score), exam_score = VALUES(exam_score),
                score = VALUES(score), grade = VALUES(grade), remark = VALUES(remark)");
        $saved = 0;
        $caInput = $_POST['ca_score'] ?? [];
        $examInput = $_POST['exam_score'] ?? [];
        foreach ($validIds as $studentId => $_) {
            if (!isset($caInput[$studentId]) && !isset($examInput[$studentId])) continue;
            $ca = $caInput[$studentId] ?? '';
            $exam = $examInput[$studentId] ?? '';
            if ($ca === '' && $exam === '') continue;
            $ca = (float)$ca;
            $exam = (float)$exam;
            $total = $ca + $exam;
            $remark = trim($_POST['remark'][$studentId] ?? '');
            $stmt->execute([$studentId, $term, $session, $subject, $ca, $exam, $total, calc_grade($pdo, $total), $remark]);
            $saved++;
        }
        flash("Saved $saved result(s) for $subject.");
    } else {
        flash('Please select a valid subject, term and session.');
    }
    redirect('/admin/results-bulk.php?class=' . urlencode($classLevel) . '&subject=' . urlencode($subject)
        . '&term=' . urlencode($term) . '&session=' . urlencode($session));
}

$rcSettings = $pdo->query("SELECT * FROM report_card_settings WHERE id = 1")->fetch() ?: ['ca_max' => 40, 'exam_max' => 60];
$selectedClass = $_GET['class'] ?? ($myClasses[0] ?? '');
if (!in_array($selectedClass, $myClasses, true)) $selectedClass = $myClasses[0] ?? '';
$subjects = $selectedClass ? class_subjects($pdo, $selectedClass) : [];
$sessions = $pdo->query("SELECT name FROM academic_sessions ORDER BY sort_order, name")->fetchAll(PDO::FETCH_COLUMN);

$selectedSubject = $_GET['subject'] ?? '';
$selectedTerm = $_GET['term'] ?? 'First';
$selectedSession = $_GET['session'] ?? ($sessions[0] ?? '');

$students = [];
$existing = [];
if ($selectedClass && $selectedSubject) {
    $st = $pdo->prepare("SELECT id, name, admission_no FROM students WHERE class_level = ? AND status = 'active' ORDER BY name");
    $st->execute([$selectedClass]);
    $students = $st->fetchAll();

    if ($students && $selectedTerm && $selectedSession) {
        $ids = array_column($students, 'id');
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $st = $pdo->prepare("SELECT student_id, ca_score, exam_score, remark FROM results
            WHERE subject = ? AND term = ? AND session = ? AND student_id IN ($placeholders)");
        $st->execute(array_merge([$selectedSubject, $selectedTerm, $selectedSession], $ids));
        foreach ($st->fetchAll() as $row) $existing[$row['student_id']] = $row;
    }
}
require __DIR__ . '/_layout.php';
?>
<h1 style="margin-bottom:1.5rem">Bulk Grade Entry</h1>
<p style="margin-bottom:1.5rem"><a href="/admin/results.php?class=<?= esc(urlencode($selectedClass)) ?>">&larr; Back to Results Entry</a></p>

<?php if (!$myClasses): ?>
<div class="panel"><p>You are not assigned to any class yet.</p></div>
<?php else: ?>

<div class="panel">
  <form method="get" style="display:grid;gap:1rem;grid-template-columns:repeat(4,1fr);align-items:end">
    <div><label>Class</label><select name="class" onchange="this.form.submit()">
      <?php foreach ($myClasses as $c): ?><option <?= $c === $selectedClass ? 'selected' : '' ?>><?= esc($c) ?></option><?php endforeach; ?>
    </select></div>
    <div><label>Subject</label><select name="subject" onchange="this.form.submit()">
      <option value="">— Select —</option>
      <?php foreach ($subjects as $sub): ?><option <?= $sub['name'] === $selectedSubject ? 'selected' : '' ?>><?= esc($sub['name']) ?></option><?php endforeach; ?>
    </select></div>
    <div><label>Term</label><select name="term" onchange="this.form.submit()">
      <?php foreach (['First', 'Second', 'Third'] as $t): ?><option <?= $t === $selectedTerm ? 'selected' : '' ?>><?= $t ?></option><?php endforeach; ?>
    </select></div>
    <div><label>Session</label><select name="session" onchange="this.form.submit()">
      <?php foreach ($sessions as $sess): ?><option <?= $sess === $selectedSession ? 'selected' : '' ?>><?= esc($sess) ?></option><?php endforeach; ?>
    </select></div>
  </form>
</div>

<?php if (!$selectedSubject): ?>
<div class="panel"><p>Choose a subject, term and session above to load the grade grid.</p></div>
<?php elseif (!$students): ?>
<div class="panel"><p>No students registered in <?= esc($selectedClass) ?> yet.</p></div>
<?php else: ?>
<div class="panel">
  <h3><?= esc($selectedSubject) ?> — <?= esc($selectedTerm) ?> Term, <?= esc($selectedSession) ?></h3>
  <p style="color:#888;font-size:.9rem;margin:.5rem 0 1rem">CA out of <?= esc($rcSettings['ca_max']) ?>, Exam out of <?= esc($rcSettings['exam_max']) ?>.
    Leave both blank to skip a student. Existing scores for this exact subject/term/session are pre-filled and will be overwritten on save.</p>
  <form method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="class_level" value="<?= esc($selectedClass) ?>">
    <input type="hidden" name="subject" value="<?= esc($selectedSubject) ?>">
    <input type="hidden" name="term" value="<?= esc($selectedTerm) ?>">
    <input type="hidden" name="session" value="<?= esc($selectedSession) ?>">
    <table class="table">
      <tr><th>Admission No</th><th>Name</th><th>CA (0–<?= esc($rcSettings['ca_max']) ?>)</th><th>Exam (0–<?= esc($rcSettings['exam_max']) ?>)</th><th>Remark</th></tr>
      <?php foreach ($students as $s): $cur = $existing[$s['id']] ?? null; ?>
      <tr>
        <td><?= esc($s['admission_no']) ?></td>
        <td><?= esc($s['name']) ?></td>
        <td><input type="number" name="ca_score[<?= $s['id'] ?>]" min="0" max="<?= esc($rcSettings['ca_max']) ?>" step="0.01" style="max-width:100px" value="<?= $cur ? esc($cur['ca_score']) : '' ?>"></td>
        <td><input type="number" name="exam_score[<?= $s['id'] ?>]" min="0" max="<?= esc($rcSettings['exam_max']) ?>" step="0.01" style="max-width:100px" value="<?= $cur ? esc($cur['exam_score']) : '' ?>"></td>
        <td><input name="remark[<?= $s['id'] ?>]" value="<?= $cur ? esc($cur['remark']) : '' ?>"></td>
      </tr>
      <?php endforeach; ?>
    </table>
    <div style="margin-top:1rem"><button class="btn btn-accent">Save All Scores</button></div>
  </form>
</div>
<?php endif; ?>
<?php endif; ?>
<?php require __DIR__ . '/_layout_end.php'; ?>
