<?php
// Creates a Billplz bill for the logged-in user and returns its payment page.
require_once __DIR__ . '/payment_common.php';
requireMethod('POST');

$user = requireUser();
$cents = filter_var($_POST['amount'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 999999999]]);
if ($cents === false) {
    fail('Please enter a valid donation amount');
}
$pet = requirePet('Donation Request');

$request = curl_init(config('billplz_url'));
curl_setopt_array($request, [
    CURLOPT_USERPWD => config('billplz_api_key') . ':',
    CURLOPT_TIMEOUT => 30,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POSTFIELDS => http_build_query([
        'collection_id' => config('billplz_collection_id'),
        'email' => $user['email'],
        'name' => $user['name'],
        'amount' => $cents,
        'description' => mb_substr("PawPal donation for {$pet['pet_name']}", 0, 200),
        'callback_url' => config('public_url') . '/payment_callback.php',
        'redirect_url' => config('public_url') . '/payment_update.php',
    ]),
]);
$answer = curl_exec($request);
$bill = json_decode((string) $answer, true);

if (!is_string($bill['id'] ?? null) || !is_string($bill['url'] ?? null)) {
    error_log('Billplz did not create the bill: ' . (curl_error($request) ?: $answer));
    fail('The payment page is not available right now. You have not been charged.', 502);
}

query('INSERT INTO tbl_payments (bill_id, user_id, pet_id, amount_cents) VALUES (?, ?, ?, ?)', [
    $bill['id'],
    $user['user_id'],
    $pet['pet_id'],
    $cents,
]);
sendJsonResponse(['success' => true, 'url' => $bill['url']]);
