<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/clubs.php';
require_once __DIR__ . '/../includes/images.php';
$apage = 'clubactivities'; $pageTitle = 'Club Activities';
require_role('admin', 'staff');
$u = current_user();
$myClubs = accessible_clubs($pdo, $u);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $clubId = (int)($_POST['club_id'] ?? 0);
    require_club_access($pdo, $u, $clubId);

    if ($action === 'add') {
        $title = trim($_POST['title'] ?? '');
        $details = trim($_POST['details'] ?? '');
        $postedAt = ($_POST['posted_at'] ?? '') ?: date('Y-m-d');
        $mediaType = in_array($_POST['media_type'] ?? '', ['none', 'image', 'video_url'], true)
            ? $_POST['media_type'] : 'none';
        $mediaPath = null;
        $mediaUrl = null;

        if ($title === '') {
            flash('A title is required.');
        } elseif ($mediaType === 'image') {
            if (empty($_FILES['media_file']['tmp_name'])) {
                flash('Please choose an image to upload.');
                redirect('/admin/club-activities.php?club=' . $clubId);
            }
            $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            $mime = mime_content_type($_FILES['media_file']['tmp_name']);
            if (!isset($allowed[$mime]) || $_FILES['media_file']['size'] > 6 * 1024 * 1024) {
                flash('Image must be JPG/PNG/WebP up to 6 MB.');
                redirect('/admin/club-activities.php?club=' . $clubId);
            }
            $mediaPath = 'uploads/' . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
            $dest = __DIR__ . '/../' . $mediaPath;
            if (!resize_and_save_image($_FILES['media_file']['tmp_name'], $mime, $dest)) {
                move_uploaded_file($_FILES['media_file']['tmp_name'], $dest);
            }
        } elseif ($mediaType === 'video_url') {
            $mediaUrl = video_embed_url($_POST['video_url'] ?? '');
            if (!$mediaUrl) {
                flash('Please paste a valid YouTube or Vimeo link.');
                redirect('/admin/club-activities.php?club=' . $clubId);
            }
        }

        if ($title !== '') {
            $pdo->prepare("INSERT INTO club_activities (club_id, title, details, media_type, media_path, media_url, posted_at, created_by)
                VALUES (?,?,?,?,?,?,?,?)")
                ->execute([$clubId, $title, $details, $mediaType, $mediaPath, $mediaUrl, $postedAt, $u['id']]);
            flash('Activity posted.');
        }
    } elseif ($action === 'delete') {
        $st = $pdo->prepare("SELECT media_path FROM club_activities WHERE id = ? AND club_id = ?");
        $st->execute([(int)($_POST['id'] ?? 0), $clubId]);
        if ($row = $st->fetch()) {
            if ($row['media_path']) @unlink(__DIR__ . '/../' . $row['media_path']);
            $pdo->prepare("DELETE FROM club_activities WHERE id = ? AND club_id = ?")
                ->execute([(int)$_POST['id'], $clubId]);
            flash('Activity removed.');
        }
    }
    redirect('/admin/club-activities.php?club=' . $clubId);
}

$selectedClubId = (int)($_GET['club'] ?? ($myClubs[0]['id'] ?? 0));
$selectedClub = null;
foreach ($myClubs as $c) if ((int)$c['id'] === $selectedClubId) $selectedClub = $c;
if (!$selectedClub && $myClubs) $selectedClub = $myClubs[0];

$activities = [];
if ($selectedClub) {
    $st = $pdo->prepare("SELECT * FROM club_activities WHERE club_id = ? ORDER BY posted_at DESC, id DESC");
    $st->execute([$selectedClub['id']]);
    $activities = $st->fetchAll();
}
require __DIR__ . '/_layout.php';
?>
<h1 style="margin-bottom:1.5rem">Club Activities</h1>

<?php if (!$myClubs): ?>
<div class="panel"><p>You are not assigned to any club yet. Ask an admin to assign you one in
  <a href="/admin/club-teachers.php">Club Teachers</a>.</p></div>
<?php else: ?>

<div class="panel">
  <form method="get" style="margin-bottom:1rem">
    <label>Club</label><select name="club" onchange="this.form.submit()">
      <?php foreach ($myClubs as $c): ?>
        <option value="<?= $c['id'] ?>" <?= $c['id'] == $selectedClub['id'] ? 'selected' : '' ?>><?= esc($c['name']) ?></option>
      <?php endforeach; ?>
    </select>
  </form>

  <h3>Post an Activity</h3>
  <form method="post" enctype="multipart/form-data" style="display:grid;gap:1rem;margin-top:1rem;max-width:600px" id="activityForm">
    <?= csrf_field() ?><input type="hidden" name="action" value="add">
    <input type="hidden" name="club_id" value="<?= $selectedClub['id'] ?>">
    <div><label>Date</label><input type="date" name="posted_at" value="<?= date('Y-m-d') ?>" required></div>
    <div><label>Title</label><input name="title" placeholder="e.g. First Chess Tournament" required></div>
    <div><label>Details</label><textarea name="details" rows="3" placeholder="What happened, who took part"></textarea></div>
    <div><label>Media</label>
      <select name="media_type" onchange="document.getElementById('mediaImage').style.display=this.value==='image'?'block':'none';document.getElementById('mediaVideo').style.display=this.value==='video_url'?'block':'none'">
        <option value="none">None</option>
        <option value="image">Photo</option>
        <option value="video_url">YouTube / Vimeo Link</option>
      </select></div>
    <div id="mediaImage" style="display:none"><label>Photo (JPG/PNG/WebP up to 6 MB)</label><input type="file" name="media_file" accept="image/*"></div>
    <div id="mediaVideo" style="display:none"><label>Video URL</label><input name="video_url" placeholder="https://www.youtube.com/watch?v=..."></div>
    <div><button class="btn btn-accent">Post Activity</button></div>
  </form>
</div>

<div class="panel"><h3>Recent Activities — <?= esc($selectedClub['name']) ?></h3>
<?php foreach ($activities as $a): ?>
  <div class="news-item" style="margin-bottom:1rem">
    <h4><?= esc($a['title']) ?></h4>
    <small style="color:#999"><?= date('j M Y', strtotime($a['posted_at'])) ?>
      <?php if ($a['media_type'] === 'image'): ?>&middot; photo<?php elseif ($a['media_type'] === 'video_url'): ?>&middot; video<?php endif; ?></small>
    <?php if ($a['details']): ?><p style="margin-top:.5rem"><?= nl2br(esc($a['details'])) ?></p><?php endif; ?>
    <?php if ($a['media_type'] === 'image'): ?>
      <img src="/<?= esc($a['media_path']) ?>" style="max-width:200px;border-radius:6px;margin-top:.5rem;display:block">
    <?php endif; ?>
    <form method="post" style="margin-top:.5rem" onsubmit="return confirm('Remove this activity?')">
      <?= csrf_field() ?><input type="hidden" name="action" value="delete">
      <input type="hidden" name="club_id" value="<?= $selectedClub['id'] ?>">
      <input type="hidden" name="id" value="<?= $a['id'] ?>">
      <button style="background:none;border:none;color:#c62828;cursor:pointer;font-size:.85rem">Remove</button>
    </form>
  </div>
<?php endforeach; ?>
<?php if (!$activities): ?><p>No activities posted for this club yet.</p><?php endif; ?>
</div>
<?php endif; ?>
<?php require __DIR__ . '/_layout_end.php'; ?>
