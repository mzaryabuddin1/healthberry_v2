<?= $this->extend('layouts/field') ?>
<?= $this->section('content') ?>
<div class="hbf-card" style="text-align:center">
  <?= view('partials/my_photo', ['u' => $user, 'ui' => 'hbf']) ?>
  <h3 style="margin-top:10px"><?= esc($user['name']) ?></h3>
  <div class="hbf-muted"><?= esc(role_label($user['role'])) ?> · <?= esc($user['login_id']) ?></div>
  <?php if ($user['mobile']): ?><div class="hbf-muted"><?= esc($user['mobile']) ?></div><?php endif; ?>
</div>

<div class="hbf-card hbf-install" data-install style="align-items:center;gap:10px">
  <div style="flex:1"><b>Install app</b><div class="hbf-muted">Add Healthberry Track to your home screen.</div></div>
  <button class="hbf-btn sm" data-install-btn>Install</button>
</div>

<?php foreach ($targets as $t): ?>
  <div class="hbf-card">
    <h3>Target <?= esc(date('d M', strtotime($t['period_start']))) ?> - <?= esc(date('d M', strtotime($t['period_end']))) ?></h3>
    <div class="hbf-kv"><span>Target</span><b><?= money($t['amount']) ?></b></div>
    <div class="hbf-kv"><span>Approved sales</span><b><?= money($t['achieved']) ?></b></div>
    <div class="hbf-kv"><span>Remaining</span><b><?= money($t['remaining']) ?></b></div>
    <div class="hb-progress" style="margin-top:8px"><span style="width:<?= min(100, $t['percent']) ?>%"></span></div>
    <div class="hbf-muted" style="margin-top:4px"><?= $t['percent'] ?>% achieved</div>
  </div>
<?php endforeach; ?>

<a class="hbf-btn alt" style="margin-bottom:10px" href="<?= site_url('field/progress') ?>"><?= icon('target', 18) ?> My progress</a>
<a class="hbf-btn alt" style="margin-bottom:10px" href="<?= site_url('field/attendance') ?>"><?= icon('clock', 18) ?> Attendance</a>
<a class="hbf-btn alt" style="margin-bottom:10px" href="<?= site_url('field/leaves') ?>"><?= icon('calendar', 18) ?> Leave</a>
<a class="hbf-btn alt" style="margin-bottom:10px" href="<?= site_url('field/plan') ?>"><?= icon('calendar', 18) ?> Plan my visits</a>
<a class="hbf-btn alt" style="margin-bottom:10px" href="<?= site_url('field/doctors') ?>"><?= icon('user', 18) ?> <?= $me['role'] === 'field_user' ? 'Doctors' : 'Doctors in my city' ?></a>
<a class="hbf-btn alt" style="margin-bottom:10px" href="<?= site_url('field/catalogue') ?>"><?= icon('pill', 18) ?> Product catalogue</a>
<?php if ($me['role'] === 'manager'): ?>
<a class="hbf-btn alt" style="margin-bottom:10px" href="<?= site_url('field/doctors') ?>"><?= icon('user', 18) ?> Doctors (add new)</a>
<a class="hbf-btn alt" style="margin-bottom:10px" href="<?= site_url('field/chemists') ?>"><?= icon('package', 18) ?> Chemists (add new)</a>
<?php endif; ?>
<a class="hbf-btn alt" style="margin-bottom:10px" href="<?= site_url('field/gifts') ?>"><?= icon('gift', 18) ?> My gifts</a>
<?php if ($me['role'] === 'manager'): ?><a class="hbf-btn alt" style="margin-bottom:10px" href="<?= site_url('admin') ?>">Open back office</a><?php endif; ?>
<a class="hbf-btn danger" data-logout href="<?= site_url('logout') ?>"><?= icon('log-out', 18) ?> Sign out</a>
<?= $this->endSection() ?>
