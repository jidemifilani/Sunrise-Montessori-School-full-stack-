<?php
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Direct access not permitted.');
}
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/mailer.php';
require_once __DIR__ . '/sms.php';
require_once __DIR__ . '/content.php';
require_once __DIR__ . '/site.php';
send_security_headers();

// Idle sessions on a shared/office computer are a real risk for an account with
// access to fees, applications and parent PII — log out anyone (any role) whose
// session has sat inactive this long, regardless of which page they're on.
define('SESSION_IDLE_TIMEOUT_MINUTES', 30);
if (!empty($_SESSION['user'])) {
    if (!empty($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > SESSION_IDLE_TIMEOUT_MINUTES * 60) {
        session_destroy();
        header('Location: /login.php?timeout=1');
        exit;
    }
    $_SESSION['last_activity'] = time();
}

function current_user() { return $_SESSION['user'] ?? null; }

function login_user($user) {
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id' => $user['id'], 'name' => $user['name'],
        'email' => $user['email'], 'role' => $user['role'],
        'must_change_password' => !empty($user['must_change_password']),
        'totp_enabled' => !empty($user['totp_enabled']),
    ];
    $_SESSION['last_activity'] = time();
}

function logout_user() { session_destroy(); }

function require_role(...$roles) {
    $u = current_user();
    if (!$u || !in_array($u['role'], $roles, true)) redirect('/login.php');
    $script = basename($_SERVER['SCRIPT_NAME'] ?? '');
    if (!empty($u['must_change_password']) && $script !== 'change-password.php') {
        redirect('/change-password.php');
    }
    // Admin accounts are the highest-value target (fees, applications, full site
    // content, every parent/child record) — require 2FA before letting them into
    // any admin-only page. Staff/parent 2FA stays opt-in via Account Security.
    // Paused via REQUIRE_ADMIN_2FA in includes/config.php — flip it back to true
    // to re-enable without touching this logic.
    if (REQUIRE_ADMIN_2FA && $u['role'] === 'admin' && empty($u['totp_enabled']) && $script !== '2fa-setup.php') {
        redirect('/2fa-setup.php');
    }
}
