<?php
require_once __DIR__ . '/../includes/auth.php';
$apage = 'admfields'; $pageTitle = 'Admission Form Fields';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $label = trim($_POST['label'] ?? '');
        $type = in_array($_POST['field_type'] ?? '', ['text', 'textarea', 'select', 'checkbox', 'date'], true)
            ? $_POST['field_type'] : 'text';
        if ($label !== '') {
            $base = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '_', $label), '_')) ?: 'field';
            $key = $base;
            $st = $pdo->prepare("SELECT COUNT(*) FROM admission_form_fields WHERE field_key = ?");
            $n = 2;
            while (true) {
                $st->execute([$key]);
                if (!$st->fetchColumn()) break;
                $key = $base . '_' . $n++;
            }
            $options = $type === 'select' ? trim($_POST['options'] ?? '') : null;
            $pdo->prepare("INSERT INTO admission_form_fields (field_key, label, field_type, options, required, sort_order)
                VALUES (?,?,?,?,?,?)")
                ->execute([$key, $label, $type, $options, !empty($_POST['required']) ? 1 : 0, (int)($_POST['sort_order'] ?? 0)]);
            flash('Field added to the admissions form.');
        }
    } elseif ($action === 'update') {
        $id = (int)($_POST['id'] ?? 0);
        $label = trim($_POST['label'] ?? '');
        $type = in_array($_POST['field_type'] ?? '', ['text', 'textarea', 'select', 'checkbox', 'date'], true)
            ? $_POST['field_type'] : 'text';
        $options = $type === 'select' ? trim($_POST['options'] ?? '') : null;
        $pdo->prepare("UPDATE admission_form_fields SET label=?, field_type=?, options=?, required=?, sort_order=? WHERE id=?")
            ->execute([$label, $type, $options, !empty($_POST['required']) ? 1 : 0, (int)($_POST['sort_order'] ?? 0), $id]);
        flash('Field updated.');
    } elseif ($action === 'delete') {
        $pdo->prepare("DELETE FROM admission_form_fields WHERE id = ?")->execute([(int)($_POST['id'] ?? 0)]);
        flash('Field removed from the admissions form. Previously submitted answers for it are kept on those applications.');
    }
    redirect('/admin/admission-fields.php');
}

$fields = $pdo->query("SELECT * FROM admission_form_fields ORDER BY sort_order, id")->fetchAll();
require __DIR__ . '/_layout.php';
?>
<h1 style="margin-bottom:1.5rem">Admission Form Fields</h1>
<p style="color:#888;margin-bottom:1.5rem">
  These extra questions appear on the public admissions form below the fixed fields
  (child's name, date of birth, programme, and parent contact details).</p>

<div class="panel">
  <h3>Add a Question</h3>
  <form method="post" style="display:grid;gap:1rem;grid-template-columns:repeat(2,1fr);margin-top:1rem">
    <?= csrf_field() ?><input type="hidden" name="action" value="add">
    <div style="grid-column:1/-1"><label>Question / Label</label>
      <input name="label" placeholder="e.g. How did you hear about us?" required></div>
    <div><label>Field Type</label>
      <select name="field_type">
        <option value="text">Short text</option>
        <option value="textarea">Long text</option>
        <option value="select">Dropdown</option>
        <option value="checkbox">Checkbox (yes/no)</option>
        <option value="date">Date</option>
      </select></div>
    <div><label>Sort Order</label><input type="number" name="sort_order" value="0"></div>
    <div style="grid-column:1/-1"><label>Dropdown Options (one per line — only used for Dropdown type)</label>
      <textarea name="options" rows="3" placeholder="Website&#10;Friend or family&#10;Social media"></textarea></div>
    <div><label style="font-weight:400;display:flex;gap:.5rem;align-items:center">
      <input type="checkbox" name="required" value="1" style="width:auto"> Required</label></div>
    <div><button class="btn btn-accent">Add Field</button></div>
  </form>
</div>

<div class="panel"><h3>Current Fields</h3><table class="table">
<tr><th>Order</th><th>Label</th><th>Type</th><th>Required</th><th>Action</th></tr>
<?php foreach ($fields as $f): ?>
<tr>
  <td><form method="post" style="display:flex;gap:.4rem;align-items:center">
    <?= csrf_field() ?><input type="hidden" name="action" value="update">
    <input type="hidden" name="id" value="<?= $f['id'] ?>">
    <input type="hidden" name="label" value="<?= esc($f['label']) ?>">
    <input type="hidden" name="field_type" value="<?= esc($f['field_type']) ?>">
    <input type="hidden" name="options" value="<?= esc($f['options'] ?? '') ?>">
    <input type="hidden" name="required" value="<?= $f['required'] ?>">
    <input type="number" name="sort_order" value="<?= $f['sort_order'] ?>" style="width:70px" onchange="this.form.submit()">
  </form></td>
  <td><?= esc($f['label']) ?></td>
  <td><?= esc($f['field_type']) ?></td>
  <td><?= $f['required'] ? 'Yes' : 'No' ?></td>
  <td><form method="post" onsubmit="return confirm('Remove this question from the admissions form?')">
    <?= csrf_field() ?><input type="hidden" name="action" value="delete">
    <input type="hidden" name="id" value="<?= $f['id'] ?>">
    <button style="background:none;border:none;color:#c62828;cursor:pointer">Remove</button></form></td>
</tr>
<?php endforeach; ?>
<?php if (!$fields): ?><tr><td colspan="5">No custom fields yet — the admissions form only shows the fixed fields.</td></tr><?php endif; ?>
</table></div>
<?php require __DIR__ . '/_layout_end.php'; ?>
