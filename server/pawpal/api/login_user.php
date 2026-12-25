<?php
require_once __DIR__ . '/common.php';
requireMethod('POST');

$email = postText('email', 'your email', 100);
$password = $_POST['password'] ?? '';
$password = is_string($password) ? $password : '';

$user = query('SELECT * FROM tbl_users WHERE email = ? LIMIT 1', [$email])->fetch();
$stored = $user['password'] ?? '';
$isOldHash = preg_match('/^[0-9a-f]{40}$/i', $stored) === 1;

if ($isOldHash) {
    $matches = hash_equals(strtolower($stored), sha1($password));
} else {
    // Also hash for an unknown email, so the answer takes as long either way.
    $matches = password_verify(
        $password,
        $stored ?: '$2y$10$9IiMSiuCft5MJgIzYk2BcutsCw3hs0aSZeAcebn76etR3feJtM3/S'
    );
}
if (!$user || !$matches) {
    fail('Invalid email or password');
}

// Accounts from before keep working: their password is stored safely from now on.
if ($isOldHash || password_needs_rehash($stored, PASSWORD_DEFAULT)) {
    query('UPDATE tbl_users SET password = ? WHERE user_id = ?', [
        password_hash($password, PASSWORD_DEFAULT),
        $user['user_id'],
    ]);
}

unset($user['password']);
sendJsonResponse([
    'success' => true,
    'message' => 'Login successful',
    'token' => createToken($user['user_id']),
    'data' => [$user],
]);
