<?php
$page = 'search'; $pageTitle = 'Search';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/header.php';

$q = trim($_GET['q'] ?? '');
$news = $events = $gallery = [];

if (mb_strlen($q) >= 2) {
    $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $q) . '%';

    $st = $pdo->prepare("SELECT * FROM news WHERE published_at IS NOT NULL AND deleted_at IS NULL
        AND (title LIKE ? OR body LIKE ?) ORDER BY published_at DESC LIMIT 20");
    $st->execute([$like, $like]);
    $news = $st->fetchAll();

    $st = $pdo->prepare("SELECT * FROM events WHERE title LIKE ? OR details LIKE ? ORDER BY event_date DESC LIMIT 20");
    $st->execute([$like, $like]);
    $events = $st->fetchAll();

    $st = $pdo->prepare("SELECT * FROM gallery WHERE deleted_at IS NULL AND title LIKE ? ORDER BY uploaded_at DESC LIMIT 20");
    $st->execute([$like]);
    $gallery = $st->fetchAll();
}
$total = count($news) + count($events) + count($gallery);
?>
<section class="page-hero"><h1>Search</h1></section>
<section class="section"><div class="container" style="max-width:820px">
  <form method="get" class="form-grid" style="grid-template-columns:1fr auto;margin-bottom:2.5rem">
    <div><input name="q" value="<?= esc($q) ?>" placeholder="Search news, events, gallery&hellip;" autofocus></div>
    <div><button class="btn btn-accent">Search</button></div>
  </form>

  <?php if (mb_strlen($q) < 2): ?>
    <p style="text-align:center;color:#888">Type at least 2 characters to search.</p>
  <?php elseif (!$total): ?>
    <p style="text-align:center;color:#888">No results for "<?= esc($q) ?>".</p>
  <?php else: ?>

    <?php if ($news): ?>
      <h2 class="section-title" style="font-size:1.4rem;text-align:left">News</h2>
      <?php foreach ($news as $n): ?>
        <div class="news-item">
          <h3><a href="/news-view.php?slug=<?= esc($n['slug']) ?>"><?= esc($n['title']) ?></a></h3>
          <small><?= date('j M Y', strtotime($n['published_at'])) ?></small>
          <p><?= esc(mb_substr(strip_tags($n['body']), 0, 160)) ?>&hellip;</p>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>

    <?php if ($events): ?>
      <h2 class="section-title" style="font-size:1.4rem;text-align:left;margin-top:2rem">Events</h2>
      <?php foreach ($events as $e): ?>
        <div class="news-item">
          <h3><?= esc($e['title']) ?></h3>
          <small><?= date('j M Y', strtotime($e['event_date'])) ?> &middot; <?= esc($e['location']) ?></small>
          <p><?= esc($e['details']) ?></p>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>

    <?php if ($gallery): ?>
      <h2 class="section-title" style="font-size:1.4rem;text-align:left;margin-top:2rem">Gallery</h2>
      <div class="gallery-grid">
        <?php foreach ($gallery as $g): ?>
          <a href="/gallery.php"><img src="/<?= esc($g['image_path']) ?>" alt="<?= esc($g['title'] ?: 'Gallery photo') ?>"></a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

  <?php endif; ?>
</div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
