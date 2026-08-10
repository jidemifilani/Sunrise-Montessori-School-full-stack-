<?php
require_once __DIR__ . '/../includes/auth.php';
$apage = 'enq'; $pageTitle = 'Enquiries';
require __DIR__ . '/_layout.php';
?>
<h1 style="margin-bottom:1.5rem">Website Enquiries</h1>
<div class="panel"><table class="table">
<tr><th>Name</th><th>Email</th><th>Phone</th><th>Message</th><th>Date</th></tr>
<?php foreach ($pdo->query("SELECT * FROM enquiries ORDER BY created_at DESC") as $e): ?>
<tr><td><?= esc($e['name']) ?></td><td><?= esc($e['email']) ?></td><td><?= esc($e['phone']) ?></td>
<td><?= esc($e['message']) ?></td><td><?= date('j M Y H:i', strtotime($e['created_at'])) ?></td></tr>
<?php endforeach; ?></table></div>
<?php require __DIR__ . '/_layout_end.php'; ?>
