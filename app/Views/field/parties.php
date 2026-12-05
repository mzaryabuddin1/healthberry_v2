<?= $this->extend('layouts/field') ?>
<?= $this->section('content') ?>
<div class="hbf-seg">
  <a class="<?= $type === 'doctors' ? 'on' : '' ?>" href="<?= site_url('field/doctors') ?>">Doctors</a>
  <a class="<?= $type === 'chemists' ? 'on' : '' ?>" href="<?= site_url('field/chemists') ?>">Street chemists</a>
</div>
<p class="hbf-note ok"><?= $type === 'chemists'
  ? 'Street chemists stand on their own. A street sale does not need a doctor.'
  : 'When you add a doctor, pick a chemist if this doctor works with a shop.' ?></p>
<?php foreach ($rows as $r): ?>
  <div class="hbf-card">
    <div class="hbf-row"><h3><?= esc($r[$c['name']]) ?></h3><?= status_badge($r['status']) ?></div>
    <div class="hbf-muted"><?= esc($r['specialty'] ?? $r['owner_name'] ?? '') ?> · <?= esc($r['area']) ?></div>
    <?php if ($type === 'doctors' && ! empty($r['chemist_name'])): ?><div class="hbf-muted">Chemist: <?= esc($r['chemist_name']) ?></div><?php endif; ?>
    <?php $t = []; foreach ([['morning_from', 'morning_to'], ['evening_from', 'evening_to'], ['open_from', 'open_to']] as [$a, $b]) { if (! empty($r[$a])) { $t[] = substr($r[$a], 0, 5) . '-' . substr((string) $r[$b], 0, 5); } } ?>
    <?php if ($t): ?><div class="hbf-muted"><?= esc(($r['clinic_days'] ?? $r['open_days'] ?? '') . ' · ' . implode(' / ', $t)) ?></div><?php endif; ?>
    <?php if ($r['return_reason'] && in_array($r['status'], ['returned', 'rejected'], true)): ?>
      <div class="hbf-flash error" style="margin:8px 0 0">Reason: <?= esc($r['return_reason']) ?></div><?php endif; ?>
  </div>
<?php endforeach; ?>
<?php if (! $rows): ?><div class="hbf-card hbf-muted" style="text-align:center">Nothing here yet.</div><?php endif; ?>
<a class="hbf-fab" href="<?= site_url("field/$type/new") ?>" aria-label="Request new"><?= icon('plus', 26) ?></a>
<?= $this->endSection() ?>
