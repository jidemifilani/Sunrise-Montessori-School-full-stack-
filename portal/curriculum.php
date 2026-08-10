<?php
require_once __DIR__ . '/../includes/auth.php';
$ppage = 'curriculum'; $pageTitle = 'Curriculum Progress';
require __DIR__ . '/_layout.php';

$children = $pdo->prepare("SELECT id, name, admission_no, class_level FROM students WHERE parent_user_id = ? ORDER BY name");
$children->execute([$u['id']]);
$children = $children->fetchAll();

$selectedId = (int)($_GET['child'] ?? ($children[0]['id'] ?? 0));
$selected = null;
foreach ($children as $c) if ($c['id'] === $selectedId) $selected = $c;
if (!$selected && $children) $selected = $children[0];

$activities = [];
$progress = [];
if ($selected) {
    $st = $pdo->prepare("SELECT * FROM curriculum_activities WHERE class_level = ? ORDER BY area, sort_order, name");
    $st->execute([$selected['class_level']]);
    $activities = $st->fetchAll();

    $st2 = $pdo->prepare("SELECT activity_id, status, updated_at FROM student_activity_progress WHERE student_id = ?");
    $st2->execute([$selected['id']]);
    foreach ($st2->fetchAll() as $row) $progress[$row['activity_id']] = $row;
}

$statusLabel = ['introduced' => 'Introduced', 'practicing' => 'Practicing', 'mastered' => 'Mastered'];
$statusBadge = ['introduced' => 'reviewed', 'practicing' => 'reviewed', 'mastered' => 'paid'];
?>
<h1 style="margin-bottom:1.5rem">Curriculum Progress</h1>

<?php if (!$children): ?>
<div class="panel"><p>No children registered yet — contact the school office.</p></div>
<?php else: ?>

<?php if (count($children) > 1): ?>
<div class="panel">
  <form method="get">
    <label>Child</label><select name="child" onchange="this.form.submit()">
      <?php foreach ($children as $c): ?>
        <option value="<?= $c['id'] ?>" <?= $c['id'] === $selected['id'] ? 'selected' : '' ?>><?= esc($c['name']) ?></option>
      <?php endforeach; ?></select>
  </form>
</div>
<?php endif; ?>

<div class="panel">
  <h3><?= esc($selected['name']) ?> — <?= esc($selected['class_level']) ?></h3>
  <?php if (!$activities): ?>
    <p style="margin-top:1rem">No curriculum activities have been set up for this class yet.</p>
  <?php else: ?>
    <table class="table" style="margin-top:1rem">
    <tr><th>Area</th><th>Activity</th><th>Status</th><th>Last Updated</th></tr>
    <?php foreach ($activities as $a): $p = $progress[$a['id']] ?? null; ?>
    <tr>
      <td><?= esc($a['area']) ?></td>
      <td><?= esc($a['name']) ?><?php if ($a['description']): ?><br><small style="color:#888"><?= esc($a['description']) ?></small><?php endif; ?></td>
      <td><?php if ($p): ?><span class="badge <?= $statusBadge[$p['status']] ?>"><?= $statusLabel[$p['status']] ?></span>
          <?php else: ?><span style="color:#aaa">Not started</span><?php endif; ?></td>
      <td><?= $p ? date('j M Y', strtotime($p['updated_at'])) : '—' ?></td>
    </tr>
    <?php endforeach; ?>
    </table>
  <?php endif; ?>
</div>
<?php endif; ?>
<?php require __DIR__ . '/_layout_end.php'; ?>
