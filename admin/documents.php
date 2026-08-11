<?php
require_once __DIR__ . '/../includes/auth.php';
$apage = 'documents'; $pageTitle = 'Documents';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'upload') {
        $title = trim($_POST['title'] ?? '');
        if ($title === '' || empty($_FILES['file']['tmp_name'])) {
            flash('Please provide a title and choose a PDF to upload.');
        } else {
            $mime = mime_content_type($_FILES['file']['tmp_name']);
            if ($mime !== 'application/pdf' || $_FILES['file']['size'] > 10 * 1024 * 1024) {
                flash('Only PDF files up to 10 MB are allowed.');
            } else {
                $path = 'uploads/' . bin2hex(random_bytes(8)) . '.pdf';
                move_uploaded_file($_FILES['file']['tmp_name'], __DIR__ . '/../' . $path);
                $pdo->prepare("INSERT INTO documents (title, file_path) VALUES (?, ?)")->execute([$title, $path]);
                flash('Document uploaded.');
            }
        }
    } elseif ($action === 'delete') {
        $st = $pdo->prepare("SELECT file_path FROM documents WHERE id = ?");
        $st->execute([(int)($_POST['id'] ?? 0)]);
        if ($row = $st->fetch()) @unlink(__DIR__ . '/../' . $row['file_path']);
        $pdo->prepare("DELETE FROM documents WHERE id = ?")->execute([(int)$_POST['id']]);
        flash('Document removed.');
    }
    redirect('/admin/documents.php');
}

$documents = $pdo->query("SELECT * FROM documents ORDER BY uploaded_at DESC")->fetchAll();
require __DIR__ . '/_layout.php';
?>
<h1 style="margin-bottom:1.5rem">Documents</h1>
<p style="color:#888;margin-bottom:1.5rem">PDFs uploaded here (policies, permission slips, handbooks) appear on the
  public <a href="/documents.php" target="_blank">Documents page</a> for anyone to download.</p>

<div class="panel">
  <h3>Upload a Document</h3>
  <form method="post" enctype="multipart/form-data" style="display:grid;gap:1rem;margin-top:1rem;max-width:480px">
    <?= csrf_field() ?><input type="hidden" name="action" value="upload">
    <div><label>Title</label><input name="title" placeholder="e.g. Safeguarding Policy" required></div>
    <div><label>PDF File (up to 10 MB)</label><input type="file" name="file" accept="application/pdf" required></div>
    <div><button class="btn btn-accent">Upload</button></div>
  </form>
</div>

<div class="panel"><h3>All Documents</h3><table class="table">
<tr><th>Title</th><th>Uploaded</th><th>Action</th></tr>
<?php foreach ($documents as $d): ?>
<tr><td><?= esc($d['title']) ?></td><td><?= date('j M Y', strtotime($d['uploaded_at'])) ?></td>
<td><a href="/<?= esc($d['file_path']) ?>" target="_blank">View</a> &middot;
  <form method="post" style="display:inline" onsubmit="return confirm('Remove this document?')">
    <?= csrf_field() ?><input type="hidden" name="action" value="delete">
    <input type="hidden" name="id" value="<?= $d['id'] ?>">
    <button style="background:none;border:none;color:#c62828;cursor:pointer">Remove</button></form></td></tr>
<?php endforeach; ?>
<?php if (!$documents): ?><tr><td colspan="3">No documents uploaded yet.</td></tr><?php endif; ?>
</table></div>
<?php require __DIR__ . '/_layout_end.php'; ?>
