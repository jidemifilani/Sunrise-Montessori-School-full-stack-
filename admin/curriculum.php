<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/classes.php';
$apage = 'curriculum'; $pageTitle = 'Curriculum';
require_role('admin','staff');
$u = current_user();
$myClasses = accessible_class_levels($pdo, $u);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'add_activity') {
        require_role('admin');
        $classLevel = $_POST['class_level'] ?? '';
        if (in_array($classLevel, all_class_levels($pdo), true) && trim($_POST['name'] ?? '') !== '') {
            $pdo->prepare("INSERT INTO curriculum_activities (class_level, area, name, description, sort_order) VALUES (?,?,?,?,?)")
                ->execute([$classLevel, trim($_POST['area']), trim($_POST['name']), trim($_POST['description'] ?? ''), (int)($_POST['sort_order'] ?? 0)]);
            flash('Activity added to the curriculum library.');
        }
    } elseif ($action === 'delete_activity') {
        require_role('admin');
        $pdo->prepare("DELETE FROM curriculum_activities WHERE id = ?")->execute([(int)($_POST['id'] ?? 0)]);
        flash('Activity removed.');
    } elseif ($action === 'save_progress') {
        $classLevel = $_POST['class_level'] ?? '';
        $studentId = (int)($_POST['student_id'] ?? 0);
        require_class_access($pdo, $u, $classLevel);

        $st = $pdo->prepare("SELECT id FROM students WHERE id = ? AND class_level = ?");
        $st->execute([$studentId, $classLevel]);
        if ($st->fetch()) {
            $validActivities = $pdo->prepare("SELECT id FROM curriculum_activities WHERE class_level = ?");
            $validActivities->execute([$classLevel]);
            $validActivities = array_flip($validActivities->fetchAll(PDO::FETCH_COLUMN));

            $stmt = $pdo->prepare("INSERT INTO student_activity_progress (student_id, activity_id, status, updated_by)
                VALUES (?,?,?,?)
                ON DUPLICATE KEY UPDATE status = VALUES(status), updated_by = VALUES(updated_by)");
            foreach (($_POST['status'] ?? []) as $activityId => $status) {
                $activityId = (int)$activityId;
                if (!isset($validActivities[$activityId])) continue;
                if (!in_array($status, ['introduced', 'practicing', 'mastered'], true)) continue;
                $stmt->execute([$studentId, $activityId, $status, $u['id']]);
            }
            flash('Progress saved.');
        }
    }
    redirect('/admin/curriculum.php?class=' . urlencode($_POST['class_level'] ?? '') . '&student=' . urlencode($_POST['student_id'] ?? ''));
}

$selectedClass = $_GET['class'] ?? ($myClasses[0] ?? '');
if (!in_array($selectedClass, $myClasses, true)) $selectedClass = $myClasses[0] ?? '';

$classStudents = [];
if ($selectedClass) {
    $st = $pdo->prepare("SELECT id, name, admission_no FROM students WHERE class_level = ? AND status = 'active' ORDER BY name");
    $st->execute([$selectedClass]);
    $classStudents = $st->fetchAll();
}
$selectedStudent = (int)($_GET['student'] ?? ($classStudents[0]['id'] ?? 0));

$activities = [];
$progress = [];
if ($selectedClass) {
    $st = $pdo->prepare("SELECT * FROM curriculum_activities WHERE class_level = ? ORDER BY area, sort_order, name");
    $st->execute([$selectedClass]);
    $activities = $st->fetchAll();
}
if ($selectedStudent) {
    $st = $pdo->prepare("SELECT activity_id, status FROM student_activity_progress WHERE student_id = ?");
    $st->execute([$selectedStudent]);
    foreach ($st->fetchAll() as $row) $progress[$row['activity_id']] = $row['status'];
}

$allActivities = $u['role'] === 'admin'
    ? $pdo->query("SELECT * FROM curriculum_activities ORDER BY class_level, area, sort_order, name")->fetchAll()
    : [];

require __DIR__ . '/_layout.php';
?>
<h1 style="margin-bottom:1.5rem">Curriculum</h1>

<?php if (!$myClasses): ?>
<div class="panel"><p>You are not assigned to any class yet. Ask an admin to assign you one in
  <a href="/admin/class-teachers.php">Class Teachers</a>.</p></div>
<?php else: ?>

<div class="panel">
  <h3>Student Progress</h3>
  <form method="get" style="display:flex;gap:1rem;flex-wrap:wrap;align-items:flex-end;margin:1rem 0">
    <div><label>Class</label><select name="class" onchange="this.form.submit()">
      <?php foreach ($myClasses as $c): ?><option <?= $c === $selectedClass ? 'selected' : '' ?>><?= esc($c) ?></option><?php endforeach; ?>
    </select></div>
    <div><label>Student</label><select name="student" onchange="this.form.submit()">
      <?php foreach ($classStudents as $s): ?>
        <option value="<?= $s['id'] ?>" <?= $s['id'] == $selectedStudent ? 'selected' : '' ?>><?= esc($s['name']) ?> (<?= esc($s['admission_no']) ?>)</option>
      <?php endforeach; ?></select></div>
  </form>

  <?php if ($selectedStudent && $activities): ?>
  <form method="post">
    <?= csrf_field() ?><input type="hidden" name="action" value="save_progress">
    <input type="hidden" name="class_level" value="<?= esc($selectedClass) ?>">
    <input type="hidden" name="student_id" value="<?= $selectedStudent ?>">
    <table class="table">
      <tr><th>Area</th><th>Activity</th><th>Status</th></tr>
      <?php $curArea = null; foreach ($activities as $a):
        $status = $progress[$a['id']] ?? null; ?>
      <tr>
        <td><?= esc($a['area']) ?></td>
        <td><?= esc($a['name']) ?><?php if ($a['description']): ?><br><small style="color:#888"><?= esc($a['description']) ?></small><?php endif; ?></td>
        <td>
          <select name="status[<?= $a['id'] ?>]">
            <option value="" <?= !$status ? 'selected' : '' ?>>— Not started —</option>
            <option value="introduced" <?= $status === 'introduced' ? 'selected' : '' ?>>Introduced</option>
            <option value="practicing" <?= $status === 'practicing' ? 'selected' : '' ?>>Practicing</option>
            <option value="mastered" <?= $status === 'mastered' ? 'selected' : '' ?>>Mastered</option>
          </select>
        </td>
      </tr>
      <?php endforeach; ?>
    </table>
    <div style="margin-top:1rem"><button class="btn btn-accent">Save Progress</button></div>
  </form>
  <?php elseif ($selectedClass && !$activities): ?>
    <p>No curriculum activities defined for <?= esc($selectedClass) ?> yet.<?= $u['role'] === 'admin' ? ' Add some below.' : '' ?></p>
  <?php elseif (!$classStudents): ?>
    <p>No students registered in <?= esc($selectedClass) ?> yet.</p>
  <?php endif; ?>
</div>

<?php if ($u['role'] === 'admin'): ?>
<div class="panel">
  <h3>Add Activity to Library</h3>
  <form method="post" style="display:grid;gap:.9rem;grid-template-columns:repeat(2,1fr);margin-top:1rem">
    <?= csrf_field() ?><input type="hidden" name="action" value="add_activity">
    <div><label>Class</label><select name="class_level" required>
      <?php foreach (all_class_levels($pdo) as $c): ?><option><?= esc($c) ?></option><?php endforeach; ?></select></div>
    <div><label>Area</label><input name="area" placeholder="e.g. Sensorial" required></div>
    <div style="grid-column:1/-1"><label>Activity Name</label><input name="name" placeholder="e.g. Pink Tower" required></div>
    <div style="grid-column:1/-1"><label>Description</label><input name="description" placeholder="optional"></div>
    <div><label>Sort Order</label><input type="number" name="sort_order" value="0"></div>
    <div><button class="btn btn-accent">Add Activity</button></div>
  </form>
</div>

<div class="panel"><h3>Full Activity Library</h3><table class="table">
<tr><th>Class</th><th>Area</th><th>Activity</th><th>Action</th></tr>
<?php foreach ($allActivities as $a): ?>
<tr><td><?= esc($a['class_level']) ?></td><td><?= esc($a['area']) ?></td><td><?= esc($a['name']) ?></td>
<td><form method="post" onsubmit="return confirm('Remove this activity? This also clears any recorded student progress for it.')">
  <?= csrf_field() ?><input type="hidden" name="action" value="delete_activity">
  <input type="hidden" name="id" value="<?= $a['id'] ?>">
  <button style="background:none;border:none;color:#c62828;cursor:pointer">Remove</button></form></td></tr>
<?php endforeach; ?></table></div>
<?php endif; ?>
<?php endif; ?>
<?php require __DIR__ . '/_layout_end.php'; ?>
