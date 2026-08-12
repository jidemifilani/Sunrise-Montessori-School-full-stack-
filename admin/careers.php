<?php
require_once __DIR__ . '/../includes/auth.php';
$apage = 'careers'; $pageTitle = 'Careers';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        $title = trim($_POST['title'] ?? '');
        $type = $_POST['employment_type'] ?? 'full-time';
        $description = trim($_POST['description'] ?? '');
        $requirements = trim($_POST['requirements'] ?? '');
        $responsibilities = trim($_POST['responsibilities'] ?? '');
        $deadline = $_POST['deadline'] ?: null;
        if ($title === '' || $description === '' || $requirements === '' || !in_array($type, ['full-time','part-time','contract'], true)) {
            flash('Please enter a title, description and at least one requirement.');
        } elseif ($deadline && strtotime($deadline) < strtotime('today')) {
            flash('The application deadline cannot be in the past.');
        } else {
            $pdo->prepare("INSERT INTO job_postings (title, department, location, employment_type, deadline, description, requirements, responsibilities, active) VALUES (?,?,?,?,?,?,?,?,1)")
                ->execute([$title, trim($_POST['department'] ?? ''), trim($_POST['location'] ?? ''), $type, $deadline, $description, $requirements, $responsibilities ?: null]);
            flash('Vacancy posted.');
        }
    } elseif ($action === 'toggle') {
        $pdo->prepare("UPDATE job_postings SET active = IF(active=1,0,1) WHERE id = ?")->execute([(int)($_POST['id'] ?? 0)]);
        flash('Vacancy updated.');
    } elseif ($action === 'delete') {
        $pdo->prepare("DELETE FROM job_postings WHERE id = ?")->execute([(int)($_POST['id'] ?? 0)]);
        flash('Vacancy and its applications removed.');
    }
    redirect('/admin/careers.php');
}

$jobs = $pdo->query("SELECT jp.*, (SELECT COUNT(*) FROM job_applications ja WHERE ja.job_id = jp.id) app_count
    FROM job_postings jp ORDER BY jp.posted_at DESC")->fetchAll();
require __DIR__ . '/_layout.php';
?>
<h1 style="margin-bottom:1.5rem">Careers</h1>
<p style="color:#888;margin-bottom:1.5rem">Active vacancies appear on the public <a href="/careers.php" target="_blank">Careers page</a>.
  Applications are reviewed in <a href="/admin/job-applications.php">Job Applications</a>.</p>

<div class="panel">
  <h3>Post a Vacancy</h3>
  <form method="post" style="display:grid;gap:1rem;margin-top:1rem;max-width:640px">
    <?= csrf_field() ?><input type="hidden" name="action" value="add">
    <div><label>Job Title</label><input name="title" placeholder="e.g. Primary Guide" required></div>
    <div style="display:grid;gap:1rem;grid-template-columns:1fr 1fr">
      <div><label>Department (optional)</label><input name="department" placeholder="e.g. Primary"></div>
      <div><label>Location (optional)</label><input name="location" placeholder="e.g. Abuja Campus"></div>
    </div>
    <div style="display:grid;gap:1rem;grid-template-columns:1fr 1fr">
      <div><label>Employment Type</label><select name="employment_type">
        <option value="full-time">Full-time</option><option value="part-time">Part-time</option><option value="contract">Contract</option>
      </select></div>
      <div><label>Application Deadline (optional)</label><input type="date" name="deadline" min="<?= date('Y-m-d') ?>"></div>
    </div>
    <div><label>Description</label><textarea name="description" rows="4" required placeholder="A short overview of the role"></textarea></div>
    <div><label>Requirements *</label><textarea name="requirements" rows="4" required
      placeholder="One requirement per line, e.g.&#10;Montessori diploma (AMI/AMS) or equivalent&#10;2+ years classroom experience&#10;First Aid certification"></textarea>
      <small style="color:#888">One requirement per line — shown to applicants as a checklist.</small></div>
    <div><label>Responsibilities (optional)</label><textarea name="responsibilities" rows="4"
      placeholder="One responsibility per line, e.g.&#10;Plan and lead daily Montessori work cycles&#10;Track and report on student progress"></textarea>
      <small style="color:#888">One responsibility per line — leave blank to omit this section.</small></div>
    <div><button class="btn btn-accent">Post Vacancy</button></div>
  </form>
</div>

<div class="panel"><h3>All Vacancies</h3><table class="table">
<tr><th>Title</th><th>Type</th><th>Deadline</th><th>Applications</th><th>Status</th><th>Action</th></tr>
<?php foreach ($jobs as $j): ?>
<tr>
  <td><?= esc($j['title']) ?><?php if ($j['location']): ?><br><small style="color:#888"><?= esc($j['location']) ?></small><?php endif; ?></td>
  <td><?= esc(ucwords(str_replace('-', ' ', $j['employment_type']))) ?></td>
  <td><?= $j['deadline'] ? date('j M Y', strtotime($j['deadline'])) : '—' ?></td>
  <td><a href="/admin/job-applications.php?job=<?= $j['id'] ?>"><?= (int)$j['app_count'] ?></a></td>
  <td><span class="badge <?= $j['active'] ? 'paid' : 'unpaid' ?>"><?= $j['active'] ? 'Open' : 'Closed' ?></span></td>
  <td style="display:flex;gap:.6rem">
    <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="toggle">
      <input type="hidden" name="id" value="<?= $j['id'] ?>">
      <button class="btn" style="padding:.35rem .8rem;background:#ddd"><?= $j['active'] ? 'Close' : 'Reopen' ?></button></form>
    <form method="post" onsubmit="return confirm('Delete this vacancy and all its applications?')">
      <?= csrf_field() ?><input type="hidden" name="action" value="delete">
      <input type="hidden" name="id" value="<?= $j['id'] ?>">
      <button style="background:none;border:none;color:#c62828;cursor:pointer">Delete</button></form>
  </td>
</tr>
<?php endforeach; ?>
<?php if (!$jobs): ?><tr><td colspan="6">No vacancies yet — post one above.</td></tr><?php endif; ?>
</table></div>
<?php require __DIR__ . '/_layout_end.php'; ?>
