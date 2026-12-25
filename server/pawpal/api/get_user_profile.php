<?php
require_once __DIR__ . '/common.php';
requireMethod('GET');

sendJsonResponse(['success' => true, 'message' => 'Success', 'data' => [requireUser()]]);
