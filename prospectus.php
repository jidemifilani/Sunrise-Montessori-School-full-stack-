<?php
require_once __DIR__ . '/includes/auth.php';

$latestSession = $pdo->query("SELECT name FROM academic_sessions ORDER BY sort_order DESC, id DESC LIMIT 1")->fetchColumn();
$feeItems = [];
if ($latestSession) {
    $st = $pdo->prepare("SELECT * FROM fee_items WHERE session = ? ORDER BY class_level, FIELD(term,'First','Second','Third')");
    $st->execute([$latestSession]);
    $feeItems = $st->fetchAll();
}
$feesByClass = [];
foreach ($feeItems as $f) $feesByClass[$f['class_level']][] = $f;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Prospectus — <?= esc(SCHOOL_NAME) ?></title>
<link rel="stylesheet" href="<?= asset_url('assets/css/fonts.css') ?>">
<style>
  :root{--primary:<?= site_color($pdo, 'primary') ?>;--accent:<?= site_color($pdo, 'accent') ?>;}
  body{font-family:'Inter',sans-serif;color:#222;max-width:800px;margin:2rem auto;padding:0 1.5rem;line-height:1.6}
  h1,h2{font-family:'Playfair Display',serif;color:var(--primary)}
  .rc-header{display:flex;justify-content:space-between;align-items:center;border-bottom:3px solid var(--primary);padding-bottom:1rem;margin-bottom:1.5rem}
  .rc-header img{height:56px}
  h2{margin-top:2.2rem;border-bottom:1px solid #eee;padding-bottom:.4rem}
  table{width:100%;border-collapse:collapse;margin-top:1rem}
  th,td{padding:.6rem .8rem;border-bottom:1px solid #ddd;text-align:left;font-size:.92rem}
  th{background:var(--primary);color:#fff}
  .no-print{margin:1.5rem 0}
  button{background:var(--accent);color:#fff;border:none;cursor:pointer;padding:.5rem 1.2rem;border-radius:5px;font:inherit}
  @media print{.no-print{display:none}}
</style>
</head>
<body>
<div class="rc-header">
  <div><h1 style="margin:0"><?= esc(SCHOOL_NAME) ?></h1><small><?= esc(SCHOOL_TAGLINE) ?></small></div>
  <img src="/<?= esc(site_logo($pdo)) ?>" alt="" onerror="this.style.display='none'">
</div>

<div class="no-print"><button onclick="window.print()">Print / Save as PDF</button>
  <a href="/index.php" style="margin-left:1rem">&larr; Back to Home</a></div>

<h2>About Us</h2>
<p><?= nl2br(esc(pc($pdo, 'about', 'welcome_text'))) ?></p>

<h2>Our Programmes</h2>
<p><strong>Toddler Community (18 months – 3 years):</strong> <?= esc(mb_strimwidth(pc($pdo, 'programmes', 'toddler_text'), 0, 280, '…')) ?></p>
<p><strong>Primary — Casa dei Bambini (3 – 6 years):</strong> <?= esc(mb_strimwidth(pc($pdo, 'programmes', 'primary_text'), 0, 280, '…')) ?></p>
<p><strong>Elementary (6 – 12 years):</strong> <?= esc(mb_strimwidth(pc($pdo, 'programmes', 'elementary_text'), 0, 280, '…')) ?></p>

<h2>Admission Process</h2>
<p>1. Enquire &rarr; 2. Book a Campus Tour &rarr; 3. Submit an Application &rarr; 4. Observation Visit &rarr; 5. Offer &amp; Enrollment &rarr; 6. Welcome to the School.
   See the full <a href="<?= esc(site_base_url()) ?>/admission-process.php">Admission Process</a> page for details.</p>

<h2>Fee Structure<?= $latestSession ? ' — ' . esc($latestSession) : '' ?></h2>
<?php if (!$feesByClass): ?>
  <p style="color:#888">Fee information isn't published yet — please contact the school office for current rates.</p>
<?php else: ?>
  <?php foreach ($feesByClass as $classLevel => $items): ?>
    <h3 style="margin-top:1.2rem"><?= esc($classLevel) ?></h3>
    <table>
      <tr><th>Term</th><th>Description</th><th>Amount</th></tr>
      <?php foreach ($items as $i): ?>
        <tr><td><?= esc($i['term']) ?></td><td><?= esc($i['description']) ?></td><td><?= naira($i['amount']) ?></td></tr>
      <?php endforeach; ?>
    </table>
  <?php endforeach; ?>
<?php endif; ?>

<h2>Contact</h2>
<p><?= esc(SCHOOL_ADDRESS) ?><br><?= esc(SCHOOL_PHONE) ?><br><?= esc(SCHOOL_EMAIL) ?></p>

<div class="no-print"><button onclick="window.print()">Print / Save as PDF</button></div>
<p style="margin-top:2rem;color:#888;font-size:.85rem">Generated <?= date('j F Y') ?> — <?= esc(SCHOOL_NAME) ?></p>
</body>
</html>
