<?php
require_once __DIR__ . '/../inc/env.php';

$dbHost = ems_env('DB_HOST', '127.0.0.1');
$dbPort = ems_env('DB_PORT', '3306');
$dbName = ems_env('DB_NAME', 'employee_akpoly');
$dbUser = ems_env('DB_USER', 'root');
$dbPass = ems_env('DB_PASS', '');

try {
    $dbh = new PDO(
        "mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset=utf8mb4",
        $dbUser,
        $dbPass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $exception) {
    error_log('EMS database connection failed: ' . $exception->getMessage());
    http_response_code(500);
    exit('EMS could not connect to its database. Check the server-side DB_HOST, DB_PORT, DB_NAME, DB_USER and DB_PASS settings.');
}
