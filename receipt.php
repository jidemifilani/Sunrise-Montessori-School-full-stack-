<?php
require_once __DIR__ . '/includes/auth.php';
require_role('parent');
$u = current_user();

$invoiceId = (int)($_GET['invoice_id'] ?? 0);
$st = $pdo->prepare("SELECT i.*, s.name sname, s.admission_no, f.description FROM invoices i
    JOIN students s ON s.id = i.student_id JOIN fee_items f ON f.id = i.fee_item_id
    WHERE i.id = ? AND s.parent_user_id = ? AND i.status = 'paid'");
$st->execute([$invoiceId, $u['id']]);
$invoice = $st->fetch();
if (!$invoice) { http_response_code(404); exit('Receipt not found.'); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Receipt — <?= esc($invoice['description']) ?></title>
<link rel="stylesheet" href="<?= asset_url('assets/css/fonts.css') ?>">
<style>
  :root{--primary:<?= site_color($pdo, 'primary') ?>;--accent:<?= site_color($pdo, 'accent') ?>;}
  body{font-family:'Inter',sans-serif;color:#222;max-width:640px;margin:2rem auto;padding:0 1.5rem}
  h1,h2{font-family:'Playfair Display',serif;color:var(--primary)}
  .rc-header{display:flex;justify-content:space-between;align-items:center;border-bottom:3px solid var(--primary);padding-bottom:1rem;margin-bottom:1.5rem}
  .rc-header img{height:56px}
  table{width:100%;border-collapse:collapse;margin-top:1.5rem}
  th,td{padding:.7rem .9rem;border-bottom:1px solid #ddd;text-align:left}
  .total{font-size:1.3rem;font-weight:700;color:var(--primary);text-align:right;margin-top:1rem}
  .paid-stamp{display:inline-block;border:3px solid #2e7d32;color:#2e7d32;font-weight:700;padding:.3rem 1rem;border-radius:6px;transform:rotate(-4deg);margin:1rem 0}
  .no-print{margin:1.5rem 0}
  button{background:var(--accent);color:#fff;border:none;cursor:pointer;padding:.5rem 1.2rem;border-radius:5px;font:inherit}
  @media print{.no-print{display:none}}
</style>
</head>
<body>
<div class="rc-header">
  <div><h1 style="margin:0"><?= esc(SCHOOL_NAME) ?></h1><small><?= esc(SCHOOL_ADDRESS) ?></small></div>
  <img src="/<?= esc(site_logo($pdo)) ?>" alt="" onerror="this.style.display='none'">
</div>

<h2>Payment Receipt</h2>
<div class="paid-stamp">PAID</div>

<table>
  <tr><th>Receipt No.</th><td>INV-<?= str_pad($invoice['id'], 6, '0', STR_PAD_LEFT) ?></td></tr>
  <tr><th>Student</th><td><?= esc($invoice['sname']) ?> (<?= esc($invoice['admission_no']) ?>)</td></tr>
  <tr><th>Description</th><td><?= esc($invoice['description']) ?></td></tr>
  <tr><th>Payment Reference</th><td><?= esc($invoice['paystack_ref'] ?? '—') ?></td></tr>
  <tr><th>Date Paid</th><td><?= $invoice['paid_at'] ? date('j F Y, g:i A', strtotime($invoice['paid_at'])) : '—' ?></td></tr>
</table>
<p class="total">Amount Paid: <?= naira($invoice['amount']) ?></p>

<div class="no-print"><button onclick="window.print()">Print / Save as PDF</button>
  <a href="/portal/fees.php" style="margin-left:1rem">&larr; Back to Fees</a></div>
<p style="margin-top:2rem;color:#888;font-size:.85rem">Generated <?= date('j F Y') ?> — <?= esc(SCHOOL_NAME) ?></p>
</body>
</html>
