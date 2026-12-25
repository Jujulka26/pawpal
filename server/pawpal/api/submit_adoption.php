<?php
require_once __DIR__ . '/common.php';
requireMethod('POST');

$user = requireUser();
$motivation = postText('motivation', 'your motivation', 5000);
$pet = requirePet('Adoption');

query('INSERT INTO tbl_adoptions (user_id, pet_id, motivation) VALUES (?, ?, ?)', [
    $user['user_id'],
    $pet['pet_id'],
    $motivation,
]);
sendJsonResponse(['success' => true, 'message' => 'Adoption request submitted successfully']);
