<?php
require_once __DIR__ . '/../includes/auth.php';
$apage = 'newsletter'; $pageTitle = 'Newsletter Subscribers';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (($_POST['action'] ?? '') === 'delete') {
        $pdo->prepare("DELETE FROM newsletter_subscribers WHERE id = ?")->execute([(int)($_POST['id'] ?? 0)]);
        flash('Subscriber removed.');
    }
    redirect('/admin/newsletter.php');
}

if (($_GET['export'] ?? '') === 'csv') {
    $rows = $pdo->query("SELECT email, subscribed_at FROM newsletter_subscribers ORDER BY subscribed_at DESC")->fetchAll();
    csv_export('newsletter-subscribers.csv', ['Email', 'Subscribed'], $rows);
}

$pg = paginate_count($pdo, "SELECT COUNT(*) FROM newsletter_subscribers");
$subscribers = $pdo->prepare("SELECT * FROM newsletter_subscribers ORDER BY subscribed_at DESC LIMIT {$pg['perPage']} OFFSET {$pg['offset']}");
$subscribers->execute();
$subscribers = $subscribers->fetchAll();
require __DIR__ . '/_layout.php';
?>
<h1 style="margin-bottom:1.5rem">Newsletter Subscribers (<?= (int)$pg['total'] ?>)</h1>
<p><a href="?export=csv" class="btn btn-accent" style="padding:.4rem .9rem">Export CSV</a></p>
<div class="panel"><table class="table">
<tr><th>Email</th><th>Subscribed</th><th>Action</th></tr>
<?php foreach ($subscribers as $s): ?>
<tr><td><?= esc($s['email']) ?></td><td><?= date('j M Y', strtotime($s['subscribed_at'])) ?></td>
<td><form method="post" onsubmit="return confirm('Remove this subscriber?')">
  <?= csrf_field() ?><input type="hidden" name="action" value="delete">
  <input type="hidden" name="id" value="<?= $s['id'] ?>">
  <button style="background:none;border:none;color:#c62828;cursor:pointer">Remove</button></form></td></tr>
<?php endforeach; ?>
<?php if (!$subscribers): ?><tr><td colspan="3">No subscribers yet.</td></tr><?php endif; ?>
</table>
<?= render_pagination($pg['page'], $pg['totalPages'], '/admin/newsletter.php') ?>
</div>
<?php require __DIR__ . '/_layout_end.php'; ?>
