<?php
$page = 'uniform'; $pageTitle = 'Uniform & Supplies';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/header.php';

$items = $pdo->query("SELECT * FROM uniform_items ORDER BY class_level, category, sort_order, item")->fetchAll();
$byClass = [];
foreach ($items as $i) $byClass[$i['class_level']][$i['category']][] = $i;
?>
<section class="page-hero"><h1>Uniform &amp; Supplies</h1></section>
<section class="section"><div class="container" style="max-width:820px">
  <p class="section-sub no-print">What to bring, by class — this list is printable for packing day</p>
  <?php if (!$byClass): ?>
    <p style="text-align:center;color:#888">The uniform &amp; supplies list isn't published yet — please
      <a href="/contact.php">contact us</a> for current requirements.</p>
  <?php else: ?>
    <p class="no-print" style="text-align:center;margin-bottom:2rem">
      <button class="btn btn-accent" onclick="window.print()" type="button">Print This List</button></p>
    <?php foreach ($byClass as $classLevel => $categories): ?>
      <h2 style="margin-top:2.4rem"><?= esc($classLevel) ?></h2>
      <?php foreach ($categories as $category => $catItems): ?>
        <h3 style="margin-top:1.2rem;font-size:1.05rem;color:var(--accent);text-transform:uppercase;letter-spacing:.04em"><?= esc(ucfirst($category)) ?></h3>
        <ul style="margin-top:.5rem;padding-left:1.4rem">
          <?php foreach ($catItems as $item): ?>
            <li style="margin-bottom:.4rem"><?= esc($item['item']) ?>
              <?php if ($item['notes']): ?><span style="color:#888"> — <?= esc($item['notes']) ?></span><?php endif; ?></li>
          <?php endforeach; ?>
        </ul>
      <?php endforeach; ?>
    <?php endforeach; ?>
  <?php endif; ?>
</div></section>
<style media="print">.no-print{display:none}.site-header,.site-footer,.whatsapp-fab,.back-to-top,.site-alert{display:none!important}</style>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
