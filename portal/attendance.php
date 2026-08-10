<?php
require_once __DIR__ . '/../includes/auth.php';
$ppage = 'attendance'; $pageTitle = 'Attendance';
require __DIR__ . '/_layout.php';

$children = $pdo->prepare("SELECT id, name, admission_no FROM students WHERE parent_user_id = ? ORDER BY name");
$children->execute([$u['id']]);
$children = $children->fetchAll();

$stats = [];
foreach ($children as $c) {
    $st = $pdo->prepare("SELECT status, COUNT(*) n FROM attendance WHERE student_id = ? GROUP BY status");
    $st->execute([$c['id']]);
    $counts = ['present' => 0, 'absent' => 0, 'late' => 0];
    foreach ($st->fetchAll() as $row) $counts[$row['status']] = (int)$row['n'];
    $stats[$c['id']] = $counts;
}

$pg = paginate_count($pdo,
    "SELECT COUNT(*) FROM attendance a JOIN students s ON s.id = a.student_id WHERE s.parent_user_id = ?",
    [$u['id']]);
$rows = $pdo->prepare("SELECT a.*, s.name sname FROM attendance a JOIN students s ON s.id = a.student_id
    WHERE s.parent_user_id = ? ORDER BY a.attendance_date DESC LIMIT {$pg['perPage']} OFFSET {$pg['offset']}");
$rows->execute([$u['id']]);
$rows = $rows->fetchAll();
?>
<h1 style="margin-bottom:1.5rem">Attendance</h1>

<?php if (!$children): ?>
<div class="panel"><p>No children registered yet — contact the school office.</p></div>
<?php else: ?>

<div class="dash-cards">
<?php foreach ($children as $c): $s = $stats[$c['id']]; ?>
  <div class="dash-card">
    <h3 style="margin-bottom:.6rem"><?= esc($c['name']) ?></h3>
    <p>Present: <strong><?= $s['present'] ?></strong> &middot; Late: <strong><?= $s['late'] ?></strong> &middot; Absent: <strong><?= $s['absent'] ?></strong></p>
  </div>
<?php endforeach; ?>
</div>

<div class="panel"><h3>Recent Records</h3><table class="table">
<tr><th>Child</th><th>Date</th><th>Status</th><th>Note</th></tr>
<?php foreach ($rows as $r): ?>
<tr><td><?= esc($r['sname']) ?></td><td><?= date('j M Y', strtotime($r['attendance_date'])) ?></td>
<td><span class="badge <?= $r['status'] === 'present' ? 'paid' : ($r['status'] === 'late' ? 'reviewed' : 'unpaid') ?>"><?= esc(ucfirst($r['status'])) ?></span></td>
<td><?= esc($r['note'] ?? '') ?></td></tr>
<?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="4">No attendance records yet.</td></tr><?php endif; ?>
</table>
<?= render_pagination($pg['page'], $pg['totalPages'], '/portal/attendance.php') ?>
</div>
<?php endif; ?>
<?php require __DIR__ . '/_layout_end.php'; ?>
