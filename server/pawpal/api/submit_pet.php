<?php
require_once __DIR__ . '/common.php';
requireMethod('POST');

$user = requireUser();
$name = postText('pet_name', 'the pet name', 100);
$type = postChoice('pet_type', 'a pet type', ['Cat', 'Dog', 'Rabbit', 'Other']);
$gender = postChoice('pet_gender', 'a gender', ['Male', 'Female']);
$age = filter_var($_POST['pet_age'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 200]]);
$health = postChoice('pet_health', 'the pet health', ['Healthy', 'Sick', 'Injured']);
$category = postChoice('category', 'a category', ['Adoption', 'Donation Request', 'Help/Rescue']);
$description = postText('description', 'a description', 5000);
$lat = filter_var($_POST['lat'] ?? '0.0', FILTER_VALIDATE_FLOAT);
$lng = filter_var($_POST['lng'] ?? '0.0', FILTER_VALIDATE_FLOAT);
$images = $_POST['image_paths'] ?? [];

if ($age === false) {
    fail('Please enter a valid pet age');
}
if ($lat === false || $lng === false || abs($lat) > 90 || abs($lng) > 180) {
    fail('The location is not valid');
}
if (!is_array($images) || !$images) {
    fail('Please select an image');
}
if (count($images) > 3) {
    fail('Please choose at most 3 photos');
}

// Check every photo first, so a bad one never leaves a half saved pet.
$photos = array_map('decodeImage', array_values($images));

$paths = [];
try {
    foreach ($photos as $index => [$bytes, $extension]) {
        $path = "uploads/pet_{$user['user_id']}_" . bin2hex(random_bytes(8)) . "_$index.$extension";
        $paths[] = $path;
        saveFile($path, $bytes);
    }
    query(
        'INSERT INTO tbl_pets
            (user_id, pet_name, pet_type, pet_gender, pet_age, pet_health, category, description, image_paths, lat, lng)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [$user['user_id'], $name, $type, $gender, $age, $health, $category, $description, implode(',', $paths), (string) $lat, (string) $lng]
    );
} catch (Throwable $e) {
    foreach ($paths as $path) {
        @unlink(__DIR__ . "/$path");
    }
    throw $e;
}
sendJsonResponse(['success' => true, 'message' => 'Pet submitted successfully']);
