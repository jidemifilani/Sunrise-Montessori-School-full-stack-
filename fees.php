<?php
$page = 'fees'; $pageTitle = 'Fee Structure';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/header.php';

$items = $pdo->query("SELECT * FROM fee_items ORDER BY class_level, session DESC,
    FIELD(term,'First','Second','Third'), description")->fetchAll();
$byClass = [];
foreach ($items as $i) $byClass[$i['class_level']][] = $i;
?>
<section class="page-hero"><h1>Fee Structure</h1></section>
<section class="section"><div class="container" style="max-width:860px">
  <p class="section-sub" style="margin-bottom:2.5rem">Indicative fees by class and term. Contact the school office
    for the current session's exact figures and available payment plans.</p>

  <?php if (!$byClass): ?>
    <p style="text-align:center;color:#888">Fee information isn't published yet — please
      <a href="/contact.php">contact us</a> for current rates.</p>
  <?php else: ?>
    <?php foreach ($byClass as $classLevel => $classItems): ?>
      <h2 style="margin-top:2.4rem"><?= esc($classLevel) ?></h2>
      <table class="table" style="margin-top:1rem">
        <tr><th>Session</th><th>Term</th><th>Description</th><th>Amount</th></tr>
        <?php foreach ($classItems as $i): ?>
        <tr><td><?= esc($i['session']) ?></td><td><?= esc($i['term']) ?></td>
          <td><?= esc($i['description']) ?></td><td><?= naira($i['amount']) ?></td></tr>
        <?php endforeach; ?>
      </table>
    <?php endforeach; ?>
  <?php endif; ?>

  <p style="text-align:center;margin-top:2.5rem"><a class="btn btn-accent" href="/admissions.php">Start an Application</a></p>
</div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
