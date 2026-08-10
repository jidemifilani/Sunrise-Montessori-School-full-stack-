<?php
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Direct access not permitted.');
}
?>
</main>
<footer class="site-footer">
  <div class="container footer-grid">
    <div>
      <h3><?= esc(SCHOOL_NAME) ?></h3>
      <p><?= esc(SCHOOL_TAGLINE) ?></p>
      <p><?= esc(SCHOOL_ADDRESS) ?><br>
         <?= esc(SCHOOL_PHONE) ?><br>
         <a href="mailto:<?= esc(SCHOOL_EMAIL) ?>"><?= esc(SCHOOL_EMAIL) ?></a></p>
    </div>
    <div>
      <h4>Quick Links</h4>
      <a href="/admissions.php">Apply for Admission</a>
      <a href="/programmes.php">Our Programmes</a>
      <a href="/news.php">News &amp; Events</a>
      <a href="/login.php">Parent Portal</a>
      <a href="/privacy.php">Privacy Policy</a>
    </div>
    <?php $socials = ['Facebook' => SOCIAL_FACEBOOK, 'Instagram' => SOCIAL_INSTAGRAM, 'LinkedIn' => SOCIAL_LINKEDIN];
          $socials = array_filter($socials, fn($url) => $url && $url !== '#'); ?>
    <?php if ($socials): ?>
    <div>
      <h4>Follow Us</h4>
      <?php foreach ($socials as $label => $url): ?>
      <a href="<?= esc($url) ?>"><?= esc($label) ?></a>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
  <div class="footer-bottom">
    &copy; <?= date('Y') ?> <?= esc(SCHOOL_NAME) ?>. All rights reserved.
  </div>
</footer>
<script src="<?= asset_url('assets/js/main.js') ?>"></script>
</body>
</html>
