<?php
// POST-only endpoint for the footer newsletter form (present on every page).
require_once __DIR__ . '/includes/auth.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('/index.php');
csrf_check();

// redirect_to must be a same-site relative path — never pass it straight to redirect(),
// that would be an open-redirect vector for phishing links built around this endpoint.
$redirectTo = $_POST['redirect_to'] ?? '/index.php';
if (!preg_match('#^/(?!/)#', $redirectTo)) $redirectTo = '/index.php';

if (form_rate_limited($pdo, 'newsletter', 5, 10)) {
    flash('Too many attempts. Please try again in a few minutes.');
    redirect($redirectTo);
}
record_form_submission($pdo, 'newsletter');

$email = trim($_POST['email'] ?? '');
if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
    try {
        $pdo->prepare("INSERT INTO newsletter_subscribers (email) VALUES (?)")->execute([$email]);
        flash('Thanks for subscribing to our newsletter!');
    } catch (PDOException $e) {
        flash("You're already subscribed — thank you!");
    }
} else {
    flash('Please enter a valid email address to subscribe.');
}
redirect($redirectTo);