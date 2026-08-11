<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/classes.php';
$apage = 'uniformitems'; $pageTitle = 'Uniform & Supplies';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        $classLevel = $_POST['class_level'] ?? '';
        $category = $_POST['category'] ?? 'uniform';
        $item = trim($_POST['item'] ?? '');
        if (in_array($classLevel, all_class_levels($pdo), true) && $item !== '' && in_array($category, ['uniform','supplies'], true)) {
            $pdo->prepare("INSERT INTO uniform_items (class_level, category, item, notes, sort_order) VALUES (?,?,?,?,?)")
                ->execute([$classLevel, $category, $item, trim($_POST['notes'] ?? ''), (int)($_POST['sort_order'] ?? 0)]);
            flash('Item added.');
        } else {
            flash('Please choose a class and enter an item name.');
        }
    } elseif ($action === 'delete') {
        $pdo->prepare("DELETE FROM uniform_items WHERE id = ?")->execute([(int)($_POST['id'] ?? 0)]);
        flash('Item removed.');
    }
    redirect('/admin/uniform-items.php');
}

$items = $pdo->query("SELECT * FROM uniform_items ORDER BY class_level, category, sort_order, item")->fetchAll();
require __DIR__ . '/_layout.php';
?>
<h1 style="margin-bottom:1.5rem">Uniform &amp; Supplies</h1>
<p style="color:#888;margin-bottom:1.5rem">Published on the public <a href="/uniform.php" target="_blank">Uniform &amp; Supplies page</a>.</p>

<div class="panel">
  <h3>Add an Item</h3>
  <form method="post" style="display:grid;gap:1rem;grid-template-columns:1fr 1fr 1fr;margin-top:1rem;max-width:800px">
    <?= csrf_field() ?><input type="hidden" name="action" value="add">
    <div><label>Class</label><select name="class_level" required>
      <?php foreach (all_class_levels($pdo) as $c): ?><option><?= esc($c) ?></option><?php endforeach; ?>
    </select></div>
    <div><label>Category</label><select name="category">
      <option value="uniform">Uniform</option><option value="supplies">Supplies</option>
    </select></div>
    <div><label>Sort Order</label><input type="number" name="sort_order" value="0"></div>
    <div class="full" style="grid-column:1/-1"><label>Item</label><input name="item" placeholder="e.g. Navy polo shirt" required></div>
    <div class="full" style="grid-column:1/-1"><label>Notes (optional)</label><input name="notes" placeholder="e.g. Available from the school office"></div>
    <div style="grid-column:1/-1"><button class="btn btn-accent">Add Item</button></div>
  </form>
</div>

<div class="panel"><h3>All Items</h3><table class="table">
<tr><th>Class</th><th>Category</th><th>Item</th><th>Notes</th><th>Action</th></tr>
<?php foreach ($items as $i): ?>
<tr>
  <td><?= esc($i['class_level']) ?></td><td><?= esc(ucfirst($i['category'])) ?></td>
  <td><?= esc($i['item']) ?></td><td><?= esc($i['notes']) ?></td>
  <td><form method="post" onsubmit="return confirm('Remove this item?')">
    <?= csrf_field() ?><input type="hidden" name="action" value="delete">
    <input type="hidden" name="id" value="<?= $i['id'] ?>">
    <button style="background:none;border:none;color:#c62828;cursor:pointer">Remove</button></form></td>
</tr>
<?php endforeach; ?>
<?php if (!$items): ?><tr><td colspan="5">No items yet — add one above.</td></tr><?php endif; ?>
</table></div>
<?php require __DIR__ . '/_layout_end.php'; ?>
