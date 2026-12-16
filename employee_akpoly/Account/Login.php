<?php
require_once __DIR__ . '/../inc/security.php';
require_once __DIR__ . '/../database/connect.php';

if (!empty($_SESSION['login_email'])) {
    header('Location: ../Employee/index.php');
    exit;
}
if (!empty($_SESSION['admin-username'])) {
    header('Location: ../Admin/index.php');
    exit;
}

$error = '';
$email = '';
$flash = ems_take_flash();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (!ems_valid_csrf($_POST['csrf_token'] ?? null)) {
        $error = 'This form has expired. Refresh the page and try again.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        $error = 'Enter a valid email address and password.';
    } else {
        $statement = $dbh->prepare('SELECT email, password FROM tblemployee WHERE email = :email LIMIT 1');
        $statement->execute(['email' => $email]);
        $employee = $statement->fetch();

        if ($employee && ems_verify_password($password, (string) $employee['password'])) {
            if (ems_is_legacy_password((string) $employee['password'])) {
                $upgrade = $dbh->prepare('UPDATE tblemployee SET password = :password WHERE email = :email');
                $upgrade->execute(['password' => password_hash($password, PASSWORD_DEFAULT), 'email' => $employee['email']]);
            }
            session_regenerate_id(true);
            unset($_SESSION['admin-username']);
            $_SESSION['login_email'] = $employee['email'];
            header('Location: ../Employee/index.php');
            exit;
        }
        $error = 'We couldn’t sign you in with those details. Check them and try again.';
    }
}

$emsAuthHeading = 'Good to have you back.';
$emsAuthCopy = 'Sign in to manage your profile, take care of leave requests and get support when you need it.';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#111b3a">
  <title>Employee sign in · EMS</title>
  <link rel="icon" href="../image/logo.png">
  <link rel="stylesheet" href="../css/modern-ems.css">
</head>
<body>
  <div class="ems-auth-page">
    <?php require __DIR__ . '/../inc/auth-aside.php'; ?>
    <main class="ems-auth-main">
      <section class="ems-auth-card" aria-labelledby="auth-title">
        <a class="ems-brand" href="../index.html"><img src="../image/logo.png" alt="EMS logo"><span>EMS<small>Employee portal</small></span></a>
        <h2 class="ems-auth-title" id="auth-title">Welcome back</h2>
        <p class="ems-auth-subtitle">Sign in with your employee account to continue.</p>
        <?php if ($flash): ?><div class="ems-alert ems-alert-success" role="status"><?= ems_e($flash['message']) ?></div><?php endif; ?>
        <?php if ($error !== ''): ?><div class="ems-alert" role="alert"><?= ems_e($error) ?></div><?php endif; ?>
        <form class="ems-form" method="post" action="" autocomplete="on">
          <input type="hidden" name="csrf_token" value="<?= ems_e(ems_csrf_token()) ?>">
          <div class="ems-field"><label for="email">Work email</label><input id="email" name="email" type="email" autocomplete="username" placeholder="you@company.com" value="<?= ems_e($email) ?>" required maxlength="100"></div>
          <div class="ems-field"><label for="password">Password</label><input id="password" name="password" type="password" autocomplete="current-password" placeholder="Enter your password" required maxlength="128"></div>
          <button class="ems-button ems-auth-submit" type="submit">Sign in <span aria-hidden="true">→</span></button>
        </form>
        <div class="ems-auth-links"><span>New to EMS? <a href="registration.php">Create an account</a></span><a href="../Admin/login.php">HR administrator →</a></div>
        <div class="ems-security-note"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 3 20 6v5c0 5-3.4 8.2-8 10-4.6-1.8-8-5-8-10V6z"/><path d="m9 12 2 2 4-4"/></svg><span>Your account is protected by secure sign-in. If you need access, contact your EMS administrator.</span></div>
      </section>
    </main>
  </div>
</body>
</html>
