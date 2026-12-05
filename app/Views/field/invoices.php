<?= $this->extend('layouts/field') ?>
<?= $this->section('content') ?>
<a class="hbf-btn" href="<?= site_url('field/sales/new') ?>" style="margin-bottom:14px"><?= icon('plus', 18) ?> Add sale</a>
<?php foreach ($rows as $r): ?>
  <a class="hbf-card" style="display:block;text-decoration:none;color:inherit" href="<?= site_url('field/invoices/' . $r['id']) ?>">
    <div class="hbf-row"><h3><?= esc($r['invoice_no'] ?: 'Draft #' . $r['id']) ?></h3><?= status_badge($r['status']) ?></div>
    <div class="hbf-row hbf-muted"><span><?= esc($r['doctor_name'] ?? $r['chemist_name'] ?? '-') ?> · <?= ($r['sale_type'] ?? '') === 'street' || (empty($r['doctor_name']) && ! empty($r['chemist_name'])) ? 'Street sale' : 'Doctor sale' ?></span><b style="color:#383838"><?= money($r['total']) ?></b></div>
    <?php if ($r['status'] === 'returned' && $r['remarks']): ?><div class="hbf-muted" style="color:#b02020;margin-top:4px">Returned: <?= esc($r['remarks']) ?></div><?php endif; ?>
  </a>
<?php endforeach; ?>
<?php if (! $rows): ?><div class="hbf-card hbf-muted" style="text-align:center">No sales yet. Tap “Add sale” to enter one - it works offline too.</div><?php endif; ?>
<?= $this->endSection() ?>
