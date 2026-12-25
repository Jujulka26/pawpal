<?php
// Tests the API against its own database and a pretend Billplz.
//   php server/tests/api_test.php
// Set DB_HOST, DB_PORT, DB_USER and DB_PASSWORD if they differ from XAMPP's.
// It makes a database and a folder of its own and removes both at the end.

$root = dirname(__DIR__, 2);
$work = sys_get_temp_dir() . '/pawpal_test_' . getmypid();
$db = [
    'db_host' => getenv('DB_HOST') ?: '127.0.0.1',
    'db_port' => getenv('DB_PORT') ?: '3306',
    'db_user' => getenv('DB_USER') ?: 'root',
    'db_password' => getenv('DB_PASSWORD') ?: '',
    'db_name' => 'pawpal_test_' . getmypid(),
];
$failed = 0;
$servers = [];

function check(string $what, bool $ok, mixed $got = null): void
{
    global $failed;
    echo $ok ? "ok    $what\n" : "FAIL  $what   " . json_encode($got) . "\n";
    $failed += $ok ? 0 : 1;
}

function copyFolder(string $from, string $to): void
{
    mkdir($to, 0777, true);
    foreach (array_diff(scandir($from), ['.', '..', 'config.php']) as $name) {
        is_dir("$from/$name") ? copyFolder("$from/$name", "$to/$name") : copy("$from/$name", "$to/$name");
    }
}

function removeFolder(string $path): void
{
    foreach (array_diff(scandir($path), ['.', '..']) as $name) {
        is_dir("$path/$name") ? removeFolder("$path/$name") : unlink("$path/$name");
    }
    rmdir($path);
}

function startServer(string $folder): string
{
    global $servers, $work;
    $socket = stream_socket_server('tcp://127.0.0.1:0');
    $address = stream_socket_get_name($socket, false);
    fclose($socket);
    $log = ['file', "$work/server.log", 'a'];
    $servers[] = proc_open([PHP_BINARY, '-S', $address, '-t', $folder], [['pipe', 'r'], $log, $log], $pipes);
    for ($i = 0; $i < 50 && !@fsockopen('127.0.0.1', (int) explode(':', $address)[1]); $i++) {
        usleep(100000);
    }
    return "http://$address";
}

function call(string $method, string $file, array $data = [], string $token = ''): array
{
    global $api;
    $url = "$api/$file" . ($method === 'GET' && $data ? '?' . http_build_query($data) : '');
    $request = curl_init($url);
    curl_setopt_array($request, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => $token ? ["Authorization: Bearer $token"] : [],
    ]);
    if ($method === 'POST') {
        curl_setopt($request, CURLOPT_POSTFIELDS, http_build_query($data));
    }
    $text = (string) curl_exec($request);
    $json = json_decode($text, true);
    return (is_array($json) ? $json : []) + ['status' => curl_getinfo($request, CURLINFO_RESPONSE_CODE), 'text' => $text];
}

function login(string $email, string $password = 'demo1234'): array
{
    return call('POST', 'login_user.php', ['email' => $email, 'password' => $password]);
}

function sign(array $parts): string
{
    sort($parts, SORT_STRING | SORT_FLAG_CASE);
    return hash_hmac('sha256', implode('|', $parts), 'test-signature-key');
}

function importSql(PDO $pdo, string $sql): void
{
    $statement = $pdo->query($sql);
    while ($statement->nextRowset()) { // also reports an error in a later statement
    }
}

$connect = fn (string $name = '') => new PDO(
    "mysql:host={$db['db_host']};port={$db['db_port']};charset=utf8mb4" . ($name ? ";dbname=$name" : ''),
    $db['db_user'],
    $db['db_password'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => true]
);

$admin = $connect();
$admin->exec("CREATE DATABASE `{$db['db_name']}`");
try {
    importSql($connect($db['db_name']), file_get_contents("$root/database/pawpal.sql"));
    copyFolder("$root/server/pawpal/api", "$work/api");
    mkdir("$work/billplz");
    file_put_contents("$work/billplz/bills.php", '<?php
        file_put_contents(__DIR__ . "/last.json", json_encode($_POST));
        $id = "bill" . bin2hex(random_bytes(4));
        echo json_encode(($_POST["amount"] ?? 0) == 13 ? ["error" => "no"] : ["id" => $id, "url" => "https://pay.test/$id"]);');
    $billplz = startServer("$work/billplz");
    file_put_contents("$work/api/config.php", '<?php return ' . var_export($db + [
        'billplz_url' => "$billplz/bills.php",
        'billplz_api_key' => 'test',
        'billplz_collection_id' => 'test',
        'billplz_x_signature' => 'test-signature-key',
        'public_url' => 'https://pawpal.test/api',
    ], true) . ';');
    $api = startServer("$work/api");
    $pdo = $connect($db['db_name']);
    $count = fn (string $sql) => (int) $pdo->query($sql)->fetchColumn();
    $photo = base64_encode(file_get_contents(glob("$root/server/pawpal/api/uploads/*.jpg")[0]));

    // ---------- login ----------
    $owner = login('owner@example.com');
    check('login works', ($owner['success'] ?? false) && strlen($owner['token'] ?? '') === 64, $owner);
    check('login never returns the password', !str_contains($owner['text'], 'password'));
    check('ids stay text for the app', ($owner['data'][0]['user_id'] ?? null) === '1');
    check('wrong password is refused', login('owner@example.com', 'nope')['success'] === false);
    check('unknown email is refused', login('nobody@example.com')['success'] === false);
    foreach (["owner@example.com' -- ", "' OR '1'='1", "' OR 1=1 -- "] as $attack) {
        check("login SQL injection: $attack", login($attack, 'x')['success'] === false);
    }
    $token = $owner['token'];
    $donor = login('donor@example.com')['token'];

    $pdo->exec("UPDATE tbl_users SET password = SHA1('oldpass1') WHERE user_id = 2");
    check('an account from the first version still logs in', login('donor@example.com', 'oldpass1')['success'] === true);
    check('its password is then stored safely', $count("SELECT password LIKE '$%' FROM tbl_users WHERE user_id = 2") === 1);
    check('and still works the next time', login('donor@example.com', 'oldpass1')['success'] === true);

    // ---------- register ----------
    $new = ['name' => "Siti O'Neil <b>", 'email' => 'siti@example.com', 'phone' => '0100000003', 'password' => 'secret 123'];
    check('register works', call('POST', 'register_user.php', $new)['success'] === true);
    check('the new account can log in', ($siti = login('siti@example.com', 'secret 123'))['success'] === true);
    check('a name with a quote is kept', $siti['data'][0]['name'] === "Siti O'Neil <b>", $siti);
    check('same email is refused', call('POST', 'register_user.php', $new)['message'] === 'Email already registered');
    check('short password is refused', call('POST', 'register_user.php', ['email' => 'a@b.com', 'password' => '123'] + $new)['success'] === false);
    check('bad email is refused', call('POST', 'register_user.php', ['email' => 'nope'] + $new)['success'] === false);

    // ---------- only your own data ----------
    foreach (['get_user_profile.php', 'get_my_pets.php', 'get_my_donations.php'] as $file) {
        check("$file needs a login", call('GET', $file, ['userid' => 1, 'user_id' => 1])['status'] === 401);
        check("$file refuses a made-up token", call('GET', $file, [], str_repeat('a', 64))['status'] === 401);
    }
    foreach (['submit_pet.php', 'submit_adoption.php', 'submit_donation.php', 'update_profile.php', 'payment.php'] as $file) {
        check("$file needs a login", call('POST', $file, ['user_id' => 1, 'userid' => 1])['status'] === 401);
        check("$file refuses GET", call('GET', $file, [], $token)['status'] === 405);
    }
    $profile = call('GET', 'get_user_profile.php', ['userid' => 1], $donor);
    check('asking for another user gives your own profile', $profile['data'][0]['user_id'] === '2', $profile);

    // ---------- profile ----------
    $update = ['userid' => 1, 'name' => 'New Name', 'phone' => '0109999999', 'image' => 'NA'];
    check('profile update works', call('POST', 'update_profile.php', $update, $siti['token'])['success'] === true);
    check('another user is never changed', $count("SELECT COUNT(*) FROM tbl_users WHERE user_id = 1 AND name = 'Demo Owner'") === 1);
    check('profile photo is saved', call('POST', 'update_profile.php', ['image' => $photo] + $update, $siti['token'])['success'] === true
        && is_file("$work/api/profiles/profile_{$siti['data'][0]['user_id']}.jpg"));
    check('a program is not accepted as a photo', call('POST', 'update_profile.php', ['image' => base64_encode('<?php echo 1;')] + $update, $siti['token'])['success'] === false);

    // ---------- pets ----------
    $list = call('GET', 'get_public_pets_listing.php');
    check('public list shows the first page', count($list['data']) === 10 && $list['numofpage'] === 2, $list);
    check('public list hides email, phone and location', !preg_match('/"(email|phone|lat|lng|password)"/', $list['text']));
    check('second page', count(call('GET', 'get_public_pets_listing.php', ['curpage' => 2])['data']) === 1);
    check('odd page numbers do not break it', count(call('GET', 'get_public_pets_listing.php', ['curpage' => -3])['data']) === 10);
    check('type filter', count(call('GET', 'get_public_pets_listing.php', ['type' => 'Rabbit'])['data']) === 2);
    check('search', call('GET', 'get_public_pets_listing.php', ['search' => 'rabbit'])['numberofresult'] === 2);
    check('% is an ordinary character in a search', call('GET', 'get_public_pets_listing.php', ['search' => '%'])['data'] === []);
    check('search SQL injection', call('GET', 'get_public_pets_listing.php', ['search' => "' UNION SELECT * FROM tbl_users -- "])['data'] === []);

    $pet = [
        'user_id' => 1, 'pet_name' => "Mimi's 猫 🐱", 'pet_type' => 'Cat', 'pet_gender' => 'Female', 'pet_age' => '2',
        'pet_health' => 'Healthy', 'category' => 'Adoption', 'description' => 'Say "hi"', 'lat' => '3.1', 'lng' => '101.6',
        'image_paths' => [$photo, $photo],
    ];
    check('submit a pet', ($r = call('POST', 'submit_pet.php', $pet, $donor))['success'] === true, $r);
    $mine = call('GET', 'get_my_pets.php', ['user_id' => 1], $donor);
    check('it belongs to the logged-in user', count($mine['data']) === 1 && $mine['data'][0]['pet_name'] === "Mimi's 猫 🐱", $mine);
    $paths = explode(',', $mine['data'][0]['image_paths']);
    check('both photos are saved', count($paths) === 2 && is_file("$work/api/$paths[0]") && is_file("$work/api/$paths[1]"));
    $files = count(glob("$work/api/uploads/*"));
    check('no photo is refused', call('POST', 'submit_pet.php', ['image_paths' => []] + $pet, $donor)['success'] === false);
    check('a fake photo is refused', call('POST', 'submit_pet.php', ['image_paths' => [$photo, base64_encode('<?php')]] + $pet, $donor)['success'] === false);
    check('bad age is refused', call('POST', 'submit_pet.php', ['pet_age' => 'x'] + $pet, $donor)['success'] === false);
    check('refused pets leave no photos behind', count(glob("$work/api/uploads/*")) === $files);

    // ---------- adoption and donations ----------
    check('adoption request', call('POST', 'submit_adoption.php', ['pet_id' => 11, 'motivation' => "I'm ready"], $donor)['success'] === true);
    check('only for a pet up for adoption', call('POST', 'submit_adoption.php', ['pet_id' => 10, 'motivation' => 'x'], $donor)['success'] === false);
    check('unknown pet is refused', call('POST', 'submit_adoption.php', ['pet_id' => 9999, 'motivation' => 'x'], $donor)['success'] === false);
    $gift = ['pet_id' => 10, 'donation_type' => 'Food', 'description' => '2kg', 'amount' => '500'];
    check('food donation', call('POST', 'submit_donation.php', $gift, $donor)['success'] === true);
    check('its amount is always 0', $count('SELECT SUM(amount) FROM tbl_donations WHERE description = "2kg"') === 0);
    check('money cannot be claimed without paying', call('POST', 'submit_donation.php', ['donation_type' => 'Money'] + $gift, $donor)['success'] === false);
    check('history shows only your own', count(call('GET', 'get_my_donations.php', [], $donor)['data']) === 4
        && call('GET', 'get_my_donations.php', [], $token)['data'] === []);

    // ---------- payment ----------
    $money = "SELECT COUNT(*) FROM tbl_donations WHERE donation_type = 'Money'";
    $before = $count($money);
    $bill = call('POST', 'payment.php', ['pet_id' => 10, 'amount' => 1250, 'userid' => 1], $donor);
    check('payment page is created', ($bill['success'] ?? false) && str_starts_with($bill['url'], 'https://pay.test/'), $bill);
    $sent = json_decode(file_get_contents("$work/billplz/last.json"), true);
    check('Billplz gets the logged-in user and the amount', $sent['email'] === 'donor@example.com' && $sent['amount'] === '1250', $sent);
    check('nothing is recorded before paying', $count($money) === $before);
    check('zero is refused', call('POST', 'payment.php', ['pet_id' => 10, 'amount' => 0], $donor)['success'] === false);
    check('a Billplz problem gives a clear message', str_contains(call('POST', 'payment.php', ['pet_id' => 10, 'amount' => 13], $donor)['message'] ?? '', 'not been charged'));

    $id = basename($bill['url']);
    $back = function (string $paid, ?string $signature = null, array $extra = []) use ($id) {
        $fields = ['id' => $id, 'paid' => $paid, 'paid_at' => '2026-01-10 00:59:50 +0800'] + $extra;
        $parts = array_map(fn ($k, $v) => "billplz$k$v", array_keys($fields), $fields);
        return call('GET', 'payment_update.php', ['billplz' => $fields + ['x_signature' => $signature ?? sign($parts)], 'credit' => 99999, 'userid' => 1]);
    };
    check('a forged receipt is refused', $back('true', str_repeat('0', 64))['status'] === 400 && $count($money) === $before);
    check('a failed payment records nothing', str_contains($back('false')['text'], 'Failed') && $count($money) === $before);
    $page = $back('true');
    check('a paid bill shows the real amount', str_contains($page['text'], 'RM 12.50') && str_contains($page['text'], 'Success'), $page['text']);
    check('and records the donation', $count($money) === $before + 1
        && $count('SELECT COUNT(*) FROM tbl_donations WHERE amount = 12.50 AND user_id = 2 AND pet_id = 10') === 1);
    $back('true', null, ['transaction_id' => 'T1', 'transaction_status' => 'completed']);
    $posted = ['id' => $id, 'paid' => 'true', 'paid_amount' => '1250', 'mobile' => ''];
    $signed = ['x_signature' => sign(array_map(fn ($k, $v) => $k . $v, array_keys($posted), $posted))];
    check('Billplz calling as well is accepted', call('POST', 'payment_callback.php', $posted + $signed)['success'] === true);
    check('but the donation is recorded once', $count($money) === $before + 1);
    check('a forged call is refused', call('POST', 'payment_callback.php', $posted + ['x_signature' => 'x'])['status'] === 403);

    $second = basename(call('POST', 'payment.php', ['pet_id' => 10, 'amount' => 300], $siti['token'])['url']);
    $posted['id'] = $second;
    call('POST', 'payment_callback.php', $posted + ['x_signature' => sign(array_map(fn ($k, $v) => $k . $v, array_keys($posted), $posted))]);
    check('recorded when the donor closes the app early', $count("$money AND amount = 3.00") === 1);

    // ---------- logout, expiry, errors ----------
    call('POST', 'logout_user.php', [], $siti['token']);
    check('logout ends the login', call('GET', 'get_user_profile.php', [], $siti['token'])['status'] === 401);
    $pdo->exec('UPDATE tbl_tokens SET expires_at = NOW() - INTERVAL 1 DAY');
    check('old logins expire', call('GET', 'get_user_profile.php', [], $token)['status'] === 401);
    $pdo->exec('RENAME TABLE tbl_users TO tbl_away');
    $error = login('owner@example.com');
    check('errors do not show the details', $error['status'] === 500 && !preg_match('/tbl_|SQL/', $error['text']), $error['text']);

    // ---------- upgrading a first version database ----------
    $pdo->exec('RENAME TABLE tbl_away TO tbl_users; DROP TABLE tbl_tokens, tbl_payments;
        ALTER TABLE tbl_users DROP INDEX email; ALTER TABLE tbl_pets DROP INDEX user_id; ALTER TABLE tbl_donations DROP INDEX user_id');
    foreach ([1, 2] as $time) {
        importSql($connect($db['db_name']), file_get_contents("$root/database/upgrade.sql"));
    }
    check('upgrade.sql works, also twice', login('owner@example.com')['success'] === true);
} finally {
    foreach ($servers as $server) {
        proc_terminate($server);
        proc_close($server);
    }
    $admin->exec("DROP DATABASE `{$db['db_name']}`");
    is_dir($work) && removeFolder($work);
}
echo $failed ? "\n$failed failed\n" : "\nAll passed\n";
exit($failed ? 1 : 0);
