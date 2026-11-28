<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?= view('admin/gifts/_tabs', ['tab' => $tab]) ?>
<?php
$labels = [
    'stock_in'    => ['Stock added', 'success', '+'],
    'allocate'    => ['Issued to field user', 'warning', '→'],
    'given'       => ['Given to doctor', 'success', '✓'],
    'returned'    => ['Returned to store', 'ink', '←'],
    'written_off' => ['Written off', 'danger', '−'],
];
?>
<div class="hb-toolbar">
  <form class="hb-filters" method="get">
    <div class="hb-field"><label>Gift</label><select class="hb-select" name="item"><option value="">All</option><?php foreach ($items as $i): ?><option value="<?= $i['id'] ?>" <?= ($g['item'] ?? '') == $i['id'] ? 'selected' : '' ?>><?= esc($i['name']) ?></option><?php endforeach; ?></select></div>
    <div class="hb-field"><label>Field user</label><select class="hb-select" name="user"><option value="">All</option><?php foreach ($users as $u): ?><option value="<?= $u['id'] ?>" <?= ($g['user'] ?? '') == $u['id'] ? 'selected' : '' ?>><?= esc($u['name']) ?></option><?php endforeach; ?></select></div>
    <div class="hb-field"><label>Doctor</label><select class="hb-select" name="doctor"><option value="">All</option><?php foreach ($doctors as $d): ?><option value="<?= $d['id'] ?>" <?= ($g['doctor'] ?? '') == $d['id'] ? 'selected' : '' ?>><?= esc($d['name']) ?></option><?php endforeach; ?></select></div>
    <div class="hb-field"><label>Type</label><select class="hb-select" name="type"><option value="">All</option><?php foreach ($labels as $k => $l): ?><option value="<?= $k ?>" <?= ($g['type'] ?? '') === $k ? 'selected' : '' ?>><?= $l[0] ?></option><?php endforeach; ?></select></div>
    <div class="hb-field"><label>From</label><input class="hb-input" type="date" name="from" value="<?= esc($g['from'] ?? '') ?>"></div>
    <div class="hb-field"><label>To</label><input class="hb-input" type="date" name="to" value="<?= esc($g['to'] ?? '') ?>"></div>
    <button class="hb-btn hb-btn-outline">Filter</button>
    <?php if (array_filter($g)): ?><a class="hb-btn hb-btn-outline" href="<?= site_url('admin/gifts/log') ?>">Reset</a><?php endif; ?>
  </form>
</div>

<div class="hb-card hb-card-flush"><div class="hb-table-wrap">
<table class="hb-table">
  <thead><tr><th>Date</th><th>Gift</th><th>What happened</th><th>Qty</th><th>Field user</th><th>Doctor</th><th>By</th><th>Note</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $m): [$lab, $tone, $sym] = $labels[$m['type']]; ?>
    <tr><td style="white-space:nowrap"><?= esc(date('d M Y H:i', strtotime($m['created_at']))) ?></td>
      <td><b><?= esc($m['item_name']) ?></b></td>
      <td><span class="hb-badge hb-badge-<?= $tone ?>"><?= $sym ?> <?= $lab ?></span></td>
      <td><b><?= (int) $m['qty'] ?></b></td>
      <td><?= esc($m['user_name'] ?? '—') ?></td><td><?= esc($m['doctor_name'] ?? '—') ?></td><td><?= esc($m['by_name'] ?? '—') ?></td>
      <td class="hb-sub"><?= esc($m['note'] ?? '') ?></td></tr>
  <?php endforeach; ?>
  <?php if (! $rows): ?><tr><td colspan="8" class="hb-empty">No gift movements for these filters.</td></tr><?php endif; ?>
  </tbody>
</table></div></div>
<?php if (count($rows) >= 500): ?><p class="hb-sub" style="margin-top:8px">Showing the latest 500 movements. Narrow the filters to see older ones.</p><?php endif; ?>
<?= $this->endSection() ?>
