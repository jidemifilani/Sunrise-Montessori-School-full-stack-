<?php
require_once __DIR__ . '/../includes/auth.php';
$apage = 'tourrequests'; $pageTitle = 'Tour Requests';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $status = $_POST['status'] ?? '';
    if (in_array($status, ['new', 'confirmed', 'completed', 'cancelled'], true)) {
        $pdo->prepare("UPDATE tour_requests SET status = ? WHERE id = ?")->execute([$status, (int)($_POST['id'] ?? 0)]);
        flash('Tour request updated.');
    }
    redirect('/admin/tour-requests.php');
}

$pg = paginate_count($pdo, "SELECT COUNT(*) FROM tour_requests");
$requests = $pdo->prepare("SELECT * FROM tour_requests ORDER BY preferred_date DESC LIMIT {$pg['perPage']} OFFSET {$pg['offset']}");
$requests->execute();
$requests = $requests->fetchAll();
require __DIR__ . '/_layout.php';
?>
<h1 style="margin-bottom:1.5rem">Campus Tour Requests</h1>
<div class="panel"><table class="table">
<tr><th>Name</th><th>Contact</th><th>Preferred Date</th><th>Visitors</th><th>Notes</th><th>Status</th><th>Action</th></tr>
<?php foreach ($requests as $r): ?>
<tr>
  <td><?= esc($r['parent_name']) ?></td>
  <td><?= esc($r['email']) ?><br><?= esc($r['phone']) ?></td>
  <td><?= date('j M Y', strtotime($r['preferred_date'])) ?></td>
  <td><?= (int)$r['visitor_count'] ?></td>
  <td style="max-width:200px"><?= esc($r['notes']) ?></td>
  <td><span class="badge <?= $r['status'] === 'confirmed' || $r['status'] === 'completed' ? 'paid' : ($r['status'] === 'cancelled' ? 'unpaid' : 'new') ?>"><?= esc($r['status']) ?></span></td>
  <td><form method="post" style="display:flex;gap:.3rem">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>">
    <select name="status">
      <?php foreach (['new', 'confirmed', 'completed', 'cancelled'] as $s): ?>
      <option <?= $r['status'] === $s ? 'selected' : '' ?>><?= $s ?></option>
      <?php endforeach; ?>
    </select><button class="btn btn-accent" style="padding:.4rem .8rem">Save</button>
  </form></td>
</tr>
<?php endforeach; ?>
<?php if (!$requests) : ?><tr><td colspan="7">No tour requests yet.</td></tr><?php endif; ?>
</table>
<?= render_pagination($pg['page'], $pg['totalPages'], '/admin/tour-requests.php') ?>
</div>
<?php require __DIR__ . '/_layout_end.php'; ?>
