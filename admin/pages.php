<?php
require_once __DIR__ . '/../includes/auth.php';
$apage = 'pages'; $pageTitle = 'Site Content';
require_role('admin');

$schema = page_content_schema();
$pageLabels = ['home' => 'Home', 'about' => 'About', 'programmes' => 'Programmes',
    'leadership' => 'Leadership', 'contact' => 'Contact', 'policies' => 'Policies'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $target = $_POST['target_page'] ?? '';
    if (!isset($schema[$target])) { flash('Unknown page.'); redirect('/admin/pages.php'); }

    $u = current_user();
    $stmt = $pdo->prepare("INSERT INTO page_content (page, field_key, content, updated_by) VALUES (?,?,?,?)
        ON DUPLICATE KEY UPDATE content = VALUES(content), updated_by = VALUES(updated_by)");
    foreach (array_keys($schema[$target]) as $key) {
        $stmt->execute([$target, $key, trim($_POST['field'][$key] ?? ''), $u['id']]);
    }
    flash(($pageLabels[$target] ?? $target) . ' page content updated.');
    redirect('/admin/pages.php?page=' . urlencode($target));
}

$selected = $_GET['page'] ?? 'home';
if (!isset($schema[$selected])) $selected = 'home';

$st = $pdo->prepare("SELECT pc.field_key, pc.updated_at, u.name uname FROM page_content pc
    LEFT JOIN users u ON u.id = pc.updated_by WHERE pc.page = ?");
$st->execute([$selected]);
$editInfo = [];
foreach ($st->fetchAll() as $row) $editInfo[$row['field_key']] = $row;

require __DIR__ . '/_layout.php';
?>
<h1 style="margin-bottom:1.5rem">Site Content</h1>
<div class="panel">
  <form method="get" style="margin-bottom:0">
    <label>Page</label>
    <select name="page" onchange="this.form.submit()">
      <?php foreach ($pageLabels as $key => $label): ?>
        <option value="<?= esc($key) ?>" <?= $key === $selected ? 'selected' : '' ?>><?= esc($label) ?></option>
      <?php endforeach; ?>
    </select>
  </form>
</div>

<div class="panel">
  <h3><?= esc($pageLabels[$selected]) ?> Content</h3>
  <p style="color:#888;font-size:.9rem;margin:.5rem 0 1.4rem">
    Leave a field blank to fall back to its default text. Changes go live immediately.</p>
  <form method="post" style="display:grid;gap:1.2rem">
    <?= csrf_field() ?>
    <input type="hidden" name="target_page" value="<?= esc($selected) ?>">
    <?php foreach ($schema[$selected] as $key => $def): $val = pc($pdo, $selected, $key); ?>
      <div>
        <label><?= esc($def['label']) ?></label>
        <?php if ($def['type'] === 'textarea'): ?>
          <textarea name="field[<?= esc($key) ?>]" rows="4"><?= esc($val) ?></textarea>
        <?php else: ?>
          <input name="field[<?= esc($key) ?>]" value="<?= esc($val) ?>">
        <?php endif; ?>
        <?php if ($info = $editInfo[$key] ?? null): ?>
          <small style="color:#999">Last edited by <?= esc($info['uname'] ?? 'a deleted user') ?>
            on <?= date('j M Y, g:i A', strtotime($info['updated_at'])) ?></small>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
    <div><button class="btn btn-accent">Save <?= esc($pageLabels[$selected]) ?> Content</button></div>
  </form>
</div>
<?php require __DIR__ . '/_layout_end.php'; ?>
