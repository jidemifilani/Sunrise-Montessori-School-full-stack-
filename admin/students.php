<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/classes.php';
$apage = 'students'; $pageTitle = 'Students & Parents';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_role('admin'); csrf_check();
    if (($_POST['action'] ?? '') === 'add_parent') {
        if (filter_var($_POST['email'], FILTER_VALIDATE_EMAIL) && strlen($_POST['password']) >= 8) {
            try {
                $pdo->prepare("INSERT INTO users (name,email,password_hash,role) VALUES (?,?,?,'parent')")
                    ->execute([trim($_POST['name']), trim($_POST['email']),
                               password_hash($_POST['password'], PASSWORD_DEFAULT)]);
                flash('Parent account created.');
            } catch (PDOException $e) { flash('Email already exists.'); }
        } else flash('Valid email and password (8+ chars) required.');
    } elseif (($_POST['action'] ?? '') === 'add_student') {
        $adm = 'ADM' . date('y') . str_pad((string)random_int(1,9999), 4, '0', STR_PAD_LEFT);
        $pdo->prepare("INSERT INTO students (parent_user_id,name,dob,class_level,admission_no) VALUES (?,?,?,?,?)")
            ->execute([(int)$_POST['parent_user_id'], trim($_POST['name']),
                       $_POST['dob'] ?: null, $_POST['class_level'], $adm]);
        flash("Student added (Admission No: $adm).");
    }
    redirect('/admin/students.php');
}
$parents = $pdo->query("SELECT id,name,email FROM users WHERE role='parent' ORDER BY name")->fetchAll();
$classLevels = all_class_levels($pdo);
$pg = paginate_count($pdo, "SELECT COUNT(*) FROM students");
$students = $pdo->prepare("SELECT s.*, u.name pname, u.email pemail FROM students s JOIN users u ON u.id=s.parent_user_id
  ORDER BY s.name LIMIT {$pg['perPage']} OFFSET {$pg['offset']}");
$students->execute();
require __DIR__ . '/_layout.php';
?>
<h1 style="margin-bottom:1.5rem">Students &amp; Parent Accounts</h1>
<div class="dash-cards">
<div class="panel">
  <h3>Create Parent Account</h3>
  <form method="post" style="display:grid;gap:.9rem;margin-top:1rem">
    <?= csrf_field() ?><input type="hidden" name="action" value="add_parent">
    <div><label>Parent Name</label><input name="name" required></div>
    <div><label>Email (login)</label><input type="email" name="email" required></div>
    <div><label>Temporary Password</label><input name="password" required minlength="8"></div>
    <div><button class="btn btn-accent">Create</button></div>
  </form>
</div>
<div class="panel">
  <h3>Register Student</h3>
  <form method="post" style="display:grid;gap:.9rem;margin-top:1rem">
    <?= csrf_field() ?><input type="hidden" name="action" value="add_student">
    <div><label>Parent</label><select name="parent_user_id" required>
      <option value="">— Select parent —</option>
      <?php foreach ($parents as $p): ?>
        <option value="<?= $p['id'] ?>"><?= esc($p['name']) ?> (<?= esc($p['email']) ?>)</option>
      <?php endforeach; ?></select></div>
    <div><label>Student Name</label><input name="name" required></div>
    <div><label>Date of Birth</label><input type="date" name="dob"></div>
    <div><label>Class</label><select name="class_level">
      <?php foreach ($classLevels as $c): ?><option><?= esc($c) ?></option><?php endforeach; ?>
    </select></div>
    <div><button class="btn btn-accent">Register</button></div>
  </form>
</div>
</div>
<div class="panel"><h3>All Students</h3><table class="table">
<tr><th>Admission No</th><th>Name</th><th>Class</th><th>Parent</th></tr>
<?php foreach ($students as $s): ?>
<tr><td><?= esc($s['admission_no']) ?></td><td><?= esc($s['name']) ?></td>
<td><?= esc($s['class_level']) ?></td><td><?= esc($s['pname']) ?> (<?= esc($s['pemail']) ?>)</td></tr>
<?php endforeach; ?></table>
<?= render_pagination($pg['page'], $pg['totalPages'], '/admin/students.php') ?>
</div>
<?php require __DIR__ . '/_layout_end.php'; ?>
