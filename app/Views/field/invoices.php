<?= $this->extend('layouts/field') ?>
<?= $this->section('content') ?>
<?php foreach ($rows as $r): ?>
  <a class="hbf-card" style="display:block;text-decoration:none;color:inherit" href="<?= site_url('field/invoices/' . $r['id']) ?>">
    <div class="hbf-row"><h3><?= esc($r['invoice_no'] ?: 'Draft #' . $r['id']) ?></h3><?= status_badge($r['status']) ?></div>
    <div class="hbf-row hbf-muted"><span><?= esc($r['doctor_name'] ?? $r['chemist_name'] ?? '-') ?></span><b style="color:#383838"><?= money($r['total']) ?></b></div>
    <?php if ($r['status'] === 'returned' && $r['remarks']): ?><div class="hbf-muted" style="color:#b02020;margin-top:4px">Returned: <?= esc($r['remarks']) ?></div><?php endif; ?>
  </a>
<?php endforeach; ?>
<?php if (! $rows): ?><div class="hbf-card hbf-muted" style="text-align:center">No invoices yet. Create one from a checked-in visit.</div><?php endif; ?>
<?= $this->endSection() ?>
