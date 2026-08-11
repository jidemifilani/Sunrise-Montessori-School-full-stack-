<?php
require_once __DIR__ . '/../includes/auth.php';
$apage = 'datarequests'; $pageTitle = 'Privacy Requests';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (($_POST['action'] ?? '') === 'fulfill') {
        $pdo->prepare("UPDATE data_requests SET status = 'fulfilled', fulfilled_at = NOW() WHERE id = ?")
            ->execute([(int)($_POST['id'] ?? 0)]);
        flash('Request marked as fulfilled.');
    }
    redirect('/admin/data-requests.php');
}

$requests = $pdo->query("SELECT dr.*, u.name, u.email, u.role FROM data_requests dr
    JOIN users u ON u.id = dr.user_id ORDER BY dr.status, dr.created_at DESC")->fetchAll();
require __DIR__ . '/_layout.php';
?>
<h1 style="margin-bottom:1.5rem">Privacy Requests</h1>
<p style="color:#888;margin-bottom:1.5rem">Requests submitted by parents/staff via their portal's "Privacy Requests"
  page. This queue does not automate export or deletion — fulfil each one manually (export their records to a
  file and send it, or remove their account/data), then mark it done here.</p>

<div class="panel"><table class="table">
<tr><th>User</th><th>Role</th><th>Type</th><th>Notes</th><th>Status</th><th>Submitted</th><th>Action</th></tr>
<?php foreach ($requests as $r): ?>
<tr>
  <td><?= esc($r['name']) ?><br><small><?= esc($r['email']) ?></small></td>
  <td><?= esc($r['role']) ?></td>
  <td><?= $r['request_type'] === 'delete' ? 'Delete Account' : 'Export Data' ?></td>
  <td style="max-width:220px"><?= esc($r['notes']) ?></td>
  <td><span class="badge <?= $r['status'] === 'fulfilled' ? 'paid' : 'new' ?>"><?= esc($r['status']) ?></span></td>
  <td><?= date('j M Y', strtotime($r['created_at'])) ?></td>
  <td><?php if ($r['status'] === 'pending'): ?>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="fulfill">
      <input type="hidden" name="id" value="<?= $r['id'] ?>">
      <button class="btn btn-accent" style="padding:.35rem .8rem">Mark Fulfilled</button></form>
  <?php else: ?>
    <?= $r['fulfilled_at'] ? date('j M Y', strtotime($r['fulfilled_at'])) : '' ?>
  <?php endif; ?></td>
</tr>
<?php endforeach; ?>
<?php if (!$requests): ?><tr><td colspan="7">No privacy requests submitted yet.</td></tr><?php endif; ?>
</table></div>
<?php require __DIR__ . '/_layout_end.php'; ?>
