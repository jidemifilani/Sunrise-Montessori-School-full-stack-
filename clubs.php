<?php
$page = 'clubs'; $pageTitle = 'Clubs & Activities';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/header.php';

$clubs = $pdo->query("SELECT * FROM clubs WHERE active = 1 ORDER BY name")->fetchAll();
?>
<section class="page-hero"><h1>Clubs &amp; Activities</h1></section>
<section class="section"><div class="container">
  <p class="section-sub" style="max-width:700px;margin:0 auto 2.5rem">
    Beyond the classroom, children explore their interests through our clubs — each led by
    a member of staff who posts photos and updates from what the club has been up to.</p>

  <?php if (!$clubs): ?>
    <p style="text-align:center;color:#888">No clubs published yet — check back soon.</p>
  <?php else: ?>
  <div class="cards">
    <?php foreach ($clubs as $c): ?>
      <div class="card">
        <?php if ($c['photo']): ?>
          <div class="card-img" style="background-image:url('/<?= esc($c['photo']) ?>')"></div>
        <?php else: ?>
          <div class="card-img" style="display:flex;align-items:center;justify-content:center;font-size:2.6rem;background:linear-gradient(135deg,var(--primary),var(--dark))">🎨</div>
        <?php endif; ?>
        <div class="card-body">
          <h3><?= esc($c['name']) ?></h3>
          <p><?= esc(mb_substr($c['description'] ?? '', 0, 140)) ?><?= mb_strlen($c['description'] ?? '') > 140 ? '…' : '' ?></p>
          <p style="margin-top:1rem"><a class="btn btn-accent" style="padding:.5rem 1.2rem" href="/club-view.php?slug=<?= esc($c['slug']) ?>">View Club</a></p>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
