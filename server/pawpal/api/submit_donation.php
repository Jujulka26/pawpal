<?php
// Food and medical donations. Money goes through payment.php.
require_once __DIR__ . '/common.php';
requireMethod('POST');

$user = requireUser();
$type = postChoice('donation_type', 'a donation type', ['Food', 'Medical']);
$description = postText('description', 'a description', 5000);
$pet = requirePet('Donation Request');

query(
    'INSERT INTO tbl_donations (user_id, pet_id, donation_type, amount, description) VALUES (?, ?, ?, 0, ?)',
    [$user['user_id'], $pet['pet_id'], $type, $description]
);
sendJsonResponse(['success' => true, 'message' => 'Donation submitted successfully']);
