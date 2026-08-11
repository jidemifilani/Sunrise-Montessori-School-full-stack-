<?php
require_once __DIR__ . '/../includes/auth.php';
$apage = 'apps'; $pageTitle = 'Applications';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_role('admin'); csrf_check();
    $st = $pdo->prepare("UPDATE applications SET status=? WHERE id=?");
    $st->execute([$_POST['status'], (int)$_POST['id']]);
    flash('Application updated.'); redirect('/admin/applications.php');
}
require_role('admin');
if (($_GET['export'] ?? '') === 'csv') {
    $rows = $pdo->query("SELECT child_name,dob,programme,parent_name,parent_email,parent_phone,status,created_at FROM applications ORDER BY created_at DESC")->fetchAll();
    csv_export('applications.csv',
        ['Child Name','DOB','Programme','Parent Name','Parent Email','Parent Phone','Status','Submitted'],
        $rows);
}
$q = trim($_GET['q'] ?? '');
$where = '';
$params = [];
if ($q !== '') {
    $where = " WHERE child_name LIKE ? OR parent_name LIKE ? OR parent_email LIKE ?";
    $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $q) . '%';
    $params = [$like, $like, $like];
}
$pg = paginate_count($pdo, "SELECT COUNT(*) FROM applications$where", $params);
$list = $pdo->prepare("SELECT * FROM applications$where ORDER BY created_at DESC LIMIT {$pg['perPage']} OFFSET {$pg['offset']}");
$list->execute($params);
$list = $list->fetchAll();

$fieldLabels = $pdo->query("SELECT field_key, label FROM admission_form_fields")->fetchAll(PDO::FETCH_KEY_PAIR);
$customValues = [];
if ($list && $fieldLabels) {
    $ids = array_column($list, 'id');
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $st = $pdo->prepare("SELECT * FROM application_field_values WHERE application_id IN ($placeholders)");
    $st->execute($ids);
    foreach ($st->fetchAll() as $v) $customValues[$v['application_id']][$v['field_key']] = $v['value'];
}
require __DIR__ . '/_layout.php';
?>
<h1 style="margin-bottom:1.5rem">Admission Applications</h1>
<p><a href="?export=csv" class="btn btn-accent" style="padding:.4rem .9rem">Export CSV</a>
   <a href="/admin/admission-fields.php" class="btn btn-outline" style="padding:.4rem .9rem;border-color:var(--primary);color:var(--primary)">Manage Form Fields</a></p>
<form method="get" style="margin-bottom:1rem;display:flex;gap:.6rem;max-width:400px">
  <input name="q" value="<?= esc($q) ?>" placeholder="Search child, parent, or email">
  <button class="btn btn-accent" style="padding:.5rem 1rem">Search</button>
</form>
<div class="panel"><table class="table">
<tr><th>Child</th><th>DOB</th><th>Programme</th><th>Parent</th><th>Contact</th><th>Message</th><?php if ($fieldLabels): ?><th>Additional Answers</th><?php endif; ?><th>Status</th><th>Action</th></tr>
<?php foreach ($list as $a): ?>
<tr>
  <td><?= esc($a['child_name']) ?></td><td><?= esc($a['dob']) ?></td>
  <td><?= esc($a['programme']) ?></td><td><?= esc($a['parent_name']) ?></td>
  <td><?= esc($a['parent_email']) ?><br><?= esc($a['parent_phone']) ?></td>
  <td style="max-width:200px"><?= esc($a['message']) ?></td>
  <?php if ($fieldLabels): ?>
  <td style="max-width:220px">
    <?php foreach ($customValues[$a['id']] ?? [] as $key => $val): if ($val === '') continue; ?>
      <div><strong><?= esc($fieldLabels[$key] ?? $key) ?>:</strong> <?= esc($val) ?></div>
    <?php endforeach; ?>
  </td>
  <?php endif; ?>
  <td><span class="badge <?= esc($a['status']) ?>"><?= esc($a['status']) ?></span></td>
  <td><form method="post" style="display:flex;gap:.3rem">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= $a['id'] ?>">
    <select name="status">
      <?php foreach (['new','reviewed','admitted','declined'] as $s): ?>
      <option <?= $a['status']===$s?'selected':'' ?>><?= $s ?></option>
      <?php endforeach; ?>
    </select><button class="btn btn-accent" style="padding:.4rem .8rem">Save</button>
  </form></td>
</tr>
<?php endforeach; ?></table>
<?= render_pagination($pg['page'], $pg['totalPages'], '/admin/applications.php' . ($q !== '' ? '?q=' . urlencode($q) : '')) ?>
</div>
<?php require __DIR__ . '/_layout_end.php'; ?>
