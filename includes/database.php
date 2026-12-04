<?php
/**
 * Database connection (PDO).
 *
 * Lives in includes/, which is blocked from direct web access by
 * includes/.htaccess. Even if it were requested directly it produces no output.
 */

$db_host = 'localhost';
$db_name = 'db2325154';
$db_user = '2325154';
$db_pass = 'Strawberry06@_';

try {
    $pdo = new PDO(
        "mysql:host=$db_host;dbname=$db_name;charset=utf8mb4",
        $db_user,
        $db_pass,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // throw on SQL errors
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false, // real prepared statements (SQL injection protection)
        ]
    );
} catch (PDOException $e) {
    error_log('Database connection failed: ' . $e->getMessage());
    http_response_code(500);
    exit('The database is currently unavailable. Please try again later.');
}

// Credentials are no longer needed once connected.
unset($db_host, $db_name, $db_user, $db_pass);
