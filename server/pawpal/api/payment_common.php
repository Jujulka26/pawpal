<?php
require_once __DIR__ . '/common.php';

/**
 * Checks that a message really comes from Billplz. $fields maps every name (as
 * Billplz writes it in the signature) to its value, without x_signature.
 */
function isFromBillplz(array $fields, mixed $signature): bool
{
    $key = config('billplz_x_signature');
    if ($key === '' || !is_string($signature)) {
        return false;
    }
    $parts = [];
    foreach ($fields as $name => $value) {
        if (!is_scalar($value)) {
            return false;
        }
        $parts[] = $name . $value;
    }
    sort($parts, SORT_STRING | SORT_FLAG_CASE);
    return hash_equals(hash_hmac('sha256', implode('|', $parts), $key), $signature);
}

/**
 * Saves the donation of a paid bill once, however often Billplz tells us and
 * however often the receipt is reloaded. Who paid, for which pet and how much
 * come from the bill we created, never from the address.
 */
function recordPayment(string $billId): void
{
    db()->beginTransaction();
    $changed = query(
        "UPDATE tbl_payments SET status = 'paid', paid_at = NOW() WHERE bill_id = ? AND status <> 'paid'",
        [$billId]
    )->rowCount();
    if ($changed === 1) {
        query(
            "INSERT INTO tbl_donations (user_id, pet_id, donation_type, amount, description)
             SELECT user_id, pet_id, 'Money', amount_cents / 100, 'NA' FROM tbl_payments WHERE bill_id = ?",
            [$billId]
        );
    }
    db()->commit();
}
