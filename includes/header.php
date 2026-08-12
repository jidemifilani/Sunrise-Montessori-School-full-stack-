<?php
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Direct access not permitted.');
}
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/helpers.php';
$page = $page ?? '';
$ogDescription = $ogDescription ?? SCHOOL_TAGLINE;
$ogImage = $ogImage ?? (site_base_url() . '/assets/img/hero.jpg');
$pageUrl = current_url();
$siteAlert = null;
try { $siteAlert = $pdo->query("SELECT * FROM site_alerts WHERE active = 1 ORDER BY created_at DESC LIMIT 1")->fetch(); }
catch (Exception $e) {}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= esc($pageTitle ?? SCHOOL_NAME) ?> | <?= esc(SCHOOL_NAME) ?></title>
<meta name="description" content="<?= esc($ogDescription) ?>">
<link rel="canonical" href="<?= esc($pageUrl) ?>">
<meta property="og:type" content="website">
<meta property="og:site_name" content="<?= esc(SCHOOL_NAME) ?>">
<meta property="og:title" content="<?= esc($pageTitle ?? SCHOOL_NAME) ?>">
<meta property="og:description" content="<?= esc($ogDescription) ?>">
<meta property="og:url" content="<?= esc($pageUrl) ?>">
<meta property="og:image" content="<?= esc($ogImage) ?>">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?= esc($pageTitle ?? SCHOOL_NAME) ?>">
<meta name="twitter:description" content="<?= esc($ogDescription) ?>">
<meta name="twitter:image" content="<?= esc($ogImage) ?>">
<link rel="stylesheet" href="<?= asset_url('assets/css/fonts.css') ?>">
<link rel="stylesheet" href="<?= asset_url('assets/css/style.css') ?>">
<link rel="manifest" href="/manifest.php">
<meta name="theme-color" content="<?= site_color($pdo, 'primary') ?>">
<style>
:root{
  --primary: <?= site_color($pdo, 'primary') ?>;
  --accent:  <?= site_color($pdo, 'accent') ?>;
  --dark:    <?= site_color($pdo, 'dark') ?>;
}
</style>
<script type="application/ld+json"><?= json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'EducationalOrganization',
    'name' => SCHOOL_NAME,
    'description' => SCHOOL_TAGLINE,
    'url' => site_base_url() . '/index.php',
    'logo' => site_base_url() . '/' . site_logo($pdo),
    'email' => SCHOOL_EMAIL,
    'telephone' => SCHOOL_PHONE,
    'address' => [
        '@type' => 'PostalAddress',
        'streetAddress' => SCHOOL_ADDRESS,
    ],
], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
</head>
<body>
<a href="#main-content" class="skip-link">Skip to main content</a>
<header class="site-header" id="siteHeader">
  <?php if ($siteAlert): ?>
  <div class="site-alert site-alert-<?= esc($siteAlert['level']) ?>" id="siteAlert" data-alert-id="<?= (int)$siteAlert['id'] ?>">
    <div class="container site-alert-inner">
      <span><?= esc($siteAlert['message']) ?></span>
      <button type="button" id="siteAlertDismiss" aria-label="Dismiss alert">&times;</button>
    </div>
  </div>
  <?php endif; ?>
  <div class="container nav-wrap">
    <a class="brand" href="/index.php">
      <img src="/<?= esc(site_logo($pdo)) ?>" alt="<?= esc(SCHOOL_NAME) ?> logo"
           onerror="this.style.display='none'">
      <span><?= esc(SCHOOL_NAME) ?></span>
    </a>
    <nav class="main-nav" id="mainNav">
      <a href="/index.php" class="<?= $page==='home'?'active':'' ?>">Home</a>

      <div class="dropdown">
        <a href="/about.php" class="drop-toggle <?= $page==='about'?'active':'' ?>">Information &#9662;</a>
        <div class="dropdown-menu">
          <a href="/about.php#welcome">Head of School's Welcome</a>
          <a href="/about.php">About Us</a>
          <a href="/about.php#history">Our History</a>
          <a href="/about.php#vision">Our Vision</a>
          <a href="/policies.php">School Policies</a>
          <a href="/leadership.php">Leadership Team</a>
          <a href="/team.php">Meet Our Team</a>
          <a href="/term-dates.php">Term Dates</a>
          <a href="/uniform.php">Uniform &amp; Supplies</a>
          <a href="/resources.php">Parent Resources</a>
          <a href="/faq.php">FAQs</a>
          <a href="/campus-map.php">Campus Map</a>
        </div>
      </div>

      <div class="dropdown">
        <a href="/programmes.php" class="drop-toggle <?= $page==='programmes'?'active':'' ?>">Year Groups &#9662;</a>
        <div class="dropdown-menu">
          <a href="/programmes.php#toddler">Toddler Community (18mo&ndash;3yr)</a>
          <a href="/programmes.php#primary">Primary &mdash; Casa (3&ndash;6yr)</a>
          <a href="/programmes.php#elementary">Elementary (6&ndash;12yr)</a>
        </div>
      </div>

      <div class="dropdown">
        <a href="/tour.php" class="drop-toggle <?= $page==='admissions'?'active':'' ?>">Admissions &#9662;</a>
        <div class="dropdown-menu">
          <a href="/admission-process.php">Admission Process</a>
          <a href="/tour.php">Book a Campus Tour</a>
          <a href="/fees.php">Fee Structure</a>
          <a href="/fee-calculator.php">Fee Calculator</a>
          <a href="/prospectus.php" target="_blank">Download Prospectus</a>
          <a href="/careers.php">Careers</a>
        </div>
      </div>

      <div class="dropdown">
        <a href="/news.php" class="drop-toggle <?= $page==='news'?'active':'' ?>">News &amp; Media &#9662;</a>
        <div class="dropdown-menu">
          <a href="/news.php">News &amp; Events</a>
          <a href="/events.php">Events Calendar</a>
          <a href="/gallery.php">Gallery</a>
          <a href="/clubs.php">Clubs &amp; Activities</a>
          <a href="/testimonials.php">Testimonials</a>
        </div>
      </div>

      <a href="/contact.php" class="<?= $page==='contact'?'active':'' ?>">Contact Us</a>
      <a href="/search.php" class="<?= $page==='search'?'active':'' ?>" aria-label="Search">&#128269;</a>
      <a href="/login.php">Portal</a>
      <a href="/admissions.php" class="btn btn-accent nav-cta">Apply Now</a>
    </nav>
    <button class="nav-toggle" id="navToggle" aria-label="Menu">&#9776;</button>
  </div>
</header>
<main id="main-content">
