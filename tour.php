<?php
$page = 'tour'; $pageTitle = 'Book a Campus Tour';
require_once __DIR__ . '/includes/auth.php';

$errors = [];
$old = ['parent_name' => '', 'email' => '', 'phone' => '', 'preferred_date' => '', 'visitor_count' => '1', 'notes' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    if (form_rate_limited($pdo, 'tour')) {
        flash("You've submitted this form several times recently. Please wait a few minutes and try again.");
        redirect('/tour.php');
    }

    // Honeypot: real users never see or fill this field.
    if (!empty($_POST['website'])) {
        flash('Thank you! We will confirm your tour by email shortly.');
        redirect('/tour.php');
    }

    $old = [
        'parent_name' => trim($_POST['parent_name'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'phone' => trim($_POST['phone'] ?? ''),
        'preferred_date' => $_POST['preferred_date'] ?? '',
        'visitor_count' => trim($_POST['visitor_count'] ?? '1'),
        'notes' => trim($_POST['notes'] ?? ''),
    ];
    if ($old['parent_name'] === '') $errors['parent_name'] = 'Please enter your name.';
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Please enter a valid email address.';
    if ($old['phone'] === '') $errors['phone'] = 'Please enter a phone number.';
    if ($old['preferred_date'] === '' || strtotime($old['preferred_date']) < strtotime('today')) {
        $errors['preferred_date'] = 'Please choose a valid future date.';
    }
    if (empty($_POST['consent'])) $errors['consent'] = 'Please confirm you agree to the privacy policy.';

    if (!$errors) {
        record_form_submission($pdo, 'tour');
        if (!form_token_consume('tour', $_POST['form_token'] ?? '')) {
            flash('Thank you! We will confirm your tour by email shortly.');
            redirect('/tour.php');
        }
        $st = $pdo->prepare("INSERT INTO tour_requests (parent_name, email, phone, preferred_date, visitor_count, notes) VALUES (?,?,?,?,?,?)");
        $st->execute([$old['parent_name'], $old['email'], $old['phone'], $old['preferred_date'],
            max(1, (int)$old['visitor_count']), $old['notes']]);
        notify_admin('New Campus Tour Request: ' . $old['parent_name'],
            "A campus tour was requested.\n\nName: {$old['parent_name']}\nEmail: {$old['email']}\nPhone: {$old['phone']}\n"
            . "Preferred date: {$old['preferred_date']}\nVisitors: {$old['visitor_count']}\n\n{$old['notes']}");
        flash('Thank you! We will confirm your tour by email shortly.');
        redirect('/tour.php');
    }
}
require_once __DIR__ . '/includes/header.php';
$fieldError = function ($field) use ($errors) {
    if (empty($errors[$field])) return '';
    return '<span style="color:#c62828;font-size:.85rem;display:block;margin-top:.25rem">' . esc($errors[$field]) . '</span>';
};
?>
<section class="page-hero"><h1>Book a Campus Tour</h1></section>
<section class="section"><div class="container">
  <?= flash() ?>
  <p class="section-sub" style="max-width:700px;margin:0 auto 2.5rem">
    Nothing beats seeing a Montessori classroom in session. Tell us when suits you and our
    admissions team will confirm a time to show you around.</p>
  <form method="post" class="form-grid" style="max-width:640px;margin:0 auto">
    <?= csrf_field() ?>
    <input type="hidden" name="form_token" value="<?= esc(form_token('tour')) ?>">
    <div style="position:absolute;left:-9999px" aria-hidden="true">
      <label>Leave this field blank</label>
      <input type="text" name="website" tabindex="-1" autocomplete="off">
    </div>
    <div><label>Your Name *</label><input name="parent_name" required value="<?= esc($old['parent_name']) ?>">
      <?= $fieldError('parent_name') ?></div>
    <div><label>Email *</label><input type="email" name="email" required value="<?= esc($old['email']) ?>">
      <?= $fieldError('email') ?></div>
    <div><label>Phone *</label><input name="phone" required value="<?= esc($old['phone']) ?>">
      <?= $fieldError('phone') ?></div>
    <div><label>Preferred Date *</label><input type="date" name="preferred_date" required value="<?= esc($old['preferred_date']) ?>" min="<?= date('Y-m-d') ?>">
      <?= $fieldError('preferred_date') ?></div>
    <div class="full"><label>Number of Visitors</label><input type="number" name="visitor_count" min="1" max="10" value="<?= esc($old['visitor_count']) ?>"></div>
    <div class="full"><label>Anything else we should know?</label>
      <textarea name="notes" rows="3"><?= esc($old['notes']) ?></textarea></div>
    <div class="full">
      <label style="font-weight:400;display:flex;gap:.5rem;align-items:flex-start">
        <input type="checkbox" name="consent" value="1" style="width:auto;margin-top:.2rem" required>
        <span>I agree to the <a href="/privacy.php" target="_blank" rel="noopener">Privacy Policy</a> and consent to
          <?= esc(SCHOOL_NAME) ?> processing this information to arrange my visit.</span>
      </label>
      <?= $fieldError('consent') ?>
    </div>
    <div class="full"><button class="btn btn-accent" type="submit">Request a Tour</button></div>
  </form>
</div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
