<?php
require_once __DIR__ . '/../includes/auth.php';
$apage = 'reportsettings'; $pageTitle = 'Report Card Designer';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $caMax = (float)($_POST['ca_max'] ?? 40);
    $examMax = (float)($_POST['exam_max'] ?? 60);
    $headerStyle = in_array($_POST['header_style'] ?? '', ['classic', 'banner'], true) ? $_POST['header_style'] : 'classic';
    $tableStyle = in_array($_POST['table_style'] ?? '', ['bordered', 'striped'], true) ? $_POST['table_style'] : 'bordered';
    $accentInput = trim($_POST['report_accent_color'] ?? '');
    // The color <input> always submits a value even when the admin never touched it,
    // so only actually store an override when they've explicitly opted in — otherwise
    // this would silently "freeze" today's site accent onto report cards forever,
    // instead of continuing to follow the site-wide theme color.
    $reportAccentColor = (!empty($_POST['use_report_accent']) && preg_match('/^#[0-9A-Fa-f]{6}$/', $accentInput)) ? $accentInput : null;

    $pdo->prepare("UPDATE report_card_settings SET ca_max=?, exam_max=?, show_position=?, show_class_average=?,
        show_skills=?, show_photo=?, show_signatures=?, next_term_begins=?, grading_note=?, footer_note=?, watermark_text=?,
        show_attendance=?, show_cumulative_average=?, show_motto=?, show_confidential_notice=?, show_term_dates=?,
        show_remark_column=?, show_reference_number=?, header_style=?, report_accent_color=?, table_style=? WHERE id=1")
        ->execute([
            $caMax, $examMax,
            !empty($_POST['show_position']) ? 1 : 0,
            !empty($_POST['show_class_average']) ? 1 : 0,
            !empty($_POST['show_skills']) ? 1 : 0,
            !empty($_POST['show_photo']) ? 1 : 0,
            !empty($_POST['show_signatures']) ? 1 : 0,
            $_POST['next_term_begins'] ?: null,
            trim($_POST['grading_note'] ?? ''),
            trim($_POST['footer_note'] ?? '') ?: null,
            trim($_POST['watermark_text'] ?? '') ?: null,
            !empty($_POST['show_attendance']) ? 1 : 0,
            !empty($_POST['show_cumulative_average']) ? 1 : 0,
            !empty($_POST['show_motto']) ? 1 : 0,
            !empty($_POST['show_confidential_notice']) ? 1 : 0,
            !empty($_POST['show_term_dates']) ? 1 : 0,
            !empty($_POST['show_remark_column']) ? 1 : 0,
            !empty($_POST['show_reference_number']) ? 1 : 0,
            $headerStyle,
            $reportAccentColor,
            $tableStyle,
        ]);
    flash('Report card design saved.');
    redirect('/admin/report-settings.php');
}

$s = $pdo->query("SELECT * FROM report_card_settings WHERE id = 1")->fetch();
if (!$s) {
    $pdo->exec("INSERT INTO report_card_settings (id) VALUES (1)");
    $s = $pdo->query("SELECT * FROM report_card_settings WHERE id = 1")->fetch();
}

// A real student+term+session with results, if any exist, so admins can preview the
// live design instead of just reading settings labels. Report cards are parent-only
// (require_role('parent')), so this link is informational — admins follow it after
// logging in as/impersonating a parent, or just use it to see the URL pattern.
$sample = $pdo->query("SELECT r.student_id, r.term, r.session FROM results r ORDER BY r.created_at DESC LIMIT 1")->fetch();

require __DIR__ . '/_layout.php';
?>
<h1 style="margin-bottom:1.5rem">Report Card Designer</h1>
<p style="color:#888;margin-bottom:1.5rem">Controls how every printed/downloaded report card looks and what it
  includes — the school-wide "design" for results, alongside the <a href="/admin/grade-scale.php">Grading Scale</a> and
  <a href="/admin/skill-categories.php">Skill Categories</a>. Changes apply to every report card immediately.</p>

<?php if ($sample): ?>
<div class="panel" style="background:#f7f6f2">
  <p style="margin:0">Preview a real report card with these settings:
    <a href="/report-card.php?student_id=<?= (int)$sample['student_id'] ?>&term=<?= esc(urlencode($sample['term'])) ?>&session=<?= esc(urlencode($sample['session'])) ?>" target="_blank">Open Sample Report Card &rarr;</a>
    <br><small style="color:#888">Report cards are parent-only, so this link works when you're signed in as that student's parent.</small></p>
</div>
<?php endif; ?>

<div class="panel">
  <form method="post" style="display:grid;gap:1.2rem;max-width:560px">
    <?= csrf_field() ?>
    <h3 style="font-size:1rem">Scoring</h3>
    <div style="display:grid;gap:1rem;grid-template-columns:1fr 1fr">
      <div><label>CA (Test) Max Score</label><input type="number" name="ca_max" min="1" max="100" step="0.01" value="<?= esc($s['ca_max']) ?>" required></div>
      <div><label>Exam Max Score</label><input type="number" name="exam_max" min="1" max="100" step="0.01" value="<?= esc($s['exam_max']) ?>" required></div>
    </div>
    <p style="color:#888;font-size:.85rem;margin-top:-.6rem">These should add up to 100 for a standard percentage
      total (e.g. 40 + 60), but the site doesn't enforce that if your school scores differently.</p>

    <h3 style="font-size:1rem;margin-top:.6rem">Sections to Include</h3>
    <div><label style="font-weight:400;display:flex;gap:.5rem;align-items:center">
      <input type="checkbox" name="show_position" value="1" <?= $s['show_position'] ? 'checked' : '' ?> style="width:auto"> Show class position/rank</label></div>
    <div><label style="font-weight:400;display:flex;gap:.5rem;align-items:center">
      <input type="checkbox" name="show_class_average" value="1" <?= $s['show_class_average'] ? 'checked' : '' ?> style="width:auto"> Show class average per subject</label></div>
    <div><label style="font-weight:400;display:flex;gap:.5rem;align-items:center">
      <input type="checkbox" name="show_skills" value="1" <?= $s['show_skills'] ? 'checked' : '' ?> style="width:auto"> Show psychomotor/affective skills section</label></div>
    <div><label style="font-weight:400;display:flex;gap:.5rem;align-items:center">
      <input type="checkbox" name="show_photo" value="1" <?= $s['show_photo'] ? 'checked' : '' ?> style="width:auto"> Show student photo (if one is on file)</label></div>
    <div><label style="font-weight:400;display:flex;gap:.5rem;align-items:center">
      <input type="checkbox" name="show_signatures" value="1" <?= $s['show_signatures'] ? 'checked' : '' ?> style="width:auto"> Show Class Teacher / Head of School signature lines</label></div>
    <div><label style="font-weight:400;display:flex;gap:.5rem;align-items:center">
      <input type="checkbox" name="show_remark_column" value="1" <?= $s['show_remark_column'] ? 'checked' : '' ?> style="width:auto"> Show per-subject remark column</label></div>
    <div><label style="font-weight:400;display:flex;gap:.5rem;align-items:center">
      <input type="checkbox" name="show_attendance" value="1" <?= $s['show_attendance'] ? 'checked' : '' ?> style="width:auto"> Show attendance summary for the term</label></div>
    <div><label style="font-weight:400;display:flex;gap:.5rem;align-items:center">
      <input type="checkbox" name="show_term_dates" value="1" <?= $s['show_term_dates'] ? 'checked' : '' ?> style="width:auto"> Show term start/end dates</label></div>
    <div><label style="font-weight:400;display:flex;gap:.5rem;align-items:center">
      <input type="checkbox" name="show_cumulative_average" value="1" <?= $s['show_cumulative_average'] ? 'checked' : '' ?> style="width:auto"> Show cumulative average across the whole session</label></div>
    <div><label style="font-weight:400;display:flex;gap:.5rem;align-items:center">
      <input type="checkbox" name="show_reference_number" value="1" <?= $s['show_reference_number'] ? 'checked' : '' ?> style="width:auto"> Show a report reference number</label></div>
    <div><label style="font-weight:400;display:flex;gap:.5rem;align-items:center">
      <input type="checkbox" name="show_motto" value="1" <?= $s['show_motto'] ? 'checked' : '' ?> style="width:auto"> Show school tagline under the school name</label></div>
    <div><label style="font-weight:400;display:flex;gap:.5rem;align-items:center">
      <input type="checkbox" name="show_confidential_notice" value="1" <?= $s['show_confidential_notice'] ? 'checked' : '' ?> style="width:auto"> Show a confidentiality notice at the bottom</label></div>

    <p style="color:#888;font-size:.85rem;margin-top:-.4rem">Attendance and term dates only appear when
      <a href="/admin/term-dates.php">Term Dates</a> has a matching entry for that term/session, so counts are
      never guessed from a child's whole attendance history.</p>

    <h3 style="font-size:1rem;margin-top:.6rem">Layout</h3>
    <div style="display:grid;gap:1rem;grid-template-columns:1fr 1fr">
      <div><label>Header Style</label><select name="header_style">
        <option value="classic" <?= $s['header_style'] === 'classic' ? 'selected' : '' ?>>Classic (white, bordered)</option>
        <option value="banner" <?= $s['header_style'] === 'banner' ? 'selected' : '' ?>>Banner (solid color block)</option>
      </select></div>
      <div><label>Table Style</label><select name="table_style">
        <option value="bordered" <?= $s['table_style'] === 'bordered' ? 'selected' : '' ?>>Bordered</option>
        <option value="striped" <?= $s['table_style'] === 'striped' ? 'selected' : '' ?>>Striped (alternating rows)</option>
      </select></div>
    </div>
    <div>
      <label style="font-weight:400;display:flex;gap:.5rem;align-items:center">
        <input type="checkbox" name="use_report_accent" value="1" <?= $s['report_accent_color'] ? 'checked' : '' ?> style="width:auto"
          onchange="document.getElementById('reportAccentPicker').disabled=!this.checked">
        Use a different accent color on report cards</label>
      <input type="color" id="reportAccentPicker" name="report_accent_color"
        value="<?= esc($s['report_accent_color'] ?: site_color($pdo, 'accent')) ?>" style="width:70px;padding:.2rem;margin-top:.5rem"
        <?= $s['report_accent_color'] ? '' : 'disabled' ?>>
      <small style="color:#888;display:block;margin-top:.3rem">Leave unchecked to always follow the site-wide theme
        color set in Site Settings. Affects the class-average highlight and remark box border on report cards only.</small>
    </div>

    <h3 style="font-size:1rem;margin-top:.6rem">Branding &amp; Notes</h3>
    <div><label>Next Term Begins</label><input type="date" name="next_term_begins" value="<?= esc($s['next_term_begins'] ?? '') ?>"></div>
    <div><label>Grading Key Note</label><textarea name="grading_note" rows="2"><?= esc($s['grading_note'] ?? '') ?></textarea></div>
    <div><label>Footer Note (optional)</label><input name="footer_note" placeholder="e.g. a school motto" value="<?= esc($s['footer_note'] ?? '') ?>">
      <small style="color:#888">Printed at the very bottom of every report card.</small></div>
    <div><label>Watermark Text (optional)</label><input name="watermark_text" placeholder="e.g. OFFICIAL COPY" maxlength="60" value="<?= esc($s['watermark_text'] ?? '') ?>">
      <small style="color:#888">Faint diagonal text behind the content, for authenticity. Leave blank for none.</small></div>

    <div><button class="btn btn-accent">Save Design</button></div>
  </form>
</div>
<?php require __DIR__ . '/_layout_end.php'; ?>
