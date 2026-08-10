<?php
$pageTitle = 'Change Password';
require_once __DIR__ . '/includes/auth.php';
$u = current_user();
if (!$u) redirect('/login.php');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $new = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    if (strlen($new) < 8) {
        $error = 'Password must be at least 8 characters.';
    } elseif ($new !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        $hash = password_hash($new, PASSWORD_DEFAULT);
        $pdo->prepare("UPDATE users SET password_hash = ?, must_change_password = 0 WHERE id = ?")
            ->execute([$hash, $u['id']]);
        $_SESSION['user']['must_change_password'] = false;
        flash('Password updated successfully.');
        redirect($u['role'] === 'parent' ? '/portal/index.php' : '/admin/index.php');
    }
}
require_once __DIR__ . '/includes/header.php';
?>
<section class="page-hero"><h1>Change Password</h1></section>
<section class="section"><div class="container" style="max-width:440px">
  <?= flash() ?>
  <?php if (!empty($u['must_change_password'])): ?>
    <div class="flash">For security, you must set a new password before continuing.</div>
  <?php endif; ?>
  <?php if ($error): ?><div class="flash"><?= esc($error) ?></div><?php endif; ?>
  <form method="post" class="form-grid" style="grid-template-columns:1fr">
    <?= csrf_field() ?>
    <div><label>New Password</label><input type="password" name="new_password" minlength="8" required></div>
    <div><label>Confirm New Password</label><input type="password" name="confirm_password" minlength="8" required></div>
    <div><button class="btn btn-accent" style="width:100%">Update Password</button></div>
  </form>
</div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
