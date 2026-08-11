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

  <h2 style="margin-top:2.4rem">Montessori vs. Traditional Education</h2>
  <p>A common question from families new to Montessori — here's how the two approaches typically compare.</p>
  <div style="overflow-x:auto">
  <table class="compare-table">
    <tr><th>Aspect</th><th>Montessori</th><th>Traditional Classroom</th></tr>
    <tr><td>Pace of Learning</td><td>Child-led, at each child's own pace</td><td>Teacher-led, whole class moves together</td></tr>
    <tr><td>Classroom Age Range</td><td>Mixed-age, 3-year cycles</td><td>Single age/grade</td></tr>
    <tr><td>Materials</td><td>Hands-on, self-correcting Montessori materials</td><td>Textbooks and worksheets</td></tr>
    <tr><td>Role of the Teacher</td><td>Guide who observes and prepares the environment</td><td>Instructor who directs the lesson</td></tr>
    <tr><td>Assessment</td><td>Ongoing observation of mastery</td><td>Periodic tests and grades</td></tr>
    <tr><td>Work Periods</td><td>Long, uninterrupted work cycles</td><td>Fixed-length class periods</td></tr>
  </table>
  </div>

  <h2 id="clubs" style="margin-top:2.4rem">Clubs &amp; Activities</h2>
  <p><?= nl2br(esc(pc($pdo, 'about', 'clubs_text'))) ?></p>

  <h2 id="policies" style="margin-top:2.4rem">School Policies</h2>
  <p><?= nl2br(esc(pc($pdo, 'about', 'policies_text'))) ?>
     Read our full <a href="/policies.php">School Policies</a> or download copies from our <a href="/documents.php">Documents page</a>.</p>

  <p style="margin-top:2.5rem"><a class="btn btn-accent" href="/leadership.php">Meet Our Leadership Team</a></p>
</div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
