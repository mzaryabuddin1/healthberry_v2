<?= $this->extend('layouts/field') ?>
<?= $this->section('content') ?>
<div class="hbf-card">
  <div class="hbf-row"><h3><?= esc($inv['invoice_no'] ?: 'Draft #' . $inv['id']) ?></h3><?= status_badge($inv['status']) ?></div>
  <div class="hbf-muted"><?= esc($inv['doctor_name'] ? doctor_label($inv['doctor_name'], $inv['doctor_city'] ?? '') : ($inv['chemist_name'] ?? '-')) ?></div>
  <?php if (in_array($inv['status'], ['returned', 'rejected'], true) && $inv['remarks']): ?><div class="hbf-flash error" style="margin-top:10px">Reason: <?= esc($inv['remarks']) ?></div><?php endif; ?>
  <div style="margin-top:8px">
    <?php foreach ($items as $it): ?>
      <div class="hbf-kv"><span><?= esc($it['product_name']) ?> × <?= qty_bonus($it['qty'], $it['bonus'] ?? 0) ?></span><b><?= money($it['line_total']) ?></b></div>
    <?php endforeach; ?>
    <?php if ((float) ($inv['discount'] ?? 0) > 0): ?><div class="hbf-kv"><span>Discount</span><b><?= esc(rtrim(rtrim(number_format((float) $inv['discount'], 2, '.', ''), '0'), '.')) ?>%</b></div><?php endif; ?>
    <div class="hbf-kv" style="font-size:16px"><span>Total</span><b><?= money($inv['total']) ?></b></div>
  </div>
</div>
<?php if (in_array($inv['status'], ['draft', 'returned'], true)): ?>
  <a class="hbf-btn" href="<?= site_url("field/invoices/{$inv['id']}/edit") ?>">Edit &amp; resubmit</a>
<?php endif; ?>
<?php if ($history): ?>
  <h3 style="margin:16px 2px 8px;font-size:15px">History</h3>
  <?php foreach ($history as $h): ?>
    <div class="hbf-card" style="padding:10px 14px"><b style="font-size:14px"><?= esc(ucwords(str_replace('_', ' ', $h['action']))) ?></b>
      <span class="hbf-muted"> · <?= esc($h['actor'] ?? '') ?> · <?= esc(date('d M H:i', strtotime($h['created_at']))) ?></span>
      <?php if ($h['reason']): ?><div class="hbf-muted"><?= esc($h['reason']) ?></div><?php endif; ?>
      <?php if ($h['action'] === 'items_edited'): $o = json_decode($h['old_data'], true); $n = json_decode($h['new_data'], true); ?><div class="hbf-muted">Edited by Sales: <?= money($o['total'] ?? 0) ?> &rarr; <?= money($n['total'] ?? 0) ?></div><?php endif; ?></div>
  <?php endforeach; ?>
<?php endif; ?>
<?= $this->endSection() ?>
