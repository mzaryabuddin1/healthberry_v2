<?= $this->extend('layouts/field') ?>
<?= $this->section('content') ?>
<?php if ($leaveToday): ?>
  <a class="hbf-card" style="display:block;text-decoration:none;color:inherit" href="<?= site_url('field/leaves') ?>"><b>You are on <?= esc(strtolower(\App\Libraries\Leaves::label($leaveToday))) ?> leave today.</b></a>
<?php endif; ?>
<?php
$pct     = $goal > 0 ? min(100, round($done / $goal * 100)) : 0;
$byAdmin = $att && $att['source'] === 'admin';
$present = $att ? $att['status'] === 'present' : false;
$status  = $present ? 'Present' . ($byAdmin ? ' (marked by admin)' : ' - target complete')
    : ($byAdmin ? 'Marked absent by admin' : ($done >= $goal ? 'Present - target complete' : ($goal - $done) . ' more doctor call(s) to be marked present'));
?>

<div class="hbf-hero">
  <div class="hbf-muted" style="color:#cfe9d8">Today's attendance</div>
  <div class="big"><?= $done ?>/<?= $goal ?> doctors</div>
  <div class="hbf-muted" style="color:#cfe9d8"><?= esc($status) ?></div>
  <div class="progress"><span style="width:<?= $pct ?>%"></span></div>
</div>

<?php foreach ($targets as $t):
    $upcoming = $t['period_start'] > date('Y-m-d');
    $reached  = $t['percent'] >= 100; ?>
  <div class="hbf-card hbf-target">
    <div class="hbf-row"><h3><?= icon('target', 18) ?> Sales target</h3><b class="pct"><?= $t['percent'] ?>%</b></div>
    <div class="hbf-muted"><?= esc(date('d M', strtotime($t['period_start']))) ?> - <?= esc(date('d M Y', strtotime($t['period_end']))) ?><?= $upcoming ? ' · starts soon' : '' ?></div>
    <div class="hb-progress" style="margin:10px 0"><span style="width:<?= min(100, $t['percent']) ?>%"></span></div>
    <div class="hbf-kv"><span>Target</span><b><?= money($t['amount']) ?></b></div>
    <div class="hbf-kv"><span>Completed (approved sales)</span><b><?= money($t['achieved']) ?></b></div>
    <div class="hbf-kv"><span>Remaining</span><b><?= $reached ? 'Target completed' : money($t['remaining']) ?></b></div>
  </div>
<?php endforeach; ?>
<?php if (! $targets): ?>
  <div class="hbf-card hbf-target">
    <h3><?= icon('target', 18) ?> Sales target</h3>
    <div class="hbf-muted">No sales target is set for you right now.</div>
  </div>
<?php endif; ?>

<div class="hbf-card hbf-install" data-install style="align-items:center;gap:10px">
  <div style="flex:1"><b>Install Healthberry Track</b><div class="hbf-muted">Add to your home screen for quick access.</div></div>
  <button class="hbf-btn sm" data-install-btn><?= icon('download', 16) ?> Install</button>
</div>

<div class="hbf-tiles">
  <a class="hbf-tile" href="<?= site_url('field/visits') ?>"><div class="ico"><?= icon('calendar') ?></div><b><?= count($visits) ?></b><span>Visits today</span></a>
  <a class="hbf-tile" href="<?= site_url('field/invoices') ?>"><div class="ico"><?= icon('receipt') ?></div><b><?= $invPending ?><?= $invReturned ? ' <small style="color:#d12626;font-size:13px">+' . $invReturned . ' returned</small>' : '' ?></b><span>Invoices in review</span></a>
  <a class="hbf-tile" href="<?= site_url('field/gifts') ?>"><div class="ico"><?= icon('gift') ?></div><b><?= $gifts ?></b><span>Gifts with you</span></a>
  <a class="hbf-tile" href="<?= site_url('field/doctors') ?>"><div class="ico"><?= icon('users') ?></div><b><?= icon('plus', 20) ?></b><span>Doctors &amp; chemists</span></a>
</div>

<h3 style="margin:16px 2px 8px;font-size:16px;color:#383838">My own visits</h3>
<div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:10px">
  <a class="hbf-btn" href="<?= site_url('field/plan') ?>"><?= icon('calendar', 18) ?> Plan my visits</a>
  <a class="hbf-btn alt" href="<?= site_url('field/doctors') ?>"><?= icon('phone', 18) ?> Call a doctor</a>
</div>
<?php foreach ($visits as $v): ?>
  <a class="hbf-card" style="display:block;text-decoration:none;color:inherit" href="<?= site_url('field/visits/' . $v['id']) ?>">
    <div class="hbf-row"><h3><?= esc($v['doctor_name'] ? doctor_label($v['doctor_name'], $v['doctor_city'] ?? '') : $v['chemist_name']) ?></h3><?= status_badge($v['status']) ?></div>
    <div class="hbf-muted"><?= esc($v['clinic_name'] ?? ucfirst($v['target_type'])) ?><?= $v['window_start'] ? ' · ' . substr($v['window_start'], 0, 5) . '-' . substr((string) $v['window_end'], 0, 5) : '' ?></div>
  </a>
<?php endforeach; ?>
<?php if (! $visits): ?><div class="hbf-card hbf-muted" style="text-align:center">No visits planned for today.</div><?php endif; ?>
<?= $this->endSection() ?>
