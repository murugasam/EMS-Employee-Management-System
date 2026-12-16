<?php
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/../database/connect.php';
require_once __DIR__ . '/../database/connect2.php';

date_default_timezone_set('Africa/Lagos');
$current_date = date('Y-m-d H:i:s');
$sitename = 'EMS — Employee Management System';
$logo = 'image/logo.png';
$logo2 = 'image/logo.png';

$rowaccess = [];
$row_admin = [];
$fullname = $phone = $photo = $email = $employeeID = '';
$leave_status = $basic_salary = $gross_pay = '';
$username = $admin_fullname = $admin_photo = '';

if (!empty($_SESSION['login_email'])) {
    $email = (string) $_SESSION['login_email'];
    $employeeStatement = $dbh->prepare('SELECT * FROM tblemployee WHERE email = :email LIMIT 1');
    $employeeStatement->execute(['email' => $email]);
    $rowaccess = $employeeStatement->fetch() ?: [];
    $fullname = $rowaccess['fullname'] ?? '';
    $phone = $rowaccess['phone'] ?? '';
    $photo = $rowaccess['photo'] ?? 'uploadImage/Profile/default.png';
    $employeeID = $rowaccess['employeeID'] ?? '';
    $leave_status = $rowaccess['leave_status'] ?? '';
    $basic_salary = $rowaccess['basic_salary'] ?? '';
    $gross_pay = $rowaccess['gross_pay'] ?? '';
}

if (!empty($_SESSION['admin-username'])) {
    $username = (string) $_SESSION['admin-username'];
    $adminStatement = $dbh->prepare('SELECT * FROM users WHERE username = :username LIMIT 1');
    $adminStatement->execute(['username' => $username]);
    $row_admin = $adminStatement->fetch() ?: [];
    $admin_fullname = $row_admin['fullname'] ?? '';
    $admin_photo = $row_admin['photo'] ?? 'uploadImage/Profile/User.png';
}
