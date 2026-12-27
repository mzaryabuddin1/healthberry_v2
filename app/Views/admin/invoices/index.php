<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php $st = ['submitted', 'verified', 'returned', 'approved', 'rejected']; ?>
<form class="hb-filters" method="get" style="margin-bottom:12px">
  <?= $list->hidden() ?>
  <?= $list->search('Invoice no, doctor or chemist') ?>
  <?= $list->date('from', 'From') ?>
  <?= $list->date('to', 'To') ?>
  <?= $list->select('user', 'All field users', $users) ?>
  <?= $list->select('status', 'All statuses', array_combine($st, array_map('ucfirst', $st))) ?>
  <?= $list->buttons() ?>
</form>
<div class="hb-toolbar"><div class="hb-sub">Only approved invoices count in sales and targets.</div></div>
<div class="hb-card hb-card-flush"><div class="hb-table-wrap">
<table class="hb-table">
  <thead><tr><?= $list->th('invoice', 'Invoice') . $list->th('user', 'Field user') . $list->th('party', 'Doctor / Chemist') . $list->th('visit', 'Visit') . $list->th('created', 'Created') . $list->th('total', 'Total') . $list->th('status', 'Status') ?><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr><td><b><?= esc($r['invoice_no'] ?: '#' . $r['id']) ?></b></td><td><?= esc($r['field_name']) ?></td>
      <td><?= esc($r['doctor_name'] ?? $r['chemist_name'] ?? '-') ?></td><td><?= $r['visit_date'] ? esc(date('d M', strtotime($r['visit_date']))) : '-' ?></td>
      <td style="white-space:nowrap"><?= $r['created_at'] ? esc(date('d M Y', strtotime($r['created_at']))) : '-' ?></td>
      <td><?= money($r['total']) ?></td><td><?= status_badge($r['status']) ?></td>
      <td><a class="hb-btn hb-btn-outline hb-btn-sm" href="<?= site_url('admin/invoices/' . $r['id']) ?>">Open</a></td></tr>
  <?php endforeach; ?>
  <?php if (! $rows): ?><tr><td colspan="8" class="hb-empty">No invoices here.</td></tr><?php endif; ?>
  </tbody>
</table></div></div>
<?= $list->pager() ?>
<?= $this->endSection() ?>
