<?php
$pageTitle = 'Forgot Password';
require_once __DIR__ . '/includes/auth.php';
if (current_user()) redirect('/login.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    if (form_rate_limited($pdo, 'forgot_password', 5, 15)) {
        flash('Too many requests. Please wait a few minutes and try again.');
        redirect('/forgot-password.php');
    }
    record_form_submission($pdo, 'forgot_password');

    $email = trim($_POST['email'] ?? '');
    $st = $pdo->prepare("SELECT * FROM users WHERE email = ? AND status = 'active'");
    $st->execute([$email]);
    $u = $st->fetch();

    if ($u) {
        $token = bin2hex(random_bytes(32));
        $pdo->prepare("DELETE FROM password_reset_tokens WHERE user_id = ?")->execute([$u['id']]);
        $pdo->prepare("INSERT INTO password_reset_tokens (user_id, token_hash, expires_at) VALUES (?, ?, ?)")
            ->execute([$u['id'], hash('sha256', $token), date('Y-m-d H:i:s', time() + 3600)]);

        $link = site_base_url() . '/reset-password.php?token=' . $token;
        send_mail($u['email'], $u['name'], 'Reset your ' . SCHOOL_NAME . ' password',
            "Hi {$u['name']},\n\nSomeone requested a password reset for your account. "
            . "This link is valid for 1 hour and can only be used once:\n\n$link\n\n"
            . "If you didn't request this, you can safely ignore this email — your password won't change.");
    }

    // Same message whether or not the email matched — never reveal which emails have accounts.
    flash("If an account exists for that email, we've sent a password reset link. It expires in 1 hour.");
    redirect('/forgot-password.php');
}
require_once __DIR__ . '/includes/header.php';
?>
<section class="page-hero"><h1>Forgot Password</h1></section>
<section class="section"><div class="container" style="max-width:440px">
  <?= flash() ?>
  <p style="margin-bottom:1.5rem;color:#555">Enter the email on your account and we'll send you a link to reset your password.</p>
  <form method="post" class="form-grid" style="grid-template-columns:1fr">
    <?= csrf_field() ?>
    <div><label>Email</label><input type="email" name="email" required></div>
    <div><button class="btn btn-accent" style="width:100%">Send Reset Link</button></div>
  </form>
  <p style="text-align:center;margin-top:1rem"><a href="/login.php" style="font-size:.9rem">&larr; Back to Login</a></p>
</div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
