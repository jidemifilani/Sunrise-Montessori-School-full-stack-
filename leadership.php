<?php
$page = 'about'; $pageTitle = 'Leadership Team';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/header.php';

$initials = function ($name) {
    $parts = preg_split('/\s+/', trim($name));
    $first = mb_substr($parts[0] ?? '', 0, 1);
    $last = count($parts) > 1 ? mb_substr(end($parts), 0, 1) : '';
    return mb_strtoupper($first . $last);
};
$leaders = [1, 2, 3];
?>
<section class="page-hero"><h1>Senior Leadership Team</h1></section>
<section class="section"><div class="container">
  <p class="section-sub"><?= esc(pc($pdo, 'leadership', 'intro_text')) ?></p>
  <div class="cards">
    <?php foreach ($leaders as $i):
      $name = pc($pdo, 'leadership', "leader{$i}_name");
      $title = pc($pdo, 'leadership', "leader{$i}_title");
      $bio = pc($pdo, 'leadership', "leader{$i}_bio"); ?>
    <div class="card"><div class="avatar avatar-<?= $i ?>"><?= esc($initials($name)) ?></div>
      <div class="card-body"><h3><?= esc($name) ?></h3>
        <p style="color:var(--accent);font-weight:600;font-size:.85rem;text-transform:uppercase;letter-spacing:.05em;margin-bottom:.5rem"><?= esc($title) ?></p>
        <p><?= nl2br(esc($bio)) ?></p></div></div>
    <?php endforeach; ?>
  </div>
  <p style="text-align:center;margin-top:2rem;color:#888;font-size:.9rem">
    These are illustrative placeholder profiles — replace with your real staff names, photos and bios via
    <a href="/admin/pages.php?page=leadership">Admin &rarr; Site Content</a>.</p>
</div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
