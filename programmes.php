<?php
$page = 'programmes'; $pageTitle = 'Programmes';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/header.php';

// ---- Class/Age Finder: matches a child's DOB against admin-set class age ranges ----
$finderResult = null;
$finderDob = trim($_GET['dob'] ?? '');
if ($finderDob !== '' && strtotime($finderDob)) {
    $ageMonths = (int)floor((strtotime('today') - strtotime($finderDob)) / (30.4375 * 86400));
    if ($ageMonths < 0) {
        $finderResult = ['error' => "That date is in the future — please double-check your child's date of birth."];
    } else {
        $st = $pdo->prepare("SELECT name, min_age_months, max_age_months FROM classes
            WHERE min_age_months IS NOT NULL AND max_age_months IS NOT NULL
              AND ? BETWEEN min_age_months AND max_age_months ORDER BY sort_order LIMIT 1");
        $st->execute([$ageMonths]);
        $match = $st->fetch();
        $finderResult = $match ? ['class' => $match['name'], 'age' => $ageMonths]
            : ['error' => 'No class is currently configured for that age — please contact us to discuss placement.'];
    }
}

// ---- Seats Remaining widget: capacity (if set by admin) minus active students, for the latest session ----
$currentSession = $pdo->query("SELECT name FROM academic_sessions ORDER BY sort_order DESC, id DESC LIMIT 1")->fetchColumn();
$seatData = [];
if ($currentSession) {
    $st = $pdo->prepare("SELECT cc.class_level, cc.capacity,
            (SELECT COUNT(*) FROM students s WHERE s.class_level = cc.class_level AND s.status = 'active') taken
        FROM class_capacity cc WHERE cc.session = ?
        ORDER BY (SELECT sort_order FROM classes c WHERE c.name = cc.class_level)");
    $st->execute([$currentSession]);
    $seatData = $st->fetchAll();
}

$imgToddler = site_image($pdo, 'programme_toddler', 'assets/img/programme-toddler.jpg');
$imgPrimary = site_image($pdo, 'programme_primary', 'assets/img/programme-primary.jpg');
$imgElementary = site_image($pdo, 'programme_elementary', 'assets/img/programme-elementary.jpg');
?>
<section class="page-hero"><h1>Our Programmes</h1></section>

<?php if ($seatData): ?>
<section class="section alt" style="padding-top:2.5rem;padding-bottom:2.5rem"><div class="container">
  <h2 class="section-title" style="font-size:1.5rem">Seats Remaining — <?= esc($currentSession) ?></h2>
  <div class="stats">
    <?php foreach ($seatData as $row): $remaining = max(0, (int)$row['capacity'] - (int)$row['taken']); ?>
      <div><div class="num" style="color:<?= $remaining > 0 ? 'var(--accent)' : '#c62828' ?>"><?= $remaining ?></div>
        <p><?= esc($row['class_level']) ?><?= $remaining === 0 ? ' (full)' : '' ?></p></div>
    <?php endforeach; ?>
  </div>
</div></section>
<?php endif; ?>

<section class="section" style="padding-bottom:2.5rem"><div class="container" style="max-width:600px">
  <h2 class="section-title" style="font-size:1.5rem">Which Class Is Right for My Child?</h2>
  <p class="section-sub">Enter your child's date of birth to find their class</p>
  <form method="get" style="display:flex;gap:.8rem;flex-wrap:wrap;justify-content:center;align-items:end" id="ageFinderForm">
    <div style="flex:1;min-width:200px"><label for="dob">Date of Birth</label>
      <input type="date" id="dob" name="dob" value="<?= esc($finderDob) ?>" max="<?= date('Y-m-d') ?>"></div>
    <div><button class="btn btn-accent" type="submit">Find Class</button></div>
  </form>
  <?php if ($finderResult): ?>
    <div class="flash" style="margin-top:1.2rem;text-align:center;<?= isset($finderResult['error']) ? 'background:#fdecea;border-color:#f1a9a0;color:#b71c1c' : '' ?>">
      <?php if (isset($finderResult['error'])): ?>
        <?= esc($finderResult['error']) ?>
      <?php else: ?>
        Based on that date of birth (<?= $finderResult['age'] ?> months old), your child would join
        <strong><?= esc($finderResult['class']) ?></strong>. <a href="/admissions.php">Start an application &rarr;</a>
      <?php endif; ?>
    </div>
  <?php endif; ?>
</div></section>

<section class="section"><div class="container" style="max-width:860px">
  <h2 id="toddler">Toddler Community <small style="color:var(--accent)">(18 months – 3 years)</small></h2>
  <p><?= nl2br(esc(pc($pdo, 'programmes', 'toddler_text'))) ?></p>
  <img class="programme-photo" src="<?= asset_url($imgToddler) ?>" alt="Toddler Community environment">
  <h2 id="primary" style="margin-top:2.4rem">Primary — Casa dei Bambini <small style="color:var(--accent)">(3 – 6 years)</small></h2>
  <p><?= nl2br(esc(pc($pdo, 'programmes', 'primary_text'))) ?></p>
  <img class="programme-photo" src="<?= asset_url($imgPrimary) ?>" alt="Primary Casa dei Bambini environment">
  <h2 id="elementary" style="margin-top:2.4rem">Elementary <small style="color:var(--accent)">(6 – 12 years)</small></h2>
  <p><?= nl2br(esc(pc($pdo, 'programmes', 'elementary_text'))) ?></p>
  <img class="programme-photo" src="<?= asset_url($imgElementary) ?>" alt="Elementary environment">
  <p style="margin-top:2.5rem"><a class="btn btn-accent" href="/admissions.php">Start an Application</a></p>
</div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
