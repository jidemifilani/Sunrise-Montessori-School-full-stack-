<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/paystack.php';
require_once __DIR__ . '/../includes/classes.php';
$apage = 'fees'; $pageTitle = 'Fees & Invoices';
$classLevels = all_class_levels($pdo);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_role('admin'); csrf_check();
    if (($_POST['action'] ?? '') === 'reverify') {
        $ref = trim($_POST['reference'] ?? '');
        $res = $ref ? paystack_verify_transaction($ref) : null;
        if ($res === null) {
            flash('Could not reach Paystack to re-verify this payment. Try again shortly.');
        } else {
            switch (paystack_settle_invoice($pdo, $ref, $res)) {
                case 'paid': flash('Invoice marked paid after re-verification.'); break;
                case 'already_paid': flash('Invoice was already marked paid.'); break;
                case 'amount_mismatch': flash('Paystack amount does not match the invoice — not marked paid.'); break;
                case 'not_found': flash('No invoice found with that reference.'); break;
                case 'not_successful': flash('Paystack reports this transaction was not successful.'); break;
                default: flash('Could not re-verify this payment.');
            }
        }
    } elseif (($_POST['action'] ?? '') === 'add_fee') {
        $pdo->prepare("INSERT INTO fee_items (class_level,term,session,description,amount) VALUES (?,?,?,?,?)")
            ->execute([$_POST['class_level'], $_POST['term'], trim($_POST['session']),
                       trim($_POST['description']), (float)$_POST['amount']]);
        flash('Fee item created.');
    } elseif (($_POST['action'] ?? '') === 'invoice_class') {
        // Generate invoices for all students in the fee item's class
        $st = $pdo->prepare("SELECT * FROM fee_items WHERE id=?");
        $st->execute([(int)$_POST['fee_item_id']]);
        if ($fee = $st->fetch()) {
            $students = $pdo->prepare("SELECT id FROM students WHERE class_level=? AND status='active'");
            $students->execute([$fee['class_level']]);
            $ins = $pdo->prepare("INSERT INTO invoices (student_id,fee_item_id,amount) VALUES (?,?,?)");
            $n = 0;
            foreach ($students as $s) { $ins->execute([$s['id'], $fee['id'], $fee['amount']]); $n++; }
            flash("Generated $n invoices for {$fee['class_level']} — {$fee['description']}.");
        }
    }
    redirect('/admin/fees.php');
}
require_role('admin');
if (($_GET['export'] ?? '') === 'csv') {
    $rows = $pdo->query("SELECT s.admission_no, s.name, f.description, i.amount, i.status, i.paystack_ref, i.paid_at, i.created_at
        FROM invoices i JOIN students s ON s.id=i.student_id JOIN fee_items f ON f.id=i.fee_item_id
        ORDER BY i.created_at DESC")->fetchAll();
    csv_export('invoices.csv',
        ['Admission No','Student','Fee Description','Amount','Status','Paystack Ref','Paid At','Created At'],
        $rows);
}
require __DIR__ . '/_layout.php';
?>
<h1 style="margin-bottom:1.5rem">Fees &amp; Invoices</h1>
<div class="panel">
  <h3>Create Fee Item</h3>
  <form method="post" style="display:grid;gap:.9rem;grid-template-columns:repeat(3,1fr)">
    <?= csrf_field() ?><input type="hidden" name="action" value="add_fee">
    <div><label>Class</label><select name="class_level">
      <?php foreach ($classLevels as $c): ?><option><?= esc($c) ?></option><?php endforeach; ?>
    </select></div>
    <div><label>Term</label><select name="term"><option>First</option><option>Second</option><option>Third</option></select></div>
    <div><label>Session</label><input name="session" placeholder="2026/2027" required></div>
    <div style="grid-column:1/3"><label>Description</label><input name="description" placeholder="e.g. Tuition — First Term" required></div>
    <div><label>Amount (₦)</label><input type="number" name="amount" min="0" step="0.01" required></div>
    <div><button class="btn btn-accent">Create Fee</button></div>
  </form>
</div>
<div class="panel"><h3>Fee Items</h3><table class="table">
<tr><th>Class</th><th>Term / Session</th><th>Description</th><th>Amount</th><th>Action</th></tr>
<?php foreach ($pdo->query("SELECT * FROM fee_items ORDER BY id DESC") as $f): ?>
<tr><td><?= esc($f['class_level']) ?></td><td><?= esc($f['term']) ?> / <?= esc($f['session']) ?></td>
<td><?= esc($f['description']) ?></td><td><?= naira($f['amount']) ?></td>
<td><form method="post" onsubmit="return confirm('Generate invoices for every student in this class?')">
  <?= csrf_field() ?><input type="hidden" name="action" value="invoice_class">
  <input type="hidden" name="fee_item_id" value="<?= $f['id'] ?>">
  <button class="btn btn-accent" style="padding:.35rem .8rem">Invoice Class</button></form></td></tr>
<?php endforeach; ?></table></div>
<p><a href="?export=csv" class="btn btn-accent" style="padding:.4rem .9rem">Export Invoices CSV</a></p>
<div class="panel"><h3>Recent Invoices</h3><table class="table">
<tr><th>Student</th><th>Description</th><th>Amount</th><th>Status</th><th>Ref</th><th>Action</th></tr>
<?php $q = $pdo->query("SELECT i.*, s.name, f.description FROM invoices i
  JOIN students s ON s.id=i.student_id JOIN fee_items f ON f.id=i.fee_item_id
  ORDER BY i.created_at DESC LIMIT 30");
foreach ($q as $i): ?>
<tr><td><?= esc($i['name']) ?></td><td><?= esc($i['description']) ?></td>
<td><?= naira($i['amount']) ?></td>
<td><span class="badge <?= esc($i['status']) ?>"><?= esc($i['status']) ?></span></td>
<td><?= esc($i['paystack_ref'] ?? '—') ?></td>
<td><?php if ($i['status'] === 'unpaid' && $i['paystack_ref']): ?>
  <form method="post">
    <?= csrf_field() ?><input type="hidden" name="action" value="reverify">
    <input type="hidden" name="reference" value="<?= esc($i['paystack_ref']) ?>">
    <button class="btn btn-accent" style="padding:.35rem .8rem">Re-verify</button>
  </form>
<?php else: ?>—<?php endif; ?></td></tr>
<?php endforeach; ?></table></div>
<?php require __DIR__ . '/_layout_end.php'; ?>
