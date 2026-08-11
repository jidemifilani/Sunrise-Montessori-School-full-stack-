<?php
require_once __DIR__ . '/../includes/auth.php';
$ppage = 'results'; $pageTitle = 'Results';
require __DIR__ . '/_layout.php';
$st = $pdo->prepare("SELECT r.*, s.id sid, s.name FROM results r JOIN students s ON s.id=r.student_id
  WHERE s.parent_user_id=? ORDER BY r.session DESC, r.term, s.name, r.subject");
$st->execute([$u['id']]);
$rows = $st->fetchAll();
?>
<h1 style="margin-bottom:1.5rem">Academic Results</h1>
<div class="panel"><table class="table">
<tr><th>Child</th><th>Session</th><th>Term</th><th>Subject</th><th>Score</th><th>Grade</th><th>Remark</th><th>Report Card</th></tr>
<?php foreach ($rows as $r): ?>
<tr><td><?= esc($r['name']) ?></td><td><?= esc($r['session']) ?></td><td><?= esc($r['term']) ?></td>
<td><?= esc($r['subject']) ?></td><td><?= esc($r['score']) ?></td><td><?= esc($r['grade']) ?></td>
<td><?= esc($r['remark']) ?></td>
<td><a href="/report-card.php?student_id=<?= $r['sid'] ?>&term=<?= esc(urlencode($r['term'])) ?>&session=<?= esc(urlencode($r['session'])) ?>" target="_blank">View / Print</a></td></tr>
<?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="8">No results published yet.</td></tr><?php endif; ?>
</table></div>
<?php require __DIR__ . '/_layout_end.php'; ?>
