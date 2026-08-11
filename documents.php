<?php
$page = 'about'; $pageTitle = 'Documents & Policies';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/header.php';
$documents = $pdo->query("SELECT * FROM documents ORDER BY title")->fetchAll();
?>
<section class="page-hero"><h1>Documents &amp; Policies</h1></section>
<section class="section"><div class="container" style="max-width:760px">
  <p class="section-sub" style="margin-bottom:2rem">Policies, handbooks and forms available to download</p>
  <?php if (!$documents): ?>
    <p style="text-align:center;color:#888">No documents published yet — contact the school office for policy documents.</p>
  <?php else: ?>
  <div class="panel">
    <table class="table">
      <tr><th>Document</th><th></th></tr>
      <?php foreach ($documents as $d): ?>
      <tr><td><?= esc($d['title']) ?></td>
        <td><a class="btn btn-accent" style="padding:.4rem 1rem" href="/<?= esc($d['file_path']) ?>" target="_blank">Download PDF</a></td></tr>
      <?php endforeach; ?>
    </table>
  </div>
  <?php endif; ?>
</div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
