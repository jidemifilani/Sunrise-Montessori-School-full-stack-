<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/classes.php';
$apage = 'classcapacity'; $pageTitle = 'Class Capacity';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    if ($action === 'save') {
        $classLevel = $_POST['class_level'] ?? '';
        $session = trim($_POST['session'] ?? '');
        $capacity = (int)($_POST['capacity'] ?? 0);
        if (in_array($classLevel, all_class_levels($pdo), true) && $session !== '' && $capacity > 0) {
            $pdo->prepare("INSERT INTO class_capacity (class_level, session, capacity) VALUES (?,?,?)
                ON DUPLICATE KEY UPDATE capacity = VALUES(capacity)")
                ->execute([$classLevel, $session, $capacity]);
            flash('Capacity saved.');
        } else {
            flash('Please choose a class, session and a capacity greater than zero.');
        }
    } elseif ($action === 'delete') {
        $pdo->prepare("DELETE FROM class_capacity WHERE id = ?")->execute([(int)($_POST['id'] ?? 0)]);
        flash('Capacity entry removed.');
    }
    redirect('/admin/class-capacity.php');
}

$sessions = $pdo->query("SELECT name FROM academic_sessions ORDER BY sort_order")->fetchAll(PDO::FETCH_COLUMN);
$rows = $pdo->query("SELECT cc.*, (SELECT COUNT(*) FROM students s WHERE s.class_level = cc.class_level AND s.status = 'active') taken
    FROM class_capacity cc ORDER BY cc.session DESC, cc.class_level")->fetchAll();
require __DIR__ . '/_layout.php';
?>
<h1 style="margin-bottom:1.5rem">Class Capacity</h1>
<p style="color:#888;margin-bottom:1.5rem">Set seats-per-class for a session to power the "Seats Remaining" widget on the
  public <a href="/programmes.php" target="_blank">Programmes page</a>. Classes without a capacity entry are simply skipped there.</p>

<div class="panel">
  <h3>Set Capacity</h3>
  <form method="post" style="display:grid;gap:1rem;grid-template-columns:1fr 1fr 1fr auto;align-items:end;margin-top:1rem;max-width:720px">
    <?= csrf_field() ?><input type="hidden" name="action" value="save">
    <div><label>Class</label><select name="class_level" required>
      <?php foreach (all_class_levels($pdo) as $c): ?><option><?= esc($c) ?></option><?php endforeach; ?>
    </select></div>
    <div><label>Session</label><select name="session" required>
      <?php foreach ($sessions as $s): ?><option><?= esc($s) ?></option><?php endforeach; ?>
    </select></div>
    <div><label>Capacity (seats)</label><input type="number" name="capacity" min="1" required></div>
    <div><button class="btn btn-accent">Save</button></div>
  </form>
</div>

<div class="panel"><h3>All Capacity Settings</h3><table class="table">
<tr><th>Session</th><th>Class</th><th>Capacity</th><th>Taken</th><th>Remaining</th><th>Action</th></tr>
<?php foreach ($rows as $r): $remaining = max(0, (int)$r['capacity'] - (int)$r['taken']); ?>
<tr>
  <td><?= esc($r['session']) ?></td><td><?= esc($r['class_level']) ?></td>
  <td><?= (int)$r['capacity'] ?></td><td><?= (int)$r['taken'] ?></td>
  <td><span class="badge <?= $remaining > 0 ? 'paid' : 'unpaid' ?>"><?= $remaining ?></span></td>
  <td><form method="post" onsubmit="return confirm('Remove this capacity entry?')">
    <?= csrf_field() ?><input type="hidden" name="action" value="delete">
    <input type="hidden" name="id" value="<?= $r['id'] ?>">
    <button style="background:none;border:none;color:#c62828;cursor:pointer">Remove</button></form></td>
</tr>
<?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="6">No capacity set yet — add one above.</td></tr><?php endif; ?>
</table></div>
<?php require __DIR__ . '/_layout_end.php'; ?>
