<?php
// Copy this file to config.php and fill it in. config.php is ignored by git.
return [
    'db_host' => 'localhost',
    'db_port' => '3306',
    'db_name' => 'pawpal',
    'db_user' => 'root',
    'db_password' => '',

    // Billplz. Use https://www.billplz.com/api/v3/bills for real payments.
    'billplz_url' => 'https://www.billplz-sandbox.com/api/v3/bills',
    'billplz_api_key' => '',
    'billplz_collection_id' => '',
    'billplz_x_signature' => '',

    // The public address of this folder. Billplz only accepts https here.
    'public_url' => 'https://example.com/pawpal/api',
];
