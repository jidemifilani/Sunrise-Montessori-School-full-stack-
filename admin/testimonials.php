<?php
require_once __DIR__ . '/../includes/auth.php';
$apage = 'testimonials'; $pageTitle = 'Testimonials';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    if ($action === 'approve') {
        $pdo->prepare("UPDATE testimonials SET status = 'approved' WHERE id = ?")->execute([(int)($_POST['id'] ?? 0)]);
        flash('Testimonial published.');
    } elseif ($action === 'unpublish') {
        $pdo->prepare("UPDATE testimonials SET status = 'pending' WHERE id = ?")->execute([(int)($_POST['id'] ?? 0)]);
        flash('Testimonial unpublished.');
    } elseif ($action === 'delete') {
        $pdo->prepare("DELETE FROM testimonials WHERE id = ?")->execute([(int)($_POST['id'] ?? 0)]);
        flash('Testimonial deleted.');
    }
    redirect('/admin/testimonials.php');
}

$testimonials = $pdo->query("SELECT * FROM testimonials ORDER BY (status='pending') DESC, created_at DESC")->fetchAll();
require __DIR__ . '/_layout.php';
?>
<h1 style="margin-bottom:1.5rem">Testimonials</h1>
<p style="color:#888;margin-bottom:1.5rem">Approved testimonials appear on the public
  <a href="/testimonials.php" target="_blank">Testimonials page</a>.</p>

<div class="panel"><table class="table">
<tr><th>Author</th><th>Relationship</th><th>Quote</th><th>Status</th><th>Action</th></tr>
<?php foreach ($testimonials as $t): ?>
<tr>
  <td><?= esc($t['author_name']) ?></td>
  <td><?= esc($t['relationship']) ?></td>
  <td><?= esc(mb_strimwidth($t['quote'], 0, 100, '…')) ?></td>
  <td><span class="badge <?= $t['status'] === 'approved' ? 'paid' : 'new' ?>"><?= esc(ucfirst($t['status'])) ?></span></td>
  <td style="display:flex;gap:.6rem">
    <?php if ($t['status'] === 'pending'): ?>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="approve">
        <input type="hidden" name="id" value="<?= $t['id'] ?>">
        <button class="btn btn-accent" style="padding:.35rem .8rem">Publish</button></form>
    <?php else: ?>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="unpublish">
        <input type="hidden" name="id" value="<?= $t['id'] ?>">
        <button class="btn" style="padding:.35rem .8rem;background:#ddd">Unpublish</button></form>
    <?php endif; ?>
    <form method="post" onsubmit="return confirm('Delete this testimonial permanently?')">
      <?= csrf_field() ?><input type="hidden" name="action" value="delete">
      <input type="hidden" name="id" value="<?= $t['id'] ?>">
      <button style="background:none;border:none;color:#c62828;cursor:pointer">Delete</button></form>
  </td>
</tr>
<?php endforeach; ?>
<?php if (!$testimonials): ?><tr><td colspan="5">No testimonials submitted yet.</td></tr><?php endif; ?>
</table></div>
<?php require __DIR__ . '/_layout_end.php'; ?>
