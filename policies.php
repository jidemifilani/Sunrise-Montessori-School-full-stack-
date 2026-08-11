<?php
$page = 'policies'; $pageTitle = 'School Policies';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/header.php';
?>
<section class="page-hero"><h1>School Policies</h1></section>
<section class="section"><div class="container" style="max-width:820px">
  <p class="section-sub">Our commitments to safety, conduct and fairness — full policy documents are also available on our <a href="/documents.php">Documents page</a></p>

  <h2 id="safeguarding">Safeguarding Policy</h2>
  <p><?= nl2br(esc(pc($pdo, 'policies', 'safeguarding_text'))) ?></p>

  <h2 id="conduct" style="margin-top:2.4rem">Code of Conduct</h2>
  <p><?= nl2br(esc(pc($pdo, 'policies', 'conduct_text'))) ?></p>

  <h2 id="health-safety" style="margin-top:2.4rem">Health &amp; Safety Policy</h2>
  <p><?= nl2br(esc(pc($pdo, 'policies', 'health_safety_text'))) ?></p>

  <h2 id="admissions-policy" style="margin-top:2.4rem">Admissions Policy</h2>
  <p><?= nl2br(esc(pc($pdo, 'policies', 'admissions_policy_text'))) ?></p>

  <h2 id="anti-bullying" style="margin-top:2.4rem">Anti-Bullying Policy</h2>
  <p><?= nl2br(esc(pc($pdo, 'policies', 'anti_bullying_text'))) ?></p>

  <p style="margin-top:2.5rem"><a class="btn btn-accent" href="/documents.php">Download Policy Documents</a></p>
</div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
