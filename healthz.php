<?php
// Unauthenticated, lightweight status check for uptime monitors (UptimeRobot, etc.).
// Deliberately outside the normal page templates — no session, no branding, just a
// fast DB round-trip so a monitor can tell "site up" from "site up but DB down".
require_once __DIR__ . '/includes/db.php';

header('Content-Type: application/json');
try {
    $pdo->query('SELECT 1');
    http_response_code(200);
    echo json_encode(['status' => 'ok', 'time' => date('c')]);
} catch (Throwable $e) {
    http_response_code(503);
    echo json_encode(['status' => 'error', 'time' => date('c')]);
}