<?= $this->extend('layouts/field') ?>
<?= $this->section('content') ?>
<div class="hbf-seg">
  <?php foreach (['today' => 'Today', 'week' => 'Week', 'month' => 'Month'] as $k => $l): ?>
    <a class="<?= $tab === $k ? 'on' : '' ?>" href="<?= site_url('field/visits?tab=' . $k) ?>"><?= $l ?></a>
  <?php endforeach; ?>
</div>
<?php $last = null; foreach ($rows as $v): ?>
  <?php if ($tab !== 'today' && $last !== $v['visit_date']): $last = $v['visit_date']; ?>
    <div class="hbf-muted" style="margin:10px 2px 6px;font-weight:700"><?= esc(date('l, d M', strtotime($v['visit_date']))) ?></div>
  <?php endif; ?>
  <a class="hbf-card" style="display:block;text-decoration:none;color:inherit" href="<?= site_url('field/visits/' . $v['id']) ?>">
    <div class="hbf-row"><h3><?= esc($v['doctor_name'] ?? $v['chemist_name']) ?></h3><?= status_badge($v['status']) ?></div>
    <div class="hbf-muted"><?= esc($v['clinic_name'] ?? ucfirst($v['target_type'])) ?><?= $v['window_start'] ? ' · ' . substr($v['window_start'], 0, 5) . '-' . substr((string) $v['window_end'], 0, 5) : '' ?></div>
    <?php if ($v['exception_status'] === 'pending'): ?><div class="hbf-muted" style="color:#8a5a00;margin-top:4px">GPS exception awaiting review</div><?php endif; ?>
  </a>
<?php endforeach; ?>
<?php if (! $rows): ?><div class="hbf-card hbf-muted" style="text-align:center">No visits in this period.</div><?php endif; ?>
<?= $this->endSection() ?>
