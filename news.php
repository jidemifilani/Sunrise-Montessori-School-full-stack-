<?php
$page = 'news'; $pageTitle = 'News & Events';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/header.php';
$news = $pdo->query("SELECT * FROM news WHERE published_at IS NOT NULL AND deleted_at IS NULL ORDER BY published_at DESC")->fetchAll();
$events = $pdo->query("SELECT * FROM events WHERE event_date >= CURDATE() ORDER BY event_date ASC LIMIT 6")->fetchAll();
?>
<section class="page-hero"><h1>News &amp; Events</h1></section>
<section class="section"><div class="container">
  <h2 class="section-title">School News</h2>
  <div style="max-width:820px;margin:2rem auto">
  <?php if (!$news): ?><p style="text-align:center;color:#888">No news published yet.</p><?php endif; ?>
  <?php foreach ($news as $n): ?>
    <div class="news-item">
      <h3><a href="/news-view.php?slug=<?= esc($n['slug']) ?>"><?= esc($n['title']) ?></a></h3>
      <small><?= date('j M Y', strtotime($n['published_at'])) ?></small>
      <p><?= esc(mb_substr(strip_tags($n['body']), 0, 160)) ?>&hellip;</p>
    </div>
  <?php endforeach; ?>
  </div>

  <h2 class="section-title" style="margin-top:3rem">Upcoming Events</h2>
  <div style="max-width:820px;margin:2rem auto">
  <?php if (!$events): ?><p style="text-align:center;color:#888">No upcoming events.</p><?php endif; ?>
  <?php foreach ($events as $e): ?>
    <div class="news-item">
      <h3><?= esc($e['title']) ?></h3>
      <small><?= date('j M Y', strtotime($e['event_date'])) ?> &middot; <?= esc($e['location']) ?></small>
      <p><?= esc($e['details']) ?></p>
    </div>
  <?php endforeach; ?>
  </div>
</div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
