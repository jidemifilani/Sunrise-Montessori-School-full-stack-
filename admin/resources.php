<?php
require_once __DIR__ . '/../includes/auth.php';
$apage = 'resources'; $pageTitle = 'Parent Resources';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        $title = trim($_POST['title'] ?? '');
        if ($title === '') {
            flash('Please enter a title.');
        } else {
            $url = trim($_POST['url'] ?? '');
            if ($url !== '' && !preg_match('#^https?://#i', $url)) $url = 'https://' . $url;
            $pdo->prepare("INSERT INTO parent_resources (title, description, url, sort_order) VALUES (?,?,?,?)")
                ->execute([$title, trim($_POST['description'] ?? ''), $url ?: null, (int)($_POST['sort_order'] ?? 0)]);
            flash('Resource added.');
        }
    } elseif ($action === 'delete') {
        $pdo->prepare("DELETE FROM parent_resources WHERE id = ?")->execute([(int)($_POST['id'] ?? 0)]);
        flash('Resource removed.');
    }
    redirect('/admin/resources.php');
}

$resources = $pdo->query("SELECT * FROM parent_resources ORDER BY sort_order, title")->fetchAll();
require __DIR__ . '/_layout.php';
?>
<h1 style="margin-bottom:1.5rem">Parent Resources</h1>
<p style="color:#888;margin-bottom:1.5rem">Published on the public <a href="/resources.php" target="_blank">Parent Resources page</a>.</p>

<div class="panel">
  <h3>Add a Resource</h3>
  <form method="post" style="display:grid;gap:1rem;margin-top:1rem;max-width:640px">
    <?= csrf_field() ?><input type="hidden" name="action" value="add">
    <div><label>Title</label><input name="title" required></div>
    <div><label>Description</label><textarea name="description" rows="2"></textarea></div>
    <div><label>Link (optional)</label><input name="url" placeholder="https://..."></div>
    <div><label>Sort Order</label><input type="number" name="sort_order" value="<?= count($resources) ?>"></div>
    <div><button class="btn btn-accent">Add Resource</button></div>
  </form>
</div>

<div class="panel"><h3>All Resources</h3><table class="table">
<tr><th>Title</th><th>Link</th><th>Action</th></tr>
<?php foreach ($resources as $r): ?>
<tr>
  <td><?= esc($r['title']) ?></td>
  <td><?php if ($r['url']): ?><a href="<?= esc($r['url']) ?>" target="_blank">View</a><?php else: ?>—<?php endif; ?></td>
  <td><form method="post" onsubmit="return confirm('Remove this resource?')">
    <?= csrf_field() ?><input type="hidden" name="action" value="delete">
    <input type="hidden" name="id" value="<?= $r['id'] ?>">
    <button style="background:none;border:none;color:#c62828;cursor:pointer">Remove</button></form></td>
</tr>
<?php endforeach; ?>
<?php if (!$resources): ?><tr><td colspan="3">No resources yet — add one above.</td></tr><?php endif; ?>
</table></div>
<?php require __DIR__ . '/_layout_end.php'; ?>
