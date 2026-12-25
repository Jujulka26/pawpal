<?php
require_once __DIR__ . '/common.php';
requireMethod('GET');

$donations = query(
    'SELECT d.donation_id, d.user_id, d.pet_id, p.pet_name, d.donation_type,
            d.amount, d.description, d.donation_date
     FROM tbl_donations d
     JOIN tbl_pets p ON d.pet_id = p.pet_id
     WHERE d.user_id = ?
     ORDER BY d.donation_date DESC, d.donation_id DESC',
    [requireUser()['user_id']]
)->fetchAll();

sendJsonResponse(['success' => true, 'data' => $donations]);
