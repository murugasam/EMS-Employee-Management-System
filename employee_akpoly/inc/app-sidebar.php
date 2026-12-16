<?php
$emsAppBase = ems_base_url();
$emsInitial = '';
foreach (preg_split('/\s+/', trim((string) $emsDisplayName), -1, PREG_SPLIT_NO_EMPTY) as $namePart) {
    $emsInitial .= strtoupper(substr($namePart, 0, 1));
    if (strlen($emsInitial) >= 2) {
        break;
    }
}
if ($emsInitial === '') {
    $emsInitial = $emsCurrentRole === 'admin' ? 'HR' : 'EM';
}
$emsNavItems = $emsCurrentRole === 'admin'
    ? [
        ['label' => 'Overview', 'href' => 'Admin/index.php', 'key' => 'overview', 'icon' => 'M3 3h7v7H3zM14 3h7v5h-7zM14 12h7v9h-7zM3 14h7v7H3z'],
        ['label' => 'Leave requests', 'href' => 'Admin/leave_record.php', 'key' => 'leave', 'icon' => 'M7 3v3m10-3v3M4 9h16M5 5h14a1 1 0 0 1 1 1v13H4V6a1 1 0 0 1 1-1zm3 8h3m-3 4h6'],
        ['label' => 'Admin accounts', 'href' => 'Admin/user-record.php', 'key' => 'users', 'icon' => 'M16 20v-1.5a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4V20m5-9a4 4 0 1 0 0-8 4 4 0 0 0 0 8zm6-7a4 4 0 0 1 0 7.7m2 3.8a4 4 0 0 1 3 3.8V20'],
        ['label' => 'My profile', 'href' => 'Admin/edit_profile.php', 'key' => 'profile', 'icon' => 'M20 21a8 8 0 0 0-16 0m8-10a5 5 0 1 0 0-10 5 5 0 0 0 0 10z'],
        ['label' => 'Change password', 'href' => 'Admin/changepassword.php', 'key' => 'password', 'icon' => 'M7 10V7a5 5 0 0 1 10 0v3m-12 0h14v11H5z'],
    ]
    : [
        ['label' => 'Overview', 'href' => 'Employee/index.php', 'key' => 'overview', 'icon' => 'M3 3h7v7H3zM14 3h7v5h-7zM14 12h7v9h-7zM3 14h7v7H3z'],
        ['label' => 'My profile', 'href' => 'Employee/profile.php', 'key' => 'profile', 'icon' => 'M20 21a8 8 0 0 0-16 0m8-10a5 5 0 1 0 0-10 5 5 0 0 0 0 10z'],
        ['label' => 'Apply for leave', 'href' => 'Employee/apply_leave.php', 'key' => 'apply', 'icon' => 'M7 3v3m10-3v3M4 9h16M5 5h14a1 1 0 0 1 1 1v13H4V6a1 1 0 0 1 1-1zm7 6v5m-2.5-2.5h5'],
        ['label' => 'Leave history', 'href' => 'Employee/leave_history.php', 'key' => 'history', 'icon' => 'M3 12a9 9 0 1 0 2.64-6.36L3 8m0-5v5h5m4-1v5l3 2'],
        ['label' => 'Change password', 'href' => 'Employee/changepassword.php', 'key' => 'password', 'icon' => 'M7 10V7a5 5 0 0 1 10 0v3m-12 0h14v11H5z'],
    ];
?>
<aside class="ems-app-sidebar">
  <a class="ems-brand" href="<?= ems_e($emsAppBase . ($emsCurrentRole === 'admin' ? 'Admin/index.php' : 'Employee/index.php')) ?>">
    <img src="<?= ems_e($emsAppBase) ?>image/logo.png" alt="EMS logo">
    <span>EMS<small>People, made simpler</small></span>
  </a>
  <p class="ems-side-label">Workspace</p>
  <nav class="ems-side-nav" aria-label="Workspace navigation">
    <?php foreach ($emsNavItems as $item): ?>
      <a class="<?= $emsActivePage === $item['key'] ? 'active' : '' ?>" href="<?= ems_e($emsAppBase . $item['href']) ?>" <?= $emsActivePage === $item['key'] ? 'aria-current="page"' : '' ?>>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="<?= ems_e($item['icon']) ?>"/></svg>
        <span><?= ems_e($item['label']) ?></span>
      </a>
    <?php endforeach; ?>
    <a class="<?= $emsActivePage === 'assistant' ? 'active' : '' ?>" href="<?= ems_e($emsAppBase . 'Assistant/index.php') ?>" <?= $emsActivePage === 'assistant' ? 'aria-current="page"' : '' ?>>
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v3m0 12v3M3 12h3m12 0h3M5.6 5.6l2.1 2.1m8.6 8.6 2.1 2.1m0-12.8-2.1 2.1m-8.6 8.6-2.1 2.1M12 8l1.1 2.9L16 12l-2.9 1.1L12 16l-1.1-2.9L8 12l2.9-1.1L12 8z"/></svg>
      <span>AI Assistant</span>
    </a>
  </nav>
  <div class="ems-side-spacer"></div>
  <div class="ems-side-help"><strong>Need a hand?</strong><p>Get quick help with everyday people operations.</p><a href="<?= ems_e($emsAppBase) ?>Assistant/index.php">Ask the EMS assistant →</a></div>
  <div class="ems-user-chip">
    <span class="ems-user-initials"><?= ems_e($emsInitial) ?></span>
    <span class="ems-user-details"><strong><?= ems_e($emsDisplayName) ?></strong><small><?= $emsCurrentRole === 'admin' ? 'HR administrator' : 'Employee' ?></small></span>
    <a class="ems-user-logout" href="<?= ems_e($emsAppBase . ($emsCurrentRole === 'admin' ? 'Admin/logout.php' : 'Employee/logout.php')) ?>" aria-label="Sign out">↗</a>
  </div>
</aside>
