<?php
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Direct access not permitted.');
}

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
        if ($paidKobo < (int)round($invoice['amount'] * 100)) { $pdo->commit(); return 'amount_mismatch'; }

        $pdo->prepare("UPDATE invoices SET status = 'paid', paid_at = NOW() WHERE id = ?")->execute([$invoice['id']]);
        $pdo->commit();
        return 'paid';
    } catch (Exception $e) {
        $pdo->rollBack();
        error_log('Paystack settle error for ref ' . $reference . ': ' . $e->getMessage());
        return 'error';
    }
}