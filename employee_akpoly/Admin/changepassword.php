<?php
require_once __DIR__ . '/../inc/topbar.php';
if (empty($_SESSION['admin-username'])) {
    header('Location: login.php');
    exit;
}

$passwordError = '';
$passwordSuccess = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old = (string) ($_POST['current_password'] ?? '');
    $new = (string) ($_POST['new_password'] ?? '');
    $confirm = (string) ($_POST['confirm_password'] ?? '');
    if (!ems_valid_csrf($_POST['csrf_token'] ?? null)) {
        $passwordError = 'This form has expired. Refresh the page and try again.';
    } elseif (!ems_verify_password($old, (string) ($row_admin['password'] ?? ''))) {
        $passwordError = 'The current password is not correct.';
    } elseif (strlen($new) < 12 || strlen($new) > 128) {
        $passwordError = 'Choose a new password between 12 and 128 characters.';
    } elseif (!hash_equals($new, $confirm)) {
        $passwordError = 'The new passwords do not match.';
    } else {
        $update = $dbh->prepare('UPDATE users SET password = :password WHERE username = :username');
        $update->execute(['password' => password_hash($new, PASSWORD_DEFAULT), 'username' => $username]);
        session_regenerate_id(true);
        $passwordSuccess = 'Your password has been updated.';
    }
}

$emsCurrentRole = 'admin';
$emsActivePage = 'password';
$emsDisplayName = $admin_fullname ?: $username;
$appBase = ems_base_url();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Change administrator password · EMS</title>
  <link rel="icon" href="../image/logo.png">
  <link rel="stylesheet" href="../css/modern-ems.css">
</head>
<body class="ems-app">
  <?php require __DIR__ . '/../inc/app-sidebar.php'; ?>
  <main class="ems-main">
    <header class="ems-app-top"><span class="ems-breadcrumb">Workspace&nbsp; / &nbsp;<strong>Change password</strong></span><div class="ems-top-actions"><a class="ems-top-pill" href="index.php">← Back to overview</a></div></header>
    <div class="ems-app-content">
      <div class="ems-welcome-row"><div><h1>Change your password</h1><p>Choose a strong password you haven’t used for another account.</p></div></div>
      <section class="ems-panel" style="max-width:620px">
        <div class="ems-panel-head"><h2>Administrator security</h2></div>
        <div class="ems-panel-body">
          <?php if ($passwordError !== ''): ?><div class="ems-alert" role="alert"><?= ems_e($passwordError) ?></div><?php endif; ?>
          <?php if ($passwordSuccess !== ''): ?><div class="ems-alert ems-alert-success" role="status"><?= ems_e($passwordSuccess) ?></div><?php endif; ?>
          <form class="ems-form" method="post" action="">
            <input type="hidden" name="csrf_token" value="<?= ems_e(ems_csrf_token()) ?>">
            <div class="ems-field"><label for="current-password">Current password</label><input id="current-password" name="current_password" type="password" autocomplete="current-password" required maxlength="128"></div>
            <div class="ems-field"><label for="new-password">New password</label><input id="new-password" name="new_password" type="password" autocomplete="new-password" required minlength="12" maxlength="128"><span class="ems-field-hint">Use at least 12 characters.</span></div>
            <div class="ems-field"><label for="confirm-password">Confirm new password</label><input id="confirm-password" name="confirm_password" type="password" autocomplete="new-password" required minlength="12" maxlength="128"></div>
            <button class="ems-button" type="submit">Update password <span aria-hidden="true">→</span></button>
          </form>
        </div>
      </section>
    </div>
  </main>
</body>
</html>
