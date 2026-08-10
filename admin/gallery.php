<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/images.php';
$apage = 'gallery'; $pageTitle = 'Gallery';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_role('admin','staff'); csrf_check();
    $action = $_POST['action'] ?? '';
    if ($action === 'delete') {
        $pdo->prepare("UPDATE gallery SET deleted_at = NOW() WHERE id = ?")->execute([(int)$_POST['id']]);
        flash('Photo moved to trash.');
    } elseif ($action === 'restore') {
        $pdo->prepare("UPDATE gallery SET deleted_at = NULL WHERE id = ?")->execute([(int)$_POST['id']]);
        flash('Photo restored.');
    } elseif ($action === 'purge') {
        $st = $pdo->prepare("SELECT image_path FROM gallery WHERE id = ? AND deleted_at IS NOT NULL");
        $st->execute([(int)$_POST['id']]);
        if ($row = $st->fetch()) @unlink(__DIR__ . '/../' . $row['image_path']);
        $pdo->prepare("DELETE FROM gallery WHERE id = ? AND deleted_at IS NOT NULL")->execute([(int)$_POST['id']]);
        flash('Photo permanently deleted.');
    } elseif (!empty($_FILES['photo']['tmp_name'])) {
        $allowed = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
        $mime = mime_content_type($_FILES['photo']['tmp_name']);
        if (isset($allowed[$mime]) && $_FILES['photo']['size'] <= 4*1024*1024) {
            $fname = 'uploads/' . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
            $dest = __DIR__ . '/../' . $fname;
            if (!resize_and_save_image($_FILES['photo']['tmp_name'], $mime, $dest)) {
                move_uploaded_file($_FILES['photo']['tmp_name'], $dest);
            }
            $pdo->prepare("INSERT INTO gallery (title,image_path) VALUES (?,?)")
                ->execute([trim($_POST['title'] ?? ''), $fname]);
            flash('Photo uploaded.');
        } else flash('Only JPG/PNG/WebP up to 4 MB allowed.');
    }
    redirect('/admin/gallery.php');
}
require __DIR__ . '/_layout.php';
?>
<h1 style="margin-bottom:1.5rem">Manage Gallery</h1>
<div class="panel">
  <h3>Upload Photo</h3>
  <form method="post" enctype="multipart/form-data" style="display:grid;gap:1rem;margin-top:1rem;max-width:480px">
    <?= csrf_field() ?>
    <div><label>Caption</label><input name="title"></div>
    <div><label>Image (JPG/PNG/WebP, max 4 MB)</label><input type="file" name="photo" accept="image/*" required></div>
    <div><button class="btn btn-accent">Upload</button></div>
  </form>
</div>
<div class="panel gallery-grid">
<?php foreach ($pdo->query("SELECT * FROM gallery WHERE deleted_at IS NULL ORDER BY uploaded_at DESC") as $g): ?>
  <div><img src="/<?= esc($g['image_path']) ?>" alt="<?= esc($g['title'] ?: 'Gallery photo') ?>">
    <form method="post" onsubmit="return confirm('Move this photo to trash?')">
      <?= csrf_field() ?><input type="hidden" name="action" value="delete">
      <input type="hidden" name="id" value="<?= $g['id'] ?>">
      <button style="background:none;border:none;color:#c62828;cursor:pointer">Remove</button></form></div>
<?php endforeach; ?>
</div>
<?php
$trashed = $pdo->query("SELECT * FROM gallery WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC LIMIT 20")->fetchAll();
if ($trashed):
?>
<div class="panel">
  <h3>Trash</h3>
  <table class="table">
  <tr><th>Photo</th><th>Caption</th><th>Deleted</th><th>Actions</th></tr>
  <?php foreach ($trashed as $g): ?>
  <tr>
    <td><img src="/<?= esc($g['image_path']) ?>" alt="<?= esc($g['title'] ?: 'Gallery photo') ?>" style="width:60px;height:60px;object-fit:cover;border-radius:4px"></td>
    <td><?= esc($g['title']) ?></td>
    <td><?= date('j M Y', strtotime($g['deleted_at'])) ?></td>
    <td style="display:flex;gap:.6rem">
      <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="restore">
        <input type="hidden" name="id" value="<?= $g['id'] ?>">
        <button class="btn btn-accent" style="padding:.35rem .8rem">Restore</button></form>
      <form method="post" onsubmit="return confirm('Permanently delete this photo? This cannot be undone.')">
        <?= csrf_field() ?><input type="hidden" name="action" value="purge">
        <input type="hidden" name="id" value="<?= $g['id'] ?>">
        <button style="background:none;border:none;color:#c62828;cursor:pointer">Delete Permanently</button></form>
    </td>
  </tr>
  <?php endforeach; ?>
  </table>
</div>
<?php endif; ?>
<?php require __DIR__ . '/_layout_end.php'; ?>
