<?php
require_once __DIR__ . '/../includes/auth.php';
$apage = 'events'; $pageTitle = 'Events';
require_role('admin');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (($_POST['action'] ?? '') === 'delete') {
        $pdo->prepare("DELETE FROM events WHERE id=?")->execute([(int)$_POST['id']]);
        flash('Event deleted.');
    } else {
        $pdo->prepare("INSERT INTO events (title,event_date,location,details) VALUES (?,?,?,?)")
            ->execute([$_POST['title'], $_POST['event_date'], $_POST['location'], $_POST['details']]);
        flash('Event added.');
    }
    redirect('/admin/events.php');
}
$pg = paginate_count($pdo, "SELECT COUNT(*) FROM events");
$events = $pdo->prepare("SELECT * FROM events ORDER BY event_date DESC LIMIT {$pg['perPage']} OFFSET {$pg['offset']}");
$events->execute();
require __DIR__ . '/_layout.php';
?>
<h1 style="margin-bottom:1.5rem">Manage Events</h1>
<div class="panel">
  <h3>Add Event</h3>
  <form method="post" style="display:grid;gap:1rem;margin-top:1rem;grid-template-columns:1fr 1fr">
    <?= csrf_field() ?>
    <div><label>Title</label><input name="title" required></div>
    <div><label>Date</label><input type="date" name="event_date" required></div>
    <div><label>Location</label><input name="location"></div>
    <div><label>Details</label><input name="details"></div>
    <div><button class="btn btn-accent">Add Event</button></div>
  </form>
</div>
<div class="panel"><table class="table">
<tr><th>Title</th><th>Date</th><th>Location</th><th>Action</th></tr>
<?php foreach ($events as $e): ?>
<tr><td><?= esc($e['title']) ?></td><td><?= esc($e['event_date']) ?></td><td><?= esc($e['location']) ?></td>
<td><form method="post" onsubmit="return confirm('Delete event?')">
  <?= csrf_field() ?><input type="hidden" name="action" value="delete">
  <input type="hidden" name="id" value="<?= $e['id'] ?>">
  <button style="background:none;border:none;color:#c62828;cursor:pointer">Delete</button></form></td></tr>
<?php endforeach; ?></table>
<?= render_pagination($pg['page'], $pg['totalPages'], '/admin/events.php') ?>
</div>
<?php require __DIR__ . '/_layout_end.php'; ?>
