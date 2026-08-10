<?php
// Paystack server-to-server webhook. No browser session involved — authenticity comes
// entirely from the X-Paystack-Signature HMAC, not from cookies/CSRF.
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/paystack.php';

$payload = file_get_contents('php://input');
$signature = $_SERVER['HTTP_X_PAYSTACK_SIGNATURE'] ?? '';
$computed = hash_hmac('sha512', $payload, PAYSTACK_SECRET_KEY);

if (!$signature || !hash_equals($computed, $signature)) {
    error_log('Paystack webhook: invalid or missing signature');
    http_response_code(401);
    exit('Invalid signature.');
}

$event = json_decode($payload, true);
if (is_array($event) && ($event['event'] ?? '') === 'charge.success') {
    $data = $event['data'] ?? [];
    $reference = $data['reference'] ?? '';
    if ($reference) {
        $result = paystack_settle_invoice($pdo, $reference, ['status' => true, 'data' => $data]);
        if (!in_array($result, ['paid', 'already_paid', 'not_found'], true)) {
            error_log("Paystack webhook: settle returned '$result' for ref $reference");
        }
    }
}

http_response_code(200);
echo 'ok';