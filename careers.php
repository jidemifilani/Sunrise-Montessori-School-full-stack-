<?php
$page = 'careers'; $pageTitle = 'Careers';
require_once __DIR__ . '/includes/auth.php';

$errors = [];
$old = ['applicant_name' => '', 'email' => '', 'phone' => '', 'cover_note' => ''];
$appliedJobId = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $jobId = (int)($_POST['job_id'] ?? 0);
    $appliedJobId = $jobId;

    if (form_rate_limited($pdo, 'career_apply')) {
        flash("You've submitted this form several times recently. Please wait a few minutes and try again.");
        redirect('/careers.php');
    }
    if (!empty($_POST['website'])) {
        flash('Thank you! Your application has been received.');
        redirect('/careers.php');
    }

    $st = $pdo->prepare("SELECT id, deadline FROM job_postings WHERE id = ? AND active = 1");
    $st->execute([$jobId]);
    $jobRow = $st->fetch();
    if (!$jobRow || ($jobRow['deadline'] && strtotime($jobRow['deadline']) < strtotime('today'))) {
        flash('That vacancy is no longer accepting applications.');
        redirect('/careers.php');
    }

    $old = [
        'applicant_name' => trim($_POST['applicant_name'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'phone' => trim($_POST['phone'] ?? ''),
        'cover_note' => trim($_POST['cover_note'] ?? ''),
    ];
    if ($old['applicant_name'] === '') $errors['applicant_name'] = 'Please enter your name.';
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Please enter a valid email address.';
    if ($old['phone'] === '') $errors['phone'] = 'Please enter a phone number.';

    $resumePath = null;
    if (!empty($_FILES['resume']['tmp_name'])) {
        $mime = mime_content_type($_FILES['resume']['tmp_name']);
        if ($mime !== 'application/pdf' || $_FILES['resume']['size'] > 5 * 1024 * 1024) {
            $errors['resume'] = 'Résumé must be a PDF up to 5 MB.';
        } else {
            $resumePath = 'uploads/' . bin2hex(random_bytes(8)) . '.pdf';
        }
    }

    if (!$errors) {
        record_form_submission($pdo, 'career_apply');
        if (!form_token_consume('career_apply_' . $jobId, $_POST['form_token'] ?? '')) {
            flash('Thank you! Your application has been received.');
            redirect('/careers.php');
        }
        if ($resumePath) move_uploaded_file($_FILES['resume']['tmp_name'], __DIR__ . '/' . $resumePath);
        $pdo->prepare("INSERT INTO job_applications (job_id, applicant_name, email, phone, cover_note, resume_path) VALUES (?,?,?,?,?,?)")
            ->execute([$jobId, $old['applicant_name'], $old['email'], $old['phone'], $old['cover_note'], $resumePath]);
        notify_admin('New Job Application: ' . $old['applicant_name'],
            "A job application was submitted.\n\nName: {$old['applicant_name']}\nEmail: {$old['email']}\nPhone: {$old['phone']}\n\n{$old['cover_note']}");
        flash('Thank you! Your application has been received.');
        redirect('/careers.php');
    }
}
require_once __DIR__ . '/includes/header.php';
$fieldError = function ($field) use ($errors) {
    if (empty($errors[$field])) return '';
    return '<span style="color:#c62828;font-size:.85rem;display:block;margin-top:.25rem">' . esc($errors[$field]) . '</span>';
};
$jobs = $pdo->query("SELECT * FROM job_postings WHERE active = 1 ORDER BY posted_at DESC")->fetchAll();
?>
<section class="page-hero"><h1>Careers</h1></section>
<section class="section"><div class="container" style="max-width:820px">
  <?= flash() ?>
  <p class="section-sub">Join a community of educators passionate about authentic Montessori practice</p>
  <?php if (!$jobs): ?>
    <p style="text-align:center;color:#888">No vacancies open right now — check back soon, or send a speculative
      CV via our <a href="/contact.php">Contact page</a>.</p>
  <?php else: ?>
    <?php foreach ($jobs as $job):
      $deadlinePassed = $job['deadline'] && strtotime($job['deadline']) < strtotime('today');
      $requirements = text_lines($job['requirements']);
      $responsibilities = text_lines($job['responsibilities'] ?? ''); ?>
    <details class="faq-item" <?= $appliedJobId === (int)$job['id'] && $errors ? 'open' : '' ?>>
      <summary><span><?= esc($job['title']) ?> &mdash; <?= esc(ucwords(str_replace('-', ' ', $job['employment_type']))) ?><?php if ($job['department']): ?> &middot; <?= esc($job['department']) ?><?php endif; ?></span></summary>
      <div class="faq-answer">
        <p style="color:#888;font-size:.85rem;margin-bottom:.8rem">
          <?php if ($job['location']): ?>📍 <?= esc($job['location']) ?><?php endif; ?>
          <?php if ($job['location'] && $job['deadline']): ?> &middot; <?php endif; ?>
          <?php if ($job['deadline']): ?>
            <?= $deadlinePassed ? 'Applications closed ' . date('j M Y', strtotime($job['deadline'])) : 'Apply by ' . date('j M Y', strtotime($job['deadline'])) ?>
          <?php endif; ?>
        </p>
        <p><?= nl2br(esc($job['description'])) ?></p>

        <?php if ($requirements): ?>
          <h4 style="margin-top:1.2rem;font-size:.95rem;color:var(--primary)">Requirements</h4>
          <ul style="margin:.5rem 0 0 1.2rem">
            <?php foreach ($requirements as $req): ?><li><?= esc($req) ?></li><?php endforeach; ?>
          </ul>
        <?php endif; ?>

        <?php if ($responsibilities): ?>
          <h4 style="margin-top:1.2rem;font-size:.95rem;color:var(--primary)">Responsibilities</h4>
          <ul style="margin:.5rem 0 0 1.2rem">
            <?php foreach ($responsibilities as $resp): ?><li><?= esc($resp) ?></li><?php endforeach; ?>
          </ul>
        <?php endif; ?>

        <?php if ($deadlinePassed): ?>
          <p style="margin-top:1.4rem;color:#888">The application window for this role has closed.</p>
        <?php else: ?>
        <form method="post" enctype="multipart/form-data" style="display:grid;gap:1rem;margin-top:1.4rem;max-width:520px">
          <?= csrf_field() ?>
          <input type="hidden" name="job_id" value="<?= (int)$job['id'] ?>">
          <input type="hidden" name="form_token" value="<?= esc(form_token('career_apply_' . $job['id'])) ?>">
          <div style="position:absolute;left:-9999px" aria-hidden="true">
            <label>Leave this field blank</label>
            <input type="text" name="website" tabindex="-1" autocomplete="off">
          </div>
          <div><label>Your Name *</label><input name="applicant_name" required
            value="<?= $appliedJobId === (int)$job['id'] ? esc($old['applicant_name']) : '' ?>">
            <?= $appliedJobId === (int)$job['id'] ? $fieldError('applicant_name') : '' ?></div>
          <div><label>Email *</label><input type="email" name="email" required
            value="<?= $appliedJobId === (int)$job['id'] ? esc($old['email']) : '' ?>">
            <?= $appliedJobId === (int)$job['id'] ? $fieldError('email') : '' ?></div>
          <div><label>Phone *</label><input name="phone" required
            value="<?= $appliedJobId === (int)$job['id'] ? esc($old['phone']) : '' ?>">
            <?= $appliedJobId === (int)$job['id'] ? $fieldError('phone') : '' ?></div>
          <div><label>Cover Note</label><textarea name="cover_note" rows="3"><?= $appliedJobId === (int)$job['id'] ? esc($old['cover_note']) : '' ?></textarea></div>
          <div><label>Résumé (PDF, up to 5 MB)</label><input type="file" name="resume" accept="application/pdf">
            <?= $appliedJobId === (int)$job['id'] ? $fieldError('resume') : '' ?></div>
          <div><button class="btn btn-accent" type="submit">Apply for This Role</button></div>
        </form>
        <?php endif; ?>
      </div>
    </details>
    <?php endforeach; ?>
  <?php endif; ?>
</div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
