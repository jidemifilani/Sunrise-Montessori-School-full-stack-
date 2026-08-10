<?php
$page = 'about'; $pageTitle = 'About Us';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/header.php';
?>
<section class="page-hero"><h1>About <?= esc(SCHOOL_NAME) ?></h1></section>
<section class="section"><div class="container" style="max-width:860px">

  <h2 id="welcome">Head of School's Welcome</h2>
  <p><?= nl2br(esc(pc($pdo, 'about', 'welcome_text'))) ?></p>

  <h2 id="history" style="margin-top:2.4rem">Our History</h2>
  <p><?= nl2br(esc(pc($pdo, 'about', 'history_text'))) ?></p>

  <h2 id="vision" style="margin-top:2.4rem">Our Vision &amp; Mission</h2>
  <p><?= nl2br(esc(pc($pdo, 'about', 'vision_text'))) ?></p>

  <h2 style="margin-top:2.4rem">The Montessori Method</h2>
  <p><?= nl2br(esc(pc($pdo, 'about', 'method_text'))) ?></p>

  <h2 id="clubs" style="margin-top:2.4rem">Clubs &amp; Activities</h2>
  <p><?= nl2br(esc(pc($pdo, 'about', 'clubs_text'))) ?></p>

  <h2 id="policies" style="margin-top:2.4rem">School Policies</h2>
  <p><?= nl2br(esc(pc($pdo, 'about', 'policies_text'))) ?></p>

  <p style="margin-top:2.5rem"><a class="btn btn-accent" href="/leadership.php">Meet Our Leadership Team</a></p>
</div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
