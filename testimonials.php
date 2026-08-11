<?php
$page = 'testimonials'; $pageTitle = 'Testimonials';
require_once __DIR__ . '/includes/auth.php';

$errors = [];
$old = ['author_name' => '', 'relationship' => '', 'quote' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    if (form_rate_limited($pdo, 'testimonial')) {
        flash("You've submitted this form several times recently. Please wait a few minutes and try again.");
        redirect('/testimonials.php');
    }
    if (!empty($_POST['website'])) {
        flash('Thank you for sharing your experience!');
        redirect('/testimonials.php');
    }

    $old = [
        'author_name' => trim($_POST['author_name'] ?? ''),
        'relationship' => trim($_POST['relationship'] ?? ''),
        'quote' => trim($_POST['quote'] ?? ''),
    ];
    if ($old['author_name'] === '') $errors['author_name'] = 'Please enter your name.';
    if ($old['quote'] === '') $errors['quote'] = 'Please share a few words about your experience.';

    if (!$errors) {
        record_form_submission($pdo, 'testimonial');
        if (!form_token_consume('testimonial', $_POST['form_token'] ?? '')) {
            flash('Thank you for sharing your experience! It will appear here once reviewed.');
            redirect('/testimonials.php');
        }
        $pdo->prepare("INSERT INTO testimonials (author_name, relationship, quote, status) VALUES (?,?,?,'pending')")
            ->execute([$old['author_name'], $old['relationship'], $old['quote']]);
        flash('Thank you for sharing your experience! It will appear here once reviewed.');
        redirect('/testimonials.php');
    }
}
require_once __DIR__ . '/includes/header.php';
$fieldError = function ($field) use ($errors) {
    if (empty($errors[$field])) return '';
    return '<span style="color:#c62828;font-size:.85rem;display:block;margin-top:.25rem">' . esc($errors[$field]) . '</span>';
};
$testimonials = $pdo->query("SELECT * FROM testimonials WHERE status = 'approved' ORDER BY created_at DESC")->fetchAll();
?>
<section class="page-hero"><h1>What Our Families Say</h1></section>
<section class="section"><div class="container">
  <?= flash() ?>
  <p class="section-sub">Real words from our parent community</p>
  <?php if (!$testimonials): ?>
    <p style="text-align:center;color:#888">No testimonials published yet.</p>
  <?php else: ?>
  <div class="cards">
    <?php foreach ($testimonials as $t): ?>
      <div class="testimonial">
        <p>"<?= esc($t['quote']) ?>"</p>
        <strong><?= esc($t['relationship'] ?: $t['author_name']) ?></strong>
      </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div></section>

<section class="section alt"><div class="container" style="max-width:640px">
  <h2 class="section-title" style="font-size:1.6rem">Share Your Experience</h2>
  <p class="section-sub">Submitted testimonials are reviewed by our team before publishing</p>
  <form method="post" style="display:grid;gap:1rem">
    <?= csrf_field() ?>
    <input type="hidden" name="form_token" value="<?= esc(form_token('testimonial')) ?>">
    <div style="position:absolute;left:-9999px" aria-hidden="true">
      <label>Leave this field blank</label>
      <input type="text" name="website" tabindex="-1" autocomplete="off">
    </div>
    <div><label>Your Name *</label><input name="author_name" required value="<?= esc($old['author_name']) ?>">
      <?= $fieldError('author_name') ?></div>
    <div><label>Relationship to School (optional)</label><input name="relationship" placeholder="e.g. Parent, Elementary" value="<?= esc($old['relationship']) ?>"></div>
    <div><label>Your Testimonial *</label><textarea name="quote" rows="4" required><?= esc($old['quote']) ?></textarea>
      <?= $fieldError('quote') ?></div>
    <div><button class="btn btn-accent" type="submit">Submit Testimonial</button></div>
  </form>
</div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
