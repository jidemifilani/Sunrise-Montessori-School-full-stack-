<?php
require_role('parent');
$u = current_user();
$ppage = $ppage ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Parent Portal — <?= esc($pageTitle ?? 'Dashboard') ?></title>
<link rel="stylesheet" href="<?= asset_url('assets/css/fonts.css') ?>">
<link rel="stylesheet" href="<?= asset_url('assets/css/style.css') ?>">
<style>:root{--primary:<?= site_color($pdo, 'primary') ?>;--accent:<?= site_color($pdo, 'accent') ?>;--dark:<?= site_color($pdo, 'dark') ?>;}</style>
</head>
<body>
<a href="#main-content" class="skip-link">Skip to main content</a>
<div class="dash">
  <aside class="sidebar">
    <div class="sidebar-brand">
      <img src="/<?= esc(site_logo($pdo)) ?>" alt="" onerror="this.style.display='none'">
      <h2><?= esc(SCHOOL_NAME) ?><br><small style="font-weight:400;color:#aaa">Parent Portal</small></h2>
    </div>
    <a class="<?= $ppage==='dash'?'active':'' ?>" href="/portal/index.php">Dashboard</a>
    <a class="<?= $ppage==='results'?'active':'' ?>" href="/portal/results.php">Results</a>
    <a class="<?= $ppage==='attendance'?'active':'' ?>" href="/portal/attendance.php">Attendance</a>
    <a class="<?= $ppage==='curriculum'?'active':'' ?>" href="/portal/curriculum.php">Curriculum Progress</a>
    <a class="<?= $ppage==='classlog'?'active':'' ?>" href="/portal/class-log.php">Class Updates</a>
    <a class="<?= $ppage==='fees'?'active':'' ?>" href="/portal/fees.php">Fees &amp; Payments</a>
    <a class="<?= $ppage==='ann'?'active':'' ?>" href="/portal/announcements.php">Announcements</a>
    <a class="<?= $ppage==='privacy'?'active':'' ?>" href="/portal/privacy-requests.php">Privacy Requests</a>
    <a href="/2fa-setup.php">Account Security</a>
    <a href="/logout.php" style="margin-top:1rem;color:#e57373">Log Out (<?= esc($u['name']) ?>)</a>
  </aside>
  <main class="dash-main" id="main-content">
    <?= flash() ?>
