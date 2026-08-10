<?php
require_once __DIR__ . '/../includes/auth.php';
$apage = 'dash'; $pageTitle = 'Dashboard';
$counts = [];
foreach (['applications'=>"status='new'", 'enquiries'=>'1', 'students'=>'1',
          'invoices'=>"status='unpaid'"] as $t => $w) {
    $counts[$t] = $pdo->query("SELECT COUNT(*) c FROM $t WHERE $w")->fetch()['c'];
}
require __DIR__ . '/_layout.php';
?>
<h1 style="margin-bottom:1.5rem">Dashboard</h1>
<div class="dash-cards">
  <div class="dash-card"><div class="num"><?= $counts['applications'] ?></div>New Applications</div>
  <div class="dash-card"><div class="num"><?= $counts['enquiries'] ?></div>Total Enquiries</div>
  <div class="dash-card"><div class="num"><?= $counts['students'] ?></div>Students</div>
  <div class="dash-card"><div class="num"><?= $counts['invoices'] ?></div>Unpaid Invoices</div>
</div>
<div class="panel">
  <h3>Recent Applications</h3>
  <table class="table"><tr><th>Child</th><th>Programme</th><th>Parent</th><th>Status</th><th>Date</th></tr>
  <?php foreach ($pdo->query("SELECT * FROM applications ORDER BY created_at DESC LIMIT 8") as $a): ?>
    <tr><td><?= esc($a['child_name']) ?></td><td><?= esc($a['programme']) ?></td>
        <td><?= esc($a['parent_name']) ?></td>
        <td><span class="badge <?= esc($a['status']) ?>"><?= esc($a['status']) ?></span></td>
        <td><?= date('j M Y', strtotime($a['created_at'])) ?></td></tr>
  <?php endforeach; ?></table>
</div>
<?php require __DIR__ . '/_layout_end.php'; ?>
