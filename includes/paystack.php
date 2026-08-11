<?php
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Direct access not permitted.');
}
// payment/webhook.php includes this without going through auth.php (no session needed
// for a server-to-server callback), so notify_admin() isn't guaranteed to be loaded —
// declare the dependency here rather than relying on the caller to have it.
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/mailer.php';
require_once __DIR__ . '/sms.php';

function paystack_verify_transaction($reference) {
    $ch = curl_init('https://api.paystack.co/transaction/verify/' . rawurlencode($reference));
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . PAYSTACK_SECRET_KEY],
        CURLOPT_TIMEOUT => 30,
    ]);
    $raw = curl_exec($ch);
    if ($raw === false) {
        error_log('Paystack verify curl error for ref ' . $reference . ': ' . curl_error($ch));
        curl_close($ch);
        return null;
    }
    curl_close($ch);
    $res = json_decode($raw, true);
    if (!is_array($res)) {
        error_log('Paystack verify: unparseable response for ref ' . $reference . ': ' . substr($raw, 0, 500));
        return null;
    }
    return $res;
}

/**
 * Marks the invoice paid iff the given Paystack response confirms success and the amount
 * matches. Runs under SELECT ... FOR UPDATE inside a transaction so a webhook call and the
 * browser redirect racing on the same reference can never both credit the invoice.
 *
 * Returns one of: 'paid' | 'already_paid' | 'not_found' | 'amount_mismatch' | 'not_successful' | 'error'.
 */
function paystack_settle_invoice(PDO $pdo, $reference, array $apiResponse) {
    if (empty($apiResponse['status']) || ($apiResponse['data']['status'] ?? '') !== 'success') {
        return 'not_successful';
    }
    $paidKobo = (int)($apiResponse['data']['amount'] ?? 0);

    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare("SELECT * FROM invoices WHERE paystack_ref = ? FOR UPDATE");
        $st->execute([$reference]);
        $invoice = $st->fetch();

        if (!$invoice) { $pdo->commit(); return 'not_found'; }
        if ($invoice['status'] === 'paid') { $pdo->commit(); return 'already_paid'; }
        if ($paidKobo < (int)round($invoice['amount'] * 100)) {
            $pdo->commit();
            notify_admin('Payment amount mismatch — needs review',
                "Invoice #{$invoice['id']} (ref $reference) expected " . round($invoice['amount'] * 100)
                . " kobo but Paystack reported $paidKobo kobo paid. The invoice was NOT marked paid. "
                . "Check the transaction directly in your Paystack dashboard before resolving manually.");
            return 'amount_mismatch';
        }

        $pdo->prepare("UPDATE invoices SET status = 'paid', paid_at = NOW() WHERE id = ?")->execute([$invoice['id']]);
        $pdo->commit();
        return 'paid';
    } catch (Exception $e) {
        $pdo->rollBack();
        error_log('Paystack settle error for ref ' . $reference . ': ' . $e->getMessage());
        notify_admin('Payment settlement error — needs review',
            "Settling payment ref $reference failed with an internal error: {$e->getMessage()}. "
            . "The invoice was NOT marked paid. Check the transaction in your Paystack dashboard.");
        return 'error';
    }
}