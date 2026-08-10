<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/classes.php';
$apage = 'classlog'; $pageTitle = 'Class Activity Log';
require_role('admin','staff');
$u = current_user();
$myClasses = accessible_class_levels($pdo, $u);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $classLevel = $_POST['class_level'] ?? '';
    require_class_access($pdo, $u, $classLevel);

    if ($action === 'add' && trim($_POST['title'] ?? '') !== '' && !empty($_POST['week_start'])) {
        $title = trim($_POST['title']);
        $details = trim($_POST['details'] ?? '');
        $pdo->prepare("INSERT INTO class_activity_log (class_level, week_start, title, details, created_by) VALUES (?,?,?,?,?)")
            ->execute([$classLevel, $_POST['week_start'], $title, $details, $u['id']]);

        // Notify every parent with a child in this class. Synchronous — fine for a
        // school-sized recipient list; a queue would be worth it at real scale.
        $recipients = $pdo->prepare("SELECT DISTINCT u.name, u.email FROM users u
            JOIN students s ON s.parent_user_id = u.id
            WHERE s.class_level = ? AND u.status = 'active'");
        $recipients->execute([$classLevel]);
        $notified = 0;
        foreach ($recipients->fetchAll() as $r) {
            if (send_mail($r['email'], $r['name'], "Class Update: $title",
                "$title\n\n$details\n\n— " . SCHOOL_NAME . " ($classLevel)")) $notified++;
        }
        flash("Class update posted and $notified parent(s) notified.");
    } elseif ($action === 'delete') {
        $pdo->prepare("DELETE FROM class_activity_log WHERE id = ? AND class_level = ?")
            ->execute([(int)($_POST['id'] ?? 0), $classLevel]);
        flash('Update removed.');
    }
    redirect('/admin/class-log.php?class=' . urlencode($classLevel));
}

$selectedClass = $_GET['class'] ?? ($myClasses[0] ?? '');
if (!in_array($selectedClass, $myClasses, true)) $selectedClass = $myClasses[0] ?? '';

$entries = [];
if ($selectedClass) {
    $st = $pdo->prepare("SELECT l.*, u.name uname FROM class_activity_log l JOIN users u ON u.id = l.created_by
        WHERE l.class_level = ? ORDER BY l.week_start DESC, l.id DESC LIMIT 30");
    $st->execute([$selectedClass]);
    $entries = $st->fetchAll();
}
require __DIR__ . '/_layout.php';
?>
<h1 style="margin-bottom:1.5rem">Class Activity Log</h1>

<?php if (!$myClasses): ?>
<div class="panel"><p>You are not assigned to any class yet. Ask an admin to assign you one in
  <a href="/admin/class-teachers.php">Class Teachers</a>.</p></div>
<?php else: ?>

<div class="panel">
  <form method="get" style="margin-bottom:1rem">
    <label>Class</label><select name="class" onchange="this.form.submit()">
      <?php foreach ($myClasses as $c): ?><option <?= $c === $selectedClass ? 'selected' : '' ?>><?= esc($c) ?></option><?php endforeach; ?>
    </select>
  </form>
  <h3>Post a Weekly Update</h3>
  <form method="post" style="display:grid;gap:.9rem;margin-top:1rem;max-width:600px">
    <?= csrf_field() ?><input type="hidden" name="action" value="add">
    <input type="hidden" name="class_level" value="<?= esc($selectedClass) ?>">
    <div><label>Week Starting</label><input type="date" name="week_start" required value="<?= date('Y-m-d', strtotime('monday this week')) ?>"></div>
    <div><label>Title</label><input name="title" placeholder="e.g. Exploring the Pink Tower" required></div>
    <div><label>Details</label><textarea name="details" rows="3" placeholder="What the class worked on this week"></textarea></div>
    <div><button class="btn btn-accent">Post Update</button></div>
  </form>
</div>

<div class="panel"><h3>Recent Updates — <?= esc($selectedClass) ?></h3>
<?php foreach ($entries as $e): ?>
  <div class="news-item" style="margin-bottom:1rem">
    <h4><?= esc($e['title']) ?></h4>
    <small style="color:#999">Week of <?= date('j M Y', strtotime($e['week_start'])) ?> &middot; posted by <?= esc($e['uname']) ?></small>
    <?php if ($e['details']): ?><p style="margin-top:.5rem"><?= nl2br(esc($e['details'])) ?></p><?php endif; ?>
    <form method="post" style="margin-top:.5rem" onsubmit="return confirm('Remove this update?')">
      <?= csrf_field() ?><input type="hidden" name="action" value="delete">
      <input type="hidden" name="class_level" value="<?= esc($selectedClass) ?>">
      <input type="hidden" name="id" value="<?= $e['id'] ?>">
      <button style="background:none;border:none;color:#c62828;cursor:pointer;font-size:.85rem">Remove</button>
    </form>
  </div>
<?php endforeach; ?>
<?php if (!$entries): ?><p>No updates posted for this class yet.</p><?php endif; ?>
</div>
<?php endif; ?>
<?php require __DIR__ . '/_layout_end.php'; ?>
