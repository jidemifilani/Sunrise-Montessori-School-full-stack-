<?php
$pageTitle = 'Portal Login';
require_once __DIR__ . '/includes/auth.php';

if (current_user()) {
    redirect(current_user()['role'] === 'parent' ? '/portal/index.php' : '/admin/index.php');
}

define('LOGIN_MAX_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_MINUTES', 15);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    // IP-wide throttle, separate from the per-account lockout above — stops an
    // attacker spraying many different email addresses from a single IP, which
    // would never trip any one account's failed_attempts counter.
    if (form_rate_limited($pdo, 'login', 10, 15)) {
        flash('Too many login attempts from this location. Please wait a few minutes and try again.');
        redirect('/login.php');
    }
    record_form_submission($pdo, 'login');

    $st = $pdo->prepare("SELECT * FROM users WHERE email = ? AND status = 'active'");
    $st->execute([trim($_POST['email'] ?? '')]);
    $u = $st->fetch();

    if ($u && $u['locked_until'] && strtotime($u['locked_until']) > time()) {
        flash('Too many failed attempts. Please try again after ' . date('g:i A', strtotime($u['locked_until'])) . '.');
        redirect('/login.php');
    }

    if ($u && password_verify($_POST['password'] ?? '', $u['password_hash'])) {
        $pdo->prepare("UPDATE users SET failed_attempts = 0, locked_until = NULL WHERE id = ?")->execute([$u['id']]);
        if (!empty($u['totp_enabled'])) {
            $_SESSION['pending_2fa_user_id'] = $u['id'];
            redirect('/2fa-verify.php');
        }
        login_user($u);
        if (!empty($u['must_change_password'])) redirect('/change-password.php');
        redirect($u['role'] === 'parent' ? '/portal/index.php' : '/admin/index.php');
    }

    if ($u) {
        $attempts = (int)$u['failed_attempts'] + 1;
        if ($attempts >= LOGIN_MAX_ATTEMPTS) {
            $lockUntil = date('Y-m-d H:i:s', time() + LOGIN_LOCKOUT_MINUTES * 60);
            $pdo->prepare("UPDATE users SET failed_attempts = 0, locked_until = ? WHERE id = ?")
                ->execute([$lockUntil, $u['id']]);
            flash('Too many failed attempts. Account locked for ' . LOGIN_LOCKOUT_MINUTES . ' minutes.');
        } else {
            $pdo->prepare("UPDATE users SET failed_attempts = ? WHERE id = ?")->execute([$attempts, $u['id']]);
            flash('Invalid email or password.');
        }
    } else {
        flash('Invalid email or password.');
    }
    redirect('/login.php');
}
require_once __DIR__ . '/includes/header.php';
?>
<section class="page-hero"><h1>Portal Login</h1></section>
<section class="section"><div class="container" style="max-width:440px">
  <?php if (!empty($_GET['timeout'])): ?><div class="flash">You were signed out after a period of inactivity. Please log in again.</div><?php endif; ?>
  <?= flash() ?>
  <form method="post" class="form-grid" style="grid-template-columns:1fr">
    <?= csrf_field() ?>
    <div><label>Email</label><input type="email" name="email" required></div>
    <div><label>Password</label><input type="password" name="password" required></div>
    <div><button class="btn btn-accent" style="width:100%">Log In</button></div>
  </form>
  <p style="text-align:center;margin-top:1rem"><a href="/forgot-password.php" style="font-size:.9rem">Forgot your password?</a></p>
  <p style="text-align:center;margin-top:1rem;color:#888;font-size:.9rem">
    Parents: accounts are created by the school office. Contact us if you need access.</p>
</div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
