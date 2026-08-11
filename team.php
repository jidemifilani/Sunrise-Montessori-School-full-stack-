<?php
$page = 'team'; $pageTitle = 'Meet Our Team';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/header.php';

$initials = function ($name) {
    $parts = preg_split('/\s+/', trim($name));
    $first = mb_substr($parts[0] ?? '', 0, 1);
    $last = count($parts) > 1 ? mb_substr(end($parts), 0, 1) : '';
    return mb_strtoupper($first . $last);
};

$staff = $pdo->query("SELECT sp.*, u.name FROM staff_profiles sp
    JOIN users u ON u.id = sp.user_id
    WHERE sp.show_on_site = 1 AND u.status = 'active'
    ORDER BY sp.sort_order, u.name")->fetchAll();
?>
<section class="page-hero"><h1>Meet Our Team</h1></section>
<section class="section"><div class="container">
  <p class="section-sub">The guides and staff who make up our school community</p>
  <?php if (!$staff): ?>
    <p style="text-align:center;color:#888">Staff profiles aren't published yet — see our
      <a href="/leadership.php">Leadership Team</a> in the meantime.</p>
  <?php else: ?>
  <div class="cards">
    <?php foreach ($staff as $i => $s): ?>
    <div class="card">
      <?php if ($s['photo']): ?>
        <div class="card-img" style="background-image:url('/<?= esc($s['photo']) ?>')"></div>
      <?php else: ?>
        <div class="avatar avatar-<?= ($i % 3) + 1 ?>"><?= esc($initials($s['name'])) ?></div>
      <?php endif; ?>
      <div class="card-body">
        <h3><?= esc($s['name']) ?></h3>
        <p style="color:var(--accent);font-weight:600;font-size:.85rem;text-transform:uppercase;letter-spacing:.05em;margin-bottom:.5rem"><?= esc($s['title']) ?></p>
        <?php if ($s['bio']): ?><p><?= nl2br(esc($s['bio'])) ?></p><?php endif; ?>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
  <p style="text-align:center;margin-top:2.5rem"><a class="btn btn-accent" href="/leadership.php">Meet Our Leadership Team</a></p>
</div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
