<?php
$page = 'contact'; $pageTitle = 'Contact Us';
require_once __DIR__ . '/includes/auth.php';

$errors = [];
$old = ['name' => '', 'email' => '', 'phone' => '', 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    if (form_rate_limited($pdo, 'contact')) {
        flash("You've submitted this form several times recently. Please wait a few minutes and try again.");
        redirect('/contact.php');
    }

    // Honeypot: real users never see or fill this field.
    if (!empty($_POST['website'])) {
        flash('Message sent! We will get back to you soon.');
        redirect('/contact.php');
    }

    $old = [
        'name' => trim($_POST['name'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'phone' => trim($_POST['phone'] ?? ''),
        'message' => trim($_POST['message'] ?? ''),
    ];
    if ($old['name'] === '') $errors['name'] = 'Please enter your name.';
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Please enter a valid email address.';
    if ($old['message'] === '') $errors['message'] = 'Please enter a message.';
    if (empty($_POST['consent'])) $errors['consent'] = 'Please confirm you agree to the privacy policy.';

    if (!$errors) {
        record_form_submission($pdo, 'contact');
        if (!form_token_consume('contact', $_POST['form_token'] ?? '')) {
            flash('Message sent! We will get back to you soon.');
            redirect('/contact.php');
        }
        $st = $pdo->prepare("INSERT INTO enquiries (name,email,phone,message) VALUES (?,?,?,?)");
        $st->execute([$old['name'], $old['email'], $old['phone'], $old['message']]);
        notify_admin('New Website Enquiry from ' . $old['name'],
            "From: {$old['name']} ({$old['email']}, {$old['phone']})\n\n{$old['message']}");
        flash('Message sent! We will get back to you soon.');
        redirect('/contact.php');
    }
}
require_once __DIR__ . '/includes/header.php';
?>
<section class="page-hero"><h1>Contact Us</h1></section>
<section class="section"><div class="container">
  <?= flash() ?>
  <p class="section-sub" style="max-width:700px;margin:0 auto 2.5rem"><?= nl2br(esc(pc($pdo, 'contact', 'intro_text'))) ?></p>
  <div class="cards" style="margin-bottom:3rem">
    <div class="card"><div class="card-body"><h3>Address</h3><p><?= esc(SCHOOL_ADDRESS) ?></p></div></div>
    <div class="card"><div class="card-body"><h3>Phone</h3><p><?= esc(SCHOOL_PHONE) ?></p></div></div>
    <div class="card"><div class="card-body"><h3>Email</h3><p><?= esc(SCHOOL_EMAIL) ?></p></div></div>
  </div>

  <div class="map-embed">
    <iframe src="https://www.google.com/maps?q=<?= urlencode(SCHOOL_ADDRESS) ?>&output=embed"
      title="<?= esc(SCHOOL_NAME) ?> location" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
  </div>

  <h2 class="section-title" style="margin-top:3rem">Send an Enquiry</h2>
  <form method="post" class="form-grid" style="margin-top:2rem">
    <?= csrf_field() ?>
    <input type="hidden" name="form_token" value="<?= esc(form_token('contact')) ?>">
    <div style="position:absolute;left:-9999px" aria-hidden="true">
      <label>Leave this field blank</label>
      <input type="text" name="website" tabindex="-1" autocomplete="off">
    </div>
    <div><label>Your Name *</label><input name="name" required value="<?= esc($old['name']) ?>">
      <?php if (!empty($errors['name'])): ?><span style="color:#c62828;font-size:.85rem;display:block;margin-top:.25rem"><?= esc($errors['name']) ?></span><?php endif; ?></div>
    <div><label>Email *</label><input type="email" name="email" required value="<?= esc($old['email']) ?>">
      <?php if (!empty($errors['email'])): ?><span style="color:#c62828;font-size:.85rem;display:block;margin-top:.25rem"><?= esc($errors['email']) ?></span><?php endif; ?></div>
    <div class="full"><label>Phone</label><input name="phone" value="<?= esc($old['phone']) ?>"></div>
    <div class="full"><label>Message *</label><textarea name="message" rows="5" required><?= esc($old['message']) ?></textarea>
      <?php if (!empty($errors['message'])): ?><span style="color:#c62828;font-size:.85rem;display:block;margin-top:.25rem"><?= esc($errors['message']) ?></span><?php endif; ?></div>
    <div class="full">
      <label style="font-weight:400;display:flex;gap:.5rem;align-items:flex-start">
        <input type="checkbox" name="consent" value="1" style="width:auto;margin-top:.2rem" required>
        <span>I agree to the <a href="/privacy.php" target="_blank" rel="noopener">Privacy Policy</a> and consent to
          <?= esc(SCHOOL_NAME) ?> processing this information to respond to my enquiry.</span>
      </label>
      <?php if (!empty($errors['consent'])): ?><span style="color:#c62828;font-size:.85rem;display:block;margin-top:.25rem"><?= esc($errors['consent']) ?></span><?php endif; ?>
    </div>
    <div class="full"><button class="btn btn-accent">Send Message</button></div>
  </form>
</div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
