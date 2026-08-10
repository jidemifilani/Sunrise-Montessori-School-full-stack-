<?php
$page = 'gallery'; $pageTitle = 'Gallery';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/header.php';
$photos = $pdo->query("SELECT * FROM gallery WHERE deleted_at IS NULL ORDER BY uploaded_at DESC")->fetchAll();
?>
<section class="page-hero"><h1>Gallery</h1></section>
<section class="section"><div class="container">
  <?php if (!$photos): ?><p style="text-align:center;color:#888">Photos coming soon.</p><?php endif; ?>
  <div class="gallery-grid">
    <?php foreach ($photos as $p): ?>
      <img src="/<?= esc($p['image_path']) ?>" alt="<?= esc($p['title']) ?>" title="<?= esc($p['title']) ?>" loading="lazy">
    <?php endforeach; ?>
  </div>
</div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
