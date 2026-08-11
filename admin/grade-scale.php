<?php
require_once __DIR__ . '/../includes/auth.php';
$apage = 'gradescale'; $pageTitle = 'Grading Scale';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $grade = trim($_POST['grade'] ?? '');
        $min = (float)($_POST['min_score'] ?? 0);
        $max = (float)($_POST['max_score'] ?? 0);
        $label = trim($_POST['label'] ?? '');
        if ($grade !== '' && $label !== '' && $max >= $min) {
            $pdo->prepare("INSERT INTO grade_scale (grade, min_score, max_score, label, sort_order) VALUES (?,?,?,?,?)")
                ->execute([$grade, $min, $max, $label, (int)($_POST['sort_order'] ?? 0)]);
            flash('Grade band added.');
        } else {
            flash('Please provide a grade, label, and a valid score range.');
        }
    } elseif ($action === 'delete') {
        $pdo->prepare("DELETE FROM grade_scale WHERE id = ?")->execute([(int)($_POST['id'] ?? 0)]);
        flash('Grade band removed. Past results keep whatever grade they were given at the time.');
    }
    redirect('/admin/grade-scale.php');
}

$scale = $pdo->query("SELECT * FROM grade_scale ORDER BY min_score DESC")->fetchAll();
require __DIR__ . '/_layout.php';
?>
<h1 style="margin-bottom:1.5rem">Grading Scale</h1>
<p style="color:#888;margin-bottom:1.5rem">Defines how a subject total (CA + Exam, out of 100) converts to a letter
  grade on report cards. Bands should not overlap — order doesn't matter, they're always checked widest score
  first.</p>

<div class="panel">
  <h3>Add a Grade Band</h3>
  <form method="post" style="display:grid;gap:1rem;grid-template-columns:repeat(5,1fr);margin-top:1rem;align-items:end">
    <?= csrf_field() ?><input type="hidden" name="action" value="add">
    <div><label>Grade</label><input name="grade" placeholder="A" maxlength="4" required></div>
    <div><label>Min Score</label><input type="number" name="min_score" min="0" max="100" step="0.01" required></div>
    <div><label>Max Score</label><input type="number" name="max_score" min="0" max="100" step="0.01" required></div>
    <div><label>Label</label><input name="label" placeholder="Excellent" required></div>
    <div><button class="btn btn-accent">Add Band</button></div>
  </form>
</div>

<div class="panel"><h3>Current Scale</h3><table class="table">
<tr><th>Grade</th><th>Score Range</th><th>Label</th><th>Action</th></tr>
<?php foreach ($scale as $g): ?>
<tr><td><?= esc($g['grade']) ?></td><td><?= esc($g['min_score']) ?> – <?= esc($g['max_score']) ?></td>
<td><?= esc($g['label']) ?></td>
<td><form method="post" onsubmit="return confirm('Remove this grade band?')">
  <?= csrf_field() ?><input type="hidden" name="action" value="delete">
  <input type="hidden" name="id" value="<?= $g['id'] ?>">
  <button style="background:none;border:none;color:#c62828;cursor:pointer">Remove</button></form></td></tr>
<?php endforeach; ?>
<?php if (!$scale): ?><tr><td colspan="4">No grading scale defined yet — results will fall back to a plain A–F split.</td></tr><?php endif; ?>
</table></div>
<?php require __DIR__ . '/_layout_end.php'; ?>
