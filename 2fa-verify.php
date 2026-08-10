<?php
$pageTitle = 'Verify Your Identity';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/totp.php';

if (current_user()) {
    redirect(current_user()['role'] === 'parent' ? '/portal/index.php' : '/admin/index.php');
}

$pendingId = $_SESSION['pending_2fa_user_id'] ?? null;
if (!$pendingId) redirect('/login.php');

define('TOTP_MAX_ATTEMPTS', 6);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    if (!empty($_POST['cancel'])) {
        unset($_SESSION['pending_2fa_user_id'], $_SESSION['pending_2fa_attempts']);
        redirect('/login.php');
    }

    $st = $pdo->prepare("SELECT * FROM users WHERE id = ? AND status = 'active' AND totp_enabled = 1");
    $st->execute([$pendingId]);
    $u = $st->fetch();

    if ($u && totp_verify($u['totp_secret'], $_POST['code'] ?? '')) {
        unset($_SESSION['pending_2fa_user_id'], $_SESSION['pending_2fa_attempts']);
        login_user($u);
        if (!empty($u['must_change_password'])) redirect('/change-password.php');
        redirect($u['role'] === 'parent' ? '/portal/index.php' : '/admin/index.php');
    }

    $_SESSION['pending_2fa_attempts'] = (int)($_SESSION['pending_2fa_attempts'] ?? 0) + 1;
    if (!$u || $_SESSION['pending_2fa_attempts'] >= TOTP_MAX_ATTEMPTS) {
        unset($_SESSION['pending_2fa_user_id'], $_SESSION['pending_2fa_attempts']);
        flash('Too many failed attempts. Please log in again.');
        redirect('/login.php');
    }
    flash('Incorrect code. Please try again.');
    redirect('/2fa-verify.php');
}

require_once __DIR__ . '/includes/header.php';
?>
<section class="page-hero"><h1>Verify Your Identity</h1></section>
<section class="section"><div class="container" style="max-width:440px">
  <?= flash() ?>
  <p>Enter the 6-digit code from your authenticator app.</p>
  <form method="post" class="form-grid" style="grid-template-columns:1fr">
    <?= csrf_field() ?>
    <div><label>Authentication Code</label>
      <input name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required autofocus autocomplete="one-time-code"></div>
    <div><button class="btn btn-accent" style="width:100%">Verify</button></div>
  </form>
  <form method="post" style="text-align:center;margin-top:1rem">
    <?= csrf_field() ?>
    <input type="hidden" name="cancel" value="1">
    <button type="submit" style="background:none;border:none;color:#888;cursor:pointer;text-decoration:underline">Cancel and log in again</button>
  </form>
</div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
