<?php
require_once __DIR__ . '/../inc/env.php';

$mysqliHost = ems_env('DB_HOST', '127.0.0.1');
$mysqliPort = (int) ems_env('DB_PORT', '3306');
$mysqliName = ems_env('DB_NAME', 'employee_akpoly');
$mysqliUser = ems_env('DB_USER', 'root');
$mysqliPass = ems_env('DB_PASS', '');

$conn = mysqli_init();
if (!$conn || !$conn->real_connect($mysqliHost, $mysqliUser, $mysqliPass, $mysqliName, $mysqliPort)) {
    error_log('EMS MySQLi database connection failed: ' . ($conn ? $conn->connect_error : 'mysqli_init failed'));
    http_response_code(500);
    exit('EMS could not connect to its database. Check the server-side DB_HOST, DB_PORT, DB_NAME, DB_USER and DB_PASS settings.');
}
$conn->set_charset('utf8mb4');
