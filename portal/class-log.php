<?php
require_once __DIR__ . '/../includes/auth.php';
$ppage = 'classlog'; $pageTitle = 'Class Updates';
require __DIR__ . '/_layout.php';

$classLevels = $pdo->prepare("SELECT DISTINCT class_level FROM students WHERE parent_user_id = ?");
$classLevels->execute([$u['id']]);
$classLevels = $classLevels->fetchAll(PDO::FETCH_COLUMN);

$entries = [];
if ($classLevels) {
    $placeholders = implode(',', array_fill(0, count($classLevels), '?'));
    $st = $pdo->prepare("SELECT l.*, u.name uname FROM class_activity_log l JOIN users u ON u.id = l.created_by
        WHERE l.class_level IN ($placeholders) ORDER BY l.week_start DESC, l.id DESC LIMIT 30");
    $st->execute($classLevels);
    $entries = $st->fetchAll();
}
?>
<h1 style="margin-bottom:1.5rem">Class Updates</h1>

<?php if (!$classLevels): ?>
<div class="panel"><p>No children registered yet — contact the school office.</p></div>
<?php else: ?>
<div class="panel">
<?php foreach ($entries as $e): ?>
  <div class="news-item" style="margin-bottom:1rem">
    <h4><?= esc($e['title']) ?></h4>
    <small style="color:#999"><?= esc($e['class_level']) ?> &middot; Week of <?= date('j M Y', strtotime($e['week_start'])) ?> &middot; posted by <?= esc($e['uname']) ?></small>
    <?php if ($e['details']): ?><p style="margin-top:.5rem"><?= nl2br(esc($e['details'])) ?></p><?php endif; ?>
  </div>
<?php endforeach; ?>
<?php if (!$entries): ?><p>No class updates posted yet.</p><?php endif; ?>
</div>
<?php endif; ?>
<?php require __DIR__ . '/_layout_end.php'; ?>
