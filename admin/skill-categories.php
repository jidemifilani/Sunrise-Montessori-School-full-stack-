<?php
require_once __DIR__ . '/../includes/auth.php';
$apage = 'skillcats'; $pageTitle = 'Skill Categories';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $name = trim($_POST['name'] ?? '');
        $domain = ($_POST['domain'] ?? '') === 'affective' ? 'affective' : 'psychomotor';
        if ($name !== '') {
            $pdo->prepare("INSERT INTO skill_categories (name, domain, sort_order) VALUES (?,?,?)")
                ->execute([$name, $domain, (int)($_POST['sort_order'] ?? 0)]);
            flash('Skill category added.');
        }
    } elseif ($action === 'delete') {
        $pdo->prepare("DELETE FROM skill_categories WHERE id = ?")->execute([(int)($_POST['id'] ?? 0)]);
        flash('Skill category removed. Past ratings for it are kept as-is.');
    }
    redirect('/admin/skill-categories.php');
}

$categories = $pdo->query("SELECT * FROM skill_categories ORDER BY domain, sort_order, name")->fetchAll();
require __DIR__ . '/_layout.php';
?>
<h1 style="margin-bottom:1.5rem">Skill Categories</h1>
<p style="color:#888;margin-bottom:1.5rem">Psychomotor (physical/practical) and affective (behavioural) skills rated
  per student each term in <a href="/admin/skills-entry.php">Skills &amp; Remarks Entry</a>, printed on report cards
  alongside academic subjects — the standard "third section" of a Nigerian report card.</p>

<div class="panel">
  <h3>Add a Skill Category</h3>
  <form method="post" style="display:grid;gap:1rem;grid-template-columns:2fr 1fr 1fr auto;margin-top:1rem;align-items:end">
    <?= csrf_field() ?><input type="hidden" name="action" value="add">
    <div><label>Name</label><input name="name" placeholder="e.g. Handwriting" required></div>
    <div><label>Domain</label><select name="domain">
      <option value="psychomotor">Psychomotor</option>
      <option value="affective">Affective</option>
    </select></div>
    <div><label>Sort Order</label><input type="number" name="sort_order" value="0"></div>
    <div><button class="btn btn-accent">Add</button></div>
  </form>
</div>

<div class="panel"><h3>Current Categories</h3><table class="table">
<tr><th>Name</th><th>Domain</th><th>Action</th></tr>
<?php foreach ($categories as $c): ?>
<tr><td><?= esc($c['name']) ?></td><td><?= esc(ucfirst($c['domain'])) ?></td>
<td><form method="post" onsubmit="return confirm('Remove this skill category?')">
  <?= csrf_field() ?><input type="hidden" name="action" value="delete">
  <input type="hidden" name="id" value="<?= $c['id'] ?>">
  <button style="background:none;border:none;color:#c62828;cursor:pointer">Remove</button></form></td></tr>
<?php endforeach; ?>
<?php if (!$categories): ?><tr><td colspan="3">No skill categories yet.</td></tr><?php endif; ?>
</table></div>
<?php require __DIR__ . '/_layout_end.php'; ?>
