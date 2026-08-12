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
    'show_skills' => 1, 'show_photo' => 1, 'show_signatures' => 1,
    'next_term_begins' => null, 'grading_note' => '', 'footer_note' => null, 'watermark_text' => null,
    'show_attendance' => 1, 'show_cumulative_average' => 0, 'show_motto' => 0, 'show_confidential_notice' => 0,
    'show_term_dates' => 1, 'show_remark_column' => 1, 'show_reference_number' => 1,
    'header_style' => 'classic', 'report_accent_color' => null, 'table_style' => 'bordered',
];
$reportAccent = $settings['report_accent_color'] ?: site_color($pdo, 'accent');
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
$termDates = null;
$attendance = null;
$cumulativeAverage = null;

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

    if ($settings['show_term_dates'] || $settings['show_attendance']) {
        $st = $pdo->prepare("SELECT * FROM term_dates WHERE term = ? AND session = ?");
        $st->execute([$term, $session]);
        $termDates = $st->fetch() ?: null;
    }

    // Attendance is only scoped to "this term" if the term's date range is known —
    // otherwise every child's whole attendance history would misleadingly appear
    // under whichever term happens to be selected, so the section is skipped instead.
    if ($settings['show_attendance'] && $termDates) {
        $st = $pdo->prepare("SELECT status, COUNT(*) n FROM attendance
            WHERE student_id = ? AND attendance_date BETWEEN ? AND ? GROUP BY status");
        $st->execute([$studentId, $termDates['start_date'], $termDates['end_date']]);
        $counts = ['present' => 0, 'absent' => 0, 'late' => 0];
        foreach ($st->fetchAll() as $row) $counts[$row['status']] = (int)$row['n'];
        $totalDays = array_sum($counts);
        if ($totalDays > 0) {
            $attendance = $counts + ['total' => $totalDays, 'pct' => round(($counts['present'] + $counts['late']) / $totalDays * 100)];
        }
    }

    if ($settings['show_cumulative_average']) {
        $st = $pdo->prepare("SELECT AVG(score) FROM results WHERE student_id = ? AND session = ?");
        $st->execute([$studentId, $session]);
        $avg = $st->fetchColumn();
        if ($avg !== null) $cumulativeAverage = round($avg, 1);
    }
}

// A short, deterministic reference for record-keeping — not a secret or a lookup key,
// just something a school office can quote/file against without inventing a new counter.
$referenceNumber = 'RC-' . str_replace('/', '', $session ?: 'XXXX') . '-'
    . str_pad((string)$studentId, 5, '0', STR_PAD_LEFT) . '-' . strtoupper(substr($term ?: 'X', 0, 1));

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
  :root{--primary:<?= site_color($pdo, 'primary') ?>;--accent:<?= esc($reportAccent) ?>;}
  body{font-family:'Inter',sans-serif;color:#222;max-width:820px;margin:2rem auto;padding:0 1.5rem;position:relative}
  h1,h2,h3{font-family:'Playfair Display',serif;color:var(--primary)}
  .rc-header{display:flex;justify-content:space-between;align-items:center;border-bottom:3px solid var(--primary);padding-bottom:1rem;margin-bottom:1.5rem}
  .rc-header img{height:56px}
  .rc-header.banner{background:var(--primary);color:#fff;padding:1.5rem;border-radius:8px;border-bottom:none;
    -webkit-print-color-adjust:exact;print-color-adjust:exact}
  .rc-header.banner h1{color:#fff}
  .rc-header.banner small,.rc-header.banner .rc-motto{color:#e4e4e4}
  .rc-motto{margin:.2rem 0 0;font-size:.85rem;font-style:italic}
  .rc-reference{font-size:.78rem;color:#888;text-align:right;margin-top:-.8rem;margin-bottom:.8rem}
  .rc-meta{display:flex;justify-content:space-between;align-items:center;gap:1.5rem;margin-bottom:1.5rem;
    background:#f7f6f2;padding:1rem 1.2rem;border-radius:6px}
  .rc-meta-grid{display:grid;grid-template-columns:1fr 1fr;gap:.5rem 2rem;font-size:.95rem;flex:1}
  .rc-photo{width:72px;height:72px;object-fit:cover;border-radius:6px;flex-shrink:0;border:2px solid #fff;box-shadow:0 2px 8px rgba(0,0,0,.12)}
  table{width:100%;border-collapse:collapse;margin-top:1rem}
  th,td{padding:.55rem .7rem;border-bottom:1px solid #ddd;text-align:left;font-size:.92rem}
  th{background:var(--primary);color:#fff}
  .table-striped tbody tr:nth-child(even),.table-striped tr:nth-child(even):not(:first-child){background:#f7f6f2;
    -webkit-print-color-adjust:exact;print-color-adjust:exact}
  tr{page-break-inside:avoid}
  .info-box{background:#f7f6f2;border-radius:6px;padding:.9rem 1.2rem;margin-top:1rem;font-size:.9rem}
  .confidential-notice{margin-top:1.2rem;font-size:.78rem;color:#999;font-style:italic}
  .summary-row{display:flex;gap:2rem;flex-wrap:wrap;margin-top:1.2rem;font-size:.95rem}
  .summary-row strong{color:var(--primary)}
  .skills-grid{display:grid;grid-template-columns:1fr 1fr;gap:0 2rem;margin-top:.6rem}
  .skills-grid > div{display:flex;justify-content:space-between;padding:.35rem 0;border-bottom:1px dashed #ddd;font-size:.9rem}
  .remark-box{background:#f7f6f2;border-left:4px solid var(--accent);padding:.9rem 1.2rem;border-radius:0 6px 6px 0;margin-top:.6rem;font-size:.92rem}
  .grading-key{display:flex;gap:1rem;flex-wrap:wrap;font-size:.82rem;color:#555;margin-top:.6rem}
  .signatures{display:flex;gap:3rem;margin-top:3rem;flex-wrap:wrap}
  .signature-line{flex:1;min-width:220px;border-top:1px solid #555;padding-top:.4rem;font-size:.82rem;color:#555}
  .watermark{position:fixed;top:45%;left:50%;transform:translate(-50%,-50%) rotate(-30deg);
    font-family:'Playfair Display',serif;font-size:4rem;font-weight:700;color:rgba(31,61,43,.06);
    white-space:nowrap;pointer-events:none;z-index:-1;-webkit-print-color-adjust:exact;print-color-adjust:exact}
  .rc-footer-note{margin-top:1rem;color:#888;font-size:.85rem;font-style:italic}
  .no-print{margin:1.5rem 0}
  .picker{display:flex;gap:1rem;align-items:flex-end;margin-bottom:1.5rem;flex-wrap:wrap}
  .download-tip{color:#888;font-size:.82rem;margin-top:.5rem;flex-basis:100%}
  select,button{padding:.5rem .8rem;border-radius:5px;border:1px solid #ccc;font:inherit}
  button{background:var(--accent);color:#fff;border:none;cursor:pointer}
  @page{margin:1.4cm}
  @media print{.no-print{display:none}h2,h3{page-break-after:avoid}}
</style>
</head>
<body>
<?php if (!empty($settings['watermark_text'])): ?>
  <div class="watermark"><?= esc($settings['watermark_text']) ?></div>
<?php endif; ?>
<div class="rc-header<?= $settings['header_style'] === 'banner' ? ' banner' : '' ?>">
  <div><h1 style="margin:0"><?= esc(SCHOOL_NAME) ?></h1><small><?= esc(SCHOOL_ADDRESS) ?></small>
    <?php if (!empty($settings['show_motto'])): ?><p class="rc-motto"><?= esc(SCHOOL_TAGLINE) ?></p><?php endif; ?>
  </div>
  <img src="/<?= esc(site_logo($pdo)) ?>" alt="" onerror="this.style.display='none'">
</div>
<?php if (!empty($settings['show_reference_number'])): ?>
  <p class="rc-reference">Ref: <?= esc($referenceNumber) ?></p>
<?php endif; ?>

<div class="no-print picker">
  <form method="get" style="display:flex;gap:1rem;align-items:flex-end;flex-wrap:wrap">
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
    <?php if ($results): ?><button type="button" onclick="window.print()">&#8681; Download / Print Report Card</button><?php endif; ?>
    <?php if ($results): ?><p class="download-tip">Tip: in the print dialog, choose <strong>"Save as PDF"</strong> as the destination to download a copy instead of printing.</p><?php endif; ?>
  </form>
</div>

<h2>Report Card</h2>
<div class="rc-meta">
  <div class="rc-meta-grid">
    <div><strong>Student:</strong> <?= esc($student['name']) ?></div>
    <div><strong>Admission No:</strong> <?= esc($student['admission_no']) ?></div>
    <div><strong>Class:</strong> <?= esc($student['class_level']) ?></div>
    <div><strong>Term / Session:</strong> <?= $term ? esc($term) . ' Term — ' . esc($session) : '—' ?></div>
  </div>
  <?php if (!empty($settings['show_photo']) && !empty($student['photo'])): ?>
    <img class="rc-photo" src="/<?= esc($student['photo']) ?>" alt="">
  <?php endif; ?>
</div>

<?php if (!$termSessions): ?>
  <p>No results have been published for this child yet.</p>
<?php elseif (!$term || !$session): ?>
  <p>Select a term and session above to view the report card.</p>
<?php else: ?>

  <h3 style="font-size:1.15rem">Academic Performance</h3>
  <table class="<?= $settings['table_style'] === 'striped' ? 'table-striped' : '' ?>">
    <tr><th>Subject</th><th>CA (<?= esc($settings['ca_max']) ?>)</th><th>Exam (<?= esc($settings['exam_max']) ?>)</th>
      <th>Total (100)</th><th>Grade</th><?php if ($settings['show_class_average']): ?><th>Class Avg</th><?php endif; ?>
      <?php if (!empty($settings['show_remark_column'])): ?><th>Remark</th><?php endif; ?></tr>
    <?php foreach ($results as $r): ?>
    <tr>
      <td><?= esc($r['subject']) ?></td>
      <td><?= esc($r['ca_score']) ?></td>
      <td><?= esc($r['exam_score']) ?></td>
      <td><strong><?= esc($r['score']) ?></strong></td>
      <td><?= esc($r['grade']) ?></td>
      <?php if ($settings['show_class_average']): ?><td><?= esc($classAverages[$r['subject']] ?? '—') ?></td><?php endif; ?>
      <?php if (!empty($settings['show_remark_column'])): ?><td><?= esc($r['remark']) ?></td><?php endif; ?>
    </tr>
    <?php endforeach; ?>
  </table>

  <div class="summary-row">
    <div><strong>Total Score:</strong> <?= esc($totalScore) ?> / <?= esc($maxPossible) ?></div>
    <div><strong>Average:</strong> <?= esc($average) ?>%</div>
    <?php if ($settings['show_position'] && $position): ?>
      <div><strong>Position in Class:</strong> <?= esc($position) ?><?= esc(ordinal_suffix($position)) ?> of <?= esc($classSize) ?></div>
    <?php endif; ?>
    <?php if (!empty($settings['show_cumulative_average']) && $cumulativeAverage !== null): ?>
      <div><strong>Cumulative Average (This Session):</strong> <?= esc($cumulativeAverage) ?>%</div>
    <?php endif; ?>
  </div>

  <?php if (!empty($settings['show_attendance']) && $attendance): ?>
    <div class="info-box">
      <strong style="color:var(--primary)">Attendance This Term:</strong>
      Present <?= $attendance['present'] ?> &middot; Late <?= $attendance['late'] ?> &middot; Absent <?= $attendance['absent'] ?>
      &middot; <?= $attendance['pct'] ?>% attendance (<?= $attendance['present'] + $attendance['late'] ?> of <?= $attendance['total'] ?> days)
    </div>
  <?php endif; ?>

  <?php if (!empty($settings['show_term_dates']) && $termDates): ?>
    <div class="info-box">
      <strong style="color:var(--primary)">Term Dates:</strong>
      <?= date('j M Y', strtotime($termDates['start_date'])) ?> – <?= date('j M Y', strtotime($termDates['end_date'])) ?>
      <?php if ($termDates['half_term_date']): ?> &middot; Half-Term: <?= date('j M Y', strtotime($termDates['half_term_date'])) ?><?php endif; ?>
    </div>
  <?php endif; ?>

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

  <?php if (!empty($settings['show_signatures'])): ?>
    <div class="signatures">
      <div class="signature-line">Class Teacher's Signature &amp; Date</div>
      <div class="signature-line">Head of School's Signature &amp; Date</div>
    </div>
  <?php endif; ?>

  <?php if (!empty($settings['footer_note'])): ?>
    <p class="rc-footer-note"><?= esc($settings['footer_note']) ?></p>
  <?php endif; ?>

  <?php if (!empty($settings['show_confidential_notice'])): ?>
    <p class="confidential-notice">This report is confidential and intended solely for the parent/guardian of the named student.</p>
  <?php endif; ?>

<?php endif; ?>

<p class="no-print" style="margin-top:2rem"><a href="/portal/results.php">&larr; Back to Results</a></p>
<p style="margin-top:2rem;color:#888;font-size:.85rem">Generated <?= date('j F Y') ?> — <?= esc(SCHOOL_NAME) ?></p>
</body>
</html>
