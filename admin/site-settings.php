<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/images.php';
$apage = 'sitesettings'; $pageTitle = 'Site Settings';
require_role('admin');

const IMAGE_MIME_EXT = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
const PROGRAMME_IMAGE_KEYS = [
    'programme_toddler' => 'Toddler Community Photo',
    'programme_primary' => 'Primary (Casa) Photo',
    'programme_elementary' => 'Elementary Photo',
];

// Only ever delete files under uploads/ — default asset images (assets/img/...) are
// shared by other parts of the site (page-hero backgrounds, OG fallback, etc.) and
// must never be removed just because an admin swapped out or deleted an override.
function delete_if_uploaded($path) {
    if ($path && strpos($path, 'uploads/') === 0) @unlink(__DIR__ . '/../' . $path);
}

function handle_image_upload($fieldName, $maxDim = 1600) {
    if (empty($_FILES[$fieldName]['tmp_name'])) return [null, null];
    $mime = mime_content_type($_FILES[$fieldName]['tmp_name']);
    if (!isset(IMAGE_MIME_EXT[$mime]) || $_FILES[$fieldName]['size'] > 4 * 1024 * 1024) {
        return [null, 'Image must be JPG/PNG/WebP up to 4 MB.'];
    }
    $path = 'uploads/' . bin2hex(random_bytes(8)) . '.' . IMAGE_MIME_EXT[$mime];
    $dest = __DIR__ . '/../' . $path;
    if (!resize_and_save_image($_FILES[$fieldName]['tmp_name'], $mime, $dest, $maxDim)) {
        move_uploaded_file($_FILES[$fieldName]['tmp_name'], $dest);
    }
    return [$path, null];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'save_logo') {
        [$path, $err] = handle_image_upload('logo');
        if ($err) {
            flash($err);
        } elseif ($path) {
            $pdo->prepare("UPDATE site_settings SET logo_path = ? WHERE id = 1")->execute([$path]);
            flash('Logo updated.');
        } else {
            flash('Please choose an image to upload.');
        }
    } elseif ($action === 'reset_logo') {
        $pdo->exec("UPDATE site_settings SET logo_path = NULL WHERE id = 1");
        flash('Logo reset to the default.');
    } elseif ($action === 'save_colors') {
        $hex = fn($v) => preg_match('/^#[0-9A-Fa-f]{6}$/', $v) ? $v : null;
        $primary = $hex($_POST['color_primary'] ?? '');
        $accent = $hex($_POST['color_accent'] ?? '');
        $dark = $hex($_POST['color_dark'] ?? '');
        if (!$primary || !$accent || !$dark) {
            flash('Please choose a valid color for all three theme colors.');
        } else {
            $pdo->prepare("UPDATE site_settings SET color_primary = ?, color_accent = ?, color_dark = ? WHERE id = 1")
                ->execute([$primary, $accent, $dark]);
            flash('Theme colors updated.');
        }
    } elseif ($action === 'reset_colors') {
        $pdo->exec("UPDATE site_settings SET color_primary = NULL, color_accent = NULL, color_dark = NULL WHERE id = 1");
        flash('Theme colors reset to the defaults.');
    } elseif ($action === 'save_image') {
        $key = $_POST['img_key'] ?? '';
        if (!isset(PROGRAMME_IMAGE_KEYS[$key])) {
            flash('Unknown image.');
        } else {
            [$path, $err] = handle_image_upload('image');
            if ($err) {
                flash($err);
            } elseif ($path) {
                $pdo->prepare("INSERT INTO site_images (img_key, image_path) VALUES (?, ?)
                    ON DUPLICATE KEY UPDATE image_path = VALUES(image_path)")->execute([$key, $path]);
                flash(PROGRAMME_IMAGE_KEYS[$key] . ' updated.');
            } else {
                flash('Please choose an image to upload.');
            }
        }
    } elseif ($action === 'reset_image') {
        $key = $_POST['img_key'] ?? '';
        $pdo->prepare("DELETE FROM site_images WHERE img_key = ?")->execute([$key]);
        flash((PROGRAMME_IMAGE_KEYS[$key] ?? 'Image') . ' reset to the default.');
    } elseif ($action === 'add_slide') {
        [$path, $err] = handle_image_upload('slide');
        if ($err) {
            flash($err);
        } elseif ($path) {
            $maxOrder = (int)$pdo->query("SELECT COALESCE(MAX(sort_order),0) FROM hero_slides")->fetchColumn();
            $pdo->prepare("INSERT INTO hero_slides (image_path, sort_order) VALUES (?, ?)")->execute([$path, $maxOrder + 1]);
            flash('Slide added.');
        } else {
            flash('Please choose an image to upload.');
        }
    } elseif ($action === 'reorder_slide') {
        $pdo->prepare("UPDATE hero_slides SET sort_order = ? WHERE id = ?")
            ->execute([(int)($_POST['sort_order'] ?? 0), (int)($_POST['id'] ?? 0)]);
        flash('Slide order updated.');
    } elseif ($action === 'delete_slide') {
        $id = (int)($_POST['id'] ?? 0);
        $st = $pdo->prepare("SELECT image_path FROM hero_slides WHERE id = ?");
        $st->execute([$id]);
        if ($path = $st->fetchColumn()) delete_if_uploaded($path);
        $pdo->prepare("DELETE FROM hero_slides WHERE id = ?")->execute([$id]);
        flash('Slide removed.');
    }
    redirect('/admin/site-settings.php');
}

$settings = site_settings($pdo);
$slides = $pdo->query("SELECT * FROM hero_slides ORDER BY sort_order, id")->fetchAll();
$images = $pdo->query("SELECT img_key, image_path FROM site_images")->fetchAll(PDO::FETCH_KEY_PAIR);
require __DIR__ . '/_layout.php';
?>
<h1 style="margin-bottom:1.5rem">Site Settings</h1>
<p style="color:#888;margin-bottom:1.5rem">Logo, theme colors, homepage slider and the shared programme photos —
  everything here is live across the whole site the moment you save.</p>

<div class="panel">
  <h3>Logo</h3>
  <div style="display:flex;gap:1.5rem;align-items:center;flex-wrap:wrap;margin-top:1rem">
    <img src="/<?= esc(site_logo($pdo)) ?>" alt="Current logo" style="height:64px" onerror="this.style.display='none'">
    <form method="post" enctype="multipart/form-data" style="display:flex;gap:.8rem;align-items:center;flex-wrap:wrap">
      <?= csrf_field() ?><input type="hidden" name="action" value="save_logo">
      <input type="file" name="logo" accept="image/*" required>
      <button class="btn btn-accent">Upload Logo</button>
    </form>
    <?php if (!empty($settings['logo_path'])): ?>
    <form method="post" onsubmit="return confirm('Reset the logo to the site default?')">
      <?= csrf_field() ?><input type="hidden" name="action" value="reset_logo">
      <button class="btn" style="background:#ddd">Reset to Default</button>
    </form>
    <?php endif; ?>
  </div>
  <p style="color:#888;font-size:.85rem;margin-top:.8rem">JPG/PNG/WebP up to 4 MB. A square image (e.g. 300&times;300) works best.</p>
</div>

<div class="panel">
  <h3>Theme Colors</h3>
  <form method="post" style="display:flex;gap:1.5rem;align-items:flex-end;flex-wrap:wrap;margin-top:1rem">
    <?= csrf_field() ?><input type="hidden" name="action" value="save_colors">
    <div><label>Primary</label><input type="color" name="color_primary" value="<?= esc(site_color($pdo, 'primary')) ?>" style="width:70px;padding:.2rem"></div>
    <div><label>Accent</label><input type="color" name="color_accent" value="<?= esc(site_color($pdo, 'accent')) ?>" style="width:70px;padding:.2rem"></div>
    <div><label>Dark</label><input type="color" name="color_dark" value="<?= esc(site_color($pdo, 'dark')) ?>" style="width:70px;padding:.2rem"></div>
    <div><button class="btn btn-accent">Save Colors</button></div>
  </form>
  <?php if (!empty($settings['color_primary']) || !empty($settings['color_accent']) || !empty($settings['color_dark'])): ?>
  <form method="post" style="margin-top:.8rem" onsubmit="return confirm('Reset theme colors to the site defaults?')">
    <?= csrf_field() ?><input type="hidden" name="action" value="reset_colors">
    <button class="btn" style="background:#ddd;padding:.4rem .9rem">Reset to Defaults</button>
  </form>
  <?php endif; ?>
</div>

<div class="panel">
  <h3>Programme Photos</h3>
  <p style="color:#888;font-size:.85rem;margin:.4rem 0 1.2rem">Reused on the Homepage and Programmes page.</p>
  <div style="display:grid;gap:1.5rem;grid-template-columns:repeat(auto-fit,minmax(260px,1fr))">
    <?php foreach (PROGRAMME_IMAGE_KEYS as $key => $label): ?>
      <div>
        <img src="<?= esc(asset_url(site_image($pdo, $key, 'assets/img/' . str_replace('programme_', 'programme-', $key) . '.jpg'))) ?>"
             alt="<?= esc($label) ?>" style="width:100%;height:140px;object-fit:cover;border-radius:6px;margin-bottom:.6rem">
        <p style="font-weight:600;font-size:.9rem;margin-bottom:.5rem"><?= esc($label) ?></p>
        <form method="post" enctype="multipart/form-data" style="display:flex;gap:.5rem;flex-wrap:wrap;align-items:center">
          <?= csrf_field() ?><input type="hidden" name="action" value="save_image">
          <input type="hidden" name="img_key" value="<?= esc($key) ?>">
          <input type="file" name="image" accept="image/*" required style="max-width:160px">
          <button class="btn btn-accent" style="padding:.4rem .8rem">Save</button>
        </form>
        <?php if (isset($images[$key])): ?>
        <form method="post" style="margin-top:.4rem" onsubmit="return confirm('Reset this photo to the default?')">
          <?= csrf_field() ?><input type="hidden" name="action" value="reset_image">
          <input type="hidden" name="img_key" value="<?= esc($key) ?>">
          <button style="background:none;border:none;color:#c62828;cursor:pointer;font-size:.85rem">Reset to Default</button>
        </form>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<div class="panel">
  <h3>Homepage Hero Slider</h3>
  <p style="color:#888;font-size:.85rem;margin:.4rem 0 1.2rem">The slideshow at the top of the homepage. Lower sort order shows first.</p>
  <form method="post" enctype="multipart/form-data" style="display:flex;gap:.8rem;align-items:center;flex-wrap:wrap;margin-bottom:1.4rem">
    <?= csrf_field() ?><input type="hidden" name="action" value="add_slide">
    <input type="file" name="slide" accept="image/*" required>
    <button class="btn btn-accent">Add Slide</button>
  </form>
  <div style="display:grid;gap:1rem;grid-template-columns:repeat(auto-fit,minmax(220px,1fr))">
    <?php foreach ($slides as $s): ?>
      <div style="border:1px solid #eee;border-radius:8px;padding:.8rem;text-align:center">
        <img src="<?= esc(asset_url($s['image_path'])) ?>" alt="" style="width:100%;height:110px;object-fit:cover;border-radius:6px;margin-bottom:.6rem">
        <form method="post" style="display:flex;gap:.4rem;justify-content:center;align-items:center">
          <?= csrf_field() ?><input type="hidden" name="action" value="reorder_slide">
          <input type="hidden" name="id" value="<?= $s['id'] ?>">
          <label style="font-weight:400;font-size:.85rem">Order</label>
          <input type="number" name="sort_order" value="<?= $s['sort_order'] ?>" style="width:60px" onchange="this.form.submit()">
        </form>
        <form method="post" style="margin-top:.5rem" onsubmit="return confirm('Remove this slide?')">
          <?= csrf_field() ?><input type="hidden" name="action" value="delete_slide">
          <input type="hidden" name="id" value="<?= $s['id'] ?>">
          <button style="background:none;border:none;color:#c62828;cursor:pointer;font-size:.85rem">Remove</button>
        </form>
      </div>
    <?php endforeach; ?>
    <?php if (!$slides): ?><p>No slides configured — the homepage will show no hero background until you add one.</p><?php endif; ?>
  </div>
</div>
<?php require __DIR__ . '/_layout_end.php'; ?>
