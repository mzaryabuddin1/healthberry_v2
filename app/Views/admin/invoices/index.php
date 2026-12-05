<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php $st = ['submitted', 'verified', 'returned', 'approved', 'rejected']; ?>
<div class="hb-toolbar">
  <form class="hb-filters" method="get">
    <div class="hb-field"><select class="hb-select" name="status" onchange="this.form.submit()"><option value="">All</option>
      <?php foreach ($st as $s): ?><option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?></select></div>
  </form>
  <div class="hb-sub">Only approved invoices count in sales and targets.</div>
</div>
<div class="hb-card hb-card-flush"><div class="hb-table-wrap">
<table class="hb-table">
  <thead><tr><th>Invoice</th><th>Field user</th><th>Doctor / Street chemist</th><th>Visit</th><th>Total</th><th>Status</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr><td><b><?= esc($r['invoice_no'] ?: '#' . $r['id']) ?></b></td><td><?= esc($r['field_name']) ?></td>
      <td><?= esc($r['doctor_name'] ?? $r['chemist_name'] ?? '-') ?><div class="hb-sub"><?= ($r['sale_type'] ?? '') === 'street' || (empty($r['doctor_name']) && ! empty($r['chemist_name'])) ? 'Street sale' : 'Doctor sale' ?></div></td><td><?= $r['visit_date'] ? esc(date('d M', strtotime($r['visit_date']))) : '-' ?></td>
      <td><?= money($r['total']) ?></td><td><?= status_badge($r['status']) ?></td>
      <td><a class="hb-btn hb-btn-outline hb-btn-sm" href="<?= site_url('admin/invoices/' . $r['id']) ?>">Open</a></td></tr>
  <?php endforeach; ?>
  <?php if (! $rows): ?><tr><td colspan="7" class="hb-empty">No invoices here.</td></tr><?php endif; ?>
  </tbody>
</table></div></div>
<?= $this->endSection() ?>
