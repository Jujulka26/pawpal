<?php
// The passwords and keys live in config.php, which is not in git.
// Copy config.sample.php to config.php and fill it in.

function config(string $key): string
{
    static $config = null;
    if ($config === null) {
        $file = __DIR__ . '/config.php';
        if (!is_file($file)) {
            throw new RuntimeException('config.php is missing. Copy config.sample.php and fill it in.');
        }
        $config = require $file;
    }
    return (string) ($config[$key] ?? '');
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO(
            sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
                config('db_host'),
                config('db_port') ?: '3306',
                config('db_name')
            ),
            config('db_user'),
            config('db_password'),
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_STRINGIFY_FETCHES => true, // the app reads every value as text
            ]
        );
    }
    return $pdo;
}
