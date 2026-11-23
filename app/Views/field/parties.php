<?= $this->extend('layouts/field') ?>
<?= $this->section('content') ?>
<div class="hbf-seg">
  <a class="<?= $type === 'doctors' ? 'on' : '' ?>" href="<?= site_url('field/doctors') ?>">Doctors</a>
  <a class="<?= $type === 'chemists' ? 'on' : '' ?>" href="<?= site_url('field/chemists') ?>">Chemists</a>
</div>
<?php foreach ($rows as $r): ?>
  <div class="hbf-card">
    <div class="hbf-row"><h3><?= esc($r[$c['name']]) ?></h3><?= status_badge($r['status']) ?></div>
    <div class="hbf-muted"><?= esc($r['specialty'] ?? $r['owner_name'] ?? '') ?> · <?= esc($r['area']) ?></div>
    <?php if ($r['return_reason'] && in_array($r['status'], ['returned', 'rejected'], true)): ?>
      <div class="hbf-flash error" style="margin:8px 0 0">Reason: <?= esc($r['return_reason']) ?></div><?php endif; ?>
  </div>
<?php endforeach; ?>
<?php if (! $rows): ?><div class="hbf-card hbf-muted" style="text-align:center">Nothing here yet.</div><?php endif; ?>
<a class="hbf-fab" href="<?= site_url("field/$type/new") ?>" aria-label="Request new"><?= icon('plus', 26) ?></a>
<?= $this->endSection() ?>
