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
    <div>
      <h4>Newsletter</h4>
      <p style="color:#cfcfcf;font-size:.88rem;margin-bottom:.8rem">School news, straight to your inbox.</p>
      <form method="post" action="/newsletter-subscribe.php" style="display:flex;gap:.5rem">
        <?= csrf_field() ?>
        <input type="hidden" name="redirect_to" value="<?= esc($_SERVER['REQUEST_URI'] ?? '/index.php') ?>">
        <input type="email" name="email" placeholder="you@example.com" required style="min-width:0;flex:1">
        <button class="btn btn-accent" style="padding:.6rem 1rem;flex-shrink:0">Join</button>
      </form>
    </div>
  </div>
  <div class="footer-bottom">
    &copy; <?= date('Y') ?> <?= esc(SCHOOL_NAME) ?>. All rights reserved.
  </div>
</footer>
<div class="cookie-banner" id="cookieBanner" hidden>
  <p>We use one essential cookie to keep you signed in — no tracking or advertising cookies.
    <a href="/privacy.php">Privacy Policy</a></p>
  <button id="cookieDismiss" class="btn btn-accent">Got it</button>
</div>
<?php $whatsappNumber = preg_replace('/\D+/', '', SCHOOL_PHONE); ?>
<?php if ($whatsappNumber): ?>
<a class="whatsapp-fab" href="https://wa.me/<?= esc($whatsappNumber) ?>" target="_blank" rel="noopener" aria-label="Chat with us on WhatsApp">
  <svg viewBox="0 0 24 24" width="28" height="28" fill="#fff" aria-hidden="true"><path d="M17.5 14.4c-.3-.1-1.6-.8-1.9-.9-.2-.1-.4-.1-.6.1-.2.3-.7.9-.8 1-.1.2-.3.2-.6.1-.3-.1-1.2-.5-2.3-1.5-.9-.8-1.4-1.7-1.6-2-.1-.3 0-.4.1-.6l.4-.5c.1-.1.2-.3.2-.4.1-.2 0-.3 0-.4-.1-.1-.6-1.5-.8-2-.2-.5-.4-.4-.6-.4h-.5c-.2 0-.4.1-.6.3-.2.3-.8.8-.8 1.9s.8 2.2.9 2.4c.1.2 1.6 2.4 3.8 3.4.5.2 1 .4 1.3.5.5.2 1 .1 1.4.1.4-.1 1.3-.5 1.5-1 .2-.5.2-.9.1-1l-.1-.1zM12 2a10 10 0 0 0-8.6 15L2 22l5.1-1.3A10 10 0 1 0 12 2zm0 18.2c-1.6 0-3.1-.4-4.5-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2z"/></svg>
</a>
<?php endif; ?>
<button id="backToTop" class="back-to-top" aria-label="Back to top" hidden>&#8593;</button>

<?php if (($page ?? '') !== 'admissions'): ?>
<div class="sticky-cta" id="stickyCta" hidden>
  <span>Ready to join <?= esc(SCHOOL_NAME) ?>?</span>
  <a class="btn btn-accent" href="/admissions.php">Apply Now</a>
  <button type="button" id="stickyCtaDismiss" aria-label="Dismiss">&times;</button>
</div>
<?php endif; ?>

<div class="a11y-toolbar">
  <button id="a11yToggle" class="a11y-toggle" aria-label="Accessibility options" aria-expanded="false">A</button>
  <div class="a11y-panel" id="a11yPanel" hidden>
    <p style="font-weight:600;margin-bottom:.6rem;font-size:.85rem">Accessibility</p>
    <div class="a11y-row">
      <span>Text Size</span>
      <div>
        <button type="button" id="a11yFontDown" aria-label="Decrease text size">A&minus;</button>
        <button type="button" id="a11yFontUp" aria-label="Increase text size">A+</button>
      </div>
    </div>
    <div class="a11y-row">
      <span>High Contrast</span>
      <button type="button" id="a11yContrast" aria-pressed="false">Toggle</button>
    </div>
    <button type="button" id="a11yReset" style="margin-top:.6rem;width:100%">Reset</button>
  </div>
</div>
<script src="<?= asset_url('assets/js/main.js') ?>"></script>
</body>
</html>
