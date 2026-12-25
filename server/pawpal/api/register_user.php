<?php
require_once __DIR__ . '/common.php';
requireMethod('POST');

$name = postText('name', 'your name', 100);
$email = postText('email', 'your email', 100);
$phone = postText('phone', 'your phone number', 20);
$password = $_POST['password'] ?? '';

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fail('Please enter a valid email address');
}
if (!is_string($password) || mb_strlen($password) < 6) {
    fail('Password must be at least 6 characters');
}
// bcrypt ignores everything after 72 bytes
if (strlen($password) > 72) {
    fail('Password is too long (at most 72 characters)');
}

if (query('SELECT 1 FROM tbl_users WHERE email = ?', [$email])->fetch()) {
    fail('Email already registered');
}
try {
    query('INSERT INTO tbl_users (name, email, phone, password) VALUES (?, ?, ?, ?)', [
        $name,
        $email,
        $phone,
        password_hash($password, PASSWORD_DEFAULT),
    ]);
} catch (PDOException $e) {
    if (($e->errorInfo[1] ?? 0) === 1062) { // the same email was registered a moment ago
        fail('Email already registered');
    }
    throw $e;
}
sendJsonResponse(['success' => true, 'message' => 'User registered successfully']);
