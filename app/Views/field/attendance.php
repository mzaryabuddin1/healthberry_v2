<?= $this->extend('layouts/field') ?>
<?= $this->section('content') ?>
<div id="hbfRoot"><div class="hbf-card hbf-muted" style="text-align:center">Loading...</div></div>

<h3 style="margin:18px 2px 8px;font-size:15px">Last 14 days</h3>
<div class="hbf-card" style="padding:6px 14px">
  <?php foreach ($history as $a): ?>
    <div class="hbf-kv"><span><?= esc(date('D, d M', strtotime($a['att_date']))) ?></span><b><?= esc(date('H:i', strtotime($a['marked_at']))) ?><?= $a['distance_m'] !== null ? ' · ' . round((float) $a['distance_m']) . ' m from point' : '' ?></b></div>
  <?php endforeach; ?>
  <?php if (! $history): ?><div class="hbf-muted" style="padding:10px 0">No attendance marked yet.</div><?php endif; ?>
</div>
<?= $this->endSection() ?>
