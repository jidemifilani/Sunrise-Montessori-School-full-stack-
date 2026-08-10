<?php
// Paystack redirects here after payment. Verify the transaction server-side.
// This is a convenience path for the parent's browser — the webhook (payment/webhook.php)
// is the authoritative record, since a parent can close the tab before this ever runs.
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/paystack.php';
require_role('parent');
$reference = $_GET['reference'] ?? '';
if (!$reference) redirect('/portal/fees.php');

$res = paystack_verify_transaction($reference);
if ($res === null) {
    flash('We could not confirm your payment right now. If you were charged, it will be reconciled shortly — contact the school if it is not reflected within a day.');
    redirect('/portal/fees.php');
}

switch (paystack_settle_invoice($pdo, $reference, $res)) {
    case 'paid':
        flash('Payment successful — thank you! Your invoice is now marked paid.');
        break;
    case 'already_paid':
    case 'not_found':
        flash('Payment received.');
        break;
    case 'amount_mismatch':
        flash('Payment amount mismatch. Please contact the school office.');
        break;
    default:
        flash('Payment was not completed. You can try again.');
}
redirect('/portal/fees.php');
