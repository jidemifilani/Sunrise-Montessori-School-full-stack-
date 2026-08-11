<?php
require_once __DIR__ . '/../includes/auth.php';
$apage = 'ann'; $pageTitle = 'Announcements';
require_role('admin');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (($_POST['action'] ?? '') === 'delete') {
        $pdo->prepare("DELETE FROM announcements WHERE id=?")->execute([(int)$_POST['id']]);
        flash('Announcement deleted.');
    } else {
        $title = trim($_POST['title'] ?? '');
        $body = trim($_POST['body'] ?? '');
        $audience = ($_POST['audience'] ?? 'parents') === 'all' ? 'all' : 'parents';
        $pdo->prepare("INSERT INTO announcements (title,body,audience) VALUES (?,?,?)")
            ->execute([$title, $body, $audience]);

        // Notify every active user in the chosen audience. Synchronous — fine for a
        // school-sized recipient list; a queue would be worth it at real scale.
        $roleFilter = $audience === 'all' ? "role IN ('parent','staff','admin')" : "role = 'parent'";
        $recipients = $pdo->query("SELECT name, email FROM users WHERE status = 'active' AND $roleFilter")->fetchAll();
        $notified = 0;
        foreach ($recipients as $r) {
            if (send_mail($r['email'], $r['name'], "New Announcement: $title",
                "$title\n\n$body\n\n— " . SCHOOL_NAME)) $notified++;
        }
        flash("Announcement posted and $notified recipient(s) notified.");
    }
    redirect('/admin/announcements.php');
}
$pg = paginate_count($pdo, "SELECT COUNT(*) FROM announcements");
$announcements = $pdo->prepare("SELECT * FROM announcements ORDER BY created_at DESC LIMIT {$pg['perPage']} OFFSET {$pg['offset']}");
$announcements->execute();
require __DIR__ . '/_layout.php';
?>
<h1 style="margin-bottom:1.5rem">Announcements</h1>
<div class="panel">
  <h3>Post Announcement</h3>
  <form method="post" style="display:grid;gap:1rem;margin-top:1rem">
    <?= csrf_field() ?>
    <div><label>Title</label><input name="title" required></div>
    <div><label>Body</label><textarea name="body" rows="4" required></textarea></div>
    <div><label>Audience</label><select name="audience"><option value="parents">Parents</option><option value="all">Everyone</option></select></div>
    <div><button class="btn btn-accent">Post</button></div>
  </form>
</div>
<div class="panel"><table class="table">
<tr><th>Title</th><th>Audience</th><th>Date</th><th>Action</th></tr>
<?php foreach ($announcements as $a): ?>
<tr><td><?= esc($a['title']) ?></td><td><?= esc($a['audience']) ?></td>
<td><?= date('j M Y', strtotime($a['created_at'])) ?></td>
<td><form method="post" onsubmit="return confirm('Delete?')">
  <?= csrf_field() ?><input type="hidden" name="action" value="delete">
  <input type="hidden" name="id" value="<?= $a['id'] ?>">
  <button style="background:none;border:none;color:#c62828;cursor:pointer">Delete</button></form></td></tr>
<?php endforeach; ?></table>
<?= render_pagination($pg['page'], $pg['totalPages'], '/admin/announcements.php') ?>
</div>
<?php require __DIR__ . '/_layout_end.php'; ?>
