<?= $this->extend('layouts/field') ?>
<?= $this->section('content') ?>
<?php $isPresent = $today && $today['status'] === 'present'; ?>
<div class="hbf-card" style="text-align:center">
  <h3 style="margin:0 0 4px"><?= $isPresent ? 'You are present today' : ($today ? 'Marked absent by admin' : 'Not marked present yet') ?></h3>
  <div style="font-size:30px;font-weight:800"><?= $done ?> / <?= $goal ?></div>
  <div class="hbf-muted">doctor calls today</div>
  <div class="hb-progress" style="margin:10px 0"><span style="width:<?= $goal ? min(100, round($done / $goal * 100)) : 0 ?>%"></span></div>
  <div class="hbf-muted">You are marked present automatically when you reach your daily call target.</div>
</div>

<h3 style="margin:18px 2px 8px;font-size:15px">Recent days</h3>
<div class="hbf-card" style="padding:6px 14px">
  <?php foreach ($history as $a): ?>
    <div class="hbf-kv"><span><?= esc(date('D, d M', strtotime($a['att_date']))) ?></span><b><?= $a['status'] === 'present' ? 'Present' : 'Absent' ?><?= $a['source'] === 'admin' ? ' · by admin' : ($a['calls'] !== null ? ' · ' . (int) $a['calls'] . ' calls' : '') ?></b></div>
  <?php endforeach; ?>
  <?php if (! $history): ?><div class="hbf-muted" style="padding:10px 0">No attendance yet.</div><?php endif; ?>
</div>
<?= $this->endSection() ?>
