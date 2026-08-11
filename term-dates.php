<?php
$page = 'term-dates'; $pageTitle = 'Term Dates';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/header.php';

$terms = $pdo->query("SELECT * FROM term_dates ORDER BY session DESC,
    FIELD(term,'First','Second','Third')")->fetchAll();
$bySession = [];
foreach ($terms as $t) $bySession[$t['session']][] = $t;
?>
<section class="page-hero"><h1>Term Dates</h1></section>
<section class="section"><div class="container" style="max-width:820px">
  <p class="section-sub">Academic session start and end dates, and half-term breaks</p>
  <?php if (!$bySession): ?>
    <p style="text-align:center;color:#888">Term dates aren't published yet — please
      <a href="/contact.php">contact us</a> for the current academic calendar.</p>
  <?php else: ?>
    <?php foreach ($bySession as $session => $sessionTerms): ?>
      <h2 style="margin-top:2.4rem"><?= esc($session) ?></h2>
      <table class="table" style="margin-top:1rem">
        <tr><th>Term</th><th>Starts</th><th>Ends</th><th>Half-Term</th></tr>
        <?php foreach ($sessionTerms as $t): ?>
        <tr>
          <td><?= esc($t['term']) ?> Term</td>
          <td><?= date('j M Y', strtotime($t['start_date'])) ?></td>
          <td><?= date('j M Y', strtotime($t['end_date'])) ?></td>
          <td><?= $t['half_term_date'] ? date('j M Y', strtotime($t['half_term_date'])) : '—' ?></td>
        </tr>
        <?php endforeach; ?>
      </table>
    <?php endforeach; ?>
  <?php endif; ?>
  <p style="text-align:center;margin-top:2.5rem"><a class="btn btn-accent" href="/calendar.php">Subscribe to the Events Calendar</a></p>
</div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
