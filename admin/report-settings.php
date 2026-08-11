<?php
require_once __DIR__ . '/../includes/auth.php';
$apage = 'reportsettings'; $pageTitle = 'Report Card Settings';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $caMax = (float)($_POST['ca_max'] ?? 40);
    $examMax = (float)($_POST['exam_max'] ?? 60);
    $pdo->prepare("UPDATE report_card_settings SET ca_max=?, exam_max=?, show_position=?, show_class_average=?,
        show_skills=?, next_term_begins=?, grading_note=? WHERE id=1")
        ->execute([
            $caMax, $examMax,
            !empty($_POST['show_position']) ? 1 : 0,
            !empty($_POST['show_class_average']) ? 1 : 0,
            !empty($_POST['show_skills']) ? 1 : 0,
            $_POST['next_term_begins'] ?: null,
            trim($_POST['grading_note'] ?? ''),
        ]);
    flash('Report card settings saved.');
    redirect('/admin/report-settings.php');
}

$s = $pdo->query("SELECT * FROM report_card_settings WHERE id = 1")->fetch();
if (!$s) {
    $pdo->exec("INSERT INTO report_card_settings (id) VALUES (1)");
    $s = $pdo->query("SELECT * FROM report_card_settings WHERE id = 1")->fetch();
}
require __DIR__ . '/_layout.php';
?>
<h1 style="margin-bottom:1.5rem">Report Card Settings</h1>
<p style="color:#888;margin-bottom:1.5rem">Controls how every printed report card is put together — this is the
  school-wide "format" for results, alongside the <a href="/admin/grade-scale.php">Grading Scale</a> and
  <a href="/admin/skill-categories.php">Skill Categories</a>.</p>

<div class="panel">
  <form method="post" style="display:grid;gap:1.2rem;max-width:560px">
    <?= csrf_field() ?>
    <div style="display:grid;gap:1rem;grid-template-columns:1fr 1fr">
      <div><label>CA (Test) Max Score</label><input type="number" name="ca_max" min="1" max="100" step="0.01" value="<?= esc($s['ca_max']) ?>" required></div>
      <div><label>Exam Max Score</label><input type="number" name="exam_max" min="1" max="100" step="0.01" value="<?= esc($s['exam_max']) ?>" required></div>
    </div>
    <p style="color:#888;font-size:.85rem;margin-top:-.6rem">These should add up to 100 for a standard percentage
      total (e.g. 40 + 60), but the site doesn't enforce that if your school scores differently.</p>

    <div><label style="font-weight:400;display:flex;gap:.5rem;align-items:center">
      <input type="checkbox" name="show_position" value="1" <?= $s['show_position'] ? 'checked' : '' ?> style="width:auto"> Show class position/rank on report cards</label></div>
    <div><label style="font-weight:400;display:flex;gap:.5rem;align-items:center">
      <input type="checkbox" name="show_class_average" value="1" <?= $s['show_class_average'] ? 'checked' : '' ?> style="width:auto"> Show class average per subject</label></div>
    <div><label style="font-weight:400;display:flex;gap:.5rem;align-items:center">
      <input type="checkbox" name="show_skills" value="1" <?= $s['show_skills'] ? 'checked' : '' ?> style="width:auto"> Show psychomotor/affective skills section</label></div>

    <div><label>Next Term Begins</label><input type="date" name="next_term_begins" value="<?= esc($s['next_term_begins'] ?? '') ?>"></div>
    <div><label>Grading Key Note</label><textarea name="grading_note" rows="2"><?= esc($s['grading_note'] ?? '') ?></textarea></div>

    <div><button class="btn btn-accent">Save Settings</button></div>
  </form>
</div>
<?php require __DIR__ . '/_layout_end.php'; ?>
