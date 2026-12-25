<?php
require_once __DIR__ . '/common.php';
requireMethod('POST');

$user = requireUser();
$name = postText('name', 'your name', 100);
$phone = postText('phone', 'your phone number', 20);
$image = $_POST['image'] ?? 'NA'; // "NA" = keep the current photo

if ($image !== 'NA') {
    [$bytes] = decodeImage($image);
    saveFile("profiles/profile_{$user['user_id']}.jpg", $bytes);
}
query('UPDATE tbl_users SET name = ?, phone = ? WHERE user_id = ?', [$name, $phone, $user['user_id']]);

sendJsonResponse(['success' => true, 'message' => 'Profile updated successfully']);
