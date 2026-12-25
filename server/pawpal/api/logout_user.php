<?php
require_once __DIR__ . '/common.php';
requireMethod('POST');

query('DELETE FROM tbl_tokens WHERE token_hash = ?', [hash('sha256', sentToken())]);
sendJsonResponse(['success' => true, 'message' => 'Logged out']);
