<?= $this->extend('layouts/field') ?>
<?= $this->section('content') ?>
<div class="hbf-seg">
  <a class="<?= $type === 'doctors' ? 'on' : '' ?>" href="<?= site_url('field/doctors') ?>">Doctors</a>
  <a class="<?= $type === 'chemists' ? 'on' : '' ?>" href="<?= site_url('field/chemists') ?>">Chemists</a>
</div>
<p class="hbf-muted" style="margin-top:-6px"><?php if ($me['role'] === 'manager'): ?>Requests from your team are listed here, including other cities. <?php endif; ?><?= $city !== '' ? 'Your city is ' . esc($city) . '. Plan a day, or call a doctor today.' : 'Your account has no city, so this list only shows records you requested.' ?></p>
<?php if ($type === 'doctors'): ?><a class="hbf-btn alt" style="margin-bottom:12px" href="<?= site_url('field/plan') ?>"><?= icon('calendar', 18) ?> Plan my visits</a><?php endif; ?>
<div id="hbfRoot" data-type="<?= esc($type) ?>"></div>
<?php foreach ($rows as $r): ?>
  <div class="hbf-card">
    <div class="hbf-row"><h3><?= esc($r[$c['name']]) ?></h3><?= status_badge($r['status']) ?></div>
    <div class="hbf-muted"><?= esc($r['specialty'] ?? $r['owner_name'] ?? '') ?> · <?= esc($r['area']) ?><?= ! empty($r['city']) ? ' · ' . esc($r['city']) : '' ?></div>
    <?php $t = []; foreach ([['morning_from', 'morning_to'], ['evening_from', 'evening_to'], ['open_from', 'open_to']] as [$a, $b]) { if (! empty($r[$a])) { $t[] = substr($r[$a], 0, 5) . '-' . substr((string) $r[$b], 0, 5); } } ?>
    <?php if ($t): ?><div class="hbf-muted"><?= esc(($r['clinic_days'] ?? $r['open_days'] ?? '') . ' · ' . implode(' / ', $t)) ?></div><?php endif; ?>
    <?php if (isset($r['patients_per_day'])): ?><div class="hbf-muted"><?= (int) $r['patients_per_day'] ?> patients/day</div><?php endif; ?>
    <?php if ($r['return_reason'] && in_array($r['status'], ['returned', 'rejected'], true)): ?>
      <div class="hbf-flash error" style="margin:8px 0 0">Reason: <?= esc($r['return_reason']) ?></div><?php endif; ?>
    <?php if ($type === 'doctors' && $r['status'] === 'active' && $city !== '' && strcasecmp((string) $r['city'], $city) === 0): ?>
      <form method="post" action="<?= site_url('field/doctors/' . $r['id'] . '/call') ?>" style="margin-top:10px"><?= csrf_field() ?>
        <button class="hbf-btn sm" type="submit"><?= icon('phone', 16) ?> Call today</button>
      </form>
    <?php endif; ?>
  </div>
<?php endforeach; ?>
<?php if (! $rows): ?><div class="hbf-card hbf-muted" style="text-align:center">Nothing here yet.</div><?php endif; ?>
<a class="hbf-fab" href="<?= site_url("field/$type/new") ?>" aria-label="Request new"><?= icon('plus', 26) ?></a>
<?= $this->endSection() ?>
