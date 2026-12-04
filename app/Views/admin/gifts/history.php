<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?= view('admin/gifts/_tabs', ['tab' => $tab]) ?>
<div class="hb-toolbar">
  <form class="hb-filters" method="get">
    <div class="hb-field"><label>Doctor</label><select class="hb-select" name="doctor"><option value="">All</option><?php foreach ($doctors as $d): ?><option value="<?= $d['id'] ?>" <?= ($g['doctor'] ?? '') == $d['id'] ? 'selected' : '' ?>><?= esc($d['name']) ?></option><?php endforeach; ?></select></div>
    <div class="hb-field"><label>Gift</label><select class="hb-select" name="item"><option value="">All</option><?php foreach ($items as $i): ?><option value="<?= $i['id'] ?>" <?= ($g['item'] ?? '') == $i['id'] ? 'selected' : '' ?>><?= esc($i['name']) ?></option><?php endforeach; ?></select></div>
    <div class="hb-field"><label>Given by</label><select class="hb-select" name="user"><option value="">All</option><?php foreach ($users as $u): ?><option value="<?= $u['id'] ?>" <?= ($g['user'] ?? '') == $u['id'] ? 'selected' : '' ?>><?= esc($u['name']) ?></option><?php endforeach; ?></select></div>
    <div class="hb-field"><label>From</label><input class="hb-input" type="date" name="from" value="<?= esc($g['from'] ?? '') ?>"></div>
    <div class="hb-field"><label>To</label><input class="hb-input" type="date" name="to" value="<?= esc($g['to'] ?? '') ?>"></div>
    <button class="hb-btn hb-btn-outline">Filter</button>
    <?php if (array_filter($g)): ?><a class="hb-btn hb-btn-outline" href="<?= site_url('admin/gifts/history') ?>">Reset</a><?php endif; ?>
  </form>
</div>

<div class="hb-card hb-card-flush" style="margin-bottom:16px">
  <div class="hb-card-head"><h2>Total per doctor</h2></div>
  <div class="hb-table-wrap"><table class="hb-table">
    <thead><tr><th>Doctor</th><th>Gift</th><th>Total given</th><th>Times</th><th>Last given</th></tr></thead>
    <tbody>
    <?php foreach ($totals as $t): ?>
      <tr><td><b><?= esc($t['doctor'] ?? '-') ?></b></td><td><?= esc($t['item']) ?></td><td><b><?= $t['qty'] ?></b></td><td><?= $t['times'] ?></td><td><?= esc(date('d M Y', strtotime($t['last']))) ?></td></tr>
    <?php endforeach; ?>
    <?php if (! $totals): ?><tr><td colspan="5" class="hb-empty">No gifts have been given for these filters.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</div>

<div class="hb-card hb-card-flush">
  <div class="hb-card-head"><h2>Every handover</h2></div>
  <div class="hb-table-wrap"><table class="hb-table">
    <thead><tr><th>Date</th><th>Doctor</th><th>Gift</th><th>Qty</th><th>Given by</th><th>Note</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr><td style="white-space:nowrap"><?= esc(date('d M Y H:i', strtotime($r['created_at']))) ?></td>
        <td><b><?= esc($r['doctor_name'] ?? '-') ?></b><?= $r['doctor_area'] ? '<div class="hb-sub">' . esc($r['doctor_area']) . '</div>' : '' ?></td>
        <td><?= esc($r['item_name']) ?></td><td><b><?= (int) $r['qty'] ?></b></td><td><?= esc($r['user_name'] ?? '-') ?></td><td class="hb-sub"><?= esc($r['note'] ?? '') ?></td></tr>
    <?php endforeach; ?>
    <?php if (! $rows): ?><tr><td colspan="6" class="hb-empty">Nothing to show.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</div>
<?php if (count($rows) >= 500): ?><p class="hb-sub" style="margin-top:8px">Showing the latest 500 handovers (totals cover these). Narrow the filters to see older ones.</p><?php endif; ?>
<?= $this->endSection() ?>
