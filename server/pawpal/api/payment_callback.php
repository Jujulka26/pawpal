<?php
// Billplz calls this itself, so a donation is saved even when the donor closes
// the app before the receipt opens.
require_once __DIR__ . '/payment_common.php';
requireMethod('POST');

$fields = $_POST;
unset($fields['x_signature']);
if (!isFromBillplz($fields, $_POST['x_signature'] ?? null)) {
    fail('Invalid signature', 403);
}
if (($fields['paid'] ?? '') === 'true') {
    recordPayment($fields['id'] ?? '');
}
sendJsonResponse(['success' => true]);
