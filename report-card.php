<?php
require_once __DIR__ . '/includes/auth.php';
require_role('parent');
$u = current_user();

$studentId = (int)($_GET['student_id'] ?? 0);
$term = $_GET['term'] ?? '';
$session = $_GET['session'] ?? '';

$st = $pdo->prepare("SELECT * FROM students WHERE id = ? AND parent_user_id = ?");
$st->execute([$studentId, $u['id']]);
$student = $st->fetch();
if (!$student) { http_response_code(404); exit('Student not found.'); }

$settings = $pdo->query("SELECT * FROM report_card_settings WHERE id = 1")->fetch() ?: [
    'ca_max' => 40, 'exam_max' => 60, 'show_position' => 1, 'show_class_average' => 1,
    'show_skills' => 1, 'next_term_begins' => null, 'grading_note' => '',
];
$gradeScale = $pdo->query("SELECT * FROM grade_scale ORDER BY min_score DESC")->fetchAll();

$st = $pdo->prepare("SELECT DISTINCT term, session FROM results WHERE student_id = ? ORDER BY session DESC, term");
$st->execute([$studentId]);
$termSessions = $st->fetchAll();

$results = [];
$classAverages = [];
$position = null;
$classSize = null;
$skillsByDomain = [];
$remark = null;

if ($term && $session) {
    $st = $pdo->prepare("SELECT * FROM results WHERE student_id = ? AND term = ? AND session = ? ORDER BY subject");
    $st->execute([$studentId, $term, $session]);
    $results = $st->fetchAll();

    if ($settings['show_class_average']) {
        $st = $pdo->prepare("SELECT r.subject, AVG(r.score) avg_score FROM results r JOIN students s ON s.id = r.student_id
            WHERE s.class_level = ? AND r.term = ? AND r.session = ? GROUP BY r.subject");
        $st->execute([$student['class_level'], $term, $session]);
        foreach ($st->fetchAll() as $row) $classAverages[$row['subject']] = round($row['avg_score'], 1);
    }

    if ($settings['show_position']) {
        $st = $pdo->prepare("SELECT s.id, AVG(r.score) avg_score FROM students s JOIN results r ON r.student_id = s.id
            WHERE s.class_level = ? AND r.term = ? AND r.session = ? GROUP BY s.id ORDER BY avg_score DESC");
        $st->execute([$student['class_level'], $term, $session]);
        $ranked = $st->fetchAll();
        $classSize = count($ranked);
        foreach ($ranked as $i => $row) if ((int)$row['id'] === $studentId) { $position = $i + 1; break; }
    }

    if ($settings['show_skills']) {
        $st = $pdo->prepare("SELECT sc.name, sc.domain, ss.rating FROM skill_categories sc
            LEFT JOIN student_skills ss ON ss.category_id = sc.id AND ss.student_id = ? AND ss.term = ? AND ss.session = ?
            ORDER BY sc.domain, sc.sort_order, sc.name");
        $st->execute([$studentId, $term, $session]);
        foreach ($st->fetchAll() as $row) $skillsByDomain[$row['domain']][] = $row;
    }

    $st = $pdo->prepare("SELECT * FROM report_remarks WHERE student_id = ? AND term = ? AND session = ?");
    $st->execute([$studentId, $term, $session]);
    $remark = $st->fetch();
}

$totalScore = $results ? array_sum(array_column($results, 'score')) : 0;
$maxPossible = count($results) * ((float)$settings['ca_max'] + (float)$settings['exam_max']);
$average = $results ? round($totalScore / count($results), 1) : null;
$ratingWords = ['', 'Poor', 'Fair', 'Good', 'Very Good', 'Excellent'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Report Card — <?= esc($student['name']) ?></title>
<link rel="stylesheet" href="<?= asset_url('assets/css/fonts.css') ?>">
<style>
  :root{--primary:<?= COLOR_PRIMARY ?>;--accent:<?= COLOR_ACCENT ?>;}
  body{font-family:'Inter',sans-serif;color:#222;max-width:820px;margin:2rem auto;padding:0 1.5rem}
  h1,h2,h3{font-family:'Playfair Display',serif;color:var(--primary)}
  .rc-header{display:flex;justify-content:space-between;align-items:center;border-bottom:3px solid var(--primary);padding-bottom:1rem;margin-bottom:1.5rem}
  .rc-header img{height:56px}
  .rc-meta{display:grid;grid-template-columns:1fr 1fr;gap:.5rem 2rem;margin-bottom:1.5rem;font-size:.95rem;
    background:#f7f6f2;padding:1rem 1.2rem;border-radius:6px}
  table{width:100%;border-collapse:collapse;margin-top:1rem}
  th,td{padding:.55rem .7rem;border-bottom:1px solid #ddd;text-align:left;font-size:.92rem}
  th{background:var(--primary);color:#fff}
  .summary-row{display:flex;gap:2rem;flex-wrap:wrap;margin-top:1.2rem;font-size:.95rem}
  .summary-row strong{color:var(--primary)}
  .skills-grid{display:grid;grid-template-columns:1fr 1fr;gap:0 2rem;margin-top:.6rem}
  .skills-grid > div{display:flex;justify-content:space-between;padding:.35rem 0;border-bottom:1px dashed #ddd;font-size:.9rem}
  .remark-box{background:#f7f6f2;border-left:4px solid var(--accent);padding:.9rem 1.2rem;border-radius:0 6px 6px 0;margin-top:.6rem;font-size:.92rem}
  .grading-key{display:flex;gap:1rem;flex-wrap:wrap;font-size:.82rem;color:#555;margin-top:.6rem}
  .no-print{margin:1.5rem 0}
  .picker{display:flex;gap:1rem;align-items:flex-end;margin-bottom:1.5rem}
  select,button{padding:.5rem .8rem;border-radius:5px;border:1px solid #ccc;font:inherit}
  button{background:var(--accent);color:#fff;border:none;cursor:pointer}
  @media print{.no-print{display:none}}
</style>
</head>
<body>
<div class="rc-header">
  <div><h1 style="margin:0"><?= esc(SCHOOL_NAME) ?></h1><small><?= esc(SCHOOL_ADDRESS) ?></small></div>
  <img src="/<?= esc(SCHOOL_LOGO) ?>" alt="" onerror="this.style.display='none'">
</div>

<div class="no-print picker">
  <form method="get" style="display:flex;gap:1rem;align-items:flex-end">
    <input type="hidden" name="student_id" value="<?= $studentId ?>">
    <div><label>Term / Session</label><br>
      <select onchange="var v=this.value.split('|');this.form.term.value=v[0];this.form.session.value=v[1];this.form.submit()">
        <option value="">— Select —</option>
        <?php foreach ($termSessions as $ts): $val = $ts['term'] . '|' . $ts['session']; ?>
          <option value="<?= esc($val) ?>" <?= ($term === $ts['term'] && $session === $ts['session']) ? 'selected' : '' ?>>
            <?= esc($ts['term']) ?> Term — <?= esc($ts['session']) ?></option>
        <?php endforeach; ?>
      </select>
      <input type="hidden" name="term" value="<?= esc($term) ?>">
      <input type="hidden" name="session" value="<?= esc($session) ?>">
    </div>
    <?php if ($results): ?><button type="button" onclick="window.print()">Print / Save as PDF</button><?php endif; ?>
  </form>
</div>

<h2>Report Card</h2>
<div class="rc-meta">
  <div><strong>Student:</strong> <?= esc($student['name']) ?></div>
  <div><strong>Admission No:</strong> <?= esc($student['admission_no']) ?></div>
  <div><strong>Class:</strong> <?= esc($student['class_level']) ?></div>
  <div><strong>Term / Session:</strong> <?= $term ? esc($term) . ' Term — ' . esc($session) : '—' ?></div>
</div>

<?php if (!$termSessions): ?>
  <p>No results have been published for this child yet.</p>
<?php elseif (!$term || !$session): ?>
  <p>Select a term and session above to view the report card.</p>
<?php else: ?>

  <h3 style="font-size:1.15rem">Academic Performance</h3>
  <table>
    <tr><th>Subject</th><th>CA (<?= esc($settings['ca_max']) ?>)</th><th>Exam (<?= esc($settings['exam_max']) ?>)</th>
      <th>Total (100)</th><th>Grade</th><?php if ($settings['show_class_average']): ?><th>Class Avg</th><?php endif; ?><th>Remark</th></tr>
    <?php foreach ($results as $r): ?>
    <tr>
      <td><?= esc($r['subject']) ?></td>
      <td><?= esc($r['ca_score']) ?></td>
      <td><?= esc($r['exam_score']) ?></td>
      <td><strong><?= esc($r['score']) ?></strong></td>
      <td><?= esc($r['grade']) ?></td>
      <?php if ($settings['show_class_average']): ?><td><?= esc($classAverages[$r['subject']] ?? '—') ?></td><?php endif; ?>
      <td><?= esc($r['remark']) ?></td>
    </tr>
    <?php endforeach; ?>
  </table>

  <div class="summary-row">
    <div><strong>Total Score:</strong> <?= esc($totalScore) ?> / <?= esc($maxPossible) ?></div>
    <div><strong>Average:</strong> <?= esc($average) ?>%</div>
    <?php if ($settings['show_position'] && $position): ?>
      <div><strong>Position in Class:</strong> <?= esc($position) ?><?= esc(ordinal_suffix($position)) ?> of <?= esc($classSize) ?></div>
    <?php endif; ?>
  </div>

  <?php if ($settings['show_skills'] && $skillsByDomain): ?>
    <h3 style="font-size:1.15rem;margin-top:1.8rem">Psychomotor &amp; Affective Skills</h3>
    <div class="skills-grid">
      <?php foreach (['psychomotor', 'affective'] as $domain): if (empty($skillsByDomain[$domain])) continue; ?>
        <div style="grid-column:1/-1"><strong style="color:var(--primary);font-size:.9rem"><?= ucfirst($domain) ?></strong></div>
        <?php foreach ($skillsByDomain[$domain] as $sk): ?>
          <div><span><?= esc($sk['name']) ?></span>
            <span><?= $sk['rating'] ? esc($sk['rating']) . ' — ' . esc($ratingWords[$sk['rating']]) : 'Not rated' ?></span></div>
        <?php endforeach; ?>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <?php if ($remark && ($remark['teacher_remark'] || $remark['principal_remark'])): ?>
    <h3 style="font-size:1.15rem;margin-top:1.8rem">Remarks</h3>
    <?php if ($remark['teacher_remark']): ?>
      <p style="margin-top:.6rem;font-size:.85rem;color:#888">Class Teacher's Remark</p>
      <div class="remark-box"><?= nl2br(esc($remark['teacher_remark'])) ?></div>
    <?php endif; ?>
    <?php if ($remark['principal_remark']): ?>
      <p style="margin-top:1rem;font-size:.85rem;color:#888">Head of School's Remark</p>
      <div class="remark-box"><?= nl2br(esc($remark['principal_remark'])) ?></div>
    <?php endif; ?>
  <?php endif; ?>

  <?php if ($settings['next_term_begins']): ?>
    <p style="margin-top:1.6rem"><strong>Next Term Begins:</strong> <?= date('j F Y', strtotime($settings['next_term_begins'])) ?></p>
  <?php endif; ?>

  <?php if ($gradeScale): ?>
    <p style="margin-top:1.4rem;font-size:.85rem;color:#888">Grading Key<?= $settings['grading_note'] ? ' — ' . esc($settings['grading_note']) : '' ?></p>
    <div class="grading-key">
      <?php foreach ($gradeScale as $g): ?>
        <span><strong><?= esc($g['grade']) ?></strong> <?= esc($g['min_score']) ?>–<?= esc($g['max_score']) ?> (<?= esc($g['label']) ?>)</span>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

<?php endif; ?>

<p class="no-print" style="margin-top:2rem"><a href="/portal/results.php">&larr; Back to Results</a></p>
<p style="margin-top:2rem;color:#888;font-size:.85rem">Generated <?= date('j F Y') ?> — <?= esc(SCHOOL_NAME) ?></p>
</body>
</html>
