<?php
require_once __DIR__ . '/../includes/auth.php';
$apage = 'termdates'; $pageTitle = 'Term Dates';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    if ($action === 'save') {
        $session = trim($_POST['session'] ?? '');
        $term = $_POST['term'] ?? '';
        $start = $_POST['start_date'] ?? '';
        $end = $_POST['end_date'] ?? '';
        $half = $_POST['half_term_date'] ?? '';
        if ($session === '' || !in_array($term, ['First','Second','Third'], true) || !$start || !$end) {
            flash('Please fill in session, term, start and end dates.');
        } else {
            $pdo->prepare("INSERT INTO term_dates (session, term, start_date, end_date, half_term_date) VALUES (?,?,?,?,?)
                ON DUPLICATE KEY UPDATE start_date = VALUES(start_date), end_date = VALUES(end_date), half_term_date = VALUES(half_term_date)")
                ->execute([$session, $term, $start, $end, $half ?: null]);
            flash('Term dates saved.');
        }
    } elseif ($action === 'delete') {
        $pdo->prepare("DELETE FROM term_dates WHERE id = ?")->execute([(int)($_POST['id'] ?? 0)]);
        flash('Term dates removed.');
    }
    redirect('/admin/term-dates.php');
}

$sessions = $pdo->query("SELECT name FROM academic_sessions ORDER BY sort_order")->fetchAll(PDO::FETCH_COLUMN);
$rows = $pdo->query("SELECT * FROM term_dates ORDER BY session DESC, FIELD(term,'First','Second','Third')")->fetchAll();
require __DIR__ . '/_layout.php';
?>
<h1 style="margin-bottom:1.5rem">Term Dates</h1>
<p style="color:#888;margin-bottom:1.5rem">Published on the public <a href="/term-dates.php" target="_blank">Term Dates page</a>.</p>

<div class="panel">
  <h3>Set Term Dates</h3>
  <form method="post" style="display:grid;gap:1rem;grid-template-columns:1fr 1fr;margin-top:1rem;max-width:640px">
    <?= csrf_field() ?><input type="hidden" name="action" value="save">
    <div><label>Session</label><select name="session" required>
      <?php foreach ($sessions as $s): ?><option><?= esc($s) ?></option><?php endforeach; ?>
    </select></div>
    <div><label>Term</label><select name="term" required>
      <option>First</option><option>Second</option><option>Third</option>
    </select></div>
    <div><label>Start Date</label><input type="date" name="start_date" required></div>
    <div><label>End Date</label><input type="date" name="end_date" required></div>
    <div class="full" style="grid-column:1/-1"><label>Half-Term Date (optional)</label><input type="date" name="half_term_date"></div>
    <div style="grid-column:1/-1"><button class="btn btn-accent">Save</button></div>
  </form>
</div>

<div class="panel"><h3>All Term Dates</h3><table class="table">
<tr><th>Session</th><th>Term</th><th>Start</th><th>End</th><th>Half-Term</th><th>Action</th></tr>
<?php foreach ($rows as $r): ?>
<tr>
  <td><?= esc($r['session']) ?></td><td><?= esc($r['term']) ?></td>
  <td><?= date('j M Y', strtotime($r['start_date'])) ?></td>
  <td><?= date('j M Y', strtotime($r['end_date'])) ?></td>
  <td><?= $r['half_term_date'] ? date('j M Y', strtotime($r['half_term_date'])) : '—' ?></td>
  <td><form method="post" onsubmit="return confirm('Remove these term dates?')">
    <?= csrf_field() ?><input type="hidden" name="action" value="delete">
    <input type="hidden" name="id" value="<?= $r['id'] ?>">
    <button style="background:none;border:none;color:#c62828;cursor:pointer">Remove</button></form></td>
</tr>
<?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="6">No term dates yet — add one above.</td></tr><?php endif; ?>
</table></div>
<?php require __DIR__ . '/_layout_end.php'; ?>
