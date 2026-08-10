<?php
// Shared admin layout top. Include AFTER auth + data logic. Sets up sidebar.
require_role('admin','staff');
$u = current_user();
$apage = $apage ?? '';
function nav_a($href, $label, $key, $apage) {
    $cls = $key === $apage ? 'active' : '';
    echo "<a class=\"$cls\" href=\"$href\">$label</a>";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Admin — <?= esc($pageTitle ?? 'Dashboard') ?></title>
<link rel="stylesheet" href="<?= asset_url('assets/css/fonts.css') ?>">
<link rel="stylesheet" href="<?= asset_url('assets/css/style.css') ?>">
<style>:root{--primary:<?= COLOR_PRIMARY ?>;--accent:<?= COLOR_ACCENT ?>;--dark:<?= COLOR_DARK ?>;}</style>
</head>
<body>
<a href="#main-content" class="skip-link">Skip to main content</a>
<div class="dash">
  <aside class="sidebar">
    <div class="sidebar-brand">
      <img src="/<?= esc(SCHOOL_LOGO) ?>" alt="" onerror="this.style.display='none'">
      <h2><?= esc(SCHOOL_NAME) ?><br><small style="font-weight:400;color:#aaa">Admin CMS</small></h2>
    </div>
    <?php
    nav_a('/admin/index.php','Dashboard','dash',$apage);
    nav_a('/admin/applications.php','Applications','apps',$apage);
    if ($u['role'] === 'admin') nav_a('/admin/admission-fields.php','Admission Form Fields','admfields',$apage);
    nav_a('/admin/enquiries.php','Enquiries','enq',$apage);
    nav_a('/admin/news.php','News','news',$apage);
    nav_a('/admin/events.php','Events','events',$apage);
    nav_a('/admin/gallery.php','Gallery','gallery',$apage);
    if ($u['role'] === 'admin') nav_a('/admin/clubs.php','Clubs','clubs',$apage);
    nav_a('/admin/club-activities.php','Club Activities','clubactivities',$apage);
    if ($u['role'] === 'admin') nav_a('/admin/club-teachers.php','Club Teachers','clubteachers',$apage);
    nav_a('/admin/announcements.php','Announcements','ann',$apage);
    if ($u['role'] === 'admin') nav_a('/admin/classes.php','Classes','classes',$apage);
    nav_a('/admin/students.php','Students & Parents','students',$apage);
    nav_a('/admin/results.php','Results Entry','results',$apage);
    nav_a('/admin/attendance.php','Attendance','attendance',$apage);
    nav_a('/admin/curriculum.php','Curriculum','curriculum',$apage);
    nav_a('/admin/class-log.php','Class Activity Log','classlog',$apage);
    nav_a('/admin/fees.php','Fees & Invoices','fees',$apage);
    if ($u['role'] === 'admin') nav_a('/admin/class-teachers.php','Class Teachers','teachers',$apage);
    if ($u['role'] === 'admin') nav_a('/admin/pages.php','Site Content','pages',$apage);
    ?>
    <a href="/2fa-setup.php">Account Security</a>
    <a href="/logout.php" style="margin-top:1rem;color:#e57373">Log Out (<?= esc($u['name']) ?>)</a>
  </aside>
  <main class="dash-main" id="main-content">
    <?= flash() ?>
