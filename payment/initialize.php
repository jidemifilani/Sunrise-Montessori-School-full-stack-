<?php
// Initialise a Paystack transaction for an unpaid invoice belonging to the logged-in parent.
require_once __DIR__ . '/../includes/auth.php';
require_role('parent');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('/portal/fees.php');
csrf_check();
$u = current_user();

// Verify invoice ownership + status server-side (never trust the client)
$st = $pdo->prepare("SELECT i.* FROM invoices i JOIN students s ON s.id=i.student_id
  WHERE i.id=? AND s.parent_user_id=? AND i.status='unpaid'");
$st->execute([(int)$_POST['invoice_id'], $u['id']]);
$invoice = $st->fetch();
if (!$invoice) { flash('Invoice not found or already paid.'); redirect('/portal/fees.php'); }

$reference = 'INV' . $invoice['id'] . '-' . bin2hex(random_bytes(6));
$pdo->prepare("UPDATE invoices SET paystack_ref=? WHERE id=?")->execute([$reference, $invoice['id']]);

$callback = (BASE_URL ?: ((isset($_SERVER['HTTPS']) ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'])) . '/payment/verify.php';

$payload = json_encode([
    'email'     => $u['email'],
    'amount'    => (int)round($invoice['amount'] * 100), // kobo
    'reference' => $reference,
    'callback_url' => $callback,
]);

$ch = curl_init('https://api.paystack.co/transaction/initialize');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => $payload,
    CURLOPT_HTTPHEADER => [
        'Authorization: Bearer ' . PAYSTACK_SECRET_KEY,
        'Content-Type: application/json',
    ],
    CURLOPT_TIMEOUT => 30,
]);
$raw = curl_exec($ch);
if ($raw === false) {
    error_log('Paystack initialize curl error for invoice ' . $invoice['id'] . ': ' . curl_error($ch));
    curl_close($ch);
    flash('Could not start payment. Please try again or contact the school.');
    redirect('/portal/fees.php');
}
curl_close($ch);
$res = json_decode($raw, true);

if (!empty($res['status']) && !empty($res['data']['authorization_url'])) {
    header('Location: ' . $res['data']['authorization_url']);
    exit;
}
error_log('Paystack initialize failed for invoice ' . $invoice['id'] . ' (ref ' . $reference . '): ' . substr($raw, 0, 500));
flash('Could not start payment. Please try again or contact the school.');
redirect('/portal/fees.php');
