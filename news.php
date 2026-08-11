<?php
$page = 'news'; $pageTitle = 'News & Events';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/header.php';

$categories = $pdo->query("SELECT DISTINCT category FROM news WHERE category IS NOT NULL AND category != ''
    AND published_at IS NOT NULL AND deleted_at IS NULL ORDER BY category")->fetchAll(PDO::FETCH_COLUMN);
$activeCategory = $_GET['category'] ?? '';
if ($activeCategory && in_array($activeCategory, $categories, true)) {
    $st = $pdo->prepare("SELECT * FROM news WHERE published_at IS NOT NULL AND deleted_at IS NULL AND category = ? ORDER BY published_at DESC");
    $st->execute([$activeCategory]);
    $news = $st->fetchAll();
} else {
    $activeCategory = '';
    $news = $pdo->query("SELECT * FROM news WHERE published_at IS NOT NULL AND deleted_at IS NULL ORDER BY published_at DESC")->fetchAll();
}
$events = $pdo->query("SELECT * FROM events WHERE event_date >= CURDATE() ORDER BY event_date ASC LIMIT 6")->fetchAll();
?>
<section class="page-hero"><h1>News &amp; Events</h1></section>
<section class="section"><div class="container">
  <h2 class="section-title">School News</h2>
  <?php if ($categories): ?>
  <div style="display:flex;gap:.6rem;flex-wrap:wrap;justify-content:center;margin-bottom:1.5rem">
    <a href="/news.php" class="tab-btn <?= $activeCategory === '' ? 'active' : '' ?>" style="text-decoration:none;display:inline-block">All</a>
    <?php foreach ($categories as $cat): ?>
      <a href="/news.php?category=<?= urlencode($cat) ?>" class="tab-btn <?= $activeCategory === $cat ? 'active' : '' ?>" style="text-decoration:none;display:inline-block"><?= esc($cat) ?></a>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
  <div style="max-width:820px;margin:2rem auto">
  <?php if (!$news): ?><p style="text-align:center;color:#888">No news published yet.</p><?php endif; ?>
  <?php foreach ($news as $n): ?>
    <div class="news-item">
      <h3><a href="/news-view.php?slug=<?= esc($n['slug']) ?>"><?= esc($n['title']) ?></a></h3>
      <small><?= date('j M Y', strtotime($n['published_at'])) ?><?php if ($n['category']): ?> &middot; <?= esc($n['category']) ?><?php endif; ?></small>
      <p><?= esc(mb_substr(strip_tags($n['body']), 0, 160)) ?>&hellip;</p>
    </div>
  <?php endforeach; ?>
  </div>

  <h2 class="section-title" style="margin-top:3rem">Upcoming Events</h2>
  <?php if ($events): ?>
  <p style="text-align:center;margin-bottom:1rem"><a href="/events.php">See all events</a> &middot;
    <a href="/calendar.php">Subscribe to the full events calendar &rarr;</a></p>
  <?php endif; ?>
  <div style="max-width:820px;margin:2rem auto">
  <?php if (!$events): ?><p style="text-align:center;color:#888">No upcoming events.</p><?php endif; ?>
  <?php foreach ($events as $e): ?>
    <div class="news-item">
      <h3><?= esc($e['title']) ?></h3>
      <small><?= date('j M Y', strtotime($e['event_date'])) ?> &middot; <?= esc($e['location']) ?>
        &middot; <a href="/calendar.php?id=<?= $e['id'] ?>">Add to Calendar</a></small>
      <p><?= esc($e['details']) ?></p>
    </div>
  <?php endforeach; ?>
  </div>
</div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
