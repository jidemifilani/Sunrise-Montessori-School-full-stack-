<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/images.php';
$apage = 'staffdirectory'; $pageTitle = 'Staff Directory';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $userId = (int)($_POST['user_id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $bio = trim($_POST['bio'] ?? '');
        $show = !empty($_POST['show_on_site']) ? 1 : 0;
        $sort = (int)($_POST['sort_order'] ?? 0);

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
                flash('Photo must be JPG/PNG/WebP up to 4 MB — profile saved without changing the photo.');
            }
        }

        if (!$userId || $title === '') {
            flash('Please choose a staff member and enter a title.');
        } else {
            $existing = $pdo->prepare("SELECT photo FROM staff_profiles WHERE user_id = ?");
            $existing->execute([$userId]);
            $currentPhoto = $existing->fetchColumn();
            $finalPhoto = $photo ?: ($currentPhoto ?: null);

            $pdo->prepare("INSERT INTO staff_profiles (user_id, title, bio, photo, show_on_site, sort_order) VALUES (?,?,?,?,?,?)
                ON DUPLICATE KEY UPDATE title = VALUES(title), bio = VALUES(bio), photo = VALUES(photo),
                show_on_site = VALUES(show_on_site), sort_order = VALUES(sort_order)")
                ->execute([$userId, $title, $bio, $finalPhoto, $show, $sort]);
            flash('Staff profile saved.');
        }
    } elseif ($action === 'delete') {
        $pdo->prepare("DELETE FROM staff_profiles WHERE id = ?")->execute([(int)($_POST['id'] ?? 0)]);
        flash('Profile removed.');
    }
    redirect('/admin/staff-directory.php');
}

$staffUsers = $pdo->query("SELECT * FROM users WHERE role IN ('staff','admin') AND status = 'active' ORDER BY name")->fetchAll();
$profiles = $pdo->query("SELECT sp.*, u.name, u.email FROM staff_profiles sp
    JOIN users u ON u.id = sp.user_id ORDER BY sp.sort_order, u.name")->fetchAll();
require __DIR__ . '/_layout.php';
?>
<h1 style="margin-bottom:1.5rem">Staff Directory</h1>
<p style="color:#888;margin-bottom:1.5rem">Publish public profiles (photo, title, bio) for staff on the
  <a href="/team.php" target="_blank">Meet Our Team</a> page. Only profiles with "Show on website" checked appear publicly.</p>

<div class="panel">
  <h3>Add / Update a Profile</h3>
  <form method="post" enctype="multipart/form-data" style="display:grid;gap:1rem;margin-top:1rem;max-width:560px">
    <?= csrf_field() ?><input type="hidden" name="action" value="save">
    <div><label>Staff Member</label><select name="user_id" required>
      <option value="">— Select —</option>
      <?php foreach ($staffUsers as $s): ?>
        <option value="<?= $s['id'] ?>"><?= esc($s['name']) ?> (<?= esc($s['email']) ?>)</option>
      <?php endforeach; ?></select></div>
    <div><label>Title</label><input name="title" placeholder="e.g. Toddler Community Guide" required></div>
    <div><label>Bio</label><textarea name="bio" rows="3"></textarea></div>
    <div><label>Photo (optional, JPG/PNG/WebP up to 4 MB)</label><input type="file" name="photo" accept="image/*"></div>
    <div><label>Sort Order</label><input type="number" name="sort_order" value="<?= count($profiles) ?>"></div>
    <div><label style="font-weight:400;display:flex;gap:.5rem;align-items:center">
      <input type="checkbox" name="show_on_site" value="1" style="width:auto"> Show on website</label></div>
    <div><button class="btn btn-accent">Save Profile</button></div>
  </form>
  <p style="color:#888;font-size:.85rem;margin-top:.8rem">Selecting a staff member who already has a profile updates it
    (leave the photo field empty to keep their current photo).</p>
</div>

<div class="panel"><h3>All Profiles</h3><table class="table">
<tr><th>Name</th><th>Title</th><th>Visible</th><th>Action</th></tr>
<?php foreach ($profiles as $p): ?>
<tr>
  <td><?= esc($p['name']) ?></td>
  <td><?= esc($p['title']) ?></td>
  <td><span class="badge <?= $p['show_on_site'] ? 'paid' : 'unpaid' ?>"><?= $p['show_on_site'] ? 'Yes' : 'No' ?></span></td>
  <td><form method="post" onsubmit="return confirm('Remove this staff profile?')">
    <?= csrf_field() ?><input type="hidden" name="action" value="delete">
    <input type="hidden" name="id" value="<?= $p['id'] ?>">
    <button style="background:none;border:none;color:#c62828;cursor:pointer">Remove</button></form></td>
</tr>
<?php endforeach; ?>
<?php if (!$profiles): ?><tr><td colspan="4">No staff profiles yet — add one above.</td></tr><?php endif; ?>
</table></div>
<?php require __DIR__ . '/_layout_end.php'; ?>
