<?php $emsAuthBase = ems_base_url(); ?>
<aside class="ems-auth-aside">
  <a class="ems-brand" href="<?= ems_e($emsAuthBase) ?>index.html">
    <img src="<?= ems_e($emsAuthBase) ?>image/logo.png" alt="EMS logo">
    <span>EMS<small>People, made simpler</small></span>
  </a>
  <div class="ems-auth-message">
    <span class="ems-eyebrow"><i></i> Employee Management System</span>
    <h1><?= ems_e($emsAuthHeading ?? 'A better workday starts here.') ?></h1>
    <p><?= ems_e($emsAuthCopy ?? 'One secure place for your employee information and everyday HR tasks.') ?></p>
    <div class="ems-auth-benefits">
      <div class="ems-auth-benefit"><span>✓</span> Keep your work details in one place</div>
      <div class="ems-auth-benefit"><span>✓</span> Apply for leave and track requests</div>
      <div class="ems-auth-benefit"><span>✓</span> Get help from the EMS assistant</div>
    </div>
  </div>
  <footer>© <?= date('Y') ?> EMS · Employee Management System</footer>
</aside>
