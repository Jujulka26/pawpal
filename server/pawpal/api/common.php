<?php
// Shared by every API file: JSON answers, login tokens, database and uploads.
ini_set('display_errors', '0');
header('Access-Control-Allow-Origin: *'); // the app also runs in Chrome
header('Access-Control-Allow-Headers: Authorization, Content-Type');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit();
}

// The details go to the server log. The app only gets a plain message.
set_exception_handler(function (Throwable $e) {
    error_log((string) $e);
    fail('Something went wrong. Please try again.', 500);
});

require_once __DIR__ . '/dbconnect.php';

const RESULTS_PER_PAGE = 10;
const TOKEN_DAYS = 90;
const MAX_IMAGE_BYTES = 5 * 1024 * 1024;

function sendJsonResponse(array $response, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($response, JSON_INVALID_UTF8_SUBSTITUTE);
    exit();
}

function fail(string $message, int $status = 200): never
{
    sendJsonResponse(['success' => false, 'message' => $message, 'data' => null], $status);
}

function requireMethod(string $method): void
{
    if ($_SERVER['REQUEST_METHOD'] !== $method) {
        fail('Method Not Allowed', 405);
    }
    // PHP drops the whole form when it is larger than post_max_size.
    if ($method === 'POST' && !$_POST && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        fail('The photos are too large. Please choose smaller ones.', 413);
    }
}

/** Runs one prepared statement. Values never become part of the SQL text. */
function query(string $sql, array $values = []): PDOStatement
{
    $statement = db()->prepare($sql);
    $statement->execute($values);
    return $statement;
}

/** Reads a text value from the form, or stops with a message for the user. */
function postText(string $key, string $label, int $maxLength): string
{
    $value = $_POST[$key] ?? '';
    $value = is_string($value) ? trim($value) : '';
    if ($value === '') {
        fail("Please enter $label");
    }
    if (mb_strlen($value) > $maxLength) {
        fail(ucfirst($label) . " is too long (at most $maxLength characters)");
    }
    return $value;
}

function postChoice(string $key, string $label, array $choices): string
{
    $value = $_POST[$key] ?? '';
    if (!in_array($value, $choices, true)) {
        fail("Please choose $label");
    }
    return $value;
}

function queryText(string $key): string
{
    $value = $_GET[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

/** A "contains" search in which % and _ are ordinary characters. */
function likePattern(string $search): string
{
    return '%' . addcslashes($search, '%_\\') . '%';
}

// ---------- login ----------

function createToken(string $userId): string
{
    $token = bin2hex(random_bytes(32));
    query('DELETE FROM tbl_tokens WHERE expires_at < NOW()');
    query(
        'INSERT INTO tbl_tokens (token_hash, user_id, expires_at)
         VALUES (?, ?, NOW() + INTERVAL ' . TOKEN_DAYS . ' DAY)',
        [hash('sha256', $token), $userId]
    );
    return $token;
}

function sentToken(): string
{
    // Some hosts move the header, see .htaccess
    $header = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
    return preg_match('/^Bearer\s+([0-9a-f]{64})$/i', $header, $match) ? $match[1] : '';
}

/** The logged-in user. The user id always comes from here, never from the request. */
function requireUser(): array
{
    $token = sentToken();
    $user = $token === '' ? false : query(
        'SELECT u.user_id, u.name, u.email, u.phone, u.reg_date
         FROM tbl_tokens t JOIN tbl_users u ON u.user_id = t.user_id
         WHERE t.token_hash = ? AND t.expires_at > NOW()',
        [hash('sha256', $token)]
    )->fetch();
    if (!$user) {
        fail('Please log in again', 401);
    }
    return $user;
}

// ---------- pets ----------

/** The pet with this id, if it is in the given category. */
function requirePet(string $category): array
{
    $petId = $_POST['pet_id'] ?? '';
    $pet = query(
        'SELECT pet_id, pet_name FROM tbl_pets WHERE pet_id = ? AND category = ?',
        [is_string($petId) ? $petId : '', $category]
    )->fetch();
    if (!$pet) {
        fail('This pet is no longer listed');
    }
    return $pet;
}

/** One page of pets, in the shape the app expects. */
function sendPetPage(string $columns, string $where, array $values): never
{
    $from = "FROM tbl_pets p JOIN tbl_users u ON p.user_id = u.user_id WHERE $where";
    $total = (int) query("SELECT COUNT(*) $from", $values)->fetchColumn();
    $pages = (int) ceil($total / RESULTS_PER_PAGE);
    $page = min(max(1, (int) queryText('curpage')), max(1, $pages));
    $offset = ($page - 1) * RESULTS_PER_PAGE;

    $pets = query(
        "SELECT $columns $from ORDER BY p.pet_id DESC LIMIT $offset, " . RESULTS_PER_PAGE,
        $values
    )->fetchAll();
    sendJsonResponse([
        'success' => true,
        'data' => $pets,
        'numofpage' => $pages,
        'numberofresult' => $total,
    ]);
}

// ---------- photos ----------

/** Checks that the upload really is a photo. Returns [bytes, file extension]. */
function decodeImage(mixed $base64): array
{
    $bytes = is_string($base64) ? base64_decode($base64, true) : false;
    if (!$bytes) {
        fail('The photo could not be read. Please choose another one.');
    }
    if (strlen($bytes) > MAX_IMAGE_BYTES) {
        fail('The photo is too large. Please choose a smaller one.');
    }
    $info = @getimagesizefromstring($bytes);
    $extensions = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif', IMAGETYPE_WEBP => 'webp'];
    if (!$info || !isset($extensions[$info[2]])) {
        fail('Please choose a JPG, PNG, GIF or WebP photo');
    }
    return [$bytes, $extensions[$info[2]]];
}

function saveFile(string $path, string $bytes): void
{
    if (@file_put_contents(__DIR__ . '/' . $path, $bytes, LOCK_EX) !== strlen($bytes)) {
        throw new RuntimeException("Could not save $path");
    }
}
