<?php
$pageTitle = 'Two-Factor Authentication';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/totp.php';
$u = current_user();
if (!$u) redirect('/login.php');

$st = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$st->execute([$u['id']]);
$row = $st->fetch();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'enable') {
        $secret = $_SESSION['pending_totp_secret'] ?? '';
        if ($secret && totp_verify($secret, $_POST['code'] ?? '')) {
            $pdo->prepare("UPDATE users SET totp_secret = ?, totp_enabled = 1 WHERE id = ?")
                ->execute([$secret, $u['id']]);
            unset($_SESSION['pending_totp_secret']);
            $_SESSION['user']['totp_enabled'] = true;
            flash('Two-factor authentication is now enabled on your account.');
            redirect('/2fa-setup.php');
        }
        $error = 'That code was incorrect or expired. Please try again.';
    } elseif ($action === 'disable') {
        if (password_verify($_POST['password'] ?? '', $row['password_hash'])) {
            $pdo->prepare("UPDATE users SET totp_secret = NULL, totp_enabled = 0 WHERE id = ?")
                ->execute([$u['id']]);
            $_SESSION['user']['totp_enabled'] = false;
            flash($u['role'] === 'admin'
                ? 'Two-factor authentication has been disabled. As an admin account, you will be asked to set it up again on your next admin page visit.'
                : 'Two-factor authentication has been disabled.');
            redirect('/2fa-setup.php');
        }
        $error = 'Incorrect password.';
    }
}

if (!$row['totp_enabled'] && empty($_SESSION['pending_totp_secret'])) {
    $_SESSION['pending_totp_secret'] = totp_generate_secret();
}
$pendingSecret = $_SESSION['pending_totp_secret'] ?? '';
$pendingSecretGrouped = trim(chunk_split($pendingSecret, 4, ' '));
$uri = $pendingSecret ? totp_uri($pendingSecret, $u['email'], SCHOOL_NAME) : '';

require_once __DIR__ . '/includes/header.php';
?>
<section class="page-hero"><h1>Two-Factor Authentication</h1></section>
<section class="section"><div class="container" style="max-width:560px">
  <?= flash() ?>
  <?php if ($error): ?><div class="flash"><?= esc($error) ?></div><?php endif; ?>

  <?php if ($row['totp_enabled']): ?>
    <p>Two-factor authentication is <strong>enabled</strong> on your account. You'll be asked for a 6-digit
       code from your authenticator app each time you log in.</p>
    <h3 style="margin-top:2rem">Disable 2FA</h3>
    <form method="post" class="form-grid" style="grid-template-columns:1fr">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="disable">
      <div><label>Confirm your password</label><input type="password" name="password" required></div>
      <div><button class="btn btn-accent" style="width:100%">Disable 2FA</button></div>
    </form>
  <?php else: ?>
    <p>Scan or manually enter this key into an authenticator app (Google Authenticator, Authy, 1Password, etc.),
       then enter the 6-digit code it generates to enable two-factor authentication.</p>
    <div class="panel" style="margin:1.5rem 0">
      <p><strong>Account:</strong> <?= esc($u['email']) ?><br>
         <strong>Issuer:</strong> <?= esc(SCHOOL_NAME) ?></p>
      <p><strong>Manual entry key:</strong><br>
         <code style="font-size:1.1rem;letter-spacing:.1em"><?= esc($pendingSecretGrouped) ?></code></p>
      <p style="font-size:.85rem;color:#888;word-break:break-all">Setup URI (tap to open directly in an authenticator app on this device, or paste into one that accepts manual URI entry):<br>
         <a href="<?= esc($uri) ?>"><code><?= esc($uri) ?></code></a></p>
    </div>
    <form method="post" class="form-grid" style="grid-template-columns:1fr">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="enable">
      <div><label>Enter the 6-digit code from your app</label>
        <input name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required autocomplete="one-time-code"></div>
      <div><button class="btn btn-accent" style="width:100%">Enable 2FA</button></div>
    </form>
  <?php endif; ?>
</div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
