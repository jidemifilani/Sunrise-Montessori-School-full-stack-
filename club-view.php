<?php
$page = 'clubs';
require_once __DIR__ . '/includes/auth.php';
$st = $pdo->prepare("SELECT * FROM clubs WHERE slug = ? AND active = 1");
$st->execute([$_GET['slug'] ?? '']);
$club = $st->fetch();
if (!$club) { http_response_code(404); exit('Club not found.'); }

$pageTitle = $club['name'];
$ogDescription = $club['description'] ? mb_substr($club['description'], 0, 200) : null;
if ($club['photo']) $ogImage = site_base_url() . '/' . $club['photo'];
require_once __DIR__ . '/includes/header.php';

$activities = $pdo->prepare("SELECT * FROM club_activities WHERE club_id = ? ORDER BY posted_at DESC, id DESC");
$activities->execute([$club['id']]);
$activities = $activities->fetchAll();
?>
<section class="page-hero"><h1><?= esc($club['name']) ?></h1></section>
<section class="section"><div class="container" style="max-width:900px">
  <?php if ($club['photo']): ?>
    <img src="/<?= esc($club['photo']) ?>" alt="<?= esc($club['name']) ?>" style="width:100%;max-height:360px;object-fit:cover;border-radius:10px;box-shadow:0 8px 28px rgba(0,0,0,.1);margin-bottom:2rem">
  <?php endif; ?>
  <?php if ($club['description']): ?><p style="font-size:1.1rem;color:#444"><?= nl2br(esc($club['description'])) ?></p><?php endif; ?>
  <p style="margin-top:1.5rem"><a href="/clubs.php">&larr; All Clubs</a></p>
</div></section>

<section class="section alt"><div class="container">
  <h2 class="section-title">Club Activities</h2>
  <p class="section-sub">What <?= esc($club['name']) ?> has been up to</p>
  <?php if (!$activities): ?>
    <p style="text-align:center;color:#888">No activities posted yet — check back soon.</p>
  <?php else: ?>
  <div class="activity-feed">
    <?php foreach ($activities as $a): ?>
      <div class="activity-card">
        <?php if ($a['media_type'] === 'image' && $a['media_path']): ?>
          <img src="/<?= esc($a['media_path']) ?>" alt="<?= esc($a['title']) ?>" class="activity-media">
        <?php elseif ($a['media_type'] === 'video_url' && $a['media_url']): ?>
          <div class="activity-video">
            <iframe src="<?= esc($a['media_url']) ?>" title="<?= esc($a['title']) ?>"
              allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
              allowfullscreen loading="lazy"></iframe>
          </div>
        <?php endif; ?>
        <div class="activity-body">
          <h3><?= esc($a['title']) ?></h3>
          <small style="color:#999"><?= date('j M Y', strtotime($a['posted_at'])) ?></small>
          <?php if ($a['details']): ?><p style="margin-top:.6rem"><?= nl2br(esc($a['details'])) ?></p><?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
