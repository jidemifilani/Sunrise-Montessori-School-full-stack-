<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/images.php';
$apage = 'clubs'; $pageTitle = 'Clubs';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'add' || $action === 'update') {
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $active = !empty($_POST['active']) ? 1 : 0;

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
            } else {
                flash('Photo must be JPG/PNG/WebP up to 4 MB — club saved without changing the photo.');
            }
        }

        if ($name === '') {
            flash('Club name is required.');
        } elseif ($action === 'add') {
            $base = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $name), '-')) ?: 'club';
            $slug = $base;
            $st = $pdo->prepare("SELECT COUNT(*) FROM clubs WHERE slug = ?");
            $n = 2;
            while (true) {
                $st->execute([$slug]);
                if (!$st->fetchColumn()) break;
                $slug = $base . '-' . $n++;
            }
            $pdo->prepare("INSERT INTO clubs (name, slug, description, photo, active) VALUES (?,?,?,?,?)")
                ->execute([$name, $slug, $description, $photo, $active]);
            flash('Club created.');
        } else {
            $id = (int)($_POST['id'] ?? 0);
            if ($photo) {
                $pdo->prepare("UPDATE clubs SET name=?, description=?, photo=?, active=? WHERE id=?")
                    ->execute([$name, $description, $photo, $active, $id]);
            } else {
                $pdo->prepare("UPDATE clubs SET name=?, description=?, active=? WHERE id=?")
                    ->execute([$name, $description, $active, $id]);
            }
            flash('Club updated.');
        }
    } elseif ($action === 'delete') {
        $pdo->prepare("DELETE FROM clubs WHERE id = ?")->execute([(int)($_POST['id'] ?? 0)]);
        flash('Club and its activity history removed.');
    }
    redirect('/admin/clubs.php');
}

$clubs = $pdo->query("SELECT * FROM clubs ORDER BY name")->fetchAll();
require __DIR__ . '/_layout.php';
?>
<h1 style="margin-bottom:1.5rem">Clubs</h1>

<div class="panel">
  <h3>Add a Club</h3>
  <form method="post" enctype="multipart/form-data" style="display:grid;gap:1rem;margin-top:1rem;max-width:560px">
    <?= csrf_field() ?><input type="hidden" name="action" value="add">
    <div><label>Club Name</label><input name="name" placeholder="e.g. Chess Club" required></div>
    <div><label>Description</label><textarea name="description" rows="3" placeholder="What the club does, who it's for"></textarea></div>
    <div><label>Photo (optional, JPG/PNG/WebP up to 4 MB)</label><input type="file" name="photo" accept="image/*"></div>
    <div><label style="font-weight:400;display:flex;gap:.5rem;align-items:center">
      <input type="checkbox" name="active" value="1" checked style="width:auto"> Visible on the public Clubs page</label></div>
    <div><button class="btn btn-accent">Create Club</button></div>
  </form>
</div>

<div class="panel"><h3>All Clubs</h3>
<?php foreach ($clubs as $c): ?>
  <details style="margin-bottom:1rem;border:1px solid #eee;border-radius:8px;padding:.9rem 1.2rem">
    <summary style="cursor:pointer;font-weight:600;display:flex;justify-content:space-between;align-items:center">
      <span><?= esc($c['name']) ?> <?php if (!$c['active']): ?><span class="badge unpaid">hidden</span><?php endif; ?></span>
      <a href="/club-view.php?slug=<?= esc($c['slug']) ?>" target="_blank" style="font-weight:400;font-size:.85rem">View public page &rarr;</a>
    </summary>
    <form method="post" enctype="multipart/form-data" style="display:grid;gap:1rem;margin-top:1rem;max-width:560px">
      <?= csrf_field() ?><input type="hidden" name="action" value="update">
      <input type="hidden" name="id" value="<?= $c['id'] ?>">
      <?php if ($c['photo']): ?><img src="/<?= esc($c['photo']) ?>" style="width:160px;height:110px;object-fit:cover;border-radius:6px"><?php endif; ?>
      <div><label>Club Name</label><input name="name" value="<?= esc($c['name']) ?>" required></div>
      <div><label>Description</label><textarea name="description" rows="3"><?= esc($c['description']) ?></textarea></div>
      <div><label>Replace Photo (optional)</label><input type="file" name="photo" accept="image/*"></div>
      <div><label style="font-weight:400;display:flex;gap:.5rem;align-items:center">
        <input type="checkbox" name="active" value="1" <?= $c['active'] ? 'checked' : '' ?> style="width:auto"> Visible on the public Clubs page</label></div>
      <div style="display:flex;gap:.8rem">
        <button class="btn btn-accent">Save Changes</button>
      </div>
    </form>
    <form method="post" style="margin-top:.8rem" onsubmit="return confirm('Delete this club? All of its assigned teachers and posted activities are removed too. This cannot be undone.')">
      <?= csrf_field() ?><input type="hidden" name="action" value="delete">
      <input type="hidden" name="id" value="<?= $c['id'] ?>">
      <button style="background:none;border:none;color:#c62828;cursor:pointer">Delete Club</button>
    </form>
  </details>
<?php endforeach; ?>
<?php if (!$clubs): ?><p>No clubs yet — add one above.</p><?php endif; ?>
</div>
<?php require __DIR__ . '/_layout_end.php'; ?>
