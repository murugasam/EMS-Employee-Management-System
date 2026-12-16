<?php
require_once __DIR__ . '/../inc/security.php';
require_once __DIR__ . '/../database/connect.php';

if (!empty($_SESSION['login_email'])) {
    header('Location: ../Employee/index.php');
    exit;
}

$error = '';
$values = [
    'fullname' => '', 'email' => '', 'sex' => '', 'dob' => '', 'phone' => '',
    'dept' => '', 'employee_type' => '', 'qualification' => '', 'basic_salary' => '', 'address' => '',
];
$departments = ['HR', 'IT', 'Accounts', 'Admin', 'Operations', 'Academic', 'Bursary'];
$employmentTypes = ['Full-Time', 'Part-time', 'Internship', 'Work from home'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($values as $key => $_) {
        $values[$key] = trim((string) ($_POST[$key] ?? ''));
    }
    $password = (string) ($_POST['password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

    if (!ems_valid_csrf($_POST['csrf_token'] ?? null)) {
        $error = 'This form has expired. Refresh the page and try again.';
    } elseif (strlen($values['fullname']) < 2 || strlen($values['fullname']) > 300) {
        $error = 'Enter your full name (2–120 characters).';
    } elseif (!filter_var($values['email'], FILTER_VALIDATE_EMAIL) || strlen($values['email']) > 100) {
        $error = 'Enter a valid work email address.';
    } elseif (strlen($password) < 10 || strlen($password) > 128) {
        $error = 'Choose a password between 10 and 128 characters.';
    } elseif (!hash_equals($password, $confirmPassword)) {
        $error = 'Your passwords do not match.';
    } elseif (!in_array($values['sex'], ['Male', 'Female'], true)) {
        $error = 'Choose an option for sex.';
    } elseif (!in_array($values['dept'], $departments, true) || !in_array($values['employee_type'], $employmentTypes, true)) {
        $error = 'Choose a department and employment type.';
    } elseif ($values['dob'] === '' || strtotime($values['dob']) === false || strtotime($values['dob']) > time()) {
        $error = 'Enter a valid date of birth.';
    } elseif ($values['phone'] === '' || strlen($values['phone']) > 30) {
        $error = 'Enter a valid phone number.';
    } elseif (!is_numeric($values['basic_salary']) || (float) $values['basic_salary'] < 0 || (float) $values['basic_salary'] > 999999999) {
        $error = 'Enter a valid basic salary.';
    } elseif (strlen($values['address']) > 100 || strlen($values['qualification']) > 100) {
        $error = 'Address or qualification is too long.';
    } else {
        $checkEmail = $dbh->prepare('SELECT 1 FROM tblemployee WHERE email = :email LIMIT 1');
        $checkEmail->execute(['email' => $values['email']]);
        if ($checkEmail->fetchColumn()) {
            $error = 'An account with that email already exists. Sign in or contact your administrator.';
        }
    }

    $uploadedPhoto = null;
    if ($error === '' && isset($_FILES['photo']) && $_FILES['photo']['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($_FILES['photo']['error'] !== UPLOAD_ERR_OK || $_FILES['photo']['size'] > 3 * 1024 * 1024) {
            $error = 'Choose an image smaller than 3 MB.';
        } else {
            $imageInfo = @getimagesize($_FILES['photo']['tmp_name']);
            $allowedMimes = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            $mime = $imageInfo['mime'] ?? '';
            if (!isset($allowedMimes[$mime])) {
                $error = 'Upload a JPG, PNG or WebP image.';
            } else {
                $photoName = bin2hex(random_bytes(16)) . '.' . $allowedMimes[$mime];
                $photoDirectory = __DIR__ . '/../uploadImage/Profile';
                if (!is_dir($photoDirectory) && !mkdir($photoDirectory, 0755, true) && !is_dir($photoDirectory)) {
                    $error = 'Photo upload is unavailable right now.';
                } elseif (!move_uploaded_file($_FILES['photo']['tmp_name'], $photoDirectory . '/' . $photoName)) {
                    $error = 'We could not save that photo. Please try again.';
                } else {
                    $uploadedPhoto = 'uploadImage/Profile/' . $photoName;
                }
            }
        }
    }

    if ($error === '') {
        $employeeId = 'EMS/' . date('Y') . '/' . strtoupper(bin2hex(random_bytes(3)));
        $photoPath = $uploadedPhoto ?? 'uploadImage/Profile/default.png';
        try {
            $insert = $dbh->prepare(
                'INSERT INTO tblemployee
                    (employeeID, fullname, password, sex, email, dob, phone, address, qualification, dept,
                     employee_type, date_appointment, basic_salary, gross_pay, status, leave_status, photo)
                 VALUES
                    (:employeeID, :fullname, :password, :sex, :email, :dob, :phone, :address, :qualification, :dept,
                     :employee_type, :date_appointment, :basic_salary, :gross_pay, :status, :leave_status, :photo)'
            );
            $insert->execute([
                'employeeID' => $employeeId,
                'fullname' => $values['fullname'],
                'password' => password_hash($password, PASSWORD_DEFAULT),
                'sex' => $values['sex'],
                'email' => $values['email'],
                'dob' => $values['dob'],
                'phone' => $values['phone'],
                'address' => $values['address'],
                'qualification' => $values['qualification'],
                'dept' => $values['dept'],
                'employee_type' => $values['employee_type'],
                'date_appointment' => date('Y-m-d'),
                'basic_salary' => number_format((float) $values['basic_salary'], 2, '.', ''),
                'gross_pay' => number_format((float) $values['basic_salary'], 2, '.', ''),
                'status' => '1',
                'leave_status' => 'Not on Leave',
                'photo' => $photoPath,
            ]);
            ems_set_flash('success', 'Your employee account is ready. Sign in with your new details.');
            header('Location: Login.php');
            exit;
        } catch (PDOException $exception) {
            if ($uploadedPhoto !== null && is_file(__DIR__ . '/../' . $uploadedPhoto)) {
                @unlink(__DIR__ . '/../' . $uploadedPhoto);
            }
            error_log('EMS employee registration failed: ' . $exception->getMessage());
            $error = 'We could not create your account. Please check your details and try again.';
        }
    }
}

$emsAuthHeading = 'Your work life, all in one place.';
$emsAuthCopy = 'Create an employee account to manage your information, follow leave requests and use the EMS assistant.';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#111b3a">
  <title>Create employee account · EMS</title>
  <link rel="icon" href="../image/logo.png">
  <link rel="stylesheet" href="../css/modern-ems.css">
</head>
<body>
  <div class="ems-auth-page">
    <?php require __DIR__ . '/../inc/auth-aside.php'; ?>
    <main class="ems-auth-main">
      <section class="ems-auth-card" aria-labelledby="auth-title">
        <a class="ems-brand" href="../index.html"><img src="../image/logo.png" alt="EMS logo"><span>EMS<small>Employee portal</small></span></a>
        <h2 class="ems-auth-title" id="auth-title">Create your account</h2>
        <p class="ems-auth-subtitle">Add your details to get started. Your information stays in the EMS employee system.</p>
        <?php if ($error !== ''): ?><div class="ems-alert" role="alert"><?= ems_e($error) ?></div><?php endif; ?>
        <form class="ems-form" method="post" action="" enctype="multipart/form-data" autocomplete="on">
          <input type="hidden" name="csrf_token" value="<?= ems_e(ems_csrf_token()) ?>">
          <div class="ems-form-grid">
            <div class="ems-field ems-full"><label for="fullname">Full name</label><input id="fullname" name="fullname" type="text" autocomplete="name" placeholder="Your full name" value="<?= ems_e($values['fullname']) ?>" required maxlength="120"></div>
            <div class="ems-field"><label for="email">Work email</label><input id="email" name="email" type="email" autocomplete="email" placeholder="you@company.com" value="<?= ems_e($values['email']) ?>" required maxlength="100"></div>
            <div class="ems-field"><label for="phone">Phone number</label><input id="phone" name="phone" type="tel" autocomplete="tel" placeholder="Phone number" value="<?= ems_e($values['phone']) ?>" required maxlength="30"></div>
            <div class="ems-field"><label for="password">Password</label><input id="password" name="password" type="password" autocomplete="new-password" placeholder="At least 10 characters" required minlength="10" maxlength="128"></div>
            <div class="ems-field"><label for="confirm_password">Confirm password</label><input id="confirm_password" name="confirm_password" type="password" autocomplete="new-password" placeholder="Enter it again" required minlength="10" maxlength="128"></div>
            <div class="ems-field"><label for="sex">Sex</label><select id="sex" name="sex" required><option value="">Select</option><option value="Male" <?= $values['sex'] === 'Male' ? 'selected' : '' ?>>Male</option><option value="Female" <?= $values['sex'] === 'Female' ? 'selected' : '' ?>>Female</option></select></div>
            <div class="ems-field"><label for="dob">Date of birth</label><input id="dob" name="dob" type="date" value="<?= ems_e($values['dob']) ?>" required></div>
            <div class="ems-field"><label for="dept">Department</label><select id="dept" name="dept" required><option value="">Select department</option><?php foreach ($departments as $department): ?><option value="<?= ems_e($department) ?>" <?= $values['dept'] === $department ? 'selected' : '' ?>><?= ems_e($department) ?></option><?php endforeach; ?></select></div>
            <div class="ems-field"><label for="employee_type">Employment type</label><select id="employee_type" name="employee_type" required><option value="">Select type</option><?php foreach ($employmentTypes as $type): ?><option value="<?= ems_e($type) ?>" <?= $values['employee_type'] === $type ? 'selected' : '' ?>><?= ems_e($type) ?></option><?php endforeach; ?></select></div>
            <div class="ems-field"><label for="qualification">Qualification</label><input id="qualification" name="qualification" type="text" placeholder="e.g. BSc, HND" value="<?= ems_e($values['qualification']) ?>" maxlength="100"></div>
            <div class="ems-field"><label for="basic_salary">Basic salary</label><input id="basic_salary" name="basic_salary" type="number" min="0" step="0.01" placeholder="0.00" value="<?= ems_e($values['basic_salary']) ?>" required></div>
            <div class="ems-field ems-full"><label for="address">Address</label><textarea id="address" name="address" placeholder="Residential address" maxlength="250" required><?= ems_e($values['address']) ?></textarea></div>
            <div class="ems-field ems-full"><label for="photo">Profile photo <span class="ems-field-hint">(optional, JPG / PNG / WebP, up to 3 MB)</span></label><input id="photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp"></div>
          </div>
          <button class="ems-button ems-auth-submit" type="submit">Create employee account <span aria-hidden="true">→</span></button>
        </form>
        <div class="ems-auth-links"><span>Already registered? <a href="Login.php">Sign in</a></span><a href="../index.html">Back to home</a></div>
        <div class="ems-security-note"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 3 20 6v5c0 5-3.4 8.2-8 10-4.6-1.8-8-5-8-10V6z"/><path d="m9 12 2 2 4-4"/></svg><span>Your password is stored as a secure hash and is never shown in your profile.</span></div>
      </section>
    </main>
  </div>
</body>
</html>
