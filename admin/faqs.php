<?php
require_once __DIR__ . '/../includes/auth.php';
$apage = 'faqs'; $pageTitle = 'FAQs';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $question = trim($_POST['question'] ?? '');
        $answer = trim($_POST['answer'] ?? '');
        if ($question !== '' && $answer !== '') {
            $pdo->prepare("INSERT INTO faqs (question, answer, sort_order) VALUES (?,?,?)")
                ->execute([$question, $answer, (int)($_POST['sort_order'] ?? 0)]);
            flash('FAQ added.');
        }
    } elseif ($action === 'delete') {
        $pdo->prepare("DELETE FROM faqs WHERE id = ?")->execute([(int)($_POST['id'] ?? 0)]);
        flash('FAQ removed.');
    }
    redirect('/admin/faqs.php');
}

$faqs = $pdo->query("SELECT * FROM faqs ORDER BY sort_order, id")->fetchAll();
require __DIR__ . '/_layout.php';
?>
<h1 style="margin-bottom:1.5rem">FAQs</h1>

<div class="panel">
  <h3>Add a Question</h3>
  <form method="post" style="display:grid;gap:1rem;margin-top:1rem;max-width:640px">
    <?= csrf_field() ?><input type="hidden" name="action" value="add">
    <div><label>Question</label><input name="question" required></div>
    <div><label>Answer</label><textarea name="answer" rows="3" required></textarea></div>
    <div><label>Sort Order</label><input type="number" name="sort_order" value="<?= count($faqs) ?>" style="max-width:120px"></div>
    <div><button class="btn btn-accent">Add FAQ</button></div>
  </form>
</div>

<div class="panel"><h3>All FAQs</h3><table class="table">
<tr><th>Question</th><th>Answer</th><th>Action</th></tr>
<?php foreach ($faqs as $f): ?>
<tr><td><?= esc($f['question']) ?></td><td style="max-width:300px"><?= esc($f['answer']) ?></td>
<td><form method="post" onsubmit="return confirm('Remove this FAQ?')">
  <?= csrf_field() ?><input type="hidden" name="action" value="delete">
  <input type="hidden" name="id" value="<?= $f['id'] ?>">
  <button style="background:none;border:none;color:#c62828;cursor:pointer">Remove</button></form></td></tr>
<?php endforeach; ?>
<?php if (!$faqs): ?><tr><td colspan="3">No FAQs yet.</td></tr><?php endif; ?>
</table></div>
<?php require __DIR__ . '/_layout_end.php'; ?>
