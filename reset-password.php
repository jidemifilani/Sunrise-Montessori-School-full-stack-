<?php
$pageTitle = 'Reset Password';
require_once __DIR__ . '/includes/auth.php';
if (current_user()) redirect('/login.php');

function find_reset_token($pdo, $rawToken) {
    if (!$rawToken) return null;
    $st = $pdo->prepare("SELECT prt.*, u.email, u.name FROM password_reset_tokens prt
        JOIN users u ON u.id = prt.user_id WHERE prt.token_hash = ? AND prt.expires_at > NOW()");
    $st->execute([hash('sha256', $rawToken)]);
    return $st->fetch() ?: null;
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $token = $_POST['token'] ?? '';
    $row = find_reset_token($pdo, $token);

    if (!$row) {
        flash('This reset link is invalid or has expired. Please request a new one.');
        redirect('/forgot-password.php');
    }

    $password = (string)($_POST['password'] ?? '');
    if (strlen($password) < 8) $errors['password'] = 'Password must be at least 8 characters.';
    if ($password !== ($_POST['password_confirm'] ?? '')) $errors['password_confirm'] = 'Passwords do not match.';

    if (!$errors) {
        $pdo->prepare("UPDATE users SET password_hash = ?, must_change_password = 0, failed_attempts = 0, locked_until = NULL WHERE id = ?")
            ->execute([password_hash($password, PASSWORD_DEFAULT), $row['user_id']]);
        $pdo->prepare("DELETE FROM password_reset_tokens WHERE user_id = ?")->execute([$row['user_id']]);
        flash('Your password has been reset. You can now log in.');
        redirect('/login.php');
    }
}

$token = $_GET['token'] ?? ($_POST['token'] ?? '');
$valid = find_reset_token($pdo, $token) !== null;
require_once __DIR__ . '/includes/header.php';
?>
<section class="page-hero"><h1>Reset Password</h1></section>
<section class="section"><div class="container" style="max-width:440px">
  <?= flash() ?>
  <?php if (!$valid): ?>
    <p style="color:#555">This reset link is invalid or has expired.</p>
    <p style="margin-top:1rem"><a href="/forgot-password.php">Request a new reset link &rarr;</a></p>
  <?php else: ?>
    <form method="post" class="form-grid" style="grid-template-columns:1fr">
      <?= csrf_field() ?>
      <input type="hidden" name="token" value="<?= esc($token) ?>">
      <div><label>New Password</label><input type="password" name="password" required minlength="8">
        <?php if (!empty($errors['password'])): ?><span style="color:#c62828;font-size:.85rem;display:block;margin-top:.25rem"><?= esc($errors['password']) ?></span><?php endif; ?></div>
      <div><label>Confirm New Password</label><input type="password" name="password_confirm" required minlength="8">
        <?php if (!empty($errors['password_confirm'])): ?><span style="color:#c62828;font-size:.85rem;display:block;margin-top:.25rem"><?= esc($errors['password_confirm']) ?></span><?php endif; ?></div>
      <div><button class="btn btn-accent" style="width:100%">Set New Password</button></div>
    </form>
  <?php endif; ?>
</div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
