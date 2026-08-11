<?php
$page = 'events'; $pageTitle = 'Events Calendar';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/header.php';

$events = $pdo->query("SELECT * FROM events WHERE event_date >= CURDATE() ORDER BY event_date ASC")->fetchAll();
$past = $pdo->query("SELECT * FROM events WHERE event_date < CURDATE() ORDER BY event_date DESC LIMIT 10")->fetchAll();

$byMonth = [];
foreach ($events as $e) $byMonth[date('F Y', strtotime($e['event_date']))][] = $e;
?>
<section class="page-hero"><h1>Events Calendar</h1></section>
<section class="section"><div class="container" style="max-width:820px">
  <p class="section-sub">Upcoming events at <?= esc(SCHOOL_NAME) ?></p>
  <p style="text-align:center;margin-bottom:2.5rem">
    <a class="btn btn-accent" href="/calendar.php">Subscribe to the Full Calendar (.ics)</a></p>

  <?php if (!$events): ?>
    <p style="text-align:center;color:#888">No upcoming events scheduled right now — please check back soon.</p>
  <?php else: ?>
    <?php foreach ($byMonth as $month => $monthEvents): ?>
      <h2 style="margin-top:2.4rem"><?= esc($month) ?></h2>
      <?php foreach ($monthEvents as $e): ?>
        <div class="news-item" style="display:flex;justify-content:space-between;align-items:center;gap:1rem;flex-wrap:wrap">
          <div>
            <h3><?= esc($e['title']) ?></h3>
            <small><?= date('l, j M Y', strtotime($e['event_date'])) ?><?php if ($e['location']): ?> &middot; <?= esc($e['location']) ?><?php endif; ?></small>
            <?php if ($e['details']): ?><p style="margin-top:.5rem;color:#555"><?= nl2br(esc($e['details'])) ?></p><?php endif; ?>
          </div>
          <a class="btn btn-outline" style="color:var(--primary);border-color:var(--primary);flex-shrink:0" href="/calendar.php?id=<?= (int)$e['id'] ?>">Add to Calendar</a>
        </div>
      <?php endforeach; ?>
    <?php endforeach; ?>
  <?php endif; ?>

  <?php if ($past): ?>
    <h2 style="margin-top:3rem;color:#888">Recently Past</h2>
    <?php foreach ($past as $e): ?>
      <div class="news-item" style="opacity:.7">
        <h3><?= esc($e['title']) ?></h3>
        <small><?= date('j M Y', strtotime($e['event_date'])) ?><?php if ($e['location']): ?> &middot; <?= esc($e['location']) ?><?php endif; ?></small>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
