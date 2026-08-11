<?php
require_once __DIR__ . '/../includes/auth.php';
$ppage = 'privacy'; $pageTitle = 'Privacy Requests';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_role('parent'); csrf_check();
    $type = ($_POST['request_type'] ?? '') === 'delete' ? 'delete' : 'export';
    $notes = trim($_POST['notes'] ?? '');
    $u = current_user();
    $pdo->prepare("INSERT INTO data_requests (user_id, request_type, notes) VALUES (?, ?, ?)")
        ->execute([$u['id'], $type, $notes]);
    notify_admin('New privacy request: ' . ($type === 'delete' ? 'Account deletion' : 'Data export'),
        "{$u['name']} ({$u['email']}) requested a $type of their data.\n\n" . ($notes ?: '(no additional notes)')
        . "\n\nReview it in Admin → Privacy Requests.");
    flash('Your request has been submitted. The school will be in touch to confirm and process it.');
    redirect('/portal/privacy-requests.php');
}

require __DIR__ . '/_layout.php';
$u = current_user();
$requests = $pdo->prepare("SELECT * FROM data_requests WHERE user_id = ? ORDER BY created_at DESC");
$requests->execute([$u['id']]);
$requests = $requests->fetchAll();
?>
<h1 style="margin-bottom:1.5rem">Privacy Requests</h1>
<div class="panel">
  <p style="margin-bottom:1rem;color:#555">You can request a copy of the personal data we hold about you and your
    child(ren), or request deletion of your account. See our <a href="/privacy.php">Privacy Policy</a> for details.
    Requests are reviewed and fulfilled by the school office — this isn't instant.</p>
  <form method="post" style="display:grid;gap:1rem;max-width:520px">
    <?= csrf_field() ?>
    <div><label>Request Type</label><select name="request_type">
      <option value="export">Export my data</option>
      <option value="delete">Delete my account</option>
    </select></div>
    <div><label>Additional Notes (optional)</label><textarea name="notes" rows="3"></textarea></div>
    <div><button class="btn btn-accent">Submit Request</button></div>
  </form>
</div>

<div class="panel"><h3>Your Request History</h3><table class="table">
<tr><th>Type</th><th>Status</th><th>Submitted</th></tr>
<?php foreach ($requests as $r): ?>
<tr><td><?= $r['request_type'] === 'delete' ? 'Delete Account' : 'Export Data' ?></td>
<td><span class="badge <?= $r['status'] === 'fulfilled' ? 'paid' : 'new' ?>"><?= esc($r['status']) ?></span></td>
<td><?= date('j M Y', strtotime($r['created_at'])) ?></td></tr>
<?php endforeach; ?>
<?php if (!$requests): ?><tr><td colspan="3">No requests submitted yet.</td></tr><?php endif; ?>
</table></div>
<?php require __DIR__ . '/_layout_end.php'; ?>
