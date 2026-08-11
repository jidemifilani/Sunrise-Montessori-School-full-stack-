<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/classes.php';
$apage = 'attendance'; $pageTitle = 'Attendance';
require_role('admin','staff');
$u = current_user();
$myClasses = accessible_class_levels($pdo, $u);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $classLevel = $_POST['class_level'] ?? '';
    $date = $_POST['attendance_date'] ?? '';
    require_class_access($pdo, $u, $classLevel);

    if ($date && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        // Only ever write attendance for students who actually belong to this class —
        // never trust the student IDs a client submits without checking.
        $validIds = $pdo->prepare("SELECT id FROM students WHERE class_level = ?");
        $validIds->execute([$classLevel]);
        $validIds = array_flip($validIds->fetchAll(PDO::FETCH_COLUMN));

        $stmt = $pdo->prepare("INSERT INTO attendance (student_id, attendance_date, status, note, marked_by)
            VALUES (?,?,?,?,?)
            ON DUPLICATE KEY UPDATE status = VALUES(status), note = VALUES(note), marked_by = VALUES(marked_by)");
        foreach (($_POST['status'] ?? []) as $studentId => $status) {
            $studentId = (int)$studentId;
            if (!isset($validIds[$studentId])) continue;
            if (!in_array($status, ['present', 'absent', 'late'], true)) continue;
            $note = trim($_POST['note'][$studentId] ?? '');
            $stmt->execute([$studentId, $date, $status, $note ?: null, $u['id']]);
        }
        flash("Attendance saved for $classLevel on " . date('j M Y', strtotime($date)) . '.');
    }
    redirect('/admin/attendance.php?class=' . urlencode($classLevel) . '&date=' . urlencode($date));
}

$selectedClass = $_GET['class'] ?? ($myClasses[0] ?? '');
$selectedDate = $_GET['date'] ?? date('Y-m-d');
if (!in_array($selectedClass, $myClasses, true)) $selectedClass = $myClasses[0] ?? '';

$students = [];
$existing = [];
if ($selectedClass) {
    $st = $pdo->prepare("SELECT id, name, admission_no FROM students WHERE class_level = ? AND status = 'active' ORDER BY name");
    $st->execute([$selectedClass]);
    $students = $st->fetchAll();

    $st2 = $pdo->prepare("SELECT student_id, status, note FROM attendance WHERE attendance_date = ?
        AND student_id IN (SELECT id FROM students WHERE class_level = ?)");
    $st2->execute([$selectedDate, $selectedClass]);
    foreach ($st2->fetchAll() as $row) $existing[$row['student_id']] = $row;
}

require __DIR__ . '/_layout.php';
?>
<h1 style="margin-bottom:1.5rem">Attendance</h1>

<?php if (!$myClasses): ?>
<div class="panel"><p>You are not assigned to any class yet. Ask an admin to assign you one in
  <a href="/admin/class-teachers.php">Class Teachers</a>.</p></div>
<?php else: ?>

<div class="panel">
  <form method="get" style="display:flex;gap:1rem;flex-wrap:wrap;align-items:flex-end">
    <div><label>Class</label><select name="class" onchange="this.form.submit()">
      <?php foreach ($myClasses as $c): ?>
        <option <?= $c === $selectedClass ? 'selected' : '' ?>><?= esc($c) ?></option>
      <?php endforeach; ?></select></div>
    <div><label>Date</label><input type="date" name="date" value="<?= esc($selectedDate) ?>" onchange="this.form.submit()"></div>
  </form>
</div>

<?php if ($students): ?>
<div class="panel">
  <form method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="class_level" value="<?= esc($selectedClass) ?>">
    <input type="hidden" name="attendance_date" value="<?= esc($selectedDate) ?>">
    <table class="table">
      <tr><th>Admission No</th><th>Name</th><th>Status</th><th>Note</th></tr>
      <?php foreach ($students as $s):
        $cur = $existing[$s['id']] ?? ['status' => 'present', 'note' => '']; ?>
      <tr>
        <td><?= esc($s['admission_no']) ?></td>
        <td><?= esc($s['name']) ?></td>
        <td>
          <?php foreach (['present' => 'Present', 'late' => 'Late', 'absent' => 'Absent'] as $val => $label): ?>
          <label style="display:inline-flex;align-items:center;gap:.25rem;margin-right:.8rem;font-weight:400">
            <input type="radio" name="status[<?= $s['id'] ?>]" value="<?= $val ?>" style="width:auto"
              <?= $cur['status'] === $val ? 'checked' : '' ?>> <?= $label ?>
          </label>
          <?php endforeach; ?>
        </td>
        <td><input name="note[<?= $s['id'] ?>]" placeholder="optional" value="<?= esc($cur['note'] ?? '') ?>"></td>
      </tr>
      <?php endforeach; ?>
    </table>
    <div style="margin-top:1rem"><button class="btn btn-accent">Save Attendance</button></div>
  </form>
</div>
<?php else: ?>
<div class="panel"><p>No students registered in <?= esc($selectedClass) ?> yet.</p></div>
<?php endif; ?>
<?php endif; ?>
<?php require __DIR__ . '/_layout_end.php'; ?>
