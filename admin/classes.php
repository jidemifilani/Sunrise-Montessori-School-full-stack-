<?php
require_once __DIR__ . '/../includes/auth.php';
$apage = 'classes'; $pageTitle = 'Classes';
require_role('admin');

// Tables that store class_level as a plain string (not a foreign key) — kept in sync
// on rename via UPDATE, per table, inside a transaction.
const CLASS_LEVEL_TABLES = ['students', 'fee_items', 'curriculum_activities', 'class_teachers', 'class_activity_log', 'subjects',
    'uniform_items', 'class_capacity'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $name = trim($_POST['name'] ?? '');
        $minAge = $_POST['min_age_months'] !== '' ? (int)$_POST['min_age_months'] : null;
        $maxAge = $_POST['max_age_months'] !== '' ? (int)$_POST['max_age_months'] : null;
        if ($name !== '') {
            try {
                $pdo->prepare("INSERT INTO classes (name, sort_order, min_age_months, max_age_months) VALUES (?, ?, ?, ?)")
                    ->execute([$name, (int)($_POST['sort_order'] ?? 0), $minAge, $maxAge]);
                flash('Class created.');
            } catch (PDOException $e) { flash('A class with that name already exists.'); }
        }
    } elseif ($action === 'rename') {
        $id = (int)($_POST['id'] ?? 0);
        $newName = trim($_POST['name'] ?? '');
        $minAge = $_POST['min_age_months'] !== '' ? (int)$_POST['min_age_months'] : null;
        $maxAge = $_POST['max_age_months'] !== '' ? (int)$_POST['max_age_months'] : null;
        $st = $pdo->prepare("SELECT name FROM classes WHERE id = ?");
        $st->execute([$id]);
        $oldName = $st->fetchColumn();

        if ($oldName !== false && $newName !== '' && $newName !== $oldName) {
            try {
                $pdo->beginTransaction();
                $pdo->prepare("UPDATE classes SET name = ?, sort_order = ?, min_age_months = ?, max_age_months = ? WHERE id = ?")
                    ->execute([$newName, (int)($_POST['sort_order'] ?? 0), $minAge, $maxAge, $id]);
                foreach (CLASS_LEVEL_TABLES as $table) {
                    $pdo->prepare("UPDATE `$table` SET class_level = ? WHERE class_level = ?")
                        ->execute([$newName, $oldName]);
                }
                $pdo->commit();
                flash("Class renamed to \"$newName\" — every existing record referencing \"$oldName\" was updated too.");
            } catch (PDOException $e) {
                $pdo->rollBack();
                flash('A class with that name already exists.');
            }
        } elseif ($oldName !== false) {
            $pdo->prepare("UPDATE classes SET sort_order = ?, min_age_months = ?, max_age_months = ? WHERE id = ?")
                ->execute([(int)($_POST['sort_order'] ?? 0), $minAge, $maxAge, $id]);
            flash('Class updated.');
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $st = $pdo->prepare("SELECT name FROM classes WHERE id = ?");
        $st->execute([$id]);
        $name = $st->fetchColumn();
        if ($name !== false) {
            $st = $pdo->prepare("SELECT COUNT(*) FROM students WHERE class_level = ?");
            $st->execute([$name]);
            if ($st->fetchColumn() > 0) {
                flash("Cannot delete \"$name\" — students are still registered in it. Move or remove them first.");
            } else {
                $pdo->prepare("DELETE FROM classes WHERE id = ?")->execute([$id]);
                flash("\"$name\" removed from the class list. Historical records that mention it (fee items, curriculum activities, past logs) are kept as-is.");
            }
        }
    }
    redirect('/admin/classes.php');
}

$classes = $pdo->query("SELECT c.*, (SELECT COUNT(*) FROM students s WHERE s.class_level = c.name) student_count
    FROM classes c ORDER BY c.sort_order, c.name")->fetchAll();
require __DIR__ . '/_layout.php';
?>
<h1 style="margin-bottom:1.5rem">Classes</h1>

<div class="panel">
  <h3>Add a Class</h3>
  <form method="post" style="display:grid;gap:1rem;grid-template-columns:2fr 1fr 1fr 1fr auto;align-items:end;margin-top:1rem;max-width:760px">
    <?= csrf_field() ?><input type="hidden" name="action" value="add">
    <div><label>Class Name</label><input name="name" placeholder="e.g. Kindergarten" required></div>
    <div><label>Sort Order</label><input type="number" name="sort_order" value="<?= count($classes) ?>"></div>
    <div><label>Min Age (months)</label><input type="number" name="min_age_months" min="0" placeholder="e.g. 18"></div>
    <div><label>Max Age (months)</label><input type="number" name="max_age_months" min="0" placeholder="e.g. 36"></div>
    <div><button class="btn btn-accent">Add Class</button></div>
  </form>
  <p style="color:#888;font-size:.85rem;margin-top:.8rem">Age range powers the Class/Age Finder on the public Programmes page —
    leave blank to skip a class in that tool.</p>
</div>

<div class="panel"><h3>All Classes</h3><table class="table">
<tr><th>Order</th><th>Name</th><th>Age Range (months)</th><th>Students</th><th>Action</th></tr>
<?php foreach ($classes as $c): ?>
<tr>
  <td>
    <form method="post" style="display:inline">
      <?= csrf_field() ?><input type="hidden" name="action" value="rename">
      <input type="hidden" name="id" value="<?= $c['id'] ?>">
      <input type="hidden" name="name" value="<?= esc($c['name']) ?>">
      <input type="hidden" name="min_age_months" value="<?= esc($c['min_age_months'] ?? '') ?>">
      <input type="hidden" name="max_age_months" value="<?= esc($c['max_age_months'] ?? '') ?>">
      <input type="number" name="sort_order" value="<?= $c['sort_order'] ?>" style="width:70px" onchange="this.form.submit()">
    </form>
  </td>
  <td>
    <form method="post" style="display:flex;gap:.5rem;align-items:center">
      <?= csrf_field() ?><input type="hidden" name="action" value="rename">
      <input type="hidden" name="id" value="<?= $c['id'] ?>">
      <input type="hidden" name="sort_order" value="<?= $c['sort_order'] ?>">
      <input name="name" value="<?= esc($c['name']) ?>" style="max-width:180px">
      <button class="btn btn-accent" style="padding:.35rem .8rem">Rename</button>
    </form>
  </td>
  <td>
    <form method="post" style="display:flex;gap:.4rem;align-items:center">
      <?= csrf_field() ?><input type="hidden" name="action" value="rename">
      <input type="hidden" name="id" value="<?= $c['id'] ?>">
      <input type="hidden" name="name" value="<?= esc($c['name']) ?>">
      <input type="hidden" name="sort_order" value="<?= $c['sort_order'] ?>">
      <input type="number" name="min_age_months" value="<?= esc($c['min_age_months'] ?? '') ?>" style="width:70px" placeholder="min">
      &ndash;
      <input type="number" name="max_age_months" value="<?= esc($c['max_age_months'] ?? '') ?>" style="width:70px" placeholder="max">
      <button class="btn btn-accent" style="padding:.35rem .8rem">Save</button>
    </form>
  </td>
  <td><?= (int)$c['student_count'] ?></td>
  <td><form method="post" onsubmit="return confirm('Delete this class from the list?')">
    <?= csrf_field() ?><input type="hidden" name="action" value="delete">
    <input type="hidden" name="id" value="<?= $c['id'] ?>">
    <button style="background:none;border:none;color:#c62828;cursor:pointer">Delete</button></form></td>
</tr>
<?php endforeach; ?>
<?php if (!$classes): ?><tr><td colspan="5">No classes yet — add one above.</td></tr><?php endif; ?>
</table></div>
<?php require __DIR__ . '/_layout_end.php'; ?>
