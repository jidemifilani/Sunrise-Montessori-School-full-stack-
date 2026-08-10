<?php
$page = 'admissions'; $pageTitle = 'Admissions';
require_once __DIR__ . '/includes/auth.php';

$errors = [];
$old = ['child_name' => '', 'dob' => '', 'programme' => '', 'parent_name' => '', 'parent_email' => '', 'parent_phone' => '', 'message' => ''];
$customFields = $pdo->query("SELECT * FROM admission_form_fields ORDER BY sort_order, id")->fetchAll();
$oldCustom = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    if (form_rate_limited($pdo, 'admissions')) {
        flash("You've submitted this form several times recently. Please wait a few minutes and try again.");
        redirect('/admissions.php');
    }

    // Honeypot: real users never see or fill this field.
    if (!empty($_POST['website'])) {
        flash('Thank you! Your application has been received. Our admissions team will contact you shortly.');
        redirect('/admissions.php');
    }

    $old = [
        'child_name' => trim($_POST['child_name'] ?? ''),
        'dob' => trim($_POST['dob'] ?? ''),
        'programme' => trim($_POST['programme'] ?? ''),
        'parent_name' => trim($_POST['parent_name'] ?? ''),
        'parent_email' => trim($_POST['parent_email'] ?? ''),
        'parent_phone' => trim($_POST['parent_phone'] ?? ''),
        'message' => trim($_POST['message'] ?? ''),
    ];
    if ($old['child_name'] === '') $errors['child_name'] = "Please enter the child's full name.";
    if ($old['dob'] === '') $errors['dob'] = 'Please enter a date of birth.';
    if ($old['programme'] === '') $errors['programme'] = 'Please select a programme.';
    if ($old['parent_name'] === '') $errors['parent_name'] = 'Please enter the parent/guardian name.';
    if (!filter_var($old['parent_email'], FILTER_VALIDATE_EMAIL)) $errors['parent_email'] = 'Please enter a valid email address.';
    if ($old['parent_phone'] === '') $errors['parent_phone'] = 'Please enter a phone number.';
    if (empty($_POST['consent'])) $errors['consent'] = 'Please confirm you agree to the privacy policy.';

    foreach ($customFields as $f) {
        $val = trim($_POST['custom'][$f['field_key']] ?? '');
        $oldCustom[$f['field_key']] = $val;
        if ($f['required'] && $val === '') $errors['custom_' . $f['field_key']] = 'This field is required.';
    }

    if (!$errors) {
        record_form_submission($pdo, 'admissions');
        if (!form_token_consume('admissions', $_POST['form_token'] ?? '')) {
            flash('Thank you! Your application has been received. Our admissions team will contact you shortly.');
            redirect('/admissions.php');
        }
        $st = $pdo->prepare("INSERT INTO applications
            (child_name, dob, programme, parent_name, parent_email, parent_phone, message)
            VALUES (?,?,?,?,?,?,?)");
        $st->execute([
            $old['child_name'], $old['dob'], $old['programme'],
            $old['parent_name'], $old['parent_email'], $old['parent_phone'], $old['message']
        ]);
        $applicationId = $pdo->lastInsertId();
        if ($customFields) {
            $cst = $pdo->prepare("INSERT INTO application_field_values (application_id, field_key, value) VALUES (?,?,?)");
            foreach ($customFields as $f) $cst->execute([$applicationId, $f['field_key'], $oldCustom[$f['field_key']]]);
        }
        notify_admin('New Admission Application: ' . $old['child_name'],
            "A new application was submitted.\n\nChild: {$old['child_name']}\nProgramme: {$old['programme']}\nParent: {$old['parent_name']} ({$old['parent_email']}, {$old['parent_phone']})");
        flash('Thank you! Your application has been received. Our admissions team will contact you shortly.');
        redirect('/admissions.php');
    }
}
require_once __DIR__ . '/includes/header.php';
$fieldError = function ($field) use ($errors) {
    if (empty($errors[$field])) return '';
    return '<span style="color:#c62828;font-size:.85rem;display:block;margin-top:.25rem">' . esc($errors[$field]) . '</span>';
};
?>
<section class="page-hero"><h1>Admissions</h1></section>
<section class="section"><div class="container">
  <?= flash() ?>
  <p class="section-sub" style="max-width:700px;margin:0 auto 2.5rem">
    Our admission process is simple: submit the form below, visit the school for an
    observation and meeting, then receive an offer. We admit children year-round,
    subject to availability in each environment.</p>
  <form method="post" class="form-grid">
    <?= csrf_field() ?>
    <input type="hidden" name="form_token" value="<?= esc(form_token('admissions')) ?>">
    <div style="position:absolute;left:-9999px" aria-hidden="true">
      <label>Leave this field blank</label>
      <input type="text" name="website" tabindex="-1" autocomplete="off">
    </div>
    <div><label>Child's Full Name *</label><input name="child_name" required value="<?= esc($old['child_name']) ?>">
      <?= $fieldError('child_name') ?></div>
    <div><label>Date of Birth *</label><input type="date" name="dob" required value="<?= esc($old['dob']) ?>">
      <?= $fieldError('dob') ?></div>
    <div><label>Programme *</label>
      <select name="programme" required>
        <option value="">— Select —</option>
        <?php foreach (['Toddler Community (18mo–3yr)', 'Primary / Casa (3–6yr)', 'Elementary (6–12yr)'] as $opt): ?>
        <option <?= $old['programme'] === $opt ? 'selected' : '' ?>><?= esc($opt) ?></option>
        <?php endforeach; ?>
      </select>
      <?= $fieldError('programme') ?></div>
    <div><label>Parent / Guardian Name *</label><input name="parent_name" required value="<?= esc($old['parent_name']) ?>">
      <?= $fieldError('parent_name') ?></div>
    <div><label>Parent Email *</label><input type="email" name="parent_email" required value="<?= esc($old['parent_email']) ?>">
      <?= $fieldError('parent_email') ?></div>
    <div><label>Parent Phone *</label><input name="parent_phone" required value="<?= esc($old['parent_phone']) ?>">
      <?= $fieldError('parent_phone') ?></div>
    <div class="full"><label>Additional Information</label>
      <textarea name="message" rows="4" placeholder="Anything you'd like us to know about your child"><?= esc($old['message']) ?></textarea></div>
    <?php foreach ($customFields as $f):
      $fk = $f['field_key']; $fv = $oldCustom[$fk] ?? ''; $req = $f['required'] ? 'required' : ''; ?>
    <div class="full">
      <label><?= esc($f['label']) ?><?= $f['required'] ? ' *' : '' ?></label>
      <?php if ($f['field_type'] === 'textarea'): ?>
        <textarea name="custom[<?= esc($fk) ?>]" rows="3" <?= $req ?>><?= esc($fv) ?></textarea>
      <?php elseif ($f['field_type'] === 'select'): ?>
        <select name="custom[<?= esc($fk) ?>]" <?= $req ?>>
          <option value="">— Select —</option>
          <?php foreach (preg_split('/\r?\n/', trim($f['options'] ?? '')) as $opt): if ($opt === '') continue; ?>
            <option <?= $fv === $opt ? 'selected' : '' ?>><?= esc($opt) ?></option>
          <?php endforeach; ?>
        </select>
      <?php elseif ($f['field_type'] === 'checkbox'): ?>
        <label style="font-weight:400;display:flex;gap:.5rem;align-items:center">
          <input type="checkbox" name="custom[<?= esc($fk) ?>]" value="Yes" style="width:auto" <?= $fv === 'Yes' ? 'checked' : '' ?>> Yes
        </label>
      <?php elseif ($f['field_type'] === 'date'): ?>
        <input type="date" name="custom[<?= esc($fk) ?>]" value="<?= esc($fv) ?>" <?= $req ?>>
      <?php else: ?>
        <input name="custom[<?= esc($fk) ?>]" value="<?= esc($fv) ?>" <?= $req ?>>
      <?php endif; ?>
      <?= $fieldError('custom_' . $fk) ?>
    </div>
    <?php endforeach; ?>
    <div class="full">
      <label style="font-weight:400;display:flex;gap:.5rem;align-items:flex-start">
        <input type="checkbox" name="consent" value="1" style="width:auto;margin-top:.2rem" required>
        <span>I agree to the <a href="/privacy.php" target="_blank" rel="noopener">Privacy Policy</a> and consent to
          <?= esc(SCHOOL_NAME) ?> processing this information to handle our application.</span>
      </label>
      <?= $fieldError('consent') ?>
    </div>
    <div class="full"><button class="btn btn-accent" type="submit">Submit Application</button></div>
  </form>
</div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
