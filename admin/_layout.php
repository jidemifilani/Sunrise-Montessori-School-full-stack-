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
<style>:root{--primary:<?= site_color($pdo, 'primary') ?>;--accent:<?= site_color($pdo, 'accent') ?>;--dark:<?= site_color($pdo, 'dark') ?>;}</style>
</head>
<body>
<a href="#main-content" class="skip-link">Skip to main content</a>
<div class="dash">
  <aside class="sidebar">
    <div class="sidebar-brand">
      <img src="/<?= esc(site_logo($pdo)) ?>" alt="" onerror="this.style.display='none'">
      <h2><?= esc(SCHOOL_NAME) ?><br><small style="font-weight:400;color:#aaa">Admin CMS</small></h2>
    </div>
    <?php
    nav_a('/admin/index.php','Dashboard','dash',$apage);
    if ($u['role'] === 'admin') nav_a('/admin/applications.php','Applications','apps',$apage);
    if ($u['role'] === 'admin') nav_a('/admin/admission-fields.php','Admission Form Fields','admfields',$apage);
    nav_a('/admin/enquiries.php','Enquiries','enq',$apage);
    if ($u['role'] === 'admin') nav_a('/admin/tour-requests.php','Tour Requests','tourrequests',$apage);
    if ($u['role'] === 'admin') nav_a('/admin/faqs.php','FAQs','faqs',$apage);
    if ($u['role'] === 'admin') nav_a('/admin/newsletter.php','Newsletter','newsletter',$apage);
    if ($u['role'] === 'admin') nav_a('/admin/news.php','News','news',$apage);
    if ($u['role'] === 'admin') nav_a('/admin/events.php','Events','events',$apage);
    if ($u['role'] === 'admin') nav_a('/admin/gallery.php','Gallery','gallery',$apage);
    if ($u['role'] === 'admin') nav_a('/admin/clubs.php','Clubs','clubs',$apage);
    nav_a('/admin/club-activities.php','Club Activities','clubactivities',$apage);
    if ($u['role'] === 'admin') nav_a('/admin/club-teachers.php','Club Teachers','clubteachers',$apage);
    if ($u['role'] === 'admin') nav_a('/admin/announcements.php','Announcements','ann',$apage);
    if ($u['role'] === 'admin') nav_a('/admin/testimonials.php','Testimonials','testimonials',$apage);
    if ($u['role'] === 'admin') nav_a('/admin/site-alerts.php','Site Alert Banner','sitealerts',$apage);
    if ($u['role'] === 'admin') nav_a('/admin/staff-directory.php','Staff Directory','staffdirectory',$apage);
    if ($u['role'] === 'admin') nav_a('/admin/careers.php','Careers','careers',$apage);
    if ($u['role'] === 'admin') nav_a('/admin/job-applications.php','Job Applications','careers',$apage);
    if ($u['role'] === 'admin') nav_a('/admin/term-dates.php','Term Dates','termdates',$apage);
    if ($u['role'] === 'admin') nav_a('/admin/uniform-items.php','Uniform & Supplies','uniformitems',$apage);
    if ($u['role'] === 'admin') nav_a('/admin/resources.php','Parent Resources','resources',$apage);
    if ($u['role'] === 'admin') nav_a('/admin/class-capacity.php','Class Capacity','classcapacity',$apage);
    if ($u['role'] === 'admin') nav_a('/admin/classes.php','Classes','classes',$apage);
    nav_a('/admin/students.php','Students & Parents','students',$apage);
    nav_a('/admin/results.php','Results Entry','results',$apage);
    nav_a('/admin/skills-entry.php','Skills &amp; Remarks','skillsentry',$apage);
    if ($u['role'] === 'admin') nav_a('/admin/grade-scale.php','Grading Scale','gradescale',$apage);
    if ($u['role'] === 'admin') nav_a('/admin/skill-categories.php','Skill Categories','skillcats',$apage);
    if ($u['role'] === 'admin') nav_a('/admin/report-settings.php','Report Card Designer','reportsettings',$apage);
    nav_a('/admin/attendance.php','Attendance','attendance',$apage);
    nav_a('/admin/curriculum.php','Curriculum','curriculum',$apage);
    nav_a('/admin/class-log.php','Class Activity Log','classlog',$apage);
    if ($u['role'] === 'admin') nav_a('/admin/fees.php','Fees & Invoices','fees',$apage);
    if ($u['role'] === 'admin') nav_a('/admin/class-teachers.php','Class Teachers','teachers',$apage);
    if ($u['role'] === 'admin') nav_a('/admin/pages.php','Site Content','pages',$apage);
    if ($u['role'] === 'admin') nav_a('/admin/site-settings.php','Site Settings','sitesettings',$apage);
    if ($u['role'] === 'admin') nav_a('/admin/documents.php','Documents','documents',$apage);
    if ($u['role'] === 'admin') nav_a('/admin/data-requests.php','Privacy Requests','datarequests',$apage);
    ?>
    <a href="/2fa-setup.php">Account Security</a>
    <a href="/logout.php" style="margin-top:1rem;color:#e57373">Log Out (<?= esc($u['name']) ?>)</a>
  </aside>
  <main class="dash-main" id="main-content">
    <?= flash() ?>
