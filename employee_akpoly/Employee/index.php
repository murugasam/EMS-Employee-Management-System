<?php
require_once __DIR__ . '/../inc/topbar.php';
if (empty($_SESSION['login_email'])) {
    header('Location: ../Account/Login.php');
    exit;
}
if (empty($rowaccess)) {
    header('Location: logout.php');
    exit;
}

$email = (string) $_SESSION['login_email'];
$countStatement = $dbh->prepare('SELECT COUNT(*) FROM tblleave WHERE email = :email');
$countStatement->execute(['email' => $email]);
$leaveCount = (int) $countStatement->fetchColumn();
$recentStatement = $dbh->prepare('SELECT leaveID, start_date, end_date, status, reason FROM tblleave WHERE email = :email ORDER BY ID DESC LIMIT 5');
$recentStatement->execute(['email' => $email]);
$recentLeaves = $recentStatement->fetchAll();

$emsCurrentRole = 'employee';
$emsActivePage = 'overview';
$emsDisplayName = $fullname ?: 'Employee';
$displayDate = date('l, j F Y');
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#f5f7fb">
  <title>Employee workspace · EMS</title>
  <link rel="icon" href="../image/logo.png">
  <link rel="stylesheet" href="../css/modern-ems.css">
</head>
<body class="ems-app">
  <?php require __DIR__ . '/../inc/app-sidebar.php'; ?>
  <main class="ems-main">
    <header class="ems-app-top"><span class="ems-breadcrumb">Workspace&nbsp; / &nbsp;<strong>Overview</strong></span><div class="ems-top-actions"><a class="ems-top-pill" href="../Assistant/index.php"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 3v3m0 12v3M3 12h3m12 0h3m-12-8 2 5 5 2-5 2-2 5-2-5-5-2 5-2z"/></svg>Ask EMS AI</a><span class="ems-date-label"><?= ems_e($displayDate) ?></span></div></header>
    <div class="ems-app-content">
      <div class="ems-welcome-row"><div><h1>Welcome back, <?= ems_e($fullname ?: 'there') ?></h1><p>Here’s a quick look at your employee workspace.</p></div><a class="ems-button" href="apply_leave.php">Apply for leave <span aria-hidden="true">→</span></a></div>

      <section class="ems-stat-grid" aria-label="Employee summary">
        <article class="ems-stat-card"><span class="ems-stat-label">Employee ID <span class="ems-stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M7 9h4m-4 3h3m5-3h2m-2 3h2"/></svg></span></span><strong class="ems-stat-value" style="font-size:17px"><?= ems_e($employeeID ?: '—') ?></strong><small class="ems-stat-note">Your staff reference</small></article>
        <article class="ems-stat-card"><span class="ems-stat-label">Department <span class="ems-stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 9h1m4 0h1m-6 4h1m4 0h1m-4 8v-4h2v4"/></svg></span></span><strong class="ems-stat-value" style="font-size:18px"><?= ems_e($rowaccess['dept'] ?? '—') ?></strong><small class="ems-stat-note">Your team</small></article>
        <article class="ems-stat-card"><span class="ems-stat-label">Leave requests <span class="ems-stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="4" width="18" height="17" rx="3"/><path d="M16 2v4M8 2v4M3 9h18m4 4h3"/></svg></span></span><strong class="ems-stat-value"><?= $leaveCount ?></strong><small class="ems-stat-note">All requests submitted</small></article>
        <article class="ems-stat-card"><span class="ems-stat-label">Current leave status <span class="ems-stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11z"/><path d="m9 12 2 2 4-4"/></svg></span></span><strong class="ems-stat-value" style="font-size:16px"><?= ems_e($leave_status ?: 'Not on leave') ?></strong><small class="ems-stat-note">Based on your latest record</small></article>
      </section>

      <div class="ems-content-grid">
        <section class="ems-panel">
          <div class="ems-panel-head"><h2>Recent leave activity</h2><a href="leave_history.php">View leave history →</a></div>
          <?php if ($recentLeaves): ?>
            <div class="ems-panel-body" style="overflow-x:auto"><table class="ems-table"><thead><tr><th>Request</th><th>Dates</th><th>Reason</th><th>Status</th></tr></thead><tbody>
              <?php foreach ($recentLeaves as $leave): ?>
                <?php $status = strtolower((string) $leave['status']); $badge = $status === 'approved' ? '' : ($status === 'declined' ? ' ems-badge-declined' : ' ems-badge-pending'); ?>
                <tr><td><?= ems_e($leave['leaveID']) ?></td><td><?= ems_e($leave['start_date']) ?> – <?= ems_e($leave['end_date']) ?></td><td><?= ems_e($leave['reason']) ?></td><td><span class="ems-badge<?= $badge ?>"><?= ems_e($leave['status']) ?></span></td></tr>
              <?php endforeach; ?>
            </tbody></table></div>
          <?php else: ?><div class="ems-empty">No leave requests yet. When you apply, you’ll see them here.</div><?php endif; ?>
        </section>

        <section class="ems-panel">
          <div class="ems-panel-head"><h2>Quick links</h2></div>
          <div class="ems-panel-body"><div class="ems-quick-grid">
            <a class="ems-quick-link" href="apply_leave.php"><span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M7 3v3m10-3v3M4 9h16M5 5h14a1 1 0 0 1 1 1v13H4V6a1 1 0 0 1 1-1zm7 6v5m-2.5-2.5h5"/></svg></span><span><strong>Apply for leave</strong><small>Send a new request</small></span></a>
            <a class="ems-quick-link" href="profile.php"><span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg></span><span><strong>My profile</strong><small>Review your information</small></span></a>
            <a class="ems-quick-link" href="../Assistant/index.php"><span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 3v3m0 12v3M3 12h3m12 0h3M12 8l1.1 2.9L16 12l-2.9 1.1L12 16l-1.1-2.9L8 12l2.9-1.1L12 8z"/></svg></span><span><strong>Ask EMS AI</strong><small>Get help with HR workflows</small></span></a>
          </div></div>
        </section>
      </div>

      <section class="ems-assistant-banner"><div><h2>Meet your EMS assistant</h2><p>Get help finding the right page, understanding how to apply for leave or drafting a routine HR message. Don’t share confidential details in chat.</p></div><a class="ems-button" href="../Assistant/index.php">Open assistant <span aria-hidden="true">→</span></a></section>
    </div>
  </main>
</body>
</html>
