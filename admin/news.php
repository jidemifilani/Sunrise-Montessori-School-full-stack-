<?php
require_once __DIR__ . '/../includes/auth.php';
$apage = 'news'; $pageTitle = 'News';
require_role('admin');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    if ($action === 'delete') {
        $pdo->prepare("UPDATE news SET deleted_at = NOW() WHERE id = ?")->execute([(int)$_POST['id']]);
        flash('Article moved to trash.');
    } elseif ($action === 'restore') {
        $pdo->prepare("UPDATE news SET deleted_at = NULL WHERE id = ?")->execute([(int)$_POST['id']]);
        flash('Article restored.');
    } elseif ($action === 'purge') {
        $pdo->prepare("DELETE FROM news WHERE id = ? AND deleted_at IS NOT NULL")->execute([(int)$_POST['id']]);
        flash('Article permanently deleted.');
    } else {
        $slug = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $_POST['title']), '-'));
        $pub  = !empty($_POST['published']) ? date('Y-m-d H:i:s') : null;
        $category = trim($_POST['category'] ?? '') ?: null;
        if (!empty($_POST['id'])) {
            $pdo->prepare("UPDATE news SET title=?, slug=?, body=?, category=?, published_at=COALESCE(published_at, ?) WHERE id=?")
                ->execute([$_POST['title'], $slug, $_POST['body'], $category, $pub, (int)$_POST['id']]);
            flash('Article updated.');
        } else {
            $pdo->prepare("INSERT INTO news (title,slug,body,category,published_at) VALUES (?,?,?,?,?)")
                ->execute([$_POST['title'], $slug . '-' . time(), $_POST['body'], $category, $pub]);
            flash('Article created.');
        }
    }
    redirect('/admin/news.php');
}
$edit = null;
if (!empty($_GET['edit'])) {
    $st = $pdo->prepare("SELECT * FROM news WHERE id=?"); $st->execute([(int)$_GET['edit']]);
    $edit = $st->fetch();
}
$pg = paginate_count($pdo, "SELECT COUNT(*) FROM news WHERE deleted_at IS NULL");
$list = $pdo->prepare("SELECT * FROM news WHERE deleted_at IS NULL ORDER BY created_at DESC LIMIT {$pg['perPage']} OFFSET {$pg['offset']}");
$list->execute();
require __DIR__ . '/_layout.php';
?>
<h1 style="margin-bottom:1.5rem">Manage News</h1>
<div class="panel">
  <h3><?= $edit ? 'Edit Article' : 'New Article' ?></h3>
  <form method="post" style="display:grid;gap:1rem;margin-top:1rem">
    <?= csrf_field() ?>
    <?php if ($edit): ?><input type="hidden" name="id" value="<?= $edit['id'] ?>"><?php endif; ?>
    <div><label>Title</label><input name="title" required value="<?= esc($edit['title'] ?? '') ?>"></div>
    <div><label>Body</label><textarea name="body" rows="7" required><?= esc($edit['body'] ?? '') ?></textarea></div>
    <div><label>Category (optional)</label><input name="category" placeholder="e.g. Events, Achievements, Announcements" value="<?= esc($edit['category'] ?? '') ?>"></div>
    <label><input type="checkbox" name="published" style="width:auto" <?= !empty($edit['published_at'])?'checked':'' ?>> Published</label>
    <div><button class="btn btn-accent">Save</button>
      <?php if ($edit): ?><a href="/admin/news.php" class="btn" style="background:#ddd">Cancel</a><?php endif; ?></div>
  </form>
</div>
<div class="panel"><table class="table">
<tr><th>Title</th><th>Category</th><th>Published</th><th>Actions</th></tr>
<?php foreach ($list as $n): ?>
<tr><td><?= esc($n['title']) ?></td>
    <td><?= esc($n['category'] ?: '—') ?></td>
    <td><?= $n['published_at'] ? date('j M Y', strtotime($n['published_at'])) : '<em>draft</em>' ?></td>
    <td><a href="?edit=<?= $n['id'] ?>">Edit</a> &nbsp;
      <form method="post" style="display:inline" onsubmit="return confirm('Move this article to trash?')">
        <?= csrf_field() ?><input type="hidden" name="action" value="delete">
        <input type="hidden" name="id" value="<?= $n['id'] ?>">
        <button style="background:none;border:none;color:#c62828;cursor:pointer">Delete</button>
      </form></td></tr>
<?php endforeach; ?></table>
<?= render_pagination($pg['page'], $pg['totalPages'], '/admin/news.php') ?>
</div>
<?php
$trashed = $pdo->query("SELECT * FROM news WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC LIMIT 20")->fetchAll();
if ($trashed):
?>
<div class="panel">
  <h3>Trash</h3>
  <table class="table">
  <tr><th>Title</th><th>Deleted</th><th>Actions</th></tr>
  <?php foreach ($trashed as $n): ?>
  <tr>
    <td><?= esc($n['title']) ?></td>
    <td><?= date('j M Y', strtotime($n['deleted_at'])) ?></td>
    <td style="display:flex;gap:.6rem">
      <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="restore">
        <input type="hidden" name="id" value="<?= $n['id'] ?>">
        <button class="btn btn-accent" style="padding:.35rem .8rem">Restore</button></form>
      <form method="post" onsubmit="return confirm('Permanently delete this article? This cannot be undone.')">
        <?= csrf_field() ?><input type="hidden" name="action" value="purge">
        <input type="hidden" name="id" value="<?= $n['id'] ?>">
        <button style="background:none;border:none;color:#c62828;cursor:pointer">Delete Permanently</button></form>
    </td>
  </tr>
  <?php endforeach; ?>
  </table>
</div>
<?php endif; ?>
<?php require __DIR__ . '/_layout_end.php'; ?>
