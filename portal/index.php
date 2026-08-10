<?php
require_once __DIR__ . '/../includes/auth.php';
$ppage = 'dash'; $pageTitle = 'Dashboard';
require __DIR__ . '/_layout.php';
$st = $pdo->prepare("SELECT * FROM students WHERE parent_user_id=?");
$st->execute([$u['id']]);
$children = $st->fetchAll();
$unpaid = $pdo->prepare("SELECT COALESCE(SUM(i.amount),0) t FROM invoices i
  JOIN students s ON s.id=i.student_id WHERE s.parent_user_id=? AND i.status='unpaid'");
$unpaid->execute([$u['id']]);
$owed = $unpaid->fetch()['t'];
?>
<h1 style="margin-bottom:1.5rem">Welcome, <?= esc($u['name']) ?></h1>
<div class="dash-cards">
  <div class="dash-card"><div class="num"><?= count($children) ?></div>Registered Child<?= count($children)==1?'':'ren' ?></div>
  <div class="dash-card"><div class="num"><?= naira($owed) ?></div>Outstanding Fees</div>
</div>
<div class="panel"><h3>Your Children</h3><table class="table">
<tr><th>Admission No</th><th>Name</th><th>Class</th></tr>
<?php foreach ($children as $c): ?>
<tr><td><?= esc($c['admission_no']) ?></td><td><?= esc($c['name']) ?></td><td><?= esc($c['class_level']) ?></td></tr>
<?php endforeach; ?>
<?php if (!$children): ?><tr><td colspan="3">No children registered yet — contact the school office.</td></tr><?php endif; ?>
</table></div>
<?php require __DIR__ . '/_layout_end.php'; ?>
