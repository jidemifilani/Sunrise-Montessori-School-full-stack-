<?php
require_once __DIR__ . '/../includes/auth.php';
$apage = 'sitealerts'; $pageTitle = 'Site Alert Banner';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    if ($action === 'publish') {
        $message = trim($_POST['message'] ?? '');
        $level = $_POST['level'] ?? 'info';
        if ($message === '' || !in_array($level, ['info','warning','critical'], true)) {
            flash('Please enter a message and choose a level.');
        } else {
            $pdo->exec("UPDATE site_alerts SET active = 0");
            $pdo->prepare("INSERT INTO site_alerts (message, level, active) VALUES (?, ?, 1)")
                ->execute([$message, $level]);
            flash('Alert published — it now appears at the top of every public page.');
        }
    } elseif ($action === 'deactivate') {
        $pdo->prepare("UPDATE site_alerts SET active = 0 WHERE id = ?")->execute([(int)($_POST['id'] ?? 0)]);
        flash('Alert taken down.');
    } elseif ($action === 'reactivate') {
        $pdo->exec("UPDATE site_alerts SET active = 0");
        $pdo->prepare("UPDATE site_alerts SET active = 1 WHERE id = ?")->execute([(int)($_POST['id'] ?? 0)]);
        flash('Alert re-published.');
    } elseif ($action === 'delete') {
        $pdo->prepare("DELETE FROM site_alerts WHERE id = ?")->execute([(int)($_POST['id'] ?? 0)]);
        flash('Alert deleted.');
    }
    redirect('/admin/site-alerts.php');
}

$alerts = $pdo->query("SELECT * FROM site_alerts ORDER BY created_at DESC LIMIT 20")->fetchAll();
require __DIR__ . '/_layout.php';
?>
<h1 style="margin-bottom:1.5rem">Site Alert Banner</h1>
<p style="color:#888;margin-bottom:1.5rem">Only one alert can be active at a time — publishing a new one automatically
  replaces whatever is currently live. Visitors can dismiss it; publishing a new alert shows it again even to
  visitors who dismissed a previous one.</p>

<div class="panel">
  <h3>Publish an Alert</h3>
  <form method="post" style="display:grid;gap:1rem;margin-top:1rem;max-width:640px">
    <?= csrf_field() ?><input type="hidden" name="action" value="publish">
    <div><label>Message</label><textarea name="message" rows="2" maxlength="500" required
      placeholder="e.g. School will be closed Friday due to public holiday."></textarea></div>
    <div><label>Level</label><select name="level">
      <option value="info">Info</option>
      <option value="warning">Warning</option>
      <option value="critical">Critical</option>
    </select></div>
    <div><button class="btn btn-accent">Publish Alert</button></div>
  </form>
</div>

<div class="panel"><h3>Alert History</h3><table class="table">
<tr><th>Message</th><th>Level</th><th>Status</th><th>Published</th><th>Action</th></tr>
<?php foreach ($alerts as $a): ?>
<tr>
  <td><?= esc($a['message']) ?></td>
  <td><?= esc(ucfirst($a['level'])) ?></td>
  <td><span class="badge <?= $a['active'] ? 'paid' : 'unpaid' ?>"><?= $a['active'] ? 'Live' : 'Inactive' ?></span></td>
  <td><?= date('j M Y, g:i A', strtotime($a['created_at'])) ?></td>
  <td style="display:flex;gap:.6rem">
    <?php if ($a['active']): ?>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="deactivate">
        <input type="hidden" name="id" value="<?= $a['id'] ?>">
        <button class="btn" style="padding:.35rem .8rem;background:#ddd">Take Down</button></form>
    <?php else: ?>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="reactivate">
        <input type="hidden" name="id" value="<?= $a['id'] ?>">
        <button class="btn btn-accent" style="padding:.35rem .8rem">Re-publish</button></form>
    <?php endif; ?>
    <form method="post" onsubmit="return confirm('Delete this alert permanently?')">
      <?= csrf_field() ?><input type="hidden" name="action" value="delete">
      <input type="hidden" name="id" value="<?= $a['id'] ?>">
      <button style="background:none;border:none;color:#c62828;cursor:pointer">Delete</button></form>
  </td>
</tr>
<?php endforeach; ?>
<?php if (!$alerts): ?><tr><td colspan="5">No alerts published yet.</td></tr><?php endif; ?>
</table></div>
<?php require __DIR__ . '/_layout_end.php'; ?>
