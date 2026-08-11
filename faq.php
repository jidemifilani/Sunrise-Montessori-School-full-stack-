<?php
$page = 'faq'; $pageTitle = 'Frequently Asked Questions';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/header.php';
$faqs = $pdo->query("SELECT * FROM faqs ORDER BY sort_order, id")->fetchAll();
?>
<section class="page-hero"><h1>Frequently Asked Questions</h1></section>
<section class="section"><div class="container" style="max-width:760px">
  <?php if (!$faqs): ?>
    <p style="text-align:center;color:#888">No FAQs published yet — <a href="/contact.php">contact us</a> with any questions.</p>
  <?php else: ?>
    <?php foreach ($faqs as $f): ?>
      <details class="faq-item">
        <summary><?= esc($f['question']) ?></summary>
        <div class="faq-answer"><?= nl2br(esc($f['answer'])) ?></div>
      </details>
    <?php endforeach; ?>
  <?php endif; ?>
  <p style="text-align:center;margin-top:2.5rem;color:#666">Still have a question?
    <a href="/contact.php">Get in touch</a> or <a href="/tour.php">book a campus tour</a>.</p>
</div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
