<?php
require_once __DIR__ . '/../inc/topbar.php';
if (empty($_SESSION['admin-username'])) {
    header('Location: login.php');
    exit;
}
if (empty($row_admin)) {
    header('Location: logout.php');
    exit;
}

$employeeCount = (int) $dbh->query('SELECT COUNT(*) FROM tblemployee')->fetchColumn();
$leaveCount = (int) $dbh->query('SELECT COUNT(*) FROM tblleave')->fetchColumn();
$pendingCount = (int) $dbh->query("SELECT COUNT(*) FROM tblleave WHERE LOWER(status) = 'pending'")->fetchColumn();
$approvedCount = (int) $dbh->query("SELECT COUNT(*) FROM tblleave WHERE LOWER(status) = 'approved'")->fetchColumn();
$recentLeaves = $dbh->query(
    'SELECT l.leaveID, l.start_date, l.end_date, l.reason, l.status, e.fullname, e.dept
     FROM tblleave l LEFT JOIN tblemployee e ON e.email = l.email
     ORDER BY l.ID DESC LIMIT 7'
)->fetchAll();

$emsCurrentRole = 'admin';
$emsActivePage = 'overview';
$emsDisplayName = $admin_fullname ?: $username ?: 'Administrator';
$displayDate = date('l, j F Y');
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#f5f7fb">
  <title>HR workspace · EMS</title>
  <link rel="icon" href="../image/logo.png">
  <link rel="stylesheet" href="../css/modern-ems.css">
</head>
<body class="ems-app">
  <?php require __DIR__ . '/../inc/app-sidebar.php'; ?>
  <main class="ems-main">
    <header class="ems-app-top"><span class="ems-breadcrumb">Workspace&nbsp; / &nbsp;<strong>Overview</strong></span><div class="ems-top-actions"><a class="ems-top-pill" href="../Assistant/index.php"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 3v3m0 12v3M3 12h3m12 0h3m-12-8 2 5 5 2-5 2-2 5-2-5-5-2 5-2z"/></svg>Ask EMS AI</a><span class="ems-date-label"><?= ems_e($displayDate) ?></span></div></header>
    <div class="ems-app-content">
      <div class="ems-welcome-row"><div><h1>Good to see you, <?= ems_e($admin_fullname ?: 'Administrator') ?></h1><p>Keep leave activity and administrator access moving.</p></div><a class="ems-button" href="leave_record.php">Review leave requests <span aria-hidden="true">→</span></a></div>

      <section class="ems-stat-grid" aria-label="HR overview">
        <article class="ems-stat-card"><span class="ems-stat-label">Employees <span class="ems-stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="9" cy="8" r="3.5"/><path d="M2.8 20a6.2 6.2 0 0 1 12.4 0M17 5.2a3.4 3.4 0 0 1 0 6.6m1 2.5a5.2 5.2 0 0 1 3.2 4.8"/></svg></span></span><strong class="ems-stat-value"><?= $employeeCount ?></strong><small class="ems-stat-note">Registered employee records</small></article>
        <article class="ems-stat-card"><span class="ems-stat-label">Leave requests <span class="ems-stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="4" width="18" height="17" rx="3"/><path d="M16 2v4M8 2v4M3 9h18m4 4h3"/></svg></span></span><strong class="ems-stat-value"><?= $leaveCount ?></strong><small class="ems-stat-note">Across the workspace</small></article>
        <article class="ems-stat-card"><span class="ems-stat-label">Awaiting review <span class="ems-stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span></span><strong class="ems-stat-value"><?= $pendingCount ?></strong><small class="ems-stat-note">Pending decisions</small></article>
        <article class="ems-stat-card"><span class="ems-stat-label">Approved leave <span class="ems-stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="m8 12 2.5 2.5L16 9"/></svg></span></span><strong class="ems-stat-value"><?= $approvedCount ?></strong><small class="ems-stat-note">Approved requests</small></article>
      </section>

      <div class="ems-content-grid">
        <section class="ems-panel">
          <div class="ems-panel-head"><h2>Recent leave activity</h2><a href="leave_record.php">Manage all requests →</a></div>
          <?php if ($recentLeaves): ?>
            <div class="ems-panel-body" style="overflow-x:auto"><table class="ems-table"><thead><tr><th>Employee</th><th>Department</th><th>Dates</th><th>Status</th></tr></thead><tbody>
              <?php foreach ($recentLeaves as $leave): ?>
                <?php $status = strtolower((string) $leave['status']); $badge = $status === 'approved' ? '' : ($status === 'declined' ? ' ems-badge-declined' : ' ems-badge-pending'); ?>
                <tr><td><?= ems_e($leave['fullname'] ?: $leave['leaveID']) ?></td><td><?= ems_e($leave['dept'] ?: '—') ?></td><td><?= ems_e($leave['start_date']) ?> – <?= ems_e($leave['end_date']) ?></td><td><span class="ems-badge<?= $badge ?>"><?= ems_e($leave['status']) ?></span></td></tr>
              <?php endforeach; ?>
            </tbody></table></div>
          <?php else: ?><div class="ems-empty">No leave requests have been submitted yet.</div><?php endif; ?>
        </section>

        <section class="ems-panel">
          <div class="ems-panel-head"><h2>Quick links</h2></div>
          <div class="ems-panel-body"><div class="ems-quick-grid">
            <a class="ems-quick-link" href="leave_record.php"><span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="4" width="18" height="17" rx="3"/><path d="M16 2v4M8 2v4M3 9h18m4 4h3"/></svg></span><span><strong>Review leave</strong><small>Approve or decline requests</small></span></a>
            <a class="ems-quick-link" href="user-record.php"><span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="9" cy="8" r="3.5"/><path d="M2.8 20a6.2 6.2 0 0 1 12.4 0M17 5.2a3.4 3.4 0 0 1 0 6.6m1 2.5a5.2 5.2 0 0 1 3.2 4.8"/></svg></span><span><strong>Administrator accounts</strong><small>Review system access</small></span></a>
            <a class="ems-quick-link" href="add-admin.php"><span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 5v14m-7-7h14"/></svg></span><span><strong>Add administrator</strong><small>Grant HR workspace access</small></span></a>
          </div></div>
        </section>
      </div>

      <section class="ems-assistant-banner"><div><h2>Ask the EMS assistant</h2><p>Find help with leave workflows, administrator tasks and the right place to go. It does not read or change employee records.</p></div><a class="ems-button" href="../Assistant/index.php">Open assistant <span aria-hidden="true">→</span></a></section>
    </div>
  </main>
</body>
</html>
