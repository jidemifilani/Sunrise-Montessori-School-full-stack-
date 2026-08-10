<?php
require_once __DIR__ . '/../includes/auth.php';
$ppage = 'ann'; $pageTitle = 'Announcements';
require __DIR__ . '/_layout.php';
$rows = $pdo->query("SELECT * FROM announcements ORDER BY created_at DESC")->fetchAll();
?>
<h1 style="margin-bottom:1.5rem">School Announcements</h1>
<?php foreach ($rows as $a): ?>
<div class="panel">
  <h3><?= esc($a['title']) ?></h3>
  <small style="color:#999"><?= date('j F Y', strtotime($a['created_at'])) ?></small>
  <p style="margin-top:.6rem"><?= nl2br(esc($a['body'])) ?></p>
</div>
<?php endforeach; ?>
<?php if (!$rows): ?><div class="panel">No announcements yet.</div><?php endif; ?>
<?php require __DIR__ . '/_layout_end.php'; ?>
