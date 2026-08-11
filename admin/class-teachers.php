<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/classes.php';
$apage = 'teachers'; $pageTitle = 'Class Teachers';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_role('admin'); csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'add_staff') {
        if (filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL) && strlen($_POST['password'] ?? '') >= 8) {
            try {
                $pdo->prepare("INSERT INTO users (name,email,password_hash,role,must_change_password) VALUES (?,?,?,'staff',1)")
                    ->execute([trim($_POST['name']), trim($_POST['email']),
                               password_hash($_POST['password'], PASSWORD_DEFAULT)]);
                flash('Staff account created. They will be asked to set a new password on first login.');
            } catch (PDOException $e) { flash('Email already exists.'); }
        } else flash('Valid email and password (8+ chars) required.');
    } elseif ($action === 'assign') {
        $userId = (int)($_POST['user_id'] ?? 0);
        $classLevel = $_POST['class_level'] ?? '';
        if ($userId && in_array($classLevel, all_class_levels($pdo), true)) {
            try {
                $pdo->prepare("INSERT INTO class_teachers (user_id, class_level) VALUES (?, ?)")
                    ->execute([$userId, $classLevel]);
                flash('Class assigned.');
            } catch (PDOException $e) { flash('That teacher is already assigned to that class.'); }
        }
    } elseif ($action === 'unassign') {
        $pdo->prepare("DELETE FROM class_teachers WHERE id = ?")->execute([(int)($_POST['id'] ?? 0)]);
        flash('Assignment removed.');
    } elseif ($action === 'toggle_staff_status') {
        // Guarded to 'staff' only — admins can't disable another admin (or themselves)
        // from this UI, which would risk locking everyone out of the CMS.
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare("UPDATE users SET status = IF(status='active','disabled','active') WHERE id = ? AND role = 'staff'")
            ->execute([$id]);
        flash('Staff account status updated.');
    }
    redirect('/admin/class-teachers.php');
}

require_role('admin');
$staff = $pdo->query("SELECT * FROM users WHERE role IN ('staff','admin') ORDER BY role, name")->fetchAll();
$assignments = $pdo->query("SELECT ct.*, u.name, u.email, u.role FROM class_teachers ct
    JOIN users u ON u.id = ct.user_id ORDER BY ct.class_level, u.name")->fetchAll();
require __DIR__ . '/_layout.php';
?>
<h1 style="margin-bottom:1.5rem">Class Teachers</h1>

<div class="dash-cards">
<div class="panel">
  <h3>Create Staff Account</h3>
  <form method="post" style="display:grid;gap:.9rem;margin-top:1rem">
    <?= csrf_field() ?><input type="hidden" name="action" value="add_staff">
    <div><label>Staff Name</label><input name="name" required></div>
    <div><label>Email (login)</label><input type="email" name="email" required></div>
    <div><label>Temporary Password</label><input name="password" required minlength="8"></div>
    <div><button class="btn btn-accent">Create Staff Account</button></div>
  </form>
</div>
<div class="panel">
  <h3>Assign Teacher to a Class</h3>
  <form method="post" style="display:grid;gap:.9rem;margin-top:1rem">
    <?= csrf_field() ?><input type="hidden" name="action" value="assign">
    <div><label>Staff Member</label><select name="user_id" required>
      <option value="">— Select —</option>
      <?php foreach ($staff as $s): ?>
        <option value="<?= $s['id'] ?>"><?= esc($s['name']) ?> (<?= esc($s['role']) ?>)</option>
      <?php endforeach; ?></select></div>
    <div><label>Class</label><select name="class_level" required>
      <?php foreach (all_class_levels($pdo) as $c): ?><option><?= esc($c) ?></option><?php endforeach; ?>
    </select></div>
    <div><button class="btn btn-accent">Assign</button></div>
  </form>
</div>
</div>

<div class="panel"><h3>Current Assignments</h3><table class="table">
<tr><th>Class</th><th>Teacher</th><th>Role</th><th>Action</th></tr>
<?php foreach ($assignments as $a): ?>
<tr><td><?= esc($a['class_level']) ?></td><td><?= esc($a['name']) ?> (<?= esc($a['email']) ?>)</td>
<td><?= esc($a['role']) ?></td>
<td><form method="post" onsubmit="return confirm('Remove this assignment?')">
  <?= csrf_field() ?><input type="hidden" name="action" value="unassign">
  <input type="hidden" name="id" value="<?= $a['id'] ?>">
  <button style="background:none;border:none;color:#c62828;cursor:pointer">Remove</button></form></td></tr>
<?php endforeach; ?>
<?php if (!$assignments): ?><tr><td colspan="4">No teachers assigned to a class yet. Admins can manage every class regardless.</td></tr><?php endif; ?>
</table></div>

<div class="panel"><h3>Staff Accounts</h3><table class="table">
<tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Action</th></tr>
<?php foreach ($staff as $s): if ($s['role'] !== 'staff') continue; ?>
<tr>
  <td><?= esc($s['name']) ?></td><td><?= esc($s['email']) ?></td><td><?= esc($s['role']) ?></td>
  <td><span class="badge <?= $s['status'] === 'active' ? 'paid' : 'unpaid' ?>"><?= esc($s['status']) ?></span></td>
  <td><form method="post" onsubmit="return confirm('<?= $s['status'] === 'active' ? 'Disable' : 'Re-enable' ?> this staff account?')">
    <?= csrf_field() ?><input type="hidden" name="action" value="toggle_staff_status">
    <input type="hidden" name="id" value="<?= $s['id'] ?>">
    <button class="btn btn-accent" style="padding:.35rem .8rem"><?= $s['status'] === 'active' ? 'Disable' : 'Re-enable' ?></button>
  </form></td>
</tr>
<?php endforeach; ?>
</table></div>
<?php require __DIR__ . '/_layout_end.php'; ?>
