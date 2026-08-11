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
send_security_headers();

function current_user() { return $_SESSION['user'] ?? null; }

function login_user($user) {
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id' => $user['id'], 'name' => $user['name'],
        'email' => $user['email'], 'role' => $user['role'],
        'must_change_password' => !empty($user['must_change_password']),
    ];
}

function logout_user() { session_destroy(); }

function require_role(...$roles) {
    $u = current_user();
    if (!$u || !in_array($u['role'], $roles, true)) redirect('/login.php');
    if (!empty($u['must_change_password']) && basename($_SERVER['SCRIPT_NAME'] ?? '') !== 'change-password.php') {
        redirect('/change-password.php');
    }
}
