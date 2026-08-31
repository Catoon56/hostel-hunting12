<?php
/**
 * Database connection (PDO).
 * Edit these four constants to match your environment.
 */
define('DB_HOST', 'sql310.infinityfree.com');
define('DB_NAME', 'if0_41909892_iaa_hostels');
define('DB_USER', 'if0_41909892');
define('DB_PASS', '3ybj2O3qMBf');

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }
    return $pdo;
}
