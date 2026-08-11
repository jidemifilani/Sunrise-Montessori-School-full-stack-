<?php
require_once __DIR__ . '/../includes/auth.php';
$apage = 'careers'; $pageTitle = 'Job Applications';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $status = $_POST['status'] ?? '';
    if (in_array($status, ['new','reviewed','shortlisted','rejected','hired'], true)) {
        $pdo->prepare("UPDATE job_applications SET status = ? WHERE id = ?")
            ->execute([$status, (int)($_POST['id'] ?? 0)]);
        flash('Application updated.');
    }
    redirect('/admin/job-applications.php' . (!empty($_POST['job']) ? '?job=' . (int)$_POST['job'] : ''));
}

$jobFilter = (int)($_GET['job'] ?? 0);
$jobs = $pdo->query("SELECT id, title FROM job_postings ORDER BY posted_at DESC")->fetchAll();

$sql = "SELECT ja.*, jp.title job_title FROM job_applications ja JOIN job_postings jp ON jp.id = ja.job_id";
$params = [];
if ($jobFilter) { $sql .= " WHERE ja.job_id = ?"; $params[] = $jobFilter; }
$sql .= " ORDER BY ja.created_at DESC";
$st = $pdo->prepare($sql);
$st->execute($params);
$applications = $st->fetchAll();
require __DIR__ . '/_layout.php';
?>
<h1 style="margin-bottom:1.5rem">Job Applications</h1>

<div class="panel">
  <form method="get" style="margin-bottom:0">
    <label>Filter by Vacancy</label>
    <select name="job" onchange="this.form.submit()">
      <option value="0">All Vacancies</option>
      <?php foreach ($jobs as $j): ?>
        <option value="<?= $j['id'] ?>" <?= $jobFilter === (int)$j['id'] ? 'selected' : '' ?>><?= esc($j['title']) ?></option>
      <?php endforeach; ?>
    </select>
  </form>
</div>

<div class="panel"><table class="table">
<tr><th>Applicant</th><th>Vacancy</th><th>Contact</th><th>Résumé</th><th>Status</th><th>Applied</th></tr>
<?php foreach ($applications as $a): ?>
<tr>
  <td><?= esc($a['applicant_name']) ?><?php if ($a['cover_note']): ?><br><small style="color:#888"><?= esc(mb_substr($a['cover_note'], 0, 80)) ?><?= mb_strlen($a['cover_note']) > 80 ? '…' : '' ?></small><?php endif; ?></td>
  <td><?= esc($a['job_title']) ?></td>
  <td><?= esc($a['email']) ?><br><?= esc($a['phone']) ?></td>
  <td><?php if ($a['resume_path']): ?><a href="/<?= esc($a['resume_path']) ?>" target="_blank">View PDF</a><?php else: ?>—<?php endif; ?></td>
  <td>
    <form method="post" style="display:flex;gap:.4rem;align-items:center">
      <?= csrf_field() ?><input type="hidden" name="id" value="<?= $a['id'] ?>">
      <input type="hidden" name="job" value="<?= $jobFilter ?>">
      <select name="status" onchange="this.form.submit()">
        <?php foreach (['new','reviewed','shortlisted','rejected','hired'] as $s): ?>
          <option value="<?= $s ?>" <?= $a['status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
        <?php endforeach; ?>
      </select>
    </form>
  </td>
  <td><?= date('j M Y', strtotime($a['created_at'])) ?></td>
</tr>
<?php endforeach; ?>
<?php if (!$applications): ?><tr><td colspan="6">No applications yet.</td></tr><?php endif; ?>
</table></div>
<?php require __DIR__ . '/_layout_end.php'; ?>
