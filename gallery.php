<?php
$page = 'gallery'; $pageTitle = 'Gallery';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/header.php';
$photos = $pdo->query("SELECT * FROM gallery WHERE deleted_at IS NULL ORDER BY uploaded_at DESC")->fetchAll();
?>
<section class="page-hero"><h1>Gallery</h1></section>
<section class="section"><div class="container">
  <?php if (!$photos): ?><p style="text-align:center;color:#888">Photos coming soon.</p><?php endif; ?>
  <div class="gallery-grid" id="galleryGrid">
    <?php foreach ($photos as $p): ?>
      <img src="/<?= esc($p['image_path']) ?>" alt="<?= esc($p['title']) ?>" title="<?= esc($p['title']) ?>" loading="lazy" tabindex="0" role="button" aria-label="View larger: <?= esc($p['title'] ?: 'photo') ?>">
    <?php endforeach; ?>
  </div>
</div></section>

<div class="lightbox" id="lightbox" hidden>
  <button class="lightbox-close" id="lightboxClose" aria-label="Close">&times;</button>
  <button class="lightbox-nav lightbox-prev" id="lightboxPrev" aria-label="Previous photo">&#10094;</button>
  <img id="lightboxImg" src="" alt="">
  <button class="lightbox-nav lightbox-next" id="lightboxNext" aria-label="Next photo">&#10095;</button>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
