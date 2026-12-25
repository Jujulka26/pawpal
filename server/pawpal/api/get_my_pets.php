<?php
require_once __DIR__ . '/common.php';
requireMethod('GET');

$user = requireUser();
$where = 'p.user_id = ?';
$values = [$user['user_id']];

$search = queryText('search');
if ($search !== '') {
    $where .= ' AND (p.pet_name LIKE ? OR p.description LIKE ? OR p.pet_type LIKE ?)';
    array_push($values, ...array_fill(0, 3, likePattern($search)));
}
sendPetPage('p.*, u.name', $where, $values);
