<?php
$page = 'admission-process'; $pageTitle = 'Admission Process';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/header.php';

$steps = [
    ['title' => 'Enquire', 'time' => 'Day 1', 'desc' => 'Reach out via our Contact form or phone with any initial questions about programmes, fees or availability.', 'link' => '/contact.php', 'linkLabel' => 'Contact Us'],
    ['title' => 'Book a Campus Tour', 'time' => 'Within 1 week', 'desc' => 'Visit and observe a Montessori classroom in session — the best way to understand what makes our approach different.', 'link' => '/tour.php', 'linkLabel' => 'Book a Tour'],
    ['title' => 'Submit an Application', 'time' => 'Within 2 weeks', 'desc' => 'Complete the online admissions form with your child and family details.', 'link' => '/admissions.php', 'linkLabel' => 'Start an Application'],
    ['title' => 'Observation Visit', 'time' => '1–2 weeks after applying', 'desc' => "A relaxed, age-appropriate observation lets our guides get to know your child in a classroom setting."],
    ['title' => 'Offer & Enrollment', 'time' => 'Within 1 week of observation', 'desc' => 'Subject to availability, we confirm a place and send enrollment paperwork and fee details.', 'link' => '/fees.php', 'linkLabel' => 'View Fee Structure'],
    ['title' => 'Welcome to the School', 'time' => 'Before term begins', 'desc' => 'A settling-in visit and orientation session prepare your child (and you!) for their first day.', 'link' => '/term-dates.php', 'linkLabel' => 'See Term Dates'],
];
?>
<section class="page-hero"><h1>Admission Process</h1></section>
<section class="section"><div class="container" style="max-width:820px">
  <p class="section-sub">From first enquiry to your child's first day — here's what to expect</p>
  <ol style="list-style:none;counter-reset:step">
    <?php foreach ($steps as $i => $s): ?>
    <li style="counter-increment:step;display:flex;gap:1.4rem;margin-bottom:2.2rem;align-items:flex-start">
      <div style="flex-shrink:0;width:48px;height:48px;border-radius:50%;background:var(--primary);color:#fff;
        display:flex;align-items:center;justify-content:center;font-family:'Playfair Display',serif;font-size:1.3rem;font-weight:700"><?= $i + 1 ?></div>
      <div>
        <h3 style="margin-bottom:.2rem"><?= esc($s['title']) ?></h3>
        <small style="color:var(--accent);font-weight:600;text-transform:uppercase;letter-spacing:.04em"><?= esc($s['time']) ?></small>
        <p style="margin-top:.5rem"><?= esc($s['desc']) ?></p>
        <?php if (!empty($s['link'])): ?>
          <p style="margin-top:.6rem"><a href="<?= esc($s['link']) ?>">&rarr; <?= esc($s['linkLabel']) ?></a></p>
        <?php endif; ?>
      </div>
    </li>
    <?php endforeach; ?>
  </ol>
  <p style="text-align:center;margin-top:1rem"><a class="btn btn-accent" href="/admissions.php">Start Your Application</a></p>
</div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
