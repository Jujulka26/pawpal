<?php
// The donor lands here after paying: save the donation and show the receipt.
require_once __DIR__ . '/payment_common.php';
requireMethod('GET');

$answer = is_array($_GET['billplz'] ?? null) ? $_GET['billplz'] : [];
$fields = [];
foreach ($answer as $name => $value) {
    if ($name !== 'x_signature') {
        $fields['billplz' . $name] = $value;
    }
}

$receipt = false;
if (isFromBillplz($fields, $answer['x_signature'] ?? null)) {
    $billId = $answer['id'] ?? '';
    if (($answer['paid'] ?? '') === 'true') {
        recordPayment($billId);
    }
    $receipt = query(
        'SELECT p.bill_id, p.amount_cents, p.status, u.name, u.email, u.phone
         FROM tbl_payments p JOIN tbl_users u ON u.user_id = p.user_id
         WHERE p.bill_id = ?',
        [$billId]
    )->fetch();
}

$rows = [];
if ($receipt) {
    $rows = [
        'Receipt ID' => $receipt['bill_id'],
        'Name' => $receipt['name'],
        'Email' => $receipt['email'],
        'Phone' => $receipt['phone'],
        'Amount' => 'RM ' . number_format($receipt['amount_cents'] / 100, 2),
    ];
} else {
    http_response_code(400);
}
$isPaid = $receipt && $receipt['status'] === 'paid';
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Payment Receipt</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="https://www.w3schools.com/w3css/4/w3.css">
<style>
  body { background-color: #f5f5f5; padding: 20px; }
  .receipt-card { max-width: 420px; margin: auto; background: #ffffff; border-radius: 8px; padding: 16px; }
  .receipt-title { text-align: center; font-weight: bold; margin-bottom: 16px; }
  td { overflow-wrap: anywhere; }
</style>
</head>
<body>
  <div class="receipt-card w3-card">
    <div class="receipt-title">Payment Receipt</div>
<?php if ($receipt): ?>
    <table class="w3-table w3-striped">
<?php foreach ($rows as $label => $value): ?>
      <tr><td><b><?= $label ?></b></td><td><?= htmlspecialchars($value) ?></td></tr>
<?php endforeach; ?>
      <tr>
        <td><b>Status</b></td>
        <td class="<?= $isPaid ? 'w3-text-green' : 'w3-text-red' ?>"><?= $isPaid ? 'Success' : 'Failed' ?></td>
      </tr>
    </table>
<?php else: ?>
    <p>This payment could not be confirmed. If you were charged, your donation will show in My Donations once Billplz confirms it.</p>
<?php endif; ?>
  </div>
</body>
</html>
