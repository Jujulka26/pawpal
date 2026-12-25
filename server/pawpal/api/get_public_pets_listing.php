<?php
require_once __DIR__ . '/common.php';
requireMethod('GET');

$where = '1';
$values = [];

$search = queryText('search');
if ($search !== '') {
    $where .= ' AND p.pet_name LIKE ?';
    $values[] = likePattern($search);
}
$type = queryText('type');
if ($type !== '') {
    $where .= ' AND p.pet_type = ?';
    $values[] = $type;
}

// Anyone can open this list, so the owner's email, phone and location stay out.
sendPetPage(
    'p.pet_id, p.user_id, p.pet_name, p.pet_type, p.pet_gender, p.pet_age, p.pet_health,
     p.category, p.description, p.image_paths, p.created_at, u.name',
    $where,
    $values
);
