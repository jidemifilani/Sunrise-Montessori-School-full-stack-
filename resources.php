<?php
$page = 'resources'; $pageTitle = 'Parent Resources';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/header.php';

$resources = $pdo->query("SELECT * FROM parent_resources ORDER BY sort_order, title")->fetchAll();
?>
<section class="page-hero"><h1>Parent Resources</h1></section>
<section class="section"><div class="container" style="max-width:820px">
  <p class="section-sub">Montessori-at-home ideas and articles curated for our families</p>
  <?php if (!$resources): ?>
    <p style="text-align:center;color:#888">No resources published yet — check back soon.</p>
  <?php else: ?>
  <div class="cards">
    <?php foreach ($resources as $r): ?>
      <div class="card"><div class="card-body">
        <h3><?= esc($r['title']) ?></h3>
        <?php if ($r['description']): ?><p><?= nl2br(esc($r['description'])) ?></p><?php endif; ?>
        <?php if ($r['url']): ?><p style="margin-top:.8rem"><a href="<?= esc($r['url']) ?>" target="_blank" rel="noopener">Read more &rarr;</a></p><?php endif; ?>
      </div></div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
