<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/classes.php';
require_once __DIR__ . '/../includes/images.php';
$apage = 'students'; $pageTitle = 'Students & Parents';
require_role('admin','staff');
$u = current_user();
// Staff only ever see/manage students in their own assigned classes; admins see everyone.
// (Creating parent accounts, registering students, and disabling parent accounts stay
// admin-only actions below — a class teacher has no legitimate need to do those.)
$myClasses = accessible_class_levels($pdo, $u);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'add_parent') {
        require_role('admin');
        if (filter_var($_POST['email'], FILTER_VALIDATE_EMAIL) && strlen($_POST['password']) >= 8) {
            try {
                $pdo->prepare("INSERT INTO users (name,email,password_hash,role) VALUES (?,?,?,'parent')")
                    ->execute([trim($_POST['name']), trim($_POST['email']),
                               password_hash($_POST['password'], PASSWORD_DEFAULT)]);
                flash('Parent account created.');
            } catch (PDOException $e) { flash('Email already exists.'); }
        } else flash('Valid email and password (8+ chars) required.');
    } elseif ($action === 'add_student') {
        require_role('admin');
        $adm = 'ADM' . date('y') . str_pad((string)random_int(1,9999), 4, '0', STR_PAD_LEFT);
        $photo = null;
        if (!empty($_FILES['photo']['tmp_name'])) {
            $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            $mime = mime_content_type($_FILES['photo']['tmp_name']);
            if (isset($allowed[$mime]) && $_FILES['photo']['size'] <= 4 * 1024 * 1024) {
                $photo = 'uploads/' . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
                $dest = __DIR__ . '/../' . $photo;
                if (!resize_and_save_image($_FILES['photo']['tmp_name'], $mime, $dest)) {
                    move_uploaded_file($_FILES['photo']['tmp_name'], $dest);
                }
            }
        }
        $pdo->prepare("INSERT INTO students (parent_user_id,name,dob,class_level,admission_no,photo) VALUES (?,?,?,?,?,?)")
            ->execute([(int)$_POST['parent_user_id'], trim($_POST['name']),
                       ($_POST['dob'] ?? '') ?: null, $_POST['class_level'], $adm, $photo]);
        flash("Student added (Admission No: $adm).");
    } elseif ($action === 'update_student') {
        // Admins can move a student to any class. Staff can only edit a student who is
        // currently in one of their own assigned classes, and can never reassign the
        // class themselves (that's an enrollment decision left to admins) — the posted
        // class_level is simply ignored for staff, keeping the student's existing class.
        $id = (int)($_POST['id'] ?? 0);
        $st = $pdo->prepare("SELECT class_level FROM students WHERE id = ?");
        $st->execute([$id]);
        $currentClass = $st->fetchColumn();
        if ($currentClass === false) { redirect('/admin/students.php'); }
        require_class_access($pdo, $u, $currentClass);

        $classLevel = $u['role'] === 'admin' ? ($_POST['class_level'] ?? $currentClass) : $currentClass;
        $status = in_array($_POST['status'] ?? '', ['active', 'withdrawn', 'graduated'], true) ? $_POST['status'] : 'active';

        $photo = null;
        if (!empty($_FILES['photo']['tmp_name'])) {
            $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            $mime = mime_content_type($_FILES['photo']['tmp_name']);
            if (isset($allowed[$mime]) && $_FILES['photo']['size'] <= 4 * 1024 * 1024) {
                $photo = 'uploads/' . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
                $dest = __DIR__ . '/../' . $photo;
                if (!resize_and_save_image($_FILES['photo']['tmp_name'], $mime, $dest)) {
                    move_uploaded_file($_FILES['photo']['tmp_name'], $dest);
                }
            }
        }
        if ($photo) {
            $pdo->prepare("UPDATE students SET class_level=?, status=?, photo=? WHERE id=?")
                ->execute([$classLevel, $status, $photo, $id]);
        } else {
            $pdo->prepare("UPDATE students SET class_level=?, status=? WHERE id=?")
                ->execute([$classLevel, $status, $id]);
        }
        flash('Student updated.');
    } elseif ($action === 'toggle_parent_status') {
        // Guarded to parent accounts only — this page shouldn't be able to disable staff/admins.
        require_role('admin');
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare("UPDATE users SET status = IF(status='active','disabled','active') WHERE id = ? AND role = 'parent'")
            ->execute([$id]);
        flash('Parent account status updated.');
    }
    redirect('/admin/students.php');
}

$parents = $u['role'] === 'admin'
    ? $pdo->query("SELECT id,name,email,status FROM users WHERE role='parent' ORDER BY name")->fetchAll()
    : [];
$classLevels = all_class_levels($pdo);

$q = trim($_GET['q'] ?? '');
$conditions = [];
$params = [];
if ($u['role'] !== 'admin') {
    if ($myClasses) {
        $placeholders = implode(',', array_fill(0, count($myClasses), '?'));
        $conditions[] = "s.class_level IN ($placeholders)";
        $params = array_merge($params, $myClasses);
    } else {
        // Not assigned to any class — see no students rather than the whole school.
        $conditions[] = '1=0';
    }
}
if ($q !== '') {
    $conditions[] = '(s.name LIKE ? OR s.admission_no LIKE ? OR u.name LIKE ?)';
    $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $q) . '%';
    $params = array_merge($params, [$like, $like, $like]);
}
$where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
$pg = paginate_count($pdo, "SELECT COUNT(*) FROM students s JOIN users u ON u.id=s.parent_user_id$where", $params);
$students = $pdo->prepare("SELECT s.*, u.name pname, u.email pemail FROM students s JOIN users u ON u.id=s.parent_user_id
  $where ORDER BY s.name LIMIT {$pg['perPage']} OFFSET {$pg['offset']}");
$students->execute($params);
$students = $students->fetchAll();
require __DIR__ . '/_layout.php';
?>
<h1 style="margin-bottom:1.5rem">Students &amp; Parent Accounts</h1>
<?php if ($u['role'] === 'admin'): ?>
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
  <form method="post" enctype="multipart/form-data" style="display:grid;gap:.9rem;margin-top:1rem">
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
    <div><label>Photo (optional)</label><input type="file" name="photo" accept="image/*"></div>
    <div><button class="btn btn-accent">Register</button></div>
  </form>
</div>
</div>

<div class="panel"><h3>Parent Accounts</h3><table class="table">
<tr><th>Name</th><th>Email</th><th>Status</th><th>Action</th></tr>
<?php foreach ($parents as $p): ?>
<tr>
  <td><?= esc($p['name']) ?></td><td><?= esc($p['email']) ?></td>
  <td><span class="badge <?= $p['status'] === 'active' ? 'paid' : 'unpaid' ?>"><?= esc($p['status']) ?></span></td>
  <td><form method="post" onsubmit="return confirm('<?= $p['status'] === 'active' ? 'Disable' : 'Re-enable' ?> this parent account? <?= $p['status'] === 'active' ? 'They will be unable to log in.' : '' ?>')">
    <?= csrf_field() ?><input type="hidden" name="action" value="toggle_parent_status">
    <input type="hidden" name="id" value="<?= $p['id'] ?>">
    <button class="btn btn-accent" style="padding:.35rem .8rem"><?= $p['status'] === 'active' ? 'Disable' : 'Re-enable' ?></button>
  </form></td>
</tr>
<?php endforeach; ?>
<?php if (!$parents): ?><tr><td colspan="4">No parent accounts yet.</td></tr><?php endif; ?>
</table></div>
<?php endif; ?>

<?php if (!$myClasses && $u['role'] !== 'admin'): ?>
<div class="panel"><p>You are not assigned to any class yet. Ask an admin to assign you one in
  <a href="/admin/class-teachers.php">Class Teachers</a>.</p></div>
<?php else: ?>
<div class="panel"><h3>All Students</h3>
<form method="get" style="margin-bottom:1rem;display:flex;gap:.6rem;max-width:400px">
  <input name="q" value="<?= esc($q) ?>" placeholder="Search name, admission no, or parent">
  <button class="btn btn-accent" style="padding:.5rem 1rem">Search</button>
</form>
<?php foreach ($students as $s): ?>
  <details style="margin-bottom:.8rem;border:1px solid #eee;border-radius:8px;padding:.8rem 1.1rem">
    <summary style="cursor:pointer;display:flex;gap:1rem;align-items:center">
      <?php if ($s['photo']): ?><img src="/<?= esc($s['photo']) ?>" style="width:36px;height:36px;object-fit:cover;border-radius:50%"><?php endif; ?>
      <strong><?= esc($s['name']) ?></strong> (<?= esc($s['admission_no']) ?>) — <?= esc($s['class_level']) ?>
      <span class="badge <?= $s['status'] === 'active' ? 'paid' : ($s['status'] === 'withdrawn' ? 'unpaid' : 'reviewed') ?>"><?= esc($s['status']) ?></span>
      <span style="color:#888;font-size:.85rem">Parent: <?= esc($s['pname']) ?> (<?= esc($s['pemail']) ?>)</span>
    </summary>
    <form method="post" enctype="multipart/form-data" style="display:grid;gap:.9rem;grid-template-columns:repeat(3,1fr);margin-top:1rem;max-width:640px">
      <?= csrf_field() ?><input type="hidden" name="action" value="update_student">
      <input type="hidden" name="id" value="<?= $s['id'] ?>">
      <div><label>Class</label>
        <?php if ($u['role'] === 'admin'): ?>
        <select name="class_level">
          <?php foreach ($classLevels as $c): ?><option <?= $c === $s['class_level'] ? 'selected' : '' ?>><?= esc($c) ?></option><?php endforeach; ?>
        </select>
        <?php else: ?>
        <input value="<?= esc($s['class_level']) ?>" disabled title="Only an admin can move a student to a different class">
        <?php endif; ?>
      </div>
      <div><label>Status</label><select name="status">
        <?php foreach (['active', 'withdrawn', 'graduated'] as $st): ?>
          <option value="<?= $st ?>" <?= $s['status'] === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
        <?php endforeach; ?>
      </select></div>
      <div><label>Replace Photo</label><input type="file" name="photo" accept="image/*"></div>
      <div style="grid-column:1/-1"><button class="btn btn-accent">Save Changes</button></div>
    </form>
  </details>
<?php endforeach; ?>
<?php if (!$students): ?><p>No students registered yet.</p><?php endif; ?>
<?= render_pagination($pg['page'], $pg['totalPages'], '/admin/students.php' . ($q !== '' ? '?q=' . urlencode($q) : '')) ?>
</div>
<?php endif; ?>
<?php require __DIR__ . '/_layout_end.php'; ?>
