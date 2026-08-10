<?php
require_once __DIR__ . '/../includes/auth.php';
$apage = 'clubteachers'; $pageTitle = 'Club Teachers';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'assign') {
        $userId = (int)($_POST['user_id'] ?? 0);
        $clubId = (int)($_POST['club_id'] ?? 0);
        if ($userId && $clubId) {
            try {
                $pdo->prepare("INSERT INTO club_teachers (user_id, club_id) VALUES (?, ?)")
                    ->execute([$userId, $clubId]);
                flash('Club assigned.');
            } catch (PDOException $e) { flash('That teacher is already assigned to that club.'); }
        }
    } elseif ($action === 'unassign') {
        $pdo->prepare("DELETE FROM club_teachers WHERE id = ?")->execute([(int)($_POST['id'] ?? 0)]);
        flash('Assignment removed.');
    }
    redirect('/admin/club-teachers.php');
}

$staff = $pdo->query("SELECT * FROM users WHERE role IN ('staff','admin') ORDER BY role, name")->fetchAll();
$clubs = $pdo->query("SELECT * FROM clubs ORDER BY name")->fetchAll();
$assignments = $pdo->query("SELECT ct.*, u.name uname, u.email, u.role, c.name cname FROM club_teachers ct
    JOIN users u ON u.id = ct.user_id JOIN clubs c ON c.id = ct.club_id ORDER BY c.name, u.name")->fetchAll();
require __DIR__ . '/_layout.php';
?>
<h1 style="margin-bottom:1.5rem">Club Teachers</h1>

<?php if (!$clubs): ?>
<div class="panel"><p>No clubs yet — create one first in <a href="/admin/clubs.php">Clubs</a>.</p></div>
<?php else: ?>
<div class="panel">
  <h3>Assign Teacher to a Club</h3>
  <form method="post" style="display:grid;gap:.9rem;margin-top:1rem;max-width:480px">
    <?= csrf_field() ?><input type="hidden" name="action" value="assign">
    <div><label>Staff Member</label><select name="user_id" required>
      <option value="">— Select —</option>
      <?php foreach ($staff as $s): ?>
        <option value="<?= $s['id'] ?>"><?= esc($s['name']) ?> (<?= esc($s['role']) ?>)</option>
      <?php endforeach; ?></select></div>
    <div><label>Club</label><select name="club_id" required>
      <?php foreach ($clubs as $c): ?><option value="<?= $c['id'] ?>"><?= esc($c['name']) ?></option><?php endforeach; ?>
    </select></div>
    <div><button class="btn btn-accent">Assign</button></div>
  </form>
</div>

<div class="panel"><h3>Current Assignments</h3><table class="table">
<tr><th>Club</th><th>Teacher</th><th>Role</th><th>Action</th></tr>
<?php foreach ($assignments as $a): ?>
<tr><td><?= esc($a['cname']) ?></td><td><?= esc($a['uname']) ?> (<?= esc($a['email']) ?>)</td>
<td><?= esc($a['role']) ?></td>
<td><form method="post" onsubmit="return confirm('Remove this assignment?')">
  <?= csrf_field() ?><input type="hidden" name="action" value="unassign">
  <input type="hidden" name="id" value="<?= $a['id'] ?>">
  <button style="background:none;border:none;color:#c62828;cursor:pointer">Remove</button></form></td></tr>
<?php endforeach; ?>
<?php if (!$assignments): ?><tr><td colspan="4">No teachers assigned to a club yet. Admins can manage every club regardless.</td></tr><?php endif; ?>
</table></div>
<?php endif; ?>
<?php require __DIR__ . '/_layout_end.php'; ?>
