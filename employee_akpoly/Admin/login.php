<?php
require_once __DIR__ . '/../inc/security.php';
require_once __DIR__ . '/../database/connect.php';

if (!empty($_SESSION['admin-username'])) {
    header('Location: index.php');
    exit;
}

$error = '';
$username = '';
$flash = ems_take_flash();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (!ems_valid_csrf($_POST['csrf_token'] ?? null)) {
        $error = 'This form has expired. Refresh the page and try again.';
    } elseif ($username === '' || $password === '') {
        $error = 'Enter your username and password.';
    } else {
        $statement = $dbh->prepare('SELECT username, password FROM users WHERE username = :username LIMIT 1');
        $statement->execute(['username' => $username]);
        $admin = $statement->fetch();

        if ($admin && ems_verify_password($password, (string) $admin['password'])) {
            if (ems_is_legacy_password((string) $admin['password'])) {
                $upgrade = $dbh->prepare('UPDATE users SET password = :password WHERE username = :username');
                $upgrade->execute(['password' => password_hash($password, PASSWORD_DEFAULT), 'username' => $admin['username']]);
            }
            session_regenerate_id(true);
            unset($_SESSION['login_email']);
            $_SESSION['admin-username'] = $admin['username'];
            header('Location: index.php');
            exit;
        }
        $error = 'We couldn’t sign you in with those details. Check them and try again.';
    }
}

$emsAuthHeading = 'People operations, in one clear view.';
$emsAuthCopy = 'Review leave activity, manage administrator accounts and keep the team’s daily HR workflows moving.';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#111b3a">
  <title>HR administrator sign in · EMS</title>
  <link rel="icon" href="../image/logo.png">
  <link rel="stylesheet" href="../css/modern-ems.css">
</head>
<body>
  <div class="ems-auth-page">
    <?php require __DIR__ . '/../inc/auth-aside.php'; ?>
    <main class="ems-auth-main">
      <section class="ems-auth-card" aria-labelledby="auth-title">
        <a class="ems-brand" href="../index.html"><img src="../image/logo.png" alt="EMS logo"><span>EMS<small>HR administrator</small></span></a>
        <h2 class="ems-auth-title" id="auth-title">Administrator sign in</h2>
        <p class="ems-auth-subtitle">Use your EMS administrator account to continue.</p>
        <?php if ($flash): ?><div class="ems-alert ems-alert-success" role="status"><?= ems_e($flash['message']) ?></div><?php endif; ?>
        <?php if ($error !== ''): ?><div class="ems-alert" role="alert"><?= ems_e($error) ?></div><?php endif; ?>
        <form class="ems-form" method="post" action="" autocomplete="on">
          <input type="hidden" name="csrf_token" value="<?= ems_e(ems_csrf_token()) ?>">
          <div class="ems-field"><label for="username">Username</label><input id="username" name="username" type="text" autocomplete="username" placeholder="Administrator username" value="<?= ems_e($username) ?>" required maxlength="40"></div>
          <div class="ems-field"><label for="password">Password</label><input id="password" name="password" type="password" autocomplete="current-password" placeholder="Enter your password" required maxlength="128"></div>
          <button class="ems-button ems-auth-submit" type="submit">Sign in to EMS <span aria-hidden="true">→</span></button>
        </form>
        <div class="ems-auth-links"><a href="../Account/Login.php">Employee sign in</a><span>Need access? Contact your EMS system owner.</span></div>
        <div class="ems-security-note"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 3 20 6v5c0 5-3.4 8.2-8 10-4.6-1.8-8-5-8-10V6z"/><path d="m9 12 2 2 4-4"/></svg><span>Administrator access is limited to authorized EMS accounts.</span></div>
      </section>
    </main>
  </div>
</body>
</html>
