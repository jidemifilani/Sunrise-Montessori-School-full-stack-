<?php
require_once __DIR__ . '/../includes/auth.php';
$ppage = 'fees'; $pageTitle = 'Fees & Payments';
require __DIR__ . '/_layout.php';
$st = $pdo->prepare("SELECT i.*, s.name sname, f.description FROM invoices i
  JOIN students s ON s.id=i.student_id JOIN fee_items f ON f.id=i.fee_item_id
  WHERE s.parent_user_id=? ORDER BY i.status DESC, i.created_at DESC");
$st->execute([$u['id']]);
$invoices = $st->fetchAll();
?>
<h1 style="margin-bottom:1.5rem">Fees &amp; Payments</h1>
<div class="panel"><table class="table">
<tr><th>Child</th><th>Description</th><th>Amount</th><th>Status</th><th>Action</th></tr>
<?php foreach ($invoices as $i): ?>
<tr><td><?= esc($i['sname']) ?></td><td><?= esc($i['description']) ?></td>
<td><?= naira($i['amount']) ?></td>
<td><span class="badge <?= esc($i['status']) ?>"><?= esc($i['status']) ?></span>
  <?= $i['paid_at'] ? '<br><small>'.date('j M Y', strtotime($i['paid_at'])).'</small>' : '' ?></td>
<td><?php if ($i['status'] === 'unpaid'): ?>
  <form method="post" action="/payment/initialize.php">
    <?= csrf_field() ?><input type="hidden" name="invoice_id" value="<?= $i['id'] ?>">
    <button class="btn btn-accent" style="padding:.4rem 1rem">Pay Now</button>
  </form>
<?php else: ?><a href="/receipt.php?invoice_id=<?= $i['id'] ?>" target="_blank">View Receipt</a><?php endif; ?></td></tr>
<?php endforeach; ?>
<?php if (!$invoices): ?><tr><td colspan="5">No invoices yet.</td></tr><?php endif; ?>
</table></div>
<p style="color:#777;font-size:.85rem">Payments are processed securely by Paystack. You will be redirected to complete payment.</p>
<?php require __DIR__ . '/_layout_end.php'; ?>
