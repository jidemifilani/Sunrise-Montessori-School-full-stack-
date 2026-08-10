<?php
$page = 'privacy'; $pageTitle = 'Privacy Policy';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/header.php';
?>
<section class="page-hero"><h1>Privacy Policy</h1></section>
<section class="section"><div class="container" style="max-width:860px">

  <p style="background:#fff8e1;border:1px solid #ffe082;border-radius:6px;padding:1rem 1.2rem;color:#8d6e00;margin-bottom:2.4rem">
    <strong>Template notice:</strong> this is a starting-point privacy policy, not legal advice.
    Have it reviewed against your local data-protection law (e.g. Nigeria's NDPA) and your
    actual practices before publishing.</p>

  <h2>What We Collect</h2>
  <p>Through this website and parent portal we collect: (1) enquiry and admissions form
     details you submit — names, contact details, and information about a prospective child;
     (2) enrolled-student records entered by school staff — attendance, academic results,
     curriculum progress, and fee/invoice history; (3) parent portal account details — name,
     email, and login activity; and (4) basic technical data such as IP address, used only for
     security (e.g. rate-limiting and abuse prevention), never for tracking or advertising.</p>

  <h2 style="margin-top:2.4rem">How We Use It</h2>
  <p>We use this information to operate the school: to respond to enquiries and admissions
     applications, to maintain each enrolled child's records, to communicate with parents about
     attendance, academic progress and school updates, and to process fee payments. We do not
     sell or rent personal data, and we do not use it for advertising.</p>

  <h2 style="margin-top:2.4rem">Who We Share It With</h2>
  <p>Fee payments are processed by <strong>Paystack</strong>, a third-party payment processor —
     we never see or store your card details ourselves. We do not share student or family data
     with any other third party except where required by law or with your explicit consent.</p>

  <h2 style="margin-top:2.4rem">Data Retention</h2>
  <p>Enquiry and declined-application records are retained for a limited period and then
     deleted. Enrolled-student academic and attendance records are retained for the duration of
     enrolment and for a reasonable period afterward for reference purposes, consistent with
     applicable record-keeping requirements.</p>

  <h2 style="margin-top:2.4rem">Your Rights</h2>
  <p>Parents/guardians may request a copy of the personal data we hold about their child or
     themselves, request corrections, or request deletion where we are not otherwise required to
     retain it. To make a request, contact us at
     <a href="mailto:<?= esc(SCHOOL_EMAIL) ?>"><?= esc(SCHOOL_EMAIL) ?></a>.</p>

  <h2 style="margin-top:2.4rem">Cookies</h2>
  <p>We use a single essential session cookie to keep you logged in to the parent portal or
     admin area. It is not used for tracking or advertising, and no third-party analytics or
     advertising cookies are set by this site.</p>

  <h2 style="margin-top:2.4rem">Contact</h2>
  <p><?= esc(SCHOOL_NAME) ?><br><?= esc(SCHOOL_ADDRESS) ?><br>
     <a href="mailto:<?= esc(SCHOOL_EMAIL) ?>"><?= esc(SCHOOL_EMAIL) ?></a> &middot; <?= esc(SCHOOL_PHONE) ?></p>

</div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
