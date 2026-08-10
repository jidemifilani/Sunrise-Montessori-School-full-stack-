<?php
$page = 'programmes'; $pageTitle = 'Programmes';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/header.php';
?>
<section class="page-hero"><h1>Our Programmes</h1></section>
<section class="section"><div class="container" style="max-width:860px">
  <h2 id="toddler">Toddler Community <small style="color:var(--accent)">(18 months – 3 years)</small></h2>
  <p><?= nl2br(esc(pc($pdo, 'programmes', 'toddler_text'))) ?></p>
  <img class="programme-photo" src="<?= asset_url('assets/img/programme-toddler.jpg') ?>" alt="Toddler Community environment">
  <h2 id="primary" style="margin-top:2.4rem">Primary — Casa dei Bambini <small style="color:var(--accent)">(3 – 6 years)</small></h2>
  <p><?= nl2br(esc(pc($pdo, 'programmes', 'primary_text'))) ?></p>
  <img class="programme-photo" src="<?= asset_url('assets/img/programme-primary.jpg') ?>" alt="Primary Casa dei Bambini environment">
  <h2 id="elementary" style="margin-top:2.4rem">Elementary <small style="color:var(--accent)">(6 – 12 years)</small></h2>
  <p><?= nl2br(esc(pc($pdo, 'programmes', 'elementary_text'))) ?></p>
  <img class="programme-photo" src="<?= asset_url('assets/img/programme-elementary.jpg') ?>" alt="Elementary environment">
  <p style="margin-top:2.5rem"><a class="btn btn-accent" href="/admissions.php">Start an Application</a></p>
</div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
